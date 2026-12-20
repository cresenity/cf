<?php

use PHPUnit\Framework\TestCase;

class AuthLoginThrottleTest extends TestCase {
    /**
     * @param string $identifier
     * @param array  $options
     *
     * @return CAuth_LoginThrottle
     */
    private function throttle($identifier, array $options = []) {
        return CAuth_LoginThrottle::make('test', $identifier, array_merge([
            'store' => 'array',
            'ip' => '10.0.0.' . crc32($identifier) % 250,
            'maxAttempts' => 3,
            'maxIpFailures' => 5,
            'decaySeconds' => 600,
        ], $options));
    }

    public function testAttemptIsRefusedAfterTheAccountLimit() {
        $throttle = $this->throttle('akun-' . uniqid());
        $result = [];
        for ($i = 0; $i < 5; $i++) {
            $result[] = $throttle->attempt();
        }

        $this->assertSame([true, true, true, false, false], $result, 'percobaan melewati batas akun masih diloloskan');
        $this->assertGreaterThan(0, $throttle->retryAfter());
        $this->assertTrue($throttle->isLocked());
    }

    public function testIdentifierIsCaseAndSpaceInsensitive() {
        $id = 'Rina-' . uniqid();
        $a = $this->throttle($id);
        $b = $this->throttle('  ' . strtoupper($id) . ' ', ['ip' => '10.9.9.9']);

        $this->assertSame($a->accountKey(), $b->accountKey());
    }

    public function testSucceededClearsTheAccountButKeepsTheIpCounter() {
        $ip = '10.1.1.' . rand(1, 250) . uniqid();
        $throttle = $this->throttle('akun-' . uniqid(), ['ip' => $ip]);
        $throttle->attempt();
        $throttle->attempt();
        $throttle->failed();
        $throttle->succeeded();
        $limiter = new CCache_RateLimiter(CCache::store('array'));

        $this->assertSame(0, (int) $limiter->attempts($throttle->accountKey()), 'penghitung akun tidak dibersihkan');
        $this->assertSame(1, (int) $limiter->attempts($throttle->ipKey()), 'penghitung IP ikut dibersihkan');
    }

    public function testIpFailuresLockEveryAccountFromThatIp() {
        $ip = '10.2.2.' . uniqid();
        for ($i = 0; $i < 5; $i++) {
            $throttle = $this->throttle('sapuan-' . $i . uniqid(), ['ip' => $ip]);
            $this->assertTrue($throttle->attempt());
            $throttle->failed();
        }
        $victim = $this->throttle('korban-' . uniqid(), ['ip' => $ip]);

        $this->assertFalse($victim->attempt(), 'sapuan banyak akun dari satu IP tidak terkunci');
    }

    public function testDifferentScopesDoNotShareCounters() {
        $id = 'akun-' . uniqid();
        $web = $this->throttle($id);
        $api = CAuth_LoginThrottle::make('other', $id, ['store' => 'array', 'ip' => '10.3.3.3']);

        $this->assertNotSame($web->accountKey(), $api->accountKey());
    }
}
