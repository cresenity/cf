<?php

require_once __DIR__ . '/ChannelManagerTest.php';

/**
 * Channel menyimpan clone koneksi, tetapi dekorator Ratchet meneruskan properti ke koneksi yang
 * dibungkus sehingga state tetap satu. Pelacak pong melewati koneksi yang belum pernah pong dan
 * hanya melepas langganan koneksi yang pong terakhirnya lebih dari 120 detik.
 */
class WebSocketConnectionStateTest extends ChannelManagerTest {
    /**
     * @param string $socketId
     *
     * @return Ratchet\WebSocket\WsConnection
     */
    private function ratchetConnection($socketId) {
        $inner = $this->connection($socketId);
        $inner->WebSocket = (object) ['closing' => false];
        $connection = new Ratchet\WebSocket\WsConnection($inner);
        $connection->app = $this->app;
        $connection->socketId = $socketId;

        return $connection;
    }

    public function testStoredCloneSharesStateWithTheOriginalConnection() {
        $connection = $this->ratchetConnection('1.1');
        $this->manager->subscribeToChannel($connection, 'umum', (object) ['channel' => 'umum']);
        $stored = $this->manager->find(7, 'umum')->getConnection('1.1');

        $this->assertNotSame($connection, $stored);
        $connection->presence = 'online';
        $this->assertSame('online', $stored->presence);

        $this->manager->connectionPonged($connection);
        $this->assertTrue(isset($connection->lastPongedAt), 'pong pada salinan channel terlihat di objek asli');
    }

    public function testPongIsRecordedBeforeTheFirstSubscribe() {
        $connection = $this->ratchetConnection('3.3');
        $this->manager->connectionPonged($connection);

        $this->assertTrue(isset($connection->lastPongedAt), 'pong sebelum subscribe tetap tercatat di koneksi');
    }

    public function testObsoleteSweepSkipsConnectionsThatNeverPonged() {
        $this->manager->subscribeToChannel($this->ratchetConnection('2.2'), 'umum', (object) ['channel' => 'umum']);

        $this->assertTrue($this->value($this->manager->removeObsoleteConnections()));
        $this->assertNotNull($this->manager->find(7, 'umum')->getConnection('2.2'), 'koneksi tanpa pong tidak dilepas');
    }

    public function testObsoleteSweepUnsubscribesOnlyStaleConnections() {
        $fresh = $this->ratchetConnection('4.4');
        $stale = $this->ratchetConnection('5.5');
        $this->manager->subscribeToChannel($fresh, 'umum', (object) ['channel' => 'umum']);
        $this->manager->subscribeToChannel($stale, 'umum', (object) ['channel' => 'umum']);
        $this->manager->connectionPonged($fresh);
        $stale->lastPongedAt = Carbon\Carbon::now()->subMinutes(3);

        $this->assertTrue($this->value($this->manager->removeObsoleteConnections()));
        $channel = $this->manager->find(7, 'umum');
        $this->assertNotNull($channel->getConnection('4.4'), 'koneksi yang baru pong tetap berlangganan');
        $this->assertNull($channel->getConnection('5.5'), 'koneksi yang pong terakhirnya > 120 detik dilepas');
    }
}
