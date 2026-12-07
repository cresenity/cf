<?php

use PHPUnit\Framework\TestCase;

/**
 * Verifikasi email: URL bertanda tangan untuk path (signedUrl), CApp_Auth_EmailVerification
 * (kirim, verifikasi, throttle), MustVerifyEmailTrait yang dulu fatal, dan middleware EnsureEmailIsVerified.
 */
class AuthEmailVerificationFakeUser implements CAuth_Contract_HasVerifyEmailInterface {
    use CAuth_Concern_MustVerifyEmailTrait;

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

    public function freshTimestamp() {
        return CCarbon::now();
    }

    public function save() {
        $this->saves++;

        return true;
    }

    public function getAuthIdentifier() {
        return $this->attributes['id'];
    }
}

class AuthEmailVerificationTest extends TestCase {
    protected function tearDown(): void {
        CApp_Auth::createVerifyUrlUsing(null);
        CEvent::dispatcher()->forget(CAuth_Event_Verified::class);
        CEmail::forgetFake();
        CCarbon::setTestNow(null);
        parent::tearDown();
    }

    /**
     * @param array $attributes
     *
     * @return AuthEmailVerificationFakeUser
     */
    private function user(array $attributes = []) {
        return new AuthEmailVerificationFakeUser(array_merge(['id' => 7, 'email' => 'uji@example.com', 'email_verified_at' => null], $attributes));
    }

    /**
     * @param string $url
     *
     * @return CHTTP_Request
     */
    private function request($url) {
        return CHTTP_Request::create($url, 'GET');
    }

    public function testSignedUrlRoundTrip() {
        $url = c::url()->signedUrl('demo/path/1', ['b' => '2', 'a' => '1']);
        $this->assertMatchesRegularExpression('#/demo/path/1\?a=1&b=2&signature=[0-9a-f]{64}$#', $url, 'parameter diurutkan, signature terakhir');
        $this->assertTrue(c::url()->hasValidSignature($this->request($url)));
        $this->assertFalse(c::url()->hasValidSignature($this->request(str_replace('path/1', 'path/2', $url))), 'path diubah');
        $this->assertFalse(c::url()->hasValidSignature($this->request(str_replace('b=2', 'b=3', $url))), 'parameter diubah');

        $bare = c::url()->signedUrl('demo/path');
        $this->assertMatchesRegularExpression('#/demo/path\?signature=[0-9a-f]{64}$#', $bare);
        $this->assertTrue(c::url()->hasValidSignature($this->request($bare)));

        $relative = c::url()->signedUrl('/demo/path/', ['x' => '1'], null, false);
        $this->assertStringStartsWith('/demo/path?x=1&signature=', $relative);
        $this->assertTrue(c::url()->hasValidRelativeSignature($this->request($relative)));
    }

    public function testTemporarySignedUrlExpires() {
        CCarbon::setTestNow(CCarbon::parse('2026-12-08 10:00:00'));
        $url = c::url()->temporarySignedUrl('demo/path', CCarbon::now()->addMinutes(5));
        $this->assertTrue(c::url()->hasValidSignature($this->request($url)));
        CCarbon::setTestNow(CCarbon::parse('2026-12-08 10:06:00'));
        $this->assertFalse(c::url()->hasValidSignature($this->request($url)));
    }

    public function testSignatureIsReserved() {
        $this->expectException(InvalidArgumentException::class);
        c::url()->signedUrl('demo/path', ['signature' => 'x']);
    }

    public function testTraitSendsMailAndLinkVerifies() {
        CEmail::fake();
        $fired = [];
        CEvent::dispatcher()->listen(CAuth_Event_Verified::class, function ($event) use (&$fired) {
            $fired[] = $event->user;
        });
        $user = $this->user();

        $this->assertSame(CApp_Auth_EmailVerification::VERIFICATION_LINK_SENT, CApp_Auth_EmailVerification::make()->send($user));
        $url = null;
        CEmail::assertSent(function (CApp_Auth_Mail_VerifyEmail $mail) use (&$url) {
            $url = $mail->url;

            return $mail->hasTo('uji@example.com');
        });
        $this->assertStringContainsString('auth/email/verify/7/' . sha1('uji@example.com') . '?expires=', $url);

        $result = CApp_Auth_EmailVerification::make()->verify($user, '7', sha1('uji@example.com'), $this->request($url));
        $this->assertSame(CApp_Auth_EmailVerification::VERIFIED, $result);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame([$user], $fired);

        $this->assertSame(CApp_Auth_EmailVerification::ALREADY_VERIFIED, CApp_Auth_EmailVerification::make()->verify($user, '7', sha1('uji@example.com'), $this->request($url)));
        $this->assertCount(1, $fired);
    }

