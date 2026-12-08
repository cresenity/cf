<?php

/**
 * Implements CExporter_Concern_SkipsOnFailure by collecting the validation failures.
 */
trait CExporter_Trait_SkipsFailuresTrait {
    /**
     * @var CExporter_Validator_Failure[]
     */
    protected $failures = [];

    /**
     * @param CExporter_Validator_Failure ...$failures
     *
     * @return void
     */
    public function onFailure(CExporter_Validator_Failure ...$failures) {
        $this->failures = array_merge($this->failures, $failures);
    }

    /**
     * @return CCollection
     */
    public function failures() {
        return new CCollection($this->failures);
    }
}
