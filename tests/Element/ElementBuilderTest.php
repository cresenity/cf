<?php

use PHPUnit\Framework\TestCase;

class ElementBuilderTest extends TestCase {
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

    public function testBuildersReturnExpectedTypes() {
        $div = new CElement_Element_Div('builder_root');
        $widget = $div->addWidget('builder_widget');
        $form = $widget->addForm('builder_form');
        $tabs = $div->addTabList('builder_tabs');
        $table = $div->addTable('builder_table');

        $this->assertInstanceOf(CElement_Component_Widget::class, $widget);
        $this->assertInstanceOf(CElement_Component_Form::class, $form);
        $this->assertInstanceOf(CElement_List_TabList::class, $tabs);
        $this->assertInstanceOf(CElement_Component_DataTable::class, $table);
    }

    public function testWidgetRendersTitleIconAndNestedForm() {
        $div = new CElement_Element_Div('wf_root');
        $widget = $div->addWidget('wf_widget')->setTitle('Judul')->setIcon('ti ti-server');
        $form = $widget->addForm('wf_form')->setMethod('post')->setAction('/x/save');
        $form->addField()->setLabel('Nama')->addControl('name', 'text')->setValue('Budi');
        $form->addControl('act', 'hidden')->setValue('save');
        $form->addActionList()->setStyle('form-action')->addAction()->setLabel('Simpan')->setSubmit(true);
        $xp = $this->xpath($div->html());

        $this->assertSame('Judul', trim($xp->query('//div[@id="wf_widget"]//h5')->item(0)->textContent));
        $this->assertSame(1, $xp->query('//div[@id="wf_widget"]//i[contains(@class,"ti-server")]')->length);
        $formNode = $xp->query('//div[@id="wf_widget"]//form[@id="wf_form"]')->item(0);
        $this->assertNotNull($formNode, 'form ada di dalam widget');
        $this->assertSame('POST', $formNode->getAttribute('method'));
        $this->assertSame('/x/save', $formNode->getAttribute('action'));
        $this->assertSame('Nama', trim($xp->query('//form[@id="wf_form"]//label[contains(@class,"control-label")]')->item(0)->textContent));
        $this->assertSame('Budi', $xp->query('//form[@id="wf_form"]//input[@name="name"]')->item(0)->getAttribute('value'));
        $this->assertSame('save', $xp->query('//form[@id="wf_form"]//input[@type="hidden"][@id="act"]')->item(0)->getAttribute('value'));
        $this->assertSame(1, $xp->query('//form[@id="wf_form"]//button[@type="submit"]')->length);
    }

    public function testAjaxFormUsesActionAndBindsSubmitInJs() {
        $form = new CElement_Component_Form('ajax_form');
        $form->setAjaxSubmit(true)->setAction('/x/tab')->setAjaxSubmitTarget('ajax_target');
        $node = $this->xpath($form->html())->query('//form[@id="ajax_form"]')->item(0);
        $js = $form->js();

        $this->assertSame('/x/tab', $node->getAttribute('action'));
        $this->assertStringContainsString("$('#ajax_form').submit(", $js);
        $this->assertStringContainsString('ajax_target', $js);
    }

    public function testTabListAjaxContentIdAndUrl() {
        $tabs = (new CElement_Element_Div('tab_root'))->addTabList('myTab')->setTabPositionTop();
        $tabs->addTab()->setLabel('Ringkasan')->setAjaxUrl('/x/tabSummary/1');
        $xp = $this->xpath($tabs->html());
        $link = $xp->query('//ul[@id="myTab-tab-nav"]//a')->item(0);

        $this->assertSame('myTab-ajax-tab-content', CElement_List_TabList::ajaxContentId('myTab'));
        $this->assertSame('/x/tabSummary/1', $link->getAttribute('data-url'));
        $this->assertSame('myTab-ajax-tab-content', $link->getAttribute('data-target'));
        $this->assertSame('Ringkasan', trim($link->textContent));
    }

    public function testDataTableFromArrayRendersHeaderRowsAndCallback() {
        $table = (new CElement_Element_Div('tbl_root'))->addTable('tbl_array');
        $table->setDataFromArray([['port' => 80, 'state' => 'public'], ['port' => 22, 'state' => 'private']]);
        $table->addColumn('port')->setLabel('Porta');
        $table->addColumn('state')->setLabel('Jangkauan')->setCallback(function ($row, $value) {
            return $value == 'public' ? '<span class="badge">publik</span>' : $value;
        });
        $xp = $this->xpath($table->html());

        $headers = $xp->query('//table[@id="tbl_array"]/thead//th');
        $this->assertSame(2, $headers->length);
        $this->assertSame('Porta', trim($headers->item(0)->textContent));
        $this->assertSame('Jangkauan', trim($headers->item(1)->textContent));
        $this->assertSame(2, $xp->query('//table[@id="tbl_array"]/tbody/tr')->length);
        $this->assertSame('80', trim($xp->query('//tbody/tr[1]/td[@data-column="port"]')->item(0)->textContent));
        $this->assertSame(1, $xp->query('//tbody/tr[1]/td[@data-column="state"]/span[@class="badge"]')->length);
        $this->assertSame('private', trim($xp->query('//tbody/tr[2]/td[@data-column="state"]')->item(0)->textContent));
    }
}
