<?php

/**
 * Raised when every job of a batch has succeeded.
 */
class CQueue_Event_BatchFinished {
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
