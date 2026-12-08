<?php

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Reader\Html;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Illuminate\Contracts\Support\Arrayable;
use PhpOffice\PhpSpreadsheet\Shared\StringHelper;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Cell\Cell as SpreadsheetCell;

class CExporter_Sheet {
    use CExporter_Trait_DelegatedMacroableTrait,
        CExporter_Trait_HasEventBusTrait;

    /**
     * @var int
     */
    protected $chunkSize;

    /**
     * @var CExporter_File_TemporaryFileFactory
     */
    protected $temporaryFileFactory;

    /**
     * @var object
     */
    protected $exportable;

    /**
     * @var Worksheet
     */
    private $worksheet;

    /**
     * Spreadsheet row numbers of the rows the last toArray() returned.
     *
     * @var int[]
     */
    protected $rowIndexes = [];

    public function __construct(Worksheet $worksheet) {
        $this->worksheet = $worksheet;
        $this->chunkSize = CExporter::config()->get('exports.chunk_size', 100);
        $this->temporaryFileFactory = CExporter_File_TemporaryFileFactory::instance();
    }

    /**
     * @param string|int $index
     *
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws SheetNotFoundException
     *
     * @return Sheet
     */
    public static function make(Spreadsheet $spreadsheet, $index) {
        if (is_numeric($index)) {
            return self::byIndex($spreadsheet, $index);
        }

        return self::byName($spreadsheet, $index);
    }

    /**
     * @param int $index
     *
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws SheetNotFoundException
     *
     * @return CExporter_Sheet
     */
    public static function byIndex(Spreadsheet $spreadsheet, $index) {
        if (!isset($spreadsheet->getAllSheets()[$index])) {
            throw CExporter_Exception_SheetNotFoundException::byIndex($index, $spreadsheet->getSheetCount());
        }

        return new static($spreadsheet->getSheet($index));
    }

    /**
     * @param string $name
     *
     * @throws SheetNotFoundException
     *
     * @return CExporter_Sheet
     */
    public static function byName(Spreadsheet $spreadsheet, $name) {
        if (!$spreadsheet->sheetNameExists($name)) {
            throw CExporter_Exception_SheetNotFoundException::byName($name);
        }

        return new static($spreadsheet->getSheetByName($name));
    }

    /**
     * @param object $sheetExport
     *
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     */
    public function open($sheetExport) {
        $this->exportable = $sheetExport;

        if ($sheetExport instanceof CExporter_Concern_WithCustomValueBinder) {
            SpreadsheetCell::setValueBinder($sheetExport);
        }

        if ($sheetExport instanceof CExporter_Concern_WithEvents) {
            $this->registerListeners($sheetExport->registerEvents());
        }

        $this->raise(new CExporter_Event_BeforeSheet($this, $this->exportable));

        if ($sheetExport instanceof CExporter_Concern_WithTitle) {
            $title = $sheetExport->title();
            $title = str_replace(['*', ':', '/', '\\', '?', '[', ']'], '', $title);
            if (StringHelper::countCharacters($title) > Worksheet::SHEET_TITLE_MAXIMUM_LENGTH) {
                $title = StringHelper::substring($title, 0, Worksheet::SHEET_TITLE_MAXIMUM_LENGTH);
            }
            $this->worksheet->setTitle($title);
        }

        if (($sheetExport instanceof CExporter_Concern_FromQuery || $sheetExport instanceof CExporter_Concern_FromCollection || $sheetExport instanceof CExporter_Concern_FromArray || $sheetExport instanceof CExporter_Concern_FromSql) && $sheetExport instanceof CExporter_Concern_FromView) {
            throw CExporter_Exception_ConcernConflictException::queryOrCollectionAndView();
        }

        if (!$sheetExport instanceof CExporter_Concern_FromView && $sheetExport instanceof CExporter_Concern_WithHeadings) {
            if ($sheetExport instanceof CExporter_Concern_WithCustomStartCell) {
                $startCell = $sheetExport->startCell();
            }

            $this->append(
                CExporter_Helper_ArrayHelper::ensureMultipleRows($sheetExport->headings()),
                isset($startCell) ? $startCell : null,
                $this->hasStrictNullComparison($sheetExport)
            );
        }

    }

