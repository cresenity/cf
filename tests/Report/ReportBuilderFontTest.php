<?php

use PHPUnit\Framework\TestCase;

class ReportBuilderFontTest extends TestCase {
    public function testFontSettersWorkOnFreshStaticText() {
        $text = new CReport_Builder_Element_StaticText();
        $result = $text->setFontSize(18)->setFontBold(false)->setFontItalic(false)->setFontStrikeThrough()->setFontName('Courier');

        $this->assertSame($text, $result);
        $this->assertSame(18, $text->getFontSize());
        $this->assertSame('Courier', $text->getFontName());
        $this->assertTrue($text->fontIsStrikeThrough());
        $this->assertFalse($text->fontIsBold());
    }

    public function testFontSettersWorkOnFreshTextField() {
        $field = new CReport_Builder_Element_TextField();
        $field->setFontSize(9);

        $this->assertSame(9, $field->getFontSize());
    }

    public function testFreshElementKeepsNullFontSoReportDefaultApplies() {
        $text = new CReport_Builder_Element_StaticText();

        $this->assertNull($text->getFont());
        $this->assertNull($text->getFontSize());
        $this->assertNull($text->fontIsBold());
    }

    public function testBuilderChainWithFontRendersPdf() {
        $builder = CReport::builder();
        $builder->addTitle()->setHeight(30)->addStaticText()->setWidth(400)->setHeight(30)
            ->setFontSize(18)->setFontBold(false)->setText('City Report');

        $this->assertInstanceOf(TCPDF::class, $builder->getPdf());
    }
}
