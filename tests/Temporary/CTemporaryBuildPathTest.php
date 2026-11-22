<?php

use PHPUnit\Framework\TestCase;

/**
 * Bentuk sharding CTemporary::buildPath(): <folder>/<8 karakter pertama>/ lalu satu level per karakter
 * ke-9..13 ('_' bila habis), dan getPath() menaruhnya di <folder>/<appCode>/.
 */
class CTemporaryBuildPathTest extends TestCase {
    /**
     * @param string $folder
     * @param string $filename
     *
     * @return string
     */
    private function buildPath($folder, $filename) {
        $method = new ReflectionMethod(CTemporary::class, 'buildPath');
        $method->setAccessible(true);

        return $method->invoke(null, $folder, $filename);
    }

    /**
     * @return array
     */
    public function shardProvider() {
        return [
            'nama panjang' => ['20261122abcdefgh.pdf', 'ajax/20261122/a/b/c/d/e/20261122abcdefgh.pdf'],
            'tepat 13 karakter' => ['20261122abcde', 'ajax/20261122/a/b/c/d/e/20261122abcde'],
            'karakter habis diisi garis bawah' => ['20261122xy', 'ajax/20261122/x/y/_/_/_/20261122xy'],
            'tepat 8 karakter' => ['20261122', 'ajax/20261122/_/_/_/_/_/20261122'],
            'dua karakter' => ['ab', 'ajax/ab/_/ab'],
            'satu karakter' => ['a', 'ajax/a/a'],
        ];
    }

    /**
     * @dataProvider shardProvider
     *
     * @param string $filename
     * @param string $expected
     */
    public function testShardShape($filename, $expected) {
        $this->assertSame(str_replace('/', DIRECTORY_SEPARATOR, $expected), $this->buildPath('ajax/', $filename));
    }

    public function testGeneratedNameHasFiveShardLevelsUnderTheDateFolder() {
        $path = $this->buildPath('common', date('Ymd') . cutils::randmd5());
        $segments = explode(DIRECTORY_SEPARATOR, $path);

        $this->assertCount(8, $segments, 'folder + tanggal + 5 level + nama berkas');
        $this->assertSame('common', $segments[0]);
        $this->assertMatchesRegularExpression('/^\d{8}$/', $segments[1]);
        for ($i = 2; $i <= 6; $i++) {
            $this->assertSame(1, strlen($segments[$i]), 'level ' . ($i - 1) . ' satu karakter');
            $this->assertSame(substr($segments[7], $i + 6, 1), $segments[$i]);
        }
    }

    public function testGetPathPutsNewFilesUnderTheAppFolder() {
        $path = CTemporary::getPath('ctemp-buildpath', '20261122abcdefgh.txt');

        $this->assertSame(
            str_replace('/', DIRECTORY_SEPARATOR, 'ctemp-buildpath/' . CF::appCode() . '/20261122/a/b/c/d/e/20261122abcdefgh.txt'),
            $path
        );
    }
}