    /**
     * @param object $sheetExport
     *
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws \PhpOffice\PhpSpreadsheet\Reader\Exception
     */
    public function export($sheetExport) {
        $this->open($sheetExport);

        if ($sheetExport instanceof CExporter_Concern_FromView) {
            $this->fromView($sheetExport);
        } else {
            if ($sheetExport instanceof CExporter_Concern_FromQuery) {
                $this->fromQuery($sheetExport, $this->worksheet);
            }

            if ($sheetExport instanceof CExporter_Concern_FromSql) {
                $this->fromSql($sheetExport, $this->worksheet);
            }

            if ($sheetExport instanceof CExporter_Concern_FromCollection) {
                $this->fromCollection($sheetExport);
            }
            if ($sheetExport instanceof CExporter_Concern_FromDataTable) {
                $this->fromDataTable($sheetExport);
            }

            if ($sheetExport instanceof CExporter_Concern_FromArray) {
                $this->fromArray($sheetExport);
            }

            if ($sheetExport instanceof CExporter_Concern_FromIterator) {
                $this->fromIterator($sheetExport);
            }

            if ($sheetExport instanceof CExporter_Concern_FromGenerator) {
                $this->fromGenerator($sheetExport);
            }
        }

        $this->close($sheetExport);
    }

    /**
     * @param object $import
     * @param int    $startRow
     */
    public function import($import, $startRow = 1) {
        if ($import instanceof CExporter_Concern_WithEvents) {
            $this->registerListeners($import->registerEvents());
        }

        $this->raise(new CExporter_Event_BeforeSheet($this, $this->exportable));

        if ($import instanceof CExporter_Concern_WithProgressBar && !$import instanceof CExporter_Concern_WithChunkReading) {
            $import->getConsoleOutput()->progressStart($this->worksheet->getHighestRow());
        }

        $calculatesFormulas = $import instanceof CExporter_Concern_WithCalculatedFormulas;
        $formatData = $import instanceof CExporter_Concern_WithFormatData;

        if ($import instanceof CExporter_Concern_WithMappedCells) {
            CExporter_MappedReader::map($import, $this->worksheet);
        } else {
            if ($import instanceof CExporter_Concern_ToModel) {
                CExporter::modelImporter()->import($this->worksheet, $import, $startRow);
            }

            if ($import instanceof CExporter_Concern_ToCollection) {
                $rows = $this->toCollection($import, $startRow, null, $calculatesFormulas, $formatData);
                if ($import instanceof CExporter_Concern_WithValidation) {
                    $rows = $this->validated($import, $startRow, $rows);
                }

                $import->collection($rows);
            }

            if ($import instanceof CExporter_Concern_ToArray) {
                $rows = $this->toArray($import, $startRow, null, $calculatesFormulas, $formatData);

                if ($import instanceof CExporter_Concern_WithValidation) {
                    $rows = $this->validated($import, $startRow, $rows);
                }

                $import->toArray($rows);
            }
        }

        if ($import instanceof CExporter_Concern_OnEachRow) {
            $headingRow = CExporter_Import_HeadingRowExtractor::extract($this->worksheet, $import);

            $skipsEmptyRows = static::skipsEmptyRows($import);
            foreach ($this->worksheet->getRowIterator()->resetStart(isset($startRow) ? $startRow : 1) as $row) {
                $sheetRow = new CExporter_Row($row, $headingRow);
                if ($skipsEmptyRows && static::isEmptyRow($sheetRow->toArray(null, $calculatesFormulas, $formatData))) {
                    continue;
                }

                if ($import instanceof CExporter_Concern_WithValidation) {
                    $toValidate = [$sheetRow->getIndex() => $sheetRow->toArray(null, $import instanceof CExporter_Concern_WithCalculatedFormulas)];

                    try {
                        CExporter_Validator_RowValidator::instance()->validate($toValidate, $import);
                        $import->onRow($sheetRow);
                    } catch (CExporter_Exception_RowSkippedException $e) {
                    }
                } else {
                    $import->onRow($sheetRow);
                }

                if ($import instanceof CExporter_Concern_WithProgressBar) {
                    $import->getConsoleOutput()->progressAdvance();
                }
            }
        }

        $this->raise(new CExporter_Event_AfterSheet($this, $this->exportable));

        if ($import instanceof CExporter_Concern_WithProgressBar && !$import instanceof CExporter_Concern_WithChunkReading) {
            $import->getConsoleOutput()->progressFinish();
        }
    }

