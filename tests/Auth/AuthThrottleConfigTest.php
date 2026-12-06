<?php

use PHPUnit\Framework\TestCase;

/**
 * Batas percobaan login/2FA dari app.auth.throttle.* (default 5/60) dan opsi app.auth.lowercase_username.
 */
class AuthThrottleConfigChallengeForTest extends CApp_Auth_TwoFactorChallenge {
    public function __construct() {
    }

    public function limits() {
        return [$this->maxAttempts(), $this->decaySeconds()];
    }
}

class AuthThrottleConfigTest extends TestCase {
    /**
     * @var array
     */
    private $original = [];

    protected function setUp(): void {
        parent::setUp();
        foreach (['app.auth.throttle', 'app.auth.lowercase_username'] as $key) {
            $this->original[$key] = CConfig::repository()->get($key);
        }
    }

    protected function tearDown(): void {
        foreach ($this->original as $key => $value) {
            CConfig::repository()->set($key, $value);
        }
        parent::tearDown();
    }

    /**
     * @return CCache_RateLimiter
     */
    private function cacheLimiter() {
        return new CCache_RateLimiter(new CCache_Repository(new CCache_Driver_ArrayDriver()));
    }

    /**
     * @return CHTTP_Request
     */
    private function loginRequest(array $input = ['username' => 'Rina@Example.com']) {
        return CHTTP_Request::create('/login', 'POST', $input);
    }

    public function testLoginLimiterDefaultsToFiveAttemptsSixtySeconds() {
        CConfig::repository()->set('app.auth.throttle', null);
        $limiter = new CApp_Auth_LoginRateLimiter($this->cacheLimiter());

        $this->assertSame([5, 60], [$limiter->maxAttempts(), $limiter->decaySeconds()]);
        $request = $this->loginRequest();
        for ($i = 0; $i < 4; $i++) {
            $limiter->increment($request);
        }
        $this->assertFalse($limiter->tooManyAttempts($request));
        $limiter->increment($request);
        $this->assertTrue($limiter->tooManyAttempts($request));
    }

    public function testLoginLimiterReadsConfig() {
        CConfig::repository()->set('app.auth.throttle.login', ['max_attempts' => 2, 'decay_seconds' => 300]);
        $limiter = new CApp_Auth_LoginRateLimiter($this->cacheLimiter());

        $this->assertSame([2, 300], [$limiter->maxAttempts(), $limiter->decaySeconds()]);
        $request = $this->loginRequest();
        $limiter->increment($request);
        $this->assertFalse($limiter->tooManyAttempts($request));
        $limiter->increment($request);
        $this->assertTrue($limiter->tooManyAttempts($request));
        $this->assertGreaterThan(60, $limiter->availableIn($request));
    }

    public function testExplicitArgumentsWinOverConfig() {
        CConfig::repository()->set('app.auth.throttle.login', ['max_attempts' => 2, 'decay_seconds' => 300]);
        $limiter = new CApp_Auth_LoginRateLimiter($this->cacheLimiter(), 10, 30);

        $this->assertSame([10, 30], [$limiter->maxAttempts(), $limiter->decaySeconds()]);
    }

    public function testTwoFactorLimitsDefaultToConstantsAndReadConfig() {
        CConfig::repository()->set('app.auth.throttle', null);
        $challenge = new AuthThrottleConfigChallengeForTest();
        $this->assertSame([5, 60], $challenge->limits());

        CConfig::repository()->set('app.auth.throttle.two_factor', ['max_attempts' => 3, 'decay_seconds' => 120]);
        $this->assertSame([3, 120], $challenge->limits());
    }

    public function testCanonicalUsername() {
        $this->assertSame('rina@example.com', CApp_Auth::canonicalUsername('Rina@Example.COM'));
        $this->assertNull(CApp_Auth::canonicalUsername(null));
        $this->assertSame(['A'], CApp_Auth::canonicalUsername(['A']), 'bukan string dibiarkan');
    }

    public function testCanonicalizeActionLowercasesUsernameInput() {
        $request = $this->loginRequest(['username' => 'Rina@Example.com', 'password' => 'RahasiA']);
        $seen = null;

        (new CApp_Auth_Action_CanonicalizeUsername())->handle($request, function ($request) use (&$seen) {
            $seen = $request->only('username', 'password');
        });

        $this->assertSame(['username' => 'rina@example.com', 'password' => 'RahasiA'], $seen);
    }

    public function testCanonicalizeActionLeavesMissingUsernameAlone() {
        $request = $this->loginRequest(['password' => 'x']);

        (new CApp_Auth_Action_CanonicalizeUsername())->handle($request, function () {
        });

        $this->assertFalse($request->has('username'));
    }
}
