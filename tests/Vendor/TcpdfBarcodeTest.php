<?php

use PHPUnit\Framework\TestCase;

class TcpdfBarcodeTest extends TestCase {
    /**
     * Dulu require_once mencari tcpdf_barcodes_*.php di system/vendor, bukan system/vendor/TCPDF.
     */
    public function testBarcodesRenderIntoPdf() {
        $pdf = new TCPDF();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $pdf->write2DBarcode('https://cresenity.com', 'QRCODE,M', 10, 10, 30, 30);
        $pdf->write1DBarcode('12345678', 'C128', 10, 50, 60, 15);

        $output = $pdf->Output('', 'S');

        $this->assertStringStartsWith('%PDF', $output);
        $this->assertTrue(class_exists('TCPDF2DBarcode', false));
        $this->assertTrue(class_exists('TCPDFBarcode', false));
    }
}
