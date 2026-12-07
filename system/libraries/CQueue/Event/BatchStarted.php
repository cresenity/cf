<?php

/**
 * Raised when the first job of a batch has been recorded (succeeded or failed).
 */
class CQueue_Event_BatchStarted {
    /**
     * @var CQueue_Batch
     */
    public $batch;

    /**
     * @param CQueue_Batch $batch
     */
    public function __construct(CQueue_Batch $batch) {
        $this->batch = $batch;
    }
}
