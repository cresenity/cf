<?php

use PHPUnit\Framework\TestCase;

/**
 * Job ber-ShouldQueueAfterCommit, event JobQueueing/JobQueued, dan pelepasan unique lock saat
 * transaksi di-rollback, pada DatabaseQueue di atas sqlite `:memory:`.
 */
class QueueAfterCommitTest extends TestCase {
    /**
     * @var string
     */
    const TABLE = 'queue_job';

    /**
     * @var CDatabase_Connection_Pdo_SqliteConnection
     */
    protected $connection;

    /**
     * @var CCache_Repository
     */
    public static $cache;

    protected function setUp() {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia pada PHP CLI yang aktif.');
        }

        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->connection = new CDatabase_Connection_Pdo_SqliteConnection($pdo, '', '', ['driver' => 'sqlite', 'name' => 'queue_after_commit']);
        $this->connection->setEventDispatcher(new CEvent_Dispatcher());
        $this->connection->setTransactionManager(CDatabase::transactionManager());

        $this->connection->getSchemaBuilder()->create(static::TABLE, function (CDatabase_Schema_Blueprint $table) {
            $table->increments(static::TABLE . '_id');
            $table->string('name');
            $table->string('app_code')->nullable();
            $table->integer('org_id')->nullable();
            $table->longText('payload');
            $table->unsignedInteger('attempts');
            $table->dateTime('reserved_at')->nullable();
            $table->dateTime('available_at');
            $table->dateTime('created')->nullable();
            $table->string('createdby')->nullable();
            $table->dateTime('updated')->nullable();
            $table->string('updatedby')->nullable();
        });

