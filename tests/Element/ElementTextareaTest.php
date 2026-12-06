<?php

use PHPUnit\Framework\TestCase;

class ElementTextareaTest extends TestCase {
    public function testValueIsEscapedInsideTextarea() {
        $control = new CElement_FormInput_Textarea('textarea_escape');
        $control->setValue('a & <b>x</b></textarea><script>alert(1)</script>');

        $html = $control->html();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('a &amp; &lt;b&gt;x&lt;/b&gt;&lt;/textarea&gt;&lt;script&gt;', $html);
        $this->assertSame(1, substr_count($html, '</textarea>'), 'hanya penutup milik elemen itu sendiri');
    }

    public function testHtmlStringStaysRaw() {
        $control = new CElement_FormInput_Textarea('textarea_html_string');
        $control->setValue(new CBase_HtmlString('<b>x</b>'));

        $this->assertStringContainsString('><b>x</b></textarea>', $control->html());
    }

    public function testNullValueRendersEmpty() {
        $control = new CElement_FormInput_Textarea('textarea_null');

        $this->assertStringContainsString('></textarea>', $control->html());
    }
}