    public function testInvalidLinks() {
        $user = $this->user();
        $url = CApp_Auth_EmailVerification::verificationUrl($user);
        $service = CApp_Auth_EmailVerification::make();

        $this->assertSame(CApp_Auth_EmailVerification::INVALID_LINK, $service->verify($user, '8', sha1('uji@example.com'), $this->request($url)), 'id lain');
        $this->assertSame(CApp_Auth_EmailVerification::INVALID_LINK, $service->verify($user, '7', sha1('lain@example.com'), $this->request($url)), 'hash email lain');
        $this->assertSame(CApp_Auth_EmailVerification::INVALID_LINK, $service->verify($user, '7', sha1('uji@example.com'), $this->request(preg_replace('/signature=[0-9a-f]+/', 'signature=00', $url))), 'tanda tangan salah');
        $this->assertNull($user->email_verified_at);

        $unsigned = $this->request('https://app.test/verify');
        $this->assertSame(CApp_Auth_EmailVerification::INVALID_LINK, $service->verify($user, '7', sha1('uji@example.com'), $unsigned));
        $this->assertSame(CApp_Auth_EmailVerification::VERIFIED, $service->setCheckSignature(false)->verify($user, '7', sha1('uji@example.com'), $unsigned));
    }

    public function testSendSkipsVerifiedUserAndThrottles() {
        CEmail::fake();
        $this->assertSame(CApp_Auth_EmailVerification::ALREADY_VERIFIED, CApp_Auth_EmailVerification::make()->send($this->user(['email_verified_at' => '2026-12-01 00:00:00'])));
        CEmail::assertNothingSent();

        $limiter = new CCache_RateLimiter(new CCache_Repository(new CCache_Driver_ArrayDriver()));
        $service = CApp_Auth_EmailVerification::make()->setRateLimiter($limiter)->throttle('user:7', 1, 600);
        $this->assertSame(CApp_Auth_EmailVerification::VERIFICATION_LINK_SENT, $service->send($this->user()));
        $this->assertSame(CApp_Auth_EmailVerification::TOO_MANY_ATTEMPTS, $service->send($this->user()));
        $this->assertGreaterThan(0, $service->availableIn());
        CEmail::assertSentCount(1);
    }

    public function testVerifyUrlOverride() {
        CApp_Auth::createVerifyUrlUsing(function ($user) {
            return 'https://app.test/#/verify/' . $user->getAuthIdentifier();
        });
        $this->assertSame('https://app.test/#/verify/7', CApp_Auth_EmailVerification::verificationUrl($this->user()));
    }

    public function testDefaultMailRendersLink() {
        $html = (new CApp_Auth_Mail_VerifyEmail('https://app.test/verify/abc'))->render();
        $this->assertStringContainsString('https://app.test/verify/abc', $html);
    }

    /**
     * @param null|object $user
     * @param bool        $json
     *
     * @return array [nextCalled, response]
     */
    private function handleMiddleware($user, $json = false) {
        $server = $json ? ['HTTP_ACCEPT' => 'application/json'] : [];
        $request = CHTTP_Request::create('/app/home', 'GET', [], [], [], $server);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });
        $called = false;
        $response = (new CAuth_Middleware_EnsureEmailIsVerified())->handle($request, function () use (&$called) {
            $called = true;

            return 'next';
        }, 'app/verify');

        return [$called, $response];
    }

    public function testMiddleware() {
        list($called, $response) = $this->handleMiddleware($this->user(['email_verified_at' => '2026-12-01 00:00:00']));
        $this->assertTrue($called);
        $this->assertSame('next', $response);

        list($called, $response) = $this->handleMiddleware($this->user(), true);
        $this->assertFalse($called);
        $this->assertSame(403, $response->getStatusCode());

        list($called, $response) = $this->handleMiddleware($this->user());
        $this->assertFalse($called);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/app/verify', $response->headers->get('Location'));

        list($called) = $this->handleMiddleware(null);
        $this->assertFalse($called, 'tanpa user ikut ditolak');

        $this->assertSame(CAuth_Middleware_EnsureEmailIsVerified::class . ':app/verify', CAuth_Middleware_EnsureEmailIsVerified::redirectTo('app/verify'));
    }
}
