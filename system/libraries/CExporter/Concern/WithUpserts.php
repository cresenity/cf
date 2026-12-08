<?php

/**
 * ToModel import that upserts instead of inserting.
 */
interface CExporter_Concern_WithUpserts {
    /**
     * Column(s) that identify an existing row.
     *
     * @return array|string
     */
    public function uniqueBy();
}
