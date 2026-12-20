<?php

abstract class CResources_ImageGenerator_FileTypeAbstract implements CResources_ImageGenerator_FileTypeInterface {
    public function canConvert(CModel_Resource_ResourceInterface $resource) {
        if (!$this->requirementsAreInstalled()) {
            return false;
        }
        $validExtension = $this->canHandleExtension(strtolower((string) $resource->extension));
        $validMimeType = $this->canHandleMime(strtolower((string) $resource->mime_type));

        if ($this->shouldMatchBothExtensionsAndMimeTypes()) {
            return $validExtension && $validMimeType;
        }

        return $validExtension || $validMimeType;
    }

    /**
     * Whether a file must match both a supported extension and a supported mime type.
     *
     * @return bool
     */
    public function shouldMatchBothExtensionsAndMimeTypes() {
        return false;
    }

    public function canHandleMime($mime = '') {
        return $this->supportedMimetypes()->contains($mime);
    }

    public function canHandleExtension($extension = '') {
        return $this->supportedExtensions()->contains($extension);
    }

    public function getType() {
        return strtolower(c::classBasename(static::class));
    }

    /**
     * @return bool
     */
    abstract public function requirementsAreInstalled() : bool;

    /**
     * @return CCollection
     */
    abstract public function supportedExtensions() : CCollection;

    /**
     * @return CCollection
     */
    abstract public function supportedMimetypes() : CCollection;
}
