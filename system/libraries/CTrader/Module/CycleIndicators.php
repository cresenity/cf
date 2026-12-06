<?php

/**
 * Fungsi TA-Lib 0.8.3 grup CycleIndicators.
 */
class CTrader_Module_CycleIndicators extends CTrader_ModuleAbstract {
    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Hilbert Transform - Dominant Cycle Period (TA-Lib HT_DCPERIOD).
     */
    public static function htDcPeriod(int $startIdx, int $endIdx, array $inReal, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $detrender_Odd = [];
        $detrender_Even = [];

        $Q1_Odd = [];
        $Q1_Even = [];

        $jI_Odd = [];
        $jI_Even = [];

        $jQ_Odd = [];
        $jQ_Even = [];

        $Re = 0.0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $a = 0.0962;
        $b = 0.5769;

        $rad2Deg = 180.0 / (4.0 * atan(1));

        $lookbackTotal = CTrader_Module_Lookback::htDcPeriodLookback();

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
            $periodWMASub += $tempReal;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $tempReal * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;
        } while (--$i != 0);
        $hilbertIdx = 0;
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
        $period = 0.0;
        $outIdx = 0;
        $prevQ2 = 0.0;
        $prevI2 = $prevQ2;
        $Im = 0.0;
        $Re = $Im;
        $I1ForEvenPrev3 = 0.0;
        $I1ForOddPrev3 = $I1ForEvenPrev3;
        $I1ForEvenPrev2 = 0.0;
        $I1ForOddPrev2 = $I1ForEvenPrev2;
        $smoothPeriod = 0.0;

