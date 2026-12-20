<?php

/**
 * Marks a job or queued listener to be pushed only after open database transactions commit.
 */
interface CQueue_Contract_ShouldQueueAfterCommitInterface extends CQueue_ShouldQueueInterface {
}
