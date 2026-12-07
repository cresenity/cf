<?php

/**
 * Default email verification message sent by CApp_Auth_EmailVerification.
 */
class CApp_Auth_Mail_VerifyEmail extends CEmail_Mailable {
    /**
     * @var string
     */
    public $url;

    /**
     * @param string $url
     */
    public function __construct($url) {
        $this->url = $url;
    }

    /**
     * @return CEmail_Mailable_Envelope
     */
    public function envelope() {
        return (new CEmail_Mailable_Envelope())->subject(c::__('Verify Email Address'));
    }

    /**
     * @return CEmail_Mailable_Content
     */
    public function content() {
        $template = CEmail::template()->title(c::__('Verify Email Address'));
        $column = $template->bodySection()->addColumn();
        $column->addText()->add(c::e(c::__('Please click the button below to verify your email address.')));
        $column->addButton()->setHref($this->url)->add(c::e(c::__('Verify Email Address')));
        $column->addText()->add(c::e(c::__('If you did not create an account, no further action is required.')));

        return (new CEmail_Mailable_Content())->template($template);
    }
}
