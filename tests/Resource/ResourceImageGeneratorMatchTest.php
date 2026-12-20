<?php

use PHPUnit\Framework\TestCase;

/**
 * canConvert() generator gambar: cukup ekstensi ATAU mime yang cocok, kecuali generator meminta
 * keduanya lewat shouldMatchBothExtensionsAndMimeTypes().
 */
class Resource_ResourceImageGeneratorMatchTest extends TestCase {
    /**
     * @param string $extension
     * @param string $mimeType
     *
     * @return CApp_Model_Resource
     */
    private function makeResource($extension, $mimeType) {
        $resource = new CApp_Model_Resource();
        $resource->file_name = 'berkas.' . $extension;
        $resource->mime_type = $mimeType;

        return $resource;
    }

    /**
     * @return CResources_ImageGenerator_FileType_ImageType
     */
    private function strictImageType() {
        return new class() extends CResources_ImageGenerator_FileType_ImageType {
            public function shouldMatchBothExtensionsAndMimeTypes() {
                return true;
            }
        };
    }

    public function testEitherExtensionOrMimeIsEnoughByDefault() {
        $generator = new CResources_ImageGenerator_FileType_ImageType();

        $this->assertFalse($generator->shouldMatchBothExtensionsAndMimeTypes());
        $this->assertTrue($generator->canConvert($this->makeResource('jpg', 'application/octet-stream')));
        $this->assertTrue($generator->canConvert($this->makeResource('bin', 'image/png')));
        $this->assertTrue($generator->canConvert($this->makeResource('JPG', 'IMAGE/JPEG')), 'tidak peka huruf besar');
        $this->assertFalse($generator->canConvert($this->makeResource('txt', 'text/plain')));
    }

    public function testStrictGeneratorNeedsBothToMatch() {
        $generator = $this->strictImageType();

        $this->assertFalse($generator->canConvert($this->makeResource('jpg', 'application/octet-stream')));
        $this->assertFalse($generator->canConvert($this->makeResource('bin', 'image/png')));
        $this->assertTrue($generator->canConvert($this->makeResource('jpg', 'image/jpeg')));
    }

    public function testPdfGeneratorMatchesOnExtensionWithAGenericMime() {
        $generator = new CResources_ImageGenerator_FileType_PdfType();
        if (!$generator->requirementsAreInstalled()) {
            $this->assertFalse($generator->canConvert($this->makeResource('pdf', 'application/pdf')));

            return;
        }

        $this->assertTrue($generator->canConvert($this->makeResource('pdf', 'application/octet-stream')));
    }
}
