<?php

use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Calculation\Exception;
use PhpOffice\PhpSpreadsheet\Cell\Cell as SpreadsheetCell;

class CExporter_Cell {
    use CExporter_Trait_DelegatedMacroableTrait;
    /**
     * @var SpreadsheetCell
     */
    private $cell;

    /**
     * @param SpreadsheetCell $cell
     */
    public function __construct(SpreadsheetCell $cell) {
        $this->cell = $cell;
    }

    /**
     * @param Worksheet $worksheet
     * @param string    $coordinate
     *
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     *
     * @return Cell
     */
    public static function make(Worksheet $worksheet, string $coordinate) {
        return new static($worksheet->getCell($coordinate));
    }

    /**
     * @return SpreadsheetCell
     */
    public function getDelegate() {
        return $this->cell;
    }

    /**
     * @param null $nullValue
     * @param bool $calculateFormulas
     * @param bool $formatData
     *
     * @return mixed
     */
    public function getValue($nullValue = null, $calculateFormulas = false, $formatData = true) {
        $value = $nullValue;
        if ($this->cell->getValue() !== null) {
            if ($this->cell->getValue() instanceof RichText) {
                $value = $this->cell->getValue()->getPlainText();
            } elseif ($calculateFormulas) {
                try {
                    $value = $this->cell->getCalculatedValue();
                } catch (Exception $e) {
                    $value = $this->cell->getOldCalculatedValue();
                }
            } else {
                $value = $this->cell->getValue();
            }

            if ($formatData) {
                $style = $this->cell->getWorksheet()->getParent()->getCellXfByIndex($this->cell->getXfIndex());
                $value = NumberFormat::toFormattedString(
                    $value,
                    ($style && $style->getNumberFormat()) ? $style->getNumberFormat()->getFormatCode() : NumberFormat::FORMAT_GENERAL
                );
            }
        }

        return static::applyMiddleware($value);
    }

    /**
     * Run the value through config exporter.imports.cells.middleware (empty by default).
     *
     * @param mixed $value
     *
     * @return mixed
     */
    public static function applyMiddleware($value) {
        $middleware = CExporter::config()->get('imports.cells.middleware', []);
        if (empty($middleware)) {
            return $value;
        }
        $pipeline = array_reduce(array_reverse($middleware), function ($next, $class) {
            return function ($value) use ($next, $class) {
                $handler = is_string($class) ? new $class() : $class;

                return $handler($value, $next);
            };
        }, function ($value) {
            return $value;
        });

        return $pipeline($value);
    }
}
