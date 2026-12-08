# Module - CExporter Import

`CExporter` reads xlsx, xls, ods and csv files into an import class. The import class declares what it wants through concern interfaces (`CExporter_Concern_*`).

```php
<?php
class MyApp_Import_Product implements CExporter_Concern_ToModel, CExporter_Concern_WithHeadingRow, CExporter_Concern_WithBatchInserts {
    public function model(array $row) {
        return new MyApp_Model_Product([
            'code' => $row['code'],
            'name' => $row['name'],
            'stock' => $row['stock'],
        ]);
    }

    public function batchSize() {
        return 500;
    }
}

CExporter_Reader::instance()->read(new MyApp_Import_Product(), $path);
```

Other entry points: `ToArray` (`toArray(array $rows)`), `ToCollection` (`collection(CCollection $rows)`) and `OnEachRow` (`onRow(CExporter_Row $row)`).

### Skipping Empty Rows

Implement `CExporter_Concern_SkipsEmptyRows` to skip rows whose cells are all null or blank; a cell holding `0` is not empty. It applies to `ToModel`, `ToArray`, `ToCollection` and `OnEachRow`. To skip empty rows in every import of an app, set `imports.ignore_empty` to `true` in the app's `config/exporter.php`.

With `WithValidation`, failures still report the spreadsheet row number, not the position after skipping.

### Upserts and Duplicates

A `ToModel` import that implements `CExporter_Concern_WithUpserts` updates existing rows instead of inserting duplicates:

```php
class MyApp_Import_Product implements CExporter_Concern_ToModel, CExporter_Concern_WithUpserts, CExporter_Concern_WithUpsertColumns {
    public function uniqueBy() {
        return 'code';             // needs a unique index on the column(s)
    }

    public function upsertColumns() {
        return ['name', 'stock'];  // optional; by default every imported column is updated
    }
}
```

Without `WithUpsertColumns` the existing row gets every column of the imported model, `created`/`createdby` included, so list the columns when the model fills audit stamps. `CExporter_Concern_WithSkipDuplicates` inserts with `insert ignore` instead: rows hitting a unique key are dropped silently. Both write through the query builder, so model events (`saving`, `created`, observers) do not fire.

### Collecting Errors and Failures

`CExporter_Trait_SkipsErrorsTrait` implements `CExporter_Concern_SkipsOnError` and `CExporter_Trait_SkipsFailuresTrait` implements `CExporter_Concern_SkipsOnFailure`. Both collect what went wrong instead of stopping the import:

```php
class MyApp_Import_Product implements CExporter_Concern_ToModel, CExporter_Concern_WithValidation,
    CExporter_Concern_SkipsOnError, CExporter_Concern_SkipsOnFailure {
    use CExporter_Trait_SkipsErrorsTrait;
    use CExporter_Trait_SkipsFailuresTrait;
    // ...
}

$import = new MyApp_Import_Product();
CExporter_Reader::instance()->read($import, $path);
$import->errors();    // CCollection of Throwable (database errors)
$import->failures();  // CCollection of CExporter_Validator_Failure (row(), attribute(), errors())
```

### Cell Middleware

Every imported cell value can pass through middleware listed in `imports.cells.middleware`. The list is empty by default, so values arrive exactly as stored in the file. To trim and turn blank cells into null for an app:

```php
// config/exporter.php
return [
    'imports' => [
        'cells' => [
            'middleware' => [
                CExporter_Middleware_TrimCellValue::class,
                CExporter_Middleware_ConvertEmptyCellValuesToNull::class,
            ],
        ],
    ],
];
```

A custom middleware implements `CExporter_Middleware_CellMiddlewareInterface`: `__invoke($value, $next)` returns `$next($newValue)`.