        static::$cache = CCache::manager()->repository(new CCache_Driver_ArrayDriver());
    }

    protected function tearDown() {
        while ($this->connection->transactionLevel() > 0) {
            $this->connection->rollback();
        }
        CEvent::dispatcher()->forget(CQueue_Event_JobQueueing::class);
        CEvent::dispatcher()->forget(CQueue_Event_JobQueued::class);
    }

    /**
     * @return CQueue_Queue_DatabaseQueue
     */
    protected function makeQueue() {
        $queue = new CQueue_Queue_DatabaseQueue($this->connection, static::TABLE, 'default', 60);
        $queue->setContainer(CContainer::getInstance());
        $queue->setConnectionName('database');

        return $queue;
    }

    /**
     * @return int
     */
    protected function jobCount() {
        return $this->connection->table(static::TABLE)->count();
    }

    public function testAfterCommitJobWaitsForTheCommit() {
        $queue = $this->makeQueue();

        $this->connection->beginTransaction();
        $queue->push(new QueueAfterCommitTestJob());
        $this->assertSame(0, $this->jobCount(), 'belum didorong selama transaksi terbuka');
        $this->connection->commit();

        $this->assertSame(1, $this->jobCount());
    }

    public function testAfterCommitJobIsDroppedOnRollback() {
        $queue = $this->makeQueue();

        $this->connection->beginTransaction();
        $queue->push(new QueueAfterCommitTestJob());
        $this->connection->rollback();

        $this->assertSame(0, $this->jobCount());
    }

    public function testAfterCommitFalseOverridesTheInterface() {
        $queue = $this->makeQueue();
        $job = new QueueAfterCommitTestJob();
        $job->afterCommit = false;

        $this->connection->beginTransaction();
        $queue->push($job);
        $this->assertSame(1, $this->jobCount(), 'afterCommit=false mendorong langsung');
    }

    public function testAfterCommitJobOutsideATransactionIsPushedImmediately() {
        $this->makeQueue()->push(new QueueAfterCommitTestJob());

        $this->assertSame(1, $this->jobCount());
    }

    public function testPlainJobIsPushedImmediatelyInsideATransaction() {
        $queue = $this->makeQueue();

        $this->connection->beginTransaction();
        $queue->push(new QueueAfterCommitTestPlainJob());

        $this->assertSame(1, $this->jobCount());
    }

    public function testUniqueLockIsReleasedWhenTheTransactionRollsBack() {
        $queue = $this->makeQueue();
        $job = new QueueAfterCommitTestUniqueJob();
        $lock = new CQueue_UniqueLock(static::$cache);
        $this->assertTrue($lock->acquire($job));

        $this->connection->beginTransaction();
        $queue->push($job);
        $this->assertFalse($lock->acquire(new QueueAfterCommitTestUniqueJob()), 'kunci masih dipegang selama transaksi');
        $this->connection->rollback();

        $this->assertTrue($lock->acquire(new QueueAfterCommitTestUniqueJob()), 'kunci dilepas setelah rollback');
    }

    public function testUniqueLockIsKeptWhenTheTransactionCommits() {
        $queue = $this->makeQueue();
        $job = new QueueAfterCommitTestUniqueJob();
        $lock = new CQueue_UniqueLock(static::$cache);
        $this->assertTrue($lock->acquire($job));

        $this->connection->beginTransaction();
        $queue->push($job);
        $this->connection->commit();

        $this->assertSame(1, $this->jobCount());
        $this->assertFalse($lock->acquire(new QueueAfterCommitTestUniqueJob()));
    }

    public function testBulkKeepsAfterCommitJobsUntilTheCommit() {
        $queue = $this->makeQueue();

        $this->connection->beginTransaction();
        $queue->bulk([new QueueAfterCommitTestJob(), new QueueAfterCommitTestPlainJob(), new QueueAfterCommitTestJob()]);
        $this->assertSame(1, $this->jobCount(), 'hanya job biasa yang langsung masuk');
        $this->connection->commit();

        $this->assertSame(3, $this->jobCount());
    }

    public function testBulkDropsAfterCommitJobsOnRollbackAndReleasesUniqueLocks() {
        $queue = $this->makeQueue();
        $job = new QueueAfterCommitTestUniqueJob();
        $lock = new CQueue_UniqueLock(static::$cache);
        $this->assertTrue($lock->acquire($job));

        $this->connection->beginTransaction();
        $queue->bulk([$job, new QueueAfterCommitTestJob()]);
        $this->connection->rollback();

        $this->assertSame(0, $this->jobCount());
        $this->assertTrue($lock->acquire(new QueueAfterCommitTestUniqueJob()), 'kunci dilepas setelah rollback');
    }

    public function testBulkWithoutAfterCommitJobsInsertsImmediately() {
        $queue = $this->makeQueue();

        $this->connection->beginTransaction();
        $queue->bulk([new QueueAfterCommitTestPlainJob(), new QueueAfterCommitTestPlainJob()]);

        $this->assertSame(2, $this->jobCount());
    }

    public function testQueueingAndQueuedEventsFireAroundThePush() {
        $events = [];
        CEvent::dispatcher()->listen(CQueue_Event_JobQueueing::class, function ($event) use (&$events) {
            $events[] = ['queueing', $event->queue, $this->jobCount(), $event->payload()['displayName']];
        });
        CEvent::dispatcher()->listen(CQueue_Event_JobQueued::class, function ($event) use (&$events) {
            $events[] = ['queued', $event->queue, $this->jobCount(), $event->payload()['displayName'], $event->delay];
        });

        $this->makeQueue()->later(30, new QueueAfterCommitTestPlainJob(), '', 'emails');

        $this->assertSame([
            ['queueing', 'emails', 0, QueueAfterCommitTestPlainJob::class],
            ['queued', 'emails', 1, QueueAfterCommitTestPlainJob::class, 30],
        ], $events);
    }

    public function testQueuedListenerWithTheInterfaceIsMarkedAfterCommit() {
        $dispatcher = new CEvent_Dispatcher();
        $method = new ReflectionMethod($dispatcher, 'propagateListenerOptions');
        $method->setAccessible(true);

        $job = $method->invoke($dispatcher, new QueueAfterCommitTestListener(), new CEvent_CallQueuedListener(QueueAfterCommitTestListener::class, 'handle', [new stdClass()]));
        $this->assertTrue($job->afterCommit);

        $optOut = new QueueAfterCommitTestListener();
        $optOut->afterCommit = false;
        $job = $method->invoke($dispatcher, $optOut, new CEvent_CallQueuedListener(QueueAfterCommitTestListener::class, 'handle', [new stdClass()]));
        $this->assertFalse($job->afterCommit);
    }

    public function testSyncListenerWithAfterCommitWaitsForTheCommit() {
        $dispatcher = new CEvent_Dispatcher();
        QueueAfterCommitTestSyncListener::$calls = 0;
        $dispatcher->listen('uji.after-commit', QueueAfterCommitTestSyncListener::class . '@handle');

        $this->connection->beginTransaction();
        $dispatcher->dispatch('uji.after-commit');
        $this->assertSame(0, QueueAfterCommitTestSyncListener::$calls, 'menunggu commit');
        $this->connection->commit();
        $this->assertSame(1, QueueAfterCommitTestSyncListener::$calls);

        $this->connection->beginTransaction();
        $dispatcher->dispatch('uji.after-commit');
        $this->connection->rollback();
        $this->assertSame(1, QueueAfterCommitTestSyncListener::$calls, 'dibuang saat rollback');

        $dispatcher->dispatch('uji.after-commit');
        $this->assertSame(2, QueueAfterCommitTestSyncListener::$calls, 'di luar transaksi langsung jalan');
    }
}

class QueueAfterCommitTestSyncListener {
    public $afterCommit = true;

    public static $calls = 0;

    public function handle() {
        static::$calls++;
    }
}

class QueueAfterCommitTestJob implements CQueue_Contract_ShouldQueueAfterCommitInterface {
    use CQueue_Trait_QueueableTrait;

    public function handle() {
    }
}

class QueueAfterCommitTestPlainJob implements CQueue_ShouldQueueInterface {
    use CQueue_Trait_QueueableTrait;

    public function handle() {
    }
}

class QueueAfterCommitTestUniqueJob implements CQueue_Contract_ShouldQueueAfterCommitInterface, CQueue_Contract_ShouldBeUniqueInterface {
    use CQueue_Trait_QueueableTrait;

    public function uniqueVia() {
        return QueueAfterCommitTest::$cache;
    }

    public function handle() {
    }
}

class QueueAfterCommitTestListener implements CQueue_Contract_ShouldQueueAfterCommitInterface {
    public function handle($event) {
    }
}
