<?php

/**
 * Forgot/reset password on top of a password broker. Returns broker status strings; opens no transaction.
 */
class CApp_Auth_PasswordReset {
    /**
     * Returned by sendLink() when the rate limit set with throttle() is exceeded.
     */
    const TOO_MANY_ATTEMPTS = 'passwords.too_many_attempts';

    /**
     * @var CAuth_Contract_PasswordBrokerInterface
     */
    protected $broker;

    /**
     * @var CCrypt_HasherInterface
     */
    protected $hasher;

    /**
     * @var null|array
     */
    protected $passwordRules;

    /**
     * @var string
     */
    protected $passwordAttribute = 'password';

    /**
     * @var string
     */
    protected $emailAttribute = 'email';

    /**
     * @var null|array key, maxAttempts, decaySeconds
     */
    protected $throttle;

    /**
     * @var null|CCache_RateLimiter
     */
    protected $limiter;

    /**
     * @param CAuth_Contract_PasswordBrokerInterface $broker
     * @param CCrypt_HasherInterface                 $hasher
     */
    public function __construct(CAuth_Contract_PasswordBrokerInterface $broker, CCrypt_HasherInterface $hasher) {
        $this->broker = $broker;
        $this->hasher = $hasher;
    }

    /**
     * @param null|CAuth_Contract_PasswordBrokerInterface|string $broker broker or its name in auth.passwords; defaults to auth.defaults.passwords
     * @param null|CAuth_Contract_GuardInterface                 $guard  source of the hasher; defaults to the app guard
     *
     * @return static
     */
    public static function make($broker = null, $guard = null) {
        if (!$broker instanceof CAuth_Contract_PasswordBrokerInterface) {
            $broker = (new CAuth_Password_BrokerManager())->broker($broker);
        }
        $guard = $guard ?: c::app()->auth()->guard();

        return new static($broker, $guard->getProvider()->hasher());
    }

    /**
     * Rules for the new password, replacing the default CApp_Auth_PasswordRule.
     *
     * @param array $rules
     *
     * @return $this
     */
    public function setPasswordRules(array $rules) {
        $this->passwordRules = $rules;

        return $this;
    }

    /**
     * @return array
     */
    public function passwordRules() {
        return $this->passwordRules !== null ? $this->passwordRules : [new CApp_Auth_PasswordRule()];
    }

    /**
     * @param string $attribute
     *
     * @return $this
     */
    public function setPasswordAttribute($attribute) {
        $this->passwordAttribute = $attribute;

        return $this;
    }

    /**
     * Column used to look the user up.
     *
     * @param string $attribute
     *
     * @return $this
     */
    public function setEmailAttribute($attribute) {
        $this->emailAttribute = $attribute;

        return $this;
    }

    /**
     * Limit sendLink() calls per key, e.g. the client IP.
     *
     * @param string $key
     * @param int    $maxAttempts
     * @param int    $decaySeconds
     *
     * @return $this
     */
    public function throttle($key, $maxAttempts = 5, $decaySeconds = 3600) {
        $this->throttle = ['key' => 'password-reset:' . sha1((string) $key), 'maxAttempts' => (int) $maxAttempts, 'decaySeconds' => (int) $decaySeconds];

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
     * Seconds until sendLink() is allowed again for the throttle key, 0 when not limited.
     *
     * @return int
     */
    public function availableIn() {
        return $this->throttle ? (int) $this->limiter()->availableIn($this->throttle['key']) : 0;
    }

    /**
     * Send a reset link; the user's sendPasswordResetNotification() delivers it.
     *
     * @param string $email
     *
     * @return string RESET_LINK_SENT, INVALID_USER, RESET_THROTTLED or TOO_MANY_ATTEMPTS
     */
    public function sendLink($email) {
        $email = trim((string) $email);
        if ($this->throttle) {
            if ($this->limiter()->tooManyAttempts($this->throttle['key'], $this->throttle['maxAttempts'])) {
                return static::TOO_MANY_ATTEMPTS;
            }
            $this->limiter()->hit($this->throttle['key'], $this->throttle['decaySeconds']);
        }
        if ($email === '') {
            return CAuth_Password_Broker::INVALID_USER;
        }

        return $this->broker->sendResetLink([$this->emailAttribute => $email]);
    }

    /**
     * Validate `token`, `email`, `password` and `password_confirmation`, then store the new hash.
     *
     * @param array $input
     *
     * @throws CValidation_Exception
     *
     * @return string PASSWORD_RESET, INVALID_USER or INVALID_TOKEN
     */
    public function reset(array $input) {
        CValidation_Factory::instance()->make($input, [
            'token' => ['required', 'string'],
            'email' => ['required', 'string'],
            'password' => array_merge(['required', 'string'], $this->passwordRules(), ['confirmed']),
        ])->validate();

        $hasher = $this->hasher;
        $attribute = $this->passwordAttribute;
        $credentials = [
            $this->emailAttribute => trim((string) $input['email']),
            'token' => (string) $input['token'],
            'password' => (string) $input['password'],
        ];

        return $this->broker->reset($credentials, function ($user, $password) use ($hasher, $attribute, $input) {
            $user->forceFill([$attribute => $hasher->make($password)]);
            if (method_exists($user, 'setRememberToken')) {
                $user->setRememberToken(cstr::random(60));
            }
            $user->save();

            if (CApp_Auth::$resetUserPasswordsUsingCallback) {
                call_user_func(CApp_Auth::$resetUserPasswordsUsingCallback, $user, $input);
            }

            c::event(new CAuth_Event_PasswordReset($user));
        });
    }

    /**
     * Map statuses that reveal whether an account exists to RESET_LINK_SENT.
     *
     * @param string $status
     *
     * @return string
     */
    public static function publicStatus($status) {
        if ($status === CAuth_Password_Broker::INVALID_USER || $status === CAuth_Password_Broker::RESET_THROTTLED) {
            return CAuth_Password_Broker::RESET_LINK_SENT;
        }

        return $status;
    }

    /**
     * Link the reset email points to; override with CApp_Auth::createResetUrlUsing().
     *
     * @param CAuth_Contract_CanResetPasswordInterface $user
     * @param string                                   $token
     *
     * @return string
     */
    public static function resetUrl($user, $token) {
        if (CApp_Auth::$createResetUrlUsingCallback) {
            return call_user_func(CApp_Auth::$createResetUrlUsingCallback, $user, $token);
        }

        return c::url('auth/password/reset/' . $token) . '?email=' . rawurlencode($user->getEmailForPasswordReset());
    }

    /**
     * Send CApp_Auth_Mail_ResetPassword to the user.
     *
     * @param CAuth_Contract_CanResetPasswordInterface $user
     * @param string                                   $token
     *
     * @return void
     */
    public static function sendNotification($user, $token) {
        $broker = CF::config('auth.defaults.passwords');
        $minutes = (int) CF::config('auth.passwords.' . $broker . '.expire', 60);
        CEmail::to($user->getEmailForPasswordReset())->send(new CApp_Auth_Mail_ResetPassword(static::resetUrl($user, $token), $minutes));
    }
}
