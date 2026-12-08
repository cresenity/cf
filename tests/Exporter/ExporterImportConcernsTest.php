<?php

use PHPUnit\Framework\TestCase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExporterImportConcernsModel extends CModel {
    /**
     * @var CDatabase_Connection
     */
    public static $sqlite;

    protected $table = 'produk';

    protected $primaryKey = 'produk_id';

    public $timestamps = false;

    protected $guarded = [];

    public function getConnection() {
        return static::$sqlite;
    }
}

class ExporterImportConcernsArrayImport implements CExporter_Concern_ToArray, CExporter_Concern_WithHeadingRow {
    public $rows;

    public function toArray(array $array) {
        $this->rows = $array;
    }
}

class ExporterImportConcernsSkippingImport extends ExporterImportConcernsArrayImport implements CExporter_Concern_SkipsEmptyRows {
}

class ExporterImportConcernsEachRowImport implements CExporter_Concern_OnEachRow, CExporter_Concern_WithHeadingRow, CExporter_Concern_SkipsEmptyRows {
    public $rows = [];

    public function onRow(CExporter_Row $row) {
        $this->rows[$row->getIndex()] = $row['kode'];
    }
}

class ExporterImportConcernsModelImport implements CExporter_Concern_ToModel, CExporter_Concern_WithHeadingRow, CExporter_Concern_SkipsEmptyRows {
    public function model(array $row) {
        return new ExporterImportConcernsModel(['kode' => $row['kode'], 'nama' => $row['nama'], 'stok' => $row['stok']]);
    }
}

class ExporterImportConcernsUpsertImport extends ExporterImportConcernsModelImport implements CExporter_Concern_WithUpserts, CExporter_Concern_WithBatchInserts {
    public function uniqueBy() {
        return 'kode';
    }

    public function batchSize() {
        return 100;
    }
}

class ExporterImportConcernsUpsertColumnsImport extends ExporterImportConcernsModelImport implements CExporter_Concern_WithUpserts, CExporter_Concern_WithUpsertColumns {
    public function uniqueBy() {
        return 'kode';
    }

    public function upsertColumns() {
        return ['stok'];
    }
}

class ExporterImportConcernsDuplicatesImport extends ExporterImportConcernsModelImport implements CExporter_Concern_WithSkipDuplicates {
}

class ExporterImportConcernsErrorsImport extends ExporterImportConcernsModelImport implements CExporter_Concern_SkipsOnError, CExporter_Concern_SkipsOnFailure {
    use CExporter_Trait_SkipsErrorsTrait;
    use CExporter_Trait_SkipsFailuresTrait;
}

class ExporterImportConcernsValidatedImport extends ExporterImportConcernsSkippingImport implements CExporter_Concern_WithValidation, CExporter_Concern_SkipsOnFailure {
    use CExporter_Trait_SkipsFailuresTrait;

    public function rules() {
        return ['stok' => 'required|integer|min:1'];
    }
}

/**
 * Concern impor: SkipsEmptyRows/imports.ignore_empty, WithUpserts(+Columns), WithSkipDuplicates,
 * trait SkipsErrors/SkipsFailures, dan cell middleware (default mati).
 */
class ExporterImportConcernsTest extends TestCase {
    /**
     * @var string[]
     */
    private $files = [];

    /**
     * @var mixed
     */
    private $transactionHandler;

    protected function setUp(): void {
        $this->transactionHandler = CConfig::repository()->get('exporter.transactions.handler');
        CConfig::repository()->set('exporter.transactions.handler', 'null');
    }

    protected function tearDown(): void {
        CConfig::repository()->set('exporter.transactions.handler', $this->transactionHandler);
        CExporter::config()->set('imports.ignore_empty', false);
        CExporter::config()->set('imports.cells.middleware', []);
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    /**
     * @param array $rows
     *
     * @return string
     */
    private function xlsx(array $rows) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($rows as $i => $row) {
            foreach ($row as $j => $value) {
                if ($value !== null) {
                    $sheet->setCellValueByColumnAndRow($j + 1, $i + 1, $value);
                }
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'uji-impor') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $this->files[] = $path;

        return $path;
    }

    /**
     * Baris 3 kosong total, baris 4 hanya spasi.
     *
     * @return string
     */
    private function fileWithEmptyRows() {
        return $this->xlsx([
            ['kode', 'nama', 'stok'],
            ['A1', ' Apel ', 5],
            [null, null, null],
            ['  ', null, null],
            ['B2', 'Beras', 0],
        ]);
    }

    private function sqlite() {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia pada PHP CLI yang aktif.');
        }
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connection = new CDatabase_Connection_Pdo_SqliteConnection($pdo, '', '', ['driver' => 'sqlite']);
        $connection->setEventDispatcher(new CEvent_Dispatcher());
        $connection->getSchemaBuilder()->create('produk', function (CDatabase_Schema_Blueprint $table) {
            $table->increments('produk_id');
            $table->string('kode')->unique();
            $table->string('nama')->nullable();
            $table->integer('stok')->nullable();
        });
        ExporterImportConcernsModel::$sqlite = $connection;

        return $connection;
    }

