<?php

use PHPUnit\Framework\TestCase;

/**
 * CTemporary_CustomDirectory: membuat, menolak path yang sudah ada kecuali force(), validasi nama,
 * empty(), delete() rekursif, dan symlink dihapus tanpa menyentuh targetnya.
 */
class CTemporaryCustomDirectoryTest extends TestCase {
    /**
     * @var string
     */
    private $root;

    protected function setUp(): void {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ctemp-custom-' . getmypid() . '-' . mt_rand();
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void {
        $this->removeTree($this->root);
    }

    /**
     * @param string $path
     *
     * @return void
     */
    private function removeTree($path) {
        if (is_link($path) || is_file($path)) {
            unlink($path);

            return;
        }
        if (!is_dir($path)) {
            return;
        }
        foreach (scandir($path) as $item) {
            if ($item !== '.' && $item !== '..') {
                $this->removeTree($path . DIRECTORY_SEPARATOR . $item);
            }
        }
        rmdir($path);
    }

    public function testCreateMakesTheNamedDirectory() {
        $directory = CTemporary::customDirectory($this->root . '/')->name('kerja')->create();

        $this->assertSame($this->root . DIRECTORY_SEPARATOR . 'kerja', $directory->path());
        $this->assertDirectoryExists($directory->path());
    }

    public function testCreateWithoutNameUsesARandomSubdirectory() {
        $directory = CTemporary_CustomDirectory::make($this->root);

        $this->assertStringStartsWith($this->root . DIRECTORY_SEPARATOR, $directory->path());
        $this->assertNotSame($this->root, $directory->path());
        $this->assertDirectoryExists($directory->path());
    }

    public function testCreateOnExistingPathThrowsUnlessForced() {
        mkdir($this->root . '/ada');
        file_put_contents($this->root . '/ada/lama.txt', 'x');

        try {
            CTemporary::customDirectory($this->root)->name('ada')->create();
            $this->fail('harus melempar PathAlreadyExistsException');
        } catch (CTemporary_Exception_PathAlreadyExistsException $e) {
            $this->assertFileExists($this->root . '/ada/lama.txt');
        }

        $directory = CTemporary::customDirectory($this->root)->name('ada')->force()->create();
        $this->assertDirectoryExists($directory->path());
        $this->assertFileDoesNotExist($this->root . '/ada/lama.txt', 'force() membuat ulang direktori kosong');
    }

    /**
     * @return array
     */
    public function invalidNameProvider() {
        return [['a/b'], ['a\\b'], ['a?b'], ['a%b'], ['a*b'], ['a:b'], ['a|b'], ['a"b'], ['a<b'], ['a>b']];
    }

    /**
     * @dataProvider invalidNameProvider
     *
     * @param string $name
     */
    public function testInvalidNameThrows($name) {
        $this->expectException(CTemporary_Exception_InvalidDirectoryNameException::class);

        CTemporary::customDirectory($this->root)->name($name);
    }

    public function testPathCreatesParentDirectoriesOfAFile() {
        $directory = CTemporary::customDirectory($this->root)->name('kerja')->create();

        $file = $directory->path('sub/dalam/laporan.pdf');

        $this->assertSame($directory->path() . '/sub/dalam/laporan.pdf', $file);
        $this->assertDirectoryExists($directory->path() . '/sub/dalam');
        $this->assertFileDoesNotExist($file);
    }

    public function testEmptyClearsContentButKeepsTheRoot() {
        $directory = CTemporary::customDirectory($this->root)->name('kerja')->create();
        file_put_contents($directory->path('a/b.txt'), 'isi');

        $directory->empty();

        $this->assertDirectoryExists($directory->path());
        $this->assertSame(['.', '..'], scandir($directory->path()));
    }

    public function testDeleteRemovesRecursivelyAndLeavesSymlinkTargetsAlone() {
        $outside = $this->root . '/luar';
        mkdir($outside);
        file_put_contents($outside . '/penting.txt', 'jangan dihapus');

        $directory = CTemporary::customDirectory($this->root)->name('kerja')->create();
        file_put_contents($directory->path('a/b/c.txt'), 'isi');
        symlink($outside, $directory->path() . '/tautan');

        $this->assertTrue($directory->delete());

        $this->assertDirectoryDoesNotExist($this->root . '/kerja');
        $this->assertFileExists($outside . '/penting.txt', 'target symlink tidak ikut terhapus');
    }

    public function testDeleteOfMissingDirectoryReturnsTrue() {
        $this->assertTrue(CTemporary::customDirectory($this->root)->name('tidakada')->delete());
    }
}
