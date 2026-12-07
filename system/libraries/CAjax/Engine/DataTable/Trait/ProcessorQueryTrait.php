<?php

trait CAjax_Engine_DataTable_Trait_ProcessorQueryTrait {
    private $queryWhere;

    private $queryOrderBy;

    private $queryLimit;

    private $baseQuery;

    private $baseOrder;

    private $query;

    private $columns;

    /**
     * @return CDatabase
     */
    protected function db() {
        return $this->table()->db();
    }

    protected function getQuery() {
        if ($this->query === null) {
            $this->query = $this->table()->getQuery();
        }

        return $this->query;
    }

    protected function getBaseQuery() {
        if ($this->baseQuery === null) {
            $qBase = $this->getQuery();

            $maxWhere = strrpos(strtolower($qBase), 'where');
            $maxFrom = strrpos(strtolower($qBase), 'from');

            $maxOffset = 0;
            if ($maxWhere !== false && $maxWhere > $maxOffset) {
                $maxOffset = $maxWhere;
            }
            if ($maxFrom !== false && $maxFrom > $maxOffset) {
                $maxOffset = $maxFrom;
            }

            $posOrderBy = strrpos(strtolower($qBase), 'order by', $maxOffset);

            $postLastBracket = strrpos(strtolower($qBase), ')');

            $stringOrderBy = '';
            if ($posOrderBy !== false && $posOrderBy > $postLastBracket) {
                $stringOrderBy = substr($qBase, $posOrderBy, strlen($qBase) - $posOrderBy);
                $qBase = substr($qBase, 0, $posOrderBy);
            }
            $this->baseQuery = $qBase;
            $this->baseOrder = $stringOrderBy;
        }

        return $this->baseQuery;
    }

    protected function getQueryLimit() {
        if ($this->queryLimit === null) {
            $db = $this->db();
            $request = $this->input;
            $sLimit = '';
            if (isset($request['iDisplayStart']) && $request['iDisplayLength'] != '-1') {
                $sLimit = 'LIMIT ' . intval($request['iDisplayStart']) . ', ' . intval($request['iDisplayLength']);
            }
            $this->queryLimit = $sLimit;
        }

        return $this->queryLimit;
    }

    protected function getQueryOrderBy() {
        if ($this->queryOrderBy === null) {
            $db = $this->db();
            $sOrder = '';
            $columns = $this->columns();
            $table = $this->table;
            $request = $this->engine->getInput();
            if (isset($request['iSortCol_0'])) {
                $sOrder = 'ORDER BY ';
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
                        if ($column) {
                            $fieldName = $column->getFieldname();
                            $sOrder .= '' . $db->escapeColumn($fieldName) . ' ' . (strtolower((string) carr::get($request, 'sSortDir_' . $i)) === 'desc' ? 'desc' : 'asc') . ', ';
                        }
                    }
                }
                $sOrder = substr_replace($sOrder, '', -2);
                if ($sOrder == 'ORDER BY') {
                    $sOrder = '';
                }
            }

            if (strlen($sOrder) == 0) {
                $stringOrderBy = $this->baseOrder();

                if (strlen($stringOrderBy) > 0) {
                    //remove prefixed column from order by
                    $sub = explode(',', substr($stringOrderBy, 9));
                    $sOrder = '';
                    $newStringOrderBy = '';
                    foreach ($sub as $val) {
                        $columnNames = explode('.', $val);
                        $columnName = $columnNames[0];
                        if (isset($columnNames[1])) {
                            $columnName = $columnNames[1];
                        }
                        $newStringOrderBy .= ', ' . $columnName;
                    }
                    $sOrder = 'ORDER BY ' . substr($newStringOrderBy, 2);
                }
            }

