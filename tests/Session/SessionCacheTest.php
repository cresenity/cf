<?php

use PHPUnit\Framework\TestCase;

/**
 * Store::cache(), driver sesi apc/memcached/dynamodb lewat handler cache, SQL session:table,
 * dan StoreEncrypted.
 */
class SessionCacheTest extends TestCase {
    /**
     * @return CSession_Store
     */
    private function makeSession(SessionHandlerInterface $handler = null, $id = null) {
        $session = new CSession_Store('nama_sesi', $handler ?: new CSession_Handler_ArraySessionHandler(10), $id);
        $session->start();

        return $session;
    }

    public function testCacheKeepsItemsInsideTheSession() {
        $session = $this->makeSession();
        $session->cache()->put('kunci', 'nilai', 60);

        $this->assertSame('nilai', $session->cache()->get('kunci'));
        $this->assertSame('nilai', $session->get('_cache.kunci.value'));
        $this->assertSame($session->cache(), $session->cache(), 'repository dipakai ulang');
    }

    public function testForeverItemHasNoExpiry() {
        $session = $this->makeSession();
        $session->cache()->forever('kunci', 'nilai');

        $this->assertSame(0, $session->get('_cache.kunci.expiresAt'));
        $this->assertSame('nilai', $session->cache()->get('kunci'));
    }

    public function testAnExpiredItemIsMissingAndRemoved() {
        $session = $this->makeSession();
        $session->put('_cache.kunci', ['value' => 'basi', 'expiresAt' => time() - 1]);

        $this->assertNull($session->cache()->get('kunci'));
        $this->assertFalse($session->exists('_cache.kunci'));
    }

    public function testIncrementAndDecrement() {
        $session = $this->makeSession();

        $this->assertSame(1, $session->cache()->increment('hit'));
        $this->assertSame(4, $session->cache()->increment('hit', 3));
        $this->assertSame(2, $session->cache()->decrement('hit', 2));
    }

    public function testRememberComputesOnce() {
        $session = $this->makeSession();
        $calls = 0;
        $callback = function () use (&$calls) {
            $calls++;

            return 'hasil';
        };

        $session->cache()->remember('kunci', 60, $callback);
        $this->assertSame('hasil', $session->cache()->remember('kunci', 60, $callback));
        $this->assertSame(1, $calls);
    }

    public function testFlushClearsOnlyTheCache() {
        $session = $this->makeSession();
        $session->put('lain', 'tetap');
        $session->cache()->put('kunci', 'nilai', 60);
        $session->cache()->flush();

        $this->assertNull($session->cache()->get('kunci'));
        $this->assertSame('tetap', $session->get('lain'));
    }

    public function testCacheSurvivesASaveAndReload() {
        $handler = new CSession_Handler_ArraySessionHandler(10);
        $session = $this->makeSession($handler);
        $session->cache()->put('kunci', 'nilai', 60);
        $session->save();

        $reloaded = $this->makeSession($handler, $session->getId());
        $this->assertSame('nilai', $reloaded->cache()->get('kunci'));
    }

    public function testSessionCacheStoreIsConfigured() {
        $this->assertSame('session', CF::config('cache.stores.session.driver'));
    }

    /**
     * @dataProvider cacheBasedDriverProvider
     */
    public function testCacheBackedSessionDriversUseTheCacheHandler($method) {
        $factory = CSession_Factory::instance();
        $property = new ReflectionProperty(CSession_Factory::class, 'config');
        $property->setAccessible(true);
        $original = $property->getValue($factory);
        $property->setValue($factory, ['storage' => 'array', 'expiration' => 60]);

        try {
            $handler = $factory->$method();
        } finally {
            $property->setValue($factory, $original);
        }

        $this->assertInstanceOf(CSession_Handler_CacheBasedSessionHandler::class, $handler);
        $handler->write('abc', 'isi');
        $this->assertSame('isi', $handler->read('abc'));
    }

    /**
     * @return array
     */
    public function cacheBasedDriverProvider() {
        return [
            ['createApcDriver'],
            ['createMemcachedDriver'],
            ['createDynamodbDriver'],
        ];
    }

    public function testSessionTableSqlMatchesTheDatabaseHandlerColumns() {
        $sql = CConsole_Command_Session_TableCommand::createTableSql('sesi`x');

        $this->assertStringContainsString('CREATE TABLE `sesix`', $sql);
        foreach (['key', 'payload', 'last_activity', 'user_id', 'ip_address', 'user_agent', 'created', 'updated', 'status'] as $column) {
            $this->assertStringContainsString('`' . $column . '`', $sql);
        }
        $this->assertStringContainsString('UNIQUE KEY `uq_key` (`key`)', $sql);
    }

    public function testEncryptedStoreRoundTripsAndStoresCiphertext() {
        $handler = new CSession_Handler_ArraySessionHandler(10);
        $encrypter = new CCrypt_Encrypter(CCrypt_Encrypter::generateKey('aes-256-cbc'), 'aes-256-cbc');
        $session = new CSession_StoreEncrypted('nama_sesi', $handler, $encrypter);
        $session->start();
        $session->put('rahasia', 'nilai-polos');
        $session->save();

        $this->assertStringNotContainsString('nilai-polos', $handler->read($session->getId()));

        $reloaded = new CSession_StoreEncrypted('nama_sesi', $handler, $encrypter, $session->getId());
        $reloaded->start();
        $this->assertSame('nilai-polos', $reloaded->get('rahasia'));
    }

    public function testEncryptedStoreStartsEmptyWithAnotherKey() {
        $handler = new CSession_Handler_ArraySessionHandler(10);
        $session = new CSession_StoreEncrypted('nama_sesi', $handler, new CCrypt_Encrypter(CCrypt_Encrypter::generateKey('aes-256-cbc'), 'aes-256-cbc'));
        $session->start();
        $session->put('rahasia', 'nilai');
        $session->save();

        $other = new CSession_StoreEncrypted('nama_sesi', $handler, new CCrypt_Encrypter(CCrypt_Encrypter::generateKey('aes-256-cbc'), 'aes-256-cbc'), $session->getId());
        $other->start();
        $this->assertNull($other->get('rahasia'));
    }
}
