# Module - Queue

The `CQueue` module allows you to defer time-intensive tasks to a background queue. This keeps web requests fast and improves user experience.

---

### Creating a Task

Create a task class that implements `CQueue_ShouldQueueInterface`:

```php
<?php
class MyApp_TaskQueue_ProcessImport extends CQueue_AbstractTask {
    protected $filePath;

    public function __construct($filePath) {
        $this->filePath = $filePath;
    }

    public function handle() {
        // Process the import file
    }
}
```

Or implement the interface manually with traits:

```php
<?php
class MyApp_TaskQueue_SendEmail implements CQueue_ShouldQueueInterface {
    use CQueue_Trait_DispatchableTrait;
    use CQueue_Trait_QueueableTrait;
    use CQueue_Trait_InteractsWithQueue;
    use CQueue_Trait_SerializesModels;

    public function execute() {
        // Send email
    }
}
```

---

### Dispatching Jobs

#### Queued (background)

```php
MyApp_TaskQueue_ProcessImport::dispatch($filePath);
```

#### Synchronous (immediate)

```php
MyApp_TaskQueue_ProcessImport::dispatchNow($filePath);
```

#### Using the helper

```php
c::dispatch(new MyApp_TaskQueue_ProcessImport($filePath));
```

---

### Queue Batch

Run multiple jobs as a batch with callbacks for success, failure, and completion:

```php
<?php
class MyApp_TaskQueue_BatchJob extends CQueue_AbstractTask {
    use CQueue_Trait_BatchableTrait;

    public function execute() {
        if ($this->batch()->cancelled()) {
            return;
        }
        // do work
    }
}
```

Dispatch a batch:

```php
$batch = CQueue::dispatcher()->batch([
    new MyApp_TaskQueue_BatchJob(),
    new MyApp_TaskQueue_BatchJob(),
    new MyApp_TaskQueue_BatchJob(),
])->then(function (CQueue_Batch $batch) {
    // All jobs completed successfully
})->catch(function (CQueue_Batch $batch, Throwable $e) {
    // First batch job failure detected
})->finally(function (CQueue_Batch $batch) {
    // The batch has finished executing
})->name('ImportBatch')->dispatch();
```

More callbacks and conditional dispatch:

```php
CQueue::dispatcher()->batch($jobs)
    ->before(function (CQueue_Batch $batch) {
        // Batch stored, jobs not queued yet
    })->progress(function (CQueue_Batch $batch, $e = null) {
        // After each job; also after a failed job when allowFailures() is on
        $percent = $batch->progress();
    })->dispatchIf($user->isActive());   // or dispatchUnless($condition)
```

`dispatchIf()`/`dispatchUnless()` return null when nothing was dispatched. A job without `CQueue_Trait_BatchableTrait` throws before any batch row is stored. A failing `before` callback is reported and does not stop the dispatch.

Events: `CQueue_Event_BatchStarted` (first job recorded), `CQueue_Event_BatchFinished` (every job succeeded) and `CQueue_Event_BatchCanceled`, each carrying `$event->batch`, next to the existing `CQueue_Event_BatchDispatched`.

---

### Inspecting Batches

```php
$batch->id;              // UUID of the batch
$batch->name;            // Name of the batch
$batch->totalJobs;       // Total jobs in the batch
$batch->pendingJobs;     // Jobs not yet processed
$batch->failedJobs;      // Jobs that failed
$batch->processedJobs(); // Jobs processed so far
$batch->progress();      // Completion percentage (0-100)
$batch->finished();      // Whether the batch is complete
$batch->cancel();        // Cancel the batch
$batch->cancelled();     // Whether the batch was cancelled
```

---

### Running the Queue Worker

```bash
php cf queue:run
```

Or configure a daemon to process queued jobs continuously. See [Daemon](/docs/module/daemon).

### Monitoring and Pausing

Each queue driver reports more than `size()`: `pendingSize()` (ready to run), `delayedSize()`, `reservedSize()` (taken by a worker) and `creationTimeOfOldestPendingJob()` (Unix timestamp, or null when unknown):

```php
$queue = CQueue::queuer()->connection('redis');
$queue->pendingSize('default');
$queue->creationTimeOfOldestPendingJob('default');
```

Database, Redis, Beanstalkd and SQS fill all four; other drivers report `size()` as pending, 0 for the rest and null for the oldest job. Redis reads the age from the payload's `createdAt`, which jobs pushed before it existed do not carry.

`phpcf queue:monitor` prints these numbers and fires `CQueue_Event_QueueBusy` (connection, queue, size, age of the oldest pending job) for each queue over a threshold, so a listener can send an alert. Schedule it from cron:

```bash
phpcf queue:monitor redis:default,database:mail --max=500 --max-age=600
phpcf queue:monitor --json
```

A queue without `connection:` uses `queue.default`; with no argument the default queue of that connection is checked. `--max` (default 1000) compares against `size()`, `--max-age` against the oldest pending job in seconds.

Workers skip paused queues. `CQueue::queuer()->pause($connection, $queue)`, `pauseFor(...)` and `resume(...)` work per queue; `pauseAll($connection)` stops every queue on a connection and `resumeAll($connection)` lifts it, leaving queues paused one by one still paused.
