<?php

require_once __DIR__ . '/ChannelManagerTest.php';

/**
 * Channel menyimpan clone koneksi, tetapi dekorator Ratchet meneruskan properti ke koneksi yang
 * dibungkus sehingga state tetap satu. Pelacak pong LocalChannelManager masih menolak selama ada
 * koneksi yang belum pernah pong (perilaku saat ini, didokumentasikan; pembersihan idle dipegang
 * CWebSocket_ConnectionSweeper).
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

    public function testObsoleteSweepRejectsWhileAConnectionHasNeverPonged() {
        $this->manager->subscribeToChannel($this->ratchetConnection('2.2'), 'umum', (object) ['channel' => 'umum']);

        $error = null;
        $this->manager->removeObsoleteConnections()->then(null, function ($e) use (&$error) {
            $error = $e;
        });

        $this->assertNotNull($error, 'perilaku saat ini: lastPongedAt belum ada sebelum pong pertama');
        $this->assertStringContainsString('lastPongedAt', $error->getMessage());
    }
}
