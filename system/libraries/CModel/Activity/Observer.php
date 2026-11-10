<?php

defined('SYSPATH') or die('No direct access allowed.');

class CModel_Activity_Observer {
    const HIDDEN_VALUE = '[hidden]';

    public function created(CModel $model) {
        if (CModel_Activity::instance()->isStarted()) {
            $before = [];
            $after = $model->getAttributes();
            $changes = [];
            $table = $model->getTable();
            $tableKey = $model->getKey();
            CModel_Activity::instance()->addData($table, $tableKey, 'create', $before, $this->maskHidden($model, $after), $changes);
        }
    }

    public function updated(CModel $model) {
        if (CModel_Activity::instance()->isStarted()) {
            $before = [];
            $after = $model->getAttributes();
            $changes = $model->getDirty();
            $table = $model->getTable();
            $tableKey = $model->getKey();

            foreach ($after as $key => $value) {
                $before[$key] = $model->getOriginal($key);
            }
            CModel_Activity::instance()->addData($table, $tableKey, 'update', $this->maskHidden($model, $before), $this->maskHidden($model, $after), $this->maskHidden($model, $changes));
        }
    }

    public function deleted(CModel $model) {
        if (CModel_Activity::instance()->isStarted()) {
            $before = [];
            $after = $model->getAttributes();
            $changes = $model->getDirty();
            $table = $model->getTable();
            $tableKey = $model->getKey();

            foreach ($after as $key => $value) {
                $before[$key] = $model->getOriginal($key);
            }
            CModel_Activity::instance()->addData($table, $tableKey, 'delete', $this->maskHidden($model, $before), $this->maskHidden($model, $after), $this->maskHidden($model, $changes));
        }
    }

    /**
     * Replace values of the model's $hidden attributes so secrets never reach the activity log.
     *
     * @param CModel $model
     * @param array  $attributes
     *
     * @return array
     */
    protected function maskHidden(CModel $model, array $attributes) {
        foreach ($model->getHidden() as $key) {
            if (array_key_exists($key, $attributes)) {
                $attributes[$key] = static::HIDDEN_VALUE;
            }
        }

        return $attributes;
    }
}
