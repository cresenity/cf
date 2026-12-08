<?php

/**
 * Limit the columns an upsert updates on an existing row; by default every imported column is updated.
 */
interface CExporter_Concern_WithUpsertColumns {
    /**
     * @return array
     */
    public function upsertColumns();
}
