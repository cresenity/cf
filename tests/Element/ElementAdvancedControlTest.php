<?php

use PHPUnit\Framework\TestCase;

class ElementAdvancedControlTest extends TestCase {
    /**
     * @param string $html
     *
     * @return DOMXPath
     */
    protected function xpath($html) {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($dom);
    }

    public function testDateRangeRendersStartAndEndInputs() {
        $control = new CElement_FormInput_DateRange('range_basic');
        $control->setValueStart('2026-12-01');
        $control->setValueEnd('2026-12-20');
        $xp = $this->xpath($control->html());

        $this->assertSame('2026-12-01', $xp->query('//input[@name="range_basic[start]"]')->item(0)->getAttribute('value'));
        $this->assertSame('2026-12-20', $xp->query('//input[@name="range_basic[end]"]')->item(0)->getAttribute('value'));
        $this->assertStringContainsString("$('#range_basic').datepicker(", $control->js());
    }

    public function testDateRangeCastsDateTimeWithTime() {
        // Perilaku saat ini: objek DateTime jadi Y-m-d H:i:s walau format picker yyyy-mm-dd.
        $control = new CElement_FormInput_DateRange('range_object');
        $control->setValueStart(new DateTime('2026-12-01'));
        $xp = $this->xpath($control->html());

        $this->assertSame('2026-12-01 00:00:00', $xp->query('//input[@name="range_object[start]"]')->item(0)->getAttribute('value'));
    }

    public function testDateRangeValueIsEscaped() {
        $control = new CElement_FormInput_DateRange('range_escape');
        $control->setValueStart('a"b');

        $this->assertStringContainsString('value="a&quot;b"', $control->html());
    }

    public function testAutoNumericRendersFormatAttributes() {
        $control = new CElement_FormInput_AutoNumeric('auto_num');
        $control->setValue(1234.5);
        $input = $this->xpath($control->html())->query('//input[@id="auto_num"]')->item(0);

        $this->assertSame('1234.5', $input->getAttribute('value'));
        $this->assertSame('control:AutoNumeric', $input->getAttribute('cres-element'));
        $this->assertNotSame('', $input->getAttribute('data-a-sep'));
        $this->assertNotSame('', $input->getAttribute('data-a-dec'));
        $this->assertSame(['applyJs' => 'autoNumeric'], json_decode($input->getAttribute('cres-config'), true));
    }

    public function testCurrencyBindsFormatOnBlur() {
        $control = new CElement_FormInput_Currency('cur_ctl');
        $control->setValue(1500);
        $js = $control->js();

        $this->assertSame('1500', $this->xpath($control->html())->query('//input[@id="cur_ctl"]')->item(0)->getAttribute('value'));
        $this->assertStringContainsString('cresenity.formatCurrency', $js);
        $this->assertStringContainsString('cresenity.unformatCurrency', $js);
    }

    public function testTimeRendersValueAndTimepicker() {
        $control = new CElement_FormInput_Time('time_ctl');
        $control->setValue('10:30');

        $this->assertSame('10:30', $this->xpath($control->html())->query('//input[@id="time_ctl"]')->item(0)->getAttribute('value'));
        $this->assertStringContainsString('defaultTime: "10:30"', $control->js());
    }

    public function testTimeValueIsEscaped() {
        $control = new CElement_FormInput_Time('time_escape');
        $control->setValue("10'30\"</script>");

        $this->assertStringContainsString('value="10&#039;30&quot;&lt;/script&gt;"', $control->html());
        $this->assertStringContainsString('defaultTime: "10\u002730\u0022\u003C\/script\u003E"', $control->js());
    }

    public function testTimeWithoutValueKeepsDefaultFalse() {
        $this->assertStringContainsString("defaultTime: 'false'", (new CElement_FormInput_Time('time_empty'))->js());
    }

    public function testCheckboxListRendersOneCheckboxPerItem() {
        $control = new CElement_FormInput_CheckboxList('cb_list');
        $control->setList(['a' => 'Apel', 'b' => 'Jeruk']);
        $xp = $this->xpath($control->html());

        $this->assertSame(1, $xp->query('//input[@type="checkbox"][@name="cb_list[a]"]')->length);
        $this->assertSame(1, $xp->query('//input[@type="checkbox"][@name="cb_list[b]"]')->length);
        $this->assertStringContainsString('Jeruk', $xp->query('//div[@id="cb_list"]')->item(0)->textContent);
    }

    public function testCheckboxListChecksGivenKeys() {
        $control = new CElement_FormInput_CheckboxList('cb_list_value');
        $control->setList(['a' => 'Apel', 'b' => 'Jeruk', 3 => 'Mangga']);
        $control->setValue(['b', '3']);
        $xp = $this->xpath($control->html());

        $this->assertSame(0, $xp->query('//input[@name="cb_list_value[a]"][@checked]')->length);
        $this->assertSame(1, $xp->query('//input[@name="cb_list_value[b]"][@checked]')->length);
        $this->assertSame(1, $xp->query('//input[@name="cb_list_value[3]"][@checked]')->length);
    }

    public function testCheckboxListAcceptsSingleKeyAndNoValue() {
        $single = new CElement_FormInput_CheckboxList('cb_list_single');
        $single->setList(['a' => 'Apel', 'b' => 'Jeruk']);
        $single->setValue('a');
        $none = new CElement_FormInput_CheckboxList('cb_list_none');
        $none->setList(['a' => 'Apel']);

        $this->assertSame(1, $this->xpath($single->html())->query('//input[@name="cb_list_single[a]"][@checked]')->length);
        $this->assertSame(0, $this->xpath($none->html())->query('//input[@checked]')->length);
    }

    public function testFileAjaxConfigCarriesAcceptAndAjaxUrl() {
        $control = new CElement_FormInput_FileAjax('file_ajax');
        $node = $this->xpath($control->html())->query('//div[@id="container-file_ajax"]')->item(0);
        $config = json_decode($node->getAttribute('cres-config'), true);

        $this->assertSame('control:FileAjax', $node->getAttribute('cres-element'));
        $this->assertSame('file_ajax', $config['ajaxName']);
        $this->assertNotEmpty($config['ajaxUrl']);
        $this->assertArrayHasKey('acceptFile', $config);
    }

    public function testImageAjaxRendersContainerAndUploadTrigger() {
        $control = new CElement_FormInput_ImageAjax('img_ajax');
        $xp = $this->xpath($control->html());

        $this->assertSame(1, $xp->query('//div[@id="container-img_ajax"]')->length);
        $this->assertSame(1, $xp->query('//img[@id="cimg-img_ajax"]')->length);
        $this->assertStringContainsString("$('#input-temp-img_ajax').trigger('click')", $control->js());
    }
}
