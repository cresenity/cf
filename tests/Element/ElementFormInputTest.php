<?php

use PHPUnit\Framework\TestCase;

class ElementFormInputTest extends TestCase {
    /**
     * @param string $html
     * @param string $tag
     *
     * @return DOMElement
     */
    protected function firstElement($html, $tag) {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $node = $dom->getElementsByTagName($tag)->item(0);
        $this->assertNotNull($node, 'elemen <' . $tag . '> harus ada');

        return $node;
    }

    public function testTextRendersNameIdValueAndFlags() {
        $control = new CElement_FormInput_Text('f_text');
        $control->setValue('a"b<c')->setReadonly()->setPlaceholder('Isi');
        $input = $this->firstElement($control->html(), 'input');

        $this->assertSame('f_text', $input->getAttribute('id'));
        $this->assertSame('f_text', $input->getAttribute('name'));
        $this->assertSame('text', $input->getAttribute('type'));
        $this->assertSame('a"b<c', $input->getAttribute('value'));
        $this->assertSame('readonly', $input->getAttribute('readonly'));
        $this->assertSame('Isi', $input->getAttribute('placeholder'));
        $this->assertSame('control:Text', $input->getAttribute('cres-element'));
    }

    public function testTextValueIsEscapedInMarkup() {
        $control = new CElement_FormInput_Text('f_text_escape');
        $control->setValue('"><script>alert(1)</script>');
        $html = $control->html();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('value="&quot;&gt;&lt;script&gt;', $html);
    }

    public function testTextIsNotReadonlyByDefault() {
        $input = $this->firstElement((new CElement_FormInput_Text('f_text_rw'))->html(), 'input');

        $this->assertFalse($input->hasAttribute('readonly'));
    }

    public function testHiddenRendersValueEscaped() {
        $control = new CElement_FormInput_Hidden('f_hidden');
        $control->setValue('x"y');
        $html = $control->html();
        $input = $this->firstElement($html, 'input');

        $this->assertSame('hidden', $input->getAttribute('type'));
        $this->assertSame('x"y', $input->getAttribute('value'));
        $this->assertStringContainsString('value="x&quot;y"', $html);
    }

    public function testHiddenCurrentlyPrintsNameTwice() {
        // Perilaku saat ini (dikunci, bukan kontrak yang diinginkan): atribut name tercetak dua kali.
        $html = (new CElement_FormInput_Hidden('f_hidden_dup'))->html();

        $this->assertSame(2, substr_count($html, 'name="f_hidden_dup"'));
    }

    public function testPasswordIsTypePasswordWithAutocompleteOff() {
        $control = new CElement_FormInput_Password('f_pass');
        $control->setValue('s3cr"et');
        $input = $this->firstElement($control->html(), 'input');

        $this->assertSame('password', $input->getAttribute('type'));
        $this->assertSame('off', $input->getAttribute('autocomplete'));
        $this->assertSame('s3cr"et', $input->getAttribute('value'));
        $this->assertSame(['toggleVisibility' => false], json_decode($input->getAttribute('cres-config'), true));
    }

    public function testPasswordToggleVisibilityGoesToConfig() {
        $control = new CElement_FormInput_Password('f_pass_toggle');
        $control->setToggleVisibility();
        $input = $this->firstElement($control->html(), 'input');

        $this->assertSame(['toggleVisibility' => true], json_decode($input->getAttribute('cres-config'), true));
    }

    public function testSelectMarksSelectedOption() {
        $control = new CElement_FormInput_Select('f_sel');
        $control->setList(['a' => 'Satu', 'b' => 'Dua']);
        $control->setValue('b');
        $html = $control->html();
        $select = $this->firstElement($html, 'select');

        $this->assertSame('f_sel', $select->getAttribute('name'));
        $options = $select->getElementsByTagName('option');
        $this->assertSame(2, $options->length);
        $this->assertSame('a', $options->item(0)->getAttribute('value'));
        $this->assertFalse($options->item(0)->hasAttribute('selected'));
        $this->assertSame('selected', $options->item(1)->getAttribute('selected'));
        $this->assertSame('Dua', trim($options->item(1)->textContent));
    }