    /**
     * @param object   $import
     * @param null|int $startRow
     * @param null     $nullValue
     * @param bool     $calculateFormulas
     * @param bool     $formatData
     *
     * @return array
     */
    public function toArray($import, $startRow = null, $nullValue = null, $calculateFormulas = false, $formatData = false) {
        if ($startRow > $this->worksheet->getHighestRow()) {
            return [];
        }
        $endRow = CExporter_Import_EndRowFinder::find($import, $startRow, $this->worksheet->getHighestRow());
        $headingRow = CExporter_Import_HeadingRowExtractor::extract($this->worksheet, $import);
        $endColumn = $import instanceof CExporter_Concern_WithColumnLimit ? $import->endColumn() : null;
        $rows = [];
        $this->rowIndexes = [];
        $skipsEmptyRows = static::skipsEmptyRows($import);
        foreach ($this->worksheet->getRowIterator($startRow, $endRow) as $row) {
            $rowIndex = $row->getRowIndex();
            $row = (new CExporter_Row($row, $headingRow))->toArray($nullValue, $calculateFormulas, $formatData);
            if ($skipsEmptyRows && static::isEmptyRow($row)) {
                continue;
            }
            $this->rowIndexes[] = $rowIndex;

            if ($import instanceof CExporter_Concern_WithMapping) {
                $row = $import->map($row);
            }

            $rows[] = $row;

            if ($import instanceof CExporter_Concern_WithProgressBar) {
                $import->getConsoleOutput()->progressAdvance();
            }
        }

        return $rows;
    }

    /**
     * @param object   $import
     * @param null|int $startRow
     * @param null     $nullValue
     * @param bool     $calculateFormulas
     * @param bool     $formatData
     *
     * @return CCollection
     */
    public function toCollection($import, $startRow = null, $nullValue = null, $calculateFormulas = false, $formatData = false) {
        return c::collect(array_map(function (array $row) {
            return c::collect($row);
        }, $this->toArray($import, $startRow, $nullValue, $calculateFormulas, $formatData)));
    }

