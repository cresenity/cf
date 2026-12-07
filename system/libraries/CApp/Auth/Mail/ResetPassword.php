<?php

/**
 * Default password reset email sent by CApp_Auth_PasswordReset::sendNotification().
 */
class CApp_Auth_Mail_ResetPassword extends CEmail_Mailable {
    /**
     * @var string
     */
    public $url;

    /**
     * @var int
     */
    public $minutes;

    /**
     * @param string $url
     * @param int    $minutes
     */
    public function __construct($url, $minutes = 60) {
        $this->url = $url;
        $this->minutes = (int) $minutes;
    }

    /**
     * @return CEmail_Mailable_Envelope
     */
    public function envelope() {
        return (new CEmail_Mailable_Envelope())->subject(c::__('Reset Password Notification'));
    }

    /**
     * @return CEmail_Mailable_Content
     */
    public function content() {
        $template = CEmail::template()->title(c::__('Reset Password Notification'));
        $column = $template->bodySection()->addColumn();
        $column->addText()->add(c::e(c::__('You are receiving this email because we received a password reset request for your account.')));
        $column->addButton()->setHref($this->url)->add(c::e(c::__('Reset Password')));
        $column->addText()->add(c::e(c::__('This password reset link will expire in :count minutes.', ['count' => $this->minutes])));
        $column->addText()->add(c::e(c::__('If you did not request a password reset, no further action is required.')));

        return (new CEmail_Mailable_Content())->template($template);
    }
}
