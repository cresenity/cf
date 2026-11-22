<?php

/**
 * Class Core.
 */
class CTrader_ModuleAbstract {
    /**
     * @var int
     */
    public static $compatibility = CTrader::COMPATIBILITY_DEFAULT;

    /**
     * @var int[]
     */
    protected static $unstablePeriod;

    /**
     * @var CandleSetting[]
     */
    protected static $candleSettings;

    /**
     * Core constructor.
     *
     * These settings would be set above, but are not allowed to be defaults for static variables.
     */
    public static function construct() {
        static::$candleSettings = [
            /* real body is long when it's longer than the average of the 10 previous candles' real body */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_BODY_LONG, CTrader_CandleSetting::RANGE_TYPE_REAL_BODY, 10, 1.),
            /* real body is very long when it's longer than 3 times the average of the 10 previous candles' real body */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_BODY_VERY_LONG, CTrader_CandleSetting::RANGE_TYPE_REAL_BODY, 10, 3.),
            /* real body is short when it's shorter than the average of the 10 previous candles' real bodies */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_BODY_SHORT, CTrader_CandleSetting::RANGE_TYPE_REAL_BODY, 10, 1.),
            /* real body is like doji's body when it's shorter than 10% the average of the 10 previous candles' high-low range */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_BODY_DOJI, CTrader_CandleSetting::RANGE_TYPE_HIGH_LOW, 10, 0.1),
            /* shadow is long when it's longer than the real body */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_SHADOW_LONG, CTrader_CandleSetting::RANGE_TYPE_REAL_BODY, 0, 1.),
            /* shadow is very long when it's longer than 2 times the real body */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, CTrader_CandleSetting::RANGE_TYPE_REAL_BODY, 0, 2.),
            /* shadow is short when it's shorter than half the average of the 10 previous candles' sum of shadows */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_SHADOW_SHORT, CTrader_CandleSetting::RANGE_TYPE_SHADOWS, 10, 1.),
            /* shadow is very short when it's shorter than 10% the average of the 10 previous candles' high-low range */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, CTrader_CandleSetting::RANGE_TYPE_HIGH_LOW, 10, 0.1),
            /* when measuring distance between parts of candles or width of gaps "near" means "<= 20% of the average of the 5 previous candles' high-low range" */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_NEAR, CTrader_CandleSetting::RANGE_TYPE_HIGH_LOW, 5, 0.2),
            /* when measuring distance between parts of candles or width of gaps "far" means ">= 60% of the average of the 5 previous candles' high-low range" */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_FAR, CTrader_CandleSetting::RANGE_TYPE_HIGH_LOW, 5, 0.6),
            /* when measuring distance between parts of candles or width of gaps "equal" means "<= 5% of the average of the 5 previous candles' high-low range" */
            new CTrader_CandleSetting(CTrader_CandleSetting::TYPE_EQUAL, CTrader_CandleSetting::RANGE_TYPE_HIGH_LOW, 5, 0.05),
        ];
        static::$unstablePeriod = \array_pad([], CTrader_Enum_UnstablePeriodFunctionID::COUNT, 0);
    }

    /**
     * @return array
     */
    protected static function double(int $size) {
        return \array_pad([], $size, 0.);
    }

    /**
     * Rentang candle ke-$i menurut jenis rentang pengaturan candle $setting.
     *
     * @param int $setting
     * @param int $i
     *
     * @return float
     */
    protected static function candleRange($setting, $i, array $inOpen, array $inHigh, array $inLow, array $inClose) {
        $rangeType = static::$candleSettings[$setting]->rangeType;
        if ($rangeType == CTrader_CandleSetting::RANGE_TYPE_REAL_BODY) {
            return abs((float) $inClose[$i] - (float) $inOpen[$i]);
        }
        if ($rangeType == CTrader_CandleSetting::RANGE_TYPE_HIGH_LOW) {
            return (float) $inHigh[$i] - (float) $inLow[$i];
        }
        if ($rangeType == CTrader_CandleSetting::RANGE_TYPE_SHADOWS) {
            $upper = (float) $inHigh[$i] - ($inClose[$i] >= $inOpen[$i] ? (float) $inClose[$i] : (float) $inOpen[$i]);
            $lower = ($inClose[$i] >= $inOpen[$i] ? (float) $inOpen[$i] : (float) $inClose[$i]) - (float) $inLow[$i];

            return $upper + $lower;
        }

        return 0;
    }

    /**
     * Rata-rata rentang candle berbobot faktor pengaturan $setting, dari jumlah $sum.
     *
     * @param int   $setting
     * @param float $sum
     * @param int   $i
     *
     * @return float
     */
    protected static function candleAverage($setting, $sum, $i, array $inOpen, array $inHigh, array $inLow, array $inClose) {
        $candle = static::$candleSettings[$setting];
        $average = $candle->avgPeriod != 0.0 ? $sum / $candle->avgPeriod : static::candleRange($setting, $i, $inOpen, $inHigh, $inLow, $inClose);

        return $candle->factor * $average / ($candle->rangeType == CTrader_CandleSetting::RANGE_TYPE_SHADOWS ? 2.0 : 1.0);
    }

    /**
     * Perkalian-tambah a * b + c.
     *
     * @param float $a
     * @param float $b
     * @param float $c
     *
     * @return float
     */
    protected static function fma($a, $b, $c) {
        return $a * $b + $c;
    }

    /**
     * @return int
     */
    protected static function validateStartEndIndexes(int $startIdx, int $endIdx) {
        if ($startIdx < 0) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    //@codingStandardsIgnoreStart
    protected static function TA_INT_PO(int $startIdx, int $endIdx, array $inReal, int $optInFastPeriod, int $optInSlowPeriod, int $optInMethod_2, int &$outBegIdx, int &$outNBElement, array &$outReal, array &$tempBuffer, bool $doPercentageOutput): int {
        //@codingStandardsIgnoreEnd
        $outBegIdx1 = 0;
        $outNbElement1 = 0;
        $outBegIdx2 = 0;
        $outNbElement2 = 0;
        if ($optInSlowPeriod < $optInFastPeriod) {
            $tempInteger = $optInSlowPeriod;
            $optInSlowPeriod = $optInFastPeriod;
            $optInFastPeriod = $tempInteger;
        }
        $ReturnCode = CTrader_Module_OverlapStudies::movingAverage($startIdx, $endIdx, $inReal, $optInFastPeriod, $optInMethod_2, $outBegIdx2, $outNbElement2, $tempBuffer);
        if ($ReturnCode == CTrader_ReturnCode::SUCCESS) {
            $ReturnCode = CTrader_Module_OverlapStudies::movingAverage($startIdx, $endIdx, $inReal, $optInSlowPeriod, $optInMethod_2, $outBegIdx1, $outNbElement1, $outReal);
            if ($ReturnCode == CTrader_ReturnCode::SUCCESS) {
                $tempInteger = $outBegIdx1 - $outBegIdx2;
                if ($doPercentageOutput != 0) {
                    for ($i = 0, $j = $tempInteger; $i < $outNbElement1; $i++, $j++) {
                        $tempReal = $outReal[$i];
                        if (!(((-0.00000000000001) < $tempReal) && ($tempReal < 0.00000000000001))) {
                            $outReal[$i] = (($tempBuffer[$j] - $tempReal) / $tempReal) * 100.0;
                        } else {
                            $outReal[$i] = 0.0;
                        }
                    }
                } else {
                    for ($i = 0, $j = $tempInteger; $i < $outNbElement1; $i++, $j++) {
                        $outReal[$i] = $tempBuffer[$j] - $outReal[$i];
                    }
                }
                $outBegIdx = $outBegIdx1;
                $outNBElement = $outNbElement1;
            }
        }
        if ($ReturnCode != CTrader_ReturnCode::SUCCESS) {
            $outBegIdx = 0;
            $outNBElement = 0;
        }

        return $ReturnCode;
    }

    //@codingStandardsIgnoreStart
    protected static function TA_INT_MACD(int $startIdx, int $endIdx, array $inReal, int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod_2, int &$outBegIdx, int &$outNBElement, array &$outMACD, array &$outMACDSignal, array &$outMACDHist): int {
        //@codingStandardsIgnoreEnd
        //double[] $slowEMABuffer;
        //double[] $fastEMABuffer;
        //double $k1, $k2;
        //ReturnCode $ReturnCode;
        //int $tempInteger;
        $outBegIdx1 = 0;
        $outNbElement1 = 0;
        $outBegIdx2 = 0;
        $outNbElement2 = 0;
        //int $lookbackTotal, $lookbackSignal;
        //int $i;
        if ($optInSlowPeriod < $optInFastPeriod) {
            $tempInteger = $optInSlowPeriod;
            $optInSlowPeriod = $optInFastPeriod;
            $optInFastPeriod = $tempInteger;
        }
        if ($optInSlowPeriod != 0) {
            $k1 = ((double) 2.0 / ((double) ($optInSlowPeriod + 1)));
        } else {
            $optInSlowPeriod = 26;
            $k1 = (double) 0.075;
        }
        if ($optInFastPeriod != 0) {
            $k2 = ((double) 2.0 / ((double) ($optInFastPeriod + 1)));
        } else {
            $optInFastPeriod = 12;
            $k2 = (double) 0.15;
        }
        $lookbackSignal = CTrader_Module_Lookback::emaLookback($optInSignalPeriod_2);
        $lookbackTotal = $lookbackSignal;
        $lookbackTotal += CTrader_Module_Lookback::emaLookback($optInSlowPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $tempInteger = ($endIdx - $startIdx) + 1 + $lookbackSignal;
        $fastEMABuffer = static::double($tempInteger);
        $slowEMABuffer = static::double($tempInteger);
        $tempInteger = $startIdx - $lookbackSignal;
        $ReturnCode = static::TA_INT_EMA($tempInteger, $endIdx, $inReal, $optInSlowPeriod, $k1, $outBegIdx1, $outNbElement1, $slowEMABuffer);
        if ($ReturnCode != CTrader_ReturnCode::SUCCESS) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return $ReturnCode;
        }
        $ReturnCode = static::TA_INT_EMA($tempInteger, $endIdx, $inReal, $optInFastPeriod, $k2, $outBegIdx2, $outNbElement2, $fastEMABuffer);
        if ($ReturnCode != CTrader_ReturnCode::SUCCESS) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return $ReturnCode;
        }
        if (($outBegIdx1 != $tempInteger)
            || ($outBegIdx2 != $tempInteger)
            || ($outNbElement1 != $outNbElement2)
            || ($outNbElement1 != ($endIdx - $startIdx) + 1 + $lookbackSignal)
        ) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        for ($i = 0; $i < $outNbElement1; $i++) {
            $fastEMABuffer[$i] = $fastEMABuffer[$i] - $slowEMABuffer[$i];
        }
        //System::arraycopy($fastEMABuffer, $lookbackSignal, $outMACD, 0, ($endIdx - $startIdx) + 1);
        $outMACD = \array_slice($fastEMABuffer, $lookbackSignal, ($endIdx - $startIdx) + 1);
        $ReturnCode = static::TA_INT_EMA(0, $outNbElement1 - 1, $fastEMABuffer, $optInSignalPeriod_2, ((double) 2.0 / ((double) ($optInSignalPeriod_2 + 1))), $outBegIdx2, $outNbElement2, $outMACDSignal);
        if ($ReturnCode != CTrader_ReturnCode::SUCCESS) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return $ReturnCode;
        }
        for ($i = 0; $i < $outNbElement2; $i++) {
            $outMACDHist[$i] = $outMACD[$i] - $outMACDSignal[$i];
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outNbElement2;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Salin input mulai dari lookback-nya: perilaku TA-Lib 0.8.3 untuk moving average berperiode 1.
     */
    protected static function copyInput(int $startIdx, int $endIdx, array $inReal, int $lookbackTotal, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        $outBegIdx = 0;
        $outNBElement = 0;
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $outReal = [];
        for ($i = $startIdx; $i <= $endIdx; $i++) {
            $outReal[] = $inReal[$i];
        }
        $outBegIdx = $startIdx;
        $outNBElement = count($outReal);

        return CTrader_ReturnCode::SUCCESS;
    }

    //@codingStandardsIgnoreStart
    protected static function TA_INT_EMA(int $startIdx, int $endIdx, $inReal, int $optInTimePeriod, float $optInK_1, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        //@codingStandardsIgnoreEnd
        //double $tempReal, $prevMA;
        //int $i, $today, $outIdx, $lookbackTotal;
        $lookbackTotal = CTrader_Module_Lookback::emaLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        if ((static::$compatibility) == CTrader::COMPATIBILITY_DEFAULT) {
            $today = $startIdx - $lookbackTotal;
            $i = $optInTimePeriod;
            $tempReal = 0.0;
            while ($i-- > 0) {
                $tempReal += $inReal[$today++];
            }
            $prevMA = $tempReal / $optInTimePeriod;
        } else {
            $prevMA = $inReal[0];
            $today = 1;
        }
        while ($today <= $startIdx) {
            $prevMA = (($inReal[$today++] - $prevMA) * $optInK_1) + $prevMA;
        }
        $outReal[0] = $prevMA;
        $outIdx = 1;
        while ($today <= $endIdx) {
            $prevMA = (($inReal[$today++] - $prevMA) * $optInK_1) + $prevMA;
            $outReal[$outIdx++] = $prevMA;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    //@codingStandardsIgnoreStart
    protected static function TA_INT_SMA(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        //@codingStandardsIgnoreEnd
        //double $periodTotal, $tempReal;
        //int $i, $outIdx, $trailingIdx, $lookbackTotal;
        $lookbackTotal = ($optInTimePeriod - 1);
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
            $outReal[$outIdx++] = $tempReal / $optInTimePeriod;
        } while ($i <= $endIdx);
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    //@codingStandardsIgnoreStart
    protected static function TA_INT_stddev_using_precalc_ma(array $inReal, array &$inMovAvg, int $inMovAvgBegIdx, int $inMovAvgNbElement, int $timePeriod, array &$output): int {
        //@codingStandardsIgnoreEnd
        $begIdx = 0;
        $nbElement = 0;
        $variance = [];
        $returnCode = static::TA_INT_VAR($inMovAvgBegIdx, $inMovAvgBegIdx + $inMovAvgNbElement - 1, $inReal, $timePeriod, $begIdx, $nbElement, $variance);
        if ($returnCode != CTrader_ReturnCode::SUCCESS) {
            return $returnCode;
        }
        for ($outIdx = 0; $outIdx < $nbElement; $outIdx++) {
            $output[$outIdx] = ($variance[$outIdx] != 0.0) ? sqrt($variance[$outIdx]) : 0.0;
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    //@codingStandardsIgnoreStart
    protected static function TA_INT_VAR(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        //@codingStandardsIgnoreEnd
        $nbInitialElementNeeded = ($optInTimePeriod - 1);
        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        //jumlah digeser ke nilai jendela supaya bebas cancellation, dibangun ulang saat varians runtuh
        $invPeriod = 1.0 / $optInTimePeriod;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        $shift = $inReal[$trailingIdx];
        $periodTotal1 = 0.0;
        $periodTotal2 = 0.0;
        for ($j = $trailingIdx; $j < $startIdx; $j++) {
            $tempReal = $inReal[$j] - $shift;
            $periodTotal1 += $tempReal;
            $periodTotal2 += $tempReal * $tempReal;
        }
        $i = $startIdx;
        $outIdx = 0;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $peakTotal2 = $periodTotal2;
        do {
            $tempReal = $inReal[$i] - $shift;
            $periodTotal1 += $tempReal;
            $periodTotal2 += $tempReal * $tempReal;
            $peakTotal2 = ($periodTotal2 > $peakTotal2) ? $periodTotal2 : $peakTotal2;
            $meanValue1 = $periodTotal1 * $invPeriod;
            $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
            $tempReal = $inReal[$trailingIdx] - $shift;
            $periodTotal1 -= $tempReal;
            $periodTotal2 -= $tempReal * $tempReal;
            $trailingIdx++;
            $barsSinceReseed--;
            if ($variance < 0.000001 * ($peakTotal2 * $invPeriod) || $barsSinceReseed <= 0) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $i - $nbInitialElementNeeded;
                $tempReal = 0.0;
                for ($j = $windowStart; $j <= $i; $j++) {
                    $tempReal += $inReal[$j];
                }
                $shift = $tempReal * $invPeriod;
                static::shiftedTotals($inReal, $windowStart, $i, $shift, $periodTotal1, $periodTotal2);
                $meanValue1 = $periodTotal1 * $invPeriod;
                $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
                if ($variance < 0.000001 * ($periodTotal2 * $invPeriod)) {
                    $shift = $inReal[$i];
                    static::shiftedTotals($inReal, $windowStart, $i, $shift, $periodTotal1, $periodTotal2);
                    $meanValue1 = $periodTotal1 * $invPeriod;
                    $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;
                }
                $peakTotal2 = $periodTotal2;
                if ($variance < 0.000000000001 * ($periodTotal2 * $invPeriod)) {
                    $variance = 0.0;
                }
                $tempReal = $inReal[$windowStart] - $shift;
                $periodTotal1 -= $tempReal;
                $periodTotal2 -= $tempReal * $tempReal;
            }
            $outReal[$outIdx++] = $variance;
            $i++;
        } while ($i <= $endIdx);
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Jumlah simpangan dan kuadrat simpangan terhadap $shift untuk indeks $from..$to.
     *
     * @param float $total1
     * @param float $total2
     */
    protected static function shiftedTotals(array $inReal, int $from, int $to, float $shift, &$total1, &$total2) {
        $total1 = 0.0;
        $total2 = 0.0;
        for ($j = $from; $j <= $to; $j++) {
            $tempReal = $inReal[$j] - $shift;
            $total1 += $tempReal;
            $total2 += $tempReal * $tempReal;
        }
    }
}