    public function testSelectOptionLabelAndValueAreEscaped() {
        $control = new CElement_FormInput_Select('f_sel_escape');
        $control->setList(['a"b' => 'Du<a</select><script>x</script>', 'c' => 'Tom &amp; Jerry']);
        $html = $control->html();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('value="a&quot;b"', $html);
        $this->assertStringContainsString('>Du&lt;a&lt;/select&gt;&lt;script&gt;x&lt;/script&gt;</option>', $html);
        $this->assertStringContainsString('>Tom &amp; Jerry</option>', $html, 'entitas yang sudah ada tidak di-escape ganda');
        $this->assertSame(1, substr_count($html, '</select>'));
    }

    public function testSelectOptionLabelStaysRawInHtmlMode() {
        $control = new CElement_FormInput_Select('f_sel_html');
        $control->setIsOptionHtml(true);
        $control->setList(['a' => '<b>Satu</b>']);

        $this->assertStringContainsString('><b>Satu</b></option>', $control->html());
    }

    public function testCheckboxCheckedAndLabel() {
        $control = new CElement_FormInput_Checkbox('f_chk');
        $control->setValue('1')->setChecked(true)->setLabel('Setuju');
        $html = $control->html();
        $input = $this->firstElement($html, 'input');

        $this->assertSame('checkbox', $input->getAttribute('type'));
        $this->assertSame('1', $input->getAttribute('value'));
        $this->assertSame('checked', $input->getAttribute('checked'));
        $this->assertStringContainsString('for="f_chk"', $html);
        $this->assertStringContainsString('Setuju', $html);
    }

    public function testCheckboxUncheckedByDefault() {
        $input = $this->firstElement((new CElement_FormInput_Checkbox('f_chk_off'))->html(), 'input');

        $this->assertFalse($input->hasAttribute('checked'));
    }

    public function testRadioChecked() {
        $control = new CElement_FormInput_Radio('f_radio');
        $control->setValue('x')->setChecked(true);
        $input = $this->firstElement($control->html(), 'input');

        $this->assertSame('radio', $input->getAttribute('type'));
        $this->assertSame('x', $input->getAttribute('value'));
        $this->assertSame('checked', $input->getAttribute('checked'));
    }

    public function testEmailAndNumberTypes() {
        $email = new CElement_FormInput_Email('f_mail');
        $email->setValue('a@b.c');
        $number = new CElement_FormInput_Number('f_num');
        $number->setValue(5);

        $this->assertSame('email', $this->firstElement($email->html(), 'input')->getAttribute('type'));
        $this->assertSame('a@b.c', $this->firstElement($email->html(), 'input')->getAttribute('value'));
        $this->assertSame('number', $this->firstElement($number->html(), 'input')->getAttribute('type'));
        $this->assertSame('5', $this->firstElement($number->html(), 'input')->getAttribute('value'));
    }

    public function testDateIsTextWithDatepickerClass() {
        $control = new CElement_FormInput_Date('f_date');
        $control->setValue('2026-12-20');
        $input = $this->firstElement($control->html(), 'input');

        $this->assertSame('text', $input->getAttribute('type'));
        $this->assertSame('2026-12-20', $input->getAttribute('value'));
        $this->assertStringContainsString('datepicker', $input->getAttribute('class'));
    }

    public function testDateAcceptsDateTimeObject() {
        $fromObject = new CElement_FormInput_Date('f_date_obj');
        $fromObject->setValue(new DateTime('2026-12-20 10:00:00'));
        $fromString = new CElement_FormInput_Date('f_date_str');
        $fromString->setValue('2026-12-20');

        $this->assertSame(
            $this->firstElement($fromString->html(), 'input')->getAttribute('value'),
            $this->firstElement($fromObject->html(), 'input')->getAttribute('value')
        );
    }

    public function testFileInputHasNameAndConfig() {
        $html = (new CElement_FormInput_File('f_file'))->html();
        $input = $this->firstElement($html, 'input');

        $this->assertSame('file', $input->getAttribute('type'));
        $this->assertSame('f_file', $input->getAttribute('name'));
        $this->assertSame('control:File', $input->getAttribute('cres-element'));
        $this->assertIsArray(json_decode($input->getAttribute('cres-config'), true));
    }
}