            $this->queryOrderBy = $sOrder;
        }

        return $sOrder;
    }

    protected function baseOrder() {
        if ($this->baseOrder === null) {
            $this->getBaseQuery();
        }

        return $this->baseOrder;
    }

    protected function getQueryWhere() {
        if ($this->queryWhere === null) {
            $request = $this->engine->getInput();
            $table = $this->table;
            $db = $this->db();
            $qs_condition_str = '';
            $sWhere = '';
            $columns = $this->columns();

            if (isset($request['sSearch']) && $request['sSearch'] != '') {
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
                        $sWhere .= '`' . $fieldName . "` LIKE '%" . $db->escapeLike($request['sSearch']) . "%' OR ";
                    }
                }

                $sWhere = substr_replace($sWhere, '', -3);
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

                    $field_name = str_replace('dt_table_qs-', '', (string) carr::get($qs_cond_v, 'name'));
                    $isColumn = false;
                    foreach ($columns as $qsColumn) {
                        if ((string) $qsColumn->getFieldname() === $field_name) {
                            $isColumn = true;

                            break;
                        }
                    }
                    if (!$isColumn || $field_name === '') {
                        continue;
                    }
                    $qs_condition_str .= '`' . $field_name . "` LIKE '%" . $db->escapeLike($value) . "%' AND ";
                }
                $qs_condition_str = substr_replace($qs_condition_str, '', -4);
                if (strlen(trim($qs_condition_str)) > 0) {
                    if (strlen(trim($sWhere)) > 0) {
                        $sWhere = ' ( ' . $sWhere . ' ) AND ';
                    }

                    $sWhere .= $qs_condition_str;
                }
            }

            if (strlen($sWhere) > 0) {
                $sWhere = ' WHERE ( ' . $sWhere . ' )';
            }

            /* Individual column filtering */
            for ($i = 0; $i < count($columns); $i++) {
                if (isset($request['bSearchable_' . $i]) && $request['bSearchable_' . $i] == 'true' && $request['sSearch_' . $i] != '') {
                    if ($sWhere == '') {
                        $sWhere = 'WHERE ';
                    } else {
                        $sWhere .= ' AND ';
                    }
                    $sWhere .= '`' . $columns[$i]->fieldname . "` LIKE '%" . $db->escapeLike($request['sSearch_' . $i]) . "%' ";
                }
            }

            $this->queryWhere = $sWhere;
        }

        return $this->queryWhere;
    }

    protected function getTotalRecord() {
        $db = $this->db();
        $q = $this->getBaseQuery();
        // get total record
        $qTotal = 'select count(*) as cnt from (' . $q . ') as a';
        $rTotal = $db->query($qTotal);
        $totalRecord = 0;
        if ($rTotal->count() > 0) {
            $totalRecord = $rTotal[0]->cnt;
        }

        return $totalRecord;
    }

    protected function getTotalFilteredRecord() {
        $db = $this->db();
        $qBase = $this->getBaseQuery();
        $sWhere = $this->getQueryWhere();
        $qFiltered = 'select * from (' . $qBase . ') as a ' . $sWhere;

        $qTotalFiltered = 'select count(*) as cnt from (' . $qFiltered . ') as a';
        $rTotalFiltered = $db->query($qTotalFiltered);
        $totalFilteredRecord = 0;
        if ($rTotalFiltered->count() > 0) {
            $totalFilteredRecord = $rTotalFiltered[0]->cnt;
        }

        return $totalFilteredRecord;
    }

    protected function getFullQuery($withPagination = true) {
        $table = $this->table();
        $domain = $this->table()->getDomain();

        $js = '';

        $request = $this->input;

        $columns = $this->table()->getColumns();
        $key = $table->getKeyField();

        $qBase = $this->getBaseQuery();

        /* Ordering */
        $sOrder = $this->getQueryOrderBy();
        /**
         * Build condition query.
         */
        $sWhere = $this->getQueryWhere();

        $qProcess = 'select * from (' . $qBase . ') as a ' . $sWhere . ' ' . $sOrder;

        if ($withPagination) {
            /* Paging */
            $sLimit = $this->getQueryLimit();
            $qProcess .= ' ' . $sLimit;
        }

        return $qProcess;
    }
}
