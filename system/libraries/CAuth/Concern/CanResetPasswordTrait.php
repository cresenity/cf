<?php

/**
 * Default CAuth_Contract_CanResetPasswordInterface implementation for a user model.
 */
trait CAuth_Concern_CanResetPasswordTrait {
    /**
     * @return string
     */
    public function getEmailForPasswordReset() {
        return $this->email;
    }

    /**
     * @param string $token
     *
     * @return void
     */
    public function sendPasswordResetNotification($token) {
        CApp_Auth_PasswordReset::sendNotification($this, $token);
    }
}
