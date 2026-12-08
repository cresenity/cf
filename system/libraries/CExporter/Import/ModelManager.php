<?php

class CExporter_Import_ModelManager {
    /**
     * @var array
     */
    private $rows = [];

    /**
     * @var RowValidator
     */
    private $validator;

    private static $instance;

    public static function instance() {
        if (static::$instance == null) {
            static::$instance = new static();
        }

        return static::$instance;
    }

    private function __construct() {
        $this->validator = CExporter_Validator_RowValidator::instance();
    }

    /**
     * @param int   $row
     * @param array $attributes
     */
    public function add($row, array $attributes) {
        $this->rows[$row] = $attributes;
    }

    /**
     * @param CExporter_Concern_ToModel $import
     * @param bool                      $massInsert
     *
     * @throws CValdation_Exception
     */
    public function flush(CExporter_Concern_ToModel $import, bool $massInsert = false) {
        if ($import instanceof CExporter_Concern_WithValidation) {
            $this->validateRows($import);
        }

        if ($massInsert) {
            $this->massFlush($import);
        } else {
            $this->singleFlush($import);
        }

        $this->rows = [];
    }

    /**
     * @param CExporter_Concern_ToModel $import
     * @param array                     $attributes
     *
     * @return CModel[]|CCollection
     */
    public function toModels(CExporter_Concern_ToModel $import, array $attributes) {
        $model = $import->model($attributes);

        if (null !== $model) {
            return \is_array($model) ? new CCollection($model) : new CCollection([$model]);
        }

        return new CCollection([]);
    }

    /**
     * @param CExporter_Concern_ToModel $import
     */
    private function massFlush(CExporter_Concern_ToModel $import) {
        $this->rows()
            ->flatMap(function (array $attributes) use ($import) {
                return $this->toModels($import, $attributes);
            })
            ->mapToGroups(function ($model) {
                return [\get_class($model) => $this->prepare($model)->getAttributes()];
            })
            ->each(function (CCollection $models, string $model) use ($import) {
                try {
                    $this->write($import, $model, $models->toArray());
                } catch (Throwable $e) {
                    if ($import instanceof CExporter_Concern_SkipsOnError) {
                        $import->onError($e);
                    } else {
                        throw $e;
                    }
                }
            });
    }

    /**
     * @param CExporter_Concern_ToModel $import
     */
    private function singleFlush(CExporter_Concern_ToModel $import) {
        $this
            ->rows()
            ->each(function (array $attributes) use ($import) {
                $this->toModels($import, $attributes)->each(function (CModel $model) use ($import) {
                    try {
                        if ($import instanceof CExporter_Concern_WithUpserts || $import instanceof CExporter_Concern_WithSkipDuplicates) {
                            $this->write($import, get_class($model), [$this->prepare($model)->getAttributes()]);
                        } else {
                            $model->saveOrFail();
                        }
                    } catch (Throwable $e) {
                        if ($import instanceof CExporter_Concern_SkipsOnError) {
                            $import->onError($e);
                        } else {
                            throw $e;
                        }
                    } catch (Exception $e) {
                        if ($import instanceof CExporter_Concern_SkipsOnError) {
                            $import->onError($e);
                        } else {
                            throw $e;
                        }
                    }
                });
            });
    }

    /**
     * @param CModel $model
     *
     * @return CModel
     */
    /**
     * Insert, upsert or insert-ignore the rows of one model class.
     *
     * @param CExporter_Concern_ToModel $import
     * @param string                    $modelClass
     * @param array                     $rows
     *
     * @return void
     */
    private function write(CExporter_Concern_ToModel $import, $modelClass, array $rows) {
        if ($import instanceof CExporter_Concern_WithUpserts) {
            $modelClass::query()->getQuery()->upsert(
                $rows,
                $import->uniqueBy(),
                $import instanceof CExporter_Concern_WithUpsertColumns ? $import->upsertColumns() : null
            );
        } elseif ($import instanceof CExporter_Concern_WithSkipDuplicates) {
            $modelClass::query()->getQuery()->insertOrIgnore($rows);
        } else {
            $modelClass::query()->insert($rows);
        }
    }

    private function prepare(CModel $model) {
        if ($model->usesTimestamps()) {
            $time = $model->freshTimestamp();

            $updatedAtColumn = $model->getUpdatedAtColumn();

            // If model has updated at column and not manually provided.
            if ($updatedAtColumn && null === $model->{$updatedAtColumn}) {
                $model->setUpdatedAt($time);
            }

            $createdAtColumn = $model->getCreatedAtColumn();

            // If model has created at column and not manually provided.
            if ($createdAtColumn && null === $model->{$createdAtColumn}) {
                $model->setCreatedAt($time);
            }
        }

        return $model;
    }

    /**
     * @param CExporter_Concern_WithValidation $import
     *
     * @throws CExporter_Validator_ValidationException
     */
    private function validateRows(CExporter_Concern_WithValidation $import) {
        try {
            $this->validator->validate($this->rows, $import);
        } catch (CExporter_Exception_RowSkippedException $e) {
            foreach ($e->skippedRows() as $row) {
                unset($this->rows[$row]);
            }
        }
    }

    /**
     * @return CCollection
     */
    private function rows() {
        return new CCollection($this->rows);
    }
}
