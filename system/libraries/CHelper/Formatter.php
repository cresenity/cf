<?php

defined('SYSPATH') or die('No direct access allowed.');

class CHelper_Formatter {
    public static function formatDatetime($time, $format = null) {
        if (strlen($time) == 0) {
            return $time;
        }
        if ($format == null) {
            $format = CApp_Config::get('long_date_formatted');
        }
        if (strlen($format) == 0) {
            $format = 'Y-m-d H:i:s';
        }

        if (!is_double($time)) {
            $time = strtotime($time);
        }

        return date($format, $time);
    }

    public static function formatTime($seconds, $format = '%a days, %h hours, %i minutes and %s seconds') {
        $dtF = new \DateTime('@0');
        $dtT = new \DateTime("@$seconds");

        return $dtF->diff($dtT)->format($format);
    }

    public static function formatSize($bytes) {
        if ($bytes <= 0) {
            return '0 B';
        }
        $si_prefix = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
        $base = 1024;
        $class = min((int) log($bytes, $base), count($si_prefix) - 1);

        return sprintf('%1.2f', $bytes / pow($base, $class)) . ' ' . $si_prefix[$class];
    }

    public static function formatNumber($number) {
        return static::thousandSeparator($number);
    }

    public static function formatCurrency($number) {
        return static::thousandSeparator($number, 2);
    }

    /**
     * Format a number with the configured thousand and decimal separators.
     *
     * @param mixed    $rp
     * @param null|int $decimal
     * @param bool     $alwaysDecimal
     *
     * @return string
     */
    public static function thousandSeparator($rp, $decimal = null, $alwaysDecimal = false) {
        $minusStr = '';
        $rp = floatval($rp);
        $rp = sprintf('%d', $rp);
        if (strlen($rp) == 0) {
            return $rp;
        }
        $ds = c::formatter()->getDecimalSeparator();
        if ($ds == null) {
            $ds = '.'; //decimal separator
        }
        $ts = c::formatter()->getThousandSeparator();
        if ($ts == null) {
            $ts = ','; //thousand separator
        }

        if (strpos($rp, '-') !== false) {
            $minusStr = substr($rp, 0, strpos($rp, '-') + 1);
            $rp = substr($rp, strpos($rp, '-') + 1);
        }
        $rupiah = '';
        $float = '';
        if (strpos($rp, '.') > 0) {
            $float = substr($rp, strpos($rp, '.'));
            if (strlen($float) > 3) {
                $char3 = $float[3];
                if ($char3 >= 5) {
                    $float[2] = $float[2] + 1;
                } else {
                    $float[2] = 0;
                }
            }

            $rp = substr($rp, 0, strpos($rp, '.'));
        }

        $p = strlen($rp);
        while ($p > 3) {
            $rupiah = $ts . substr($rp, -3) . $rupiah;
            $l = strlen($rp) - 3;
            $rp = substr($rp, 0, $l);
            $p = strlen($rp);
        }
        $rupiah = $rp . $rupiah;
        if ($decimal !== null) {
            if (strlen($float) > $decimal) {
                $float = substr($float, 0, $decimal + 1);
            }
        }

        $float = str_replace('.', $ds, $float);
        if ($alwaysDecimal == false) {
            if ($float == '.00') {
                $float = '';
            }
        }
        $digit = CApp_Config::get('decimal_digit');
        if ($decimal === null) {
            if ($digit != null) {
                $float = substr($float, 0, $digit + 1) . '';
                if ($float == '') {
                    $float = $ds . str_repeat('0', $digit);
                }
            }
        }
        // remove char .
        if ($decimal === 0 || $digit == 0) {
            $float = '';
        }
        return $minusStr . $rupiah . $float;
    }
}