    /**
     * @param object $sheetExport
     *
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     */
    public function close($sheetExport) {
        $this->exportable = $sheetExport;

        //setelah data ditulis (upstream 3.1.59): drawing/chart di open() bisa tertimpa append
        if ($sheetExport instanceof CExporter_Concern_WithCharts) {
            $this->addCharts($sheetExport->charts());
        }

        if ($sheetExport instanceof CExporter_Concern_WithDrawings) {
            $this->addDrawings($sheetExport->drawings());
        }

        if ($sheetExport instanceof CExporter_Concern_WithColumnFormatting) {
            foreach ($sheetExport->columnFormats() as $column => $format) {
                // a column with no detected format keeps General; NumberFormat::setFormatCode() is string-typed since PhpSpreadsheet 1.30
                if ($format === null || $format === '') {
                    continue;
                }
                $this->formatColumn($column, $format);
            }
        }

        if ($sheetExport instanceof CExporter_Concern_ShouldAutoSize) {
            $this->autoSize();
        }

        if ($sheetExport instanceof CExporter_Concern_WithColumnWidths) {
            foreach ($sheetExport->columnWidths() as $column => $width) {
                $this->worksheet->getColumnDimension($column)->setAutoSize(false)->setWidth($width);
            }
        }

        if ($sheetExport instanceof CExporter_Concern_WithFreezePane) {
            $this->worksheet->freezePane($sheetExport->freezePane());
        }

        if ($sheetExport instanceof CExporter_Concern_WithTabColor) {
            $tabColor = $sheetExport->tabColor();
            $this->worksheet->getTabColor()->setARGB($tabColor instanceof PhpOffice\PhpSpreadsheet\Style\Color ? $tabColor->getARGB() : $tabColor);
        }

        if ($sheetExport instanceof CExporter_Concern_WithPrintArea) {
            $this->worksheet->getPageSetup()->setPrintArea($sheetExport->printArea());
        }

        if ($sheetExport instanceof CExporter_Concern_WithPageBreaks) {
            foreach ($sheetExport->pageBreaks() as $cell) {
                $this->worksheet->setBreak($cell, Worksheet::BREAK_ROW);
            }
        }

        if ($sheetExport instanceof CExporter_Concern_WithSheetProtection) {
            $this->protectSheet($sheetExport->sheetProtection());
        }

        if ($sheetExport instanceof CExporter_Concern_WithStyles) {
            $styles = $sheetExport->styles($this->worksheet);
            if (is_array($styles)) {
                foreach ($styles as $coordinate => $coordinateStyles) {
                    if (is_numeric($coordinate)) {
                        $coordinate = 'A' . $coordinate . ':' . $this->worksheet->getHighestColumn($coordinate) . $coordinate;
                    }

                    $this->worksheet->getStyle($coordinate)->applyFromArray($coordinateStyles);
                }
            }
        }
        $this->raise(new CExporter_Event_AfterSheet($this, $this->exportable));

        $this->clearListeners();
    }

    /**
     * @param array $options kunci = nama setter Protection tanpa "set" (password, sort, formatCells, ...)
     *
     * @throws InvalidArgumentException
     *
     * @return void
     */
    protected function protectSheet(array $options) {
        $protection = $this->worksheet->getProtection();
        $protection->setSheet(true);

        foreach ($options as $option => $value) {
            $setter = 'set' . ucfirst((string) $option);
            if ($option === 'sheet' || !method_exists($protection, $setter)) {
                throw new InvalidArgumentException('Opsi sheetProtection tidak dikenal: ' . $option);
            }
            $protection->{$setter}($value);
        }
    }

    /**
     * @param FromView $sheetExport
     * @param null|int $sheetIndex
     *
     * @throws \PhpOffice\PhpSpreadsheet\Reader\Exception
     */
    public function fromView(CExporter_Concern_FromView $sheetExport, $sheetIndex = null) {
        $temporaryFile = $this->temporaryFileFactory->makeLocal();
        $temporaryFile->put($sheetExport->view()->render());

        $spreadsheet = $this->worksheet->getParent();

        /** @var Html $reader */
        $reader = IOFactory::createReader('Html');

        // If no sheetIndex given, insert content into the last sheet
        $reader->setSheetIndex($sheetIndex ?: $spreadsheet->getSheetCount() - 1);
        $reader->loadIntoExisting($temporaryFile->getLocalPath(), $spreadsheet);

        $temporaryFile->delete();
    }

    public function fromQuery(CExporter_Concern_FromQuery $sheetExport, Worksheet $worksheet) {
        //chunk() menambah limit/offset/order ke builder; query milik export tidak ikut berubah
        $query = clone $sheetExport->query();
        $query->chunk($this->getChunkSize($sheetExport), function ($chunk) use ($sheetExport, $worksheet) {
            $this->appendRows($chunk, $sheetExport);
        });
    }

    public function fromSql(CExporter_Concern_FromSql $sheetExport, Worksheet $worksheet) {
        CExporter_Helper_SqlHelper::chunkSqlResult($sheetExport->sql(), $this->getChunkSize($sheetExport), function ($chunk) use ($sheetExport, $worksheet) {
            $this->appendRows($chunk, $sheetExport);
        });
    }

