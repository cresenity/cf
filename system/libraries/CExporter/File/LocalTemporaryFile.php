<?php

class CExporter_File_LocalTemporaryFile extends CExporter_File_TemporaryFile {
    /**
     * @var string
     */
    private $filePath;

    /**
     * @param string $filePath
     */
    public function __construct($filePath) {
        //berkas baru dibuat saat pertama ditulis; export yang gagal sebelum itu tidak meninggalkan cangkang kosong di temp/
        $directory = realpath(dirname($filePath));

        $this->filePath = ($directory !== false ? $directory : dirname($filePath)) . DIRECTORY_SEPARATOR . basename($filePath);
    }

    public function __wakeup() {
        //job export bisa dijalankan daemon di server lain yang belum punya folder tanggal ini
        $directory = dirname($this->filePath);
        if (!CFile::isDirectory($directory)) {
            CFile::makeDirectory($directory, static::directoryMode(), true, true);
        }
    }

    /**
     * @return string
     */
    public function getLocalPath() {
        return $this->filePath;
    }

    /**
     * @return bool
     */
    public function exists() {
        return file_exists($this->filePath);
    }

    /**
     * @return bool
     */
    public function delete() {
        if (@unlink($this->filePath) || !$this->exists()) {
            return true;
        }

        return unlink($this->filePath);
    }

    /**
     * @return resource
     */
    public function readStream() {
        return fopen($this->getLocalPath(), 'rb+');
    }

    /**
     * @return string
     */
    public function contents() {
        return file_get_contents($this->filePath);
    }

    /**
     * @param @param string|resource $contents
     */
    public function put($contents) {
        file_put_contents($this->filePath, $contents);
        $this->applyFilePermission();
    }

    /**
     * Apply temporary.local_permissions.file to the written file, when configured.
     *
     * @return void
     */
    public function applyFilePermission() {
        $mode = CExporter::config()->get('temporary.local_permissions.file');
        if ($mode !== null && is_file($this->filePath)) {
            chmod($this->filePath, $mode);
        }
    }

    /**
     * Mode for new temporary directories, temporary.local_permissions.dir or 0755.
     *
     * @return int
     */
    public static function directoryMode() {
        $mode = CExporter::config()->get('temporary.local_permissions.dir');

        return $mode !== null ? $mode : 0755;
    }
}
