<?php

use PHPUnit\Framework\TestCase;

/**
 * CApp_Auth_PasswordReset: kirim tautan (throttle per kunci), reset dengan validasi, hash, remember
 * token, hook, event; URL dan email bawaan; trait CanResetPassword.
 */
class AuthPasswordResetFakeUser implements CAuth_Contract_CanResetPasswordInterface {
    use CAuth_Concern_CanResetPasswordTrait;

    public $attributes;

    public $saves = 0;

    public $rememberToken;

    public function __construct(array $attributes) {
        $this->attributes = $attributes;
    }

    public function __get($key) {
        return array_key_exists($key, $this->attributes) ? $this->attributes[$key] : null;
    }

    public function forceFill(array $attributes) {
        $this->attributes = array_merge($this->attributes, $attributes);

        return $this;
    }

    public function save() {
        $this->saves++;

        return true;
    }

    public function setRememberToken($value) {
        $this->rememberToken = $value;
    }
}

class AuthPasswordResetFakeBroker implements CAuth_Contract_PasswordBrokerInterface {
    public $user;

    public $result;

    public $calls = [];

    public function sendResetLink(array $credentials, $callback = null) {
        $this->calls[] = ['send', $credentials];

        return $this->result ?: self::RESET_LINK_SENT;
    }

    public function reset(array $credentials, $callback) {
        $this->calls[] = ['reset', $credentials];
        if ($this->result) {
            return $this->result;
        }
        $callback($this->user, $credentials['password']);

        return self::PASSWORD_RESET;
    }
}

class AuthPasswordResetTest extends TestCase {
    /**
     * @var CCrypt_HasherInterface
     */
    private $hasher;

    /**
     * @var AuthPasswordResetFakeBroker
     */
    private $broker;

    protected function setUp(): void {
        parent::setUp();
        $this->hasher = new CCrypt_Hasher_Md5Hasher();
        $this->broker = new AuthPasswordResetFakeBroker();
        $this->broker->user = new AuthPasswordResetFakeUser(['email' => 'uji@example.com', 'password' => 'lama']);
    }

    protected function tearDown(): void {
        CApp_Auth::resetUserPasswordsUsing(null);
        CApp_Auth::createResetUrlUsing(null);
        CEvent::dispatcher()->forget(CAuth_Event_PasswordReset::class);
        CEmail::forgetFake();
        parent::tearDown();
    }

    /**
     * @return CApp_Auth_PasswordReset
     */
    private function service() {
        return new CApp_Auth_PasswordReset($this->broker, $this->hasher);
    }

    /**
     * @param array $input
     *
     * @return array
     */
    private function errors(array $input) {
        try {
            $this->service()->reset($input);
        } catch (CValidation_Exception $e) {
            return $e->errors();
        }
        $this->fail('harus melempar CValidation_Exception');
    }

    /**
     * @return array
     */
    private function validInput() {
        return ['token' => 'tok', 'email' => ' uji@example.com ', 'password' => 'baru-rahasia', 'password_confirmation' => 'baru-rahasia'];
    }

    public function testResetStoresHashRunsHookAndFiresEvent() {
        $fired = [];
        CEvent::dispatcher()->listen(CAuth_Event_PasswordReset::class, function ($event) use (&$fired) {
            $fired[] = $event->user;
        });
        $hook = [];
        CApp_Auth::resetUserPasswordsUsing(function ($user, $input) use (&$hook) {
            $hook[] = [$user->saves, $input['password']];
        });
        $user = $this->broker->user;

        $this->assertSame(CAuth_Password_Broker::PASSWORD_RESET, $this->service()->reset($this->validInput()));

        $this->assertSame([['reset', ['email' => 'uji@example.com', 'token' => 'tok', 'password' => 'baru-rahasia']]], $this->broker->calls);
        $this->assertTrue($this->hasher->check('baru-rahasia', $user->password));
        $this->assertSame(60, strlen($user->rememberToken), 'remember token baru supaya sesi "ingat saya" lama tidak berlaku');
        $this->assertSame(1, $user->saves);
        $this->assertSame([[1, 'baru-rahasia']], $hook);
        $this->assertSame([$user], $fired);
    }

    public function testInvalidTokenLeavesUserUntouched() {
        $this->broker->result = CAuth_Password_Broker::INVALID_TOKEN;

        $this->assertSame(CAuth_Password_Broker::INVALID_TOKEN, $this->service()->reset($this->validInput()));
        $this->assertSame('lama', $this->broker->user->password);
        $this->assertSame(0, $this->broker->user->saves);
    }

    public function testValidationRunsBeforeBroker() {
        $this->assertEqualsCanonicalizing(['token', 'email', 'password'], array_keys($this->errors([])));
        $this->assertSame(['password'], array_keys($this->errors(array_merge($this->validInput(), ['password_confirmation' => 'beda']))));
        $this->assertSame(['password'], array_keys($this->errors(array_merge($this->validInput(), ['password' => 'pendek', 'password_confirmation' => 'pendek']))));
        $this->assertSame([], $this->broker->calls);
    }

