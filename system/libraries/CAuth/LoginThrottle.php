<?php

/**
 * Password attempt limiter per account and per IP, recorded atomically before the password is checked.
 */
class CAuth_LoginThrottle {
    /**
     * @var string
     */
    protected $accountKey;

    /**
     * @var string
     */
    protected $ipKey;

    /**
     * @var int
     */
    protected $maxAttempts;

    /**
     * @var int
     */
    protected $maxIpFailures;

    /**
     * @var int
     */
    protected $decaySeconds;

    /**
     * @var null|string
     */
    protected $store;

    /**
     * @var bool
     */
    protected $failOpen;

    /**
     * @var int
     */
    protected $retryAfter = 0;

    /**
     * @param string $scope      login path, e.g. web, api, oauth
     * @param string $identifier username or email as typed
     * @param array  $options    maxAttempts (5), maxIpFailures (30), decaySeconds (900), ip, store, failOpen (true)
     */
    public function __construct($scope, $identifier, array $options = []) {
        $this->maxAttempts = (int) carr::get($options, 'maxAttempts', 5);
        $this->maxIpFailures = (int) carr::get($options, 'maxIpFailures', 30);
        $this->decaySeconds = (int) carr::get($options, 'decaySeconds', 900);
        $this->store = carr::get($options, 'store');
        $this->failOpen = (bool) carr::get($options, 'failOpen', true);
        $ip = carr::get($options, 'ip');
        if ($ip === null) {
            $ip = c::request()->ip();
        }
        $prefix = 'auth-throttle:' . CF::appCode() . ':' . $scope . ':';
        $this->accountKey = $prefix . 'account:' . sha1(cstr::lower(trim((string) $identifier)));
        $this->ipKey = $prefix . 'ip:' . sha1((string) $ip);
    }

    /**
     * @param string $scope
     * @param string $identifier
     * @param array  $options
     *
     * @return static
     */
    public static function make($scope, $identifier, array $options = []) {
        return new static($scope, $identifier, $options);
    }

    /**
     * Record one attempt for the account; false when the account or the IP is locked.
     *
     * @return bool
     */
    public function attempt() {
        try {
            return (bool) $this->cache()->lock($this->accountKey . ':lock', 10)->block(5, function () {
                $limiter = $this->limiter();
                if ($limiter->tooManyAttempts($this->ipKey, $this->maxIpFailures)) {
                    $this->retryAfter = max(1, (int) $limiter->availableIn($this->ipKey));

                    return false;
                }
                if ($limiter->hit($this->accountKey, $this->decaySeconds) > $this->maxAttempts) {
                    $this->retryAfter = max(1, (int) $limiter->availableIn($this->accountKey));

                    return false;
                }

                return true;
            });
        } catch (CCache_Exception_LockTimeoutException $ex) {
            $this->retryAfter = $this->decaySeconds;

            return false;
        } catch (Throwable $ex) {
            CLogger::error('CAuth_LoginThrottle: ' . $ex->getMessage());

            return $this->failOpen;
        }
    }

    /**
     * Record a rejected password on the IP counter.
     *
     * @return void
     */
    public function failed() {
        try {
            $this->cache()->lock($this->ipKey . ':lock', 10)->block(5, function () {
                $this->limiter()->hit($this->ipKey, $this->decaySeconds);
            });
        } catch (Throwable $ex) {
            CLogger::error('CAuth_LoginThrottle: ' . $ex->getMessage());
        }
    }

    /**
     * Clear the account counter after a successful login; the IP counter is kept.
     *
     * @return void
     */
    public function succeeded() {
        try {
            $this->limiter()->clear($this->accountKey);
        } catch (Throwable $ex) {
            CLogger::error('CAuth_LoginThrottle: ' . $ex->getMessage());
        }
    }

    /**
     * @return bool
     */
    public function isLocked() {
        try {
            $limiter = $this->limiter();

            return $limiter->tooManyAttempts($this->ipKey, $this->maxIpFailures)
                || $limiter->attempts($this->accountKey) >= $this->maxAttempts;
        } catch (Throwable $ex) {
            return !$this->failOpen;
        }
    }

    /**
     * Seconds until the last refused attempt may be retried.
     *
     * @return int
     */
    public function retryAfter() {
        return $this->retryAfter;
    }

    /**
     * @return string
     */
    public function lockedMessage() {
        return c::__('Too many login attempts. Please try again in :minutes minutes.', [
            'minutes' => (int) ceil(max(1, $this->retryAfter) / 60),
        ]);
    }

    /**
     * @return string
     */
    public function accountKey() {
        return $this->accountKey;
    }

    /**
     * @return string
     */
    public function ipKey() {
        return $this->ipKey;
    }

    /**
     * @return CCache_Repository
     */
    protected function cache() {
        return CCache::store($this->store);
    }

    /**
     * @return CCache_RateLimiter
     */
    protected function limiter() {
        return new CCache_RateLimiter($this->cache());
    }
}
