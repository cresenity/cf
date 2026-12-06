<?php
use PHPUnit\Framework\TestCase;
use Ratchet\ConnectionInterface;

class UjiWsSweeper_Connection implements ConnectionInterface {
    /** @var string[] */
    public $sent = [];

    /** @var bool */
    public $closed = false;

    public function send($data) {
        $this->sent[] = $data;

        return $this;
    }

    public function close() {
        $this->closed = true;
    }
}

class WebSocketConnectionSweeperTest extends TestCase {
    public function testIdleConnectionIsPingedOnceThenClosed() {
        $sweeper = new CWebSocket_ConnectionSweeper();
        $connection = new UjiWsSweeper_Connection();
        $sweeper->track($connection, 1000);

        $this->assertSame(['pinged' => 0, 'closed' => 0], $sweeper->sweep(1059));
        $this->assertSame(['pinged' => 1, 'closed' => 0], $sweeper->sweep(1060));
        $this->assertSame('pusher:ping', json_decode($connection->sent[0], true)['event']);
        $this->assertSame(['pinged' => 0, 'closed' => 0], $sweeper->sweep(1090), 'ping hanya sekali');
        $this->assertSame(['pinged' => 0, 'closed' => 1], $sweeper->sweep(1120));
        $this->assertTrue($connection->closed);
        $this->assertSame(0, $sweeper->count());
    }

    public function testActivityResetsIdleClock() {
        $sweeper = new CWebSocket_ConnectionSweeper();
        $connection = new UjiWsSweeper_Connection();
        $sweeper->track($connection, 1000);
        $sweeper->sweep(1070);
        $sweeper->touch($connection, 1080);

        $this->assertSame(['pinged' => 0, 'closed' => 0], $sweeper->sweep(1139));
        $this->assertSame(['pinged' => 1, 'closed' => 0], $sweeper->sweep(1140), 'ping lagi setelah aktivitas baru');
        $this->assertSame(['pinged' => 0, 'closed' => 0], $sweeper->sweep(1199));
        $this->assertFalse($connection->closed);
    }

    public function testTouchIgnoresUntrackedAndForgetStopsTracking() {
        $sweeper = new CWebSocket_ConnectionSweeper();
        $connection = new UjiWsSweeper_Connection();
        $sweeper->touch($connection, 1000);
        $this->assertSame(0, $sweeper->count());

        $sweeper->track($connection, 1000);
        $sweeper->forget($connection);
        $this->assertSame(['pinged' => 0, 'closed' => 0], $sweeper->sweep(5000));
        $this->assertFalse($connection->closed);
    }
}