    public function fromCollection(CExporter_Concern_FromCollection $sheetExport) {
        $this->appendRows($sheetExport->collection()->all(), $sheetExport);
    }

    public function fromDataTable(CExporter_Concern_FromDataTable $sheetExport) {
        $dataTable = $sheetExport->dataTable();
        $this->appendRows($dataTable->getCollection()->all(), $sheetExport);
    }

    public function fromArray(CExporter_Concern_FromArray $sheetExport) {
        $this->appendRows($sheetExport->getArray(), $sheetExport);
    }

    public function fromIterator(CExporter_Concern_FromIterator $sheetExport) {
        $this->appendRows($sheetExport->iterator(), $sheetExport);
    }

    public function fromGenerator(CExporter_Concern_FromGenerator $sheetExport) {
        $this->appendRows($sheetExport->generator(), $sheetExport);
    }

    /**
     * @param null|string $startCell
     * @param bool        $strictNullComparison
     */
    public function append(array $rows, $startCell = null, $strictNullComparison = false) {
        if (!$startCell) {
            $startCell = 'A1';
        }

        if ($this->hasRows()) {
            $startCell = CExporter_Helper_CellHelper::getColumnFromCoordinate($startCell) . ($this->worksheet->getHighestRow() + 1);
        }

        $this->worksheet->fromArray($rows, null, $startCell, $strictNullComparison);
    }

    public function autoSize() {
        foreach ($this->buildColumnRange('A', $this->worksheet->getHighestDataColumn()) as $col) {
            $dimension = $this->worksheet->getColumnDimension($col);
            // Only auto-size columns that have not have an explicit width.
            if ($dimension->getWidth() == -1) {
                $dimension->setAutoSize(true);
            }
        }
    }

    /**
     * @param string $column
     * @param string $format
     *
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     */
    public function formatColumn($column, $format) {
        $startRow = 1;
        if ($this->exportable instanceof CExporter_Concern_WithHeadings) {
            $startRow = 2;
        }
        $this->worksheet
            ->getStyle($column . $startRow . ':' . $column . $this->worksheet->getHighestRow())
            ->getNumberFormat()
            ->setFormatCode($format);
    }

    /**
     * @param int $chunkSize
     *
     * @return Sheet
     */
    public function chunkSize($chunkSize) {
        $this->chunkSize = $chunkSize;

        return $this;
    }

    /**
     * @return Worksheet
     */
    public function getDelegate() {
        return $this->worksheet;
    }

    /**
     * @param Chart|Chart[] $charts
     */
    public function addCharts($charts) {
        $charts = \is_array($charts) ? $charts : [$charts];

        foreach ($charts as $chart) {
            $this->worksheet->addChart($chart);
        }
    }

    /**
     * @param BaseDrawing|BaseDrawing[] $drawings
     */
    public function addDrawings($drawings) {
        $drawings = \is_array($drawings) ? $drawings : [$drawings];

        foreach ($drawings as $drawing) {
            $drawing->setWorksheet($this->worksheet);
        }
    }

    /**
     * @param string $concern
     *
     * @return string
     */
    public function hasConcern($concern) {
        return $this->exportable instanceof $concern;
    }

    /**
     * @param iterable $rows
     * @param object   $sheetExport
     */
    public function appendRows($rows, $sheetExport) {
        if (method_exists($sheetExport, 'prepareRows')) {
            $rows = $sheetExport->prepareRows($rows);
        }
        $rows = $rows instanceof CCollection_LazyCollection ? $rows : new CCollection($rows);

        $rows->flatMap(function ($row) use ($sheetExport) {
            if ($sheetExport instanceof CExporter_Concern_WithMapping) {
                $row = $sheetExport->map($row);
            }
            if ($sheetExport instanceof CExporter_Concern_WithCustomValueBinder) {
                SpreadsheetCell::setValueBinder($sheetExport);
            }

            return CExporter_Helper_ArrayHelper::ensureMultipleRows(
                static::mapArraybleRow($row)
            );
        })->chunk(1000)->each(function ($rows) use ($sheetExport) {
            //per 1000 baris (upstream 3.1.52), hasil map tidak dimaterialisasi sekaligus
            $this->append(
                array_values($rows->toArray()),
                $sheetExport instanceof CExporter_Concern_WithCustomStartCell ? $sheetExport->startCell() : null,
                $this->hasStrictNullComparison($sheetExport)
            );
        });
    }

