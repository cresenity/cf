<?php

use PHPUnit\Framework\TestCase;

class ElementDataTableAjaxTest extends TestCase {
    /**
     * @return array[]
     */
    protected function rows() {
        return [
            ['id' => 1, 'name' => 'Satu'],
            ['id' => 2, 'name' => 'Du<a'],
            ['id' => 3, 'name' => 'Tiga'],
        ];
    }

    /**
     * @param string $id
     *
     * @return CElement_Component_DataTable
     */
    protected function closureTable($id) {
        $rows = $this->rows();
        $table = (new CElement_Element_Div($id . '_root'))->addTable($id);
        $table->setDataFromClosure(function (CManager_DataProviderParameter $parameter) use ($rows) {
            $perPage = $parameter->getPerPage() ?: 10;
            $page = $parameter->getPage() ?: 1;

            return c::paginator(array_slice($rows, ($page - 1) * $perPage, $perPage), count($rows), $perPage, $page, [
                'path' => CPagination_Paginator::resolveCurrentPath(),
            ]);
        });
        $table->addColumn('id')->setLabel('ID');
        $table->addColumn('name')->setLabel('Nama');
        $table->setAjax(true);

        return $table;
    }

    /**
     * @param CElement_Component_DataTable $table
     * @param array                        $input
     *
     * @return array
     */
    protected function runAjax(CElement_Component_DataTable $table, array $input) {
        $table->html();
        $js = $table->js();
        $this->assertSame(1, preg_match('#cresenity/ajax/([0-9a-f]+)#', $js, $match), 'JS memuat URL ajax');

        $method = CAjax_Method::createFromJson(CTemporary::disk()->get(CAjax::temporaryFile($match[1])));
        $previousGet = $_GET;
        $_GET = $input;
        c::request()->query->replace($input);

        try {
            // Langsung ke engine: pemeriksaan auth metode ajax bukan objek test ini.
            $response = CAjax_Method::createEngine($method, $input)->execute();
        } finally {
            $_GET = $previousGet;
            c::request()->query->replace($previousGet);
        }
        $content = $response instanceof CHTTP_JsonResponse ? $response->getContent() : json_encode($response);

        return json_decode($content, true);
    }

    public function testAjaxTableRendersEmptyBodyAndAjaxUrl() {
        $table = $this->closureTable('aj_shell');
        $html = $table->html();

        $this->assertSame(0, substr_count($html, '<td'), 'baris diambil lewat ajax, bukan saat render');
        $this->assertStringContainsString('cresenity/ajax/', $table->js());
    }

    public function testAjaxClosureReturnsFirstPage() {
        $data = $this->runAjax($this->closureTable('aj_page1'), ['sEcho' => 3, 'iDisplayStart' => 0, 'iDisplayLength' => 2]);
        $datatable = $data['datatable'];

        $this->assertSame(3, $datatable['sEcho']);
        $this->assertSame(3, $datatable['iTotalRecords']);
        $this->assertCount(2, $datatable['aaData']);
        $this->assertStringContainsString('Satu', json_encode($datatable['aaData'][0]));
    }

    public function testAjaxClosureReturnsSecondPage() {
        $data = $this->runAjax($this->closureTable('aj_page2'), ['sEcho' => 4, 'iDisplayStart' => 2, 'iDisplayLength' => 2]);

        $this->assertCount(1, $data['datatable']['aaData']);
        $this->assertStringContainsString('Tiga', json_encode($data['datatable']['aaData'][0]));
    }

    public function testAjaxCellValueIsRawByDefault() {
        $data = $this->runAjax($this->closureTable('aj_raw'), ['sEcho' => 1, 'iDisplayStart' => 0, 'iDisplayLength' => 10]);

        $this->assertContains('Du<a', $data['datatable']['aaData'][1]);
    }

    public function testAjaxCellValueIsEscapedWhenEnabled() {
        $table = $this->closureTable('aj_escape');
        $table->setEscapeRawValue(true);
        $data = $this->runAjax($table, ['sEcho' => 1, 'iDisplayStart' => 0, 'iDisplayLength' => 10]);

        $this->assertContains('Du&lt;a', $data['datatable']['aaData'][1]);
        $this->assertNotContains('Du<a', $data['datatable']['aaData'][1]);
    }

    public function testArrayDataIsDroppedWhenAjaxIsEnabled() {
        // Gotcha terdokumentasi: setDataFromArray() + setAjax() menghapus data array (requery()).
        $table = (new CElement_Element_Div('aj_array_root'))->addTable('aj_array');
        $table->setDataFromArray($this->rows());
        $table->addColumn('id');
        $table->setAjax(true);

        $this->assertSame(0, substr_count($table->html(), '<td'));
        $this->assertFalse($table->getQuery() instanceof CManager_Contract_DataProviderInterface);
    }
}
