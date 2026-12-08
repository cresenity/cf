<?php

/**
 * Implements CExporter_Concern_SkipsOnError by collecting the errors.
 */
trait CExporter_Trait_SkipsErrorsTrait {
    /**
     * @var Throwable[]
     */
    protected $errors = [];

    /**
     * @param Throwable $e
     *
     * @return void
     */
    public function onError($e) {
        $this->errors[] = $e;
    }

    /**
     * @return CCollection
     */
    public function errors() {
        return new CCollection($this->errors);
    }
}
