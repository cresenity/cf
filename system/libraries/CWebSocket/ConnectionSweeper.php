<?php

use Ratchet\ConnectionInterface;

/**
 * Tracks every open socket, pings idle ones and closes those that stay silent.
 */
class CWebSocket_ConnectionSweeper {
    const PING_AFTER_SECOND = 60;

    const CLOSE_AFTER_SECOND = 120;

    /**
     * @var null|static
     */
    protected static $instance;

    /**
     * @var SplObjectStorage
     */
    protected $connections;

    public function __construct() {
        $this->connections = new SplObjectStorage();
    }

    /**
     * @return static
     */
    public static function instance() {
        if (static::$instance === null) {
            static::$instance = new static();
        }

        return static::$instance;
    }

    /**
     * @param ConnectionInterface $connection
     * @param null|int            $now
     *
     * @return void
     */
    public function track(ConnectionInterface $connection, $now = null) {
        $this->connections[$connection] = ['seen' => $now === null ? time() : $now, 'pinged' => false];
    }

    /**
     * @param ConnectionInterface $connection
     * @param null|int            $now
     *
     * @return void
     */
    public function touch(ConnectionInterface $connection, $now = null) {
        if ($this->connections->contains($connection)) {
            $this->track($connection, $now);
        }
    }

    /**
     * @param ConnectionInterface $connection
     *
     * @return void
     */
    public function forget(ConnectionInterface $connection) {
        $this->connections->detach($connection);
    }

    /**
     * @return int
     */
    public function count() {
        return $this->connections->count();
    }

    /**
     * Ping sockets idle past PING_AFTER_SECOND, close those idle past CLOSE_AFTER_SECOND.
     *
     * @param null|int $now
     *
     * @return array
     */
    public function sweep($now = null) {
        $now = $now === null ? time() : $now;
        $stale = [];
        $pinged = 0;
        for ($this->connections->rewind(); $this->connections->valid(); $this->connections->next()) {
            $connection = $this->connections->current();
            $state = $this->connections->getInfo();
            $idle = $now - $state['seen'];
            if ($idle >= static::CLOSE_AFTER_SECOND) {
                $stale[] = $connection;
            } elseif ($idle >= static::PING_AFTER_SECOND && !$state['pinged']) {
                $state['pinged'] = true;
                $this->connections->setInfo($state);
                $connection->send(json_encode(['event' => 'pusher:ping', 'data' => new stdClass()]));
                $pinged++;
            }
        }
        foreach ($stale as $connection) {
            //onClose also forgets it; detach first in case close() never fires onClose
            $this->forget($connection);
            $connection->close();
        }

        return ['pinged' => $pinged, 'closed' => count($stale)];
    }
}
