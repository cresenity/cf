<?php

/**
 * Email verification: send a signed link, verify it, fire CAuth_Event_Verified. Opens no transaction.
 */
class CApp_Auth_EmailVerification {
    const VERIFICATION_LINK_SENT = 'verification.sent';

    const VERIFIED = 'verification.verified';

    const ALREADY_VERIFIED = 'verification.already_verified';

    const INVALID_LINK = 'verification.invalid';

    const TOO_MANY_ATTEMPTS = 'verification.too_many_attempts';

    /**
     * @var bool
     */
    protected $checkSignature = true;

    /**
     * @var null|array key, maxAttempts, decaySeconds
     */
    protected $throttle;

    /**
     * @var null|CCache_RateLimiter
     */
    protected $limiter;

    /**
     * @return static
     */
    public static function make() {
        return new static();
    }

    /**
     * Turn off the signature check in verify(), for links built by createVerifyUrlUsing() that are not signed.
     *
     * @param bool $check
     *
     * @return $this
     */
    public function setCheckSignature($check) {
        $this->checkSignature = (bool) $check;

        return $this;
    }

    /**
     * Limit send() calls per key, e.g. the user id.
     *
     * @param string $key
     * @param int    $maxAttempts
     * @param int    $decaySeconds
     *
     * @return $this
     */
    public function throttle($key, $maxAttempts = 6, $decaySeconds = 3600) {
        $this->throttle = ['key' => 'email-verification:' . sha1((string) $key), 'maxAttempts' => (int) $maxAttempts, 'decaySeconds' => (int) $decaySeconds];

        return $this;
    }

    /**
     * @param CCache_RateLimiter $limiter
     *
     * @return $this
     */
    public function setRateLimiter(CCache_RateLimiter $limiter) {
        $this->limiter = $limiter;

        return $this;
    }

    /**
     * @return CCache_RateLimiter
     */
    protected function limiter() {
        if ($this->limiter === null) {
            $this->limiter = new CCache_RateLimiter(c::cache()->store());
        }

        return $this->limiter;
    }

    /**
     * Seconds until send() is allowed again for the throttle key, 0 when not limited.
     *
     * @return int
     */
    public function availableIn() {
        return $this->throttle ? (int) $this->limiter()->availableIn($this->throttle['key']) : 0;
    }

    /**
     * Send the verification link through the user's sendEmailVerificationNotification().
     *
     * @param CAuth_Contract_HasVerifyEmailInterface $user
     *
     * @return string VERIFICATION_LINK_SENT, ALREADY_VERIFIED or TOO_MANY_ATTEMPTS
     */
    public function send($user) {
        if ($user->hasVerifiedEmail()) {
            return static::ALREADY_VERIFIED;
        }
        if ($this->throttle) {
            if ($this->limiter()->tooManyAttempts($this->throttle['key'], $this->throttle['maxAttempts'])) {
                return static::TOO_MANY_ATTEMPTS;
            }
            $this->limiter()->hit($this->throttle['key'], $this->throttle['decaySeconds']);
        }
        $user->sendEmailVerificationNotification();

        return static::VERIFICATION_LINK_SENT;
    }

    /**
     * Verify the link for the user who opened it (normally the logged-in user).
     *
     * @param CAuth_Contract_HasVerifyEmailInterface $user
     * @param string                                 $id      user id segment from the link
     * @param string                                 $hash    sha1 of the email from the link
     * @param null|CHTTP_Request                     $request checked for a valid signature; defaults to the current request
     *
     * @return string VERIFIED, ALREADY_VERIFIED or INVALID_LINK
     */
    public function verify($user, $id, $hash, $request = null) {
        if ($this->checkSignature && !c::url()->hasValidSignature($request ?: c::request())) {
            return static::INVALID_LINK;
        }
        if (!hash_equals((string) static::userId($user), (string) $id)
            || !hash_equals(sha1((string) $user->getEmailForVerification()), (string) $hash)
        ) {
            return static::INVALID_LINK;
        }
        if ($user->hasVerifiedEmail()) {
            return static::ALREADY_VERIFIED;
        }
        $user->markEmailAsVerified();
        c::event(new CAuth_Event_Verified($user));

        return static::VERIFIED;
    }

    /**
     * Link the verification email points to; override with CApp_Auth::createVerifyUrlUsing().
     *
     * @param CAuth_Contract_HasVerifyEmailInterface $user
     *
     * @return string
     */
    public static function verificationUrl($user) {
        if (CApp_Auth::$createVerifyUrlUsingCallback) {
            return call_user_func(CApp_Auth::$createVerifyUrlUsingCallback, $user);
        }
        $minutes = (int) CF::config('auth.verification.expire', 60);

        return c::url()->temporarySignedUrl(
            'auth/email/verify/' . rawurlencode((string) static::userId($user)) . '/' . sha1((string) $user->getEmailForVerification()),
            CCarbon::now()->addMinutes($minutes)
        );
    }

    /**
     * Send CApp_Auth_Mail_VerifyEmail to the user.
     *
     * @param CAuth_Contract_HasVerifyEmailInterface $user
     *
     * @return void
     */
    public static function sendNotification($user) {
        CEmail::to($user->getEmailForVerification())->send(new CApp_Auth_Mail_VerifyEmail(static::verificationUrl($user)));
    }

    /**
     * @param object $user
     *
     * @return mixed
     */
    protected static function userId($user) {
        return method_exists($user, 'getAuthIdentifier') ? $user->getAuthIdentifier() : $user->getKey();
    }
}
