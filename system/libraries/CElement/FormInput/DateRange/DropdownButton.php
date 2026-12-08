<?php

defined('SYSPATH') or die('No direct access allowed.');

class CElement_FormInput_DateRange_DropdownButton extends CElement_FormInput_DateRange_Dropdown {
    use CElement_FormInput_Trait_PredefinedDateRangeTrait;

    /**
     * @var mixed
     */
    protected $start;

    /**
     * @var mixed
     */
    protected $end;

    /**
     * `false` to allow yesterday, `true` to disable it from today, or a date
     * string used as the picker's `minDate`.
     *
     * @var bool|string
     */
    protected $disableYesterday;

    /**
     * `false` to allow tomorrow, `true` to disable it from today, or a date
     * string used as the picker's `maxDate`.
     *
     * @var bool|string
     */
    protected $disableTomorrow;

    /**
     * @var string
     */
    protected $openDirection = 'left';

    /**
     * @var bool
     */
    protected $disableCustomRange = false;

    /**
     * Maximum span (in days) selectable in the picker.
     *
     * @var null|int
     */
    protected $maxSpan;

    /**
     * @var string
     */
    protected $previewFormat;

    /**
     * @var string
     */
    protected $previewMomentFormat;

    /**
     * @param string $id
     *
     * @return void
     */
    public function __construct($id) {
        parent::__construct($id);
        $this->tag = 'button';
        $this->disableYesterday = false;
        $this->disableTomorrow = false;
        $this->openDirection = 'left';
        $this->setAttr('capp-input', 'daterange-dropdownbutton');
        $this->addDefaultRange();
        $this->previewFormat = $this->dateFormat;
        $this->previewMomentFormat = $this->convertPHPToMomentFormat($this->dateFormat);
    }

    /**
     * @param string $format PHP date format
     *
     * @return $this
     */
    public function setPreviewFormat($format) {
        $this->previewFormat = $format;
        $this->previewMomentFormat = $this->convertPHPToMomentFormat($this->previewFormat);

        return $this;
    }

    /**
     * @param bool|string $bool `true`/`false`, or a date string used as the minimum
     *
     * @return $this
     */
    public function setDisableYesterday($bool = true) {
        $this->disableYesterday = $bool;

        return $this;
    }

    /**
     * @param bool|string $bool `true`/`false`, or a date string used as the maximum
     *
     * @return $this
     */
    public function setDisableTomorrow($bool = true) {
        $this->disableTomorrow = $bool;

        return $this;
    }

    /**
     * @param string $direction left,right
     *
     * @return $this
     */
    public function setOpenDirection($direction) {
        $this->openDirection = $direction;

        return $this;
    }

    /**
     * @param bool $bool
     *
     * @return $this
     */
    public function setDisableCustomRange($bool = true) {
        $this->disableCustomRange = $bool;

        return $this;
    }

    /**
     * @param int $span
     *
     * @return $this
     */
    public function setMaxSpan($span) {
        $this->maxSpan = $span;

        return $this;
    }

    /**
     * @param string $key
     *
     * @return string
     */
    protected function getTranslation($key) {
        return c::__('element/date.daterangepicker.' . $key);
    }

    /**
     * @return void
     */
    public function build() {
        $this->addClass('btn dropdown-toggle md-btn-flat daterange-dropdownbutton uninit');
        $this->setAttr('type', 'button');
        $this->add(c::e($this->dateStart . ' - ' . $this->dateEnd));
        $this->after()->addControl($this->id . '-start', 'hidden')->setName($this->name . '[start]')->setValue($this->dateStart);
        $this->after()->addControl($this->id . '-end', 'hidden')->setName($this->name . '[end]')->setValue($this->dateEnd);
    }

