<?php

/**
 * Fungsi TA-Lib 0.8.3 grup PatternRecognition.
 */
class CTrader_Module_PatternRecognition extends CTrader_ModuleAbstract {
    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Two Crows (TA-Lib CDL2CROWS).
     */
    public static function cdl2Crows(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdl2CrowsLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && ((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && $inOpen[$i] < $inOpen[$i - 1]
                 && $inOpen[$i] > $inClose[$i - 1]
                 && $inClose[$i] > $inOpen[$i - 2]
                 && $inClose[$i] < $inClose[$i - 2]) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Three Black Crows (TA-Lib CDL3BLACKCROWS).
     */
    public static function cdl3BlackCrows(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowVeryShortPeriodTotal = [];

        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdl3BlackCrowsLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowVeryShortPeriodTotal[2] = 0;
        $ShadowVeryShortPeriodTotal[1] = 0;
        $ShadowVeryShortPeriodTotal[0] = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal[2] = $ShadowVeryShortPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[1] = $ShadowVeryShortPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[0] = $ShadowVeryShortPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1) == 1
                 && (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && $inOpen[$i - 1] < $inOpen[$i - 2]
                 && $inOpen[$i - 1] > $inClose[$i - 2]
                 && $inOpen[$i] < $inOpen[$i - 1]
                 && $inOpen[$i] > $inClose[$i - 1]
                 && $inHigh[$i - 3] > $inClose[$i - 2]
                 && $inClose[$i - 2] > $inClose[$i - 1]
                 && $inClose[$i - 1] > $inClose[$i]
                 && ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? $inOpen[$i - 2] : $inClose[$i - 2]) - $inLow[$i - 2]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inOpen[$i - 1] : $inClose[$i - 1]) - $inLow[$i - 1]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 2; $totIdx >= 0; $totIdx -= 1) {
                $ShadowVeryShortPeriodTotal[$totIdx] = $ShadowVeryShortPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Three Inside Up/Down (TA-Lib CDL3INSIDE).
     */
    public static function cdl3Inside(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdl3InsideLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - 1 - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if (((($inClose[$i - 1]) > ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1])) < ((($inClose[$i - 2]) > ($inOpen[$i - 2])) ? ($inClose[$i - 2]) : ($inOpen[$i - 2]))
                 && ((($inClose[$i - 1]) < ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1])) > ((($inClose[$i - 2]) < ($inOpen[$i - 2])) ? ($inClose[$i - 2]) : ($inOpen[$i - 2]))
                 && (((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                    && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                    && $inClose[$i] < $inOpen[$i - 2])
                  || ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                    && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                    && $inClose[$i] > $inOpen[$i - 2]))
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -(($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Three-Line Strike (TA-Lib CDL3LINESTRIKE).
     */
    public static function cdl3LineStrike(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $NearPeriodTotal = [];

        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdl3LineStrikeLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $NearPeriodTotal[3] = 0;
        $NearPeriodTotal[2] = 0;
        $NearTrailingIdx = $startIdx - $Near_avgPeriod;
        $i = $NearTrailingIdx;
        while ($i < $startIdx) {
            $NearPeriodTotal[3] = $NearPeriodTotal[3] + static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 3, $inOpen, $inHigh, $inLow, $inClose);
            $NearPeriodTotal[2] = $NearPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1) == (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1)
                 && (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -(($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1)
                 && $inOpen[$i - 2] >= ((($inOpen[$i - 3]) < ($inClose[$i - 3])) ? ($inOpen[$i - 3]) : ($inClose[$i - 3])) - static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[3], $i - 3, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i - 2] <= ((($inOpen[$i - 3]) > ($inClose[$i - 3])) ? ($inOpen[$i - 3]) : ($inClose[$i - 3])) + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[3], $i - 3, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i - 1] >= ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2])) - static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i - 1] <= ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2])) + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                    && $inClose[$i - 1] > $inClose[$i - 2]
                    && $inClose[$i - 2] > $inClose[$i - 3]
                    && $inOpen[$i] > $inClose[$i - 1]
                    && $inClose[$i] < $inOpen[$i - 3])
                  || ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                    && $inClose[$i - 1] < $inClose[$i - 2]
                    && $inClose[$i - 2] < $inClose[$i - 3]
                    && $inOpen[$i] < $inClose[$i - 1]
                    && $inClose[$i] > $inOpen[$i - 3]))) {
                $outInteger[$outIdx++] = (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 3; $totIdx >= 2; $totIdx -= 1) {
                $NearPeriodTotal[$totIdx] = $NearPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $NearTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Three Outside Up/Down (TA-Lib CDL3OUTSIDE).
     */
    public static function cdl3Outside(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdl3OutsideLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $i = $startIdx;

        $outIdx = 0;
        do {
            if (((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                  && (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                  && $inClose[$i - 1] > $inOpen[$i - 2]
                  && $inOpen[$i - 1] < $inClose[$i - 2]
                  && $inClose[$i] > $inClose[$i - 1])
                 || ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                  && (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                  && $inOpen[$i - 1] > $inClose[$i - 2]
                  && $inClose[$i - 1] < $inOpen[$i - 2]
                  && $inClose[$i] < $inClose[$i - 1])) {
                $outInteger[$outIdx++] = (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }
            $i += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Three Stars In The South (TA-Lib CDL3STARSINSOUTH).
     */
    public static function cdl3StarsInSouth(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowVeryShortPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $ShadowLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdl3StarsInSouthLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $ShadowLongPeriodTotal = 0;
        $ShadowLongTrailingIdx = $startIdx - $ShadowLong_avgPeriod;
        $ShadowVeryShortPeriodTotal[1] = 0;
        $ShadowVeryShortPeriodTotal[0] = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $BodyShortPeriodTotal = 0;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal[1] = $ShadowVeryShortPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[0] = $ShadowVeryShortPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? $inOpen[$i - 2] : $inClose[$i - 2]) - $inLow[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) < abs($inClose[$i - 2] - $inOpen[$i - 2])
                 && $inOpen[$i - 1] > $inClose[$i - 2]
                 && $inOpen[$i - 1] <= $inHigh[$i - 2]
                 && $inLow[$i - 1] < $inClose[$i - 2]
                 && $inLow[$i - 1] >= $inLow[$i - 2]
                 && ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inOpen[$i - 1] : $inClose[$i - 1]) - $inLow[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && $inLow[$i] > $inLow[$i - 1]
                 && $inHigh[$i] < $inHigh[$i - 1]) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 2, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongTrailingIdx - 2, $inOpen, $inHigh, $inLow, $inClose);
            for ($totIdx = 1; $totIdx >= 0; $totIdx -= 1) {
                $ShadowVeryShortPeriodTotal[$totIdx] = $ShadowVeryShortPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $ShadowLongTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Three Advancing White Soldiers (TA-Lib CDL3WHITESOLDIERS).
     */
    public static function cdl3WhiteSoldiers(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowVeryShortPeriodTotal = [];
        $NearPeriodTotal = [];
        $FarPeriodTotal = [];

        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $Far_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod;
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdl3WhiteSoldiersLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowVeryShortPeriodTotal[2] = 0;
        $ShadowVeryShortPeriodTotal[1] = 0;
        $ShadowVeryShortPeriodTotal[0] = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $NearPeriodTotal[2] = 0;
        $NearPeriodTotal[1] = 0;
        $NearPeriodTotal[0] = 0;
        $NearTrailingIdx = $startIdx - $Near_avgPeriod;
        $FarPeriodTotal[2] = 0;
        $FarPeriodTotal[1] = 0;
        $FarPeriodTotal[0] = 0;
        $FarTrailingIdx = $startIdx - $Far_avgPeriod;
        $BodyShortPeriodTotal = 0;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal[2] = $ShadowVeryShortPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[1] = $ShadowVeryShortPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[0] = $ShadowVeryShortPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $NearTrailingIdx;
        while ($i < $startIdx) {
            $NearPeriodTotal[2] = $NearPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $NearPeriodTotal[1] = $NearPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $FarTrailingIdx;
        while ($i < $startIdx) {
            $FarPeriodTotal[2] = $FarPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_FAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $FarPeriodTotal[1] = $FarPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_FAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                 && ($inHigh[$i - 2] - (($inClose[$i - 2] >= $inOpen[$i - 2]) ? $inClose[$i - 2] : $inOpen[$i - 2])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                 && ($inHigh[$i - 1] - (($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inClose[$i - 1] : $inOpen[$i - 1])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i] > $inClose[$i - 1]
                 && $inClose[$i - 1] > $inClose[$i - 2]
                 && $inOpen[$i - 1] > $inOpen[$i - 2]
                 && $inOpen[$i - 1] <= $inClose[$i - 2] + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] > $inOpen[$i - 1]
                 && $inOpen[$i] <= $inClose[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > abs($inClose[$i - 2] - $inOpen[$i - 2]) - static::candleAverage(CTrader_CandleSetting::TYPE_FAR, $FarPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > abs($inClose[$i - 1] - $inOpen[$i - 1]) - static::candleAverage(CTrader_CandleSetting::TYPE_FAR, $FarPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 2; $totIdx >= 0; $totIdx -= 1) {
                $ShadowVeryShortPeriodTotal[$totIdx] = $ShadowVeryShortPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            for ($totIdx = 2; $totIdx >= 1; $totIdx -= 1) {
                $FarPeriodTotal[$totIdx] = $FarPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_FAR, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_FAR, $FarTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
                $NearPeriodTotal[$totIdx] = $NearPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $NearTrailingIdx += 1;
            $FarTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Abandoned Baby (TA-Lib CDLABANDONEDBABY).
     */
    public static function cdlAbandonedBaby(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInPenetration, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 0.3;
        }
        elseif (!($optInPenetration >= 0e0 && $optInPenetration <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlAbandonedBabyLookback($optInPenetration);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyDojiPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $BodyDojiTrailingIdx = $startIdx - 1 - $BodyDoji_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if (abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                    && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                    && $inClose[$i] < $inClose[$i - 2] - abs($inClose[$i - 2] - $inOpen[$i - 2]) * $optInPenetration
                    && (($inLow[$i - 1] > $inHigh[$i - 2]) ? 1 : 0)
                    && (($inHigh[$i] < $inLow[$i - 1]) ? 1 : 0))
                  || ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                    && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                    && $inClose[$i] > static::fma(abs($inClose[$i - 2] - $inOpen[$i - 2]), $optInPenetration, $inClose[$i - 2])
                    && (($inHigh[$i - 1] < $inLow[$i - 2]) ? 1 : 0)
                    && (($inLow[$i] > $inHigh[$i - 1]) ? 1 : 0)))) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyDojiTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Advance Block (TA-Lib CDLADVANCEBLOCK).
     */
    public static function cdlAdvanceBlock(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowShortPeriodTotal = [];
        $ShadowLongPeriodTotal = [];
        $NearPeriodTotal = [];
        $FarPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $Far_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod;
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;
        $ShadowLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod;
        $ShadowShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlAdvanceBlockLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowShortPeriodTotal[2] = 0;
        $ShadowShortPeriodTotal[1] = 0;
        $ShadowShortPeriodTotal[0] = 0;
        $ShadowShortTrailingIdx = $startIdx - $ShadowShort_avgPeriod;
        $ShadowLongPeriodTotal[1] = 0;
        $ShadowLongPeriodTotal[0] = 0;
        $ShadowLongTrailingIdx = $startIdx - $ShadowLong_avgPeriod;
        $NearPeriodTotal[2] = 0;
        $NearPeriodTotal[1] = 0;
        $NearPeriodTotal[0] = 0;
        $NearTrailingIdx = $startIdx - $Near_avgPeriod;
        $FarPeriodTotal[2] = 0;
        $FarPeriodTotal[1] = 0;
        $FarPeriodTotal[0] = 0;
        $FarTrailingIdx = $startIdx - $Far_avgPeriod;
        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $ShadowShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowShortPeriodTotal[2] = $ShadowShortPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowShortPeriodTotal[1] = $ShadowShortPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowShortPeriodTotal[0] = $ShadowShortPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowLongPeriodTotal[1] = $ShadowLongPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowLongPeriodTotal[0] = $ShadowLongPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $NearTrailingIdx;
        while ($i < $startIdx) {
            $NearPeriodTotal[2] = $NearPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $NearPeriodTotal[1] = $NearPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $FarTrailingIdx;
        while ($i < $startIdx) {
            $FarPeriodTotal[2] = $FarPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_FAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $FarPeriodTotal[1] = $FarPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_FAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && $inClose[$i] > $inClose[$i - 1]
                 && $inClose[$i - 1] > $inClose[$i - 2]
                 && $inOpen[$i - 1] > $inOpen[$i - 2]
                 && $inOpen[$i - 1] <= $inClose[$i - 2] + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] > $inOpen[$i - 1]
                 && $inOpen[$i] <= $inClose[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i - 2] - (($inClose[$i - 2] >= $inOpen[$i - 2]) ? $inClose[$i - 2] : $inOpen[$i - 2])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowShortPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && ((abs($inClose[$i - 1] - $inOpen[$i - 1]) < abs($inClose[$i - 2] - $inOpen[$i - 2]) - static::candleAverage(CTrader_CandleSetting::TYPE_FAR, $FarPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                    && abs($inClose[$i] - $inOpen[$i]) < abs($inClose[$i - 1] - $inOpen[$i - 1]) + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose))
                  || abs($inClose[$i] - $inOpen[$i]) < abs($inClose[$i - 1] - $inOpen[$i - 1]) - static::candleAverage(CTrader_CandleSetting::TYPE_FAR, $FarPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                  || (abs($inClose[$i] - $inOpen[$i]) < abs($inClose[$i - 1] - $inOpen[$i - 1])
                    && abs($inClose[$i - 1] - $inOpen[$i - 1]) < abs($inClose[$i - 2] - $inOpen[$i - 2])
                    && (($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                     || ($inHigh[$i - 1] - (($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inClose[$i - 1] : $inOpen[$i - 1])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)))
                  || (abs($inClose[$i] - $inOpen[$i]) < abs($inClose[$i - 1] - $inOpen[$i - 1])
                    && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)))) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 2; $totIdx >= 0; $totIdx -= 1) {
                $ShadowShortPeriodTotal[$totIdx] = $ShadowShortPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            for ($totIdx = 1; $totIdx >= 0; $totIdx -= 1) {
                $ShadowLongPeriodTotal[$totIdx] = $ShadowLongPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            for ($totIdx = 2; $totIdx >= 1; $totIdx -= 1) {
                $FarPeriodTotal[$totIdx] = $FarPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_FAR, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_FAR, $FarTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
                $NearPeriodTotal[$totIdx] = $NearPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 2, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $ShadowShortTrailingIdx += 1;
            $ShadowLongTrailingIdx += 1;
            $NearTrailingIdx += 1;
            $FarTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Belt-hold (TA-Lib CDLBELTHOLD).
     */
    public static function cdlBeltHold(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlBeltHoldLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                    && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose))
                  || ((($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                    && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)))) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Breakaway (TA-Lib CDLBREAKAWAY).
     */
    public static function cdlBreakaway(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlBreakawayLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 4, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) == (($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1)
                 && (($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1) == (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1)
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -(($inClose[$i] >= $inOpen[$i]) ? 1 : -1)
                 && abs($inClose[$i - 4] - $inOpen[$i - 4]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 4, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) == -1
                    && ((((($inOpen[$i - 3]) > ($inClose[$i - 3])) ? ($inOpen[$i - 3]) : ($inClose[$i - 3])) < ((($inOpen[$i - 4]) < ($inClose[$i - 4])) ? ($inOpen[$i - 4]) : ($inClose[$i - 4]))) ? 1 : 0)
                    && $inHigh[$i - 2] < $inHigh[$i - 3]
                    && $inLow[$i - 2] < $inLow[$i - 3]
                    && $inHigh[$i - 1] < $inHigh[$i - 2]
                    && $inLow[$i - 1] < $inLow[$i - 2]
                    && $inClose[$i] > $inOpen[$i - 3]
                    && $inClose[$i] < $inClose[$i - 4])
                  || ((($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) == 1
                    && ((((($inOpen[$i - 3]) < ($inClose[$i - 3])) ? ($inOpen[$i - 3]) : ($inClose[$i - 3])) > ((($inOpen[$i - 4]) > ($inClose[$i - 4])) ? ($inOpen[$i - 4]) : ($inClose[$i - 4]))) ? 1 : 0)
                    && $inHigh[$i - 2] > $inHigh[$i - 3]
                    && $inLow[$i - 2] > $inLow[$i - 3]
                    && $inHigh[$i - 1] > $inHigh[$i - 2]
                    && $inLow[$i - 1] > $inLow[$i - 2]
                    && $inClose[$i] < $inOpen[$i - 3]
                    && $inClose[$i] > $inClose[$i - 4]))) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 4, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 4, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Closing Marubozu (TA-Lib CDLCLOSINGMARUBOZU).
     */
    public static function cdlClosingMarubozu(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlClosingMarubozuLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                    && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose))
                  || ((($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                    && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)))) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Concealing Baby Swallow (TA-Lib CDLCONCEALBABYSWALL).
     */
    public static function cdlConcealBabysWall(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowVeryShortPeriodTotal = [];

        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlConcealBabysWallLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowVeryShortPeriodTotal[3] = 0;
        $ShadowVeryShortPeriodTotal[2] = 0;
        $ShadowVeryShortPeriodTotal[1] = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal[3] = $ShadowVeryShortPeriodTotal[3] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 3, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[2] = $ShadowVeryShortPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[1] = $ShadowVeryShortPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1) == -1
                 && (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && ((($inClose[$i - 3] >= $inOpen[$i - 3]) ? $inOpen[$i - 3] : $inClose[$i - 3]) - $inLow[$i - 3]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[3], $i - 3, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i - 3] - (($inClose[$i - 3] >= $inOpen[$i - 3]) ? $inClose[$i - 3] : $inOpen[$i - 3])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[3], $i - 3, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? $inOpen[$i - 2] : $inClose[$i - 2]) - $inLow[$i - 2]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i - 2] - (($inClose[$i - 2] >= $inOpen[$i - 2]) ? $inClose[$i - 2] : $inOpen[$i - 2])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && ((((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                 && ($inHigh[$i - 1] - (($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inClose[$i - 1] : $inOpen[$i - 1])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inHigh[$i - 1] > $inClose[$i - 2]
                 && $inHigh[$i] > $inHigh[$i - 1]
                 && $inLow[$i] < $inLow[$i - 1]) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 3; $totIdx >= 1; $totIdx -= 1) {
                $ShadowVeryShortPeriodTotal[$totIdx] = $ShadowVeryShortPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Counterattack (TA-Lib CDLCOUNTERATTACK).
     */
    public static function cdlCounterAttack(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLongPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlCounterAttackLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $EqualPeriodTotal = 0;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $BodyLongPeriodTotal[1] = 0;
        $BodyLongPeriodTotal[0] = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal[1] = $BodyLongPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal[0] = $BodyLongPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -(($inClose[$i] >= $inOpen[$i]) ? 1 : -1)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i] <= $inClose[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i] >= $inClose[$i - 1] - static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            for ($totIdx = 1; $totIdx >= 0; $totIdx -= 1) {
                $BodyLongPeriodTotal[$totIdx] = $BodyLongPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $EqualTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Dark Cloud Cover (TA-Lib CDLDARKCLOUDCOVER).
     */
    public static function cdlDarkCloudCover(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInPenetration, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 0.5;
        }
        elseif (!($optInPenetration >= 0e0 && $optInPenetration <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlDarkCloudCoverLookback($optInPenetration);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && $inOpen[$i] > $inHigh[$i - 1]
                 && $inClose[$i] > $inOpen[$i - 1]
                 && $inClose[$i] < $inClose[$i - 1] - abs($inClose[$i - 1] - $inOpen[$i - 1]) * $optInPenetration) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Doji (TA-Lib CDLDOJI).
     */
    public static function cdlDoji(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlDojiLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyDojiPeriodTotal = 0;
        $BodyDojiTrailingIdx = $startIdx - $BodyDoji_avgPeriod;
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyDojiTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Doji Star (TA-Lib CDLDOJISTAR).
     */
    public static function cdlDojiStar(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlDojiStarLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyDojiPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 1 - $BodyLong_avgPeriod;
        $BodyDojiTrailingIdx = $startIdx - $BodyDoji_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                    && ((((($inOpen[$i]) < ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) > ((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1]))) ? 1 : 0))
                  || ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                    && ((((($inOpen[$i]) > ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) < ((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1]))) ? 1 : 0)))) {
                $outInteger[$outIdx++] = -(($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyDojiTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Dragonfly Doji (TA-Lib CDLDRAGONFLYDOJI).
     */
    public static function cdlDragonflyDoji(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlDragonflyDojiLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyDojiPeriodTotal = 0;
        $BodyDojiTrailingIdx = $startIdx - $BodyDoji_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyDojiTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Engulfing Pattern (TA-Lib CDLENGULFING).
     */
    public static function cdlEngulfing(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlEngulfingLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $i = $startIdx;

        $outIdx = 0;
        do {
            if (((($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                  && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                  && (($inClose[$i] >= $inOpen[$i - 1]
                     && $inOpen[$i] < $inClose[$i - 1])
                    || ($inClose[$i] > $inOpen[$i - 1]
                     && $inOpen[$i] <= $inClose[$i - 1])))
                 || ((($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                  && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                  && (($inOpen[$i] >= $inClose[$i - 1]
                     && $inClose[$i] < $inOpen[$i - 1])
                    || ($inOpen[$i] > $inClose[$i - 1]
                     && $inClose[$i] <= $inOpen[$i - 1])))) {
                if ($inOpen[$i] != $inClose[$i - 1] && $inClose[$i] != $inOpen[$i - 1]) {
                    $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
                } else {
                    $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 80;
                }
            } else {
                $outInteger[$outIdx++] = 0;
            }
            $i += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Evening Doji Star (TA-Lib CDLEVENINGDOJISTAR).
     */
    public static function cdlEveningDojiStar(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInPenetration, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 0.3;
        }
        elseif (!($optInPenetration >= 0e0 && $optInPenetration <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlEveningDojiStarLookback($optInPenetration);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyDojiPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $BodyDojiTrailingIdx = $startIdx - 1 - $BodyDoji_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && ((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                 && $inClose[$i] < $inClose[$i - 2] - abs($inClose[$i - 2] - $inOpen[$i - 2]) * $optInPenetration
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyDojiTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Evening Star (TA-Lib CDLEVENINGSTAR).
     */
    public static function cdlEveningStar(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInPenetration, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 0.3;
        }
        elseif (!($optInPenetration >= 0e0 && $optInPenetration <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlEveningStarLookback($optInPenetration);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyShortPeriodTotal2 = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - 1 - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal2 += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i + 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && ((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                 && $inClose[$i] < $inClose[$i - 2] - abs($inClose[$i - 2] - $inOpen[$i - 2]) * $optInPenetration
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal2, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal2 += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx + 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Up/Down-gap side-by-side white lines (TA-Lib CDLGAPSIDESIDEWHITE).
     */
    public static function cdlGapSideSideWhite(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlGapSideSideWhiteLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $NearPeriodTotal = 0;
        $EqualPeriodTotal = 0;
        $NearTrailingIdx = $startIdx - $Near_avgPeriod;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $i = $NearTrailingIdx;
        while ($i < $startIdx) {
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if (((((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                    && ((((($inOpen[$i]) < ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0))
                  || (((((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                    && ((((($inOpen[$i]) > ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) < ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)))
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && abs($inClose[$i] - $inOpen[$i]) >= abs($inClose[$i - 1] - $inOpen[$i - 1]) - static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) <= abs($inClose[$i - 1] - $inOpen[$i - 1]) + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] >= $inOpen[$i - 1] - static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] <= $inOpen[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = ((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0) ? 100 : -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $NearTrailingIdx += 1;
            $EqualTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Gravestone Doji (TA-Lib CDLGRAVESTONEDOJI).
     */
    public static function cdlGravestoneDoji(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlGravestoneDojiLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyDojiPeriodTotal = 0;
        $BodyDojiTrailingIdx = $startIdx - $BodyDoji_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyDojiTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Hammer (TA-Lib CDLHAMMER).
     */
    public static function cdlHammer(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;
        $ShadowLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlHammerLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $ShadowLongPeriodTotal = 0;
        $ShadowLongTrailingIdx = $startIdx - $ShadowLong_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $NearPeriodTotal = 0;
        $NearTrailingIdx = $startIdx - 1 - $Near_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $NearTrailingIdx;
        while ($i < $startIdx - 1) {
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i]) < ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) <= $inLow[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
            $ShadowLongTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $NearTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Hanging Man (TA-Lib CDLHANGINGMAN).
     */
    public static function cdlHangingMan(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;
        $ShadowLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlHangingManLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $ShadowLongPeriodTotal = 0;
        $ShadowLongTrailingIdx = $startIdx - $ShadowLong_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $NearPeriodTotal = 0;
        $NearTrailingIdx = $startIdx - 1 - $Near_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $NearTrailingIdx;
        while ($i < $startIdx - 1) {
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i]) < ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) >= $inHigh[$i - 1] - static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
            $ShadowLongTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $NearTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Harami Pattern (TA-Lib CDLHARAMI).
     */
    public static function cdlHarami(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlHaramiLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 1 - $BodyLong_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if (abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                if (abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {

                    if (((($inClose[$i]) > ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) < ((($inClose[$i - 1]) > ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1])) && ((($inClose[$i]) < ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) > ((($inClose[$i - 1]) < ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1]))) {
                        $outInteger[$outIdx++] = -(($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) * 100;

                    } elseif (((($inClose[$i]) > ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) <= ((($inClose[$i - 1]) > ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1])) && ((($inClose[$i]) < ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) >= ((($inClose[$i - 1]) < ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1]))) {
                        $outInteger[$outIdx++] = -(($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) * 80;
                    } else {
                        $outInteger[$outIdx++] = 0;
                    }
                } else {
                    $outInteger[$outIdx++] = 0;
                }
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Harami Cross Pattern (TA-Lib CDLHARAMICROSS).
     */
    public static function cdlHaramiCross(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlHaramiCrossLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyDojiPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 1 - $BodyLong_avgPeriod;
        $BodyDojiTrailingIdx = $startIdx - $BodyDoji_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if (abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                if (abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                    if (((($inClose[$i]) > ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) < ((($inClose[$i - 1]) > ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1]))
                         && ((($inClose[$i]) < ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) > ((($inClose[$i - 1]) < ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1]))) {
                        $outInteger[$outIdx++] = -(($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) * 100;
                    } elseif (((($inClose[$i]) > ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) <= ((($inClose[$i - 1]) > ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1]))
                         && ((($inClose[$i]) < ($inOpen[$i])) ? ($inClose[$i]) : ($inOpen[$i])) >= ((($inClose[$i - 1]) < ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1]))) {
                        $outInteger[$outIdx++] = -(($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) * 80;
                    } else {
                        $outInteger[$outIdx++] = 0;
                    }
                } else {
                    $outInteger[$outIdx++] = 0;
                }
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyDojiTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * High-Wave Candle (TA-Lib CDLHIGHWAVE).
     */
    public static function cdlHighWave(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $ShadowVeryLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlHighWaveLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $ShadowPeriodTotal = 0;
        $ShadowTrailingIdx = $startIdx - $ShadowVeryLong_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowTrailingIdx;
        while ($i < $startIdx) {
            $ShadowPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $ShadowPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $ShadowPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $ShadowTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
            $ShadowTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Hikkake Pattern (TA-Lib CDLHIKKAKE).
     */
    public static function cdlHikkake(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $savedHigh = 0.0;
        $savedLow = 0.0;

        $lookbackTotal = CTrader_Module_Lookback::cdlHikkakeLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $cd = 0;
        $patternResult = 0;
        $i = $startIdx - 3;
        while ($i < $startIdx) {

            if ($inHigh[$i - 1] < $inHigh[$i - 2]
                 && $inLow[$i - 1] > $inLow[$i - 2]
                 && (($inHigh[$i] < $inHigh[$i - 1]
                    && $inLow[$i] < $inLow[$i - 1])
                  || ($inHigh[$i] > $inHigh[$i - 1]
                    && $inLow[$i] > $inLow[$i - 1]))) {
                $patternResult = 100 * (($inHigh[$i] < $inHigh[$i - 1]) ? 1 : -1);
                $savedHigh = $inHigh[$i - 1];
                $savedLow = $inLow[$i - 1];
                $cd = 4;
            } elseif ($cd > 0
                 && (($patternResult > 0
                    && $inClose[$i] > $savedHigh)
                  || ($patternResult < 0
                    && $inClose[$i] < $savedLow))) {
                $cd = 0;
            }
            if ($cd > 0) {
                $cd -= 1;
            }
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ($inHigh[$i - 1] < $inHigh[$i - 2]
                 && $inLow[$i - 1] > $inLow[$i - 2]
                 && (($inHigh[$i] < $inHigh[$i - 1]
                    && $inLow[$i] < $inLow[$i - 1])
                  || ($inHigh[$i] > $inHigh[$i - 1]
                    && $inLow[$i] > $inLow[$i - 1]))) {
                $patternResult = 100 * (($inHigh[$i] < $inHigh[$i - 1]) ? 1 : -1);
                $savedHigh = $inHigh[$i - 1];
                $savedLow = $inLow[$i - 1];
                $cd = 4;
                $outInteger[$outIdx++] = $patternResult;
            } elseif ($cd > 0
                 && (($patternResult > 0
                    && $inClose[$i] > $savedHigh)
                  || ($patternResult < 0
                    && $inClose[$i] < $savedLow))) {
                $outInteger[$outIdx++] = $patternResult + 100 * (($patternResult > 0) ? 1 : -1);
                $cd = 0;
            } else {
                $outInteger[$outIdx++] = 0;
            }
            if ($cd > 0) {
                $cd -= 1;
            }
            $i += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Modified Hikkake Pattern (TA-Lib CDLHIKKAKEMOD).
     */
    public static function cdlHikkakeMod(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlHikkakeModLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $NearPeriodTotal = 0;
        $NearTrailingIdx = $startIdx - 3 - $Near_avgPeriod;
        $i = $NearTrailingIdx;
        while ($i < $startIdx - 3) {
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $patternCount = 0;
        $patternResult = 0;
        $patternHigh = 0.0;
        $patternLow = 0.0;
        $i = $startIdx - 3;
        while ($i < $startIdx) {

            if ($inHigh[$i - 2] < $inHigh[$i - 3]
                 && $inLow[$i - 2] > $inLow[$i - 3]
                 && $inHigh[$i - 1] < $inHigh[$i - 2]
                 && $inLow[$i - 1] > $inLow[$i - 2]
                 && (($inHigh[$i] < $inHigh[$i - 1]
                    && $inLow[$i] < $inLow[$i - 1]
                    && $inClose[$i - 2] <= $inLow[$i - 2] + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose))
                  || ($inHigh[$i] > $inHigh[$i - 1]
                    && $inLow[$i] > $inLow[$i - 1]
                    && $inClose[$i - 2] >= $inHigh[$i - 2] - static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)))) {
                $patternResult = 100 * (($inHigh[$i] < $inHigh[$i - 1]) ? 1 : -1);
                $patternHigh = $inHigh[$i - 1];
                $patternLow = $inLow[$i - 1];
                $patternCount = 4;
            } elseif ($patternCount > 0
                 && (($patternResult > 0
                    && $inClose[$i] > $patternHigh)
                  || ($patternResult < 0
                    && $inClose[$i] < $patternLow))) {
                $patternCount = 0;
            }
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx - 2, $inOpen, $inHigh, $inLow, $inClose);
            $NearTrailingIdx += 1;
            if ($patternCount > 0) {
                $patternCount -= 1;
            }
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ($inHigh[$i - 2] < $inHigh[$i - 3]
                 && $inLow[$i - 2] > $inLow[$i - 3]
                 && $inHigh[$i - 1] < $inHigh[$i - 2]
                 && $inLow[$i - 1] > $inLow[$i - 2]
                 && (($inHigh[$i] < $inHigh[$i - 1]
                    && $inLow[$i] < $inLow[$i - 1]
                    && $inClose[$i - 2] <= $inLow[$i - 2] + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose))
                  || ($inHigh[$i] > $inHigh[$i - 1]
                    && $inLow[$i] > $inLow[$i - 1]
                    && $inClose[$i - 2] >= $inHigh[$i - 2] - static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)))) {
                $patternResult = 100 * (($inHigh[$i] < $inHigh[$i - 1]) ? 1 : -1);
                $patternHigh = $inHigh[$i - 1];
                $patternLow = $inLow[$i - 1];
                $patternCount = 4;
                $outInteger[$outIdx++] = $patternResult;
            } elseif ($patternCount > 0
                 && (($patternResult > 0
                    && $inClose[$i] > $patternHigh)
                  || ($patternResult < 0
                    && $inClose[$i] < $patternLow))) {
                $outInteger[$outIdx++] = $patternResult + 100 * (($patternResult > 0) ? 1 : -1);
                $patternCount = 0;
            } else {
                $outInteger[$outIdx++] = 0;
            }
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx - 2, $inOpen, $inHigh, $inLow, $inClose);
            $NearTrailingIdx += 1;
            if ($patternCount > 0) {
                $patternCount -= 1;
            }
            $i += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Homing Pigeon (TA-Lib CDLHOMINGPIGEON).
     */
    public static function cdlHomingPigeon(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlHomingPigeonLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] < $inOpen[$i - 1]
                 && $inClose[$i] > $inClose[$i - 1]) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Identical Three Crows (TA-Lib CDLIDENTICAL3CROWS).
     */
    public static function cdlIdentical3Crows(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowVeryShortPeriodTotal = [];
        $EqualPeriodTotal = [];

        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlIdentical3CrowsLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowVeryShortPeriodTotal[2] = 0;
        $ShadowVeryShortPeriodTotal[1] = 0;
        $ShadowVeryShortPeriodTotal[0] = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $EqualPeriodTotal[2] = 0;
        $EqualPeriodTotal[1] = 0;
        $EqualPeriodTotal[0] = 0;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal[2] = $ShadowVeryShortPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[1] = $ShadowVeryShortPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[0] = $ShadowVeryShortPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal[2] = $EqualPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $EqualPeriodTotal[1] = $EqualPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? $inOpen[$i - 2] : $inClose[$i - 2]) - $inLow[$i - 2]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inOpen[$i - 1] : $inClose[$i - 1]) - $inLow[$i - 1]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i - 2] > $inClose[$i - 1]
                 && $inClose[$i - 1] > $inClose[$i]
                 && $inOpen[$i - 1] <= $inClose[$i - 2] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i - 1] >= $inClose[$i - 2] - static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] <= $inClose[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] >= $inClose[$i - 1] - static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 2; $totIdx >= 0; $totIdx -= 1) {
                $ShadowVeryShortPeriodTotal[$totIdx] = $ShadowVeryShortPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            for ($totIdx = 2; $totIdx >= 1; $totIdx -= 1) {
                $EqualPeriodTotal[$totIdx] = $EqualPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $EqualTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * In-Neck Pattern (TA-Lib CDLINNECK).
     */
    public static function cdlInNeck(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlInNeckLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $EqualPeriodTotal = 0;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && $inOpen[$i] < $inLow[$i - 1]
                 && $inClose[$i] <= $inClose[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i] >= $inClose[$i - 1]) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $EqualTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Inverted Hammer (TA-Lib CDLINVERTEDHAMMER).
     */
    public static function cdlInvertedHammer(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $ShadowLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlInvertedHammerLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $ShadowLongPeriodTotal = 0;
        $ShadowLongTrailingIdx = $startIdx - $ShadowLong_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $outIdx = 0;
        do {
            if (((((($inOpen[$i]) > ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) < ((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1]))) ? 1 : 0)
                 && abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
            $ShadowLongTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Kicking (TA-Lib CDLKICKING).
     */
    public static function cdlKicking(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowVeryShortPeriodTotal = [];
        $BodyLongPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlKickingLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowVeryShortPeriodTotal[1] = 0;
        $ShadowVeryShortPeriodTotal[0] = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $BodyLongPeriodTotal[1] = 0;
        $BodyLongPeriodTotal[0] = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal[1] = $ShadowVeryShortPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[0] = $ShadowVeryShortPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal[1] = $BodyLongPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal[0] = $BodyLongPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -(($inClose[$i] >= $inOpen[$i]) ? 1 : -1)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i - 1] - (($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inClose[$i - 1] : $inOpen[$i - 1])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inOpen[$i - 1] : $inClose[$i - 1]) - $inLow[$i - 1]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                    && (($inLow[$i] > $inHigh[$i - 1]) ? 1 : 0))
                  || ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                    && (($inHigh[$i] < $inLow[$i - 1]) ? 1 : 0)))) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 1; $totIdx >= 0; $totIdx -= 1) {
                $BodyLongPeriodTotal[$totIdx] = $BodyLongPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
                $ShadowVeryShortPeriodTotal[$totIdx] = $ShadowVeryShortPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Kicking - bull/bear determined by the longer marubozu (TA-Lib CDLKICKINGBYLENGTH).
     */
    public static function cdlKickingByLength(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowVeryShortPeriodTotal = [];
        $BodyLongPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlKickingByLengthLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowVeryShortPeriodTotal[1] = 0;
        $ShadowVeryShortPeriodTotal[0] = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $BodyLongPeriodTotal[1] = 0;
        $BodyLongPeriodTotal[0] = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal[1] = $ShadowVeryShortPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal[0] = $ShadowVeryShortPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal[1] = $BodyLongPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal[0] = $BodyLongPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -(($inClose[$i] >= $inOpen[$i]) ? 1 : -1)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i - 1] - (($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inClose[$i - 1] : $inOpen[$i - 1])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inOpen[$i - 1] : $inClose[$i - 1]) - $inLow[$i - 1]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                    && (($inLow[$i] > $inHigh[$i - 1]) ? 1 : 0))
                  || ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                    && (($inHigh[$i] < $inLow[$i - 1]) ? 1 : 0)))) {
                $outInteger[$outIdx++] = (($inClose[(abs($inClose[$i] - $inOpen[$i]) > abs($inClose[$i - 1] - $inOpen[$i - 1])) ? $i : $i - 1] >= $inOpen[(abs($inClose[$i] - $inOpen[$i]) > abs($inClose[$i - 1] - $inOpen[$i - 1])) ? $i : $i - 1]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 1; $totIdx >= 0; $totIdx -= 1) {
                $BodyLongPeriodTotal[$totIdx] = $BodyLongPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
                $ShadowVeryShortPeriodTotal[$totIdx] = $ShadowVeryShortPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Ladder Bottom (TA-Lib CDLLADDERBOTTOM).
     */
    public static function cdlLadderBottom(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlLadderBottomLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) == -1
                 && (($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1) == -1
                 && (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && $inOpen[$i - 4] > $inOpen[$i - 3]
                 && $inOpen[$i - 3] > $inOpen[$i - 2]
                 && $inClose[$i - 4] > $inClose[$i - 3]
                 && $inClose[$i - 3] > $inClose[$i - 2]
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && ($inHigh[$i - 1] - (($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inClose[$i - 1] : $inOpen[$i - 1])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && $inOpen[$i] > $inOpen[$i - 1]
                 && $inClose[$i] > $inHigh[$i - 1]) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Long Legged Doji (TA-Lib CDLLONGLEGGEDDOJI).
     */
    public static function cdlLongLeggedDoji(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $ShadowLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlLongLeggedDojiLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyDojiPeriodTotal = 0;
        $BodyDojiTrailingIdx = $startIdx - $BodyDoji_avgPeriod;
        $ShadowLongPeriodTotal = 0;
        $ShadowLongTrailingIdx = $startIdx - $ShadowLong_avgPeriod;
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && (((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) || ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose))) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyDojiTrailingIdx += 1;
            $ShadowLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Long Line Candle (TA-Lib CDLLONGLINE).
     */
    public static function cdlLongLine(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $ShadowShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlLongLineLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $ShadowPeriodTotal = 0;
        $ShadowTrailingIdx = $startIdx - $ShadowShort_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowTrailingIdx;
        while ($i < $startIdx) {
            $ShadowPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
            $ShadowTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Marubozu (TA-Lib CDLMARUBOZU).
     */
    public static function cdlMarubozu(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlMarubozuLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Matching Low (TA-Lib CDLMATCHINGLOW).
     */
    public static function cdlMatchingLow(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlMatchingLowLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $EqualPeriodTotal = 0;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && $inClose[$i] <= $inClose[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i] >= $inClose[$i - 1] - static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $EqualTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Mat Hold (TA-Lib CDLMATHOLD).
     */
    public static function cdlMatHold(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInPenetration, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 0.5;
        }
        elseif (!($optInPenetration >= 0e0 && $optInPenetration <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlMatHoldLookback($optInPenetration);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal[4] = 0;
        $BodyPeriodTotal[3] = 0;
        $BodyPeriodTotal[2] = 0;
        $BodyPeriodTotal[1] = 0;
        $BodyPeriodTotal[0] = 0;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal[3] = $BodyPeriodTotal[3] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 3, $inOpen, $inHigh, $inLow, $inClose);
            $BodyPeriodTotal[2] = $BodyPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $BodyPeriodTotal[1] = $BodyPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal[4] = $BodyPeriodTotal[4] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 4, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) == 1
                 && (($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && ((((($inOpen[$i - 3]) < ($inClose[$i - 3])) ? ($inOpen[$i - 3]) : ($inClose[$i - 3])) > ((($inOpen[$i - 4]) > ($inClose[$i - 4])) ? ($inOpen[$i - 4]) : ($inClose[$i - 4]))) ? 1 : 0)
                 && ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2])) < $inClose[$i - 4]
                 && ((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < $inClose[$i - 4]
                 && ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2])) > $inClose[$i - 4] - abs($inClose[$i - 4] - $inOpen[$i - 4]) * $optInPenetration
                 && ((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > $inClose[$i - 4] - abs($inClose[$i - 4] - $inOpen[$i - 4]) * $optInPenetration
                 && ((($inClose[$i - 2]) > ($inOpen[$i - 2])) ? ($inClose[$i - 2]) : ($inOpen[$i - 2])) < $inOpen[$i - 3]
                 && ((($inClose[$i - 1]) > ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1])) < ((($inClose[$i - 2]) > ($inOpen[$i - 2])) ? ($inClose[$i - 2]) : ($inOpen[$i - 2]))
                 && $inOpen[$i] > $inClose[$i - 1]
                 && $inClose[$i] > (((((($inHigh[$i - 3]) > ($inHigh[$i - 2])) ? ($inHigh[$i - 3]) : ($inHigh[$i - 2]))) > ($inHigh[$i - 1])) ? (((($inHigh[$i - 3]) > ($inHigh[$i - 2])) ? ($inHigh[$i - 3]) : ($inHigh[$i - 2]))) : ($inHigh[$i - 1]))
                 && abs($inClose[$i - 4] - $inOpen[$i - 4]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyPeriodTotal[4], $i - 4, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 3] - $inOpen[$i - 3]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal[3], $i - 3, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal[4] = $BodyPeriodTotal[4] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 4, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 4, $inOpen, $inHigh, $inLow, $inClose));
            for ($totIdx = 3; $totIdx >= 1; $totIdx -= 1) {
                $BodyPeriodTotal[$totIdx] = $BodyPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $BodyShortTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Morning Doji Star (TA-Lib CDLMORNINGDOJISTAR).
     */
    public static function cdlMorningDojiStar(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInPenetration, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 0.3;
        }
        elseif (!($optInPenetration >= 0e0 && $optInPenetration <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlMorningDojiStarLookback($optInPenetration);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyDojiPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $BodyDojiTrailingIdx = $startIdx - 1 - $BodyDoji_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && ((((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                 && $inClose[$i] > static::fma(abs($inClose[$i - 2] - $inOpen[$i - 2]), $optInPenetration, $inClose[$i - 2])
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyDojiTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Morning Star (TA-Lib CDLMORNINGSTAR).
     */
    public static function cdlMorningStar(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInPenetration, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 0.3;
        }
        elseif (!($optInPenetration >= 0e0 && $optInPenetration <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlMorningStarLookback($optInPenetration);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyShortPeriodTotal2 = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - 1 - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal2 += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i + 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && ((((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                 && $inClose[$i] > static::fma(abs($inClose[$i - 2] - $inOpen[$i - 2]), $optInPenetration, $inClose[$i - 2])
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal2, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal2 += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx + 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * On-Neck Pattern (TA-Lib CDLONNECK).
     */
    public static function cdlOnNeck(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlOnNeckLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $EqualPeriodTotal = 0;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && $inOpen[$i] < $inLow[$i - 1]
                 && $inClose[$i] <= $inLow[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i] >= $inLow[$i - 1] - static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $EqualTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Piercing Pattern (TA-Lib CDLPIERCING).
     */
    public static function cdlPiercing(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLongPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlPiercingLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal[1] = 0;
        $BodyLongPeriodTotal[0] = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal[1] = $BodyLongPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal[0] = $BodyLongPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] < $inLow[$i - 1]
                 && $inClose[$i] < $inOpen[$i - 1]
                 && $inClose[$i] > static::fma(abs($inClose[$i - 1] - $inOpen[$i - 1]), 0.5, $inClose[$i - 1])) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 1; $totIdx >= 0; $totIdx -= 1) {
                $BodyLongPeriodTotal[$totIdx] = $BodyLongPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $i += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Rickshaw Man (TA-Lib CDLRICKSHAWMAN).
     */
    public static function cdlRickshawMan(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;
        $ShadowLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlRickshawManLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyDojiPeriodTotal = 0;
        $BodyDojiTrailingIdx = $startIdx - $BodyDoji_avgPeriod;
        $ShadowLongPeriodTotal = 0;
        $ShadowLongTrailingIdx = $startIdx - $ShadowLong_avgPeriod;
        $NearPeriodTotal = 0;
        $NearTrailingIdx = $startIdx - $Near_avgPeriod;
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $NearTrailingIdx;
        while ($i < $startIdx) {
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inOpen[$i]) < ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) <= $inLow[$i] + ($inHigh[$i] - $inLow[$i]) / 2 + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                  && ((($inOpen[$i]) > ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) >= $inLow[$i] + ($inHigh[$i] - $inLow[$i]) / 2 - static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose))) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyDojiTrailingIdx += 1;
            $ShadowLongTrailingIdx += 1;
            $NearTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Rising/Falling Three Methods (TA-Lib CDLRISEFALL3METHODS).
     */
    public static function cdlRiseFall3Methods(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlRiseFall3MethodsLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal[4] = 0;
        $BodyPeriodTotal[3] = 0;
        $BodyPeriodTotal[2] = 0;
        $BodyPeriodTotal[1] = 0;
        $BodyPeriodTotal[0] = 0;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal[3] = $BodyPeriodTotal[3] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 3, $inOpen, $inHigh, $inLow, $inClose);
            $BodyPeriodTotal[2] = $BodyPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $BodyPeriodTotal[1] = $BodyPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal[4] = $BodyPeriodTotal[4] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 4, $inOpen, $inHigh, $inLow, $inClose);
            $BodyPeriodTotal[0] = $BodyPeriodTotal[0] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) == -(($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1)
                 && (($inClose[$i - 3] >= $inOpen[$i - 3]) ? 1 : -1) == (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1)
                 && (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1)
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -(($inClose[$i] >= $inOpen[$i]) ? 1 : -1)
                 && ((($inOpen[$i - 3]) < ($inClose[$i - 3])) ? ($inOpen[$i - 3]) : ($inClose[$i - 3])) < $inHigh[$i - 4]
                 && ((($inOpen[$i - 3]) > ($inClose[$i - 3])) ? ($inOpen[$i - 3]) : ($inClose[$i - 3])) > $inLow[$i - 4]
                 && ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2])) < $inHigh[$i - 4]
                 && ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2])) > $inLow[$i - 4]
                 && ((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < $inHigh[$i - 4]
                 && ((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > $inLow[$i - 4]
                 && $inClose[$i - 2] * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) < $inClose[$i - 3] * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1)
                 && $inClose[$i - 1] * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) < $inClose[$i - 2] * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1)
                 && $inOpen[$i] * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) > $inClose[$i - 1] * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1)
                 && $inClose[$i] * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1) > $inClose[$i - 4] * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1)
                 && abs($inClose[$i - 4] - $inOpen[$i - 4]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyPeriodTotal[4], $i - 4, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 3] - $inOpen[$i - 3]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal[3], $i - 3, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyPeriodTotal[0], $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100 * (($inClose[$i - 4] >= $inOpen[$i - 4]) ? 1 : -1);
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal[4] = $BodyPeriodTotal[4] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 4, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 4, $inOpen, $inHigh, $inLow, $inClose));
            for ($totIdx = 3; $totIdx >= 1; $totIdx -= 1) {
                $BodyPeriodTotal[$totIdx] = $BodyPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $BodyPeriodTotal[0] = $BodyPeriodTotal[0] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose));
            $i += 1;
            $BodyShortTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Separating Lines (TA-Lib CDLSEPARATINGLINES).
     */
    public static function cdlSeparatingLines(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlSeparatingLinesLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $EqualPeriodTotal = 0;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -(($inClose[$i] >= $inOpen[$i]) ? 1 : -1)
                 && $inOpen[$i] <= $inOpen[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] >= $inOpen[$i - 1] - static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && (((($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                    && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose))
                  || ((($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                    && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)))) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
            $EqualTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Shooting Star (TA-Lib CDLSHOOTINGSTAR).
     */
    public static function cdlShootingStar(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $ShadowLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlShootingStarLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $ShadowLongPeriodTotal = 0;
        $ShadowLongTrailingIdx = $startIdx - $ShadowLong_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $outIdx = 0;
        do {
            if (((((($inOpen[$i]) < ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) > ((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1]))) ? 1 : 0)
                 && abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_LONG, $ShadowLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
            $ShadowLongTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Short Line Candle (TA-Lib CDLSHORTLINE).
     */
    public static function cdlShortLine(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $ShadowShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlShortLineLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $ShadowPeriodTotal = 0;
        $ShadowTrailingIdx = $startIdx - $ShadowShort_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowTrailingIdx;
        while ($i < $startIdx) {
            $ShadowPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_SHORT, $ShadowTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
            $ShadowTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Spinning Top (TA-Lib CDLSPINNINGTOP).
     */
    public static function cdlSpinningTop(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlSpinningTopLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $outIdx = 0;
        do {
            if (($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) > abs($inClose[$i] - $inOpen[$i]) && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) > abs($inClose[$i] - $inOpen[$i]) && abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Stalled Pattern (TA-Lib CDLSTALLEDPATTERN).
     */
    public static function cdlStalledPattern(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLongPeriodTotal = [];
        $NearPeriodTotal = [];

        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlStalledPatternLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal[2] = 0;
        $BodyLongPeriodTotal[1] = 0;
        $BodyLongPeriodTotal[0] = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $BodyShortPeriodTotal = 0;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $NearPeriodTotal[2] = 0;
        $NearPeriodTotal[1] = 0;
        $NearPeriodTotal[0] = 0;
        $NearTrailingIdx = $startIdx - $Near_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal[2] = $BodyLongPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal[1] = $BodyLongPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $NearTrailingIdx;
        while ($i < $startIdx) {
            $NearPeriodTotal[2] = $NearPeriodTotal[2] + static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $NearPeriodTotal[1] = $NearPeriodTotal[1] + static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && $inClose[$i] > $inClose[$i - 1]
                 && $inClose[$i - 1] > $inClose[$i - 2]
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && ($inHigh[$i - 1] - (($inClose[$i - 1] >= $inOpen[$i - 1]) ? $inClose[$i - 1] : $inOpen[$i - 1])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i - 1] > $inOpen[$i - 2]
                 && $inOpen[$i - 1] <= $inClose[$i - 2] + static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[2], $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)
                 && $inOpen[$i] >= $inClose[$i - 1] - abs($inClose[$i] - $inOpen[$i]) - static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal[1], $i - 1, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            for ($totIdx = 2; $totIdx >= 1; $totIdx -= 1) {
                $BodyLongPeriodTotal[$totIdx] = $BodyLongPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
                $NearPeriodTotal[$totIdx] = $NearPeriodTotal[$totIdx] + (static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - $totIdx, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx - $totIdx, $inOpen, $inHigh, $inLow, $inClose));
            }
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $NearTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Stick Sandwich (TA-Lib CDLSTICKSANDWICH).
     */
    public static function cdlStickSandwich(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlStickSandwichLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $EqualPeriodTotal = 0;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 2, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && $inLow[$i - 1] > $inClose[$i - 2]
                 && $inClose[$i] <= $inClose[$i - 2] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i] >= $inClose[$i - 2] - static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - 2, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $EqualTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Takuri (Dragonfly Doji with very long lower shadow) (TA-Lib CDLTAKURI).
     */
    public static function cdlTakuri(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
        $ShadowVeryLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG]->avgPeriod;
        $ShadowVeryShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlTakuriLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyDojiPeriodTotal = 0;
        $BodyDojiTrailingIdx = $startIdx - $BodyDoji_avgPeriod;
        $ShadowVeryShortPeriodTotal = 0;
        $ShadowVeryShortTrailingIdx = $startIdx - $ShadowVeryShort_avgPeriod;
        $ShadowVeryLongPeriodTotal = 0;
        $ShadowVeryLongTrailingIdx = $startIdx - $ShadowVeryLong_avgPeriod;
        $i = $BodyDojiTrailingIdx;
        while ($i < $startIdx) {
            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryShortTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $ShadowVeryLongTrailingIdx;
        while ($i < $startIdx) {
            $ShadowVeryLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $outIdx = 0;
        do {
            if (abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ($inHigh[$i] - (($inClose[$i] >= $inOpen[$i]) ? $inClose[$i] : $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose) && ((($inClose[$i] >= $inOpen[$i]) ? $inOpen[$i] : $inClose[$i]) - $inLow[$i]) > static::candleAverage(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $ShadowVeryLongPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyDojiPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyDojiTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT, $ShadowVeryShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $ShadowVeryLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG, $ShadowVeryLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyDojiTrailingIdx += 1;
            $ShadowVeryShortTrailingIdx += 1;
            $ShadowVeryLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Tasuki Gap (TA-Lib CDLTASUKIGAP).
     */
    public static function cdlTasukiGap(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $Near_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlTasukiGapLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $NearPeriodTotal = 0;
        $NearTrailingIdx = $startIdx - $Near_avgPeriod;
        $i = $NearTrailingIdx;
        while ($i < $startIdx) {
            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                  && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == 1
                  && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                  && $inOpen[$i] < $inClose[$i - 1]
                  && $inOpen[$i] > $inOpen[$i - 1]
                  && $inClose[$i] < $inOpen[$i - 1]
                  && $inClose[$i] > ((($inClose[$i - 2]) > ($inOpen[$i - 2])) ? ($inClose[$i - 2]) : ($inOpen[$i - 2]))
                  && abs(abs($inClose[$i - 1] - $inOpen[$i - 1]) - abs($inClose[$i] - $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose))
                 || (((((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                  && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                  && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                  && $inOpen[$i] < $inOpen[$i - 1]
                  && $inOpen[$i] > $inClose[$i - 1]
                  && $inClose[$i] > $inOpen[$i - 1]
                  && $inClose[$i] < ((($inClose[$i - 2]) < ($inOpen[$i - 2])) ? ($inClose[$i - 2]) : ($inOpen[$i - 2]))
                  && abs(abs($inClose[$i - 1] - $inOpen[$i - 1]) - abs($inClose[$i] - $inOpen[$i])) < static::candleAverage(CTrader_CandleSetting::TYPE_NEAR, $NearPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose))) {
                $outInteger[$outIdx++] = (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $NearPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_NEAR, $NearTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $NearTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Thrusting Pattern (TA-Lib CDLTHRUSTING).
     */
    public static function cdlThrusting(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $Equal_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlThrustingLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $EqualPeriodTotal = 0;
        $EqualTrailingIdx = $startIdx - $Equal_avgPeriod;
        $BodyLongPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - $BodyLong_avgPeriod;
        $i = $EqualTrailingIdx;
        while ($i < $startIdx) {
            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && $inOpen[$i] < $inLow[$i - 1]
                 && $inClose[$i] > $inClose[$i - 1] + static::candleAverage(CTrader_CandleSetting::TYPE_EQUAL, $EqualPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && $inClose[$i] <= static::fma(abs($inClose[$i - 1] - $inOpen[$i - 1]), 0.5, $inClose[$i - 1])) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $EqualPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_EQUAL, $EqualTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx - 1, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $EqualTrailingIdx += 1;
            $BodyLongTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Tristar Pattern (TA-Lib CDLTRISTAR).
     */
    public static function cdlTristar(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyDoji_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlTristarLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyPeriodTotal = 0;
        $BodyTrailingIdx = $startIdx - 2 - $BodyDoji_avgPeriod;
        $i = $BodyTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }

        $i = $startIdx;
        $outIdx = 0;
        do {
            if (abs($inClose[$i - 2] - $inOpen[$i - 2]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx] = 0;
                if (((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                     && ((($inOpen[$i]) > ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) < ((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1]))) {
                    $outInteger[$outIdx] = -100;
                }
                if (((((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                     && ((($inOpen[$i]) < ($inClose[$i])) ? ($inOpen[$i]) : ($inClose[$i])) > ((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1]))) {
                    $outInteger[$outIdx] = 100;
                }
                $outIdx += 1;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_DOJI, $BodyTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Unique 3 River (TA-Lib CDLUNIQUE3RIVER).
     */
    public static function cdlUnique3River(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlUnique3RiverLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == 1
                 && $inClose[$i - 1] > $inClose[$i - 2]
                 && $inOpen[$i - 1] <= $inOpen[$i - 2]
                 && $inLow[$i - 1] < $inLow[$i - 2]
                 && $inOpen[$i] > $inLow[$i - 1]
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && abs($inClose[$i] - $inOpen[$i]) < static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i, $inOpen, $inHigh, $inLow, $inClose)) {
                $outInteger[$outIdx++] = 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Upside Gap Two Crows (TA-Lib CDLUPSIDEGAP2CROWS).
     */
    public static function cdlUpsideGap2Crows(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $BodyLong_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod;
        $BodyShort_avgPeriod = static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlUpsideGap2CrowsLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $BodyLongPeriodTotal = 0;
        $BodyShortPeriodTotal = 0;
        $BodyLongTrailingIdx = $startIdx - 2 - $BodyLong_avgPeriod;
        $BodyShortTrailingIdx = $startIdx - 1 - $BodyShort_avgPeriod;
        $i = $BodyLongTrailingIdx;
        while ($i < $startIdx - 2) {
            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $BodyShortTrailingIdx;
        while ($i < $startIdx - 1) {
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
        }
        $i = $startIdx;
        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                 && abs($inClose[$i - 2] - $inOpen[$i - 2]) > static::candleAverage(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongPeriodTotal, $i - 2, $inOpen, $inHigh, $inLow, $inClose)
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -1
                 && abs($inClose[$i - 1] - $inOpen[$i - 1]) <= static::candleAverage(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortPeriodTotal, $i - 1, $inOpen, $inHigh, $inLow, $inClose)
                 && ((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)
                 && (($inClose[$i] >= $inOpen[$i]) ? 1 : -1) == -1
                 && $inOpen[$i] > $inOpen[$i - 1]
                 && $inClose[$i] < $inClose[$i - 1]
                 && $inClose[$i] > $inClose[$i - 2]) {
                $outInteger[$outIdx++] = -100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $BodyLongPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $i - 2, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_LONG, $BodyLongTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $BodyShortPeriodTotal += static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $i - 1, $inOpen, $inHigh, $inLow, $inClose) - static::candleRange(CTrader_CandleSetting::TYPE_BODY_SHORT, $BodyShortTrailingIdx, $inOpen, $inHigh, $inLow, $inClose);
            $i += 1;
            $BodyLongTrailingIdx += 1;
            $BodyShortTrailingIdx += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Upside/Downside Gap Three Methods (TA-Lib CDLXSIDEGAP3METHODS).
     */
    public static function cdlXSideGap3Methods(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $lookbackTotal = CTrader_Module_Lookback::cdlXSideGap3MethodsLookback();

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $i = $startIdx;

        $outIdx = 0;
        do {
            if ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1)
                 && (($inClose[$i - 1] >= $inOpen[$i - 1]) ? 1 : -1) == -(($inClose[$i] >= $inOpen[$i]) ? 1 : -1)
                 && $inOpen[$i] < ((($inClose[$i - 1]) > ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1]))
                 && $inOpen[$i] > ((($inClose[$i - 1]) < ($inOpen[$i - 1])) ? ($inClose[$i - 1]) : ($inOpen[$i - 1]))
                 && $inClose[$i] < ((($inClose[$i - 2]) > ($inOpen[$i - 2])) ? ($inClose[$i - 2]) : ($inOpen[$i - 2]))
                 && $inClose[$i] > ((($inClose[$i - 2]) < ($inOpen[$i - 2])) ? ($inClose[$i - 2]) : ($inOpen[$i - 2]))
                 && (((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == 1
                    && ((((($inOpen[$i - 1]) < ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) > ((($inOpen[$i - 2]) > ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0))
                  || ((($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) == -1
                    && ((((($inOpen[$i - 1]) > ($inClose[$i - 1])) ? ($inOpen[$i - 1]) : ($inClose[$i - 1])) < ((($inOpen[$i - 2]) < ($inClose[$i - 2])) ? ($inOpen[$i - 2]) : ($inClose[$i - 2]))) ? 1 : 0)))) {
                $outInteger[$outIdx++] = (($inClose[$i - 2] >= $inOpen[$i - 2]) ? 1 : -1) * 100;
            } else {
                $outInteger[$outIdx++] = 0;
            }

            $i += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
