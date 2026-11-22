<?php

use PHPUnit\Framework\TestCase;

/**
 * CApp_Auth_Action_UpdateUserPassword: cek password lama, aturan password baru + konfirmasi,
 * simpan hash, hook efek samping, event, dan cabut sesi lain hanya untuk user yang sedang login.
 */
class AuthUpdateUserPasswordFakeUser implements CAuth_AuthenticatableInterface {
    public $attributes;

    public $saves = 0;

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

    public function getAuthIdentifierName() {
        return 'id';
    }

    public function getAuthIdentifier() {
        return $this->attributes['id'];
    }

    public function getAuthPassword() {
        return $this->attributes['password'];
    }

    public function getRememberToken() {
        return null;
    }

    public function setRememberToken($value) {
    }

    public function getRememberTokenName() {
        return 'remember_token';
    }
}

class AuthUpdateUserPasswordFakeGuard {
    public $user;

    public $logoutCalls = [];

    public function user() {
        return $this->user;
    }

    public function logoutOtherDevices($password, $attribute = 'password') {
        $this->logoutCalls[] = [$password, $attribute];
    }
}

class AuthUpdateUserPasswordTest extends TestCase {
    /**
     * @var CCrypt_HasherInterface
     */
    private $hasher;

    protected function setUp(): void {
        parent::setUp();
        $this->hasher = new CCrypt_Hasher_Md5Hasher();
    }

    protected function tearDown(): void {
        CApp_Auth::updateUserPasswordsUsing(null);
        CEvent::dispatcher()->forget(CAuth_Event_PasswordUpdated::class);
        parent::tearDown();
    }

    /**
     * @return AuthUpdateUserPasswordFakeUser
     */
    private function user() {
        return new AuthUpdateUserPasswordFakeUser(['id' => 7, 'password' => $this->hasher->make('lama-rahasia')]);
    }

    /**
     * @param CApp_Auth_Action_UpdateUserPassword $action
     * @param mixed                               $user
     * @param array                               $input
     *
     * @return array
     */
    private function errors($action, $user, array $input) {
        try {
            $action->update($user, $input);
        } catch (CValidation_Exception $e) {
            return $e->errors();
        }
        $this->fail('harus melempar CValidation_Exception');
    }

    public function testUpdatesHashAndFiresEvent() {
        $user = $this->user();
        $fired = [];
        CEvent::dispatcher()->listen(CAuth_Event_PasswordUpdated::class, function ($event) use (&$fired) {
            $fired[] = $event->user;
        });

        (new CApp_Auth_Action_UpdateUserPassword($this->hasher))->update($user, [
            'current_password' => 'lama-rahasia',
            'password' => 'baru-rahasia',
            'password_confirmation' => 'baru-rahasia',
        ]);

        $this->assertTrue($this->hasher->check('baru-rahasia', $user->password));
        $this->assertSame(1, $user->saves);
        $this->assertSame([$user], $fired);
    }

    public function testWrongCurrentPasswordIsRejected() {
        $user = $this->user();
        $errors = $this->errors(new CApp_Auth_Action_UpdateUserPassword($this->hasher), $user, [
            'current_password' => 'salah',
            'password' => 'baru-rahasia',
            'password_confirmation' => 'baru-rahasia',
        ]);

        $this->assertSame(['current_password'], array_keys($errors));
        $this->assertSame(0, $user->saves);
    }

    public function testMissingFieldsAndConfirmationMismatch() {
        $action = new CApp_Auth_Action_UpdateUserPassword($this->hasher);

        $this->assertEqualsCanonicalizing(['current_password', 'password'], array_keys($this->errors($action, $this->user(), [])));
        $this->assertSame(['password'], array_keys($this->errors($action, $this->user(), [
            'current_password' => 'lama-rahasia',
            'password' => 'baru-rahasia',
            'password_confirmation' => 'beda',
        ])));
    }

    public function testDefaultRuleRequiresEightCharacters() {
        $errors = $this->errors(new CApp_Auth_Action_UpdateUserPassword($this->hasher), $this->user(), [
            'current_password' => 'lama-rahasia',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]);

        $this->assertSame(['password'], array_keys($errors));
    }

    public function testCustomRulesReplaceDefault() {
        $action = (new CApp_Auth_Action_UpdateUserPassword($this->hasher))->setPasswordRules(['min:4', 'regex:/[0-9]/']);

        $this->assertSame(['password'], array_keys($this->errors($action, $this->user(), [
            'current_password' => 'lama-rahasia',
            'password' => 'abcdef',
            'password_confirmation' => 'abcdef',
        ])));

        $user = $this->user();
        $action->update($user, ['current_password' => 'lama-rahasia', 'password' => 'ab12', 'password_confirmation' => 'ab12']);
        $this->assertTrue($this->hasher->check('ab12', $user->password));
    }

    public function testCallbackRunsAfterSaveAndCustomAttribute() {
        $calls = [];
        CApp_Auth::updateUserPasswordsUsing(function ($user, $input) use (&$calls) {
            $calls[] = [$user->saves, $input['password']];
        });
        $user = $this->user();

        (new CApp_Auth_Action_UpdateUserPassword($this->hasher))->setPasswordAttribute('secret')->update($user, [
            'current_password' => 'lama-rahasia',
            'password' => 'baru-rahasia',
            'password_confirmation' => 'baru-rahasia',
        ]);

        $this->assertSame([[1, 'baru-rahasia']], $calls);
        $this->assertTrue($this->hasher->check('baru-rahasia', $user->secret));
        $this->assertTrue($this->hasher->check('lama-rahasia', $user->password), 'kolom password tidak disentuh');
    }

    public function testLogoutOtherDevicesOnlyForCurrentUser() {
        $input = ['current_password' => 'lama-rahasia', 'password' => 'baru-rahasia', 'password_confirmation' => 'baru-rahasia'];
        $guard = new AuthUpdateUserPasswordFakeGuard();
        $user = $this->user();

        (new CApp_Auth_Action_UpdateUserPassword($this->hasher, $guard))->update($user, $input);
        $this->assertSame([], $guard->logoutCalls, 'default tidak mencabut sesi');

        $guard->user = new AuthUpdateUserPasswordFakeUser(['id' => 99, 'password' => 'x']);
        (new CApp_Auth_Action_UpdateUserPassword($this->hasher, $guard))->logoutOtherDevices()->update($this->user(), $input);
        $this->assertSame([], $guard->logoutCalls, 'user lain yang sedang login tidak ikut');

        $user = $this->user();
        $guard->user = $user;
        (new CApp_Auth_Action_UpdateUserPassword($this->hasher, $guard))->logoutOtherDevices()->update($user, $input);
        $this->assertSame([['baru-rahasia', 'password']], $guard->logoutCalls);
    }
}
