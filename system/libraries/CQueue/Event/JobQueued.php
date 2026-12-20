<?php
class CQueue_Event_JobQueued {
    /**
     * The connection name.
     *
     * @var string
     */
    public $connectionName;

    /**
     * The job ID.
     *
     * @var null|string|int
     */
    public $id;

    /**
     * The job instance.
     *
     * @var \Closure|string|object
     */
    public $job;

    /**
     * The queue name.
     *
     * @var null|string
     */
    public $queue;

    /**
     * The job payload.
     *
     * @var null|string
     */
    public $payload;

    /**
     * The number of seconds the job was delayed.
     *
     * @var null|int
     */
    public $delay;

    /**
     * Create a new event instance.
     *
     * @param string                 $connectionName
     * @param null|string|int        $id
     * @param \Closure|string|object $job
     * @param null|string            $queue
     * @param null|string            $payload
     * @param null|int               $delay
     *
     * @return void
     */
    public function __construct($connectionName, $id, $job, $queue = null, $payload = null, $delay = null) {
        $this->connectionName = $connectionName;
        $this->id = $id;
        $this->job = $job;
        $this->queue = $queue;
        $this->payload = $payload;
        $this->delay = $delay;
    }

    /**
     * Get the decoded job payload.
     *
     * @return null|array
     */
    public function payload() {
        return $this->payload === null ? null : json_decode($this->payload, true, 512, JSON_THROW_ON_ERROR);
    }
}
