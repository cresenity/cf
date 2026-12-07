<?php

class CAuth_Event_Verified {
    use CQueue_Trait_SerializesModels;

    /**
     * The verified user.
     *
     * @var CAuth_Contract_HasVerifyEmailInterface
     */
    public $user;

    /**
     * @param CAuth_Contract_HasVerifyEmailInterface $user
     */
    public function __construct($user) {
        $this->user = $user;
    }
}
