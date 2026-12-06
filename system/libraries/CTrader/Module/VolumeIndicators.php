<?php

/**
 * Fungsi TA-Lib 0.8.3 grup VolumeIndicators.
 */
class CTrader_Module_VolumeIndicators extends CTrader_ModuleAbstract {
    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Chaikin A/D Line (TA-Lib AD).
     */
    public static function ad(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, array $inVolume, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $nbBar = $endIdx - $startIdx + 1;
        $outNBElement = $nbBar;
        $outBegIdx = $startIdx;
        $currentBar = $startIdx;
        $outIdx = 0;
        $ad = 0.0;
        while ($nbBar != 0) {
            $high = $inHigh[$currentBar];
            $low = $inLow[$currentBar];
            $tmp = $high - $low;
            $close = $inClose[$currentBar];
            if ($tmp > 0.0) {
                $ad += ($close - $low - ($high - $close)) / $tmp * (float) $inVolume[$currentBar];
            }
            $outReal[$outIdx++] = $ad;
            $currentBar += 1;
            $nbBar -= 1;
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Offset otomatis ADOSC.
     *
     * @return int
     */
    protected static function adoscAutoOffset(int $optInFastPeriod, int $optInSlowPeriod) {
        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::EMA] <= (int) 100000000 ? 0 : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::EMA] == (int) (100000000 + 4) ? (int) ((intdiv((15 * ((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)) + 3 * ((((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 2)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 2)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 4)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 4)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 8)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 8)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 16)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 16)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 32)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 32)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 64)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 64)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 128)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 128)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 256)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 256)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 512)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 512)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 1024)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 1024)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 2048)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 2048)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 4096)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 4096)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 8192)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 8192)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 16384)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 16384)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 32768)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 32768)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 65536)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 65536)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod))))) + 7), 8))) : (int) ((intdiv((15 * ((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)) + 3 * ((((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 2)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 2)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 4)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 4)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 8)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 8)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 16)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 16)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 32)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 32)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 64)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 64)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 128)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 128)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 256)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 256)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 512)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 512)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 1024)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 1024)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 2048)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 2048)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 4096)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 4096)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 8192)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 8192)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 16384)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 16384)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 32768)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 32768)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) + (((intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 65536)) < (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)))) ? (intdiv(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)), 65536)) : (((($optInFastPeriod) < ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod))))) + 7), 8))));
    }

    /**
     * Chaikin A/D Oscillator (TA-Lib ADOSC).
     */
    public static function adOsc(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, array $inVolume, int $optInFastPeriod, int $optInSlowPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 3;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 10;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::adOscLookback($optInFastPeriod, $optInSlowPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $today = $startIdx - $lookbackTotal;

        $ad = 0.0;

        $one_minus_fastk = (float) ($optInFastPeriod - 1) / (float) ($optInFastPeriod + 1);
        $fastk = 1.0 - $one_minus_fastk;
        if ($one_minus_fastk < 0.5) {
            $one_minus_fastk = 1.0 - $fastk;
        }
        $one_minus_slowk = (float) ($optInSlowPeriod - 1) / (float) ($optInSlowPeriod + 1);
        $slowk = 1.0 - $one_minus_slowk;
        if ($one_minus_slowk < 0.5) {
            $one_minus_slowk = 1.0 - $slowk;
        }

        $high = $inHigh[$today];
        $low = $inLow[$today];
        $tmp = $high - $low;
        $close = $inClose[$today];
        if ($tmp > 0.0) {
            $ad += ($close - $low - ($high - $close)) / $tmp * (float) $inVolume[$today];
        }
        $today += 1;
        $fastEMA = $ad;
        $slowEMA = $ad;

        while ($today < $startIdx) {
            $high = $inHigh[$today];
            $low = $inLow[$today];
            $tmp = $high - $low;
            $close = $inClose[$today];
            if ($tmp > 0.0) {
                $ad += ($close - $low - ($high - $close)) / $tmp * (float) $inVolume[$today];
            }
            $today += 1;
            $fastEMA = static::fma($one_minus_fastk, $fastEMA, $fastk * $ad);
            $slowEMA = static::fma($one_minus_slowk, $slowEMA, $slowk * $ad);
        }

        $outIdx = 0;
        while ($today <= $endIdx) {
            $high = $inHigh[$today];
            $low = $inLow[$today];
            $tmp = $high - $low;
            $close = $inClose[$today];
            if ($tmp > 0.0) {
                $ad += ($close - $low - ($high - $close)) / $tmp * (float) $inVolume[$today];
            }
            $today += 1;
            $fastEMA = static::fma($one_minus_fastk, $fastEMA, $fastk * $ad);
            $slowEMA = static::fma($one_minus_slowk, $slowEMA, $slowk * $ad);
            $outReal[$outIdx++] = $fastEMA - $slowEMA;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Chaikin Money Flow (TA-Lib CMF).
     */
    public static function cmf(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, array $inVolume, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_mfv_flow = [];
        $mfv_flow = [];
        $local_mfv_volume = [];
        $mfv_volume = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;

        $lookbackTotal = $optInTimePeriod - 1;

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 50) {
            $mfv_flow = [];

            $mfv_volume = [];

        }
        else {
            $mfv_flow = [];
            $mfv_volume = [];
        }
        $maxIdx_mfv = ($optInTimePeriod - 1);
        $mfv_Idx = 0;
        $outIdx = 0;

        $today = $startIdx - $lookbackTotal;
        $sumMFV = 0.0;
        $sumVol = 0.0;

        $nullRun = 0;
        for ($i = $optInTimePeriod; $i > 0; $i -= 1) {
            $high = $inHigh[$today];
            $low = $inLow[$today];
            $close = $inClose[$today];
            $tmp = $high - $low;
            if ($tmp > 0.0) {
                $mfv = ($close - $low - ($high - $close)) / $tmp * $inVolume[$today];
            } else {
                $mfv = 0.0;
            }
            $mfv_flow[$mfv_Idx] = $mfv;
            $mfv_volume[$mfv_Idx] = $inVolume[$today];
            $sumMFV += $mfv;
            $sumVol += $inVolume[$today];
            $liveVol = (abs($inVolume[$today]) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($liveVol - 1);
            $today += 1;
            $mfv_Idx++;
            if ($mfv_Idx > $maxIdx_mfv) {
            $mfv_Idx = 0;
            }
        }

        if ($sumVol > 0.0) {
            $outReal[$outIdx++] = $sumMFV / $sumVol;
        } else {
            $outReal[$outIdx++] = 0.0;
        } while ($today <= $endIdx) {
            $sumMFV -= $mfv_flow[$mfv_Idx];
            $sumVol -= $mfv_volume[$mfv_Idx];
            $high = $inHigh[$today];
            $low = $inLow[$today];
            $close = $inClose[$today];
            $tmp = $high - $low;
            if ($tmp > 0.0) {
                $mfv = ($close - $low - ($high - $close)) / $tmp * $inVolume[$today];
            } else {
                $mfv = 0.0;
            }
            $mfv_flow[$mfv_Idx] = $mfv;
            $mfv_volume[$mfv_Idx] = $inVolume[$today];
            $sumMFV += $mfv;
            $sumVol += $inVolume[$today];
            $liveVol = (abs($inVolume[$today]) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($liveVol - 1);
            $today += 1;
            if (($nullRun >= $optInTimePeriod)) {
                $nullRun = $optInTimePeriod;
                $sumMFV = 0.0;
                $sumVol = 0.0;
                $outReal[$outIdx++] = 0.0;
            } elseif ($sumVol > 0.0) {
                $outReal[$outIdx++] = $sumMFV / $sumVol;
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            $mfv_Idx++;
            if ($mfv_Idx > $maxIdx_mfv) {
            $mfv_Idx = 0;
            }
        }
        if ($mfv_flow != []) {
        $mfv_flow = [];
        }
        if ($mfv_volume != []) {
        $mfv_volume = [];
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Elder's Force Index (TA-Lib EFI).
     */
    public static function efi(int $startIdx, int $endIdx, array $inClose, array $inVolume, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 13;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::efiLookback($optInTimePeriod);

        $emaBeta = (float) ($optInTimePeriod - 1) / (float) ($optInTimePeriod + 1);
        $optInK_1 = 1.0 - $emaBeta;
        if ($emaBeta < 0.5) {
            $emaBeta = 1.0 - $optInK_1;
        }

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        if ($optInTimePeriod == 1) {
            $outBegIdx = $startIdx;
            $outIdx = 0;
            $today = $startIdx;
            $prevClose = $inClose[$today - 1];
            while ($today <= $endIdx) {
                $force = ($inClose[$today] - $prevClose) * $inVolume[$today];
                $prevClose = $inClose[$today];
                $outReal[$outIdx] = $force;
                $outIdx = $outIdx + 1;
                $today = $today + 1;
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;

        $today = $startIdx - $lookbackTotal + 1;
        $prevClose = $inClose[$today - 1];
        $i = $optInTimePeriod;
        $tempReal = 0.0;
        while ($i-- > 0) {
            $force = ($inClose[$today] - $prevClose) * $inVolume[$today];
            $prevClose = $inClose[$today];
            $tempReal += $force;
            $today = $today + 1;
        }
        $prevMA = $tempReal / $optInTimePeriod;
        while ($today <= $startIdx) {
            $force = ($inClose[$today] - $prevClose) * $inVolume[$today];
            $prevClose = $inClose[$today];
            $prevMA = static::fma($emaBeta, $prevMA, $optInK_1 * $force);
            $today = $today + 1;
        }
        $outReal[0] = $prevMA;
        $outIdx = 1;
        while ($today <= $endIdx) {
            $force = ($inClose[$today] - $prevClose) * $inVolume[$today];
            $prevClose = $inClose[$today];
            $prevMA = static::fma($emaBeta, $prevMA, $optInK_1 * $force);
            $outReal[$outIdx] = $prevMA;
            $outIdx = $outIdx + 1;
            $today = $today + 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Arms Ease of Movement (TA-Lib EMV).
     */
    public static function emv(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inVolume, int $optInTimePeriod, float $optInVolumeDivisor, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_rawBuffer = [];
        $rawBuffer = [];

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
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInVolumeDivisor == (-4e+37)) {
            $optInVolumeDivisor = 10000;
        }
        elseif (!($optInVolumeDivisor >= 1e0 && $optInVolumeDivisor <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::emvLookback($optInTimePeriod, $optInVolumeDivisor);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 50) {
            $rawBuffer = [];

        }
        else {
            $rawBuffer = [];
        }
        $maxIdx_rawBuffer = ($optInTimePeriod - 1);
        $rawBuffer_Idx = 0;
        $i = $startIdx - $lookbackTotal;
        $prevMid = ($inHigh[$i] + $inLow[$i]) / 2.0;
        $i = $i + 1;
        $periodTotal = 0.0;
        while ($i < $startIdx) {
            $mid = ($inHigh[$i] + $inLow[$i]) / 2.0;
            $range = $inHigh[$i] - $inLow[$i];
            $raw = 0.0;
            if ($range != 0.0) {
                $boxRatio = $inVolume[$i] / $optInVolumeDivisor / $range;
                if ($boxRatio != 0.0) {
                    $raw = ($mid - $prevMid) / $boxRatio;
                }
            }
            $prevMid = $mid;
            $i = $i + 1;
            $rawBuffer[$rawBuffer_Idx] = $raw;
            $periodTotal += $raw;
            $rawBuffer_Idx++;
            if ($rawBuffer_Idx > $maxIdx_rawBuffer) {
            $rawBuffer_Idx = 0;
            }
        }
        $outIdx = 0;
        while ($i <= $endIdx) {
            $mid = ($inHigh[$i] + $inLow[$i]) / 2.0;
            $range = $inHigh[$i] - $inLow[$i];
            $raw = 0.0;
            if ($range != 0.0) {
                $boxRatio = $inVolume[$i] / $optInVolumeDivisor / $range;
                if ($boxRatio != 0.0) {
                    $raw = ($mid - $prevMid) / $boxRatio;
                }
            }
            $prevMid = $mid;
            $i = $i + 1;
            $rawBuffer[$rawBuffer_Idx] = $raw;
            $periodTotal += $raw;
            $tempReal = $periodTotal;
            $rawBuffer_Idx++;
            if ($rawBuffer_Idx > $maxIdx_rawBuffer) {
            $rawBuffer_Idx = 0;
            }
            $periodTotal -= $rawBuffer[$rawBuffer_Idx];
            $outReal[$outIdx] = $tempReal / (float) $optInTimePeriod;
            $outIdx = $outIdx + 1;
        }
        if ($rawBuffer != []) {
        $rawBuffer = [];
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Offset otomatis KVO.
     *
     * @return int
     */
    protected static function kvoAutoOffset(int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod) {
        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::EMA] <= (int) 100000000 ? 0 : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::EMA] == (int) (100000000 + 4) ? (int) ((((((($optInFastPeriod) > (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) ? ($optInFastPeriod) : (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) > 1) ? intdiv((intdiv((4 * 10 + 23), 3) * ((($optInFastPeriod) > (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) ? ($optInFastPeriod) : (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) + 1), 2) : 0) - ((((($optInFastPeriod) > (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) ? ($optInFastPeriod) : (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) > 1) ? intdiv((10 * ((($optInFastPeriod) > (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) ? ($optInFastPeriod) : (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) + 1), 2) : 0))) : (int) ((((((($optInFastPeriod) > (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) ? ($optInFastPeriod) : (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) > 1) ? intdiv((intdiv((4 * 19 + 23), 3) * ((($optInFastPeriod) > (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) ? ($optInFastPeriod) : (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) + 1), 2) : 0) - ((((($optInFastPeriod) > (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) ? ($optInFastPeriod) : (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) > 1) ? intdiv((19 * ((($optInFastPeriod) > (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) ? ($optInFastPeriod) : (((($optInSlowPeriod) > ($optInSignalPeriod)) ? ($optInSlowPeriod) : ($optInSignalPeriod)))) + 1), 2) : 0))));
    }

    /**
     * Klinger Volume Oscillator (TA-Lib KVO).
     */
    public static function kvo(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, array $inVolume, int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod, int &$outBegIdx, int &$outNBElement, array &$outKVO, array &$outKVOSignal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 34;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 55;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 13;
        }
        elseif ((int) $optInSignalPeriod < 2 || (int) $optInSignalPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::kvoLookback($optInFastPeriod, $optInSlowPeriod, $optInSignalPeriod);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $betaFast = (float) ($optInFastPeriod - 1) / (float) ($optInFastPeriod + 1);
        $kFast = 1.0 - $betaFast;
        if ($betaFast < 0.5) {
            $betaFast = 1.0 - $kFast;
        }
        $betaSlow = (float) ($optInSlowPeriod - 1) / (float) ($optInSlowPeriod + 1);
        $kSlow = 1.0 - $betaSlow;
        if ($betaSlow < 0.5) {
            $betaSlow = 1.0 - $kSlow;
        }
        $betaSignal = (float) ($optInSignalPeriod - 1) / (float) ($optInSignalPeriod + 1);
        $kSignal = 1.0 - $betaSignal;
        if ($betaSignal < 0.5) {
            $betaSignal = 1.0 - $kSignal;
        }

        $today = $startIdx - $lookbackTotal;
        $prevHlc = $inHigh[$today] + $inLow[$today] + $inClose[$today];
        $prevDm = $inHigh[$today] - $inLow[$today];
        $prevTrend = 1.0;
        $today = $today + 1;

        $hlc = $inHigh[$today] + $inLow[$today] + $inClose[$today];
        $dmToday = $inHigh[$today] - $inLow[$today];
        if ($hlc > $prevHlc) {
            $trend = 1.0;
        } elseif ($hlc < $prevHlc) {
            $trend = -1.0;
        } else {
            $trend = $prevTrend;
        }
        $cm = $prevDm + $dmToday;
        if ($cm == 0.0) {
            $vf = 0.0;
        } else {
            $vf = $inVolume[$today] * abs(2.0 * ($dmToday / $cm) - 1.0) * 100.0 * $trend;
        }
        $emaFast = $vf;
        $emaSlow = $vf;
        $kvoValue = $emaFast - $emaSlow;
        $signalValue = $kvoValue;
        $prevHlc = $hlc;
        $prevDm = $dmToday;
        $prevTrend = $trend;
        $today = $today + 1;
        while ($today < $startIdx) {
            $hlc = $inHigh[$today] + $inLow[$today] + $inClose[$today];
            $dmToday = $inHigh[$today] - $inLow[$today];
            if ($hlc > $prevHlc) {
                $trend = 1.0;
            } elseif ($hlc < $prevHlc) {
                $trend = -1.0;
            } else {
                $trend = $prevTrend;
            }

            if ($trend != $prevTrend) {
                $cm = $prevDm + $dmToday;
            } else {
                $cm = $cm + $dmToday;
            }
            if ($cm == 0.0) {
                $vf = 0.0;
            } else {
                $vf = $inVolume[$today] * abs(2.0 * ($dmToday / $cm) - 1.0) * 100.0 * $trend;
            }
            $emaFast = static::fma($betaFast, $emaFast, $kFast * $vf);
            $emaSlow = static::fma($betaSlow, $emaSlow, $kSlow * $vf);
            $kvoValue = $emaFast - $emaSlow;
            $signalValue = static::fma($betaSignal, $signalValue, $kSignal * $kvoValue);
            $prevHlc = $hlc;
            $prevDm = $dmToday;
            $prevTrend = $trend;
            $today = $today + 1;
        }
        $outIdx = 0;
        while ($today <= $endIdx) {
            $hlc = $inHigh[$today] + $inLow[$today] + $inClose[$today];
            $dmToday = $inHigh[$today] - $inLow[$today];
            if ($hlc > $prevHlc) {
                $trend = 1.0;
            } elseif ($hlc < $prevHlc) {
                $trend = -1.0;
            } else {
                $trend = $prevTrend;
            }
            if ($trend != $prevTrend) {
                $cm = $prevDm + $dmToday;
            } else {
                $cm = $cm + $dmToday;
            }
            if ($cm == 0.0) {
                $vf = 0.0;
            } else {
                $vf = $inVolume[$today] * abs(2.0 * ($dmToday / $cm) - 1.0) * 100.0 * $trend;
            }
            $emaFast = static::fma($betaFast, $emaFast, $kFast * $vf);
            $emaSlow = static::fma($betaSlow, $emaSlow, $kSlow * $vf);
            $kvoValue = $emaFast - $emaSlow;
            $signalValue = static::fma($betaSignal, $signalValue, $kSignal * $kvoValue);
            $outKVO[$outIdx] = $kvoValue;
            $outKVOSignal[$outIdx] = $signalValue;
            $outIdx = $outIdx + 1;
            $prevHlc = $hlc;
            $prevDm = $dmToday;
            $prevTrend = $trend;
            $today = $today + 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Market Facilitation Index (TA-Lib MARKETFI).
     */
    public static function marketFi(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inVolume, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            if ($inVolume[$i] != 0.0) {
                $outReal[$outIdx++] = ($inHigh[$i] - $inLow[$i]) / $inVolume[$i];
            } else {
                $outReal[$outIdx++] = 0.0;
            }
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Negative Volume Index (TA-Lib NVI).
     */
    public static function nvi(int $startIdx, int $endIdx, array $inClose, array $inVolume, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $prevClose = 0.0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $prevNVI = 1000.0;
        $prevClose = $inClose[$startIdx];
        $prevVolume = $inVolume[$startIdx];
        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $tempClose = $inClose[$i];
            $tempVolume = $inVolume[$i];

            if ($tempVolume < $prevVolume && $prevClose != 0.0) {
                $tempNVI = $prevNVI;
                $tempNVI += ($tempClose - $prevClose) / $prevClose * $tempNVI;
                if ((
                    is_finite($tempNVI)
                )) {
                    $prevNVI = $tempNVI;
                }
            }
            $outReal[$outIdx++] = $prevNVI;
            $prevClose = $tempClose;
            $prevVolume = $tempVolume;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * On Balance Volume (TA-Lib OBV).
     */
    public static function obv(int $startIdx, int $endIdx, array $inReal, array $inVolume, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $prevOBV = $inVolume[$startIdx];
        $prevReal = $inReal[$startIdx];
        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $tempReal = $inReal[$i];
            if ($tempReal > $prevReal) {
                $prevOBV += $inVolume[$i];
            } elseif ($tempReal < $prevReal) {
                $prevOBV -= $inVolume[$i];
            }
            $outReal[$outIdx++] = $prevOBV;
            $prevReal = $tempReal;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Positive Volume Index (TA-Lib PVI).
     */
    public static function pvi(int $startIdx, int $endIdx, array $inClose, array $inVolume, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $prevClose = 0.0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $prevPVI = 1000.0;
        $prevClose = $inClose[$startIdx];
        $prevVolume = $inVolume[$startIdx];
        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $tempClose = $inClose[$i];
            $tempVolume = $inVolume[$i];

            if ($tempVolume > $prevVolume && $prevClose != 0.0) {
                $tempPVI = $prevPVI;
                $tempPVI += ($tempClose - $prevClose) / $prevClose * $tempPVI;
                if ((
                    is_finite($tempPVI)
                )) {
                    $prevPVI = $tempPVI;
                }
            }
            $outReal[$outIdx++] = $prevPVI;
            $prevClose = $tempClose;
            $prevVolume = $tempVolume;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Percentage Volume Oscillator (TA-Lib PVO).
     */
    public static function pvo(int $startIdx, int $endIdx, array $inVolume, int $optInFastPeriod, int $optInSlowPeriod, int $optInMAType, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $fastBeg = 0;
        $fastNb = 0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 12;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 26;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMAType == (
            PHP_INT_MIN
        ) || $optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = 1;
        }
        elseif ((int) $optInMAType < 0 || (int) $optInMAType > 15) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        if (CTrader_Module_Lookback::movingAverageLookback(((($optInSlowPeriod) > ($optInFastPeriod)) ? ($optInSlowPeriod) : ($optInFastPeriod)), $optInMAType) > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInMAType == CTrader_Enum_MovingAverageType::SMA) {

            if ($optInSlowPeriod < $optInFastPeriod) {
                $tempInteger = $optInSlowPeriod;
                $optInSlowPeriod = $optInFastPeriod;
                $optInFastPeriod = $tempInteger;
            }
            $_fastStart = $optInFastPeriod - 1;
            if ($_fastStart < $startIdx) {
                $_fastStart = $startIdx;
            }
            $_slowStart = $optInSlowPeriod - 1;
            if ($_slowStart < $startIdx) {
                $_slowStart = $startIdx;
            }
            $_fastTrailing = $_fastStart - ($optInFastPeriod - 1);
            $_fastTotal = 0.0;
            for ($_j = $_fastTrailing; $_j < $_fastStart; $_j += 1) {
                $_fastTotal += $inVolume[$_j];
            }

            $_slowLookback = $optInSlowPeriod - 1;
            $_zeroRun = 0;
            $_slowTrailing = $_slowStart - $_slowLookback;
            $_slowTotal = 0.0;
            for ($_j = $_slowTrailing; $_j < $_slowStart; $_j += 1) {
                $_slowTotal += $inVolume[$_j];
                $_zeroRun = (abs($inVolume[$_j]) <= 0.0) ? $_zeroRun + 1 : 0;
            }

            for ($_i = $_fastStart; $_i < $_slowStart; $_i += 1) {
                $_fastTotal += $inVolume[$_i];
                $_fastTotal -= $inVolume[$_fastTrailing];
                $_fastTrailing += 1;
            }
            $_outIdx = 0;
            for ($_i = $_slowStart; $_i <= $endIdx; $_i += 1) {
                $_zeroRun = (abs($inVolume[$_i]) <= 0.0) ? $_zeroRun + 1 : 0;
                $_fastTotal += $inVolume[$_i];
                $_fastValue = $_fastTotal;
                $_fastTotal -= $inVolume[$_fastTrailing];
                $_fastTrailing += 1;
                $_slowTotal += $inVolume[$_i];
                $_slowValue = $_slowTotal;
                $_slowTotal -= $inVolume[$_slowTrailing];
                $_slowTrailing += 1;
                $_slowMA = $_slowValue / (float) $optInSlowPeriod;
                if ($_zeroRun > $_slowLookback) {
                    $_zeroRun = $_slowLookback;
                    $outReal[$_outIdx] = 0.0;
                } elseif (!(((-(0.00000000000001)) < $_slowMA) && ($_slowMA < (0.00000000000001)))) {
                    $outReal[$_outIdx] = ($_fastValue / (float) $optInFastPeriod - $_slowMA) / $_slowMA * 100.0;
                } else {
                    $outReal[$_outIdx] = 0.0;
                }
                $_outIdx += 1;
            }
            $outBegIdx = $_slowStart;
            $outNBElement = $_outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInMAType == CTrader_Enum_MovingAverageType::EMA) {

            if ($optInSlowPeriod < $optInFastPeriod) {
                $tempInteger = $optInSlowPeriod;
                $optInSlowPeriod = $optInFastPeriod;
                $optInFastPeriod = $tempInteger;
            }
            $_eFastBeta = (float) ($optInFastPeriod - 1) / (float) ($optInFastPeriod + 1);
            $_eFastK = 1.0 - $_eFastBeta;
            if ($_eFastBeta < 0.5) {
                $_eFastBeta = 1.0 - $_eFastK;
            }
            $_eSlowBeta = (float) ($optInSlowPeriod - 1) / (float) ($optInSlowPeriod + 1);
            $_eSlowK = 1.0 - $_eSlowBeta;
            if ($_eSlowBeta < 0.5) {
                $_eSlowBeta = 1.0 - $_eSlowK;
            }
            $_eFastToday = CTrader_Module_Lookback::emaLookback($optInFastPeriod);
            if ($_eFastToday < $startIdx) {
                $_eFastToday = $startIdx;
            }
            $_eFastToday -= CTrader_Module_Lookback::emaLookback($optInFastPeriod);
            $_eSlowStart = CTrader_Module_Lookback::emaLookback($optInSlowPeriod);
            if ($_eSlowStart < $startIdx) {
                $_eSlowStart = $startIdx;
            }
            $_eSlowToday = $_eSlowStart - CTrader_Module_Lookback::emaLookback($optInSlowPeriod);
            $_eFast = 0.0;
            for ($_eN = 0; $_eN < $optInFastPeriod; $_eN += 1) {
                $_eFast += $inVolume[$_eFastToday++];
            }
            $_eFast = $_eFast / $optInFastPeriod;
            while ($_eFastToday <= $_eSlowStart) {
                $_eFast = static::fma($_eFastBeta, $_eFast, $_eFastK * $inVolume[$_eFastToday++]);
            }
            $_eSlow = 0.0;
            for ($_eN = 0; $_eN < $optInSlowPeriod; $_eN += 1) {
                $_eSlow += $inVolume[$_eSlowToday++];
            }
            $_eSlow = $_eSlow / $optInSlowPeriod;
            while ($_eSlowToday <= $_eSlowStart) {
                $_eSlow = static::fma($_eSlowBeta, $_eSlow, $_eSlowK * $inVolume[$_eSlowToday++]);
            }
            $_eOutIdx = 0;
            if (!(((-(0.00000000000001)) < $_eSlow) && ($_eSlow < (0.00000000000001)))) {
                $outReal[$_eOutIdx] = ($_eFast - $_eSlow) / $_eSlow * 100.0;
            } else {
                $outReal[$_eOutIdx] = 0.0;
            }
            $_eOutIdx += 1;
            $_eToday = $_eSlowStart + 1;
            while ($_eToday <= $endIdx) {
                $_eX = $inVolume[$_eToday++];
                $_eFast = static::fma($_eFastBeta, $_eFast, $_eFastK * $_eX);
                $_eSlow = static::fma($_eSlowBeta, $_eSlow, $_eSlowK * $_eX);
                if (!(((-(0.00000000000001)) < $_eSlow) && ($_eSlow < (0.00000000000001)))) {
                    $outReal[$_eOutIdx] = ($_eFast - $_eSlow) / $_eSlow * 100.0;
                } else {
                    $outReal[$_eOutIdx] = 0.0;
                }
                $_eOutIdx += 1;
            }
            $outBegIdx = $_eSlowStart;
            $outNBElement = $_eOutIdx;

            return CTrader_ReturnCode::SUCCESS;
        }

        $tempBuffer = [];

        if ($optInSlowPeriod < $optInFastPeriod) {

            $tempInteger = $optInSlowPeriod;
            $optInSlowPeriod = $optInFastPeriod;
            $optInFastPeriod = $tempInteger;
        }

        $retCode = CTrader_Module_OverlapStudies::movingAverage($startIdx, $endIdx, $inVolume, $optInFastPeriod, $optInMAType, $fastBeg, $fastNb, $tempBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }

        $retCode = CTrader_Module_OverlapStudies::movingAverage($startIdx, $endIdx, $inVolume, $optInSlowPeriod, $optInMAType, $outBegIdx, $outNBElement, $outReal);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }

        $offset = $fastNb - $outNBElement;

        $slowLookback = CTrader_Module_Lookback::movingAverageLookback($optInSlowPeriod, $optInMAType);
        $windowed = ($optInMAType == CTrader_Enum_MovingAverageType::SMA || $optInMAType == CTrader_Enum_MovingAverageType::WMA || $optInMAType == CTrader_Enum_MovingAverageType::TRIMA || $optInMAType == CTrader_Enum_MovingAverageType::HMA) ? 1 : 0;
        $zeroRun = 0;
        for ($i = $outBegIdx - $slowLookback; $i < $outBegIdx; $i += 1) {
            $zeroRun = (abs($inVolume[$i]) <= 0.0) ? $zeroRun + 1 : 0;
        }
        if ($windowed != 0) {
            for ($i = 0; $i < (int) $outNBElement; $i += 1) {
                $zeroRun = (abs($inVolume[$outBegIdx + $i]) <= 0.0) ? $zeroRun + 1 : 0;
                $tempReal = $outReal[$i];
                if ($zeroRun > $slowLookback) {
                    $zeroRun = $slowLookback;
                    $outReal[$i] = 0.0;
                } elseif (!(((-(0.00000000000001)) < $tempReal) && ($tempReal < (0.00000000000001)))) {
                    $outReal[$i] = ($tempBuffer[$i + $offset] - $tempReal) / $tempReal * 100.0;
                } else {
                    $outReal[$i] = 0.0;
                }
            }
        } else {

            for ($i = 0; $i < (int) $outNBElement; $i += 1) {
                $tempReal = $outReal[$i];
                if (!(((-(0.00000000000001)) < $tempReal) && ($tempReal < (0.00000000000001)))) {
                    $outReal[$i] = ($tempBuffer[$i + $offset] - $tempReal) / $tempReal * 100.0;
                } else {
                    $outReal[$i] = 0.0;
                }
            }
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Price Volume Trend (TA-Lib PVT).
     */
    public static function pvt(int $startIdx, int $endIdx, array $inClose, array $inVolume, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $prevPVT = 0.0;
        $prevClose = $inClose[$startIdx];
        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $tempClose = $inClose[$i];

            if ($prevClose != 0.0) {
                $prevPVT += ($tempClose - $prevClose) / $prevClose * $inVolume[$i];
            }
            $outReal[$outIdx++] = $prevPVT;
            $prevClose = $tempClose;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Relative Volume (TA-Lib RVOL).
     */
    public static function rvol(int $startIdx, int $endIdx, array $inVolume, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = (int) $optInTimePeriod;
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $periodTotal = 0.0;
        $trailingIdx = $startIdx - $lookbackTotal;
        $nullRun = 0;
        $i = $trailingIdx;
        while ($i < $startIdx) {
            $periodTotal += (float) $inVolume[$i];
            $liveIn = (abs($inVolume[$i]) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($liveIn - 1);
            $i = $i + 1;
        }
        $outIdx = 0;
        while ($i <= $endIdx) {

            $baseline = $periodTotal / (float) $optInTimePeriod;
            $trailingVolume = (float) $inVolume[$trailingIdx];
            $trailingIdx = $trailingIdx + 1;
            $todayVolume = (float) $inVolume[$i];
            $i = $i + 1;

            $outReal[$outIdx] = $todayVolume / $baseline;
            $outIdx = $outIdx + 1;
            $periodTotal -= $trailingVolume;
            $periodTotal += $todayVolume;
            $liveIn = (abs($todayVolume) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($liveIn - 1);
            if (($nullRun >= $optInTimePeriod)) {
                $periodTotal = 0.0;
            }
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Volume Weighted Average Price (TA-Lib VWAP).
     */
    public static function vwap(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, array $inVolume, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $sumPV = 0.0;
        $sumV = 0.0;
        $vwap = 0.0;
        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {

            $typPrice = ($inHigh[$i] + $inLow[$i] + $inClose[$i]) / 3.0;
            $volume = $inVolume[$i];
            $tempReal = $typPrice * $volume;
            if ((
                is_finite($typPrice)
            ) && (
                is_finite($volume)
            )) {
                $sumPV += $tempReal;
                $sumV += $volume;
            }
            if ($sumV > 0.0) {
                $vwap = $sumPV / $sumV;
            }
            $outReal[$outIdx++] = $vwap;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
