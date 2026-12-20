<?php

use PHPUnit\Framework\TestCase;

class ElementTranslationTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        $translator = CTranslation::translator();
        // Kunci kedua memetakan hasil terjemahan pertama, jadi terjemahan ganda terlihat sebagai 'ElemDouble'.
        $translator->addLines(['*.ElemSource' => 'ElemOnce', '*.ElemOnce' => 'ElemDouble'], $translator->getLocale());
    }

    /**
     * @param string $html
     *
     * @return void
     */
    protected function assertTranslatedOnce($html) {
        $this->assertStringContainsString('ElemOnce', $html);
        $this->assertStringNotContainsString('ElemDouble', $html);
    }

    public function testWidgetTitleIsTranslatedOnce() {
        $widget = new CElement_Component_Widget('tr_widget');
        $widget->setTitle('ElemSource');

        $this->assertTranslatedOnce($widget->html());
    }

    public function testWidgetTitleWithoutLangStaysRaw() {
        $widget = new CElement_Component_Widget('tr_widget_raw');
        $widget->setTitle('ElemSource', false);

        $this->assertStringContainsString('ElemSource', $widget->html());
        $this->assertStringNotContainsString('ElemOnce', $widget->html());
    }

    public function testFieldLabelIsTranslatedOnce() {
        $field = new CElement_Component_Form_Field('tr_field');
        $field->setLabel('ElemSource');

        $this->assertTranslatedOnce($field->html());
    }

    public function testActionLabelIsTranslatedOnce() {
        $action = new CElement_Component_Action('tr_action');
        $action->setLabel('ElemSource');

        $this->assertTranslatedOnce($action->html());
    }

    public function testTableColumnLabelIsTranslatedOnce() {
        $table = (new CElement_Element_Div('tr_table_root'))->addTable('tr_table');
        $table->setDataFromArray([]);
        $table->addColumn('a')->setLabel('ElemSource');

        $this->assertTranslatedOnce($table->html());
    }

    public function testTabLabelIsRenderedTranslatedOnce() {
        $tabs = (new CElement_Element_Div('tr_tab_root'))->addTabList('tr_tabs');
        $tabs->addTab()->setLabel('ElemSource');

        $this->assertTranslatedOnce($tabs->html());
    }

    public function testTabLabelWithoutLangStaysRaw() {
        $tabs = (new CElement_Element_Div('tr_tab_raw_root'))->addTabList('tr_tabs_raw');
        $tabs->addTab()->setLabel('ElemSource', false);
        $html = $tabs->html();

        $this->assertStringContainsString('ElemSource', $html);
        $this->assertStringNotContainsString('ElemOnce', $html);
    }

    public function testBreadcrumbIsTranslatedOnce() {
        $app = c::app();
        $app->addBreadcrumb('ElemSource', '/tr/breadcrumb');

        $breadcrumb = $app->getBreadcrumb();
        $this->assertSame('/tr/breadcrumb', carr::get($breadcrumb, 'ElemOnce'));
        $this->assertArrayNotHasKey('ElemDouble', $breadcrumb);
    }

    public function testSelectSearchFromCollectionRendersSelect() {
        $control = new CElement_FormInput_SelectSearch('tr_select_search');
        $control->setDataFromCollection(c::collect([['id' => 1, 'name' => 'Satu']]))
            ->setKeyField('id')->setSearchField('name')->setFormat('{name}');
        $html = $control->html();

        $this->assertMatchesRegularExpression('/<select[^>]*name="tr_select_search"[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<select[^>]*"\s*"\s*>/', $html, 'tanpa tanda kutip nyasar');
    }

    public function testSelectSearchFromCollectionRendersSelectedRowWithoutDatabase() {
        $control = new CElement_FormInput_SelectSearch('tr_select_search_value');
        $control->setDataFromCollection(c::collect([['id' => 1, 'name' => 'Satu'], ['id' => 2, 'name' => 'Dua']]))
            ->setKeyField('id')->setSearchField('name')->setFormat('{name}');
        $control->setValue('2');
        $html = $control->html();

        $this->assertMatchesRegularExpression('/<option[^>]*value="2"[^>]*>/', $html);
        $this->assertStringContainsString('Dua', $html);
        $this->assertStringNotContainsString('value="1"', $html);
    }
}
