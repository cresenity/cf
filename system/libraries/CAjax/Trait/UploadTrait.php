<?php

trait CAjax_Trait_UploadTrait {
    /**
     * @return CStorage_Adapter
     */
    public function getDisk() {
        return CTemporary::publicDisk();
    }

    /**
     * @return array
     */
    public function getBlacklistedExtension() {
        return ['php', 'sh', 'htm', 'pht'];
    }

    /**
     * Reject executable and web-content extensions; web content (except xml) passes only when listed in $allowedExtension.
     *
     * @param string     $ext
     * @param null|array $allowedExtension
     *
     * @throws CAjax_Exception_UploadNotAllowedException
     *
     * @return void
     */
    public function checkExtension($ext, $allowedExtension = null) {
        $ext = strtolower(trim((string) $ext));
        $allowed = $allowedExtension ? array_map('strtolower', (array) $allowedExtension) : [];
        $blacklist = array_merge(
            CFile::EXECUTABLE_ANY_SEGMENT_EXTENSIONS,
            CFile::EXECUTABLE_LAST_EXTENSIONS,
            array_map('strtolower', $this->getBlacklistedExtension())
        );
        if (in_array($ext, $blacklist, true)) {
            throw new CAjax_Exception_UploadNotAllowedException(c::__('element/upload.errorMessageUploadNotAllowed'));
        }
        if ($ext !== 'xml' && in_array($ext, CFile::WEB_CONTENT_EXTENSIONS, true) && !in_array($ext, $allowed, true)) {
            throw new CAjax_Exception_UploadNotAllowedException(c::__('element/upload.errorMessageUploadNotAllowed'));
        }

        if ($allowedExtension) {
            if (!in_array($ext, $allowed, true)) {
                throw new CAjax_Exception_UploadNotAllowedException(c::__('element/upload.errorMessageExtensionNotAllowed', ['extensions' => implode(', ', $allowedExtension)]));
            }
        }
    }

    public function getType() {
        if ($this instanceof CAjax_Engine_ImgUpload) {
            return CAjax_FileAjax::TYPE_IMAGE;
        }

        return CAjax_FileAjax::TYPE_FILE;
    }

    /**
     * @return string
     */
    public function getTemporaryFolderName() {
        return CF::config('temporary.upload.' . $this->getType(), $this->getType() == CAjax_FileAjax::TYPE_IMAGE ? 'imgupload' : 'fileupload');
    }

    public function getInfoTemporaryFolderName() {
        return CF::config('temporary.upload.' . $this->getType() . '_info', $this->getType() == CAjax_FileAjax::TYPE_IMAGE ? 'imguploadinfo' : 'fileuploadinfo');
    }
}
