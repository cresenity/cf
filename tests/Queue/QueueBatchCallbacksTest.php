<?php

use PHPUnit\Framework\TestCase;

class QueueBatchCallbacksNotBatchableJob {
}

/**
 * Callback batch: before, progress, dispatchIf/Unless, tolak job tanpa BatchableTrait, dan event
 * BatchStarted/BatchFinished/BatchCanceled. Repository batch memakai sqlite memory.
 */
class QueueBatchCallbacksTest extends TestCase {
    /**
     * @var null|CQueue_BatchRepository
     */
    private $previousRepository;

    /**
     * @var array
     */
    public static $log = [];

    protected function setUp() {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia pada PHP CLI yang aktif.');
        }
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connection = new CDatabase_Connection_Pdo_SqliteConnection($pdo, '', '', ['driver' => 'sqlite']);
        $connection->setEventDispatcher(new CEvent_Dispatcher());
        $connection->getSchemaBuilder()->create('queue_batch', function (CDatabase_Schema_Blueprint $table) {
            $table->string('id')->primary();
            $table->integer('org_id')->nullable();
            $table->string('app_code')->nullable();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->longText('options')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('created')->nullable();
            $table->string('createdby')->nullable();
            $table->dateTime('updated')->nullable();
            $table->string('updatedby')->nullable();
        });
        $property = new ReflectionProperty(CQueue::class, 'batchRepository');
        $property->setAccessible(true);
        $this->previousRepository = $property->getValue();
        $property->setValue(null, new CQueue_BatchRepository($connection, 'queue_batch'));
        static::$log = [];
    }

    protected function tearDown() {
        $property = new ReflectionProperty(CQueue::class, 'batchRepository');
        $property->setAccessible(true);
        $property->setValue(null, $this->previousRepository);
        foreach ([CQueue_Event_BatchStarted::class, CQueue_Event_BatchFinished::class, CQueue_Event_BatchCanceled::class] as $event) {
            CEvent::dispatcher()->forget($event);
        }
    }

    /**
     * Batch kosong di koneksi sync, lalu jumlah job dinaikkan manual seolah dua job sudah antre.
     *
     * @param CQueue_PendingBatch $pending
     * @param int                 $jobs
     *
     * @return CQueue_Batch
     */
    private function dispatchWithJobs(CQueue_PendingBatch $pending, $jobs = 2) {
        $batch = $pending->onConnection('sync')->dispatch();
        CQueue::batchRepository()->incrementTotalJobs($batch->id, $jobs);

        return $batch->fresh();
    }

    private function listenEvents() {
        foreach (['Started', 'Finished', 'Canceled'] as $name) {
            CEvent::dispatcher()->listen('CQueue_Event_Batch' . $name, function ($event) use ($name) {
                QueueBatchCallbacksTest::$log[] = $name . ':' . $event->batch->pendingJobs;
            });
        }
    }

    public function testBeforeRunsOnDispatchAndProgressAfterEachJob() {
        $this->listenEvents();
        $pending = new CQueue_PendingBatch(c::collect(), null);
        $pending->before(function (CQueue_Batch $batch) {
            QueueBatchCallbacksTest::$log[] = 'before:' . $batch->totalJobs;
        })->progress(function (CQueue_Batch $batch) {
            QueueBatchCallbacksTest::$log[] = 'progress:' . $batch->processedJobs();
        })->then(function () {
            QueueBatchCallbacksTest::$log[] = 'then';
        });
        $this->assertCount(1, $pending->beforeCallbacks());
        $this->assertCount(1, $pending->progressCallbacks());

        $batch = $this->dispatchWithJobs($pending);
        $this->assertTrue($batch->hasProgressCallbacks());
        $batch->recordSuccessfulJob('a');
        $batch->fresh()->recordSuccessfulJob('b');

        $this->assertSame(['before:0', 'Started:1', 'progress:1', 'progress:2', 'Finished:0', 'then'], static::$log);
    }

    public function testFailedJobCancelsAndOnlyReportsProgressWhenFailuresAllowed() {
        $this->listenEvents();
        $batch = $this->dispatchWithJobs((new CQueue_PendingBatch(c::collect(), null))->progress(function () {
            QueueBatchCallbacksTest::$log[] = 'progress';
        }));
        $batch->recordFailedJob('a', new RuntimeException('gagal'));
        $this->assertSame(['Started:2', 'Canceled:2'], static::$log);
        $this->assertTrue($batch->fresh()->cancelled());

        static::$log = [];
        $allowed = $this->dispatchWithJobs((new CQueue_PendingBatch(c::collect(), null))->allowFailures()->progress(function ($batch, $e) {
            QueueBatchCallbacksTest::$log[] = 'progress:' . $e->getMessage();
        }));
        $allowed->recordFailedJob('a', new RuntimeException('gagal'));
        $this->assertSame(['Started:2', 'progress:gagal'], static::$log);
        $this->assertFalse($allowed->fresh()->cancelled());
    }

    public function testFailingBeforeCallbackDoesNotStopDispatch() {
        $batch = (new CQueue_PendingBatch(c::collect(), null))->before(function () {
            throw new RuntimeException('before gagal');
        })->onConnection('sync')->dispatch();

        $this->assertInstanceOf(CQueue_Batch::class, $batch);
    }

    public function testDispatchIfAndUnless() {
        $this->assertNull((new CQueue_PendingBatch(c::collect(), null))->onConnection('sync')->dispatchIf(false));
        $this->assertNull((new CQueue_PendingBatch(c::collect(), null))->onConnection('sync')->dispatchUnless(function () {
            return true;
        }));
        $this->assertInstanceOf(CQueue_Batch::class, (new CQueue_PendingBatch(c::collect(), null))->onConnection('sync')->dispatchIf(function () {
            return true;
        }));
        $this->assertInstanceOf(CQueue_Batch::class, (new CQueue_PendingBatch(c::collect(), null))->onConnection('sync')->dispatchUnless(false));
    }

    public function testNonBatchableJobIsRejectedBeforeStoring() {
        $pending = new CQueue_PendingBatch(c::collect([new QueueBatchCallbacksNotBatchableJob()]), null);
        try {
            $pending->dispatch();
            $this->fail('job tanpa BatchableTrait harus ditolak');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('QueueBatchCallbacksNotBatchableJob', $e->getMessage());
        }
        $this->assertSame(0, CQueue::batchRepository()->getConnection()->table('queue_batch')->count(), 'tidak ada baris batch yatim');
    }
}
