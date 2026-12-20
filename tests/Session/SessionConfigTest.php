<?php

use PHPUnit\Framework\TestCase;

/**
 * Normalisasi config sesi (nama upstream dan nama lama), extend() driver kustom, dan dua
 * perilaku lama handler yang dikunci (belum diperbaiki).
 */
class SessionConfigTest extends TestCase {
    public function testOlderKeysAlsoFillTheUpstreamNames() {
        $config = CSession_Config::normalize([
            'driver' => 'file',
            'storage' => '/tmp/sesi',
            'name' => 'cfsession',
            'encryption' => false,
            'httponly' => true,
            'gc_probability' => 2,
            'expiration' => 7200,
        ]);

        $this->assertSame('/tmp/sesi', $config['files']);
        $this->assertSame('cfsession', $config['cookie']);
        $this->assertFalse($config['encrypt']);
        $this->assertTrue($config['http_only']);
        $this->assertSame(2, $config['lottery']);
        $this->assertEquals(120, $config['lifetime']);
        $this->assertSame(7200, $config['expiration']);
    }

    public function testUpstreamKeysWinOverOlderKeys() {
        $config = CSession_Config::normalize([
            'driver' => 'database',
            'storage' => 'default',
            'connection' => 'sesi',
            'name' => 'cfsession',
            'cookie' => 'app_session',
            'encryption' => false,
            'encrypt' => true,
            'expiration' => 7200,
            'lifetime' => 30,
            'gc_probability' => 2,
            'lottery' => [1, 50],
        ]);

        $this->assertSame('sesi', $config['storage']);
        $this->assertSame('app_session', $config['name']);
        $this->assertTrue($config['encryption']);
        $this->assertSame(1800, $config['expiration'], 'lifetime dalam menit, expiration dalam detik');
        $this->assertSame([1, 50], $config['gc_probability']);
    }

    public function testANullUpstreamKeyDoesNotOverride() {
        $config = CSession_Config::normalize(['name' => 'cfsession', 'cookie' => null]);

        $this->assertSame('cfsession', $config['name']);
    }

    public function testStorageKeyPerDriver() {
        $this->assertSame('files', CSession_Config::storageKeyFor('native'));
        $this->assertSame('connection', CSession_Config::storageKeyFor('redis'));
        $this->assertSame('store', CSession_Config::storageKeyFor('memcached'));
        $this->assertNull(CSession_Config::storageKeyFor('cookie'));
        $this->assertSame(['driver' => 'cookie', 'storage' => 'x'], CSession_Config::normalize(['driver' => 'cookie', 'storage' => 'x']));
    }

    public function testExtendRegistersACustomDriver() {
        $received = null;
        CSession::manager()->extend('uji-kustom', function ($config, $driver) use (&$received) {
            $received = [$driver, isset($config['expiration'])];

            return new CSession_Handler_NullSessionHandler();
        });

        $handler = CSession::manager()->driver('uji-kustom');

        $this->assertInstanceOf(CSession_Handler_NullSessionHandler::class, $handler);
        $this->assertSame(['uji-kustom', true], $received, 'callback menerima config dan nama driver');
    }

    /**
     * Perilaku saat ini (belum diperbaiki): handler cookie menganggap argumennya menit, padahal
     * Factory mengirim `expiration` dalam detik, sehingga sesi cookie berlaku 60x lebih lama.
     */
    public function testCookieHandlerCurrentlyTreatsSecondsAsMinutes() {
        $cookie = CHTTP::cookie();
        $handler = new CSession_Handler_CookieSessionHandler($cookie, 7200);

        $handler->write('uji-sesi-cookie', 'isi');
        $queued = $cookie->queued('uji-sesi-cookie');
        $cookie->unqueue('uji-sesi-cookie');

        $payload = json_decode($queued->getValue(), true);
        $this->assertGreaterThan(time() + 7200 * 59, $payload['expires']);
    }

    /**
     * Perilaku saat ini (belum diperbaiki): ArraySessionHandler menerima menit, Factory mengirim detik.
     */
    public function testArrayHandlerCurrentlyReceivesSecondsAsMinutes() {
        $handler = new CSession_Handler_ArraySessionHandler(7200);
        $handler->write('uji', 'isi');
        CCarbon::setTestNow(CCarbon::now()->addHours(3));

        try {
            $this->assertSame('isi', $handler->read('uji'), 'masih terbaca 3 jam kemudian walau expiration 7200 detik');
        } finally {
            CCarbon::setTestNow();
        }
    }
}
