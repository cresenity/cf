<?php

use PHPUnit\Framework\TestCase;

/**
 * CTemporary_LocalFile: put ke disk local-temp di bawah folder per-app, isi terbaca kembali,
 * dan berkas dihapus saat objek dilepas kecuali $delete false.
 */
class CTemporaryLocalFileTest extends TestCase {
    /**
     * @var string[]
     */
    private $leftovers = [];

    protected function tearDown(): void {
        foreach ($this->leftovers as $path) {
            if (CTemporary::local()->exists($path)) {
                CTemporary::local()->delete($path);
            }
        }
        CTemporary::local()->deleteDirectory('ctemp-localfile');
    }

    /**
     * @param CTemporary_LocalFile $file
     *
     * @return string
     */
    private function relativeName(CTemporary_LocalFile $file) {
        $property = new ReflectionProperty(CTemporary_LocalFile::class, 'fileName');
        $property->setAccessible(true);

        return $this->leftovers[] = $property->getValue($file);
    }

    public function testPutWritesContentUnderThePerAppFolder() {
        $file = CTemporary::createLocalFile('isi uji', 'ctemp-localfile', '.txt');
        $name = $this->relativeName($file);

        $this->assertStringStartsWith('ctemp-localfile' . DIRECTORY_SEPARATOR . CF::appCode() . DIRECTORY_SEPARATOR, $name);
        $this->assertStringEndsWith('.txt', $name);
        $this->assertSame('isi uji', CTemporary::local()->get($name));
    }

    public function testDefaultFolderIsCommon() {
        $name = $this->relativeName(new CTemporary_LocalFile('x'));

        $this->assertStringStartsWith('common' . DIRECTORY_SEPARATOR, $name);
    }

    public function testDestructDeletesTheFile() {
        $file = CTemporary::createLocalFile('sementara', 'ctemp-localfile');
        $name = $this->relativeName($file);
        $this->assertTrue(CTemporary::local()->exists($name));

        unset($file);

        $this->assertFalse(CTemporary::local()->exists($name), 'berkas dihapus di __destruct');
    }

    public function testKeepsTheFileWhenDeleteIsFalse() {
        $file = CTemporary::createLocalFile('disimpan', 'ctemp-localfile', null, false);
        $name = $this->relativeName($file);

        unset($file);

        $this->assertTrue(CTemporary::local()->exists($name));
    }
}
