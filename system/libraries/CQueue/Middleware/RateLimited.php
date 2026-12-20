<?php

class CQueue_Middleware_RateLimited {
    /**
     * Indicates if the job should be released if the limit is exceeded.
     *
     * @var bool
     */
    public $shouldRelease = true;

    /**
     * The rate limiter instance.
     *
     * @var \CCache_RateLimiter
     */
    protected $limiter;

    /**
     * The name of the rate limiter.
     *
     * @var string
     */
    protected $limiterName;

    /**
     * Fixed number of seconds to release a limited job for; null uses the limiter's remaining time.
     *
     * @var null|int
     */
    protected $releaseAfter;

    /**
     * Create a new middleware instance.
     *
     * @param string $limiterName
     *
     * @return void
     */
    public function __construct($limiterName) {
        $this->limiter = CCache::rateLimiter();

        $this->limiterName = $limiterName;
    }

    /**
     * Process the job.
     *
     * @param mixed    $job
     * @param callable $next
     *
     * @return mixed
     */
    public function handle($job, $next) {
        if (is_null($limiter = $this->limiter->limiter($this->limiterName))) {
            return $next($job);
        }

        $limiterResponse = $limiter($job);

        if ($limiterResponse instanceof CCache_RateLimiting_Unlimited) {
            return $next($job);
        }

        return $this->handleJob(
            $job,
            $next,
            c::collect(carr::wrap($limiterResponse))->map(function ($limit) {
                return (object) [
                    'key' => md5($this->limiterName . $limit->key),
                    'maxAttempts' => $limit->maxAttempts,
                    'decayMinutes' => $limit->decayMinutes,
                ];
            })->all()
        );
    }

    /**
     * Handle a rate limited job.
     *
     * @param mixed    $job
     * @param callable $next
     * @param array    $limits
     *
     * @return mixed
     */
    protected function handleJob($job, $next, array $limits) {
        foreach ($limits as $limit) {
            if ($this->limiter->tooManyAttempts($limit->key, $limit->maxAttempts)) {
                return $this->shouldRelease
                        ? $job->release($this->releaseDelay($limit->key))
                        : false;
            }

            $this->limiter->hit($limit->key, $limit->decayMinutes * 60);
        }

        return $next($job);
    }

    /**
     * Do not release the job back to the queue if the limit is exceeded.
     *
     * @return $this
     */
    public function dontRelease() {
        $this->shouldRelease = false;

        return $this;
    }

    /**
     * Release a limited job back to the queue after a fixed number of seconds.
     *
     * @param int $releaseAfter
     *
     * @return $this
     */
    public function releaseAfter($releaseAfter) {
        $this->releaseAfter = $releaseAfter;

        return $this;
    }

    /**
     * Get the release delay for a limited job.
     *
     * @param string $key
     *
     * @return int
     */
    protected function releaseDelay($key) {
        return $this->releaseAfter !== null ? $this->releaseAfter : $this->getTimeUntilNextRetry($key);
    }

    /**
     * Get the number of seconds that should elapse before the job is retried.
     *
     * @param string $key
     *
     * @return int
     */
    protected function getTimeUntilNextRetry($key) {
        return $this->limiter->availableIn($key) + 3;
    }

    /**
     * Prepare the object for serialization.
     *
     * @return array
     */
    public function __sleep() {
        return [
            'limiterName',
            'shouldRelease',
            'releaseAfter',
        ];
    }

    /**
     * Prepare the object after unserialization.
     *
     * @return void
     */
    public function __wakeup() {
        $this->limiter = CCache::rateLimiter();
    }
}
