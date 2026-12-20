<?php

use PHPUnit\Framework\TestCase;

/**
 * Sisa padanan upstream: RateLimited::releaseAfter(), assertHasChain(), event pause per worker,
 * Worker::killUsing(), Manager::withoutInterruptionPolling(), dan parsing queue:pause/resume.
 */
class QueueUpstreamParityTest extends TestCase {
    protected function tearDown() {
        CQueue_Worker::killUsing(null);
        CQueue_Worker::$restartable = true;
        CQueue_Worker::$pausable = true;
    }

    /**
     * @return CQueue_Worker
     */
    protected function makeWorker(CEvent_Dispatcher $events) {
        return new CQueue_Worker(CQueue::queuer(), $events, CException::exceptionHandler(), function () {
            return false;
        });
    }

    public function testReleaseAfterUsesTheFixedDelay() {
        $name = uniqid('uji-release-after', true);
        CCache::rateLimiter()->aliasFor($name, function () use ($name) {
            return CCache_RateLimiting_Limit::perMinute(1)->by($name);
        });
        $job = new QueueMiddlewareParityTestJob();
        $middleware = (new CQueue_Middleware_RateLimited($name))->releaseAfter(42);
        $runs = 0;
        $next = function () use (&$runs) {
            $runs++;
        };

        $middleware->handle($job, $next);
        $middleware->handle($job, $next);

        $this->assertSame(1, $runs);
        $this->assertSame([42], $job->released);
    }

    public function testReleaseAfterSurvivesSerialization() {
        $middleware = unserialize(serialize((new CQueue_Middleware_RateLimited('apa-saja'))->releaseAfter(15)));

        $property = new ReflectionProperty($middleware, 'releaseAfter');
        $property->setAccessible(true);
        $this->assertSame(15, $property->getValue($middleware));
    }

    public function testAssertHasChainAcceptsClassNamesAndInstances() {
        $job = new QueueParityChainJob();
        $job->chain([new QueueParityChainJob(), new QueueParityOtherChainJob()]);

        $job->assertHasChain([QueueParityChainJob::class, QueueParityOtherChainJob::class]);
        $job->assertHasChain([new QueueParityChainJob(), new QueueParityOtherChainJob()]);

        $failed = false;
        try {
            $job->assertHasChain([QueueParityOtherChainJob::class]);
        } catch (Throwable $e) {
            $failed = true;
        }
        $this->assertTrue($failed, 'chain berbeda harus gagal');
    }

    public function testAssertDoesntHaveChain() {
        (new QueueParityChainJob())->assertDoesntHaveChain();

        $job = new QueueParityChainJob();
        $job->chain([new QueueParityOtherChainJob()]);
        $failed = false;
        try {
            $job->assertDoesntHaveChain();
        } catch (Throwable $e) {
            $failed = true;
        }
        $this->assertTrue($failed);
    }

    public function testWorkerRaisesEventsWhenAQueueIsPausedOrResumed() {
        $events = new CEvent_Dispatcher();
        $seen = [];
        $events->listen(CQueue_Event_WorkerQueuePaused::class, function ($e) use (&$seen) {
            $seen[] = 'paused:' . $e->connectionName . ':' . $e->queue;
        });
        $events->listen(CQueue_Event_WorkerQueueResumed::class, function ($e) use (&$seen) {
            $seen[] = 'resumed:' . $e->connectionName . ':' . $e->queue;
        });
        $worker = $this->makeWorker($events);
        $method = new ReflectionMethod($worker, 'raisePausedQueueEvents');
        $method->setAccessible(true);

        $method->invoke($worker, 'redis', []);
        $method->invoke($worker, 'redis', ['emails']);
        $method->invoke($worker, 'redis', ['emails']);
        $method->invoke($worker, 'redis', []);

        $this->assertSame(['paused:redis:emails', 'resumed:redis:emails'], $seen, 'hanya saat status berubah');
    }

    public function testKillUsingReplacesTheExit() {
        $events = new CEvent_Dispatcher();
        $stopping = 0;
        $events->listen(CQueue_Event_WorkerStopping::class, function () use (&$stopping) {
            $stopping++;
        });
        $killed = null;
        CQueue_Worker::killUsing(function ($status, $options, $reason) use (&$killed) {
            $killed = [$status, $reason];
        });

        $this->makeWorker($events)->kill(12, null, CQueue_WorkerStopReason::TIMED_OUT);

        $this->assertSame([12, CQueue_WorkerStopReason::TIMED_OUT], $killed);
        $this->assertSame(1, $stopping, 'event WorkerStopping tetap dipicu');
    }

    public function testWithoutInterruptionPollingTurnsOffBothChecks() {
        CQueue_Manager::withoutInterruptionPolling();

        $this->assertFalse(CQueue_Worker::$restartable);
        $this->assertFalse(CQueue_Worker::$pausable);
    }

    public function testPauseCommandParsesConnectionAndQueue() {
        $this->assertSame(['redis', 'emails'], CConsole_Command_Queue_PauseCommand::parseQueue('redis:emails'));
        $this->assertSame([CF::config('queue.default'), 'emails'], CConsole_Command_Queue_PauseCommand::parseQueue('emails'));
        $this->assertSame(['redis', 'a:b'], CConsole_Command_Queue_ResumeCommand::parseQueue('redis:a:b'));
    }
}

class QueueMiddlewareParityTestJob {
    public $released = [];

    public function release($delay = 0) {
        $this->released[] = $delay;
    }
}

class QueueParityChainJob implements CQueue_ShouldQueueInterface {
    use CQueue_Trait_QueueableTrait;

    public function handle() {
    }
}

class QueueParityOtherChainJob implements CQueue_ShouldQueueInterface {
    use CQueue_Trait_QueueableTrait;

    public function handle() {
    }
}
