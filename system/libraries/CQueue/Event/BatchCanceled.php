<?php

/**
 * Raised when a batch is canceled.
 */
class CQueue_Event_BatchCanceled {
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
