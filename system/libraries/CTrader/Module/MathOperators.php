<?php

/**
 * Fungsi TA-Lib 0.8.3 grup MathOperators.
 */
class CTrader_Module_MathOperators extends CTrader_ModuleAbstract {
    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Vector Arithmetic Add (TA-Lib ADD).
     */
    public static function add(int $startIdx, int $endIdx, array $inReal0, array $inReal1, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        for ($i = $startIdx, $outIdx = 0; $i <= $endIdx; $i += 1, $outIdx += 1) {
            $outReal[$outIdx] = $inReal0[$i] + $inReal1[$i];
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Cumulative Sum (TA-Lib CUMSUM).
     */
    public static function cumSum(int $startIdx, int $endIdx, array $inReal, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $total = 0.0;
        for ($i = $startIdx, $outIdx = 0; $i <= $endIdx; $i += 1, $outIdx += 1) {
            $total += $inReal[$i];
            $outReal[$outIdx] = $total;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Vector Arithmetic Div (TA-Lib DIV).
     */
    public static function div(int $startIdx, int $endIdx, array $inReal0, array $inReal1, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        for ($i = $startIdx, $outIdx = 0; $i <= $endIdx; $i += 1, $outIdx += 1) {
            $outReal[$outIdx] = $inReal0[$i] / $inReal1[$i];
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Highest value over a specified period (TA-Lib MAX).
     */
    public static function max(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_sufHighest = [];
        $sufHighest = [];
        $local_preHighest = [];
        $preHighest = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $nbInitialElementNeeded = $optInTimePeriod - 1;

        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $sufHighest = [];

        }
        else {
            $sufHighest = [];
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $preHighest = [];

        }
        else {
            $preHighest = [];
        }
        $blockStart = $trailingIdx;
        while ($today <= $endIdx) {

            $i = $blockStart + $optInTimePeriod - 1;
            $highest = $inReal[$i];
            $sufHighest[$optInTimePeriod - 1] = $highest;

            while ($i > $blockStart) {
                $i -= 1;
                $tmp = $inReal[$i];
                if ($tmp > $highest) {
                    $highest = $tmp;
                }
                $sufHighest[$i - $blockStart] = $highest;
            }
            $highest = $sufHighest[0];
            $outReal[$outIdx++] = $highest;
            $trailingIdx += 1;
            $today += 1;
            if ($today > $endIdx) {
                $blockStart = $blockStart + $optInTimePeriod;
            } else {

                $nAvail = $endIdx - ($blockStart + $optInTimePeriod) + 1;
                if ($nAvail > $optInTimePeriod - 1) {
                    $nAvail = $optInTimePeriod - 1;
                }
                $highest = $inReal[$blockStart + $optInTimePeriod];
                $preHighest[0] = $highest;
                $i = 1;

                while ($i < $nAvail) {
                    $tmp = $inReal[$blockStart + $optInTimePeriod + $i];
                    if ($tmp > $highest) {
                        $highest = $tmp;
                    }
                    $preHighest[$i] = $highest;
                    $i += 1;
                }

                $m = 1;
                while ($m <= $nAvail) {
                    $highest = $sufHighest[$m];
                    if ($preHighest[$m - 1] > $highest) {
                        $highest = $preHighest[$m - 1];
                    }
                    $outReal[$outIdx++] = $highest;
                    $m += 1;
                }
                $trailingIdx = $trailingIdx + $nAvail;
                $today = $today + $nAvail;
                $blockStart = $blockStart + $optInTimePeriod;
            }
        }
        if ($sufHighest != []) {
        $sufHighest = [];
        }
        if ($preHighest != []) {
        $preHighest = [];
        }

        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Index of highest value over a specified period (TA-Lib MAXINDEX).
     */
    public static function maxIndex(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $nbInitialElementNeeded = $optInTimePeriod - 1;
        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        $highestIdx = -1;
        $highest = 0.0;
        while ($today <= $endIdx) {
            $tmp = $inReal[$today];
            if ($highestIdx < $trailingIdx) {

                $highestIdx = $today;
                $highest = $tmp;
                $i = $today;

                while ($i > $trailingIdx) {
                    $i -= 1;
                    $tmp = $inReal[$i];
                    if ($tmp > $highest) {
                        $highestIdx = $i;
                        $highest = $tmp;
                    }
                }
            } elseif ($tmp >= $highest) {
                $highestIdx = $today;
                $highest = $tmp;
            }
            $outInteger[$outIdx++] = $highestIdx;
            $trailingIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Lowest value over a specified period (TA-Lib MIN).
     */
    public static function min(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_sufLowest = [];
        $sufLowest = [];
        $local_preLowest = [];
        $preLowest = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $nbInitialElementNeeded = $optInTimePeriod - 1;

        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $sufLowest = [];

        }
        else {
            $sufLowest = [];
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $preLowest = [];

        }
        else {
            $preLowest = [];
        }
        $blockStart = $trailingIdx;
        while ($today <= $endIdx) {

            $i = $blockStart + $optInTimePeriod - 1;
            $lowest = $inReal[$i];
            $sufLowest[$optInTimePeriod - 1] = $lowest;

            while ($i > $blockStart) {
                $i -= 1;
                $tmp = $inReal[$i];
                if ($tmp < $lowest) {
                    $lowest = $tmp;
                }
                $sufLowest[$i - $blockStart] = $lowest;
            }
            $lowest = $sufLowest[0];
            $outReal[$outIdx++] = $lowest;
            $trailingIdx += 1;
            $today += 1;
            if ($today > $endIdx) {
                $blockStart = $blockStart + $optInTimePeriod;
            } else {

                $nAvail = $endIdx - ($blockStart + $optInTimePeriod) + 1;
                if ($nAvail > $optInTimePeriod - 1) {
                    $nAvail = $optInTimePeriod - 1;
                }
                $lowest = $inReal[$blockStart + $optInTimePeriod];
                $preLowest[0] = $lowest;
                $i = 1;

                while ($i < $nAvail) {
                    $tmp = $inReal[$blockStart + $optInTimePeriod + $i];
                    if ($tmp < $lowest) {
                        $lowest = $tmp;
                    }
                    $preLowest[$i] = $lowest;
                    $i += 1;
                }

                $m = 1;
                while ($m <= $nAvail) {
                    $lowest = $sufLowest[$m];
                    if ($preLowest[$m - 1] < $lowest) {
                        $lowest = $preLowest[$m - 1];
                    }
                    $outReal[$outIdx++] = $lowest;
                    $m += 1;
                }
                $trailingIdx = $trailingIdx + $nAvail;
                $today = $today + $nAvail;
                $blockStart = $blockStart + $optInTimePeriod;
            }
        }
        if ($sufLowest != []) {
        $sufLowest = [];
        }
        if ($preLowest != []) {
        $preLowest = [];
        }

        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Index of lowest value over a specified period (TA-Lib MININDEX).
     */
    public static function minIndex(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $nbInitialElementNeeded = $optInTimePeriod - 1;
        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        $lowestIdx = -1;
        $lowest = 0.0;
        while ($today <= $endIdx) {
            $tmp = $inReal[$today];
            if ($lowestIdx < $trailingIdx) {

                $lowestIdx = $today;
                $lowest = $tmp;
                $i = $today;

                while ($i > $trailingIdx) {
                    $i -= 1;
                    $tmp = $inReal[$i];
                    if ($tmp < $lowest) {
                        $lowestIdx = $i;
                        $lowest = $tmp;
                    }
                }
            } elseif ($tmp <= $lowest) {
                $lowestIdx = $today;
                $lowest = $tmp;
            }
            $outInteger[$outIdx++] = $lowestIdx;
            $trailingIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Lowest and highest values over a specified period (TA-Lib MINMAX).
     */
    public static function minMax(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outMin, array &$outMax): int {
        $local_sufHighest = [];
        $sufHighest = [];
        $local_preHighest = [];
        $preHighest = [];
        $local_sufLowest = [];
        $sufLowest = [];
        $local_preLowest = [];
        $preLowest = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $nbInitialElementNeeded = $optInTimePeriod - 1;

        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $sufHighest = [];

        }
        else {
            $sufHighest = [];
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $preHighest = [];

        }
        else {
            $preHighest = [];
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $sufLowest = [];

        }
        else {
            $sufLowest = [];
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $preLowest = [];

        }
        else {
            $preLowest = [];
        }
        $blockStart = $trailingIdx;
        while ($today <= $endIdx) {

            $i = $blockStart + $optInTimePeriod - 1;
            $highest = $inReal[$i];
            $lowest = $highest;
            $sufHighest[$optInTimePeriod - 1] = $highest;
            $sufLowest[$optInTimePeriod - 1] = $lowest;

            while ($i > $blockStart) {
                $i -= 1;
                $tmpHigh = $inReal[$i];
                if ($tmpHigh > $highest) {
                    $highest = $tmpHigh;
                }
                if ($tmpHigh < $lowest) {
                    $lowest = $tmpHigh;
                }
                $sufHighest[$i - $blockStart] = $highest;
                $sufLowest[$i - $blockStart] = $lowest;
            }
            $outMax[$outIdx] = $sufHighest[0];
            $outMin[$outIdx] = $sufLowest[0];
            $outIdx += 1;
            $trailingIdx += 1;
            $today += 1;
            if ($today > $endIdx) {
                $blockStart = $blockStart + $optInTimePeriod;
            } else {

                $blockNext = $blockStart + $optInTimePeriod;
                $nAvail = $endIdx - $blockNext + 1;
                if ($nAvail > $optInTimePeriod - 1) {
                    $nAvail = $optInTimePeriod - 1;
                }
                $highest = $inReal[$blockNext];
                $lowest = $highest;
                $preHighest[0] = $highest;
                $preLowest[0] = $lowest;
                $i = 1;

                while ($i < $nAvail) {
                    $tmpHigh = $inReal[$blockNext + $i];
                    if ($tmpHigh > $highest) {
                        $highest = $tmpHigh;
                    }
                    if ($tmpHigh < $lowest) {
                        $lowest = $tmpHigh;
                    }
                    $preHighest[$i] = $highest;
                    $preLowest[$i] = $lowest;
                    $i += 1;
                }

                $m = 1;
                while ($m <= $nAvail) {
                    $highest = $sufHighest[$m];
                    if ($preHighest[$m - 1] > $highest) {
                        $highest = $preHighest[$m - 1];
                    }
                    $lowest = $sufLowest[$m];
                    if ($preLowest[$m - 1] < $lowest) {
                        $lowest = $preLowest[$m - 1];
                    }
                    $outMax[$outIdx] = $highest;
                    $outMin[$outIdx] = $lowest;
                    $outIdx += 1;
                    $m += 1;
                }
                $trailingIdx = $trailingIdx + $nAvail;
                $today = $today + $nAvail;
                $blockStart = $blockStart + $optInTimePeriod;
            }
        }
        if ($sufHighest != []) {
        $sufHighest = [];
        }
        if ($preHighest != []) {
        $preHighest = [];
        }
        if ($sufLowest != []) {
        $sufLowest = [];
        }
        if ($preLowest != []) {
        $preLowest = [];
        }

        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Indexes of lowest and highest values over a specified period (TA-Lib MINMAXINDEX).
     */
    public static function minMaxIndex(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outMinIdx, array &$outMaxIdx): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $nbInitialElementNeeded = $optInTimePeriod - 1;
        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        $highestIdx = -1;
        $highest = 0.0;
        $lowestIdx = -1;
        $lowest = 0.0;
        while ($today <= $endIdx) {
            $tmpHigh = $inReal[$today];
            $tmpLow = $tmpHigh;
            if ($highestIdx < $trailingIdx) {

                $highestIdx = $today;
                $highest = $tmpHigh;
                $i = $today;

                while ($i > $trailingIdx) {
                    $i -= 1;
                    $tmpHigh = $inReal[$i];
                    if ($tmpHigh > $highest) {
                        $highestIdx = $i;
                        $highest = $tmpHigh;
                    }
                }
            } elseif ($tmpHigh >= $highest) {
                $highestIdx = $today;
                $highest = $tmpHigh;
            }
            if ($lowestIdx < $trailingIdx) {

                $lowestIdx = $today;
                $lowest = $tmpLow;
                $i = $today;

                while ($i > $trailingIdx) {
                    $i -= 1;
                    $tmpLow = $inReal[$i];
                    if ($tmpLow < $lowest) {
                        $lowestIdx = $i;
                        $lowest = $tmpLow;
                    }
                }
            } elseif ($tmpLow <= $lowest) {
                $lowestIdx = $today;
                $lowest = $tmpLow;
            }
            $outMaxIdx[$outIdx] = $highestIdx;
            $outMinIdx[$outIdx] = $lowestIdx;
            $outIdx += 1;
            $trailingIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Vector Arithmetic Mult (TA-Lib MULT).
     */
    public static function mult(int $startIdx, int $endIdx, array $inReal0, array $inReal1, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $outIdx = 0;
        $i = $startIdx;
        while ($i <= $endIdx) {
            $outReal[$outIdx] = $inReal0[$i] * $inReal1[$i];
            $outIdx += 1;
            $i += 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Vector Arithmetic Subtraction (TA-Lib SUB).
     */
    public static function sub(int $startIdx, int $endIdx, array $inReal0, array $inReal1, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        for ($i = $startIdx, $outIdx = 0; $i <= $endIdx; $i += 1, $outIdx += 1) {
            $outReal[$outIdx] = $inReal0[$i] - $inReal1[$i];
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Summation (TA-Lib SUM).
     */
    public static function sum(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = $optInTimePeriod - 1;

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $periodTotal = 0;
        $trailingIdx = $startIdx - $lookbackTotal;
        $i = $trailingIdx;
        if ($optInTimePeriod > 1) {
            while ($i < $startIdx) {
                $periodTotal += $inReal[$i++];
            }
        }

        $outIdx = 0;
        do {
            $periodTotal += $inReal[$i++];
            $tempReal = $periodTotal;
            $periodTotal -= $inReal[$trailingIdx++];
            $outReal[$outIdx++] = $tempReal;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
