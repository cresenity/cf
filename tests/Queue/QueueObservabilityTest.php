<?php

use Mockery as m;
use PHPUnit\Framework\TestCase;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;

/**
 * Observabilitas antrean: pending/delayed/reserved dan umur job tertua per driver, createdAt di payload,
 * pauseAll/resumeAll, dan queue:monitor beserta event QueueBusy.
 */
class QueueObservabilityTest extends TestCase {
    use MockeryPHPUnitIntegration;

    const TABLE = 'queue_job';

    protected function tearDown() {
        CCarbon::setTestNow();
        $manager = CQueue::queuer();
        $manager->resumeAll('uji');
        foreach (['default', 'lambat'] as $queue) {
            $manager->resume('uji', $queue);
        }
        CEvent::dispatcher()->forget(CQueue_Event_QueueBusy::class);
        CEvent::dispatcher()->forget(CQueue_Event_QueuePaused::class);
    }

    /**
     * @return CQueue_Queue_DatabaseQueue
     */
    private function databaseQueue() {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia pada PHP CLI yang aktif.');
        }
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connection = new CDatabase_Connection_Pdo_SqliteConnection($pdo, '', '', ['driver' => 'sqlite']);
        $connection->setEventDispatcher(new CEvent_Dispatcher());
        $connection->getSchemaBuilder()->create(static::TABLE, function (CDatabase_Schema_Blueprint $table) {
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
        $queue = new CQueue_Queue_DatabaseQueue($connection, static::TABLE, 'default', 60);
        $queue->setContainer(CContainer::getInstance());
        $queue->setConnectionName('database');

        return $queue;
    }

    public function testDatabaseSizesAndOldestPendingJob() {
        CCarbon::setTestNow(CCarbon::parse('2026-12-08 10:00:00'));
        $queue = $this->databaseQueue();
        $queue->push('PekerjaanUji');
        CCarbon::setTestNow(CCarbon::parse('2026-12-08 10:05:00'));
        $queue->push('PekerjaanUji');
        $queue->push('PekerjaanUji');
        $queue->later(600, 'PekerjaanUji');
        $queue->push('PekerjaanUji', '', 'lainnya');

        $this->assertNotNull($queue->pop(), 'satu job direservasi worker');

        $this->assertSame(5, $queue->size() + $queue->size('lainnya'));
        $this->assertSame(2, $queue->pendingSize());
        $this->assertSame(1, $queue->delayedSize());
        $this->assertSame(1, $queue->reservedSize());
        $this->assertSame(strtotime('2026-12-08 10:05:00'), $queue->creationTimeOfOldestPendingJob(), 'job tertua yang sudah direservasi tidak dihitung');
        $this->assertNull($queue->creationTimeOfOldestPendingJob('kosong'));
    }

    public function testPayloadCarriesCreatedAt() {
        CCarbon::setTestNow(CCarbon::parse('2026-12-08 10:00:00'));
        $queue = $this->databaseQueue();
        $queue->push('PekerjaanUji');
        $queue->push(new CQueue_CallQueuedClosure(CQueue_SerializableClosureFactory::make(function () {
        })));

        $payloads = array_map(function ($row) {
            return json_decode($row->payload, true);
        }, $queue->getDatabase()->table(static::TABLE)->get()->all());
        $this->assertSame([CCarbon::now()->getTimestamp(), CCarbon::now()->getTimestamp()], array_column($payloads, 'createdAt'));
    }

    public function testRedisSizesAndOldestPendingJob() {
        $connection = m::mock(CRedis_AbstractConnection::class);
        $connection->shouldReceive('llen')->with('queues:default')->andReturn(4);
        $connection->shouldReceive('zcard')->with('queues:default:delayed')->andReturn(2);
        $connection->shouldReceive('zcard')->with('queues:default:reserved')->andReturn(1);
        $connection->shouldReceive('lindex')->with('queues:default', 0)->andReturn(json_encode(['job' => 'x', 'createdAt' => 1765000000]));
        $connection->shouldReceive('lindex')->with('queues:lama', 0)->andReturn(json_encode(['job' => 'x']));
        $connection->shouldReceive('lindex')->with('queues:kosong', 0)->andReturn(null);
        $redis = m::mock(CRedis_FactoryInterface::class);
        $redis->shouldReceive('connection')->andReturn($connection);
        $queue = new CQueue_Queue_RedisQueue($redis, 'default');

        $this->assertSame(4, $queue->pendingSize());
        $this->assertSame(2, $queue->delayedSize());
        $this->assertSame(1, $queue->reservedSize());
        $this->assertSame(1765000000, $queue->creationTimeOfOldestPendingJob());
        $this->assertNull($queue->creationTimeOfOldestPendingJob('lama'), 'payload lama tanpa createdAt');
        $this->assertNull($queue->creationTimeOfOldestPendingJob('kosong'));
    }

    public function testSqsReadsApproximateAttributes() {
        $client = m::mock(Aws\Sqs\SqsClient::class);
        $url = 'https://sqs.ap-southeast-1.amazonaws.com/1234567890/antrean-uji';
        $client->shouldReceive('getQueueAttributes')->with(['QueueUrl' => $url, 'AttributeNames' => ['ApproximateNumberOfMessagesDelayed']])
            ->andReturn(new Aws\Result(['Attributes' => ['ApproximateNumberOfMessagesDelayed' => '3']]));
        $client->shouldReceive('getQueueAttributes')->with(['QueueUrl' => $url, 'AttributeNames' => ['ApproximateNumberOfMessagesNotVisible']])
            ->andReturn(new Aws\Result(['Attributes' => ['ApproximateNumberOfMessagesNotVisible' => '2']]));
        $queue = new CQueue_Queue_SqsQueue($client, 'antrean-uji', 'https://sqs.ap-southeast-1.amazonaws.com/1234567890');

        $this->assertSame(3, $queue->delayedSize());
        $this->assertSame(2, $queue->reservedSize());
    }

    public function testBeanstalkdReadsTubeStats() {
        $pheanstalk = m::mock('Pheanstalk\Pheanstalk');
        $pheanstalk->shouldReceive('statsTube')->with('default')->andReturn((object) ['current_jobs_ready' => '5', 'current_jobs_delayed' => '2', 'current_jobs_reserved' => '1']);
        $queue = new CQueue_Queue_BeanstalkdQueue($pheanstalk, 'default', 60);

        $this->assertSame(5, $queue->pendingSize());
        $this->assertSame(2, $queue->delayedSize());
        $this->assertSame(1, $queue->reservedSize());
    }

    public function testDefaultsForDriversWithoutDetail() {
        $queue = new CQueue_Queue_NullQueue();
        $this->assertSame(0, $queue->pendingSize());
        $this->assertSame(0, $queue->delayedSize());
        $this->assertSame(0, $queue->reservedSize());
        $this->assertNull($queue->creationTimeOfOldestPendingJob());
    }

    public function testPauseAllAndResumeAll() {
        $manager = CQueue::queuer();
        $events = [];
        CEvent::dispatcher()->listen(CQueue_Event_QueuePaused::class, function ($event) use (&$events) {
            $events[] = $event->queue;
        });
        $manager->pause('uji', 'lambat');
        $manager->pauseAll('uji');

        $this->assertTrue($manager->isPaused('uji', 'default'));
        $this->assertSame(['default', 'lambat'], $manager->getPausedQueues('uji', ['default', 'lambat']));
        $this->assertFalse($manager->isPaused('lain', 'default'), 'koneksi lain tidak ikut');
        $this->assertSame(['lambat', '*'], $events);

        $manager->resumeAll('uji');
        $this->assertFalse($manager->isPaused('uji', 'default'));
        $this->assertTrue($manager->isPaused('uji', 'lambat'), 'pause per antrean tetap');
        $this->assertSame(['lambat'], $manager->getPausedQueues('uji', ['default', 'lambat']));
    }

    public function testMonitorParsesQueuesAndRaisesBusy() {
        $command = new CConsole_Command_Queue_MonitorCommand();
        $default = CF::config('queue.default');
        $this->assertSame([['redis', 'default'], [$default, 'mail']], $command->parseQueues('redis:default, mail'));
        $this->assertSame([[$default, CF::config('queue.connections.' . $default . '.queue', 'default')]], $command->parseQueues(''));

        $busy = [];
        CEvent::dispatcher()->listen(CQueue_Event_QueueBusy::class, function ($event) use (&$busy) {
            $busy[] = [$event->connection, $event->queue, $event->size];
        });
        $row = $command->inspect('sync', 'default', 0);
        $this->assertFalse($row['busy']);
        $this->assertSame(0, $row['pending']);

        $row = $command->inspect('sync', 'default', -1);
        $this->assertTrue($row['busy']);
        $this->assertSame([['sync', 'default', 0]], $busy);
    }
}
