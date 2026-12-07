<?php

defined('SYSPATH') or die('No direct access allowed.');

/**
 * Raised by queue:monitor when a queue holds more jobs than its threshold.
 */
class CQueue_Event_QueueBusy {
    /**
     * @var string
     */
    public $connection;

    /**
     * @var string
     */
    public $queue;

    /**
     * @var int
     */
    public $size;

    /**
     * @var null|int seconds the oldest pending job has waited, when the driver knows
     */
    public $oldestPendingAge;

    /**
     * @param string   $connection
     * @param string   $queue
     * @param int      $size
     * @param null|int $oldestPendingAge
     */
    public function __construct($connection, $queue, $size, $oldestPendingAge = null) {
        $this->connection = $connection;
        $this->queue = $queue;
        $this->size = $size;
        $this->oldestPendingAge = $oldestPendingAge;
    }
}
