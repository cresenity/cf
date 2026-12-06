<?php

/**
 * Fungsi TA-Lib 0.8.3 grup VolatilityIndicators.
 */
class CTrader_Module_VolatilityIndicators extends CTrader_ModuleAbstract {
    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Average Day Range (TA-Lib ADR).
     */
    public static function adr(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $lookbackTotal = (int) ($optInTimePeriod - 1);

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
        $i = $trailingIdx;
        if ($optInTimePeriod > 1) {
            while ($i < $startIdx) {
                $periodTotal += (float) ($inHigh[$i] - $inLow[$i]);
                $i = $i + 1;
            }
        }

        $outIdx = 0;
        while ($i <= $endIdx) {
            $periodTotal += (float) ($inHigh[$i] - $inLow[$i]);
            $i = $i + 1;
            $tempReal = $periodTotal;
            $periodTotal -= (float) ($inHigh[$trailingIdx] - $inLow[$trailingIdx]);
            $trailingIdx = $trailingIdx + 1;
            $outReal[$outIdx] = $tempReal / (float) $optInTimePeriod;
            $outIdx = $outIdx + 1;
        }

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Average True Range (TA-Lib ATR).
     */
    public static function atr(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $outBegIdx = 0;
        $outNBElement = 0;

        $lookbackTotal = CTrader_Module_Lookback::atrLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $wBeta = (float) ($optInTimePeriod - 1) / (float) $optInTimePeriod;
        $wAlpha = 1.0 - $wBeta;
        $today = $startIdx - $lookbackTotal + 1;

        $periodTotal = 0.0;
        $i = $optInTimePeriod;
        while ($i-- > 0) {

            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $greatest = $tempHT - $tempLT;

            $val2 = abs($tempCY - $tempHT);
            if ($val2 > $greatest) {
                $greatest = $val2;
            }
            $val3 = abs($tempCY - $tempLT);
            if ($val3 > $greatest) {
                $greatest = $val3;
            }
            $periodTotal += $greatest;
            $today += 1;
        }
        $prevATR = $periodTotal / $optInTimePeriod;

        $i = $lookbackTotal - $optInTimePeriod;
        while ($i != 0) {

            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $greatest = $tempHT - $tempLT;

            $val2 = abs($tempCY - $tempHT);
            if ($val2 > $greatest) {
                $greatest = $val2;
            }
            $val3 = abs($tempCY - $tempLT);
            if ($val3 > $greatest) {
                $greatest = $val3;
            }
            $prevATR = static::fma($wBeta, $prevATR, $wAlpha * $greatest);
            $today += 1;
            $i -= 1;
        }

        $outIdx = 1;
        $outReal[0] = $prevATR;

        $nbATR = $endIdx - $startIdx + 1;
        while (--$nbATR != 0) {

            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $greatest = $tempHT - $tempLT;

            $val2 = abs($tempCY - $tempHT);
            if ($val2 > $greatest) {
                $greatest = $val2;
            }
            $val3 = abs($tempCY - $tempLT);
            if ($val3 > $greatest) {
                $greatest = $val3;
            }
            $prevATR = static::fma($wBeta, $prevATR, $wAlpha * $greatest);
            $outReal[$outIdx++] = $prevATR;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Bollinger BandWidth (TA-Lib BBW).
     */
    public static function bbw(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInNbDevUp, float $optInNbDevDn, int $optInMAType, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $maBegIdx = 0;
        $maNbElement = 0;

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
        if ($optInNbDevUp == (-4e+37)) {
            $optInNbDevUp = 2;
        }
        elseif (!($optInNbDevUp >= (-3e+37) && $optInNbDevUp <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInNbDevDn == (-4e+37)) {
            $optInNbDevDn = 2;
        }
        elseif (!($optInNbDevDn >= (-3e+37) && $optInNbDevDn <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMAType == (
            PHP_INT_MIN
        ) || $optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = 0;
        }
        elseif ((int) $optInMAType < 0 || (int) $optInMAType > 15) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        if ($optInMAType == CTrader_Enum_MovingAverageType::SMA) {

            $_mid = [];

            $_lookbackTotal = $optInTimePeriod - 1;
            if ($startIdx < $_lookbackTotal) {
                $startIdx = $_lookbackTotal;
            }
            if ($startIdx > $endIdx) {
                $outBegIdx = 0;
                $outNBElement = 0;

                return CTrader_ReturnCode::SUCCESS;
            }
            $_invPeriod = 1.0 / (float) $optInTimePeriod;
            $_trailingIdx = $startIdx - $_lookbackTotal;
            $shift = $inReal[$_trailingIdx];
            $maTotal = 0.0;
            $varTotal1 = 0.0;
            $varTotal2 = 0.0;
            for ($_j = $_trailingIdx; $_j < $startIdx; $_j += 1) {
                $maTotal += $inReal[$_j];
                $_tempReal = $inReal[$_j] - $shift;
                $varTotal1 += $_tempReal;
                $_tempReal *= $_tempReal;
                $varTotal2 += $_tempReal;
            }
            $_i = $startIdx;
            $_outIdx = 0;
            $_barsSinceReseed = 32 * $optInTimePeriod;
            $_peakTotal2 = $varTotal2;
            do {
                if ($endIdx - $_i > 255) {
                    $_tileEnd = $_i + 255;
                } else {
                    $_tileEnd = $endIdx;
                }
                $_tileBase = $_outIdx;
                do {
                    $maTotal += $inReal[$_i];
                    $_tempReal = $inReal[$_i] - $shift;
                    $varTotal1 += $_tempReal;
                    $_tempReal *= $_tempReal;
                    $varTotal2 += $_tempReal;
                    $_peakTotal2 = ($varTotal2 > $_peakTotal2) ? $varTotal2 : $_peakTotal2;
                    $meanValue1 = $varTotal1 * $_invPeriod;
                    $variance = $varTotal2 * $_invPeriod - $meanValue1 * $meanValue1;
                    $_mid[$_outIdx - $_tileBase] = $maTotal / $optInTimePeriod;
                    $maTotal -= $inReal[$_trailingIdx];
                    $_tempReal = $inReal[$_trailingIdx] - $shift;
                    $varTotal1 -= $_tempReal;
                    $_tempReal *= $_tempReal;
                    $varTotal2 -= $_tempReal;
                    $_trailingIdx += 1;
                    $_barsSinceReseed -= 1;
                    if ($variance < 0.000001 * ($_peakTotal2 * $_invPeriod) || $_barsSinceReseed <= 0) {
                        $_barsSinceReseed = 32 * $optInTimePeriod;
                        $_windowStart = $_i - $_lookbackTotal;
                        $_tempReal = 0.0;
                        for ($_j = $_windowStart; $_j <= $_i; $_j += 1) {
                            $_tempReal += $inReal[$_j];
                        }
                        $shift = $_tempReal * $_invPeriod;
                        $varTotal1 = 0.0;
                        $varTotal2 = 0.0;
                        for ($_j = $_windowStart; $_j <= $_i; $_j += 1) {
                            $_tempReal = $inReal[$_j] - $shift;
                            $varTotal1 += $_tempReal;
                            $_tempReal *= $_tempReal;
                            $varTotal2 += $_tempReal;
                        }
                        $meanValue1 = $varTotal1 * $_invPeriod;
                        $variance = $varTotal2 * $_invPeriod - $meanValue1 * $meanValue1;
                        if ($variance < 0.000001 * ($varTotal2 * $_invPeriod)) {
                            $shift = $inReal[$_i];
                            $varTotal1 = 0.0;
                            $varTotal2 = 0.0;
                            for ($_j = $_windowStart; $_j <= $_i; $_j += 1) {
                                $_tempReal = $inReal[$_j] - $shift;
                                $varTotal1 += $_tempReal;
                                $_tempReal *= $_tempReal;
                                $varTotal2 += $_tempReal;
                            }
                            $meanValue1 = $varTotal1 * $_invPeriod;
                            $variance = $varTotal2 * $_invPeriod - $meanValue1 * $meanValue1;
                        }
                        $_peakTotal2 = $varTotal2;
                        if ($variance < 0.000000000001 * ($varTotal2 * $_invPeriod)) {
                            $variance = 0.0;
                        }
                        $_tempReal = $inReal[$_windowStart] - $shift;
                        $varTotal1 -= $_tempReal;
                        $_tempReal *= $_tempReal;
                        $varTotal2 -= $_tempReal;
                    }

                    $outReal[$_outIdx] = $variance;
                    $_outIdx += 1;
                    $_i += 1;
                } while ($_i <= $_tileEnd);
                if ($optInNbDevUp == $optInNbDevDn) {
                    for ($_k = 0; $_k < $_outIdx - $_tileBase; $_k += 1) {
                        $middle = $_mid[$_k];
                        $tempReal = sqrt($outReal[$_tileBase + $_k]) * $optInNbDevUp;
                        $upper = $middle + $tempReal;
                        $lower = $middle - $tempReal;
                        $outReal[$_tileBase + $_k] = ($upper - $lower) / $middle * 100.0;
                        if ($middle == 0.0) {
                            $outReal[$_tileBase + $_k] = 0.0;
                        }
                    }
                } else {
                    for ($_k = 0; $_k < $_outIdx - $_tileBase; $_k += 1) {
                        $middle = $_mid[$_k];
                        $deviation = sqrt($outReal[$_tileBase + $_k]);
                        $upper = static::fma($deviation, $optInNbDevUp, $middle);
                        $lower = $middle - $deviation * $optInNbDevDn;
                        $outReal[$_tileBase + $_k] = ($upper - $lower) / $middle * 100.0;
                        if ($middle == 0.0) {
                            $outReal[$_tileBase + $_k] = 0.0;
                        }
                    }
                }
            } while ($_i <= $endIdx);
            $outNBElement = $_outIdx;
            $outBegIdx = $startIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        if (CTrader_Module_Lookback::bbwLookback($optInTimePeriod, $optInNbDevUp, $optInNbDevDn, $optInMAType) > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $tempBuffer = [];

        $retCode = CTrader_Module_OverlapStudies::movingAverage($startIdx, $endIdx, $inReal, $optInTimePeriod, $optInMAType, $maBegIdx, $maNbElement, $tempBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }

        $retCode = CTrader_Module_StatisticFunctions::variance($maBegIdx, $endIdx, $inReal, $optInTimePeriod, 1.0, $outBegIdx, $outNBElement, $outReal);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        $offset = $maNbElement - $outNBElement;
        if ($optInNbDevUp == $optInNbDevDn) {
            for ($i = 0; $i < (int) $outNBElement; $i += 1) {
                $middle = $tempBuffer[$i + $offset];
                $tempReal = sqrt($outReal[$i]) * $optInNbDevUp;
                $upper = $middle + $tempReal;
                $lower = $middle - $tempReal;
                $outReal[$i] = ($upper - $lower) / $middle * 100.0;
                if ($middle == 0.0) {
                    $outReal[$i] = 0.0;
                }
            }
        } else {
            for ($i = 0; $i < (int) $outNBElement; $i += 1) {
                $middle = $tempBuffer[$i + $offset];
                $deviation = sqrt($outReal[$i]);
                $upper = static::fma($deviation, $optInNbDevUp, $middle);
                $lower = $middle - $deviation * $optInNbDevDn;
                $outReal[$i] = ($upper - $lower) / $middle * 100.0;
                if ($middle == 0.0) {
                    $outReal[$i] = 0.0;
                }
            }
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Chaikin's Volatility (TA-Lib CVI).
     */
    public static function cvi(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int $optInROCPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_emaRing = [];
        $emaRing = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROCPeriod == (
            PHP_INT_MIN
        )) {
            $optInROCPeriod = 10;
        }
        elseif ((int) $optInROCPeriod < 1 || (int) $optInROCPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::emaLookback($optInTimePeriod) + CTrader_Module_Lookback::rocPLookback($optInROCPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInROCPeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInROCPeriod > 32) {
            $emaRing = [];

        }
        else {
            $emaRing = [];
        }
        $maxIdx_emaRing = ($optInROCPeriod - 1);
        $emaRing_Idx = 0;
        $emaBeta = (float) ($optInTimePeriod - 1) / (float) ($optInTimePeriod + 1);
        $optInK_1 = 1.0 - $emaBeta;
        if ($emaBeta < 0.5) {
            $emaBeta = 1.0 - $optInK_1;
        }
        $today = $startIdx - $lookbackTotal;
        $i = $optInTimePeriod;
        $tempReal = 0.0;
        while ($i-- > 0) {
            $tempReal += $inHigh[$today] - $inLow[$today];
            $today += 1;
        }
        $prevEMA = $tempReal / $optInTimePeriod;

        $emaRing[$emaRing_Idx] = $prevEMA;
        $emaRing_Idx++;
        if ($emaRing_Idx > $maxIdx_emaRing) {
        $emaRing_Idx = 0;
        } while ($today < $startIdx) {
            $tempReal = $inHigh[$today] - $inLow[$today];
            $prevEMA = static::fma($emaBeta, $prevEMA, $optInK_1 * $tempReal);
            $today += 1;
            $emaRing[$emaRing_Idx] = $prevEMA;
            $emaRing_Idx++;
            if ($emaRing_Idx > $maxIdx_emaRing) {
            $emaRing_Idx = 0;
            }
        }

        $outIdx = 0;
        while ($today <= $endIdx) {
            $tempReal = $inHigh[$today] - $inLow[$today];
            $prevEMA = static::fma($emaBeta, $prevEMA, $optInK_1 * $tempReal);
            $today += 1;
            $laggedEMA = $emaRing[$emaRing_Idx];
            $emaRing[$emaRing_Idx] = $prevEMA;
            $emaRing_Idx++;
            if ($emaRing_Idx > $maxIdx_emaRing) {
            $emaRing_Idx = 0;
            }
            if ($laggedEMA != 0.0) {
                $outReal[$outIdx++] = 100.0 * (($prevEMA - $laggedEMA) / $laggedEMA);
            } else {
                $outReal[$outIdx++] = 0.0;
            }
        }
        if ($emaRing != []) {
        $emaRing = [];
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Mass Index (TA-Lib MASSI).
     */
    public static function massi(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInFastPeriod, int $optInSlowPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_ratioRing = [];
        $ratioRing = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 9;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 25;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackEma = CTrader_Module_Lookback::emaLookback($optInFastPeriod);
        $lookbackEma2 = $lookbackEma * 2;
        $lookbackTotal = $lookbackEma2 + ($optInSlowPeriod - 1);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInSlowPeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSlowPeriod > 32) {
            $ratioRing = [];

        }
        else {
            $ratioRing = [];
        }
        $maxIdx_ratioRing = ($optInSlowPeriod - 1);
        $ratioRing_Idx = 0;
        $outBegIdx = $startIdx;
        $emaBeta = (float) ($optInFastPeriod - 1) / (float) ($optInFastPeriod + 1);
        $optInK_1 = 1.0 - $emaBeta;
        if ($emaBeta < 0.5) {
            $emaBeta = 1.0 - $optInK_1;
        }
        $ema1 = 0.0;
        $ema2 = 0.0;
        $sum1 = 0.0;
        $sum2 = 0.0;
        $total = 0.0;
        $tempReal = 0.0;
        $today = $startIdx - $lookbackTotal;
        $nBar = 0;

        while ($today <= $startIdx) {
            $hl = $inHigh[$today] - $inLow[$today];
            if ($nBar < $optInFastPeriod) {
                $sum1 = $sum1 + $hl;
                if ($nBar == $optInFastPeriod - 1) {
                    $ema1 = $sum1 / $optInFastPeriod;
                }
            } else {
                $ema1 = static::fma($emaBeta, $ema1, $optInK_1 * $hl);
            }

            if ($nBar >= $lookbackEma) {
                $n2 = $nBar - $lookbackEma;
                if ($n2 < $optInFastPeriod) {
                    $sum2 = $sum2 + $ema1;
                    if ($n2 == $optInFastPeriod - 1) {
                        $ema2 = $sum2 / $optInFastPeriod;
                    }
                } else {
                    $ema2 = static::fma($emaBeta, $ema2, $optInK_1 * $ema1);
                }
            }
            if ($nBar >= $lookbackEma2) {

                if ($ema2 == 0.0) {
                    $ratio = 1.0;
                } else {
                    $ratio = $ema1 / $ema2;
                }

                $ratioRing[$ratioRing_Idx] = $ratio;
                $total = $total + $ratio;
                $ratioRing_Idx++;
                if ($ratioRing_Idx > $maxIdx_ratioRing) {
                $ratioRing_Idx = 0;
                }
                if ($nBar == $lookbackTotal) {
                    $tempReal = $total;
                    $total = $total - $ratioRing[$ratioRing_Idx];
                }
            }
            $nBar = $nBar + 1;
            $today = $today + 1;
        }

        $outReal[0] = $tempReal;
        $outIdx = 1;
        while ($today <= $endIdx) {
            $hl = $inHigh[$today] - $inLow[$today];
            $ema1 = static::fma($emaBeta, $ema1, $optInK_1 * $hl);
            $ema2 = static::fma($emaBeta, $ema2, $optInK_1 * $ema1);
            if ($ema2 == 0.0) {
                $ratio = 1.0;
            } else {
                $ratio = $ema1 / $ema2;
            }
            $ratioRing[$ratioRing_Idx] = $ratio;
            $total = $total + $ratio;
            $ratioRing_Idx++;
            if ($ratioRing_Idx > $maxIdx_ratioRing) {
            $ratioRing_Idx = 0;
            }
            $tempReal = $total;
            $total = $total - $ratioRing[$ratioRing_Idx];
            $outReal[$outIdx] = $tempReal;
            $outIdx = $outIdx + 1;
            $today = $today + 1;
        }
        $outNBElement = $outIdx;
        if ($ratioRing != []) {
        $ratioRing = [];
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Normalized Average True Range (TA-Lib NATR).
     */
    public static function natr(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $outBegIdx = 0;
        $outNBElement = 0;

        $lookbackTotal = CTrader_Module_Lookback::natrLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $wBeta = (float) ($optInTimePeriod - 1) / (float) $optInTimePeriod;
        $wAlpha = 1.0 - $wBeta;
        $today = $startIdx - $lookbackTotal + 1;

        $periodTotal = 0.0;
        $i = $optInTimePeriod;
        while ($i-- > 0) {

            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $greatest = $tempHT - $tempLT;

            $val2 = abs($tempCY - $tempHT);
            if ($val2 > $greatest) {
                $greatest = $val2;
            }
            $val3 = abs($tempCY - $tempLT);
            if ($val3 > $greatest) {
                $greatest = $val3;
            }
            $periodTotal += $greatest;
            $today += 1;
        }
        $prevATR = $periodTotal / $optInTimePeriod;

        $i = $lookbackTotal - $optInTimePeriod;
        while ($i != 0) {

            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $greatest = $tempHT - $tempLT;

            $val2 = abs($tempCY - $tempHT);
            if ($val2 > $greatest) {
                $greatest = $val2;
            }
            $val3 = abs($tempCY - $tempLT);
            if ($val3 > $greatest) {
                $greatest = $val3;
            }
            $prevATR = static::fma($wBeta, $prevATR, $wAlpha * $greatest);
            $today += 1;
            $i -= 1;
        }

        $outIdx = 1;
        if ($optInTimePeriod <= 1) {

            $outReal[0] = $prevATR;
        } else {

            $tempValue = $inClose[$startIdx];
            if ($tempValue != 0.0) {
                $outReal[0] = $prevATR / $tempValue * 100.0;
            } else {
                $outReal[0] = 0.0;
            }
        }

        $nbATR = $endIdx - $startIdx + 1;
        while (--$nbATR != 0) {

            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $greatest = $tempHT - $tempLT;

            $val2 = abs($tempCY - $tempHT);
            if ($val2 > $greatest) {
                $greatest = $val2;
            }
            $val3 = abs($tempCY - $tempLT);
            if ($val3 > $greatest) {
                $greatest = $val3;
            }
            $prevATR = static::fma($wBeta, $prevATR, $wAlpha * $greatest);
            if ($optInTimePeriod <= 1) {
                $outReal[$outIdx] = $prevATR;
            } else {
                $tempValue = $inClose[$today];
                if ($tempValue != 0.0) {
                    $outReal[$outIdx] = $prevATR / $tempValue * 100.0;
                } else {
                    $outReal[$outIdx] = 0.0;
                }
            }
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Bollinger Bands %B (TA-Lib PERCENTB).
     */
    public static function percentB(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInNbDevUp, float $optInNbDevDn, int $optInMAType, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $maBegIdx = 0;
        $maNbElement = 0;
        $xBegIdx = 0;
        $xNbElement = 0;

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
        if ($optInNbDevUp == (-4e+37)) {
            $optInNbDevUp = 2;
        }
        elseif (!($optInNbDevUp >= (-3e+37) && $optInNbDevUp <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInNbDevDn == (-4e+37)) {
            $optInNbDevDn = 2;
        }
        elseif (!($optInNbDevDn >= (-3e+37) && $optInNbDevDn <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMAType == (
            PHP_INT_MIN
        ) || $optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = 0;
        }
        elseif ((int) $optInMAType < 0 || (int) $optInMAType > 15) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        if ($optInMAType == CTrader_Enum_MovingAverageType::SMA) {

            $_mid = [];
            $_x = [];

            $_lookbackTotal = $optInTimePeriod - 1;
            if ($startIdx < $_lookbackTotal) {
                $startIdx = $_lookbackTotal;
            }
            if ($startIdx > $endIdx) {
                $outBegIdx = 0;
                $outNBElement = 0;

                return CTrader_ReturnCode::SUCCESS;
            }
            $_invPeriod = 1.0 / (float) $optInTimePeriod;
            $_trailingIdx = $startIdx - $_lookbackTotal;
            $shift = $inReal[$_trailingIdx];
            $maTotal = 0.0;
            $varTotal1 = 0.0;
            $varTotal2 = 0.0;
            for ($_j = $_trailingIdx; $_j < $startIdx; $_j += 1) {
                $maTotal += $inReal[$_j];
                $_tempReal = $inReal[$_j] - $shift;
                $varTotal1 += $_tempReal;
                $_tempReal *= $_tempReal;
                $varTotal2 += $_tempReal;
            }
            $_i = $startIdx;
            $_outIdx = 0;
            $_barsSinceReseed = 32 * $optInTimePeriod;
            $_peakTotal2 = $varTotal2;
            do {
                if ($endIdx - $_i > 255) {
                    $_tileEnd = $_i + 255;
                } else {
                    $_tileEnd = $endIdx;
                }
                $_tileBase = $_outIdx;
                do {
                    $_x[$_outIdx - $_tileBase] = $inReal[$_i];
                    $maTotal += $inReal[$_i];
                    $_tempReal = $inReal[$_i] - $shift;
                    $varTotal1 += $_tempReal;
                    $_tempReal *= $_tempReal;
                    $varTotal2 += $_tempReal;
                    $_peakTotal2 = ($varTotal2 > $_peakTotal2) ? $varTotal2 : $_peakTotal2;
                    $meanValue1 = $varTotal1 * $_invPeriod;
                    $variance = $varTotal2 * $_invPeriod - $meanValue1 * $meanValue1;
                    $_mid[$_outIdx - $_tileBase] = $maTotal / $optInTimePeriod;
                    $maTotal -= $inReal[$_trailingIdx];
                    $_tempReal = $inReal[$_trailingIdx] - $shift;
                    $varTotal1 -= $_tempReal;
                    $_tempReal *= $_tempReal;
                    $varTotal2 -= $_tempReal;
                    $_trailingIdx += 1;
                    $_barsSinceReseed -= 1;
                    if ($variance < 0.000001 * ($_peakTotal2 * $_invPeriod) || $_barsSinceReseed <= 0) {
                        $_barsSinceReseed = 32 * $optInTimePeriod;
                        $_windowStart = $_i - $_lookbackTotal;
                        $_tempReal = 0.0;
                        for ($_j = $_windowStart; $_j <= $_i; $_j += 1) {
                            $_tempReal += $inReal[$_j];
                        }
                        $shift = $_tempReal * $_invPeriod;
                        $varTotal1 = 0.0;
                        $varTotal2 = 0.0;
                        for ($_j = $_windowStart; $_j <= $_i; $_j += 1) {
                            $_tempReal = $inReal[$_j] - $shift;
                            $varTotal1 += $_tempReal;
                            $_tempReal *= $_tempReal;
                            $varTotal2 += $_tempReal;
                        }
                        $meanValue1 = $varTotal1 * $_invPeriod;
                        $variance = $varTotal2 * $_invPeriod - $meanValue1 * $meanValue1;
                        if ($variance < 0.000001 * ($varTotal2 * $_invPeriod)) {
                            $shift = $inReal[$_i];
                            $varTotal1 = 0.0;
                            $varTotal2 = 0.0;
                            for ($_j = $_windowStart; $_j <= $_i; $_j += 1) {
                                $_tempReal = $inReal[$_j] - $shift;
                                $varTotal1 += $_tempReal;
                                $_tempReal *= $_tempReal;
                                $varTotal2 += $_tempReal;
                            }
                            $meanValue1 = $varTotal1 * $_invPeriod;
                            $variance = $varTotal2 * $_invPeriod - $meanValue1 * $meanValue1;
                        }
                        $_peakTotal2 = $varTotal2;
                        if ($variance < 0.000000000001 * ($varTotal2 * $_invPeriod)) {
                            $variance = 0.0;
                        }
                        $_tempReal = $inReal[$_windowStart] - $shift;
                        $varTotal1 -= $_tempReal;
                        $_tempReal *= $_tempReal;
                        $varTotal2 -= $_tempReal;
                    }

                    $outReal[$_outIdx] = $variance;
                    $_outIdx += 1;
                    $_i += 1;
                } while ($_i <= $_tileEnd);

                if ($optInNbDevUp == $optInNbDevDn) {
                    for ($_k = 0; $_k < $_outIdx - $_tileBase; $_k += 1) {
                        $middle = $_mid[$_k];
                        $tempReal = sqrt($outReal[$_tileBase + $_k]) * $optInNbDevUp;
                        $upper = $middle + $tempReal;
                        $lower = $middle - $tempReal;
                        $den = $upper - $lower;
                        $outReal[$_tileBase + $_k] = ($_x[$_k] - $lower) / $den;
                        if ($den == 0.0) {
                            $outReal[$_tileBase + $_k] = 0.5;
                        }
                    }
                } else {
                    for ($_k = 0; $_k < $_outIdx - $_tileBase; $_k += 1) {
                        $middle = $_mid[$_k];
                        $deviation = sqrt($outReal[$_tileBase + $_k]);
                        $upper = static::fma($deviation, $optInNbDevUp, $middle);
                        $lower = $middle - $deviation * $optInNbDevDn;
                        $den = $upper - $lower;
                        $outReal[$_tileBase + $_k] = ($_x[$_k] - $lower) / $den;
                        if ($den == 0.0) {
                            $outReal[$_tileBase + $_k] = 0.5;
                        }
                    }
                }
            } while ($_i <= $endIdx);
            $outNBElement = $_outIdx;
            $outBegIdx = $startIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        if (CTrader_Module_Lookback::percentBLookback($optInTimePeriod, $optInNbDevUp, $optInNbDevDn, $optInMAType) > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $tempMA = [];

        $tempX = [];

        $retCode = CTrader_Module_OverlapStudies::movingAverage($startIdx, $endIdx, $inReal, $optInTimePeriod, $optInMAType, $maBegIdx, $maNbElement, $tempMA);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::movingAverage($maBegIdx, $endIdx, $inReal, 1, $optInMAType, $xBegIdx, $xNbElement, $tempX);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }

        $retCode = CTrader_Module_StatisticFunctions::variance($maBegIdx, $endIdx, $inReal, $optInTimePeriod, 1.0, $outBegIdx, $outNBElement, $outReal);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        $offsetMA = $maNbElement - $outNBElement;
        $offsetX = $xNbElement - $outNBElement;
        if ($optInNbDevUp == $optInNbDevDn) {
            for ($i = 0; $i < (int) $outNBElement; $i += 1) {
                $middle = $tempMA[$i + $offsetMA];
                $tempReal = sqrt($outReal[$i]) * $optInNbDevUp;
                $upper = $middle + $tempReal;
                $lower = $middle - $tempReal;
                $den = $upper - $lower;
                $outReal[$i] = ($tempX[$i + $offsetX] - $lower) / $den;
                if ($den == 0.0) {
                    $outReal[$i] = 0.5;
                }
            }
        } else {
            for ($i = 0; $i < (int) $outNBElement; $i += 1) {
                $middle = $tempMA[$i + $offsetMA];
                $deviation = sqrt($outReal[$i]);
                $upper = static::fma($deviation, $optInNbDevUp, $middle);
                $lower = $middle - $deviation * $optInNbDevDn;
                $den = $upper - $lower;
                $outReal[$i] = ($tempX[$i + $offsetX] - $lower) / $den;
                if ($den == 0.0) {
                    $outReal[$i] = 0.5;
                }
            }
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Rogers-Satchell Volatility (TA-Lib ROGERSSATCHELL).
     */
    public static function rogersSatchell(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, float $optInAnnualization, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $h = 0.0;
        $l = 0.0;
        $c = 0.0;

        $local_termRing = [];
        $termRing = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInAnnualization == (-4e+37)) {
            $optInAnnualization = 252;
        }
        elseif (!($optInAnnualization >= 0e0 && $optInAnnualization <= (3e+37))) {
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
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 32) {
            $termRing = [];

        }
        else {
            $termRing = [];
        }
        $maxIdx_termRing = ($optInTimePeriod - 1);
        $termRing_Idx = 0;
        $sqrtA = sqrt($optInAnnualization);
        $periodTotal = 0.0;
        for ($j = $startIdx - $nbInitialElementNeeded; $j < $startIdx; $j += 1) {
            $o = $inOpen[$j];
            $h = $inHigh[$j];
            $l = $inLow[$j];
            $c = $inClose[$j];
            if ($o > 0.0 && $h > 0.0 && $l > 0.0 && $c > 0.0) {
                $p1 = log($h / $c) * log($h / $o);
                $p2 = log($l / $c) * log($l / $o);
                $term = $p1 + $p2;
            } else {
                $term = 0.0;
            }
            $termRing[$termRing_Idx] = $term;
            $periodTotal += $term;
            $termRing_Idx++;
            if ($termRing_Idx > $maxIdx_termRing) {
            $termRing_Idx = 0;
            }
        }
        $i = $startIdx;
        $outIdx = 0;
        $barsSinceRebuild = 32 * $optInTimePeriod;
        $peakTotal = abs($periodTotal);
        do {
            $o = $inOpen[$i];
            $h = $inHigh[$i];
            $l = $inLow[$i];
            $c = $inClose[$i];
            if ($o > 0.0 && $h > 0.0 && $l > 0.0 && $c > 0.0) {
                $p1 = log($h / $c) * log($h / $o);
                $p2 = log($l / $c) * log($l / $o);
                $term = $p1 + $p2;
            } else {
                $term = 0.0;
            }

            $termRing[$termRing_Idx] = $term;
            $periodTotal += $term;
            $windowTotal = $periodTotal;
            $windowMagnitude = abs($windowTotal);
            $peakTotal = ($windowMagnitude > $peakTotal) ? $windowMagnitude : $peakTotal;
            $termRing_Idx++;
            if ($termRing_Idx > $maxIdx_termRing) {
            $termRing_Idx = 0;
            }
            $periodTotal -= $termRing[$termRing_Idx];
            $barsSinceRebuild -= 1;
            if ($windowMagnitude < 0.000001 * $peakTotal || $barsSinceRebuild <= 0) {
                $barsSinceRebuild = 32 * $optInTimePeriod;
                $windowTotal = 0.0;
                for ($j = $termRing_Idx; $j < $optInTimePeriod; $j += 1) {
                    $windowTotal += $termRing[$j];
                }
                for ($j = 0; $j < $termRing_Idx; $j += 1) {
                    $windowTotal += $termRing[$j];
                }
                $peakTotal = abs($windowTotal);
                $periodTotal = $windowTotal;
                $periodTotal -= $termRing[$termRing_Idx];
            }

            if ($windowTotal > 0.0) {
                $outReal[$outIdx] = $sqrtA * sqrt($windowTotal / (float) $optInTimePeriod);
            } else {
                $outReal[$outIdx] = 0.0;
            }
            $outIdx = $outIdx + 1;
            $i += 1;
        } while ($i <= $endIdx);
        if ($termRing != []) {
        $termRing = [];
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Relative Volatility Index (TA-Lib RVI).
     */
    public static function rvi(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int $optInStdDevPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        if ((int) $optInStdDevPeriod == (
            PHP_INT_MIN
        )) {
            $optInStdDevPeriod = 10;
        }
        elseif ((int) $optInStdDevPeriod < 2 || (int) $optInStdDevPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::rviLookback($optInTimePeriod, $optInStdDevPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $wBeta = (float) ($optInTimePeriod - 1) / (float) $optInTimePeriod;
        $wAlpha = 1.0 - $wBeta;

        $nbInitialElementNeeded = $optInStdDevPeriod - 1;
        $invPeriod = 1.0 / (float) $optInStdDevPeriod;
        $anchorIdx = $startIdx - $lookbackTotal;
        $trailingIdx = $anchorIdx;
        $shift = $inReal[$anchorIdx];
        $periodTotal1 = 0.0;
        $periodTotal2 = 0.0;
        $today = $anchorIdx + $nbInitialElementNeeded;
        for ($j = $anchorIdx; $j < $today; $j += 1) {
            $tempReal = $inReal[$j] - $shift;
            $periodTotal1 += $tempReal;
            $tempReal *= $tempReal;
            $periodTotal2 += $tempReal;
        }
        $barsSinceReseed = 32 * $optInStdDevPeriod;
        $peakTotal2 = $periodTotal2;

        $upTotal = 0.0;
        $dnTotal = 0.0;
        for ($i = $optInTimePeriod; $i > 0; $i -= 1) {
            $tempReal = $inReal[$today] - $shift;
            $periodTotal1 += $tempReal;
            $tempReal *= $tempReal;
            $periodTotal2 += $tempReal;
            $peakTotal2 = ($periodTotal2 > $peakTotal2) ? $periodTotal2 : $peakTotal2;
            $meanValue1 = $periodTotal1 * $invPeriod;
            $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
            $tempReal = $inReal[$trailingIdx] - $shift;
            $periodTotal1 -= $tempReal;
            $tempReal *= $tempReal;
            $periodTotal2 -= $tempReal;
            $trailingIdx += 1;
            $barsSinceReseed -= 1;
            if ($variance < 0.000001 * ($peakTotal2 * $invPeriod) || $barsSinceReseed <= 0) {
                $barsSinceReseed = 32 * $optInStdDevPeriod;
                $windowStart = $today - $nbInitialElementNeeded;
                $tempReal = 0.0;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempReal += $inReal[$j];
                }
                $shift = $tempReal * $invPeriod;
                $periodTotal1 = 0.0;
                $periodTotal2 = 0.0;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempReal = $inReal[$j] - $shift;
                    $periodTotal1 += $tempReal;
                    $tempReal *= $tempReal;
                    $periodTotal2 += $tempReal;
                }
                $meanValue1 = $periodTotal1 * $invPeriod;
                $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
                if ($variance < 0.000001 * ($periodTotal2 * $invPeriod)) {
                    $shift = $inReal[$today];
                    $periodTotal1 = 0.0;
                    $periodTotal2 = 0.0;
                    for ($j = $windowStart; $j <= $today; $j += 1) {
                        $tempReal = $inReal[$j] - $shift;
                        $periodTotal1 += $tempReal;
                        $tempReal *= $tempReal;
                        $periodTotal2 += $tempReal;
                    }
                    $meanValue1 = $periodTotal1 * $invPeriod;
                    $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
                }
                $peakTotal2 = $periodTotal2;
                if ($variance < 0.000000000001 * ($periodTotal2 * $invPeriod)) {
                    $variance = 0.0;
                }
                $tempReal = $inReal[$windowStart] - $shift;
                $periodTotal1 -= $tempReal;
                $tempReal *= $tempReal;
                $periodTotal2 -= $tempReal;
            }
            $sigma = sqrt($variance);
            $delta = $inReal[$today] - $inReal[$today - 1];
            if ($delta > 0.0) {
                $upTotal += $sigma;
            } elseif ($delta < 0.0) {
                $dnTotal += $sigma;
            }
            $today += 1;
        }
        $prevUp = $upTotal / $optInTimePeriod;
        $prevDn = $dnTotal / $optInTimePeriod;

        $i = $lookbackTotal - ($optInStdDevPeriod - 1 + ($optInTimePeriod - 1));
        while ($i != 0) {
            $tempReal = $inReal[$today] - $shift;
            $periodTotal1 += $tempReal;
            $tempReal *= $tempReal;
            $periodTotal2 += $tempReal;
            $peakTotal2 = ($periodTotal2 > $peakTotal2) ? $periodTotal2 : $peakTotal2;
            $meanValue1 = $periodTotal1 * $invPeriod;
            $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
            $tempReal = $inReal[$trailingIdx] - $shift;
            $periodTotal1 -= $tempReal;
            $tempReal *= $tempReal;
            $periodTotal2 -= $tempReal;
            $trailingIdx += 1;
            $barsSinceReseed -= 1;
            if ($variance < 0.000001 * ($peakTotal2 * $invPeriod) || $barsSinceReseed <= 0) {
                $barsSinceReseed = 32 * $optInStdDevPeriod;
                $windowStart = $today - $nbInitialElementNeeded;
                $tempReal = 0.0;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempReal += $inReal[$j];
                }
                $shift = $tempReal * $invPeriod;
                $periodTotal1 = 0.0;
                $periodTotal2 = 0.0;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempReal = $inReal[$j] - $shift;
                    $periodTotal1 += $tempReal;
                    $tempReal *= $tempReal;
                    $periodTotal2 += $tempReal;
                }
                $meanValue1 = $periodTotal1 * $invPeriod;
                $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
                if ($variance < 0.000001 * ($periodTotal2 * $invPeriod)) {
                    $shift = $inReal[$today];
                    $periodTotal1 = 0.0;
                    $periodTotal2 = 0.0;
                    for ($j = $windowStart; $j <= $today; $j += 1) {
                        $tempReal = $inReal[$j] - $shift;
                        $periodTotal1 += $tempReal;
                        $tempReal *= $tempReal;
                        $periodTotal2 += $tempReal;
                    }
                    $meanValue1 = $periodTotal1 * $invPeriod;
                    $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
                }
                $peakTotal2 = $periodTotal2;
                if ($variance < 0.000000000001 * ($periodTotal2 * $invPeriod)) {
                    $variance = 0.0;
                }
                $tempReal = $inReal[$windowStart] - $shift;
                $periodTotal1 -= $tempReal;
                $tempReal *= $tempReal;
                $periodTotal2 -= $tempReal;
            }
            $sigma = sqrt($variance);
            $delta = $inReal[$today] - $inReal[$today - 1];
            $upValue = 0.0;
            $dnValue = 0.0;
            if ($delta > 0.0) {
                $upValue = $sigma;
            } elseif ($delta < 0.0) {
                $dnValue = $sigma;
            }
            $prevUp = static::fma($wBeta, $prevUp, $wAlpha * $upValue);
            $prevDn = static::fma($wBeta, $prevDn, $wAlpha * $dnValue);
            $today += 1;
            $i -= 1;
        }

        $total = $prevUp + $prevDn;
        $outReal[0] = ($total == 0.0) ? 50.0 : 100.0 * ($prevUp / $total);
        $outIdx = 1;
        while ($today <= $endIdx) {
            $tempReal = $inReal[$today] - $shift;
            $periodTotal1 += $tempReal;
            $tempReal *= $tempReal;
            $periodTotal2 += $tempReal;
            $peakTotal2 = ($periodTotal2 > $peakTotal2) ? $periodTotal2 : $peakTotal2;
            $meanValue1 = $periodTotal1 * $invPeriod;
            $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
            $tempReal = $inReal[$trailingIdx] - $shift;
            $periodTotal1 -= $tempReal;
            $tempReal *= $tempReal;
            $periodTotal2 -= $tempReal;
            $trailingIdx += 1;
            $barsSinceReseed -= 1;
            if ($variance < 0.000001 * ($peakTotal2 * $invPeriod) || $barsSinceReseed <= 0) {
                $barsSinceReseed = 32 * $optInStdDevPeriod;
                $windowStart = $today - $nbInitialElementNeeded;
                $tempReal = 0.0;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempReal += $inReal[$j];
                }
                $shift = $tempReal * $invPeriod;
                $periodTotal1 = 0.0;
                $periodTotal2 = 0.0;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempReal = $inReal[$j] - $shift;
                    $periodTotal1 += $tempReal;
                    $tempReal *= $tempReal;
                    $periodTotal2 += $tempReal;
                }
                $meanValue1 = $periodTotal1 * $invPeriod;
                $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
                if ($variance < 0.000001 * ($periodTotal2 * $invPeriod)) {
                    $shift = $inReal[$today];
                    $periodTotal1 = 0.0;
                    $periodTotal2 = 0.0;
                    for ($j = $windowStart; $j <= $today; $j += 1) {
                        $tempReal = $inReal[$j] - $shift;
                        $periodTotal1 += $tempReal;
                        $tempReal *= $tempReal;
                        $periodTotal2 += $tempReal;
                    }
                    $meanValue1 = $periodTotal1 * $invPeriod;
                    $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
                }
                $peakTotal2 = $periodTotal2;
                if ($variance < 0.000000000001 * ($periodTotal2 * $invPeriod)) {
                    $variance = 0.0;
                }
                $tempReal = $inReal[$windowStart] - $shift;
                $periodTotal1 -= $tempReal;
                $tempReal *= $tempReal;
                $periodTotal2 -= $tempReal;
            }
            $sigma = sqrt($variance);
            $delta = $inReal[$today] - $inReal[$today - 1];
            $upValue = 0.0;
            $dnValue = 0.0;
            if ($delta > 0.0) {
                $upValue = $sigma;
            } elseif ($delta < 0.0) {
                $dnValue = $sigma;
            }
            $prevUp = static::fma($wBeta, $prevUp, $wAlpha * $upValue);
            $prevDn = static::fma($wBeta, $prevDn, $wAlpha * $dnValue);
            $total = $prevUp + $prevDn;
            $outReal[$outIdx++] = ($total == 0.0) ? 50.0 : 100.0 * ($prevUp / $total);
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Relative Volatility Index, refined high/low form (TA-Lib RVIR).
     */
    public static function rvir(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int $optInStdDevPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $tempBegIdx = 0;
        $tempNbElement = 0;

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
        if ((int) $optInStdDevPeriod == (
            PHP_INT_MIN
        )) {
            $optInStdDevPeriod = 10;
        }
        elseif ((int) $optInStdDevPeriod < 2 || (int) $optInStdDevPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::rvirLookback($optInTimePeriod, $optInStdDevPeriod);

        if ($lookbackTotal > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $tempHigh = [];

        $retCode = CTrader_Module_VolatilityIndicators::rvi($startIdx, $endIdx, $inHigh, $optInTimePeriod, $optInStdDevPeriod, $tempBegIdx, $tempNbElement, $tempHigh);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_VolatilityIndicators::rvi($startIdx, $endIdx, $inLow, $optInTimePeriod, $optInStdDevPeriod, $outBegIdx, $outNBElement, $outReal);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }

        for ($i = 0; $i < $outNBElement; $i += 1) {
            $outReal[$i] = 0.5 * ($tempHigh[$i] + $outReal[$i]);
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * True Range (TA-Lib TRANGE).
     */
    public static function trueRange(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($startIdx < 1) {
            $startIdx = 1;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        while ($today <= $endIdx) {

            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $greatest = $tempHT - $tempLT;

            $val2 = abs($tempCY - $tempHT);
            if ($val2 > $greatest) {
                $greatest = $val2;
            }
            $val3 = abs($tempCY - $tempLT);
            if ($val3 > $greatest) {
                $greatest = $val3;
            }
            $outReal[$outIdx++] = $greatest;
            $today += 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
