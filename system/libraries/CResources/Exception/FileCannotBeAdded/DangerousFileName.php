<?php

class CResources_Exception_FileCannotBeAdded_DangerousFileName extends CResources_Exception_FileCannotBeAdded {
    /**
     * @param string $fileName
     *
     * @return static
     */
    public static function create($fileName) {
        return new static('File name `' . $fileName . '` has an executable extension and cannot be stored');
    }
}