    /**
     * @param mixed $row
     *
     * @return array
     */
    public static function mapArraybleRow($row) {
        // When dealing with eloquent models, we'll skip the relations
        // as we won't be able to display them anyway.
        if (is_object($row) && method_exists($row, 'attributesToArray')) {
            return $row->attributesToArray();
        }

        if ($row instanceof Arrayable) {
            return $row->toArray();
        }

        // Convert StdObjects to arrays
        if (is_object($row)) {
            return json_decode(json_encode($row), true);
        }

        return $row;
    }

    /**
     * @return int
     */
    public function getStartRow($sheetImport) {
        return CExporter_Import_HeadingRowExtractor::determineStartRow($sheetImport);
    }

    /**
     * Disconnect the sheet.
     */
    public function disconnect() {
        $this->worksheet->disconnectCells();
        unset($this->worksheet);
    }

    /**
     * @param mixed $rows
     * @param int   $startRow
     *
     * @return CCollection|array
     */
    protected function validated(CExporter_Concern_WithValidation $import, $startRow, $rows) {
        $rowIndexes = count($this->rowIndexes) === count($rows) ? $this->rowIndexes : [];
        $toValidate = (new CCollection($rows))->mapWithKeys(function ($row, $index) use ($startRow, $rowIndexes) {
            return [(isset($rowIndexes[$index]) ? $rowIndexes[$index] : $startRow + $index) => $row];
        });

        try {
            CExporter_Validator_RowValidator::instance()->validate($toValidate->toArray(), $import);
        } catch (CExporter_Exception_RowSkippedException $e) {
            foreach ($e->skippedRows() as $row) {
                $index = $rowIndexes ? array_search((int) $row, $rowIndexes, true) : $row - $startRow;
                if ($index !== false) {
                    unset($rows[$index]);
                }
            }
        }

        return $rows;
    }

    /**
     * Whether empty rows are skipped: CExporter_Concern_SkipsEmptyRows or config imports.ignore_empty.
     *
     * @param object $import
     *
     * @return bool
     */
    public static function skipsEmptyRows($import) {
        return $import instanceof CExporter_Concern_SkipsEmptyRows || (bool) CExporter::config()->get('imports.ignore_empty', false);
    }

    /**
     * True when every value is null or a blank string.
     *
     * @param array $row
     *
     * @return bool
     */
    public static function isEmptyRow(array $row) {
        foreach ($row as $value) {
            if ($value !== null && !(is_string($value) && trim($value) === '')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string $lower
     * @param string $upper
     *
     * @return \Generator<string>
     */
    protected function buildColumnRange($lower, $upper) {
        $upper++;
        for ($i = $lower; $i !== $upper; $i++) {
            yield $i;
        }
    }

    /**
     * @return bool
     */
    private function hasRows() {
        $startCell = 'A1';
        if ($this->exportable instanceof CExporter_Concern_WithCustomStartCell) {
            $startCell = $this->exportable->startCell();
        }

        return $this->worksheet->cellExists($startCell);
    }

    /**
     * @param object $sheetExport
     *
     * @return bool
     */
    private function hasStrictNullComparison($sheetExport) {
        return $sheetExport instanceof CExporter_Concern_WithStrictNullComparison;
    }

    /**
     * @param object|WithCustomChunkSize $export
     *
     * @return int
     */
    private function getChunkSize($export) {
        if ($export instanceof CExporter_Concern_WithCustomChunkSize) {
            return $export->chunkSize();
        }

        return $this->chunkSize;
    }
}
