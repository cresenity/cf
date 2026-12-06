<?php

class CApp_Auth_LoginRateLimiter {
    /**
     * The login rate limiter instance.
     *
     * @var CCache_RateLimiter
     */
    protected $limiter;

    /**
     * @var int
     */
    protected $maxAttempts;

    /**
     * @var int
     */
    protected $decaySeconds;

    /**
     * Create a new login rate limiter instance.
     *
     * @param CCache_RateLimiter $limiter
     * @param null|int           $maxAttempts  defaults to app.auth.throttle.login.max_attempts, else 5
     * @param null|int           $decaySeconds defaults to app.auth.throttle.login.decay_seconds, else 60
     *
     * @return void
     */
    public function __construct(CCache_RateLimiter $limiter, $maxAttempts = null, $decaySeconds = null) {
        $this->limiter = $limiter;
        $this->maxAttempts = (int) ($maxAttempts !== null ? $maxAttempts : CF::config('app.auth.throttle.login.max_attempts', 5));
        $this->decaySeconds = (int) ($decaySeconds !== null ? $decaySeconds : CF::config('app.auth.throttle.login.decay_seconds', 60));
    }

    /**
     * @return int
     */
    public function maxAttempts() {
        return $this->maxAttempts;
    }

    /**
     * @return int
     */
    public function decaySeconds() {
        return $this->decaySeconds;
    }

    /**
     * Get the number of attempts for the given key.
     *
     * @param CHTTP_Request $request
     *
     * @return mixed
     */
    public function attempts(CHTTP_Request $request) {
        return $this->limiter->attempts($this->throttleKey($request));
    }

    /**
     * Determine if the user has too many failed login attempts.
     *
     * @param CHTTP_Request $request
     *
     * @return bool
     */
    public function tooManyAttempts(CHTTP_Request $request) {
        return $this->limiter->tooManyAttempts($this->throttleKey($request), $this->maxAttempts);
    }

    /**
     * Increment the login attempts for the user.
     *
     * @param CHTTP_Request $request
     *
     * @return void
     */
    public function increment(CHTTP_Request $request) {
        $this->limiter->hit($this->throttleKey($request), $this->decaySeconds);
    }

    /**
     * Determine the number of seconds until logging in is available again.
     *
     * @param CHTTP_Request $request
     *
     * @return int
     */
    public function availableIn(CHTTP_Request $request) {
        return $this->limiter->availableIn($this->throttleKey($request));
    }

    /**
     * Clear the login locks for the given user credentials.
     *
     * @param CHTTP_Request $request
     *
     * @return void
     */
    public function clear(CHTTP_Request $request) {
        $this->limiter->clear($this->throttleKey($request));
    }

    /**
     * Get the throttle key for the given request.
     *
     * @param CHTTP_Request $request
     *
     * @return string
     */
    protected function throttleKey(CHTTP_Request $request) {
        return cstr::lower($request->input(CApp_Auth::username())) . '|' . $request->ip();
    }
}