    /**
     * @param int $indent
     *
     * @return string
     */
    /**
     * Encode a value as a JavaScript string literal safe inside an inline script.
     *
     * @param mixed $value
     *
     * @return string
     */
    protected static function jsString($value) {
        return json_encode((string) $value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    }

    public function js($indent = 0) {
        $js = '';
        //make sure this element is builded
        $this->buildOnce();

        $jsChange = '';
        foreach ($this->listeners as $listener) {
            if ($listener->getEvent() == 'change') {
                $jsChange = $listener->getBodyJs();
            }
        }

        $jsDisableDate = '';
        $jsDisableYesterday = '';
        if ($this->disableYesterday) {
            if (is_bool($this->disableYesterday)) {
                $jsDisableYesterday = 'minDate: moment(),';
            } else {
                $jsDisableYesterday = 'minDate: moment("' . $this->disableYesterday . '"),';
            }
        }
        $jsDisableTomorrow = '';
        if ($this->disableTomorrow) {
            if (is_bool($this->disableTomorrow)) {
                $jsDisableTomorrow = 'maxDate: moment(),';
            } else {
                $jsDisableTomorrow = 'maxDate: moment("' . $this->disableTomorrow . '"),';
            }
        }
        $jsDisableDate = $jsDisableYesterday . $jsDisableTomorrow;

        $jsCustomRange = '';
        if ($this->disableCustomRange) {
            $jsCustomRange = 'showCustomRangeLabel: false,';
        }

        $jsSpan = '';
        if ($this->maxSpan) {
            $jsSpan = "maxSpan: {
                    'days': " . $this->maxSpan . '
                },';
        }

        $startJs = static::jsString($this->dateStart);
        $endJs = static::jsString($this->dateEnd);
        $jsRange = '';
        $jsRangeProperty = '';
        foreach ($this->predefinedRanges as $range) {
            $label = carr::get($range, 'label');
            $dateStart = carr::get($range, 'dateStart');
            $dateEnd = carr::get($range, 'dateEnd');
            $dateStartJs = 'null';
            if ($dateStart != null) {
                $dateStartJs = 'moment(' . static::jsString($dateStart) . ')';
            }
            $dateEndJs = 'null';
            if ($dateEnd != null) {
                $dateEndJs = 'moment(' . static::jsString($dateEnd) . ')';
            }
            $jsRange .= "'" . $label . "': [" . $dateStartJs . ', ' . $dateEndJs . '],';
        }

        if (strlen($jsRange) > 0) {
            $jsRangeProperty = 'ranges: {' . $jsRange . '},';
        }

        $js .= "

            var untilLabel = '" . c::__('element/date.until') . "';
            $('#" . $this->id . "').daterangepicker({
                startDate: moment(" . $startJs . "),
                endDate: moment(" . $endJs . "),
                " . $jsDisableDate . '
                ' . $jsRangeProperty . '
                ' . $jsCustomRange . '
                ' . $jsSpan . "
                opens: '" . $this->openDirection . "',
                locale: {
                    format: '" . $this->momentFormat . "',
                    separator: ' - ',
                    applyLabel: '" . $this->getTranslation('applyLabel') . "',
                    cancelLabel: '" . $this->getTranslation('cancelLabel') . "',
                    fromLabel: '" . $this->getTranslation('fromLabel') . "',
                    toLabel: '" . $this->getTranslation('toLabel') . "',
                    customRangeLabel: '" . $this->getTranslation('customRangeLabel') . "',
                    weekLabel: '" . $this->getTranslation('weekLabel') . "',
                    daysOfWeek: [
                        '" . $this->getTranslation('daysOfWeek.Su') . "',
                        '" . $this->getTranslation('daysOfWeek.Mo') . "',
                        '" . $this->getTranslation('daysOfWeek.Tu') . "',
                        '" . $this->getTranslation('daysOfWeek.We') . "',
                        '" . $this->getTranslation('daysOfWeek.Th') . "',
                        '" . $this->getTranslation('daysOfWeek.Fr') . "',
                        '" . $this->getTranslation('daysOfWeek.Sa') . "'
                    ],
                    monthNames: [
                        '" . $this->getTranslation('monthNames.January') . "',
                        '" . $this->getTranslation('monthNames.February') . "',
                        '" . $this->getTranslation('monthNames.March') . "',
                        '" . $this->getTranslation('monthNames.April') . "',
                        '" . $this->getTranslation('monthNames.May') . "',
                        '" . $this->getTranslation('monthNames.June') . "',
                        '" . $this->getTranslation('monthNames.July') . "',
                        '" . $this->getTranslation('monthNames.August') . "',
                        '" . $this->getTranslation('monthNames.September') . "',
                        '" . $this->getTranslation('monthNames.October') . "',
                        '" . $this->getTranslation('monthNames.November') . "',
                        '" . $this->getTranslation('monthNames.December') . "'
                    ],
                    firstDay: 1
                },
                isInvalidDate: function() {

                }
            }, function (start, end) {
                $('#" . $this->id . "').html(start.format('" . $this->previewMomentFormat . "') + ' - ' + end.format('" . $this->previewMomentFormat . "'));
                $('#" . $this->id . "-start').val(start.format('YYYY-MM-DD'));
                $('#" . $this->id . "-end').val(end.format('YYYY-MM-DD'));
                if(start.format('YYYY-MM-DD')=='1970-01-01') {
                    $('#" . $this->id . "').html(untilLabel + ' ' + end.format('" . $this->previewMomentFormat . "'));
                }
                " . $jsChange . "
            });

            $('#" . $this->id . "').html(moment(" . $startJs . ").format('" . $this->previewMomentFormat . "') + ' - ' + moment(" . $endJs . ").format('" . $this->previewMomentFormat . "'));
            if(moment(" . $startJs . ").format('YYYY-MM-DD')=='1970-01-01') {
                $('#" . $this->id . "').html(untilLabel + ' ' + moment(" . $endJs . ").format('" . $this->previewMomentFormat . "'));
            }
            $('#" . $this->id . "').removeClass('uninit');

        ";

        return $js;
    }
}
