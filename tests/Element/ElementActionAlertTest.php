<?php

use PHPUnit\Framework\TestCase;

class ElementActionAlertTest extends TestCase {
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

    public function testActionLinkRendersAnchorWithTargetAndIcon() {
        $action = new CElement_Component_Action('act_link');
        $action->setLabel('Buka')->setIcon('ti ti-eye')->setLink('/x/view/1')->setLinkTarget('_blank');
        $xp = $this->xpath($action->html());
        $anchor = $xp->query('//a[@id="act_link"]')->item(0);

        $this->assertNotNull($anchor);
        $this->assertSame('/x/view/1', $anchor->getAttribute('href'));
        $this->assertSame('_blank', $anchor->getAttribute('target'));
        $this->assertSame('Buka', trim($anchor->textContent));
        $this->assertSame(1, $xp->query('//a[@id="act_link"]/i[contains(@class,"ti-eye")]')->length);
    }

    public function testActionConfirmAddsClassAndEscapedMessage() {
        $action = new CElement_Component_Action('act_confirm');
        $action->setLabel('Hapus')->setLink('/x/del/1')->setConfirm()->setConfirmMessage('Yakin "hapus"? <i>');
        $html = $action->html();
        $anchor = $this->xpath($html)->query('//a[@id="act_confirm"]')->item(0);

        $this->assertStringContainsString('confirm', $anchor->getAttribute('class'));
        $this->assertSame('Yakin "hapus"? <i>', $anchor->getAttribute('data-confirm-message'));
        $this->assertStringContainsString('data-confirm-message="Yakin &quot;hapus&quot;? &lt;i&gt;"', $html);
    }

    public function testActionHrefIsEscaped() {
        $action = new CElement_Component_Action('act_href');
        $action->setLabel('Buka')->setLink('/x?a=1&b="2"');
        $html = $action->html();

        $this->assertStringContainsString('href="/x?a=1&amp;b=&quot;2&quot;"', $html);
        $this->assertSame('/x?a=1&b="2"', $this->xpath($html)->query('//a[@id="act_href"]')->item(0)->getAttribute('href'));
    }

    public function testActionHrefDoesNotDoubleEscape() {
        $action = new CElement_Component_Action('act_href_amp');
        $action->setLabel('Buka')->setLink('/x?a=1&amp;b=2');

        $this->assertStringContainsString('href="/x?a=1&amp;b=2"', $action->html());
    }

    public function testActionLabelIsRawHtml() {
        $action = new CElement_Component_Action('act_label_html');
        $action->setLabel('Ha<b>pus</b>')->setLink('/x');

        $this->assertStringContainsString('>Ha<b>pus</b></a>', $action->html());
    }

    public function testActionSubmitRendersSubmitButton() {
        $action = new CElement_Component_Action('act_submit');
        $action->setLabel('Simpan')->setSubmit(true);
        $html = $action->html();
        $button = $this->xpath($html)->query('//button[@id="act_submit"]')->item(0);

        $this->assertNotNull($button);
        $this->assertSame('submit', $button->getAttribute('type'));
        $this->assertSame('Simpan', trim($button->textContent));
        // Perilaku saat ini: atribut type tercetak dua kali.
        $this->assertSame(2, substr_count($html, 'type="submit"'));
    }

    public function testAlertTypeDismissableAndContent() {
        $alert = new CElement_Component_Alert('alert_danger');
        $alert->setTypeDanger()->setDismissable()->add('Gagal <b>x</b>');
        $xp = $this->xpath($alert->html());
        $node = $xp->query('//div[@id="alert_danger"]')->item(0);

        $this->assertStringContainsString('alert-danger', $node->getAttribute('class'));
        $this->assertStringContainsString('alert-dismissible', $node->getAttribute('class'));
        $this->assertSame(1, $xp->query('//div[@id="alert_danger"]/button[@data-dismiss="alert"]')->length);
        $this->assertSame(1, $xp->query('//div[@id="alert_danger"]//b')->length);
    }

    public function testAlertWithoutDismissableHasNoCloseButton() {
        $alert = new CElement_Component_Alert('alert_plain');
        $alert->setTypeSuccess()->add('OK');
        $xp = $this->xpath($alert->html());

        $this->assertStringContainsString('alert-success', $xp->query('//div[@id="alert_plain"]')->item(0)->getAttribute('class'));
        $this->assertSame(0, $xp->query('//div[@id="alert_plain"]/button')->length);
    }

    public function testWidgetTitleIsRawHtml() {
        $widget = new CElement_Component_Widget('widget_raw_title');
        $widget->setTitle('Ju<b>dul</b>');

        $this->assertStringContainsString('Ju<b>dul</b>', $widget->html());
    }

    public function testDateRegistersDatepickerModule() {
        new CElement_FormInput_Date('date_module');

        $this->assertTrue(
            CManager::isRegisteredModule('datepicker')
            || CManager::isRegisteredModule('bootstrap-4-datepicker')
            || CManager::isRegisteredModule('bootstrap-4-material-datepicker')
        );
    }

    public function testDataTableJsInitialisesTableById() {
        $table = (new CElement_Element_Div('dt_js_root'))->addTable('dt_js');
        $table->setDataFromArray([['a' => 1]]);
        $table->addColumn('a');
        $table->html();
        $js = $table->js();

        $this->assertStringContainsString("jQuery('#dt_js')", $js);
        $this->assertStringContainsString('dataTable', $js);
    }
}
