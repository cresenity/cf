<?php

/**
 * Fungsi TA-Lib 0.8.3 grup PriceTransform.
 */
class CTrader_Module_PriceTransform extends CTrader_ModuleAbstract {
    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Average Deviation (TA-Lib AVGDEV).
     */
    public static function avgDev(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookback = $optInTimePeriod - 1;
        if ($startIdx < $lookback) {
            $startIdx = $lookback;
        }
        $today = $startIdx;

        if ($today > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $outBegIdx = $today;
        $outIdx = 0;
        while ($today <= $endIdx) {

            $todaySum = 0.0;
            for ($i = 0; $i < $optInTimePeriod; $i += 1) {
                $todaySum += $inReal[$today - $i];
            }
            $todayDev = 0.0;
            for ($i = 0; $i < $optInTimePeriod; $i += 1) {
                $todayDev += abs($inReal[$today - $i] - $todaySum / $optInTimePeriod);
            }
            $outReal[$outIdx] = $todayDev / $optInTimePeriod;
            $outIdx += 1;
            $today += 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Average Price (TA-Lib AVGPRICE).
     */
    public static function avgPrice(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $outReal[$outIdx++] = ($inHigh[$i] + $inLow[$i] + $inClose[$i] + $inOpen[$i]) / 4;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Heikin-Ashi Candles (TA-Lib HA).
     */
    public static function ha(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outHAOpen, array &$outHAHigh, array &$outHALow, array &$outHAClose): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::haLookback();
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $today = $startIdx - $lookbackTotal;
        $haOpen = ($inOpen[$today] + $inClose[$today]) / 2.0;
        $haClose = ($inOpen[$today] + $inHigh[$today] + $inLow[$today] + $inClose[$today]) / 4.0;
        $today += 1;

        $i = $lookbackTotal;
        while ($i != 0) {

            $haOpen = ($haOpen + $haClose) / 2.0;
            $haClose = ($inOpen[$today] + $inHigh[$today] + $inLow[$today] + $inClose[$today]) / 4.0;
            $today += 1;
            $i -= 1;
        }
        $tempHigh = $inHigh[$startIdx];
        $tempLow = $inLow[$startIdx];

        $haHigh = $tempHigh;
        if ($haOpen > $haHigh) {
            $haHigh = $haOpen;
        }
        if ($haClose > $haHigh) {
            $haHigh = $haClose;
        }
        $haLow = $tempLow;
        if ($haOpen < $haLow) {
            $haLow = $haOpen;
        }
        if ($haClose < $haLow) {
            $haLow = $haClose;
        }
        $outHAOpen[0] = $haOpen;
        $outHAHigh[0] = $haHigh;
        $outHALow[0] = $haLow;
        $outHAClose[0] = $haClose;
        $outIdx = 1;
        while ($today <= $endIdx) {

            $tempOpen = $inOpen[$today];
            $tempHigh = $inHigh[$today];
            $tempLow = $inLow[$today];
            $tempClose = $inClose[$today];
            $haOpen = ($haOpen + $haClose) / 2.0;
            $haClose = ($tempOpen + $tempHigh + $tempLow + $tempClose) / 4.0;
            $haHigh = $tempHigh;
            if ($haOpen > $haHigh) {
                $haHigh = $haOpen;
            }
            if ($haClose > $haHigh) {
                $haHigh = $haClose;
            }
            $haLow = $tempLow;
            if ($haOpen < $haLow) {
                $haLow = $haOpen;
            }
            if ($haClose < $haLow) {
                $haLow = $haClose;
            }
            $outHAOpen[$outIdx] = $haOpen;
            $outHAHigh[$outIdx] = $haHigh;
            $outHALow[$outIdx] = $haLow;
            $outHAClose[$outIdx] = $haClose;
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Median Price (TA-Lib MEDPRICE).
     */
    public static function medPrice(int $startIdx, int $endIdx, array $inHigh, array $inLow, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $outReal[$outIdx++] = ($inHigh[$i] + $inLow[$i]) / 2.0;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Typical Price (TA-Lib TYPPRICE).
     */
    public static function typPrice(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $outReal[$outIdx++] = ($inHigh[$i] + $inLow[$i] + $inClose[$i]) / 3.0;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Weighted Close Price (TA-Lib WCLPRICE).
     */
    public static function wclPrice(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $outReal[$outIdx++] = (static::fma($inClose[$i], 2.0, $inHigh[$i] + $inLow[$i])) / 4.0;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