        while ($today <= $endIdx) {
            $adjustedPrevPeriod = static::fma(0.075, $period, 0.54);
            $todayValue = $inReal[$today];
            $periodWMASub += $todayValue;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $todayValue * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;
            if ($today % 2 == 0) {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Even[$hilbertIdx];
                $detrender_Even[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Even;
                $prev_detrender_Even = $b * $prev_detrender_input_Even;
                $detrender += $prev_detrender_Even;
                $prev_detrender_input_Even = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Even[$hilbertIdx];
                $Q1_Even[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Even;
                $prev_Q1_Even = $b * $prev_Q1_input_Even;
                $Q1 += $prev_Q1_Even;
                $prev_Q1_input_Even = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $I1ForEvenPrev3;
                $jI = -$jI_Even[$hilbertIdx];
                $jI_Even[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Even;
                $prev_jI_Even = $b * $prev_jI_input_Even;
                $jI += $prev_jI_Even;
                $prev_jI_input_Even = $I1ForEvenPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Even[$hilbertIdx];
                $jQ_Even[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Even;
                $prev_jQ_Even = $b * $prev_jQ_input_Even;
                $jQ += $prev_jQ_Even;
                $prev_jQ_input_Even = $Q1;
                $jQ *= $adjustedPrevPeriod;
                if (++$hilbertIdx == 3) {
                    $hilbertIdx = 0;
                }
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForEvenPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForOddPrev3 = $I1ForOddPrev2;
                $I1ForOddPrev2 = $detrender;
            } else {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Odd[$hilbertIdx];
                $detrender_Odd[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Odd;
                $prev_detrender_Odd = $b * $prev_detrender_input_Odd;
                $detrender += $prev_detrender_Odd;
                $prev_detrender_input_Odd = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Odd[$hilbertIdx];
                $Q1_Odd[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Odd;
                $prev_Q1_Odd = $b * $prev_Q1_input_Odd;
                $Q1 += $prev_Q1_Odd;
                $prev_Q1_input_Odd = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $I1ForOddPrev3;
                $jI = -$jI_Odd[$hilbertIdx];
                $jI_Odd[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Odd;
                $prev_jI_Odd = $b * $prev_jI_input_Odd;
                $jI += $prev_jI_Odd;
                $prev_jI_input_Odd = $I1ForOddPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Odd[$hilbertIdx];
                $jQ_Odd[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Odd;
                $prev_jQ_Odd = $b * $prev_jQ_input_Odd;
                $jQ += $prev_jQ_Odd;
                $prev_jQ_input_Odd = $Q1;
                $jQ *= $adjustedPrevPeriod;
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForOddPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForEvenPrev3 = $I1ForEvenPrev2;
                $I1ForEvenPrev2 = $detrender;
            }

            $Re = static::fma(0.8, $Re, 0.2 * (static::fma($I2, $prevI2, $Q2 * $prevQ2)));
            $Im = static::fma(0.8, $Im, 0.2 * ($I2 * $prevQ2 - $Q2 * $prevI2));
            $prevQ2 = $Q2;
            $prevI2 = $I2;
            $tempReal = $period;
            if ($Im != 0.0 && $Re != 0.0) {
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
            $period = static::fma(0.2, $period, 0.8 * $tempReal);
            $smoothPeriod = static::fma(0.67, $smoothPeriod, 0.33 * $period);
            if ($today >= $startIdx) {
                $outReal[$outIdx++] = $smoothPeriod;
            }

            $today += 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Hilbert Transform - Dominant Cycle Phase (TA-Lib HT_DCPHASE).
     */
    public static function htDcPhase(int $startIdx, int $endIdx, array $inReal, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $detrender_Odd = [];
        $detrender_Even = [];

        $Q1_Odd = [];
        $Q1_Even = [];

        $jI_Odd = [];
        $jI_Even = [];

        $jQ_Odd = [];
        $jQ_Even = [];

        $Re = 0.0;

        $local_smoothPrice = [];
        $smoothPrice = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $a = 0.0962;
        $b = 0.5769;

        $smoothPrice = [];
        $maxIdx_smoothPrice = 50 - 1;
        $smoothPrice_Idx = 0;

        $tempReal = atan(1);
        $rad2Deg = 45.0 / $tempReal;
        $constDeg2RadBy360 = $tempReal * 8.0;

        $lookbackTotal = CTrader_Module_Lookback::htDcPhaseLookback();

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
            $periodWMASub += $tempReal;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $tempReal * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;
        } while (--$i != 0);
        $hilbertIdx = 0;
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
        $period = 0.0;
        $outIdx = 0;
        $prevQ2 = 0.0;
        $prevI2 = $prevQ2;
        $Im = 0.0;
        $Re = $Im;
        $I1ForEvenPrev3 = 0.0;
        $I1ForOddPrev3 = $I1ForEvenPrev3;
        $I1ForEvenPrev2 = 0.0;
        $I1ForOddPrev2 = $I1ForEvenPrev2;
        $smoothPeriod = 0.0;
        for ($i = 0; $i < 50; $i += 1) {
            $smoothPrice[$i] = 0.0;
        }

        $DCPhase = 0.0;
        while ($today <= $endIdx) {
            $adjustedPrevPeriod = static::fma(0.075, $period, 0.54);
            $todayValue = $inReal[$today];
            $periodWMASub += $todayValue;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $todayValue * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;

            $smoothPrice[$smoothPrice_Idx] = $smoothedValue;
            if ($today % 2 == 0) {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Even[$hilbertIdx];
                $detrender_Even[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Even;
                $prev_detrender_Even = $b * $prev_detrender_input_Even;
                $detrender += $prev_detrender_Even;
                $prev_detrender_input_Even = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Even[$hilbertIdx];
                $Q1_Even[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Even;
                $prev_Q1_Even = $b * $prev_Q1_input_Even;
                $Q1 += $prev_Q1_Even;
                $prev_Q1_input_Even = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $I1ForEvenPrev3;
                $jI = -$jI_Even[$hilbertIdx];
                $jI_Even[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Even;
                $prev_jI_Even = $b * $prev_jI_input_Even;
                $jI += $prev_jI_Even;
                $prev_jI_input_Even = $I1ForEvenPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Even[$hilbertIdx];
                $jQ_Even[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Even;
                $prev_jQ_Even = $b * $prev_jQ_input_Even;
                $jQ += $prev_jQ_Even;
                $prev_jQ_input_Even = $Q1;
                $jQ *= $adjustedPrevPeriod;
                if (++$hilbertIdx == 3) {
                    $hilbertIdx = 0;
                }
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForEvenPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForOddPrev3 = $I1ForOddPrev2;
                $I1ForOddPrev2 = $detrender;
            } else {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Odd[$hilbertIdx];
                $detrender_Odd[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Odd;
                $prev_detrender_Odd = $b * $prev_detrender_input_Odd;
                $detrender += $prev_detrender_Odd;
                $prev_detrender_input_Odd = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Odd[$hilbertIdx];
                $Q1_Odd[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Odd;
                $prev_Q1_Odd = $b * $prev_Q1_input_Odd;
                $Q1 += $prev_Q1_Odd;
                $prev_Q1_input_Odd = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $I1ForOddPrev3;
                $jI = -$jI_Odd[$hilbertIdx];
                $jI_Odd[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Odd;
                $prev_jI_Odd = $b * $prev_jI_input_Odd;
                $jI += $prev_jI_Odd;
                $prev_jI_input_Odd = $I1ForOddPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Odd[$hilbertIdx];
                $jQ_Odd[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Odd;
                $prev_jQ_Odd = $b * $prev_jQ_input_Odd;
                $jQ += $prev_jQ_Odd;
                $prev_jQ_input_Odd = $Q1;
                $jQ *= $adjustedPrevPeriod;
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForOddPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForEvenPrev3 = $I1ForEvenPrev2;
                $I1ForEvenPrev2 = $detrender;
            }

            $Re = static::fma(0.8, $Re, 0.2 * (static::fma($I2, $prevI2, $Q2 * $prevQ2)));
            $Im = static::fma(0.8, $Im, 0.2 * ($I2 * $prevQ2 - $Q2 * $prevI2));
            $prevQ2 = $Q2;
            $prevI2 = $I2;
            $tempReal = $period;
            if ($Im != 0.0 && $Re != 0.0) {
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
            $period = static::fma(0.2, $period, 0.8 * $tempReal);
            $smoothPeriod = static::fma(0.67, $smoothPeriod, 0.33 * $period);

            $DCPeriod = $smoothPeriod + 0.5;

            if ($DCPeriod >= 0.0) {
                $DCPeriodInt = (int) $DCPeriod;
            } else {
                $DCPeriodInt = 0;
            }
            $realPart = 0.0;
            $imagPart = 0.0;

            $idx = $smoothPrice_Idx;
            for ($i = 0; $i < $DCPeriodInt; $i += 1) {
                $tempReal = (float) $i * $constDeg2RadBy360 / (float) $DCPeriodInt;
                $tempReal2 = $smoothPrice[$idx];
                $realPart += sin($tempReal) * $tempReal2;
                $imagPart += cos($tempReal) * $tempReal2;
                if ($idx == 0) {
                    $idx = 50 - 1;
                } else {
                    $idx -= 1;
                }
            }
            $tempReal = abs($imagPart);
            if ($tempReal > 0.0) {
                $DCPhase = atan($realPart / $imagPart) * $rad2Deg;
            } elseif ($tempReal <= 0.01) {
                if ($realPart < 0.0) {
                    $DCPhase -= 90.0;
                } elseif ($realPart > 0.0) {
                    $DCPhase += 90.0;
                }
            }
            $DCPhase += 90.0;

            $DCPhase += 360.0 / $smoothPeriod;
            if ($imagPart < 0.0) {
                $DCPhase += 180.0;
            }
            if ($DCPhase > 315.0) {
                $DCPhase -= 360.0;
            }
            if ($today >= $startIdx) {
                $outReal[$outIdx++] = $DCPhase;
            }

            $smoothPrice_Idx++;
            if ($smoothPrice_Idx > $maxIdx_smoothPrice) {
            $smoothPrice_Idx = 0;
            }
            $today += 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Hilbert Transform - Phasor Components (TA-Lib HT_PHASOR).
     */
    public static function htPhasor(int $startIdx, int $endIdx, array $inReal, int &$outBegIdx, int &$outNBElement, array &$outInPhase, array &$outQuadrature): int {
        $detrender_Odd = [];
        $detrender_Even = [];

        $Q1_Odd = [];
        $Q1_Even = [];

        $jI_Odd = [];
        $jI_Even = [];

        $jQ_Odd = [];
        $jQ_Even = [];

        $Re = 0.0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $a = 0.0962;
        $b = 0.5769;

        $rad2Deg = 180.0 / (4.0 * atan(1));

        $lookbackTotal = CTrader_Module_Lookback::htPhasorLookback();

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
            $periodWMASub += $tempReal;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $tempReal * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;
        } while (--$i != 0);
        $hilbertIdx = 0;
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
        $period = 0.0;
        $outIdx = 0;
        $prevQ2 = 0.0;
        $prevI2 = $prevQ2;
        $Im = 0.0;
        $Re = $Im;
        $I1ForEvenPrev3 = 0.0;
        $I1ForOddPrev3 = $I1ForEvenPrev3;
        $I1ForEvenPrev2 = 0.0;
        $I1ForOddPrev2 = $I1ForEvenPrev2;

        while ($today <= $endIdx) {
            $adjustedPrevPeriod = static::fma(0.075, $period, 0.54);
            $todayValue = $inReal[$today];
            $periodWMASub += $todayValue;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $todayValue * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;
            if ($today % 2 == 0) {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Even[$hilbertIdx];
                $detrender_Even[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Even;
                $prev_detrender_Even = $b * $prev_detrender_input_Even;
                $detrender += $prev_detrender_Even;
                $prev_detrender_input_Even = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Even[$hilbertIdx];
                $Q1_Even[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Even;
                $prev_Q1_Even = $b * $prev_Q1_input_Even;
                $Q1 += $prev_Q1_Even;
                $prev_Q1_input_Even = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                if ($today >= $startIdx) {
                    $outQuadrature[$outIdx] = $Q1;
                    $outInPhase[$outIdx++] = $I1ForEvenPrev3;
                }
                $hilbertTempReal = $a * $I1ForEvenPrev3;
                $jI = -$jI_Even[$hilbertIdx];
                $jI_Even[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Even;
                $prev_jI_Even = $b * $prev_jI_input_Even;
                $jI += $prev_jI_Even;
                $prev_jI_input_Even = $I1ForEvenPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Even[$hilbertIdx];
                $jQ_Even[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Even;
                $prev_jQ_Even = $b * $prev_jQ_input_Even;
                $jQ += $prev_jQ_Even;
                $prev_jQ_input_Even = $Q1;
                $jQ *= $adjustedPrevPeriod;
                if (++$hilbertIdx == 3) {
                    $hilbertIdx = 0;
                }
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForEvenPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForOddPrev3 = $I1ForOddPrev2;
                $I1ForOddPrev2 = $detrender;
            } else {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Odd[$hilbertIdx];
                $detrender_Odd[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Odd;
                $prev_detrender_Odd = $b * $prev_detrender_input_Odd;
                $detrender += $prev_detrender_Odd;
                $prev_detrender_input_Odd = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Odd[$hilbertIdx];
                $Q1_Odd[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Odd;
                $prev_Q1_Odd = $b * $prev_Q1_input_Odd;
                $Q1 += $prev_Q1_Odd;
                $prev_Q1_input_Odd = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                if ($today >= $startIdx) {
                    $outQuadrature[$outIdx] = $Q1;
                    $outInPhase[$outIdx++] = $I1ForOddPrev3;
                }
                $hilbertTempReal = $a * $I1ForOddPrev3;
                $jI = -$jI_Odd[$hilbertIdx];
                $jI_Odd[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Odd;
                $prev_jI_Odd = $b * $prev_jI_input_Odd;
                $jI += $prev_jI_Odd;
                $prev_jI_input_Odd = $I1ForOddPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Odd[$hilbertIdx];
                $jQ_Odd[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Odd;
                $prev_jQ_Odd = $b * $prev_jQ_input_Odd;
                $jQ += $prev_jQ_Odd;
                $prev_jQ_input_Odd = $Q1;
                $jQ *= $adjustedPrevPeriod;
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForOddPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForEvenPrev3 = $I1ForEvenPrev2;
                $I1ForEvenPrev2 = $detrender;
            }

            $Re = static::fma(0.8, $Re, 0.2 * (static::fma($I2, $prevI2, $Q2 * $prevQ2)));
            $Im = static::fma(0.8, $Im, 0.2 * ($I2 * $prevQ2 - $Q2 * $prevI2));
            $prevQ2 = $Q2;
            $prevI2 = $I2;
            $tempReal = $period;
            if ($Im != 0.0 && $Re != 0.0) {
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
            $period = static::fma(0.2, $period, 0.8 * $tempReal);

            $today += 1;
        }

        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Hilbert Transform - SineWave (TA-Lib HT_SINE).
     */
    public static function htSine(int $startIdx, int $endIdx, array $inReal, int &$outBegIdx, int &$outNBElement, array &$outSine, array &$outLeadSine): int {
        $detrender_Odd = [];
        $detrender_Even = [];

        $Q1_Odd = [];
        $Q1_Even = [];

        $jI_Odd = [];
        $jI_Even = [];

        $jQ_Odd = [];
        $jQ_Even = [];

        $Re = 0.0;

        $local_smoothPrice = [];
        $smoothPrice = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $a = 0.0962;
        $b = 0.5769;

        $smoothPrice = [];
        $maxIdx_smoothPrice = 50 - 1;
        $smoothPrice_Idx = 0;

        $tempReal = atan(1);
        $rad2Deg = 45.0 / $tempReal;
        $deg2Rad = 1.0 / $rad2Deg;
        $constDeg2RadBy360 = $tempReal * 8.0;

        $lookbackTotal = CTrader_Module_Lookback::htSineLookback();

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
            $periodWMASub += $tempReal;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $tempReal * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;
        } while (--$i != 0);
        $hilbertIdx = 0;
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
        $period = 0.0;
        $outIdx = 0;
        $prevQ2 = 0.0;
        $prevI2 = $prevQ2;
        $Im = 0.0;
        $Re = $Im;
        $I1ForEvenPrev3 = 0.0;
        $I1ForOddPrev3 = $I1ForEvenPrev3;
        $I1ForEvenPrev2 = 0.0;
        $I1ForOddPrev2 = $I1ForEvenPrev2;
        $smoothPeriod = 0.0;
        for ($i = 0; $i < 50; $i += 1) {
            $smoothPrice[$i] = 0.0;
        }

        $DCPhase = 0.0;
        while ($today <= $endIdx) {
            $adjustedPrevPeriod = static::fma(0.075, $period, 0.54);
            $todayValue = $inReal[$today];
            $periodWMASub += $todayValue;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $todayValue * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;

            $smoothPrice[$smoothPrice_Idx] = $smoothedValue;
            if ($today % 2 == 0) {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Even[$hilbertIdx];
                $detrender_Even[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Even;
                $prev_detrender_Even = $b * $prev_detrender_input_Even;
                $detrender += $prev_detrender_Even;
                $prev_detrender_input_Even = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Even[$hilbertIdx];
                $Q1_Even[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Even;
                $prev_Q1_Even = $b * $prev_Q1_input_Even;
                $Q1 += $prev_Q1_Even;
                $prev_Q1_input_Even = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $I1ForEvenPrev3;
                $jI = -$jI_Even[$hilbertIdx];
                $jI_Even[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Even;
                $prev_jI_Even = $b * $prev_jI_input_Even;
                $jI += $prev_jI_Even;
                $prev_jI_input_Even = $I1ForEvenPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Even[$hilbertIdx];
                $jQ_Even[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Even;
                $prev_jQ_Even = $b * $prev_jQ_input_Even;
                $jQ += $prev_jQ_Even;
                $prev_jQ_input_Even = $Q1;
                $jQ *= $adjustedPrevPeriod;
                if (++$hilbertIdx == 3) {
                    $hilbertIdx = 0;
                }
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForEvenPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForOddPrev3 = $I1ForOddPrev2;
                $I1ForOddPrev2 = $detrender;
            } else {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Odd[$hilbertIdx];
                $detrender_Odd[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Odd;
                $prev_detrender_Odd = $b * $prev_detrender_input_Odd;
                $detrender += $prev_detrender_Odd;
                $prev_detrender_input_Odd = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Odd[$hilbertIdx];
                $Q1_Odd[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Odd;
                $prev_Q1_Odd = $b * $prev_Q1_input_Odd;
                $Q1 += $prev_Q1_Odd;
                $prev_Q1_input_Odd = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $I1ForOddPrev3;
                $jI = -$jI_Odd[$hilbertIdx];
                $jI_Odd[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Odd;
                $prev_jI_Odd = $b * $prev_jI_input_Odd;
                $jI += $prev_jI_Odd;
                $prev_jI_input_Odd = $I1ForOddPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Odd[$hilbertIdx];
                $jQ_Odd[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Odd;
                $prev_jQ_Odd = $b * $prev_jQ_input_Odd;
                $jQ += $prev_jQ_Odd;
                $prev_jQ_input_Odd = $Q1;
                $jQ *= $adjustedPrevPeriod;
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForOddPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForEvenPrev3 = $I1ForEvenPrev2;
                $I1ForEvenPrev2 = $detrender;
            }

            $Re = static::fma(0.8, $Re, 0.2 * (static::fma($I2, $prevI2, $Q2 * $prevQ2)));
            $Im = static::fma(0.8, $Im, 0.2 * ($I2 * $prevQ2 - $Q2 * $prevI2));
            $prevQ2 = $Q2;
            $prevI2 = $I2;
            $tempReal = $period;
            if ($Im != 0.0 && $Re != 0.0) {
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
            $period = static::fma(0.2, $period, 0.8 * $tempReal);
            $smoothPeriod = static::fma(0.67, $smoothPeriod, 0.33 * $period);

            $DCPeriod = $smoothPeriod + 0.5;

            if ($DCPeriod >= 0.0) {
                $DCPeriodInt = (int) $DCPeriod;
            } else {
                $DCPeriodInt = 0;
            }
            $realPart = 0.0;
            $imagPart = 0.0;

            $idx = $smoothPrice_Idx;
            for ($i = 0; $i < $DCPeriodInt; $i += 1) {
                $tempReal = (float) $i * $constDeg2RadBy360 / (float) $DCPeriodInt;
                $tempReal2 = $smoothPrice[$idx];
                $realPart += sin($tempReal) * $tempReal2;
                $imagPart += cos($tempReal) * $tempReal2;
                if ($idx == 0) {
                    $idx = 50 - 1;
                } else {
                    $idx -= 1;
                }
            }
            $tempReal = abs($imagPart);
            if ($tempReal > 0.0) {
                $DCPhase = atan($realPart / $imagPart) * $rad2Deg;
            } elseif ($tempReal <= 0.01) {
                if ($realPart < 0.0) {
                    $DCPhase -= 90.0;
                } elseif ($realPart > 0.0) {
                    $DCPhase += 90.0;
                }
            }
            $DCPhase += 90.0;

            $DCPhase += 360.0 / $smoothPeriod;
            if ($imagPart < 0.0) {
                $DCPhase += 180.0;
            }
            if ($DCPhase > 315.0) {
                $DCPhase -= 360.0;
            }
            if ($today >= $startIdx) {
                $outSine[$outIdx] = sin($DCPhase * $deg2Rad);
                $outLeadSine[$outIdx++] = sin(($DCPhase + 45) * $deg2Rad);
            }

            $smoothPrice_Idx++;
            if ($smoothPrice_Idx > $maxIdx_smoothPrice) {
            $smoothPrice_Idx = 0;
            }
            $today += 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Hilbert Transform - Trend vs Cycle Mode (TA-Lib HT_TRENDMODE).
     */
    public static function htTrendMode(int $startIdx, int $endIdx, array $inReal, int &$outBegIdx, int &$outNBElement, array &$outInteger): int {
        $tempReal = 0.0;

        $detrender_Odd = [];
        $detrender_Even = [];

        $Q1_Odd = [];
        $Q1_Even = [];

        $jI_Odd = [];
        $jI_Even = [];

        $jQ_Odd = [];
        $jQ_Even = [];

        $Re = 0.0;

        $local_smoothPrice = [];
        $smoothPrice = [];

        $prevSine = 0.0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $a = 0.0962;
        $b = 0.5769;

        $smoothPrice = [];
        $maxIdx_smoothPrice = 50 - 1;
        $smoothPrice_Idx = 0;

        $iTrend3 = 0.0;
        $iTrend2 = $iTrend3;
        $iTrend1 = $iTrend2;
        $daysInTrend = 0;
        $DCPhase = 0.0;
        $prevDCPhase = $DCPhase;
        $sine = 0.0;
        $prevSine = $sine;
        $leadSine = 0.0;
        $prevLeadSine = $leadSine;

        $tempReal = atan(1);
        $rad2Deg = 45.0 / $tempReal;
        $deg2Rad = 1.0 / $rad2Deg;
        $constDeg2RadBy360 = $tempReal * 8.0;

        $lookbackTotal = CTrader_Module_Lookback::htTrendModeLookback();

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
            $periodWMASub += $tempReal;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $tempReal * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;
        } while (--$i != 0);
        $hilbertIdx = 0;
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
        $period = 0.0;
        $outIdx = 0;
        $prevQ2 = 0.0;
        $prevI2 = $prevQ2;
        $Im = 0.0;
        $Re = $Im;
        $I1ForEvenPrev3 = 0.0;
        $I1ForOddPrev3 = $I1ForEvenPrev3;
        $I1ForEvenPrev2 = 0.0;
        $I1ForOddPrev2 = $I1ForEvenPrev2;
        $smoothPeriod = 0.0;
        for ($i = 0; $i < 50; $i += 1) {
            $smoothPrice[$i] = 0.0;
        }

        $DCPhase = 0.0;
        while ($today <= $endIdx) {
            $adjustedPrevPeriod = static::fma(0.075, $period, 0.54);
            $todayValue = $inReal[$today];
            $periodWMASub += $todayValue;
            $periodWMASub -= $trailingWMAValue;
            $periodWMASum += $todayValue * 4.0;
            $trailingWMAValue = $inReal[$trailingWMAIdx++];
            $smoothedValue = $periodWMASum * 0.1;
            $periodWMASum -= $periodWMASub;

            $smoothPrice[$smoothPrice_Idx] = $smoothedValue;
            if ($today % 2 == 0) {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Even[$hilbertIdx];
                $detrender_Even[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Even;
                $prev_detrender_Even = $b * $prev_detrender_input_Even;
                $detrender += $prev_detrender_Even;
                $prev_detrender_input_Even = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Even[$hilbertIdx];
                $Q1_Even[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Even;
                $prev_Q1_Even = $b * $prev_Q1_input_Even;
                $Q1 += $prev_Q1_Even;
                $prev_Q1_input_Even = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $I1ForEvenPrev3;
                $jI = -$jI_Even[$hilbertIdx];
                $jI_Even[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Even;
                $prev_jI_Even = $b * $prev_jI_input_Even;
                $jI += $prev_jI_Even;
                $prev_jI_input_Even = $I1ForEvenPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Even[$hilbertIdx];
                $jQ_Even[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Even;
                $prev_jQ_Even = $b * $prev_jQ_input_Even;
                $jQ += $prev_jQ_Even;
                $prev_jQ_input_Even = $Q1;
                $jQ *= $adjustedPrevPeriod;
                if (++$hilbertIdx == 3) {
                    $hilbertIdx = 0;
                }
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForEvenPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForOddPrev3 = $I1ForOddPrev2;
                $I1ForOddPrev2 = $detrender;
            } else {

                $hilbertTempReal = $a * $smoothedValue;
                $detrender = -$detrender_Odd[$hilbertIdx];
                $detrender_Odd[$hilbertIdx] = $hilbertTempReal;
                $detrender += $hilbertTempReal;
                $detrender -= $prev_detrender_Odd;
                $prev_detrender_Odd = $b * $prev_detrender_input_Odd;
                $detrender += $prev_detrender_Odd;
                $prev_detrender_input_Odd = $smoothedValue;
                $detrender *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $detrender;
                $Q1 = -$Q1_Odd[$hilbertIdx];
                $Q1_Odd[$hilbertIdx] = $hilbertTempReal;
                $Q1 += $hilbertTempReal;
                $Q1 -= $prev_Q1_Odd;
                $prev_Q1_Odd = $b * $prev_Q1_input_Odd;
                $Q1 += $prev_Q1_Odd;
                $prev_Q1_input_Odd = $detrender;
                $Q1 *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $I1ForOddPrev3;
                $jI = -$jI_Odd[$hilbertIdx];
                $jI_Odd[$hilbertIdx] = $hilbertTempReal;
                $jI += $hilbertTempReal;
                $jI -= $prev_jI_Odd;
                $prev_jI_Odd = $b * $prev_jI_input_Odd;
                $jI += $prev_jI_Odd;
                $prev_jI_input_Odd = $I1ForOddPrev3;
                $jI *= $adjustedPrevPeriod;
                $hilbertTempReal = $a * $Q1;
                $jQ = -$jQ_Odd[$hilbertIdx];
                $jQ_Odd[$hilbertIdx] = $hilbertTempReal;
                $jQ += $hilbertTempReal;
                $jQ -= $prev_jQ_Odd;
                $prev_jQ_Odd = $b * $prev_jQ_input_Odd;
                $jQ += $prev_jQ_Odd;
                $prev_jQ_input_Odd = $Q1;
                $jQ *= $adjustedPrevPeriod;
                $Q2 = static::fma(0.2, $Q1 + $jI, 0.8 * $prevQ2);
                $I2 = static::fma(0.2, $I1ForOddPrev3 - $jQ, 0.8 * $prevI2);

                $I1ForEvenPrev3 = $I1ForEvenPrev2;
                $I1ForEvenPrev2 = $detrender;
            }

            $Re = static::fma(0.8, $Re, 0.2 * (static::fma($I2, $prevI2, $Q2 * $prevQ2)));
            $Im = static::fma(0.8, $Im, 0.2 * ($I2 * $prevQ2 - $Q2 * $prevI2));
            $prevQ2 = $Q2;
            $prevI2 = $I2;
            $tempReal = $period;
            if ($Im != 0.0 && $Re != 0.0) {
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
            $period = static::fma(0.2, $period, 0.8 * $tempReal);
            $smoothPeriod = static::fma(0.67, $smoothPeriod, 0.33 * $period);

            $prevDCPhase = $DCPhase;
            $DCPeriod = $smoothPeriod + 0.5;

            if ($DCPeriod >= 0.0) {
                $DCPeriodInt = (int) $DCPeriod;
            } else {
                $DCPeriodInt = 0;
            }
            $realPart = 0.0;
            $imagPart = 0.0;

            $idx = $smoothPrice_Idx;
            for ($i = 0; $i < $DCPeriodInt; $i += 1) {
                $tempReal = (float) $i * $constDeg2RadBy360 / (float) $DCPeriodInt;
                $tempReal2 = $smoothPrice[$idx];
                $realPart += sin($tempReal) * $tempReal2;
                $imagPart += cos($tempReal) * $tempReal2;
                if ($idx == 0) {
                    $idx = 50 - 1;
                } else {
                    $idx -= 1;
                }
            }
            $tempReal = abs($imagPart);
            if ($tempReal > 0.0) {
                $DCPhase = atan($realPart / $imagPart) * $rad2Deg;
            } elseif ($tempReal <= 0.01) {
                if ($realPart < 0.0) {
                    $DCPhase -= 90.0;
                } elseif ($realPart > 0.0) {
                    $DCPhase += 90.0;
                }
            }
            $DCPhase += 90.0;

            $DCPhase += 360.0 / $smoothPeriod;
            if ($imagPart < 0.0) {
                $DCPhase += 180.0;
            }
            if ($DCPhase > 315.0) {
                $DCPhase -= 360.0;
            }
            $prevSine = $sine;
            $prevLeadSine = $leadSine;
            $sine = sin($DCPhase * $deg2Rad);
            $leadSine = sin(($DCPhase + 45) * $deg2Rad);

            $DCPeriod = $smoothPeriod + 0.5;

            if ($DCPeriod >= 0.0) {
                $DCPeriodInt = (int) $DCPeriod;
            } else {
                $DCPeriodInt = 0;
            }
            $tempReal = 0.0;
            for ($j = 0; $j < 50; $j += 1) {
                if ($j < $DCPeriodInt) {
                    $tempReal += $inReal[$today - $j];
                }
            }
            if ($DCPeriodInt > 0) {
                $tempReal = $tempReal / (float) $DCPeriodInt;
            }
            $trendline = (static::fma(2.0, $iTrend2, static::fma(4.0, $tempReal, 3.0 * $iTrend1)) + $iTrend3) / 10.0;
            $iTrend3 = $iTrend2;
            $iTrend2 = $iTrend1;
            $iTrend1 = $tempReal;

            $trend = 1;

            if (($sine > $leadSine && $prevSine <= $prevLeadSine) || ($sine < $leadSine && $prevSine >= $prevLeadSine)) {
                $daysInTrend = 0;
                $trend = 0;
            }
            $daysInTrend += 1;
            if ($daysInTrend < 0.5 * $smoothPeriod) {
                $trend = 0;
            }
            $tempReal = $DCPhase - $prevDCPhase;
            if ($smoothPeriod != 0.0 && ($tempReal > 0.67 * 360.0 / $smoothPeriod && $tempReal < 1.5 * 360.0 / $smoothPeriod)) {
                $trend = 0;
            }
            $tempReal = $smoothPrice[$smoothPrice_Idx];
            if ($trendline != 0.0 && abs(($tempReal - $trendline) / $trendline) >= 0.015) {
                $trend = 1;
            }
            if ($today >= $startIdx) {
                $outInteger[$outIdx++] = $trend;
            }

            $smoothPrice_Idx++;
            if ($smoothPrice_Idx > $maxIdx_smoothPrice) {
            $smoothPrice_Idx = 0;
            }
            $today += 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Swiss Army Knife - Two-Pole High-Pass Filter (TA-Lib SWAK_2PHP).
     */
    public static function swak2Php(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        $lookbackTotal = CTrader_Module_Lookback::swak2PhpLookback($optInTimePeriod);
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
        $c0 = (1.0 - $a2p / 2.0) * (1.0 - $a2p / 2.0);
        $a1 = 2.0 * $om;
        $a2 = -($om * $om);
        $today = $startIdx - $lookbackTotal;

        $x1 = $inReal[$today];
        $x2 = $x1;
        $y1 = 0.0;
        $y2 = 0.0;

        $i = $lookbackTotal;
        while ($i != 0) {
            $x0 = $inReal[$today];
            $y = static::fma($a1, $y1, static::fma($a2, $y2, $c0 * ($x0 - 2.0 * $x1 + $x2)));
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
            $y = static::fma($a1, $y1, static::fma($a2, $y2, $c0 * ($x0 - 2.0 * $x1 + $x2)));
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
     * Swiss Army Knife - Band-Pass Filter (TA-Lib SWAK_BP).
     */
    public static function swakBp(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInDelta, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 5 || (int) $optInTimePeriod > 2000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInDelta == (-4e+37)) {
            $optInDelta = 0.1;
        }
        elseif (!($optInDelta >= 5e-2 && $optInDelta <= 5e-1)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::swakBpLookback($optInTimePeriod, $optInDelta);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $w = 2.0 * 3.141592653589793 / (float) $optInTimePeriod;
        $beta = cos($w);
        $t = 4.0 * 3.141592653589793 * $optInDelta / (float) $optInTimePeriod;
        $abp = (1.0 - sin($t)) / cos($t);

        $c0 = (1.0 - $abp) / 2.0;
        $a1 = $beta * (1.0 + $abp);
        $a2 = -$abp;
        $today = $startIdx - $lookbackTotal;

        $x1 = $inReal[$today];
        $x2 = $x1;
        $y1 = 0.0;
        $y2 = 0.0;

        $i = $lookbackTotal;
        while ($i != 0) {
            $x0 = $inReal[$today];
            $y = static::fma($a1, $y1, static::fma($a2, $y2, $c0 * ($x0 - $x2)));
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
            $y = static::fma($a1, $y1, static::fma($a2, $y2, $c0 * ($x0 - $x2)));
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
     * Swiss Army Knife - High-Pass Filter (TA-Lib SWAK_HP).
     */
    public static function swakHp(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 5 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::swakHpLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $h = 3.141592653589793 / (float) $optInTimePeriod;
        $sh = sin($h);
        $ch = cos($h);
        $a1p = 2.0 * $sh * ($ch - $sh) / (1.0 - 2.0 * $sh * $sh);

        $c0 = 1.0 - $a1p / 2.0;
        $a1 = 1.0 - $a1p;
        $today = $startIdx - $lookbackTotal;

        $x1 = $inReal[$today];
        $y1 = 0.0;

        $i = $lookbackTotal;
        while ($i != 0) {
            $x0 = $inReal[$today];
            $y = static::fma($a1, $y1, $c0 * ($x0 - $x1));
            $x1 = $x0;
            $y1 = $y;
            $today += 1;
            $i -= 1;
        }
        $outIdx = 0;
        while ($today <= $endIdx) {

            $x0 = $inReal[$today];
            $y = static::fma($a1, $y1, $c0 * ($x0 - $x1));
            $x1 = $x0;
            $y1 = $y;
            $outReal[$outIdx] = $y;
            $outIdx = $outIdx + 1;
            $today += 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
