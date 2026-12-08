<?php

use PHPUnit\Framework\TestCase;

class AuthBrowserSessionsTestGuard {
    public $user;

    public $logoutOtherDevicesCalls = [];

    public function user() {
        return $this->user;
    }

    public function logoutOtherDevices($password) {
        $this->logoutOtherDevicesCalls[] = $password;
    }
}

/**
 * Daftar dan cabut sesi browser lewat CApp_Auth_BrowserSessions, terhadap tabel sesi sqlite memory.
 */
class AuthBrowserSessionsTest extends TestCase {
    const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    /**
     * @var CSession_Handler_DatabaseSessionHandler
     */
    private $handler;

    protected function setUp(): void {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia pada PHP CLI yang aktif.');
        }
        CCarbon::setTestNow(CCarbon::parse('2026-12-08 10:00:00'));
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connection = new CDatabase_Connection_Pdo_SqliteConnection($pdo, '', '', ['driver' => 'sqlite']);
        $connection->setEventDispatcher(new CEvent_Dispatcher());
        $connection->getSchemaBuilder()->create('session', function (CDatabase_Schema_Blueprint $table) {
            $table->string('key')->primary();
            $table->integer('user_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity');
            $table->dateTime('created')->nullable();
            $table->dateTime('updated')->nullable();
        });
        $now = CCarbon::now()->getTimestamp();
        $connection->table('session')->insert([
            ['key' => 'sesi-ini', 'user_id' => 7, 'ip_address' => '10.0.0.1', 'user_agent' => self::CHROME, 'payload' => '', 'last_activity' => $now - 10],
            ['key' => 'sesi-hp', 'user_id' => 7, 'ip_address' => '10.0.0.2', 'user_agent' => '', 'payload' => '', 'last_activity' => $now - 600],
            ['key' => 'sesi-basi', 'user_id' => 7, 'ip_address' => '10.0.0.3', 'user_agent' => '', 'payload' => '', 'last_activity' => $now - 7201],
            ['key' => 'sesi-orang-lain', 'user_id' => 8, 'ip_address' => '10.0.0.4', 'user_agent' => '', 'payload' => '', 'last_activity' => $now],
        ]);
        $this->handler = new CSession_Handler_DatabaseSessionHandler($connection, 'session', 7200);
    }

    protected function tearDown(): void {
        CCarbon::setTestNow(null);
    }

    /**
     * @param int $id
     *
     * @return CAuth_GenericUser
     */
    private function user($id = 7) {
        return new CAuth_GenericUser(['id' => $id, 'password' => c::hash()->make('rahasia-uji')]);
    }

    /**
     * @return string[]
     */
    private function keys() {
        return $this->handler->getConnection()->table('session')->orderBy('key')->pluck('key')->all();
    }

    public function testListShowsActiveSessionsOfTheUserOnly() {
        $sessions = (new CApp_Auth_BrowserSessions($this->handler))->list($this->user(), 'sesi-ini');

        $this->assertCount(2, $sessions, 'sesi basi dan milik orang lain tidak ikut');
        $this->assertSame(['10.0.0.1', '10.0.0.2'], array_column($sessions, 'ipAddress'));
        $this->assertSame([true, false], array_column($sessions, 'current'));
        $this->assertSame('Chrome', $sessions[0]['browser']);
        $this->assertSame('Windows', $sessions[0]['platform']);
        $this->assertNull($sessions[1]['browser']);
        $this->assertSame(CCarbon::now()->getTimestamp() - 10, $sessions[0]['lastActive']->getTimestamp());
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $sessions[0]['id']);
        $this->assertStringNotContainsString('sesi-ini', json_encode($sessions), 'session id mentah tidak pernah keluar');
    }

    public function testRevokeOnlyTouchesTheUsersOwnSession() {
        $service = new CApp_Auth_BrowserSessions($this->handler);
        $phoneId = $service->list($this->user(), 'sesi-ini')[1]['id'];

        $this->assertFalse($service->revoke($this->user(8), $phoneId), 'pengguna lain tidak bisa mencabut');
        $this->assertFalse($service->revoke($this->user(), 'tidak-ada'));
        $this->assertTrue($service->revoke($this->user(), $phoneId));
        $this->assertSame(['sesi-basi', 'sesi-ini', 'sesi-orang-lain'], $this->keys());
    }

    public function testRevokeOthersChecksPasswordAndKeepsCurrentSession() {
        $service = new CApp_Auth_BrowserSessions($this->handler);
        $guard = new AuthBrowserSessionsTestGuard();
        $guard->user = $this->user();

        $this->assertFalse($service->revokeOthers($this->user(), 'salah', $guard, 'sesi-ini'));
        $this->assertCount(4, $this->keys());
        $this->assertSame([], $guard->logoutOtherDevicesCalls);

        $this->assertSame(2, $service->revokeOthers($guard->user, 'rahasia-uji', $guard, 'sesi-ini'));
        $this->assertSame(['sesi-ini', 'sesi-orang-lain'], $this->keys());
        $this->assertSame(['rahasia-uji'], $guard->logoutOtherDevicesCalls);
    }

    public function testUnsupportedDriver() {
        $service = new CApp_Auth_BrowserSessions(new CSession_Handler_ArraySessionHandler(120));

        $this->assertFalse($service->isSupported());
        $this->assertSame([], $service->list($this->user(), 'x'));
        $this->assertFalse($service->revoke($this->user(), 'x'));
        $this->assertTrue((new CApp_Auth_BrowserSessions($this->handler))->isSupported());
    }
}
