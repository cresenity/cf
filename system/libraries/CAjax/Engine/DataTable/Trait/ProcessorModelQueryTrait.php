<?php

trait CAjax_Engine_DataTable_Trait_ProcessorModelQueryTrait {
    protected function processQueryWhere(CModel_Query $query) {
        $request = $this->engine->getInput();
        $table = $this->table;

        $columns = $this->columns();

        if (isset($request['sSearch']) && $request['sSearch'] != '') {
            $table = $this->table();
            $columns = $table->getColumns();

            $query->where(function ($q) use ($columns, $table, $request) {
                for ($i = 0; $i < count($columns); $i++) {
                    $column = $columns[$i];
                    $i2 = 0;
                    if ($table->checkbox) {
                        $i2++;
                    }
                    if ($this->actionLocation() == 'first') {
                        $i2++;
                    }
                    $fieldName = $column->getFieldname();

                    if (isset($request['bSearchable_' . ($i + $i2)]) && $request['bSearchable_' . ($i + $i2)] == 'true') {
                        if (strpos($fieldName, '.') !== false) {
                            $fields = explode('.', $fieldName);

                            $field = array_pop($fields);
                            $relation = implode('.', $fields);

                            $q->orWhereHas($relation, function ($q2) use ($request, $field) {
                                $q2->where($field, 'like', '%' . $request['sSearch'] . '%');
                            });
                        } else {
                            $q->orWhere($fieldName, 'like', '%' . $request['sSearch'] . '%');
                        }
                    }
                }
            });

            // $sql = c::db()->compileBinds($query->toSql(), $query->getBindings());
            // cdbg::dd($sql);
        }
        // Quick Search
        $qs_cond = [];
        if (isset($request['dttable_quick_search']) && is_string($request['dttable_quick_search'])) {
            $qs_cond = json_decode($request['dttable_quick_search'], true);
        }
        if (isset($qs_cond) && is_array($qs_cond) && count($qs_cond) > 0) {
            foreach ($qs_cond as $qs_cond_k => $qs_cond_v) {
                if (!is_array($qs_cond_v) || !is_scalar(carr::get($qs_cond_v, 'value'))) {
                    continue;
                }
                $value = $qs_cond_v['value'];
                $transforms = carr::get($qs_cond_v, 'transforms');
                if (is_string($transforms) && strlen($transforms) > 0) {
                    $transforms = json_decode($transforms, true);
                    foreach ((is_array($transforms) ? $transforms : []) as $transforms_k => $transforms_v) {
                        $func = is_array($transforms_v) ? carr::get($transforms_v, 'func') : null;
                        if (is_string($func) && method_exists(ctransform::class, $func)) {
                            $value = ctransform::{$func}($value, true);
                        }
                    }
                }

                $fieldName = str_replace('dt_table_qs-', '', (string) carr::get($qs_cond_v, 'name'));
                $isColumn = false;
                foreach ($columns as $qsColumn) {
                    if ((string) $qsColumn->getFieldname() === $fieldName) {
                        $isColumn = true;

                        break;
                    }
                }
                if (!$isColumn || $fieldName === '') {
                    continue;
                }
                if (strpos($fieldName, '.') !== false) {
                    $fields = explode('.', $fieldName);

                    $field = array_pop($fields);
                    $relation = implode('.', $fields);

                    $query->whereHas($relation, function ($q2) use ($value, $field) {
                        $q2->where($field, 'like', '%' . $value . '%');
                    });
                } else {
                    $query->where($fieldName, 'like', '%' . $value . '%');
                }
            }
        }
    }

    protected function processQueryOrder(CModel_Query $query) {
        $columns = $this->columns();
        $table = $this->table;
        $request = $this->engine->getInput();
        if (isset($request['iSortCol_0'])) {
            for ($i = 0; $i < intval($request['iSortingCols']); $i++) {
                $i2 = 0;
                if ($table->checkbox) {
                    $i2++;
                }
                if ($this->actionLocation() == 'first') {
                    $i2++;
                }
                if ($request['bSortable_' . intval($request['iSortCol_' . $i])] == 'true') {
                    $column = carr::get($columns, intval($request['iSortCol_' . $i]) - $i2);
                    $sortDirection = strtolower((string) carr::get($request, 'sSortDir_' . $i)) === 'desc' ? 'desc' : 'asc';
                    if ($column) {
                        $fieldName = $column->getFieldname();
                        if (strpos($fieldName, '.') !== false) {
                            $fields = explode('.', $fieldName);

                            $field = array_pop($fields);
                            $relation = implode('.', $fields);

                            $query->with([$relation => function ($q2) use ($sortDirection, $field) {
                                $q2->orderBy($field, $sortDirection);
                            }]);
                        } else {
                            $query->orderBy($fieldName, $sortDirection);
                        }
                    }
                }
            }
        }
    }

    protected function getFullQuery(CModel_Query $query) {
        $this->processQueryWhere($query);
        $this->processQueryOrder($query);
    }
}