    private function rows() {
        return array_map(function ($row) {
            return [$row->kode, $row->nama, (int) $row->stok];
        }, ExporterImportConcernsModel::$sqlite->table('produk')->orderBy('kode')->get()->all());
    }

    public function testEmptyRowsAreKeptByDefaultAndSkippedOnRequest() {
        $path = $this->fileWithEmptyRows();
        $plain = new ExporterImportConcernsArrayImport();
        CExporter_Reader::instance()->read($plain, $path);
        $this->assertCount(4, $plain->rows, 'perilaku lama tetap');

        $skipping = new ExporterImportConcernsSkippingImport();
        CExporter_Reader::instance()->read($skipping, $path);
        $this->assertSame(['A1', 'B2'], array_column($skipping->rows, 'kode'));
        $this->assertSame(' Apel ', $skipping->rows[0]['nama'], 'tanpa middleware sel tidak dipangkas');

        CExporter::config()->set('imports.ignore_empty', true);
        $byConfig = new ExporterImportConcernsArrayImport();
        CExporter_Reader::instance()->read($byConfig, $path);
        $this->assertCount(2, $byConfig->rows);
    }

    public function testOnEachRowSkipsEmptyRows() {
        $import = new ExporterImportConcernsEachRowImport();
        CExporter_Reader::instance()->read($import, $this->fileWithEmptyRows());
        $this->assertSame([2 => 'A1', 5 => 'B2'], $import->rows);
    }

    public function testCellMiddleware() {
        CExporter::config()->set('imports.cells.middleware', [CExporter_Middleware_TrimCellValue::class, CExporter_Middleware_ConvertEmptyCellValuesToNull::class]);
        $import = new ExporterImportConcernsArrayImport();
        CExporter_Reader::instance()->read($import, $this->fileWithEmptyRows());
        $this->assertSame('Apel', $import->rows[0]['nama']);
        $this->assertNull($import->rows[2]['kode'], 'spasi jadi string kosong lalu null');
    }

    public function testToModelSkipsEmptyRowsAndUpserts() {
        $this->sqlite();
        CExporter_Reader::instance()->read(new ExporterImportConcernsModelImport(), $this->fileWithEmptyRows());
        $this->assertSame([['A1', ' Apel ', 5], ['B2', 'Beras', 0]], $this->rows(), 'baris kosong tidak jadi model');

        $update = $this->xlsx([['kode', 'nama', 'stok'], ['A1', 'Apel Merah', 9], ['C3', 'Cabai', 1]]);
        CExporter_Reader::instance()->read(new ExporterImportConcernsUpsertImport(), $update);
        CExporter_Reader::instance()->read(new ExporterImportConcernsUpsertImport(), $update);
        $this->assertSame([['A1', 'Apel Merah', 9], ['B2', 'Beras', 0], ['C3', 'Cabai', 1]], $this->rows(), 'upsert dua kali, tanpa duplikat');

        CExporter_Reader::instance()->read(new ExporterImportConcernsUpsertColumnsImport(), $this->xlsx([['kode', 'nama', 'stok'], ['A1', 'Diabaikan', 3]]));
        $this->assertSame(['A1', 'Apel Merah', 3], $this->rows()[0], 'hanya kolom upsertColumns yang diperbarui');
    }

    public function testSkipDuplicatesAndCollectedErrors() {
        $this->sqlite();
        $path = $this->xlsx([['kode', 'nama', 'stok'], ['A1', 'Apel', 1], ['A1', 'Apel lagi', 2]]);
        CExporter_Reader::instance()->read(new ExporterImportConcernsDuplicatesImport(), $path);
        $this->assertSame([['A1', 'Apel', 1]], $this->rows());

        $import = new ExporterImportConcernsErrorsImport();
        CExporter_Reader::instance()->read($import, $path);
        $this->assertCount(2, $import->errors(), 'dua baris bentrok unique, dikumpulkan bukan dilempar');
        $this->assertCount(0, $import->failures());
        $import->onFailure(new CExporter_Validator_Failure(2, 'kode', ['wajib']));
        $this->assertCount(1, $import->failures());
    }

    public function testValidationReportsSpreadsheetRowNumbersAfterSkippingEmptyRows() {
        $import = new ExporterImportConcernsValidatedImport();
        CExporter_Reader::instance()->read($import, $this->fileWithEmptyRows());

        $this->assertEquals([5], $import->failures()->map->row()->unique()->values()->all(), 'baris B2 (stok 0) di baris 5, bukan 3');
        $this->assertSame(['A1'], array_column(array_values($import->rows), 'kode'));
    }

    public function testIsEmptyRow() {
        $this->assertTrue(CExporter_Sheet::isEmptyRow([null, '', '  ']));
        $this->assertFalse(CExporter_Sheet::isEmptyRow([null, 0]), 'nol bukan kosong');
        $this->assertFalse(CExporter_Sheet::isEmptyRow(['0']));
    }
}
