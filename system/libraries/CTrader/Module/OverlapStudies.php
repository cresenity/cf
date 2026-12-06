<?php

class CTrader_Module_OverlapStudies extends CTrader_ModuleAbstract {
    /**
     * @param float[] $inReal
     * @param float[] $outRealUpperBand
     * @param float[] $outRealMiddleBand
     * @param float[] $outRealLowerBand
     */
    public static function bbands(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInNbDevUp, float $optInNbDevDn, int $optInMAType, int &$outBegIdx, int &$outNBElement, array &$outRealUpperBand, array &$outRealMiddleBand, array &$outRealLowerBand): int {
        if ($retCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $retCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 5;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInNbDevUp == (-4e+37)) {
            $optInNbDevUp = 2.000000e+0;
        } elseif (($optInNbDevUp < -3.000000e+37) || ($optInNbDevUp > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInNbDevDn == (-4e+37)) {
            $optInNbDevDn = 2.000000e+0;
        } elseif (($optInNbDevDn < -3.000000e+37) || ($optInNbDevDn > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($inReal == $outRealUpperBand) {
            $tempBuffer1 = $outRealMiddleBand;
            $tempBuffer2 = $outRealLowerBand;
        } elseif ($inReal == $outRealLowerBand) {
            $tempBuffer1 = $outRealMiddleBand;
            $tempBuffer2 = $outRealUpperBand;
        } elseif ($inReal == $outRealMiddleBand) {
            $tempBuffer1 = $outRealLowerBand;
            $tempBuffer2 = $outRealUpperBand;
        } else {
            $tempBuffer1 = $outRealMiddleBand;
            $tempBuffer2 = $outRealUpperBand;
        }
        if (($tempBuffer1 == $inReal) || ($tempBuffer2 == $inReal)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $returnCode = self::movingAverage($startIdx, $endIdx, $inReal, $optInTimePeriod, $optInMAType, $outBegIdx, $outNBElement, $tempBuffer1);
        if (($returnCode != CTrader_ReturnCode::SUCCESS) || ((int) $outNBElement == 0)) {
            $outNBElement = 0;

            return $returnCode;
        }
        $shiftIdx = 0;
        if ($optInMAType == CTrader_Enum_MovingAverageType::SMA) {
            static::TA_INT_stddev_using_precalc_ma($inReal, $tempBuffer1, (int) $outBegIdx, (int) $outNBElement, $optInTimePeriod, $tempBuffer2);
        } else {
            $maBegIdx = (int) $outBegIdx;
            $returnCode = CTrader_Module_StatisticFunctions::stdDev((int) $outBegIdx, $endIdx, $inReal, $optInTimePeriod, 1.0, $outBegIdx, $outNBElement, $tempBuffer2);
            if ($returnCode != CTrader_ReturnCode::SUCCESS) {
                $outNBElement = 0;

                return $returnCode;
            }
            //MA berlookback lebih pendek dari STDDEV: sejajarkan ke awal STDDEV
            $shiftIdx = max(0, (int) $outBegIdx - $maBegIdx);
        }
        if ($shiftIdx > 0 || $tempBuffer1 != $outRealMiddleBand) {
            $outRealMiddleBand = \array_slice($tempBuffer1, $shiftIdx, $outNBElement);
        }
        if ($optInNbDevUp == $optInNbDevDn) {
            if ($optInNbDevUp == 1.0) {
                for ($i = 0; $i < (int) $outNBElement; $i++) {
                    $tempReal = $tempBuffer2[$i];
                    $tempReal2 = $outRealMiddleBand[$i];
                    $outRealUpperBand[$i] = $tempReal2 + $tempReal;
                    $outRealLowerBand[$i] = $tempReal2 - $tempReal;
                }
            } else {
                for ($i = 0; $i < (int) $outNBElement; $i++) {
                    $tempReal = $tempBuffer2[$i] * $optInNbDevUp;
                    $tempReal2 = $outRealMiddleBand[$i];
                    $outRealUpperBand[$i] = $tempReal2 + $tempReal;
                    $outRealLowerBand[$i] = $tempReal2 - $tempReal;
                }
            }
        } elseif ($optInNbDevUp == 1.0) {
            for ($i = 0; $i < (int) $outNBElement; $i++) {
                $tempReal = $tempBuffer2[$i];
                $tempReal2 = $outRealMiddleBand[$i];
                $outRealUpperBand[$i] = $tempReal2 + $tempReal;
                $outRealLowerBand[$i] = $tempReal2 - ($tempReal * $optInNbDevDn);
            }
        } elseif ($optInNbDevDn == 1.0) {
            for ($i = 0; $i < (int) $outNBElement; $i++) {
                $tempReal = $tempBuffer2[$i];
                $tempReal2 = $outRealMiddleBand[$i];
                $outRealLowerBand[$i] = $tempReal2 - $tempReal;
                $outRealUpperBand[$i] = $tempReal2 + ($tempReal * $optInNbDevUp);
            }
        } else {
            for ($i = 0; $i < (int) $outNBElement; $i++) {
                $tempReal = $tempBuffer2[$i];
                $tempReal2 = $outRealMiddleBand[$i];
                $outRealUpperBand[$i] = $tempReal2 + ($tempReal * $optInNbDevUp);
                $outRealLowerBand[$i] = $tempReal2 - ($tempReal * $optInNbDevDn);
            }
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function dema(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($retCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $retCode;
        }
        $firstEMABegIdx = 0;
        $firstEMANbElement = 0;
        $secondEMABegIdx = 0;
        $secondEMANbElement = 0;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod == 1) {
            return static::copyInput($startIdx, $endIdx, $inReal, CTrader_Module_Lookback::demaLookback(1), $outBegIdx, $outNBElement, $outReal);
        }
        $outNBElement = 0;
        $outBegIdx = 0;
        $lookbackEMA = CTrader_Module_Lookback::emaLookback($optInTimePeriod);
        $lookbackTotal = $lookbackEMA * 2;
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        if ($inReal == $outReal) {
            $firstEMA = $outReal;
        } else {
            $tempInt = $lookbackTotal + ($endIdx - $startIdx) + 1;
            $firstEMA = static::double($tempInt);
        }
        $k = ((double) 2.0 / ((double) ($optInTimePeriod + 1)));
        $returnCode = static::TA_INT_EMA(
            $startIdx - $lookbackEMA,
            $endIdx,
            $inReal,
            $optInTimePeriod,
            $k,
            $firstEMABegIdx,
            $firstEMANbElement,
            $firstEMA
        );
        if (($returnCode != CTrader_ReturnCode::SUCCESS) || ($firstEMANbElement == 0)) {
            return $returnCode;
        }
        $secondEMA = static::double($firstEMANbElement);
        $returnCode = static::TA_INT_EMA(
            0,
            $firstEMANbElement - 1,
            $firstEMA,
            $optInTimePeriod,
            $k,
            $secondEMABegIdx,
            $secondEMANbElement,
            $secondEMA
        );
        if (($returnCode != CTrader_ReturnCode::SUCCESS) || ($secondEMANbElement == 0)) {
            return $returnCode;
        }
        $firstEMAIdx = $secondEMABegIdx;
        $outIdx = 0;
        while ($outIdx < $secondEMANbElement) {
            $outReal[$outIdx] = (2.0 * $firstEMA[$firstEMAIdx++]) - $secondEMA[$outIdx];
            $outIdx++;
        }
        $outBegIdx = $firstEMABegIdx + $secondEMABegIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function ema(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod == 1) {
            return static::copyInput($startIdx, $endIdx, $inReal, CTrader_Module_Lookback::emaLookback(1), $outBegIdx, $outNBElement, $outReal);
        }

        return static::TA_INT_EMA(
            $startIdx,
            $endIdx,
            $inReal,
            $optInTimePeriod,
            ((double) 2.0 / ((double) ($optInTimePeriod + 1))),
            $outBegIdx,
            $outNBElement,
            $outReal
        );
    }

    public static function htTrendline(int $startIdx, int $endIdx, array $inReal, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $a = 0.0962;
        $b = 0.5769;
        $detrender_Odd = static::double(3);
        $detrender_Even = static::double(3);
        $Q1_Odd = static::double(3);
        $Q1_Even = static::double(3);
        $jI_Odd = static::double(3);
        $jI_Even = static::double(3);
        $jQ_Odd = static::double(3);
        $jQ_Even = static::double(3);
        $smoothPrice_Idx = 0;
        $maxIdx_smoothPricePrice = (50 - 1);
        {
            $smoothPrice = static::double($maxIdx_smoothPricePrice + 1);
        }
        $iTrend1 = $iTrend2 = $iTrend3 = 0.0;
        $tempReal = atan(1);
        $rad2Deg = 45.0 / $tempReal;
        $lookbackTotal = 63 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HT_TREND_LINE]);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $trailingWMAIdx = $startIdx - $lookbackTotal;
        $today = $trailingWMAIdx;
        $tempReal = $inReal[$today++];
        $periodWMASub = $tempReal;
        $periodWMASum = $tempReal;
        $tempReal = $inReal[$today++];
        $periodWMASub += $tempReal;
        $periodWMASum += $tempReal * 2.0;
        $tempReal = $inReal[$today++];
        $periodWMASub += $tempReal;
        $periodWMASum += $tempReal * 3.0;
        $trailingWMAValue = 0.0;
        $i = 34;
        do {
            $tempReal = $inReal[$today++];
            {
                $periodWMASub += $tempReal;
                $periodWMASub -= $trailingWMAValue;
                $periodWMASum += $tempReal * 4.0;
                $trailingWMAValue = $inReal[$trailingWMAIdx++];
                $smoothedValue = $periodWMASum * 0.1;
                $periodWMASum -= $periodWMASub;
            }
        } while (--$i != 0);
        $hilbertIdx = 0;
        {
            $detrender_Odd[0] = 0.0;
            $detrender_Odd[1] = 0.0;
            $detrender_Odd[2] = 0.0;
            $detrender_Even[0] = 0.0;
            $detrender_Even[1] = 0.0;
            $detrender_Even[2] = 0.0;
            $detrender = 0.0;
            $prev_detrender_Odd = 0.0;
            $prev_detrender_Even = 0.0;
            $prev_detrender_input_Odd = 0.0;
            $prev_detrender_input_Even = 0.0;
        }
        {
            $Q1_Odd[0] = 0.0;
            $Q1_Odd[1] = 0.0;
            $Q1_Odd[2] = 0.0;
            $Q1_Even[0] = 0.0;
            $Q1_Even[1] = 0.0;
            $Q1_Even[2] = 0.0;
            $Q1 = 0.0;
            $prev_Q1_Odd = 0.0;
            $prev_Q1_Even = 0.0;
            $prev_Q1_input_Odd = 0.0;
            $prev_Q1_input_Even = 0.0;
        }
        {
            $jI_Odd[0] = 0.0;
            $jI_Odd[1] = 0.0;
            $jI_Odd[2] = 0.0;
            $jI_Even[0] = 0.0;
            $jI_Even[1] = 0.0;
            $jI_Even[2] = 0.0;
            $jI = 0.0;
            $prev_jI_Odd = 0.0;
            $prev_jI_Even = 0.0;
            $prev_jI_input_Odd = 0.0;
            $prev_jI_input_Even = 0.0;
        }
        {
            $jQ_Odd[0] = 0.0;
            $jQ_Odd[1] = 0.0;
            $jQ_Odd[2] = 0.0;
            $jQ_Even[0] = 0.0;
            $jQ_Even[1] = 0.0;
            $jQ_Even[2] = 0.0;
            $jQ = 0.0;
            $prev_jQ_Odd = 0.0;
            $prev_jQ_Even = 0.0;
            $prev_jQ_input_Odd = 0.0;
            $prev_jQ_input_Even = 0.0;
        }
        $period = 0.0;
        $outIdx = 0;
        $prevI2 = $prevQ2 = 0.0;
        $Re = $Im = 0.0;
        $I1ForOddPrev3 = $I1ForEvenPrev3 = 0.0;
        $I1ForOddPrev2 = $I1ForEvenPrev2 = 0.0;
        $smoothPeriod = 0.0;
        for ($i = 0; $i < 50; $i++) {
            $smoothPrice[$i] = 0.0;
        }
        while ($today <= $endIdx) {
            $adjustedPrevPeriod = (0.075 * $period) + 0.54;
            $todayValue = $inReal[$today];
            {
                $periodWMASub += $todayValue;
                $periodWMASub -= $trailingWMAValue;
                $periodWMASum += $todayValue * 4.0;
                $trailingWMAValue = $inReal[$trailingWMAIdx++];
                $smoothedValue = $periodWMASum * 0.1;
                $periodWMASum -= $periodWMASub;
            }
            $smoothPrice[$smoothPrice_Idx] = $smoothedValue;
            if (($today % 2) == 0) {
                {
                    $hilbertTempReal = $a * $smoothedValue;
                    $detrender = -$detrender_Even[$hilbertIdx];
                    $detrender_Even[$hilbertIdx] = $hilbertTempReal;
                    $detrender += $hilbertTempReal;
                    $detrender -= $prev_detrender_Even;
                    $prev_detrender_Even = $b * $prev_detrender_input_Even;
                    $detrender += $prev_detrender_Even;
                    $prev_detrender_input_Even = $smoothedValue;
                    $detrender *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $detrender;
                    $Q1 = -$Q1_Even[$hilbertIdx];
                    $Q1_Even[$hilbertIdx] = $hilbertTempReal;
                    $Q1 += $hilbertTempReal;
                    $Q1 -= $prev_Q1_Even;
                    $prev_Q1_Even = $b * $prev_Q1_input_Even;
                    $Q1 += $prev_Q1_Even;
                    $prev_Q1_input_Even = $detrender;
                    $Q1 *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $I1ForEvenPrev3;
                    $jI = -$jI_Even[$hilbertIdx];
                    $jI_Even[$hilbertIdx] = $hilbertTempReal;
                    $jI += $hilbertTempReal;
                    $jI -= $prev_jI_Even;
                    $prev_jI_Even = $b * $prev_jI_input_Even;
                    $jI += $prev_jI_Even;
                    $prev_jI_input_Even = $I1ForEvenPrev3;
                    $jI *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $Q1;
                    $jQ = -$jQ_Even[$hilbertIdx];
                    $jQ_Even[$hilbertIdx] = $hilbertTempReal;
                    $jQ += $hilbertTempReal;
                    $jQ -= $prev_jQ_Even;
                    $prev_jQ_Even = $b * $prev_jQ_input_Even;
                    $jQ += $prev_jQ_Even;
                    $prev_jQ_input_Even = $Q1;
                    $jQ *= $adjustedPrevPeriod;
                }
                if (++$hilbertIdx == 3) {
                    $hilbertIdx = 0;
                }
                $Q2 = (0.2 * ($Q1 + $jI)) + (0.8 * $prevQ2);
                $I2 = (0.2 * ($I1ForEvenPrev3 - $jQ)) + (0.8 * $prevI2);
                $I1ForOddPrev3 = $I1ForOddPrev2;
                $I1ForOddPrev2 = $detrender;
            } else {
                {
                    $hilbertTempReal = $a * $smoothedValue;
                    $detrender = -$detrender_Odd[$hilbertIdx];
                    $detrender_Odd[$hilbertIdx] = $hilbertTempReal;
                    $detrender += $hilbertTempReal;
                    $detrender -= $prev_detrender_Odd;
                    $prev_detrender_Odd = $b * $prev_detrender_input_Odd;
                    $detrender += $prev_detrender_Odd;
                    $prev_detrender_input_Odd = $smoothedValue;
                    $detrender *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $detrender;
                    $Q1 = -$Q1_Odd[$hilbertIdx];
                    $Q1_Odd[$hilbertIdx] = $hilbertTempReal;
                    $Q1 += $hilbertTempReal;
                    $Q1 -= $prev_Q1_Odd;
                    $prev_Q1_Odd = $b * $prev_Q1_input_Odd;
                    $Q1 += $prev_Q1_Odd;
                    $prev_Q1_input_Odd = $detrender;
                    $Q1 *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $I1ForOddPrev3;
                    $jI = -$jI_Odd[$hilbertIdx];
                    $jI_Odd[$hilbertIdx] = $hilbertTempReal;
                    $jI += $hilbertTempReal;
                    $jI -= $prev_jI_Odd;
                    $prev_jI_Odd = $b * $prev_jI_input_Odd;
                    $jI += $prev_jI_Odd;
                    $prev_jI_input_Odd = $I1ForOddPrev3;
                    $jI *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $Q1;
                    $jQ = -$jQ_Odd[$hilbertIdx];
                    $jQ_Odd[$hilbertIdx] = $hilbertTempReal;
                    $jQ += $hilbertTempReal;
                    $jQ -= $prev_jQ_Odd;
                    $prev_jQ_Odd = $b * $prev_jQ_input_Odd;
                    $jQ += $prev_jQ_Odd;
                    $prev_jQ_input_Odd = $Q1;
                    $jQ *= $adjustedPrevPeriod;
                }
                $Q2 = (0.2 * ($Q1 + $jI)) + (0.8 * $prevQ2);
                $I2 = (0.2 * ($I1ForOddPrev3 - $jQ)) + (0.8 * $prevI2);
                $I1ForEvenPrev3 = $I1ForEvenPrev2;
                $I1ForEvenPrev2 = $detrender;
            }
            $Re = (0.2 * (($I2 * $prevI2) + ($Q2 * $prevQ2))) + (0.8 * $Re);
            $Im = (0.2 * (($I2 * $prevQ2) - ($Q2 * $prevI2))) + (0.8 * $Im);
            $prevQ2 = $Q2;
            $prevI2 = $I2;
            $tempReal = $period;
            if (($Im != 0.0) && ($Re != 0.0)) {
                $period = 360.0 / (atan($Im / $Re) * $rad2Deg);
            }
            $tempReal2 = 1.5 * $tempReal;
            if ($period > $tempReal2) {
                $period = $tempReal2;
            }
            $tempReal2 = 0.67 * $tempReal;
            if ($period < $tempReal2) {
                $period = $tempReal2;
            }
            if ($period < 6) {
                $period = 6;
            } elseif ($period > 50) {
                $period = 50;
            }
            $period = (0.2 * $period) + (0.8 * $tempReal);
            $smoothPeriod = (0.33 * $period) + (0.67 * $smoothPeriod);
            $DCPeriod = $smoothPeriod + 0.5;
            $DCPeriodInt = (int) $DCPeriod;
            $idxothPricePrice = $today;
            $tempReal = 0.0;
            for ($i = 0; $i < $DCPeriodInt; $i++) {
                $tempReal += $inReal[$idxothPricePrice--];
            }
            if ($DCPeriodInt > 0) {
                $tempReal = $tempReal / (double) $DCPeriodInt;
            }
            $tempReal2 = (4.0 * $tempReal + 3.0 * $iTrend1 + 2.0 * $iTrend2 + $iTrend3) / 10.0;
            $iTrend3 = $iTrend2;
            $iTrend2 = $iTrend1;
            $iTrend1 = $tempReal;
            if ($today >= $startIdx) {
                $outReal[$outIdx++] = $tempReal2;
            }
            {
                $smoothPrice_Idx++;
                if ($smoothPrice_Idx > $maxIdx_smoothPricePrice) {
                    $smoothPrice_Idx = 0;
                }
            }
            $today++;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function kama(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $constMax = 2.0 / (30.0 + 1.0);
        $constDiff = 2.0 / (2.0 + 1.0) - $constMax;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod == 1) {
            return static::copyInput($startIdx, $endIdx, $inReal, CTrader_Module_Lookback::kamaLookback(1), $outBegIdx, $outNBElement, $outReal);
        }
        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::KAMA]);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $sumROC1 = 0.0;
        $today = $startIdx - $lookbackTotal;
        $trailingIdx = $today;
        $i = $optInTimePeriod;
        while ($i-- > 0) {
            $tempReal = $inReal[$today++];
            $tempReal -= $inReal[$today];
            $sumROC1 += abs($tempReal);
        }
        $prevKAMA = $inReal[$today - 1];
        $tempReal = $inReal[$today];
        $tempReal2 = $inReal[$trailingIdx++];
        $periodROC = $tempReal - $tempReal2;
        $trailingValue = $tempReal2;
        if (($sumROC1 <= 0.0) || ($sumROC1 <= $periodROC)) {
            $tempReal = 1.0;
        } else {
            $tempReal = abs($periodROC / $sumROC1);
        }
        $tempReal = ($tempReal * $constDiff) + $constMax;
        $tempReal *= $tempReal;
        $prevKAMA = (($inReal[$today++] - $prevKAMA) * $tempReal) + $prevKAMA;
        while ($today <= $startIdx) {
            $tempReal = $inReal[$today];
            $tempReal2 = $inReal[$trailingIdx++];
            $periodROC = $tempReal - $tempReal2;
            $sumROC1 -= abs($trailingValue - $tempReal2);
            $sumROC1 += abs($tempReal - $inReal[$today - 1]);
            $trailingValue = $tempReal2;
            if (($sumROC1 <= 0.0) || ($sumROC1 <= $periodROC)) {
                $tempReal = 1.0;
            } else {
                $tempReal = abs($periodROC / $sumROC1);
            }
            $tempReal = ($tempReal * $constDiff) + $constMax;
            $tempReal *= $tempReal;
            $prevKAMA = (($inReal[$today++] - $prevKAMA) * $tempReal) + $prevKAMA;
        }
        $outReal[0] = $prevKAMA;
        $outIdx = 1;
        $outBegIdx = $today - 1;
        while ($today <= $endIdx) {
            $tempReal = $inReal[$today];
            $tempReal2 = $inReal[$trailingIdx++];
            $periodROC = $tempReal - $tempReal2;
            $sumROC1 -= abs($trailingValue - $tempReal2);
            $sumROC1 += abs($tempReal - $inReal[$today - 1]);
            $trailingValue = $tempReal2;
            if (($sumROC1 <= 0.0) || ($sumROC1 <= $periodROC)) {
                $tempReal = 1.0;
            } else {
                $tempReal = abs($periodROC / $sumROC1);
            }
            $tempReal = ($tempReal * $constDiff) + $constMax;
            $tempReal *= $tempReal;
            $prevKAMA = (($inReal[$today++] - $prevKAMA) * $tempReal) + $prevKAMA;
            $outReal[$outIdx++] = $prevKAMA;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function movingAverage(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int $optInMAType, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = CTrader_Enum_MovingAverageType::SMA;
        }
        if ($optInTimePeriod == 1 || $optInMAType == CTrader_Enum_MovingAverageType::DISABLED) {
            $nbElement = $endIdx - $startIdx + 1;
            $outNBElement = $nbElement;
            for ($todayIdx = $startIdx, $outIdx = 0; $outIdx < $nbElement; $outIdx++, $todayIdx++) {
                $outReal[$outIdx] = $inReal[$todayIdx];
            }
            $outBegIdx = $startIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        switch ($optInMAType) {
            case CTrader_Enum_MovingAverageType::SMA:
                $returnCode = self::sma(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $optInTimePeriod,
                    $outBegIdx,
                    $outNBElement,
                    $outReal
                );

                break;
            case CTrader_Enum_MovingAverageType::EMA:
                $returnCode = self::ema(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $optInTimePeriod,
                    $outBegIdx,
                    $outNBElement,
                    $outReal
                );

                break;
            case CTrader_Enum_MovingAverageType::WMA:
                $returnCode = self::wma(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $optInTimePeriod,
                    $outBegIdx,
                    $outNBElement,
                    $outReal
                );

                break;
            case CTrader_Enum_MovingAverageType::DEMA:
                $returnCode = self::dema(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $optInTimePeriod,
                    $outBegIdx,
                    $outNBElement,
                    $outReal
                );

                break;
            case CTrader_Enum_MovingAverageType::TEMA:
                $returnCode = self::tema(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $optInTimePeriod,
                    $outBegIdx,
                    $outNBElement,
                    $outReal
                );

                break;
            case CTrader_Enum_MovingAverageType::TRIMA:
                $returnCode = self::trima(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $optInTimePeriod,
                    $outBegIdx,
                    $outNBElement,
                    $outReal
                );

                break;
            case CTrader_Enum_MovingAverageType::KAMA:
                $returnCode = self::kama(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $optInTimePeriod,
                    $outBegIdx,
                    $outNBElement,
                    $outReal
                );

                break;
            case CTrader_Enum_MovingAverageType::MAMA:
                $dummyBuffer = static::double(($endIdx - $startIdx + 1));
                $returnCode = self::mama(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    0.5,
                    0.05,
                    $outBegIdx,
                    $outNBElement,
                    $outReal,
                    $dummyBuffer
                );

                break;
            case CTrader_Enum_MovingAverageType::T3:
                $returnCode = self::t3(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $optInTimePeriod,
                    0.7,
                    $outBegIdx,
                    $outNBElement,
                    $outReal
                );

                break;
            case CTrader_Enum_MovingAverageType::HMA:
                $returnCode = self::hma($startIdx, $endIdx, $inReal, $optInTimePeriod, $outBegIdx, $outNBElement, $outReal);

                break;
            case CTrader_Enum_MovingAverageType::ZLEMA:
                $returnCode = self::zlema($startIdx, $endIdx, $inReal, $optInTimePeriod, $outBegIdx, $outNBElement, $outReal);

                break;
            case CTrader_Enum_MovingAverageType::RMA:
                $returnCode = self::rma($startIdx, $endIdx, $inReal, $optInTimePeriod, $outBegIdx, $outNBElement, $outReal);

                break;
            case CTrader_Enum_MovingAverageType::VIDYA:
                $returnCode = self::vidya($startIdx, $endIdx, $inReal, $optInTimePeriod, intdiv(3 * $optInTimePeriod + 2, 4), $outBegIdx, $outNBElement, $outReal);

                break;
            case CTrader_Enum_MovingAverageType::ALMA:
                $returnCode = self::alma($startIdx, $endIdx, $inReal, $optInTimePeriod, 6.0, 0.85, $outBegIdx, $outNBElement, $outReal);

                break;
            default:
                $returnCode = CTrader_ReturnCode::BAD_PARAM;

                break;
        }

        return $returnCode;
    }

    public static function mama(int $startIdx, int $endIdx, array $inReal, float $optInFastLimit, float $optInSlowLimit, int &$outBegIdx, int &$outNBElement, array &$outMAMA, array &$outFAMA): int {
        $a = 0.0962;
        $b = 0.5769;
        $detrender_Odd = static::double(3);
        $detrender_Even = static::double(3);
        $Q1_Odd = static::double(3);
        $Q1_Even = static::double(3);
        $jI_Odd = static::double(3);
        $jI_Even = static::double(3);
        $jQ_Odd = static::double(3);
        $jQ_Even = static::double(3);
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ($optInFastLimit == (-4e+37)) {
            $optInFastLimit = 5.000000e-1;
        } elseif (($optInFastLimit < 1.000000e-2) || ($optInFastLimit > 9.900000e-1)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInSlowLimit == (-4e+37)) {
            $optInSlowLimit = 5.000000e-2;
        } elseif (($optInSlowLimit < 1.000000e-2) || ($optInSlowLimit > 9.900000e-1)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $rad2Deg = 180.0 / (4.0 * atan(1));
        $lookbackTotal = 32 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MAMA]);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $trailingWMAIdx = $startIdx - $lookbackTotal;
        $today = $trailingWMAIdx;
        $tempReal = $inReal[$today++];
        $periodWMASub = $tempReal;
        $periodWMASum = $tempReal;
        $tempReal = $inReal[$today++];
        $periodWMASub += $tempReal;
        $periodWMASum += $tempReal * 2.0;
        $tempReal = $inReal[$today++];
        $periodWMASub += $tempReal;
        $periodWMASum += $tempReal * 3.0;
        $trailingWMAValue = 0.0;
        $i = 9;
        do {
            $tempReal = $inReal[$today++];
            {
                $periodWMASub += $tempReal;
                $periodWMASub -= $trailingWMAValue;
                $periodWMASum += $tempReal * 4.0;
                $trailingWMAValue = $inReal[$trailingWMAIdx++];
                $smoothedValue = $periodWMASum * 0.1;
                $periodWMASum -= $periodWMASub;
            }
        } while (--$i != 0);
        $hilbertIdx = 0;
        {
            $detrender_Odd[0] = 0.0;
            $detrender_Odd[1] = 0.0;
            $detrender_Odd[2] = 0.0;
            $detrender_Even[0] = 0.0;
            $detrender_Even[1] = 0.0;
            $detrender_Even[2] = 0.0;
            $detrender = 0.0;
            $prev_detrender_Odd = 0.0;
            $prev_detrender_Even = 0.0;
            $prev_detrender_input_Odd = 0.0;
            $prev_detrender_input_Even = 0.0;
        }
        {
            $Q1_Odd[0] = 0.0;
            $Q1_Odd[1] = 0.0;
            $Q1_Odd[2] = 0.0;
            $Q1_Even[0] = 0.0;
            $Q1_Even[1] = 0.0;
            $Q1_Even[2] = 0.0;
            $Q1 = 0.0;
            $prev_Q1_Odd = 0.0;
            $prev_Q1_Even = 0.0;
            $prev_Q1_input_Odd = 0.0;
            $prev_Q1_input_Even = 0.0;
        }
        {
            $jI_Odd[0] = 0.0;
            $jI_Odd[1] = 0.0;
            $jI_Odd[2] = 0.0;
            $jI_Even[0] = 0.0;
            $jI_Even[1] = 0.0;
            $jI_Even[2] = 0.0;
            $jI = 0.0;
            $prev_jI_Odd = 0.0;
            $prev_jI_Even = 0.0;
            $prev_jI_input_Odd = 0.0;
            $prev_jI_input_Even = 0.0;
        }
        {
            $jQ_Odd[0] = 0.0;
            $jQ_Odd[1] = 0.0;
            $jQ_Odd[2] = 0.0;
            $jQ_Even[0] = 0.0;
            $jQ_Even[1] = 0.0;
            $jQ_Even[2] = 0.0;
            $jQ = 0.0;
            $prev_jQ_Odd = 0.0;
            $prev_jQ_Even = 0.0;
            $prev_jQ_input_Odd = 0.0;
            $prev_jQ_input_Even = 0.0;
        }
        $period = 0.0;
        $outIdx = 0;
        $prevI2 = $prevQ2 = 0.0;
        $Re = $Im = 0.0;
        $mama = $fama = 0.0;
        $I1ForOddPrev3 = $I1ForEvenPrev3 = 0.0;
        $I1ForOddPrev2 = $I1ForEvenPrev2 = 0.0;
        $prevPhase = 0.0;
        while ($today <= $endIdx) {
            $adjustedPrevPeriod = (0.075 * $period) + 0.54;
            $todayValue = $inReal[$today];
            {
                $periodWMASub += $todayValue;
                $periodWMASub -= $trailingWMAValue;
                $periodWMASum += $todayValue * 4.0;
                $trailingWMAValue = $inReal[$trailingWMAIdx++];
                $smoothedValue = $periodWMASum * 0.1;
                $periodWMASum -= $periodWMASub;
            }
            if (($today % 2) == 0) {
                {
                    $hilbertTempReal = $a * $smoothedValue;
                    $detrender = -$detrender_Even[$hilbertIdx];
                    $detrender_Even[$hilbertIdx] = $hilbertTempReal;
                    $detrender += $hilbertTempReal;
                    $detrender -= $prev_detrender_Even;
                    $prev_detrender_Even = $b * $prev_detrender_input_Even;
                    $detrender += $prev_detrender_Even;
                    $prev_detrender_input_Even = $smoothedValue;
                    $detrender *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $detrender;
                    $Q1 = -$Q1_Even[$hilbertIdx];
                    $Q1_Even[$hilbertIdx] = $hilbertTempReal;
                    $Q1 += $hilbertTempReal;
                    $Q1 -= $prev_Q1_Even;
                    $prev_Q1_Even = $b * $prev_Q1_input_Even;
                    $Q1 += $prev_Q1_Even;
                    $prev_Q1_input_Even = $detrender;
                    $Q1 *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $I1ForEvenPrev3;
                    $jI = -$jI_Even[$hilbertIdx];
                    $jI_Even[$hilbertIdx] = $hilbertTempReal;
                    $jI += $hilbertTempReal;
                    $jI -= $prev_jI_Even;
                    $prev_jI_Even = $b * $prev_jI_input_Even;
                    $jI += $prev_jI_Even;
                    $prev_jI_input_Even = $I1ForEvenPrev3;
                    $jI *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $Q1;
                    $jQ = -$jQ_Even[$hilbertIdx];
                    $jQ_Even[$hilbertIdx] = $hilbertTempReal;
                    $jQ += $hilbertTempReal;
                    $jQ -= $prev_jQ_Even;
                    $prev_jQ_Even = $b * $prev_jQ_input_Even;
                    $jQ += $prev_jQ_Even;
                    $prev_jQ_input_Even = $Q1;
                    $jQ *= $adjustedPrevPeriod;
                }
                if (++$hilbertIdx == 3) {
                    $hilbertIdx = 0;
                }
                $Q2 = (0.2 * ($Q1 + $jI)) + (0.8 * $prevQ2);
                $I2 = (0.2 * ($I1ForEvenPrev3 - $jQ)) + (0.8 * $prevI2);
                $I1ForOddPrev3 = $I1ForOddPrev2;
                $I1ForOddPrev2 = $detrender;
                if ($I1ForEvenPrev3 != 0.0) {
                    $tempReal2 = (atan($Q1 / $I1ForEvenPrev3) * $rad2Deg);
                } else {
                    $tempReal2 = 0.0;
                }
            } else {
                {
                    $hilbertTempReal = $a * $smoothedValue;
                    $detrender = -$detrender_Odd[$hilbertIdx];
                    $detrender_Odd[$hilbertIdx] = $hilbertTempReal;
                    $detrender += $hilbertTempReal;
                    $detrender -= $prev_detrender_Odd;
                    $prev_detrender_Odd = $b * $prev_detrender_input_Odd;
                    $detrender += $prev_detrender_Odd;
                    $prev_detrender_input_Odd = $smoothedValue;
                    $detrender *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $detrender;
                    $Q1 = -$Q1_Odd[$hilbertIdx];
                    $Q1_Odd[$hilbertIdx] = $hilbertTempReal;
                    $Q1 += $hilbertTempReal;
                    $Q1 -= $prev_Q1_Odd;
                    $prev_Q1_Odd = $b * $prev_Q1_input_Odd;
                    $Q1 += $prev_Q1_Odd;
                    $prev_Q1_input_Odd = $detrender;
                    $Q1 *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $I1ForOddPrev3;
                    $jI = -$jI_Odd[$hilbertIdx];
                    $jI_Odd[$hilbertIdx] = $hilbertTempReal;
                    $jI += $hilbertTempReal;
                    $jI -= $prev_jI_Odd;
                    $prev_jI_Odd = $b * $prev_jI_input_Odd;
                    $jI += $prev_jI_Odd;
                    $prev_jI_input_Odd = $I1ForOddPrev3;
                    $jI *= $adjustedPrevPeriod;
                }
                {
                    $hilbertTempReal = $a * $Q1;
                    $jQ = -$jQ_Odd[$hilbertIdx];
                    $jQ_Odd[$hilbertIdx] = $hilbertTempReal;
                    $jQ += $hilbertTempReal;
                    $jQ -= $prev_jQ_Odd;
                    $prev_jQ_Odd = $b * $prev_jQ_input_Odd;
                    $jQ += $prev_jQ_Odd;
                    $prev_jQ_input_Odd = $Q1;
                    $jQ *= $adjustedPrevPeriod;
                }
                $Q2 = (0.2 * ($Q1 + $jI)) + (0.8 * $prevQ2);
                $I2 = (0.2 * ($I1ForOddPrev3 - $jQ)) + (0.8 * $prevI2);
                $I1ForEvenPrev3 = $I1ForEvenPrev2;
                $I1ForEvenPrev2 = $detrender;
                if ($I1ForOddPrev3 != 0.0) {
                    $tempReal2 = (atan($Q1 / $I1ForOddPrev3) * $rad2Deg);
                } else {
                    $tempReal2 = 0.0;
                }
            }
            $tempReal = $prevPhase - $tempReal2;
            $prevPhase = $tempReal2;
            if ($tempReal < 1.0) {
                $tempReal = 1.0;
            }
            if ($tempReal > 1.0) {
                $tempReal = $optInFastLimit / $tempReal;
                if ($tempReal < $optInSlowLimit) {
                    $tempReal = $optInSlowLimit;
                }
            } else {
                $tempReal = $optInFastLimit;
            }
            $mama = ($tempReal * $todayValue) + ((1 - $tempReal) * $mama);
            $tempReal *= 0.5;
            $fama = ($tempReal * $mama) + ((1 - $tempReal) * $fama);
            if ($today >= $startIdx) {
                $outMAMA[$outIdx] = $mama;
                $outFAMA[$outIdx++] = $fama;
            }
            $Re = (0.2 * (($I2 * $prevI2) + ($Q2 * $prevQ2))) + (0.8 * $Re);
            $Im = (0.2 * (($I2 * $prevQ2) - ($Q2 * $prevI2))) + (0.8 * $Im);
            $prevQ2 = $Q2;
            $prevI2 = $I2;
            $tempReal = $period;
            if (($Im != 0.0) && ($Re != 0.0)) {
                $period = 360.0 / (atan($Im / $Re) * $rad2Deg);
            }
            $tempReal2 = 1.5 * $tempReal;
            if ($period > $tempReal2) {
                $period = $tempReal2;
            }
            $tempReal2 = 0.67 * $tempReal;
            if ($period < $tempReal2) {
                $period = $tempReal2;
            }
            if ($period < 6) {
                $period = 6;
            } elseif ($period > 50) {
                $period = 50;
            }
            $period = (0.2 * $period) + (0.8 * $tempReal);
            $today++;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function movingAverageVariablePeriod(int $startIdx, int $endIdx, array $inReal, array &$inPeriods, int $optInMinPeriod, int $optInMaxPeriod, int $optInMAType, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $localBegIdx = 0;
        $localNbElement = 0;
        if ((int) $optInMinPeriod == (PHP_INT_MIN)) {
            $optInMinPeriod = 2;
        } elseif (((int) $optInMinPeriod < 2) || ((int) $optInMinPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMaxPeriod == (PHP_INT_MIN)) {
            $optInMaxPeriod = 30;
        } elseif (((int) $optInMaxPeriod < 2) || ((int) $optInMaxPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $lookbackTotal = CTrader_Module_Lookback::movingAverageLookback($optInMaxPeriod, $optInMAType);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($lookbackTotal > $startIdx) {
            $tempInt = $lookbackTotal;
        } else {
            $tempInt = $startIdx;
        }
        if ($tempInt > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outputSize = $endIdx - $tempInt + 1;
        $localOutputArray = \array_pad([], $outputSize, 0.);
        $localPeriodArray = \array_pad([], $outputSize, 0);
        for ($i = 0; $i < $outputSize; $i++) {
            $tempInt = (int) ($inPeriods[$startIdx + $i]);
            if ($tempInt < $optInMinPeriod) {
                $tempInt = $optInMinPeriod;
            } elseif ($tempInt > $optInMaxPeriod) {
                $tempInt = $optInMaxPeriod;
            }
            $localPeriodArray[$i] = $tempInt;
        }
        for ($i = 0; $i < $outputSize; $i++) {
            $curPeriod = $localPeriodArray[$i];
            if ($curPeriod != 0) {
                $returnCode = self::movingAverage(
                    $startIdx,
                    $endIdx,
                    $inReal,
                    $curPeriod,
                    $optInMAType,
                    $localBegIdx,
                    $localNbElement,
                    $localOutputArray
                );
                if ($returnCode != CTrader_ReturnCode::SUCCESS) {
                    $outBegIdx = 0;
                    $outNBElement = 0;

                    return $returnCode;
                }
                $outReal[$i] = $localOutputArray[$i];
                for ($j = $i + 1; $j < $outputSize; $j++) {
                    if ($localPeriodArray[$j] == $curPeriod) {
                        $localPeriodArray[$j] = 0;
                        $outReal[$j] = $localOutputArray[$j];
                    }
                }
            }
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outputSize;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function midPoint(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $nbInitialElementNeeded = ($optInTimePeriod - 1);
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
        while ($today <= $endIdx) {
            $lowest = $inReal[$trailingIdx++];
            $highest = $lowest;
            for ($i = $trailingIdx; $i <= $today; $i++) {
                $tmp = $inReal[$i];
                if ($tmp < $lowest) {
                    $lowest = $tmp;
                } elseif ($tmp > $highest) {
                    $highest = $tmp;
                }
            }
            $outReal[$outIdx++] = ($highest + $lowest) / 2.0;
            $today++;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function midPrice(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $nbInitialElementNeeded = ($optInTimePeriod - 1);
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
        while ($today <= $endIdx) {
            $lowest = $inLow[$trailingIdx];
            $highest = $inHigh[$trailingIdx];
            $trailingIdx++;
            for ($i = $trailingIdx; $i <= $today; $i++) {
                $tmp = $inLow[$i];
                if ($tmp < $lowest) {
                    $lowest = $tmp;
                }
                $tmp = $inHigh[$i];
                if ($tmp > $highest) {
                    $highest = $tmp;
                }
            }
            $outReal[$outIdx++] = ($highest + $lowest) / 2.0;
            $today++;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function sar(int $startIdx, int $endIdx, array $inHigh, array $inLow, float $optInAcceleration, float $optInMaximum, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $tempInt = 0;
        $ep_temp = static::double(1);
        if ($optInAcceleration == (-4e+37)) {
            $optInAcceleration = 2.000000e-2;
        } elseif (($optInAcceleration < 0.000000e+0) || ($optInAcceleration > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInMaximum == (-4e+37)) {
            $optInMaximum = 2.000000e-1;
        } elseif (($optInMaximum < 0.000000e+0) || ($optInMaximum > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < 1) {
            $startIdx = 1;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $af = $optInAcceleration;
        if ($af > $optInMaximum) {
            $af = $optInAcceleration = $optInMaximum;
        }
        $returnCode = CTrader_Module_MomentumIndicators::minusDM(
            $startIdx,
            $startIdx,
            $inHigh,
            $inLow,
            1,
            $tempInt,
            $tempInt,
            $ep_temp
        );
        if ($ep_temp[0] > 0) {
            $isLong = 0;
        } else {
            $isLong = 1;
        }
        if ($returnCode != CTrader_ReturnCode::SUCCESS) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return $returnCode;
        }
        $outBegIdx = $startIdx;
        $outIdx = 0;
        $todayIdx = $startIdx;
        $newHigh = $inHigh[$todayIdx - 1];
        $newLow = $inLow[$todayIdx - 1];
        if ($isLong == 1) {
            $ep = $inHigh[$todayIdx];
            $sar = $newLow;
        } else {
            $ep = $inLow[$todayIdx];
            $sar = $newHigh;
        }
        $newLow = $inLow[$todayIdx];
        $newHigh = $inHigh[$todayIdx];
        while ($todayIdx <= $endIdx) {
            $prevLow = $newLow;
            $prevHigh = $newHigh;
            $newLow = $inLow[$todayIdx];
            $newHigh = $inHigh[$todayIdx];
            $todayIdx++;
            if ($isLong == 1) {
                if ($newLow <= $sar) {
                    $isLong = 0;
                    $sar = $ep;
                    if ($sar < $prevHigh) {
                        $sar = $prevHigh;
                    }
                    if ($sar < $newHigh) {
                        $sar = $newHigh;
                    }
                    $outReal[$outIdx++] = $sar;
                    $af = $optInAcceleration;
                    $ep = $newLow;
                    $sar = $sar + $af * ($ep - $sar);
                    if ($sar < $prevHigh) {
                        $sar = $prevHigh;
                    }
                    if ($sar < $newHigh) {
                        $sar = $newHigh;
                    }
                } else {
                    $outReal[$outIdx++] = $sar;
                    if ($newHigh > $ep) {
                        $ep = $newHigh;
                        $af += $optInAcceleration;
                        if ($af > $optInMaximum) {
                            $af = $optInMaximum;
                        }
                    }
                    $sar = $sar + $af * ($ep - $sar);
                    if ($sar > $prevLow) {
                        $sar = $prevLow;
                    }
                    if ($sar > $newLow) {
                        $sar = $newLow;
                    }
                }
            } else {
                if ($newHigh >= $sar) {
                    $isLong = 1;
                    $sar = $ep;
                    if ($sar > $prevLow) {
                        $sar = $prevLow;
                    }
                    if ($sar > $newLow) {
                        $sar = $newLow;
                    }
                    $outReal[$outIdx++] = $sar;
                    $af = $optInAcceleration;
                    $ep = $newHigh;
                    $sar = $sar + $af * ($ep - $sar);
                    if ($sar > $prevLow) {
                        $sar = $prevLow;
                    }
                    if ($sar > $newLow) {
                        $sar = $newLow;
                    }
                } else {
                    $outReal[$outIdx++] = $sar;
                    if ($newLow < $ep) {
                        $ep = $newLow;
                        $af += $optInAcceleration;
                        if ($af > $optInMaximum) {
                            $af = $optInMaximum;
                        }
                    }
                    $sar = $sar + $af * ($ep - $sar);
                    if ($sar < $prevHigh) {
                        $sar = $prevHigh;
                    }
                    if ($sar < $newHigh) {
                        $sar = $newHigh;
                    }
                }
            }
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function sarExt(int $startIdx, int $endIdx, array $inHigh, array $inLow, float $optInStartValue, float $optInOffsetOnReverse, float $optInAccelerationInitLong, float $optInAccelerationLong, float $optInAccelerationMaxLong, float $optInAccelerationInitShort, float $optInAccelerationShort, float $optInAccelerationMaxShort, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $tempInt = 0;
        $ep_temp = static::double(1);
        if ($optInStartValue == (-4e+37)) {
            $optInStartValue = 0.000000e+0;
        } elseif (($optInStartValue < -3.000000e+37) || ($optInStartValue > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInOffsetOnReverse == (-4e+37)) {
            $optInOffsetOnReverse = 0.000000e+0;
        } elseif (($optInOffsetOnReverse < 0.000000e+0) || ($optInOffsetOnReverse > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInAccelerationInitLong == (-4e+37)) {
            $optInAccelerationInitLong = 2.000000e-2;
        } elseif (($optInAccelerationInitLong < 0.000000e+0) || ($optInAccelerationInitLong > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInAccelerationLong == (-4e+37)) {
            $optInAccelerationLong = 2.000000e-2;
        } elseif (($optInAccelerationLong < 0.000000e+0) || ($optInAccelerationLong > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInAccelerationMaxLong == (-4e+37)) {
            $optInAccelerationMaxLong = 2.000000e-1;
        } elseif (($optInAccelerationMaxLong < 0.000000e+0) || ($optInAccelerationMaxLong > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInAccelerationInitShort == (-4e+37)) {
            $optInAccelerationInitShort = 2.000000e-2;
        } elseif (($optInAccelerationInitShort < 0.000000e+0) || ($optInAccelerationInitShort > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInAccelerationShort == (-4e+37)) {
            $optInAccelerationShort = 2.000000e-2;
        } elseif (($optInAccelerationShort < 0.000000e+0) || ($optInAccelerationShort > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInAccelerationMaxShort == (-4e+37)) {
            $optInAccelerationMaxShort = 2.000000e-1;
        } elseif (($optInAccelerationMaxShort < 0.000000e+0) || ($optInAccelerationMaxShort > 3.000000e+37)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < 1) {
            $startIdx = 1;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $afLong = $optInAccelerationInitLong;
        $afShort = $optInAccelerationInitShort;
        if ($afLong > $optInAccelerationMaxLong) {
            $afLong = $optInAccelerationInitLong = $optInAccelerationMaxLong;
        }
        if ($optInAccelerationLong > $optInAccelerationMaxLong) {
            $optInAccelerationLong = $optInAccelerationMaxLong;
        }
        if ($afShort > $optInAccelerationMaxShort) {
            $afShort = $optInAccelerationInitShort = $optInAccelerationMaxShort;
        }
        if ($optInAccelerationShort > $optInAccelerationMaxShort) {
            $optInAccelerationShort = $optInAccelerationMaxShort;
        }
        if ($optInStartValue == 0) {
            $returnCode = CTrader_Module_MomentumIndicators::minusDM(
                $startIdx,
                $startIdx,
                $inHigh,
                $inLow,
                1,
                $tempInt,
                $tempInt,
                $ep_temp
            );
            if ($ep_temp[0] > 0) {
                $isLong = 0;
            } else {
                $isLong = 1;
            }
            if ($returnCode != CTrader_ReturnCode::SUCCESS) {
                $outBegIdx = 0;
                $outNBElement = 0;

                return $returnCode;
            }
        } elseif ($optInStartValue > 0) {
            $isLong = 1;
        } else {
            $isLong = 0;
        }
        $outBegIdx = $startIdx;
        $outIdx = 0;
        $todayIdx = $startIdx;
        $newHigh = $inHigh[$todayIdx - 1];
        $newLow = $inLow[$todayIdx - 1];
        if ($optInStartValue == 0) {
            if ($isLong == 1) {
                $ep = $inHigh[$todayIdx];
                $sar = $newLow;
            } else {
                $ep = $inLow[$todayIdx];
                $sar = $newHigh;
            }
        } elseif ($optInStartValue > 0) {
            $ep = $inHigh[$todayIdx];
            $sar = $optInStartValue;
        } else {
            $ep = $inLow[$todayIdx];
            $sar = abs($optInStartValue);
        }
        $newLow = $inLow[$todayIdx];
        $newHigh = $inHigh[$todayIdx];
        while ($todayIdx <= $endIdx) {
            $prevLow = $newLow;
            $prevHigh = $newHigh;
            $newLow = $inLow[$todayIdx];
            $newHigh = $inHigh[$todayIdx];
            $todayIdx++;
            if ($isLong == 1) {
                if ($newLow <= $sar) {
                    $isLong = 0;
                    $sar = $ep;
                    if ($sar < $prevHigh) {
                        $sar = $prevHigh;
                    }
                    if ($sar < $newHigh) {
                        $sar = $newHigh;
                    }
                    if ($optInOffsetOnReverse != 0.0) {
                        $sar += $sar * $optInOffsetOnReverse;
                    }
                    $outReal[$outIdx++] = -$sar;
                    $afShort = $optInAccelerationInitShort;
                    $ep = $newLow;
                    $sar = $sar + $afShort * ($ep - $sar);
                    if ($sar < $prevHigh) {
                        $sar = $prevHigh;
                    }
                    if ($sar < $newHigh) {
                        $sar = $newHigh;
                    }
                } else {
                    $outReal[$outIdx++] = $sar;
                    if ($newHigh > $ep) {
                        $ep = $newHigh;
                        $afLong += $optInAccelerationLong;
                        if ($afLong > $optInAccelerationMaxLong) {
                            $afLong = $optInAccelerationMaxLong;
                        }
                    }
                    $sar = $sar + $afLong * ($ep - $sar);
                    if ($sar > $prevLow) {
                        $sar = $prevLow;
                    }
                    if ($sar > $newLow) {
                        $sar = $newLow;
                    }
                }
            } else {
                if ($newHigh >= $sar) {
                    $isLong = 1;
                    $sar = $ep;
                    if ($sar > $prevLow) {
                        $sar = $prevLow;
                    }
                    if ($sar > $newLow) {
                        $sar = $newLow;
                    }
                    if ($optInOffsetOnReverse != 0.0) {
                        $sar -= $sar * $optInOffsetOnReverse;
                    }
                    $outReal[$outIdx++] = $sar;
                    $afLong = $optInAccelerationInitLong;
                    $ep = $newHigh;
                    $sar = $sar + $afLong * ($ep - $sar);
                    if ($sar > $prevLow) {
                        $sar = $prevLow;
                    }
                    if ($sar > $newLow) {
                        $sar = $newLow;
                    }
                } else {
                    $outReal[$outIdx++] = -$sar;
                    if ($newLow < $ep) {
                        $ep = $newLow;
                        $afShort += $optInAccelerationShort;
                        if ($afShort > $optInAccelerationMaxShort) {
                            $afShort = $optInAccelerationMaxShort;
                        }
                    }
                    $sar = $sar + $afShort * ($ep - $sar);
                    if ($sar < $prevHigh) {
                        $sar = $prevHigh;
                    }
                    if ($sar < $newHigh) {
                        $sar = $newHigh;
                    }
                }
            }
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function sma(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod == 1) {
            return static::copyInput($startIdx, $endIdx, $inReal, CTrader_Module_Lookback::smaLookback(1), $outBegIdx, $outNBElement, $outReal);
        }

        return static::TA_INT_SMA(
            $startIdx,
            $endIdx,
            $inReal,
            $optInTimePeriod,
            $outBegIdx,
            $outNBElement,
            $outReal
        );
    }

    public static function t3(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInVFactor, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 5;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInVFactor == (-4e+37)) {
            $optInVFactor = 7.000000e-1;
        } elseif (($optInVFactor < 0.000000e+0) || ($optInVFactor > 1.000000e+0)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod == 1) {
            return static::copyInput($startIdx, $endIdx, $inReal, CTrader_Module_Lookback::t3Lookback(1, $optInVFactor), $outBegIdx, $outNBElement, $outReal);
        }
        $lookbackTotal = 6 * ($optInTimePeriod - 1) + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::T3]);
        if ($startIdx <= $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outNBElement = 0;
            $outBegIdx = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $today = $startIdx - $lookbackTotal;
        $k = 2.0 / ($optInTimePeriod + 1.0);
        $one_minus_k = 1.0 - $k;
        $tempReal = $inReal[$today++];
        for ($i = $optInTimePeriod - 1; $i > 0; $i--) {
            $tempReal += $inReal[$today++];
        }
        $e1 = $tempReal / $optInTimePeriod;
        $tempReal = $e1;
        for ($i = $optInTimePeriod - 1; $i > 0; $i--) {
            $e1 = ($k * $inReal[$today++]) + ($one_minus_k * $e1);
            $tempReal += $e1;
        }
        $e2 = $tempReal / $optInTimePeriod;
        $tempReal = $e2;
        for ($i = $optInTimePeriod - 1; $i > 0; $i--) {
            $e1 = ($k * $inReal[$today++]) + ($one_minus_k * $e1);
            $e2 = ($k * $e1) + ($one_minus_k * $e2);
            $tempReal += $e2;
        }
        $e3 = $tempReal / $optInTimePeriod;
        $tempReal = $e3;
        for ($i = $optInTimePeriod - 1; $i > 0; $i--) {
            $e1 = ($k * $inReal[$today++]) + ($one_minus_k * $e1);
            $e2 = ($k * $e1) + ($one_minus_k * $e2);
            $e3 = ($k * $e2) + ($one_minus_k * $e3);
            $tempReal += $e3;
        }
        $e4 = $tempReal / $optInTimePeriod;
        $tempReal = $e4;
        for ($i = $optInTimePeriod - 1; $i > 0; $i--) {
            $e1 = ($k * $inReal[$today++]) + ($one_minus_k * $e1);
            $e2 = ($k * $e1) + ($one_minus_k * $e2);
            $e3 = ($k * $e2) + ($one_minus_k * $e3);
            $e4 = ($k * $e3) + ($one_minus_k * $e4);
            $tempReal += $e4;
        }
        $e5 = $tempReal / $optInTimePeriod;
        $tempReal = $e5;
        for ($i = $optInTimePeriod - 1; $i > 0; $i--) {
            $e1 = ($k * $inReal[$today++]) + ($one_minus_k * $e1);
            $e2 = ($k * $e1) + ($one_minus_k * $e2);
            $e3 = ($k * $e2) + ($one_minus_k * $e3);
            $e4 = ($k * $e3) + ($one_minus_k * $e4);
            $e5 = ($k * $e4) + ($one_minus_k * $e5);
            $tempReal += $e5;
        }
        $e6 = $tempReal / $optInTimePeriod;
        while ($today <= $startIdx) {
            $e1 = ($k * $inReal[$today++]) + ($one_minus_k * $e1);
            $e2 = ($k * $e1) + ($one_minus_k * $e2);
            $e3 = ($k * $e2) + ($one_minus_k * $e3);
            $e4 = ($k * $e3) + ($one_minus_k * $e4);
            $e5 = ($k * $e4) + ($one_minus_k * $e5);
            $e6 = ($k * $e5) + ($one_minus_k * $e6);
        }
        $tempReal = $optInVFactor * $optInVFactor;
        $c1 = -($tempReal * $optInVFactor);
        $c2 = 3.0 * ($tempReal - $c1);
        $c3 = -6.0 * $tempReal - 3.0 * ($optInVFactor - $c1);
        $c4 = 1.0 + 3.0 * $optInVFactor - $c1 + 3.0 * $tempReal;
        $outIdx = 0;
        $outReal[$outIdx++] = $c1 * $e6 + $c2 * $e5 + $c3 * $e4 + $c4 * $e3;
        while ($today <= $endIdx) {
            $e1 = ($k * $inReal[$today++]) + ($one_minus_k * $e1);
            $e2 = ($k * $e1) + ($one_minus_k * $e2);
            $e3 = ($k * $e2) + ($one_minus_k * $e3);
            $e4 = ($k * $e3) + ($one_minus_k * $e4);
            $e5 = ($k * $e4) + ($one_minus_k * $e5);
            $e6 = ($k * $e5) + ($one_minus_k * $e6);
            $outReal[$outIdx++] = $c1 * $e6 + $c2 * $e5 + $c3 * $e4 + $c4 * $e3;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function tema(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $firstEMABegIdx = 0;
        $firstEMANbElement = 0;
        $secondEMABegIdx = 0;
        $secondEMANbElement = 0;
        $thirdEMABegIdx = 0;
        $thirdEMANbElement = 0;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod == 1) {
            return static::copyInput($startIdx, $endIdx, $inReal, CTrader_Module_Lookback::temaLookback(1), $outBegIdx, $outNBElement, $outReal);
        }
        $outNBElement = 0;
        $outBegIdx = 0;
        $lookbackEMA = CTrader_Module_Lookback::emaLookback($optInTimePeriod);
        $lookbackTotal = $lookbackEMA * 3;
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $tempInt = $lookbackTotal + ($endIdx - $startIdx) + 1;
        $firstEMA = static::double($tempInt);
        $k = ((double) 2.0 / ((double) ($optInTimePeriod + 1)));
        $returnCode = static::TA_INT_EMA(
            $startIdx - ($lookbackEMA * 2),
            $endIdx,
            $inReal,
            $optInTimePeriod,
            $k,
            $firstEMABegIdx,
            $firstEMANbElement,
            $firstEMA
        );
        if (($returnCode != CTrader_ReturnCode::SUCCESS) || ($firstEMANbElement == 0)) {
            return $returnCode;
        }
        $secondEMA = static::double($firstEMANbElement);
        $returnCode = static::TA_INT_EMA(
            0,
            $firstEMANbElement - 1,
            $firstEMA,
            $optInTimePeriod,
            $k,
            $secondEMABegIdx,
            $secondEMANbElement,
            $secondEMA
        );
        if (($returnCode != CTrader_ReturnCode::SUCCESS) || ($secondEMANbElement == 0)) {
            return $returnCode;
        }
        $returnCode = static::TA_INT_EMA(
            0,
            $secondEMANbElement - 1,
            $secondEMA,
            $optInTimePeriod,
            $k,
            $thirdEMABegIdx,
            $thirdEMANbElement,
            $outReal
        );
        if (($returnCode != CTrader_ReturnCode::SUCCESS) || ($thirdEMANbElement == 0)) {
            return $returnCode;
        }
        $firstEMAIdx = $thirdEMABegIdx + $secondEMABegIdx;
        $secondEMAIdx = $thirdEMABegIdx;
        $outBegIdx = $firstEMAIdx + $firstEMABegIdx;
        $outIdx = 0;
        while ($outIdx < $thirdEMANbElement) {
            $outReal[$outIdx] += (3.0 * $firstEMA[$firstEMAIdx++]) - (3.0 * $secondEMA[$secondEMAIdx++]);
            $outIdx++;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function trima(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod == 1) {
            return static::copyInput($startIdx, $endIdx, $inReal, CTrader_Module_Lookback::trimaLookback(1), $outBegIdx, $outNBElement, $outReal);
        }
        $lookbackTotal = ($optInTimePeriod - 1);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        if (($optInTimePeriod % 2) == 1) {
            $i = ($optInTimePeriod >> 1);
            $factor = ($i + 1) * ($i + 1);
            $factor = 1.0 / $factor;
            $trailingIdx = $startIdx - $lookbackTotal;
            $middleIdx = $trailingIdx + $i;
            $todayIdx = $middleIdx + $i;
            $numerator = 0.0;
            $numeratorSub = 0.0;
            for ($i = $middleIdx; $i >= $trailingIdx; $i--) {
                $tempReal = $inReal[$i];
                $numeratorSub += $tempReal;
                $numerator += $numeratorSub;
            }
            $numeratorAdd = 0.0;
            $middleIdx++;
            for ($i = $middleIdx; $i <= $todayIdx; $i++) {
                $tempReal = $inReal[$i];
                $numeratorAdd += $tempReal;
                $numerator += $numeratorAdd;
            }
            $outIdx = 0;
            $tempReal = $inReal[$trailingIdx++];
            $outReal[$outIdx++] = $numerator * $factor;
            $todayIdx++;
            while ($todayIdx <= $endIdx) {
                $numerator -= $numeratorSub;
                $numeratorSub -= $tempReal;
                $tempReal = $inReal[$middleIdx++];
                $numeratorSub += $tempReal;
                $numerator += $numeratorAdd;
                $numeratorAdd -= $tempReal;
                $tempReal = $inReal[$todayIdx++];
                $numeratorAdd += $tempReal;
                $numerator += $tempReal;
                $tempReal = $inReal[$trailingIdx++];
                $outReal[$outIdx++] = $numerator * $factor;
            }
        } else {
            $i = ($optInTimePeriod >> 1);
            $factor = $i * ($i + 1);
            $factor = 1.0 / $factor;
            $trailingIdx = $startIdx - $lookbackTotal;
            $middleIdx = $trailingIdx + $i - 1;
            $todayIdx = $middleIdx + $i;
            $numerator = 0.0;
            $numeratorSub = 0.0;
            for ($i = $middleIdx; $i >= $trailingIdx; $i--) {
                $tempReal = $inReal[$i];
                $numeratorSub += $tempReal;
                $numerator += $numeratorSub;
            }
            $numeratorAdd = 0.0;
            $middleIdx++;
            for ($i = $middleIdx; $i <= $todayIdx; $i++) {
                $tempReal = $inReal[$i];
                $numeratorAdd += $tempReal;
                $numerator += $numeratorAdd;
            }
            $outIdx = 0;
            $tempReal = $inReal[$trailingIdx++];
            $outReal[$outIdx++] = $numerator * $factor;
            $todayIdx++;
            while ($todayIdx <= $endIdx) {
                $numerator -= $numeratorSub;
                $numeratorSub -= $tempReal;
                $tempReal = $inReal[$middleIdx++];
                $numeratorSub += $tempReal;
                $numeratorAdd -= $tempReal;
                $numerator += $numeratorAdd;
                $tempReal = $inReal[$todayIdx++];
                $numeratorAdd += $tempReal;
                $numerator += $tempReal;
                $tempReal = $inReal[$trailingIdx++];
                $outReal[$outIdx++] = $numerator * $factor;
            }
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function wma(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod == 1) {
            return static::copyInput($startIdx, $endIdx, $inReal, CTrader_Module_Lookback::wmaLookback(1), $outBegIdx, $outNBElement, $outReal);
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
        if ($optInTimePeriod == 1) {
            $outBegIdx = $startIdx;
            $outNBElement = $endIdx - $startIdx + 1;
            //System::arraycopy($inReal, $startIdx, $outReal, 0, (int)$outNBElement);
            $outReal = \array_slice($inReal, $startIdx, (int) $outNBElement);

            return CTrader_ReturnCode::SUCCESS;
        }
        $divider = ($optInTimePeriod * ($optInTimePeriod + 1)) >> 1;
        $outIdx = 0;
        $trailingIdx = $startIdx - $lookbackTotal;
        $periodSum = $periodSub = (double) 0.0;
        $inIdx = $trailingIdx;
        $i = 1;
        while ($inIdx < $startIdx) {
            $tempReal = $inReal[$inIdx++];
            $periodSub += $tempReal;
            $periodSum += $tempReal * $i;
            $i++;
        }
        //jumlah berjalan dibangun ulang berkala supaya galat pembulatan tidak menumpuk
        $barsSinceReseed = 8 * $optInTimePeriod;
        $trailingValue = 0.0;
        while ($inIdx <= $endIdx) {
            $tempReal = $inReal[$inIdx];
            $periodSub += $tempReal;
            $periodSub -= $trailingValue;
            $periodSum += $tempReal * $optInTimePeriod;
            $barsSinceReseed--;
            if ($barsSinceReseed <= 0) {
                $barsSinceReseed = 8 * $optInTimePeriod;
                $periodSub = 0.0;
                $periodSum = 0.0;
                $weight = 1;
                for ($j = $inIdx - $optInTimePeriod + 1; $j <= $inIdx; $j++) {
                    $periodSub += $inReal[$j];
                    $periodSum += $inReal[$j] * $weight;
                    $weight++;
                }
            }
            $trailingValue = $inReal[$trailingIdx++];
            $outReal[$outIdx++] = $periodSum / $divider;
            $periodSum -= $periodSub;
            $inIdx++;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Acceleration Bands (TA-Lib ACCBANDS).
     */
    public static function accBands(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outRealUpperBand, array &$outRealMiddleBand, array &$outRealLowerBand): int {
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

        $lookbackTotal = CTrader_Module_Lookback::smaLookback($optInTimePeriod);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $periodTotalUpper = 0.0;
        $periodTotalMiddle = 0.0;
        $periodTotalLower = 0.0;
        $trailingIdx = $startIdx - $lookbackTotal;

        $i = $trailingIdx;
        while ($i < $startIdx) {
            $tempReal = $inHigh[$i] + $inLow[$i];
            if (!(abs($tempReal) <= ((0.00000000000001) * (abs($inHigh[$i]) + abs($inLow[$i]))))) {
                $tempReal = 4 * ($inHigh[$i] - $inLow[$i]) / $tempReal;
                $periodTotalUpper += $inHigh[$i] * (1 + $tempReal);
                $periodTotalLower += $inLow[$i] * (1 - $tempReal);
            } else {
                $periodTotalUpper += $inHigh[$i];
                $periodTotalLower += $inLow[$i];
            }
            $periodTotalMiddle += $inClose[$i];
            $i = $i + 1;
        }

        $outIdx = 0;
        while ($i <= $endIdx) {

            $tempReal = $inHigh[$i] + $inLow[$i];
            if (!(abs($tempReal) <= ((0.00000000000001) * (abs($inHigh[$i]) + abs($inLow[$i]))))) {
                $tempReal = 4 * ($inHigh[$i] - $inLow[$i]) / $tempReal;
                $periodTotalUpper += $inHigh[$i] * (1 + $tempReal);
                $periodTotalLower += $inLow[$i] * (1 - $tempReal);
            } else {
                $periodTotalUpper += $inHigh[$i];
                $periodTotalLower += $inLow[$i];
            }
            $periodTotalMiddle += $inClose[$i];
            $i = $i + 1;

            $tempUpper = $periodTotalUpper;
            $tempMiddle = $periodTotalMiddle;
            $tempLower = $periodTotalLower;

            $tempReal = $inHigh[$trailingIdx] + $inLow[$trailingIdx];
            if (!(abs($tempReal) <= ((0.00000000000001) * (abs($inHigh[$trailingIdx]) + abs($inLow[$trailingIdx]))))) {
                $tempReal = 4 * ($inHigh[$trailingIdx] - $inLow[$trailingIdx]) / $tempReal;
                $periodTotalUpper -= $inHigh[$trailingIdx] * (1 + $tempReal);
                $periodTotalLower -= $inLow[$trailingIdx] * (1 - $tempReal);
            } else {
                $periodTotalUpper -= $inHigh[$trailingIdx];
                $periodTotalLower -= $inLow[$trailingIdx];
            }
            $periodTotalMiddle -= $inClose[$trailingIdx];
            $trailingIdx = $trailingIdx + 1;

            $outRealUpperBand[$outIdx] = $tempUpper / (float) $optInTimePeriod;
            $outRealMiddleBand[$outIdx] = $tempMiddle / (float) $optInTimePeriod;
            $outRealLowerBand[$outIdx] = $tempLower / (float) $optInTimePeriod;
            $outIdx = $outIdx + 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Arnaud Legoux Moving Average (TA-Lib ALMA).
     */
    public static function alma(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInSigma, float $optInOffset, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_weights = [];
        $weights = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 9;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInSigma == (-4e+37)) {
            $optInSigma = 6;
        }
        elseif (!($optInSigma >= 1e-2 && $optInSigma <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInOffset == (-4e+37)) {
            $optInOffset = 0.85;
        }
        elseif (!($optInOffset >= 0e0 && $optInOffset <= 1e0)) {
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

        if ($optInTimePeriod == 1) {
            $outBegIdx = $startIdx;
            $outNBElement = $endIdx - $startIdx + 1;
            $i = $startIdx;
            for ($outIdx = 0; $outIdx < (int) $outNBElement; $outIdx += 1) {
                $outReal[$outIdx] = $inReal[$i++];
            }

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $weights = [];

        }
        else {
            $weights = [];
        }

        $m = (int) floor($optInOffset * (float) $lookbackTotal);
        $s = (float) $optInTimePeriod / $optInSigma;
        $twoSSq = 2.0 * $s * $s;
        $norm = 0.0;
        for ($j = 0; $j < $optInTimePeriod; $j += 1) {
            $d = (float) ($j - $m);
            $weights[$j] = exp(-($d * $d) / $twoSSq);
            $norm += $weights[$j];
        }
        for ($j = 0; $j < $optInTimePeriod; $j += 1) {
            $weights[$j] = $weights[$j] / $norm;
        }

        $outIdx = 0;
        $i = $startIdx;
        while ($i + 3 <= $endIdx) {
            $s0 = 0.0;
            $s1 = 0.0;
            $s2 = 0.0;
            $s3 = 0.0;
            $b = $i - $lookbackTotal;
            for ($j = 0; $j < $optInTimePeriod; $j += 1) {
                $wj = $weights[$j];
                $s0 += $wj * $inReal[$b];
                $s1 += $wj * $inReal[$b + 1];
                $s2 += $wj * $inReal[$b + 2];
                $s3 += $wj * $inReal[$b + 3];
                $b += 1;
            }
            $outReal[$outIdx] = $s0;
            $outReal[$outIdx + 1] = $s1;
            $outReal[$outIdx + 2] = $s2;
            $outReal[$outIdx + 3] = $s3;
            $outIdx += 4;
            $i += 4;
        } while ($i <= $endIdx) {
            $sum = 0.0;
            $w = 0;
            for ($j = $i - $lookbackTotal; $j <= $i; $j += 1) {
                $sum += $weights[$w] * $inReal[$j];
                $w += 1;
            }
            $outReal[$outIdx] = $sum;
            $outIdx += 1;
            $i += 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;
        if ($weights != []) {
        $weights = [];
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Offset otomatis CKSP.
     *
     * @return int
     */
    protected static function ckspAutoOffset(int $optInTimePeriod, float $optInMultiplier, int $optInStopPeriod) {
        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::ATR] <= (int) 100000000 ? 0 : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::ATR] == (int) (100000000 + 4) ? (int) ($optInStopPeriod - 1) : (int) ($optInStopPeriod - 1));
    }

    /**
     * Chande Kroll Stop (TA-Lib CKSP).
     */
    public static function cksp(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, float $optInMultiplier, int $optInStopPeriod, int &$outBegIdx, int &$outNBElement, array &$outHighStop, array &$outLowStop): int {
        $local_hhBuf = [];
        $hhBuf = [];

        $local_llBuf = [];
        $llBuf = [];
        $local_hsBuf = [];
        $hsBuf = [];

        $local_lsBuf = [];
        $lsBuf = [];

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
        if ($optInMultiplier == (-4e+37)) {
            $optInMultiplier = 1;
        }
        elseif (!($optInMultiplier >= 0e0 && $optInMultiplier <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInStopPeriod == (
            PHP_INT_MIN
        )) {
            $optInStopPeriod = 9;
        }
        elseif ((int) $optInStopPeriod < 1 || (int) $optInStopPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::ckspLookback($optInTimePeriod, $optInMultiplier, $optInStopPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $hhBuf = [];

        }
        else {
            $hhBuf = [];
        }
        $maxIdx_hhBuf = ($optInTimePeriod - 1);
        $hhBuf_Idx = 0;
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $llBuf = [];

        }
        else {
            $llBuf = [];
        }
        if ($optInStopPeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInStopPeriod > 30) {
            $hsBuf = [];

        }
        else {
            $hsBuf = [];
        }
        $maxIdx_hsBuf = ($optInStopPeriod - 1);
        $hsBuf_Idx = 0;
        if ($optInStopPeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInStopPeriod > 30) {
            $lsBuf = [];

        }
        else {
            $lsBuf = [];
        }
        $lastP = $optInTimePeriod - 1;
        $lastQ = $optInStopPeriod - 1;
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

        $i = $lookbackTotal - $lastQ - $optInTimePeriod;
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

        $highest = $inHigh[$today - 1];
        $lowest = $inLow[$today - 1];
        $hhBuf[$lastP] = $highest;
        $llBuf[$lastP] = $lowest;
        $ip = $lastP;
        while ($ip > 0) {
            $ip -= 1;
            $tempHT = $inHigh[$today - 1 - $lastP + $ip];
            $tempLT = $inLow[$today - 1 - $lastP + $ip];
            if ($tempHT > $highest) {
                $highest = $tempHT;
            }
            if ($tempLT < $lowest) {
                $lowest = $tempLT;
            }
            $hhBuf[$ip] = $highest;
            $llBuf[$ip] = $lowest;
        }
        $hhPre = $highest;
        $llPre = $lowest;

        $band = $optInMultiplier * $prevATR;
        $highStop = $highest - $band;
        $lowStop = $lowest + $band;
        $hsPre = $highStop;
        $lsPre = $lowStop;
        $hsBuf[$hsBuf_Idx] = $highStop;
        $lsBuf[$hsBuf_Idx] = $lowStop;
        $hsBuf_Idx++;
        if ($hsBuf_Idx > $maxIdx_hsBuf) {
        $hsBuf_Idx = 0;
        } while ($today <= $startIdx) {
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

            $highest = $hhPre;
            $lowest = $llPre;
            if ($tempHT > $highest) {
                $highest = $tempHT;
            }
            if ($tempLT < $lowest) {
                $lowest = $tempLT;
            }
            if ($hhBuf_Idx == 0) {
                $highest = $tempHT;
                $lowest = $tempLT;
            }
            $hhPre = $highest;
            $llPre = $lowest;
            if ($hhBuf_Idx < $lastP) {
                $tempReal = $hhBuf[$hhBuf_Idx + 1];
                if ($tempReal > $highest) {
                    $highest = $tempReal;
                }
                $tempReal = $llBuf[$hhBuf_Idx + 1];
                if ($tempReal < $lowest) {
                    $lowest = $tempReal;
                }
            }
            $hhBuf[$hhBuf_Idx] = $tempHT;
            $llBuf[$hhBuf_Idx] = $tempLT;
            $hhBuf_Idx++;
            if ($hhBuf_Idx > $maxIdx_hhBuf) {
            $hhBuf_Idx = 0;
            }
            if ($hhBuf_Idx == 0) {
                $sufHi = $hhBuf[$lastP];
                $sufLo = $llBuf[$lastP];
                $ip = $lastP;
                while ($ip > 1) {
                    $ip -= 1;
                    $tempReal = $hhBuf[$ip];
                    if ($tempReal > $sufHi) {
                        $sufHi = $tempReal;
                    }
                    $hhBuf[$ip] = $sufHi;
                    $tempReal = $llBuf[$ip];
                    if ($tempReal < $sufLo) {
                        $sufLo = $tempReal;
                    }
                    $llBuf[$ip] = $sufLo;
                }
            }
            $band = $optInMultiplier * $prevATR;
            $highStop = $highest - $band;
            $lowStop = $lowest + $band;
            if ($highStop > $hsPre) {
                $hsPre = $highStop;
            }
            if ($lowStop < $lsPre) {
                $lsPre = $lowStop;
            }
            $hsBuf[$hsBuf_Idx] = $highStop;
            $lsBuf[$hsBuf_Idx] = $lowStop;
            $hsBuf_Idx++;
            if ($hsBuf_Idx > $maxIdx_hsBuf) {
            $hsBuf_Idx = 0;
            }
            $today += 1;
        }

        $sufHi = $hsBuf[$lastQ];
        $sufLo = $lsBuf[$lastQ];
        $iq = $lastQ;
        while ($iq > 1) {
            $iq -= 1;
            $tempReal = $hsBuf[$iq];
            if ($tempReal > $sufHi) {
                $sufHi = $tempReal;
            }
            $hsBuf[$iq] = $sufHi;
            $tempReal = $lsBuf[$iq];
            if ($tempReal < $sufLo) {
                $sufLo = $tempReal;
            }
            $lsBuf[$iq] = $sufLo;
        }
        $outHighStop[0] = $hsPre;
        $outLowStop[0] = $lsPre;
        $outIdx = 1;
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
            $prevATR = static::fma($wBeta, $prevATR, $wAlpha * $greatest);
            $highest = $hhPre;
            $lowest = $llPre;
            if ($tempHT > $highest) {
                $highest = $tempHT;
            }
            if ($tempLT < $lowest) {
                $lowest = $tempLT;
            }
            if ($hhBuf_Idx == 0) {
                $highest = $tempHT;
                $lowest = $tempLT;
            }
            $hhPre = $highest;
            $llPre = $lowest;
            if ($hhBuf_Idx < $lastP) {
                $tempReal = $hhBuf[$hhBuf_Idx + 1];
                if ($tempReal > $highest) {
                    $highest = $tempReal;
                }
                $tempReal = $llBuf[$hhBuf_Idx + 1];
                if ($tempReal < $lowest) {
                    $lowest = $tempReal;
                }
            }
            $hhBuf[$hhBuf_Idx] = $tempHT;
            $llBuf[$hhBuf_Idx] = $tempLT;
            $hhBuf_Idx++;
            if ($hhBuf_Idx > $maxIdx_hhBuf) {
            $hhBuf_Idx = 0;
            }
            $band = $optInMultiplier * $prevATR;
            $highStop = $highest - $band;
            $lowStop = $lowest + $band;
            $highest = $hsPre;
            $lowest = $lsPre;
            if ($highStop > $highest) {
                $highest = $highStop;
            }
            if ($lowStop < $lowest) {
                $lowest = $lowStop;
            }
            if ($hsBuf_Idx == 0) {
                $highest = $highStop;
                $lowest = $lowStop;
            }
            $hsPre = $highest;
            $lsPre = $lowest;
            if ($hsBuf_Idx < $lastQ) {
                $tempReal = $hsBuf[$hsBuf_Idx + 1];
                if ($tempReal > $highest) {
                    $highest = $tempReal;
                }
                $tempReal = $lsBuf[$hsBuf_Idx + 1];
                if ($tempReal < $lowest) {
                    $lowest = $tempReal;
                }
            }
            $hsBuf[$hsBuf_Idx] = $highStop;
            $lsBuf[$hsBuf_Idx] = $lowStop;
            $hsBuf_Idx++;
            if ($hsBuf_Idx > $maxIdx_hsBuf) {
            $hsBuf_Idx = 0;
            }
            $outHighStop[$outIdx] = $highest;
            $outLowStop[$outIdx] = $lowest;

            if ($hhBuf_Idx == 0) {
                $sufHi = $hhBuf[$lastP];
                $sufLo = $llBuf[$lastP];
                $ip = $lastP;
                while ($ip > 1) {
                    $ip -= 1;
                    $tempReal = $hhBuf[$ip];
                    if ($tempReal > $sufHi) {
                        $sufHi = $tempReal;
                    }
                    $hhBuf[$ip] = $sufHi;
                    $tempReal = $llBuf[$ip];
                    if ($tempReal < $sufLo) {
                        $sufLo = $tempReal;
                    }
                    $llBuf[$ip] = $sufLo;
                }
            }
            if ($hsBuf_Idx == 0) {
                $sufHi = $hsBuf[$lastQ];
                $sufLo = $lsBuf[$lastQ];
                $iq = $lastQ;
                while ($iq > 1) {
                    $iq -= 1;
                    $tempReal = $hsBuf[$iq];
                    if ($tempReal > $sufHi) {
                        $sufHi = $tempReal;
                    }
                    $hsBuf[$iq] = $sufHi;
                    $tempReal = $lsBuf[$iq];
                    if ($tempReal < $sufLo) {
                        $sufLo = $tempReal;
                    }
                    $lsBuf[$iq] = $sufLo;
                }
            }
            $outIdx += 1;
            $today += 1;
        }
        if ($hhBuf != []) {
        $hhBuf = [];
        }
        if ($llBuf != []) {
        $llBuf = [];
        }
        if ($hsBuf != []) {
        $hsBuf = [];
        }
        if ($lsBuf != []) {
        $lsBuf = [];
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Donchian Channels (TA-Lib DONCHIAN).
     */
    public static function donchian(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outRealUpperBand, array &$outRealMiddleBand, array &$outRealLowerBand): int {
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
            $tmpHigh = $inHigh[$today];
            $tmpLow = $inLow[$today];
            if ($highestIdx < $trailingIdx) {
                $highestIdx = $trailingIdx;
                $highest = $inHigh[$highestIdx];
                $i = $highestIdx;

                while (++$i <= $today) {
                    $tmpHigh = $inHigh[$i];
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
                $lowestIdx = $trailingIdx;
                $lowest = $inLow[$lowestIdx];
                $i = $lowestIdx;

                while (++$i <= $today) {
                    $tmpLow = $inLow[$i];
                    if ($tmpLow < $lowest) {
                        $lowestIdx = $i;
                        $lowest = $tmpLow;
                    }
                }
            } elseif ($tmpLow <= $lowest) {
                $lowestIdx = $today;
                $lowest = $tmpLow;
            }
            $outRealUpperBand[$outIdx] = $highest;
            $outRealLowerBand[$outIdx] = $lowest;
            $outRealMiddleBand[$outIdx] = ($highest + $lowest) / 2.0;
            $outIdx += 1;
            $trailingIdx += 1;
            $today += 1;
        }

        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Fractal Adaptive Moving Average (TA-Lib FRAMA).
     */
    public static function frama(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_slot_sufHigh = [];
        $slot_sufHigh = [];
        $local_slot_sufLow = [];
        $slot_sufLow = [];
        $local_slot_oldHigh = [];
        $slot_oldHigh = [];
        $local_slot_oldLow = [];
        $slot_oldLow = [];

        $r1 = 0.0;
        $r2 = 0.0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 16;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $expScale = -4.6 / 0.6931471805599453;

        if ($optInTimePeriod % 2 != 0) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::framaLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $half = intdiv($optInTimePeriod, 2);
        $lastSlot = $half - 1;
        if ($half < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $half > 32) {
            $slot_sufHigh = [];

            $slot_sufLow = [];

            $slot_oldHigh = [];

            $slot_oldLow = [];

        }
        else {
            $slot_sufHigh = [];
            $slot_sufLow = [];
            $slot_oldHigh = [];
            $slot_oldLow = [];
        }
        $maxIdx_slot = ($half - 1);
        $slot_Idx = 0;
        $today = $startIdx - $lookbackTotal + 1;
        $seedIdx = $startIdx - ($lookbackTotal - $optInTimePeriod) - 1;

        $i = 0;
        while ($i < $half) {
            $slot_sufHigh[$i] = $inHigh[$today];
            $slot_sufLow[$i] = $inLow[$today];
            $slot_oldHigh[$i] = $inHigh[$today];
            $slot_oldLow[$i] = $inLow[$today];
            $i += 1;
        }
        $preHigh = 0.0;
        $preLow = 0.0;

        while ($today <= $seedIdx) {
            $tmpHigh = $inHigh[$today];
            $tmpLow = $inLow[$today];
            if ($slot_Idx == 0) {
                $preHigh = $tmpHigh;
                $preLow = $tmpLow;
            } else {
                if ($tmpHigh > $preHigh) {
                    $preHigh = $tmpHigh;
                }
                if ($tmpLow < $preLow) {
                    $preLow = $tmpLow;
                }
            }
            if ($slot_Idx == $lastSlot) {
                $hi1 = $preHigh;
                $lo1 = $preLow;
            } else {
                $hi1 = $slot_sufHigh[$slot_Idx + 1];
                if ($preHigh > $hi1) {
                    $hi1 = $preHigh;
                }
                $lo1 = $slot_sufLow[$slot_Idx + 1];
                if ($preLow < $lo1) {
                    $lo1 = $preLow;
                }
            }
            $slot_oldHigh[$slot_Idx] = $hi1;
            $slot_oldLow[$slot_Idx] = $lo1;
            $slot_sufHigh[$slot_Idx] = $tmpHigh;
            $slot_sufLow[$slot_Idx] = $tmpLow;
            if ($slot_Idx == $lastSlot) {
                $i = $lastSlot;
                while ($i > 0) {
                    $i -= 1;
                    if ($slot_sufHigh[$i + 1] > $slot_sufHigh[$i]) {
                        $slot_sufHigh[$i] = $slot_sufHigh[$i + 1];
                    }
                    if ($slot_sufLow[$i + 1] < $slot_sufLow[$i]) {
                        $slot_sufLow[$i] = $slot_sufLow[$i + 1];
                    }
                }
            }
            $slot_Idx++;
            if ($slot_Idx > $maxIdx_slot) {
            $slot_Idx = 0;
            }
            $today += 1;
        }
        $prevFRAMA = ($inHigh[$seedIdx] + $inLow[$seedIdx]) / 2.0;
        $outIdx = 0;
        while ($today <= $endIdx) {
            $tmpHigh = $inHigh[$today];
            $tmpLow = $inLow[$today];
            $price = ($tmpHigh + $tmpLow) / 2.0;
            if ($slot_Idx == 0) {
                $preHigh = $tmpHigh;
                $preLow = $tmpLow;
            } else {
                if ($tmpHigh > $preHigh) {
                    $preHigh = $tmpHigh;
                }
                if ($tmpLow < $preLow) {
                    $preLow = $tmpLow;
                }
            }
            if ($slot_Idx == $lastSlot) {
                $hi1 = $preHigh;
                $lo1 = $preLow;
            } else {
                $hi1 = $slot_sufHigh[$slot_Idx + 1];
                if ($preHigh > $hi1) {
                    $hi1 = $preHigh;
                }
                $lo1 = $slot_sufLow[$slot_Idx + 1];
                if ($preLow < $lo1) {
                    $lo1 = $preLow;
                }
            }
            $hi2 = $slot_oldHigh[$slot_Idx];
            $lo2 = $slot_oldLow[$slot_Idx];
            $r1 = $hi1 - $lo1;
            $r2 = $hi2 - $lo2;
            $r = (($hi1 > $hi2) ? $hi1 : $hi2) - (($lo1 < $lo2) ? $lo1 : $lo2);

            if ($r1 > 0.0 && $r2 > 0.0 && $r1 + $r2 > $r) {
                $alpha = exp($expScale * log(($r1 + $r2) / $r));
                $prevFRAMA = static::fma(1.0 - $alpha, $prevFRAMA, $alpha * $price);
            } else {
                $prevFRAMA = $price;
            }
            if ($today >= $startIdx) {
                $outReal[$outIdx++] = $prevFRAMA;
            }
            $slot_oldHigh[$slot_Idx] = $hi1;
            $slot_oldLow[$slot_Idx] = $lo1;
            $slot_sufHigh[$slot_Idx] = $tmpHigh;
            $slot_sufLow[$slot_Idx] = $tmpLow;
            if ($slot_Idx == $lastSlot) {
                $i = $lastSlot;
                while ($i > 0) {
                    $i -= 1;
                    if ($slot_sufHigh[$i + 1] > $slot_sufHigh[$i]) {
                        $slot_sufHigh[$i] = $slot_sufHigh[$i + 1];
                    }
                    if ($slot_sufLow[$i + 1] < $slot_sufLow[$i]) {
                        $slot_sufLow[$i] = $slot_sufLow[$i + 1];
                    }
                }
            }
            $slot_Idx++;
            if ($slot_Idx > $maxIdx_slot) {
            $slot_Idx = 0;
            }
            $today += 1;
        }
        if ($slot_sufHigh != []) {
        $slot_sufHigh = [];
        }
        if ($slot_sufLow != []) {
        $slot_sufLow = [];
        }
        if ($slot_oldHigh != []) {
        $slot_oldHigh = [];
        }
        if ($slot_oldLow != []) {
        $slot_oldLow = [];
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Hull Moving Average (TA-Lib HMA).
     */
    public static function hma(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_dRing = [];
        $dRing = [];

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

        if ($optInTimePeriod == 1) {
            $outBegIdx = $startIdx;
            $outIdx = 0;
            $today = $startIdx;
            while ($today <= $endIdx) {
                $outReal[$outIdx++] = $inReal[$today++];
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $halfPeriod = intdiv($optInTimePeriod, 2);
        $sqrtPeriod = (int) sqrt((float) $optInTimePeriod);
        $lookbackSqrt = CTrader_Module_Lookback::wmaLookback($sqrtPeriod);
        $lookbackTotal = CTrader_Module_Lookback::wmaLookback($optInTimePeriod) + $lookbackSqrt;

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $wmaStartIdx = $startIdx - $lookbackSqrt;
        $dividerFull = (float) $optInTimePeriod * ($optInTimePeriod + 1) / 2.0;

        $lookbackFull = $optInTimePeriod - 1;
        $periodSubFull = 0.0;
        $periodSumFull = 0.0;
        $trailingIdxFull = $wmaStartIdx - $lookbackFull;
        $i = $trailingIdxFull;
        $w = 1;
        while ($i < $wmaStartIdx) {
            $tempReal = $inReal[$i];
            $i += 1;
            $periodSubFull += $tempReal;
            $periodSumFull += $tempReal * $w;
            $w += 1;
        }
        $barsSinceReseedFull = 8 * $optInTimePeriod;
        $trailingFull = 0.0;
        $outIdx = 0;

        if ($optInTimePeriod == 2 || $optInTimePeriod == 3) {
            for ($today = $startIdx; $today <= $endIdx; $today += 1) {
                $tempReal = $inReal[$today];
                $periodSubFull += $tempReal;
                $periodSubFull -= $trailingFull;
                $periodSumFull += $tempReal * $optInTimePeriod;
                $barsSinceReseedFull -= 1;
                if ($barsSinceReseedFull <= 0) {
                    $barsSinceReseedFull = 8 * $optInTimePeriod;
                    $periodSubFull = 0.0;
                    $periodSumFull = 0.0;
                    $rw = 1;
                    for ($jFull = $today - $lookbackFull; $jFull <= $today; $jFull += 1) {
                        $tempReal2 = $inReal[$jFull];
                        $periodSubFull += $tempReal2;
                        $periodSumFull += $tempReal2 * $rw;
                        $rw += 1;
                    }
                }
                $trailingFull = $inReal[$trailingIdxFull];
                $trailingIdxFull += 1;
                $fullOut = $periodSumFull / $dividerFull;
                $periodSumFull -= $periodSubFull;
                $outReal[$outIdx++] = 2.0 * $tempReal - $fullOut;
            }
        } else {

            $dividerHalf = (float) $halfPeriod * ($halfPeriod + 1) / 2.0;
            $dividerSqrt = (float) $sqrtPeriod * ($sqrtPeriod + 1) / 2.0;

            $lookbackHalf = $halfPeriod - 1;
            $periodSubHalf = 0.0;
            $periodSumHalf = 0.0;
            $trailingIdxHalf = $wmaStartIdx - $lookbackHalf;
            $i = $trailingIdxHalf;
            $w = 1;
            while ($i < $wmaStartIdx) {
                $tempReal = $inReal[$i];
                $i += 1;
                $periodSubHalf += $tempReal;
                $periodSumHalf += $tempReal * $w;
                $w += 1;
            }
            $barsSinceReseedHalf = 8 * $halfPeriod;
            $trailingHalf = 0.0;

            $ringSize = $sqrtPeriod - 1;
            if ($ringSize < 1) {
            return CTrader_ReturnCode::INTERNAL_ERROR;
            }
            if ((int) $ringSize > 50) {
                $dRing = [];

            }
            else {
                $dRing = [];
            }
            $maxIdx_dRing = ($ringSize - 1);
            $dRing_Idx = 0;

            $periodSubSqrt = 0.0;
            $periodSumSqrt = 0.0;
            $trailingSqrt = 0.0;
            $w = 1;
            for ($today = $wmaStartIdx; $today < $startIdx; $today += 1) {
                $tempReal = $inReal[$today];
                $periodSubFull += $tempReal;
                $periodSubFull -= $trailingFull;
                $periodSumFull += $tempReal * $optInTimePeriod;
                $barsSinceReseedFull -= 1;
                if ($barsSinceReseedFull <= 0) {
                    $barsSinceReseedFull = 8 * $optInTimePeriod;
                    $periodSubFull = 0.0;
                    $periodSumFull = 0.0;
                    $rw = 1;
                    for ($jFull = $today - $lookbackFull; $jFull <= $today; $jFull += 1) {
                        $tempReal2 = $inReal[$jFull];
                        $periodSubFull += $tempReal2;
                        $periodSumFull += $tempReal2 * $rw;
                        $rw += 1;
                    }
                }
                $trailingFull = $inReal[$trailingIdxFull];
                $trailingIdxFull += 1;
                $fullOut = $periodSumFull / $dividerFull;
                $periodSumFull -= $periodSubFull;
                $periodSubHalf += $tempReal;
                $periodSubHalf -= $trailingHalf;
                $periodSumHalf += $tempReal * $halfPeriod;
                $barsSinceReseedHalf -= 1;
                if ($barsSinceReseedHalf <= 0) {
                    $barsSinceReseedHalf = 8 * $halfPeriod;
                    $periodSubHalf = 0.0;
                    $periodSumHalf = 0.0;
                    $rw = 1;
                    for ($jHalf = $today - $lookbackHalf; $jHalf <= $today; $jHalf += 1) {
                        $tempReal2 = $inReal[$jHalf];
                        $periodSubHalf += $tempReal2;
                        $periodSumHalf += $tempReal2 * $rw;
                        $rw += 1;
                    }
                }
                $trailingHalf = $inReal[$trailingIdxHalf];
                $trailingIdxHalf += 1;
                $halfOut = $periodSumHalf / $dividerHalf;
                $periodSumHalf -= $periodSubHalf;
                $diffReal = 2.0 * $halfOut - $fullOut;
                $periodSubSqrt += $diffReal;
                $periodSumSqrt += $diffReal * $w;
                $w += 1;
                $dRing[$dRing_Idx] = $diffReal;
                $dRing_Idx++;
                if ($dRing_Idx > $maxIdx_dRing) {
                $dRing_Idx = 0;
                }
            }
            $barsSinceReseedSqrt = 8 * $sqrtPeriod;

            for ($today = $startIdx; $today <= $endIdx; $today += 1) {
                $tempReal = $inReal[$today];
                $periodSubFull += $tempReal;
                $periodSubFull -= $trailingFull;
                $periodSumFull += $tempReal * $optInTimePeriod;
                $barsSinceReseedFull -= 1;
                if ($barsSinceReseedFull <= 0) {
                    $barsSinceReseedFull = 8 * $optInTimePeriod;
                    $periodSubFull = 0.0;
                    $periodSumFull = 0.0;
                    $rw = 1;
                    for ($jFull = $today - $lookbackFull; $jFull <= $today; $jFull += 1) {
                        $tempReal2 = $inReal[$jFull];
                        $periodSubFull += $tempReal2;
                        $periodSumFull += $tempReal2 * $rw;
                        $rw += 1;
                    }
                }
                $trailingFull = $inReal[$trailingIdxFull];
                $trailingIdxFull += 1;
                $fullOut = $periodSumFull / $dividerFull;
                $periodSumFull -= $periodSubFull;
                $periodSubHalf += $tempReal;
                $periodSubHalf -= $trailingHalf;
                $periodSumHalf += $tempReal * $halfPeriod;
                $barsSinceReseedHalf -= 1;
                if ($barsSinceReseedHalf <= 0) {
                    $barsSinceReseedHalf = 8 * $halfPeriod;
                    $periodSubHalf = 0.0;
                    $periodSumHalf = 0.0;
                    $rw = 1;
                    for ($jHalf = $today - $lookbackHalf; $jHalf <= $today; $jHalf += 1) {
                        $tempReal2 = $inReal[$jHalf];
                        $periodSubHalf += $tempReal2;
                        $periodSumHalf += $tempReal2 * $rw;
                        $rw += 1;
                    }
                }
                $trailingHalf = $inReal[$trailingIdxHalf];
                $trailingIdxHalf += 1;
                $halfOut = $periodSumHalf / $dividerHalf;
                $periodSumHalf -= $periodSubHalf;
                $diffReal = 2.0 * $halfOut - $fullOut;
                $periodSubSqrt += $diffReal;
                $periodSubSqrt -= $trailingSqrt;
                $periodSumSqrt += $diffReal * $sqrtPeriod;

                $barsSinceReseedSqrt -= 1;
                if ($barsSinceReseedSqrt <= 0) {
                    $barsSinceReseedSqrt = 8 * $sqrtPeriod;
                    $periodSubSqrt = 0.0;
                    $periodSumSqrt = 0.0;
                    $rw = 1;
                    $ringWalk = $dRing_Idx;
                    for ($q = 0; $q < $ringSize; $q += 1) {
                        $tempReal2 = $dRing[$ringWalk];
                        $periodSubSqrt += $tempReal2;
                        $periodSumSqrt += $tempReal2 * $rw;
                        $rw += 1;
                        $ringWalk += 1;
                        if ($ringWalk >= $ringSize) {
                            $ringWalk = 0;
                        }
                    }
                    $periodSubSqrt += $diffReal;
                    $periodSumSqrt += $diffReal * $sqrtPeriod;
                }
                $trailingSqrt = $dRing[$dRing_Idx];
                $dRing[$dRing_Idx] = $diffReal;
                $dRing_Idx++;
                if ($dRing_Idx > $maxIdx_dRing) {
                $dRing_Idx = 0;
                }
                $outReal[$outIdx++] = $periodSumSqrt / $dividerSqrt;
                $periodSumSqrt -= $periodSubSqrt;
            }
            if ($dRing != []) {
            $dRing = [];
            }
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Ichimoku Kinko Hyo (TA-Lib ICHIMOKU).
     */
    public static function ichimoku(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTenkanPeriod, int $optInKijunPeriod, int $optInSenkouBPeriod, int &$outBegIdx, int &$outNBElement, array &$outTenkanSen, array &$outKijunSen, array &$outSenkouSpanA, array &$outSenkouSpanB): int {
        $tempBegIdx = 0;
        $tempNbElement = 0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTenkanPeriod == (
            PHP_INT_MIN
        )) {
            $optInTenkanPeriod = 9;
        }
        elseif ((int) $optInTenkanPeriod < 2 || (int) $optInTenkanPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInKijunPeriod == (
            PHP_INT_MIN
        )) {
            $optInKijunPeriod = 26;
        }
        elseif ((int) $optInKijunPeriod < 2 || (int) $optInKijunPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSenkouBPeriod == (
            PHP_INT_MIN
        )) {
            $optInSenkouBPeriod = 52;
        }
        elseif ((int) $optInSenkouBPeriod < 2 || (int) $optInSenkouBPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::ichimokuLookback($optInTenkanPeriod, $optInKijunPeriod, $optInSenkouBPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $n = $endIdx - $startIdx + 1;
        $tempT = [];

        $tempK = [];

        $retCode = CTrader_Module_OverlapStudies::midPrice($startIdx, $endIdx, $inHigh, $inLow, $optInTenkanPeriod, $tempBegIdx, $tempNbElement, $tempT);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::midPrice($startIdx, $endIdx, $inHigh, $inLow, $optInKijunPeriod, $tempBegIdx, $tempNbElement, $tempK);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::midPrice($startIdx, $endIdx, $inHigh, $inLow, $optInSenkouBPeriod, $tempBegIdx, $tempNbElement, $outSenkouSpanB);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }

        $retCode = CTrader_Module_PriceTransform::medPrice(0, $n - 1, $tempT, $tempK, $tempBegIdx, $tempNbElement, $outSenkouSpanA);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        for ($i = 0; $i < $n; $i += 1) {
            $outTenkanSen[$i] = $tempT[$i];
            $outKijunSen[$i] = $tempK[$i];
        }

        $outBegIdx = $startIdx;
        $outNBElement = $n;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Keltner Channels (TA-Lib KC).
     */
    public static function kc(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int $optInATRPeriod, float $optInNbDev, int &$outBegIdx, int &$outNBElement, array &$outRealUpperBand, array &$outRealMiddleBand, array &$outRealLowerBand): int {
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
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInATRPeriod == (
            PHP_INT_MIN
        )) {
            $optInATRPeriod = 10;
        }
        elseif ((int) $optInATRPeriod < 1 || (int) $optInATRPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInNbDev == (-4e+37)) {
            $optInNbDev = 2;
        }
        elseif (!($optInNbDev >= (-3e+37) && $optInNbDev <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $emaLookback = CTrader_Module_Lookback::emaLookback($optInTimePeriod);
        $lookbackTotal = CTrader_Module_Lookback::kcLookback($optInTimePeriod, $optInATRPeriod, $optInNbDev);

        if ($lookbackTotal > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        $tpStartIdx = $startIdx - $emaLookback;
        $tempTP = [];

        $tempATR = [];

        $retCode = CTrader_Module_PriceTransform::typPrice($tpStartIdx, $endIdx, $inHigh, $inLow, $inClose, $tempBegIdx, $tempNbElement, $tempTP);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }

        $retCode = CTrader_Module_VolatilityIndicators::atr($startIdx, $endIdx, $inHigh, $inLow, $inClose, $optInATRPeriod, $tempBegIdx, $tempNbElement, $tempATR);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }

        $retCode = CTrader_Module_OverlapStudies::ema($emaLookback, $endIdx - $tpStartIdx, $tempTP, $optInTimePeriod, $outBegIdx, $outNBElement, $outRealMiddleBand);
        if ($retCode != CTrader_ReturnCode::SUCCESS || (int) $outNBElement == 0) {

            $outNBElement = 0;

            return $retCode;
        }
        $outBegIdx = $startIdx;
        for ($i = 0; $i < (int) $outNBElement; $i += 1) {
            $middle = $outRealMiddleBand[$i];
            $tempReal = $tempATR[$i] * $optInNbDev;
            $outRealUpperBand[$i] = $middle + $tempReal;
            $outRealLowerBand[$i] = $middle - $tempReal;
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * McGinley Dynamic (TA-Lib MCGD).
     */
    public static function mcgd(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::mcgdLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $period = (float) $optInTimePeriod;

        $today = $startIdx - $lookbackTotal;
        $prevMD = $inReal[$today];
        $today += 1;
        $i = $lookbackTotal;
        while ($i != 0) {
            $tempReal = $inReal[$today];
            $ratio = $tempReal / $prevMD;
            $tempMD = $prevMD + ($tempReal - $prevMD) / ($period * ($ratio * $ratio * ($ratio * $ratio)));
            if ((
                is_finite($tempMD)
            )) {
                $prevMD = $tempMD;
            }
            $today += 1;
            $i -= 1;
        }
        $outIdx = 1;
        $outReal[0] = $prevMD;
        $nbMCGD = $endIdx - $startIdx + 1;
        while (--$nbMCGD != 0) {
            $tempReal = $inReal[$today];
            $ratio = $tempReal / $prevMD;
            $tempMD = $prevMD + ($tempReal - $prevMD) / ($period * ($ratio * $ratio * ($ratio * $ratio)));
            if ((
                is_finite($tempMD)
            )) {
                $prevMD = $tempMD;
            }
            $outReal[$outIdx++] = $prevMD;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Wilder's Smoothed Moving Average (TA-Lib RMA).
     */
    public static function rma(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;

        $lookbackTotal = CTrader_Module_Lookback::rmaLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $wBeta = (float) ($optInTimePeriod - 1) / (float) $optInTimePeriod;
        $wAlpha = 1.0 - $wBeta;
        $today = $startIdx - $lookbackTotal;

        $periodTotal = 0.0;
        $i = $optInTimePeriod;
        while ($i-- > 0) {
            $periodTotal += $inReal[$today];
            $today += 1;
        }
        $prevRMA = $periodTotal / $optInTimePeriod;

        $i = $lookbackTotal - ($optInTimePeriod - 1);
        while ($i != 0) {
            $prevRMA = static::fma($wBeta, $prevRMA, $wAlpha * $inReal[$today]);
            $today += 1;
            $i -= 1;
        }

        $outIdx = 1;
        $outReal[0] = $prevRMA;

        $nbRMA = $endIdx - $startIdx + 1;
        while (--$nbRMA != 0) {
            $prevRMA = static::fma($wBeta, $prevRMA, $wAlpha * $inReal[$today]);
            $outReal[$outIdx++] = $prevRMA;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * SuperTrend (TA-Lib SUPERTREND).
     */
    public static function superTrend(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, float $optInMultiplier, int &$outBegIdx, int &$outNBElement, array &$outSupertrend, array &$outTrend): int {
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
        if ($optInMultiplier == (-4e+37)) {
            $optInMultiplier = 3;
        }
        elseif (!($optInMultiplier >= 0e0 && $optInMultiplier <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::superTrendLookback($optInTimePeriod, $optInMultiplier);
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

        $medianPrice = ($inHigh[$startIdx] + $inLow[$startIdx]) / 2.0;
        $band = $optInMultiplier * $prevATR;
        $finalUpper = $medianPrice + $band;
        $finalLower = $medianPrice - $band;
        $isUptrend = 1;
        $prevClose = $inClose[$startIdx];
        $outSupertrend[0] = $finalLower;
        $outTrend[0] = 1;
        $outIdx = 1;
        $today = $startIdx + 1;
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
            $prevATR = static::fma($wBeta, $prevATR, $wAlpha * $greatest);
            $medianPrice = ($tempHT + $tempLT) / 2.0;
            $band = $optInMultiplier * $prevATR;
            $basicUpper = $medianPrice + $band;
            $basicLower = $medianPrice - $band;
            if ($basicUpper < $finalUpper || $prevClose > $finalUpper) {
                $finalUpper = $basicUpper;
            }
            if ($basicLower > $finalLower || $prevClose < $finalLower) {
                $finalLower = $basicLower;
            }
            $closeToday = $inClose[$today];

            if ($isUptrend) {
                if ($closeToday < $finalLower) {
                    $isUptrend = 0;
                }
            } elseif ($closeToday > $finalUpper) {
                $isUptrend = 1;
            }
            if ($isUptrend) {
                $outSupertrend[$outIdx] = $finalLower;
                $outTrend[$outIdx] = 1;
            } else {
                $outSupertrend[$outIdx] = $finalUpper;
                $outTrend[$outIdx] = -1;
            }
            $prevClose = $closeToday;
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Swiss Army Knife - Butterworth Filter (TA-Lib SWAK_BUTTER).
     */
    public static function swakButter(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::swakButterLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $s = sin(3.141592653589793 / (float) $optInTimePeriod);
        $b2p = 2.415 * (2.0 * $s * $s);
        $a2p = -$b2p + sqrt(static::fma($b2p, $b2p, 2.0 * $b2p));

        $om = 1.0 - $a2p;
        $c0 = $a2p * $a2p / 4.0;
        $a1 = 2.0 * $om;
        $a2 = -($om * $om);
        $today = $startIdx - $lookbackTotal;

        $x0 = $inReal[$today];
        $x1 = $x0;
        $x2 = $x0;
        $y1 = $x0;
        $y2 = $x0;

        $i = $lookbackTotal;
        while ($i != 0) {
            $x0 = $inReal[$today];
            $y = static::fma($a1, $y1, static::fma($a2, $y2, $c0 * (static::fma(2.0, $x1, $x0) + $x2)));
            $x2 = $x1;
            $x1 = $x0;
            $y2 = $y1;
            $y1 = $y;
            $today += 1;
            $i -= 1;
        }
        $outIdx = 0;
        while ($today <= $endIdx) {

            $x0 = $inReal[$today];
            $y = static::fma($a1, $y1, static::fma($a2, $y2, $c0 * (static::fma(2.0, $x1, $x0) + $x2)));
            $x2 = $x1;
            $x1 = $x0;
            $y2 = $y1;
            $y1 = $y;
            $outReal[$outIdx] = $y;
            $outIdx = $outIdx + 1;
            $today += 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Swiss Army Knife - Gaussian Filter (TA-Lib SWAK_GAUSS).
     */
    public static function swakGauss(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::swakGaussLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $s = sin(3.141592653589793 / (float) $optInTimePeriod);
        $b2p = 2.415 * (2.0 * $s * $s);
        $a2p = -$b2p + sqrt(static::fma($b2p, $b2p, 2.0 * $b2p));

        $om = 1.0 - $a2p;
        $c0 = $a2p * $a2p;
        $a1 = 2.0 * $om;
        $a2 = -($om * $om);
        $today = $startIdx - $lookbackTotal;

        $y1 = $inReal[$today];
        $y2 = $y1;

        $i = $lookbackTotal;
        while ($i != 0) {
            $y = static::fma($a1, $y1, static::fma($a2, $y2, $c0 * $inReal[$today]));
            $y2 = $y1;
            $y1 = $y;
            $today += 1;
            $i -= 1;
        }
        $outIdx = 0;
        while ($today <= $endIdx) {

            $y = static::fma($a1, $y1, static::fma($a2, $y2, $c0 * $inReal[$today]));
            $y2 = $y1;
            $y1 = $y;
            $outReal[$outIdx] = $y;
            $outIdx = $outIdx + 1;
            $today += 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Variable Index Dynamic Average (TA-Lib VIDYA).
     */
    public static function vidya(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int $optInCMOPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 12;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInCMOPeriod == (
            PHP_INT_MIN
        )) {
            $optInCMOPeriod = 9;
        }
        elseif ((int) $optInCMOPeriod < 2 || (int) $optInCMOPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;

        if ($optInTimePeriod == 1) {
            $lookbackTotal = CTrader_Module_Lookback::vidyaLookback($optInTimePeriod, $optInCMOPeriod);
            if ($startIdx < $lookbackTotal) {
                $startIdx = $lookbackTotal;
            }
            if ($startIdx > $endIdx) {
                return CTrader_ReturnCode::SUCCESS;
            }
            $outBegIdx = $startIdx;
            $outIdx = 0;
            $today = $startIdx;
            while ($today <= $endIdx) {
                $outReal[$outIdx++] = $inReal[$today++];
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $lookbackTotal = CTrader_Module_Lookback::vidyaLookback($optInTimePeriod, $optInCMOPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $alpha = 2.0 / (float) ($optInTimePeriod + 1);

        $today = $startIdx - $lookbackTotal;
        $trailingIdx = $today + 1;
        $prevValue = $inReal[$today];
        $trailingValue = $prevValue;
        $prevVIDYA = $prevValue;
        $upSum = 0.0;
        $downSum = 0.0;
        $nullRun = 0;
        for ($i = 0; $i < $optInCMOPeriod; $i += 1) {
            $today += 1;
            $tempReal = $inReal[$today];
            $diff = $tempReal - $prevValue;
            $prevValue = $tempReal;
            $up = ($diff + abs($diff)) * 0.5;
            $upSum += $up;
            $downSum += $up - $diff;
            $live = (abs($diff) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
            $sum = $upSum + $downSum;
            if ($sum > 0.0) {
                $k = $alpha * (abs(100.0 * ($upSum - $downSum) / $sum) / 100.0);
            } else {
                $k = 0.0;
            }
            $prevVIDYA = static::fma($prevValue - $prevVIDYA, $k, $prevVIDYA);
        }

        $tempReal = $inReal[$trailingIdx];
        $diff = $tempReal - $trailingValue;
        $trailingValue = $tempReal;
        $trailingIdx += 1;
        $up = ($diff + abs($diff)) * 0.5;
        $upSum -= $up;
        $downSum -= $up - $diff;
        $today += 1;

        while ($today <= $startIdx) {
            $tempReal = $inReal[$today];
            $diff = $tempReal - $prevValue;
            $prevValue = $tempReal;
            $up = ($diff + abs($diff)) * 0.5;
            $upSum += $up;
            $downSum += $up - $diff;
            $live = (abs($diff) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
            if (($nullRun >= $optInCMOPeriod)) {
                $nullRun = $optInCMOPeriod;
                $upSum = 0.0;
                $downSum = 0.0;
                $k = 0.0;
            } else {
                $sum = $upSum + $downSum;
                if ($sum > 0.0) {
                    $k = $alpha * (abs(100.0 * ($upSum - $downSum) / $sum) / 100.0);
                } else {
                    $k = 0.0;
                }
            }
            $prevVIDYA = static::fma($prevValue - $prevVIDYA, $k, $prevVIDYA);
            $tempReal = $inReal[$trailingIdx];
            $diff = $tempReal - $trailingValue;
            $trailingValue = $tempReal;
            $trailingIdx += 1;
            $up = ($diff + abs($diff)) * 0.5;
            $upSum -= $up;
            $downSum -= $up - $diff;
            $today += 1;
        }
        $outReal[0] = $prevVIDYA;
        $outIdx = 1;
        while ($today <= $endIdx) {
            $tempReal = $inReal[$today];
            $diff = $tempReal - $prevValue;
            $prevValue = $tempReal;
            $up = ($diff + abs($diff)) * 0.5;
            $upSum += $up;
            $downSum += $up - $diff;
            $live = (abs($diff) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
            if (($nullRun >= $optInCMOPeriod)) {
                $nullRun = $optInCMOPeriod;
                $upSum = 0.0;
                $downSum = 0.0;
                $k = 0.0;
            } else {
                $sum = $upSum + $downSum;
                if ($sum > 0.0) {
                    $k = $alpha * (abs(100.0 * ($upSum - $downSum) / $sum) / 100.0);
                } else {
                    $k = 0.0;
                }
            }
            $prevVIDYA = static::fma($prevValue - $prevVIDYA, $k, $prevVIDYA);
            $outReal[$outIdx++] = $prevVIDYA;
            $tempReal = $inReal[$trailingIdx];
            $diff = $tempReal - $trailingValue;
            $trailingValue = $tempReal;
            $trailingIdx += 1;
            $up = ($diff + abs($diff)) * 0.5;
            $upSum -= $up;
            $downSum -= $up - $diff;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Volume Weighted Moving Average (TA-Lib VWMA).
     */
    public static function vwma(int $startIdx, int $endIdx, array $inReal, array $inVolume, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        if ($optInTimePeriod == 1) {
            $outBegIdx = $startIdx;
            $outIdx = 0;
            $i = $startIdx;
            while ($i <= (int) $endIdx) {
                $outReal[$outIdx++] = $inReal[$i++];
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }

        $sumPV = 0.0;
        $sumV = 0.0;
        $trailingIdx = $startIdx - $lookbackTotal;

        $zeroCount = 0;
        $i = $trailingIdx;
        if ($optInTimePeriod > 1) {
            while ($i < $startIdx) {
                $tempReal = $inReal[$i] * $inVolume[$i];
                $sumPV += $tempReal;
                $sumV += $inVolume[$i];
                $zeroCount += (abs($inVolume[$i]) <= 0.0) ? 1 : 0;
                $i = $i + 1;
            }
        }

        $outIdx = 0;
        while ($i <= $endIdx) {
            $tempReal = $inReal[$i] * $inVolume[$i];
            $sumPV += $tempReal;
            $sumV += $inVolume[$i];
            $zeroCount += (abs($inVolume[$i]) <= 0.0) ? 1 : 0;
            $i = $i + 1;

            $trailingVolume = $inVolume[$trailingIdx];
            $tempReal = $inReal[$trailingIdx] * $trailingVolume;

            if (($zeroCount >= $optInTimePeriod)) {

                $tempPV = 0.0;
                $tempV = 0.0;
                $sumPV = 0.0 - $tempReal;
                $sumV = 0.0 - $trailingVolume;
                $outReal[$outIdx] = $tempPV / (float) $optInTimePeriod / ($tempV / (float) $optInTimePeriod);
            } else {

                $tempPV = $sumPV;
                $tempV = $sumV;
                $sumPV -= $tempReal;
                $sumV -= $trailingVolume;
                $outReal[$outIdx] = $tempPV / (float) $optInTimePeriod / ($tempV / (float) $optInTimePeriod);
            }
            $zeroCount -= (abs($trailingVolume) <= 0.0) ? 1 : 0;
            $trailingIdx = $trailingIdx + 1;
            $outIdx = $outIdx + 1;
        }

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Zig Zag (TA-Lib ZIGZAG).
     */
    public static function zigZag(int $startIdx, int $endIdx, array $inHigh, array $inLow, float $optInSensitivity, int $optInMinTrendLength, int &$outBegIdx, int &$outNBElement, array &$outZigZag, array &$outTrend, array &$outPivotIdx): int {
        $barsSincePivot = 0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInSensitivity == (-4e+37)) {
            $optInSensitivity = 5;
        }
        elseif (!($optInSensitivity >= 0e0 && $optInSensitivity <= 1e2)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMinTrendLength == (
            PHP_INT_MIN
        )) {
            $optInMinTrendLength = 1;
        }
        elseif ((int) $optInMinTrendLength < 1 || (int) $optInMinTrendLength > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::zigZagLookback($optInSensitivity, $optInMinTrendLength);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $s = $optInSensitivity / 100.0;
        $up = 1.0 + $s;
        $dn = 1.0 - $s;

        $today = $startIdx - $lookbackTotal;
        $trend = -1;
        $pivot = $inLow[$today];
        $barIdx = $today;
        $barsSincePivot = 0;
        $today = $today + 1;
        $outIdx = 0;
        while ($today <= $endIdx) {

            $barsSincePivot = $barsSincePivot + 1;
            $barIdx = $barIdx + 1;

            if ($trend == -1) {
                if ($inHigh[$today] >= $pivot * $up && $barsSincePivot >= $optInMinTrendLength) {
                    $trend = 1;
                    $pivot = $inHigh[$today];
                    $barsSincePivot = 0;
                } else {

                    $isExt = ($inLow[$today] <= $pivot) ? 1 : 0;
                    $pivot = ((($pivot) < ($inLow[$today])) ? ($pivot) : ($inLow[$today]));
                    $barsSincePivot = $barsSincePivot - $isExt * $barsSincePivot;
                }
            } elseif ($inLow[$today] <= $pivot * $dn && $barsSincePivot >= $optInMinTrendLength) {
                $trend = -1;
                $pivot = $inLow[$today];
                $barsSincePivot = 0;
            } else {
                $isExt = ($inHigh[$today] >= $pivot) ? 1 : 0;
                $pivot = ((($pivot) > ($inHigh[$today])) ? ($pivot) : ($inHigh[$today]));
                $barsSincePivot = $barsSincePivot - $isExt * $barsSincePivot;
            }
            if ($today >= $startIdx) {
                $outZigZag[$outIdx] = $pivot;
                $outTrend[$outIdx] = $trend;
                $outPivotIdx[$outIdx] = $barIdx - $barsSincePivot;
                $outIdx = $outIdx + 1;
            }
            $today = $today + 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Zero-Lag Exponential Moving Average (TA-Lib ZLEMA).
     */
    public static function zlema(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $emaBeta = (float) ($optInTimePeriod - 1) / (float) ($optInTimePeriod + 1);
        $optInK_1 = 1.0 - $emaBeta;
        if ($emaBeta < 0.5) {
            $emaBeta = 1.0 - $optInK_1;
        }
        $lag = intdiv(($optInTimePeriod - 1), 2);
        $lookbackTotal = CTrader_Module_Lookback::zlemaLookback($optInTimePeriod);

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
            while ($today <= $endIdx) {
                $outReal[$outIdx++] = $inReal[$today++];
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;

        $trailingIdx = $startIdx - $lookbackTotal;
        $today = $trailingIdx + $lag;
        $i = $optInTimePeriod;
        $tempReal = 0.0;
        while ($i-- > 0) {
            $tempReal += 2.0 * $inReal[$today] - $inReal[$trailingIdx];
            $today += 1;
            $trailingIdx += 1;
        }
        $prevMA = $tempReal / $optInTimePeriod;
        while ($today <= $startIdx) {
            $prevMA = static::fma($emaBeta, $prevMA, $optInK_1 * (2.0 * $inReal[$today] - $inReal[$trailingIdx]));
            $today += 1;
            $trailingIdx += 1;
        }
        $outReal[0] = $prevMA;
        $outIdx = 1;
        while ($today <= $endIdx) {
            $prevMA = static::fma($emaBeta, $prevMA, $optInK_1 * (2.0 * $inReal[$today] - $inReal[$trailingIdx]));
            $today += 1;
            $trailingIdx += 1;
            $outReal[$outIdx++] = $prevMA;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
