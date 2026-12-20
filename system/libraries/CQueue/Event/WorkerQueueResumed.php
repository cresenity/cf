<?php
class CQueue_Event_WorkerQueueResumed {
    /**
     * The connection name.
     *
     * @var null|string
     */
    public $connectionName;

    /**
     * The queue name.
     *
     * @var string
     */
    public $queue;

    /**
     * Create a new event instance.
     *
     * @param null|string $connectionName
     * @param string      $queue
     *
     * @return void
     */
    public function __construct($connectionName, $queue) {
        $this->connectionName = $connectionName;
        $this->queue = $queue;
    }
}
