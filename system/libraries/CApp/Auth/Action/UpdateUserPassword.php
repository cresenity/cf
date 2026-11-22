<?php

/**
 * Change a user's password after checking the current one. Opens no transaction; the caller owns it.
 */
class CApp_Auth_Action_UpdateUserPassword {
    /**
     * @var CCrypt_HasherInterface
     */
    protected $hasher;

    /**
     * @var null|CAuth_Contract_GuardInterface
     */
    protected $guard;

    /**
     * @var null|array
     */
    protected $passwordRules;

    /**
     * @var string
     */
    protected $passwordAttribute = 'password';

    /**
     * @var bool
     */
    protected $logoutOtherDevices = false;

    /**
     * @param CCrypt_HasherInterface             $hasher
     * @param null|CAuth_Contract_GuardInterface $guard  needed only for logoutOtherDevices()
     */
    public function __construct(CCrypt_HasherInterface $hasher, $guard = null) {
        $this->hasher = $hasher;
        $this->guard = $guard;
    }

    /**
     * @param null|CAuth_Contract_GuardInterface $guard defaults to the app guard
     *
     * @return static
     */
    public static function make($guard = null) {
        $guard = $guard ?: c::app()->auth()->guard();

        return new static($guard->getProvider()->hasher(), $guard);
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
     * End the user's other sessions; requires the AuthenticateSession middleware.
     *
     * @param bool $logout
     *
     * @return $this
     */
    public function logoutOtherDevices($logout = true) {
        $this->logoutOtherDevices = (bool) $logout;

        return $this;
    }

    /**
     * Validate `current_password`, `password` and `password_confirmation`, then store the new hash.
     *
     * @param CAuth_AuthenticatableInterface $user
     * @param array                          $input
     *
     * @throws CValidation_Exception
     *
     * @return void
     */
    public function update($user, array $input) {
        $hasher = $this->hasher;
        $validator = CValidation_Factory::instance()->make($input, [
            'current_password' => ['required', 'string'],
            'password' => array_merge(['required', 'string'], $this->passwordRules(), ['confirmed']),
        ]);
        $validator->after(function ($validator) use ($hasher, $user, $input) {
            $current = isset($input['current_password']) ? $input['current_password'] : null;
            if (is_string($current) && $current !== '' && !$hasher->check($current, $user->getAuthPassword())) {
                $validator->errors()->add('current_password', c::__('The provided password does not match your current password.'));
            }
        });
        $validator->validate();

        $password = $input['password'];
        $user->forceFill([$this->passwordAttribute => $hasher->make($password)])->save();

        if (CApp_Auth::$updateUserPasswordsUsingCallback) {
            call_user_func(CApp_Auth::$updateUserPasswordsUsingCallback, $user, $input);
        }

        if ($this->logoutOtherDevices && $this->shouldLogoutOtherDevices($user)) {
            $this->guard->logoutOtherDevices($password, $this->passwordAttribute);
        }

        c::event(new CAuth_Event_PasswordUpdated($user));
    }

    /**
     * @param CAuth_AuthenticatableInterface $user
     *
     * @return bool
     */
    protected function shouldLogoutOtherDevices($user) {
        if (!$this->guard || !method_exists($this->guard, 'logoutOtherDevices')) {
            return false;
        }
        $current = $this->guard->user();

        return $current && $current->getAuthIdentifier() == $user->getAuthIdentifier();
    }
}