    public function testCustomRulesAndAttributes() {
        $service = $this->service()->setPasswordRules(['min:4'])->setPasswordAttribute('secret')->setEmailAttribute('username');
        $service->reset(array_merge($this->validInput(), ['email' => 'uji', 'password' => 'ab12', 'password_confirmation' => 'ab12']));

        $this->assertSame('uji', $this->broker->calls[0][1]['username']);
        $this->assertTrue($this->hasher->check('ab12', $this->broker->user->secret));
        $this->assertSame('lama', $this->broker->user->password);
    }

    public function testSendLinkPassesEmailAndSkipsEmptyInput() {
        $this->assertSame(CAuth_Password_Broker::RESET_LINK_SENT, $this->service()->sendLink(' uji@example.com '));
        $this->assertSame(CAuth_Password_Broker::INVALID_USER, $this->service()->sendLink('  '));
        $this->assertSame([['send', ['email' => 'uji@example.com']]], $this->broker->calls);
    }

    public function testSendLinkThrottlePerKey() {
        $limiter = new CCache_RateLimiter(new CCache_Repository(new CCache_Driver_ArrayDriver()));
        $service = $this->service()->setRateLimiter($limiter)->throttle('10.0.0.1', 2, 3600);

        $this->assertSame(CAuth_Password_Broker::RESET_LINK_SENT, $service->sendLink('uji@example.com'));
        $this->assertSame(CAuth_Password_Broker::INVALID_USER, $service->sendLink(''), 'input kosong tetap dihitung');
        $this->assertSame(CApp_Auth_PasswordReset::TOO_MANY_ATTEMPTS, $service->sendLink('uji@example.com'));
        $this->assertCount(1, $this->broker->calls);
        $this->assertGreaterThan(0, $service->availableIn());

        $other = $this->service()->setRateLimiter($limiter)->throttle('10.0.0.2', 2, 3600);
        $this->assertSame(CAuth_Password_Broker::RESET_LINK_SENT, $other->sendLink('uji@example.com'), 'kunci lain tidak ikut tertahan');
        $this->assertSame(0, $this->service()->availableIn(), 'tanpa throttle selalu 0');
    }

    public function testPublicStatusHidesWhetherAccountExists() {
        $this->assertSame(CAuth_Password_Broker::RESET_LINK_SENT, CApp_Auth_PasswordReset::publicStatus(CAuth_Password_Broker::INVALID_USER));
        $this->assertSame(CAuth_Password_Broker::RESET_LINK_SENT, CApp_Auth_PasswordReset::publicStatus(CAuth_Password_Broker::RESET_THROTTLED));
        $this->assertSame(CApp_Auth_PasswordReset::TOO_MANY_ATTEMPTS, CApp_Auth_PasswordReset::publicStatus(CApp_Auth_PasswordReset::TOO_MANY_ATTEMPTS));
        $this->assertSame(CAuth_Password_Broker::INVALID_TOKEN, CApp_Auth_PasswordReset::publicStatus(CAuth_Password_Broker::INVALID_TOKEN));
    }

    public function testResetUrlDefaultAndOverride() {
        $user = new AuthPasswordResetFakeUser(['email' => 'a+b@example.com']);
        $url = CApp_Auth_PasswordReset::resetUrl($user, 'tok123');
        $this->assertStringContainsString('auth/password/reset/tok123?email=a%2Bb%40example.com', $url);

        CApp_Auth::createResetUrlUsing(function ($user, $token) {
            return 'https://app.test/reset#' . $token . '/' . $user->getEmailForPasswordReset();
        });
        $this->assertSame('https://app.test/reset#tok123/a+b@example.com', CApp_Auth_PasswordReset::resetUrl($user, 'tok123'));
    }

    public function testTraitSendsDefaultMail() {
        CEmail::fake();
        CApp_Auth::createResetUrlUsing(function ($user, $token) {
            return 'https://app.test/reset/' . $token;
        });
        $user = new AuthPasswordResetFakeUser(['email' => 'uji@example.com']);

        $this->assertSame('uji@example.com', $user->getEmailForPasswordReset());
        $user->sendPasswordResetNotification('tok123');

        CEmail::assertSent(function (CApp_Auth_Mail_ResetPassword $mail) {
            return $mail->hasTo('uji@example.com') && $mail->url === 'https://app.test/reset/tok123';
        });
    }

    public function testDefaultMailRendersLink() {
        $mail = new CApp_Auth_Mail_ResetPassword('https://app.test/reset/tok123', 15);
        $html = $mail->render();

        $this->assertStringContainsString('https://app.test/reset/tok123', $html);
        $this->assertStringContainsString('15', $html);
    }
}
