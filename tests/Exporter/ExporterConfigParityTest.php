<?php

use PHPUnit\Framework\TestCase;

class ExporterConfigParityCsvImportForTest implements CExporter_Concern_WithCustomCsvSettings {
    /**
     * @var array
     */
    public $settings = [];

    /**
     * @return array
     */
    public function getCsvSettings() {
        return $this->settings;
    }
}

/**
 * Kunci config CExporter yang opsional: temporary.local_permissions, imports.csv fallback_encoding/
 * test_auto_detect, transactions.db.connection; tanpa diisi perilakunya sama seperti sebelumnya.
 */
class ExporterConfigParityTest extends TestCase {
    /**
     * @var array
     */
    private $temporaryConfig;

    /**
     * @var string
     */
    private $dir;

    protected function setUp(): void {
        $this->temporaryConfig = CExporter::config()->get('temporary', []);
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cf-exporter-parity-' . uniqid();
        mkdir($this->dir, 0777, true);
    }

    protected function tearDown(): void {
        CExporter::config()->set('temporary', $this->temporaryConfig);
        CConfig::repository()->set('exporter.transactions.db.connection', null);
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . '*') as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /**
     * @param array $permissions
     *
     * @return void
     */
    private function setPermissions(array $permissions) {
        CExporter::config()->set('temporary', array_merge($this->temporaryConfig, ['local_permissions' => $permissions]));
    }

    public function testDefaultPermissionsKeepCurrentBehavior() {
        $this->setPermissions([]);
        $path = $this->dir . DIRECTORY_SEPARATOR . 'bawaan';
        $umask = umask();

        (new CExporter_File_LocalTemporaryFile($path))->put('isi');
        clearstatcache();

        $this->assertSame(0755, CExporter_File_LocalTemporaryFile::directoryMode());
        $this->assertSame(0666 & ~$umask, fileperms($path) & 0777);
    }

    public function testConfiguredPermissionsAreApplied() {
        $this->setPermissions(['dir' => 0700, 'file' => 0600]);
        $path = $this->dir . DIRECTORY_SEPARATOR . 'diatur';

        (new CExporter_File_LocalTemporaryFile($path))->put('isi');
        clearstatcache();

        $this->assertSame(0700, CExporter_File_LocalTemporaryFile::directoryMode());
        $this->assertSame(0600, fileperms($path) & 0777);
    }

    public function testCsvReaderReceivesOptionalEncodingSettings() {
        $file = new CExporter_File_LocalTemporaryFile($this->dir . DIRECTORY_SEPARATOR . 'data.csv');
        $file->put("nama\nCaf\xE9\n");
        $import = new ExporterConfigParityCsvImportForTest();

        $reader = CExporter_ReaderFactory::make($import, $file, CExporter::CSV);
        $this->assertSame('CP1252', $reader->getFallbackEncoding(), 'tanpa kunci: bawaan PhpSpreadsheet');

        $import->settings = ['input_encoding' => 'guess', 'fallback_encoding' => 'ISO-8859-15', 'test_auto_detect' => false];
        $reader = CExporter_ReaderFactory::make($import, $file, CExporter::CSV);
        $this->assertSame('guess', $reader->getInputEncoding());
        $this->assertSame('ISO-8859-15', $reader->getFallbackEncoding());

        $sheet = $reader->load($file->getLocalPath())->getActiveSheet();
        $this->assertSame('Café', $sheet->getCell('A2')->getValue());

        CExporter_ReaderFactory::applyCsvSettings(['input_encoding' => 'UTF-8', 'fallback_encoding' => 'CP1252', 'test_auto_detect' => true]);
    }

    public function testTransactionConnectionDefaultsToTheDefaultConnection() {
        $property = new ReflectionProperty(CExporter_Transaction_Handler_DbHandler::class, 'connection');
        $property->setAccessible(true);

        $handler = CExporter_Transaction_TransactionManager::instance()->createDbDriver();
        $this->assertSame(c::db(), $property->getValue($handler));

        CConfig::repository()->set('exporter.transactions.db.connection', c::db()->getName());
        $handler = CExporter_Transaction_TransactionManager::instance()->createDbDriver();
        $this->assertSame(c::db()->getName(), $property->getValue($handler)->getName());
    }
}
