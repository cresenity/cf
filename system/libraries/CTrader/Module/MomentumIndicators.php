<?php

class CTrader_Module_MomentumIndicators extends CTrader_ModuleAbstract {
    use CTrader_Module_Trait_MomentumIndicatorsStochTrait;

    /**
     * @param float[] $inHigh
     * @param float[] $inLow
     * @param float[] $inClose
     * @param float[] $outReal
     */
    public static function adx(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $lookbackTotal = (2 * $optInTimePeriod) + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::ADX]) - 1;
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $today = $startIdx;
        $prevMinusDM = 0.0;
        $prevPlusDM = 0.0;
        $prevTR = 0.0;
        $today = $startIdx - $lookbackTotal;
        $prevHigh = $inHigh[$today];
        $prevLow = $inLow[$today];
        $prevClose = $inClose[$today];
        $i = $optInTimePeriod - 1;
        while ($i-- > 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            } elseif (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }

            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }

            $prevTR += $tempReal;
            $prevClose = $inClose[$today];
        }
        $sumDX = 0.0;
        $i = $optInTimePeriod;
        while ($i-- > 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            $prevMinusDM -= $prevMinusDM / $optInTimePeriod;
            $prevPlusDM -= $prevPlusDM / $optInTimePeriod;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            } elseif (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }

            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }

            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
            if ($prevTR > 0.0) {
                $minusDI = (100.0 * ($prevMinusDM / $prevTR));
                $plusDI = (100.0 * ($prevPlusDM / $prevTR));
                $tempReal = $minusDI + $plusDI;
                if (!(((-0.00000000000001) < $tempReal) && ($tempReal < 0.00000000000001))) {
                    $sumDX += (100.0 * (abs($minusDI - $plusDI) / $tempReal));
                }
            }
        }
        $prevADX = ($sumDX / $optInTimePeriod);
        $i = (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::ADX]);
        while ($i-- > 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            $prevMinusDM -= $prevMinusDM / $optInTimePeriod;
            $prevPlusDM -= $prevPlusDM / $optInTimePeriod;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            } elseif (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }

            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }

            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
            if ($prevTR > 0.0) {
                $minusDI = (100.0 * ($prevMinusDM / $prevTR));
                $plusDI = (100.0 * ($prevPlusDM / $prevTR));
                $tempReal = $minusDI + $plusDI;
                if (!(((-0.00000000000001) < $tempReal) && ($tempReal < 0.00000000000001))) {
                    $tempReal = (100.0 * (abs($minusDI - $plusDI) / $tempReal));
                    $prevADX = ((($prevADX * ($optInTimePeriod - 1)) + $tempReal) / $optInTimePeriod);
                }
            }
        }
        $outReal[0] = $prevADX;
        $outIdx = 1;
        while ($today < $endIdx) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            $prevMinusDM -= $prevMinusDM / $optInTimePeriod;
            $prevPlusDM -= $prevPlusDM / $optInTimePeriod;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            } elseif (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }
            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
            if ($prevTR > 0.0) {
                $minusDI = (100.0 * ($prevMinusDM / $prevTR));
                $plusDI = (100.0 * ($prevPlusDM / $prevTR));
                $tempReal = $minusDI + $plusDI;
                if (!(((-0.00000000000001) < $tempReal) && ($tempReal < 0.00000000000001))) {
                    $tempReal = (100.0 * (abs($minusDI - $plusDI) / $tempReal));
                    $prevADX = ((($prevADX * ($optInTimePeriod - 1)) + $tempReal) / $optInTimePeriod);
                }
            }
            $outReal[$outIdx++] = $prevADX;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * @param float[] $inHigh
     * @param float[] $inLow
     * @param float[] $inClose
     * @param float[] $outReal
     */
    public static function adxr(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $adxrLookback = CTrader_Module_Lookback::adxrLookback($optInTimePeriod);
        if ($startIdx < $adxrLookback) {
            $startIdx = $adxrLookback;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $adx = static::double($endIdx - $startIdx + $optInTimePeriod);
        $ReturnCode = self::adx($startIdx - ($optInTimePeriod - 1), $endIdx, $inHigh, $inLow, $inClose, $optInTimePeriod, $outBegIdx, $outNBElement, $adx);
        if ($ReturnCode != CTrader_ReturnCode::SUCCESS) {
            return $ReturnCode;
        }
        $i = $optInTimePeriod - 1;
        $j = 0;
        $outIdx = 0;
        $nbElement = $endIdx - $startIdx + 2;
        while (--$nbElement != 0) {
            $outReal[$outIdx++] = (($adx[$i++] + $adx[$j++]) / 2.0);
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * @param float[] $inReal
     * @param float[] $outReal
     */
    public static function apo(int $startIdx, int $endIdx, array $inReal, int $optInFastPeriod, int $optInSlowPeriod, int $optInMAType, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = CTrader_Enum_MovingAverageType::EMA;
        }
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInFastPeriod == (PHP_INT_MIN)) {
            $optInFastPeriod = 12;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (PHP_INT_MIN)) {
            $optInSlowPeriod = 26;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $tempBuffer = static::double($endIdx - $startIdx + 1);
        $returnCode = static::TA_INT_PO($startIdx, $endIdx, $inReal, $optInFastPeriod, $optInSlowPeriod, $optInMAType, $outBegIdx, $outNBElement, $outReal, $tempBuffer, false);

        return $returnCode;
    }

    /**
     * @param float[] $inHigh
     * @param float[] $inLow
     * @param float[] $outAroonDown
     * @param float[] $outAroonUp
     */
    public static function aroon(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outAroonDown, array &$outAroonUp): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < $optInTimePeriod) {
            $startIdx = $optInTimePeriod;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $optInTimePeriod;
        $lowestIdx = -1;
        $highestIdx = -1;
        $lowest = 0.0;
        $highest = 0.0;
        $factor = (double) 100.0 / (double) $optInTimePeriod;
        while ($today <= $endIdx) {
            $tmp = $inLow[$today];
            if ($lowestIdx < $trailingIdx) {
                $lowestIdx = $trailingIdx;
                $lowest = $inLow[$lowestIdx];
                $i = $lowestIdx;
                while (++$i <= $today) {
                    $tmp = $inLow[$i];
                    if ($tmp <= $lowest) {
                        $lowestIdx = $i;
                        $lowest = $tmp;
                    }
                }
            } elseif ($tmp <= $lowest) {
                $lowestIdx = $today;
                $lowest = $tmp;
            }
            $tmp = $inHigh[$today];
            if ($highestIdx < $trailingIdx) {
                $highestIdx = $trailingIdx;
                $highest = $inHigh[$highestIdx];
                $i = $highestIdx;
                while (++$i <= $today) {
                    $tmp = $inHigh[$i];
                    if ($tmp >= $highest) {
                        $highestIdx = $i;
                        $highest = $tmp;
                    }
                }
            } elseif ($tmp >= $highest) {
                $highestIdx = $today;
                $highest = $tmp;
            }
            $outAroonUp[$outIdx] = $factor * ($optInTimePeriod - ($today - $highestIdx));
            $outAroonDown[$outIdx] = $factor * ($optInTimePeriod - ($today - $lowestIdx));
            $outIdx++;
            $trailingIdx++;
            $today++;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * @param float[] $inHigh
     * @param float[] $inLow
     * @param float[] $outReal
     */
    public static function aroonOsc(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < $optInTimePeriod) {
            $startIdx = $optInTimePeriod;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $optInTimePeriod;
        $lowestIdx = -1;
        $highestIdx = -1;
        $lowest = 0.0;
        $highest = 0.0;
        $factor = (double) 100.0 / (double) $optInTimePeriod;
        while ($today <= $endIdx) {
            $tmp = $inLow[$today];
            if ($lowestIdx < $trailingIdx) {
                $lowestIdx = $trailingIdx;
                $lowest = $inLow[$lowestIdx];
                $i = $lowestIdx;
                while (++$i <= $today) {
                    $tmp = $inLow[$i];
                    if ($tmp <= $lowest) {
                        $lowestIdx = $i;
                        $lowest = $tmp;
                    }
                }
            } elseif ($tmp <= $lowest) {
                $lowestIdx = $today;
                $lowest = $tmp;
            }
            $tmp = $inHigh[$today];
            if ($highestIdx < $trailingIdx) {
                $highestIdx = $trailingIdx;
                $highest = $inHigh[$highestIdx];
                $i = $highestIdx;
                while (++$i <= $today) {
                    $tmp = $inHigh[$i];
                    if ($tmp >= $highest) {
                        $highestIdx = $i;
                        $highest = $tmp;
                    }
                }
            } elseif ($tmp >= $highest) {
                $highestIdx = $today;
                $highest = $tmp;
            }
            $aroon = $factor * ($highestIdx - $lowestIdx);
            $outReal[$outIdx] = $aroon;
            $outIdx++;
            $trailingIdx++;
            $today++;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * @param float[] $inOpen
     * @param float[] $inHigh
     * @param float[] $inLow
     * @param float[] $inClose
     * @param float[] $outReal
     */
    public static function bop(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i++) {
            $tempReal = $inHigh[$i] - $inLow[$i];
            if ($tempReal <= 0.0) {
                $outReal[$outIdx++] = 0.0;
            } else {
                $outReal[$outIdx++] = ($inClose[$i] - $inOpen[$i]) / $tempReal;
            }
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * @param float[] $inHigh
     * @param float[] $inLow
     * @param float[] $inClose
     * @param float[] $outReal
     */
    public static function cci(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $circBuffer_Idx = 0;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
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

        if ($optInTimePeriod <= 0) {
            return CTrader_ReturnCode::ALLOC_ERROR;
        }
        $circBuffer = static::double($optInTimePeriod);
        $maxIdx_circBuffer = ($optInTimePeriod - 1);

        $i = $startIdx - $lookbackTotal;
        if ($optInTimePeriod > 1) {
            while ($i < $startIdx) {
                $circBuffer[$circBuffer_Idx] = ($inHigh[$i] + $inLow[$i] + $inClose[$i]) / 3;
                $i++;

                $circBuffer_Idx++;
                if ($circBuffer_Idx > $maxIdx_circBuffer) {
                    $circBuffer_Idx = 0;
                }
            }
        }
        $outIdx = 0;
        do {
            $lastValue = ($inHigh[$i] + $inLow[$i] + $inClose[$i]) / 3;
            $circBuffer[$circBuffer_Idx] = $lastValue;
            $theAverage = 0;
            for ($j = 0; $j < $optInTimePeriod; $j++) {
                $theAverage += $circBuffer[$j];
            }
            $theAverage /= $optInTimePeriod;
            $tempReal2 = 0;
            for ($j = 0; $j < $optInTimePeriod; $j++) {
                $tempReal2 += abs($circBuffer[$j] - $theAverage);
            }
            $tempReal = $lastValue - $theAverage;
            if (($tempReal != 0.0) && ($tempReal2 != 0.0)) {
                $outReal[$outIdx++] = $tempReal / (0.015 * ($tempReal2 / $optInTimePeriod));
            } else {
                $outReal[$outIdx++] = 0.0;
            }

            $circBuffer_Idx++;
            if ($circBuffer_Idx > $maxIdx_circBuffer) {
                $circBuffer_Idx = 0;
            }

            $i++;
        } while ($i <= $endIdx);
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function cmo(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::cmoLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        if ($optInTimePeriod == 1) {
            $outBegIdx = $startIdx;
            $i = ($endIdx - $startIdx) + 1;
            $outNBElement = $i;
            $outReal = \array_slice($inReal, 0, $i);

            return CTrader_ReturnCode::SUCCESS;
        }
        $today = $startIdx - $lookbackTotal;
        $prevValue = $inReal[$today];
        $unstablePeriod = (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::CMO]);
        if (($unstablePeriod == 0)
            && ((static::$compatibility) == CTrader::COMPATIBILITY_METASTOCK)
        ) {
            $savePrevValue = $prevValue;
            $prevGain = 0.0;
            $prevLoss = 0.0;
            for ($i = $optInTimePeriod; $i > 0; $i--) {
                $tempValue1 = $inReal[$today++];
                $tempValue2 = $tempValue1 - $prevValue;
                $prevValue = $tempValue1;
                if ($tempValue2 < 0) {
                    $prevLoss -= $tempValue2;
                } else {
                    $prevGain += $tempValue2;
                }
            }
            $tempValue1 = $prevLoss / $optInTimePeriod;
            $tempValue2 = $prevGain / $optInTimePeriod;
            $tempValue3 = $tempValue2 - $tempValue1;
            $tempValue4 = $tempValue1 + $tempValue2;
            if ($tempValue4 > 0.0) {
                $outReal[$outIdx++] = 100 * ($tempValue3 / $tempValue4);
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            if ($today > $endIdx) {
                $outBegIdx = $startIdx;
                $outNBElement = $outIdx;

                return CTrader_ReturnCode::SUCCESS;
            }
            $today -= $optInTimePeriod;
            $prevValue = $savePrevValue;
        }
        $prevGain = 0.0;
        $prevLoss = 0.0;
        $today++;
        for ($i = $optInTimePeriod; $i > 0; $i--) {
            $tempValue1 = $inReal[$today++];
            $tempValue2 = $tempValue1 - $prevValue;
            $prevValue = $tempValue1;
            if ($tempValue2 < 0) {
                $prevLoss -= $tempValue2;
            } else {
                $prevGain += $tempValue2;
            }
        }
        $prevLoss /= $optInTimePeriod;
        $prevGain /= $optInTimePeriod;
        if ($today > $startIdx) {
            $tempValue1 = $prevGain + $prevLoss;
            if ($tempValue1 > 0.0) {
                $outReal[$outIdx++] = 100.0 * (($prevGain - $prevLoss) / $tempValue1);
            } else {
                $outReal[$outIdx++] = 0.0;
            }
        } else {
            while ($today < $startIdx) {
                $tempValue1 = $inReal[$today];
                $tempValue2 = $tempValue1 - $prevValue;
                $prevValue = $tempValue1;
                $prevLoss *= ($optInTimePeriod - 1);
                $prevGain *= ($optInTimePeriod - 1);
                if ($tempValue2 < 0) {
                    $prevLoss -= $tempValue2;
                } else {
                    $prevGain += $tempValue2;
                }
                $prevLoss /= $optInTimePeriod;
                $prevGain /= $optInTimePeriod;
                $today++;
            }
        }
        while ($today <= $endIdx) {
            $tempValue1 = $inReal[$today++];
            $tempValue2 = $tempValue1 - $prevValue;
            $prevValue = $tempValue1;
            $prevLoss *= ($optInTimePeriod - 1);
            $prevGain *= ($optInTimePeriod - 1);
            if ($tempValue2 < 0) {
                $prevLoss -= $tempValue2;
            } else {
                $prevGain += $tempValue2;
            }
            $prevLoss /= $optInTimePeriod;
            $prevGain /= $optInTimePeriod;
            $tempValue1 = $prevGain + $prevLoss;
            if ($tempValue1 > 0.0) {
                $outReal[$outIdx++] = 100.0 * (($prevGain - $prevLoss) / $tempValue1);
            } else {
                $outReal[$outIdx++] = 0.0;
            }
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function dx(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod > 1) {
            $lookbackTotal = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::DX]);
        } else {
            $lookbackTotal = 2;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $outBegIdx = $today = $startIdx;
        $prevMinusDM = 0.0;
        $prevPlusDM = 0.0;
        $prevTR = 0.0;
        $today = $startIdx - $lookbackTotal;
        $prevHigh = $inHigh[$today];
        $prevLow = $inLow[$today];
        $prevClose = $inClose[$today];
        $i = $optInTimePeriod - 1;
        while ($i-- > 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            } elseif (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }
            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $prevTR += $tempReal;
            $prevClose = $inClose[$today];
        }
        $i = (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::DX]) + 1;
        while ($i-- != 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            $prevMinusDM -= $prevMinusDM / $optInTimePeriod;
            $prevPlusDM -= $prevPlusDM / $optInTimePeriod;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            } elseif (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }

            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }

            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
        }
        if ($prevTR > 0.0) {
            $minusDI = (100.0 * ($prevMinusDM / $prevTR));
            $plusDI = (100.0 * ($prevPlusDM / $prevTR));
            $tempReal = $minusDI + $plusDI;
            if (!(((-0.00000000000001) < $tempReal) && ($tempReal < 0.00000000000001))) {
                $outReal[0] = (100.0 * (abs($minusDI - $plusDI) / $tempReal));
            } else {
                $outReal[0] = 0.0;
            }
        } else {
            $outReal[0] = 0.0;
        }
        $outIdx = 1;
        while ($today < $endIdx) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            $prevMinusDM -= $prevMinusDM / $optInTimePeriod;
            $prevPlusDM -= $prevPlusDM / $optInTimePeriod;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            } elseif (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }
            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
            if ($prevTR > 0.0) {
                $minusDI = (100.0 * ($prevMinusDM / $prevTR));
                $plusDI = (100.0 * ($prevPlusDM / $prevTR));
                $tempReal = $minusDI + $plusDI;
                if (!(((-0.00000000000001) < $tempReal) && ($tempReal < 0.00000000000001))) {
                    $outReal[$outIdx] = (100.0 * (abs($minusDI - $plusDI) / $tempReal));
                } else {
                    $outReal[$outIdx] = $outReal[$outIdx - 1];
                }
            } else {
                $outReal[$outIdx] = $outReal[$outIdx - 1];
            }
            $outIdx++;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function macd(int $startIdx, int $endIdx, array $inReal, int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod, int &$outBegIdx, int &$outNBElement, array &$outMACD, array &$outMACDSignal, array &$outMACDHist): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInFastPeriod == (PHP_INT_MIN)) {
            $optInFastPeriod = 12;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (PHP_INT_MIN)) {
            $optInSlowPeriod = 26;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalPeriod == (PHP_INT_MIN)) {
            $optInSignalPeriod = 9;
        } elseif (((int) $optInSignalPeriod < 1) || ((int) $optInSignalPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        return static::TA_INT_MACD(
            $startIdx,
            $endIdx,
            $inReal,
            $optInFastPeriod,
            $optInSlowPeriod,
            $optInSignalPeriod,
            $outBegIdx,
            $outNBElement,
            $outMACD,
            $outMACDSignal,
            $outMACDHist
        );
    }

    public static function macdExt(int $startIdx, int $endIdx, array $inReal, int $optInFastPeriod, int $optInFastMAType, int $optInSlowPeriod, int $optInSlowMAType, int $optInSignalPeriod, int $optInSignalMAType, int &$outBegIdx, int &$outNBElement, array &$outMACD, array &$outMACDSignal, array &$outMACDHist): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $outBegIdx1 = 0;
        $outNbElement1 = 0;
        $outBegIdx2 = 0;
        $outNbElement2 = 0;
        if ((int) $optInFastPeriod == (PHP_INT_MIN)) {
            $optInFastPeriod = 12;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (PHP_INT_MIN)) {
            $optInSlowPeriod = 26;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalPeriod == (PHP_INT_MIN)) {
            $optInSignalPeriod = 9;
        } elseif (((int) $optInSignalPeriod < 1) || ((int) $optInSignalPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInSlowPeriod < $optInFastPeriod) {
            $tempInteger = $optInSlowPeriod;
            $optInSlowPeriod = $optInFastPeriod;
            $optInFastPeriod = $tempInteger;
            $tempMAType = $optInSlowMAType;
            $optInSlowMAType = $optInFastMAType;
            $optInFastMAType = $tempMAType;
        }
        $lookbackLargest = CTrader_Module_Lookback::movingAverageLookback($optInFastPeriod, $optInFastMAType);
        $tempInteger = CTrader_Module_Lookback::movingAverageLookback($optInSlowPeriod, $optInSlowMAType);
        if ($tempInteger > $lookbackLargest) {
            $lookbackLargest = $tempInteger;
        }
        $lookbackSignal = CTrader_Module_Lookback::movingAverageLookback($optInSignalPeriod, $optInSignalMAType);
        $lookbackTotal = $lookbackSignal + $lookbackLargest;
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $tempInteger = ($endIdx - $startIdx) + 1 + $lookbackSignal;
        $fastMABuffer = static::double($tempInteger);
        $slowMABuffer = static::double($tempInteger);
        $tempInteger = $startIdx - $lookbackSignal;
        $ReturnCode = CTrader_Module_OverlapStudies::movingAverage(
            $tempInteger,
            $endIdx,
            $inReal,
            $optInSlowPeriod,
            $optInSlowMAType,
            $outBegIdx1,
            $outNbElement1,
            $slowMABuffer
        );
        if ($ReturnCode != CTrader_ReturnCode::SUCCESS) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return $ReturnCode;
        }
        $ReturnCode = CTrader_Module_OverlapStudies::movingAverage(
            $tempInteger,
            $endIdx,
            $inReal,
            $optInFastPeriod,
            $optInFastMAType,
            $outBegIdx2,
            $outNbElement2,
            $fastMABuffer
        );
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
            $fastMABuffer[$i] = $fastMABuffer[$i] - $slowMABuffer[$i];
        }
        //System::arraycopy($fastMABuffer, $lookbackSignal, $outMACD, 0, ($endIdx - $startIdx) + 1);
        $outMACD = \array_slice($fastMABuffer, $lookbackSignal, ($endIdx - $startIdx) + 1);
        $ReturnCode = CTrader_Module_OverlapStudies::movingAverage(
            0,
            $outNbElement1 - 1,
            $fastMABuffer,
            $optInSignalPeriod,
            $optInSignalMAType,
            $outBegIdx2,
            $outNbElement2,
            $outMACDSignal
        );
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

    public static function macdFix(int $startIdx, int $endIdx, array $inReal, int $optInSignalPeriod, int &$outBegIdx, int &$outNBElement, array &$outMACD, array &$outMACDSignal, array &$outMACDHist): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInSignalPeriod == (PHP_INT_MIN)) {
            $optInSignalPeriod = 9;
        } elseif (((int) $optInSignalPeriod < 1) || ((int) $optInSignalPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        return static::TA_INT_MACD(
            $startIdx,
            $endIdx,
            $inReal,
            0,
            0,
            $optInSignalPeriod,
            $outBegIdx,
            $outNBElement,
            $outMACD,
            $outMACDSignal,
            $outMACDHist
        );
    }

    public static function mfi(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, array &$inVolume, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $money_flow_Idx = 0;
        $maxIdx_money_flow = (50 - 1);
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        if ($optInTimePeriod <= 0) {
            return CTrader_ReturnCode::ALLOC_ERROR;
        }
        $money_flow = \array_pad([], $optInTimePeriod, new CTrader_MoneyFlow());
        for ($_money_flow_index = 0; $_money_flow_index < $optInTimePeriod; $_money_flow_index++) {
            $money_flow[$_money_flow_index] = new CTrader_MoneyFlow();
        }
        $maxIdx_money_flow = ($optInTimePeriod - 1);

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MFI]);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx - $lookbackTotal;
        $prevValue = ($inHigh[$today] + $inLow[$today] + $inClose[$today]) / 3.0;
        $posSumMF = 0.0;
        $negSumMF = 0.0;
        $nullRun = 0;
        $today++;
        for ($i = $optInTimePeriod; $i > 0; $i--) {
            $tempValue1 = ($inHigh[$today] + $inLow[$today] + $inClose[$today]) / 3.0;
            $tempValue2 = $tempValue1 - $prevValue;
            if (abs($tempValue2) <= 0.00000000000001 * (abs($tempValue1) + abs($prevValue))) {
                $tempValue2 = 0.0;
            }
            $prevValue = $tempValue1;
            $tempValue1 *= $inVolume[$today++];
            if ($tempValue2 < 0) {
                ($money_flow[$money_flow_Idx])->negative = $tempValue1;
                $negSumMF += $tempValue1;
                ($money_flow[$money_flow_Idx])->positive = 0.0;
            } elseif ($tempValue2 > 0) {
                ($money_flow[$money_flow_Idx])->positive = $tempValue1;
                $posSumMF += $tempValue1;
                ($money_flow[$money_flow_Idx])->negative = 0.0;
            } else {
                ($money_flow[$money_flow_Idx])->positive = 0.0;
                ($money_flow[$money_flow_Idx])->negative = 0.0;
            }
            $nullRun = ($tempValue2 == 0.0 || $tempValue1 == 0.0) ? $nullRun + 1 : 0;
            if ($nullRun >= $optInTimePeriod) {
                $nullRun = $optInTimePeriod;
                $posSumMF = 0.0;
                $negSumMF = 0.0;
            }

            $money_flow_Idx++;
            if ($money_flow_Idx > $maxIdx_money_flow) {
                $money_flow_Idx = 0;
            }
        }
        if ($today > $startIdx) {
            $tempValue1 = $posSumMF + $negSumMF;
            if ($tempValue1 <= 0.0) {
                $outReal[$outIdx++] = 0.0;
            } else {
                $outReal[$outIdx++] = 100.0 * (min(max($posSumMF, 0.0), $tempValue1) / $tempValue1);
            }
        } else {
            while ($today < $startIdx) {
                $posSumMF -= ($money_flow[$money_flow_Idx])->positive;
                $negSumMF -= ($money_flow[$money_flow_Idx])->negative;
                $tempValue1 = ($inHigh[$today] + $inLow[$today] + $inClose[$today]) / 3.0;
                $tempValue2 = $tempValue1 - $prevValue;
                if (abs($tempValue2) <= 0.00000000000001 * (abs($tempValue1) + abs($prevValue))) {
                    $tempValue2 = 0.0;
                }
                $prevValue = $tempValue1;
                $tempValue1 *= $inVolume[$today++];
                if ($tempValue2 < 0) {
                    ($money_flow[$money_flow_Idx])->negative = $tempValue1;
                    $negSumMF += $tempValue1;
                    ($money_flow[$money_flow_Idx])->positive = 0.0;
                } elseif ($tempValue2 > 0) {
                    ($money_flow[$money_flow_Idx])->positive = $tempValue1;
                    $posSumMF += $tempValue1;
                    ($money_flow[$money_flow_Idx])->negative = 0.0;
                } else {
                    ($money_flow[$money_flow_Idx])->positive = 0.0;
                    ($money_flow[$money_flow_Idx])->negative = 0.0;
                }
                $nullRun = ($tempValue2 == 0.0 || $tempValue1 == 0.0) ? $nullRun + 1 : 0;
                if ($nullRun >= $optInTimePeriod) {
                    $nullRun = $optInTimePeriod;
                    $posSumMF = 0.0;
                    $negSumMF = 0.0;
                }

                $money_flow_Idx++;
                if ($money_flow_Idx > $maxIdx_money_flow) {
                    $money_flow_Idx = 0;
                }
            }
        }
        while ($today <= $endIdx) {
            $posSumMF -= ($money_flow[$money_flow_Idx])->positive;
            $negSumMF -= ($money_flow[$money_flow_Idx])->negative;
            $tempValue1 = ($inHigh[$today] + $inLow[$today] + $inClose[$today]) / 3.0;
            $tempValue2 = $tempValue1 - $prevValue;
            if (abs($tempValue2) <= 0.00000000000001 * (abs($tempValue1) + abs($prevValue))) {
                $tempValue2 = 0.0;
            }
            $prevValue = $tempValue1;
            $tempValue1 *= $inVolume[$today++];
            if ($tempValue2 < 0) {
                ($money_flow[$money_flow_Idx])->negative = $tempValue1;
                $negSumMF += $tempValue1;
                ($money_flow[$money_flow_Idx])->positive = 0.0;
            } elseif ($tempValue2 > 0) {
                ($money_flow[$money_flow_Idx])->positive = $tempValue1;
                $posSumMF += $tempValue1;
                ($money_flow[$money_flow_Idx])->negative = 0.0;
            } else {
                ($money_flow[$money_flow_Idx])->positive = 0.0;
                ($money_flow[$money_flow_Idx])->negative = 0.0;
            }
            $nullRun = ($tempValue2 == 0.0 || $tempValue1 == 0.0) ? $nullRun + 1 : 0;
            if ($nullRun >= $optInTimePeriod) {
                $nullRun = $optInTimePeriod;
                $posSumMF = 0.0;
                $negSumMF = 0.0;
            }
            $tempValue1 = $posSumMF + $negSumMF;
            if ($tempValue1 <= 0.0) {
                $outReal[$outIdx++] = 0.0;
            } else {
                $outReal[$outIdx++] = 100.0 * (min(max($posSumMF, 0.0), $tempValue1) / $tempValue1);
            }

            $money_flow_Idx++;
            if ($money_flow_Idx > $maxIdx_money_flow) {
                $money_flow_Idx = 0;
            }
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function minusDI(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod > 1) {
            $lookbackTotal = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MINUS_DI]);
        } else {
            $lookbackTotal = 1;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        if ($optInTimePeriod <= 1) {
            $outBegIdx = $startIdx;
            $today = $startIdx - 1;
            $prevHigh = $inHigh[$today];
            $prevLow = $inLow[$today];
            $prevClose = $inClose[$today];
            while ($today < $endIdx) {
                $today++;
                $tempReal = $inHigh[$today];
                $diffP = $tempReal - $prevHigh;
                $prevHigh = $tempReal;
                $tempReal = $inLow[$today];
                $diffM = $prevLow - $tempReal;
                $prevLow = $tempReal;
                if (($diffM > 0) && ($diffP < $diffM)) {
                    $tempReal = $prevHigh - $prevLow;
                    $tempReal2 = abs($prevHigh - $prevClose);
                    if ($tempReal2 > $tempReal) {
                        $tempReal = $tempReal2;
                    }
                    $tempReal2 = abs($prevLow - $prevClose);
                    if ($tempReal2 > $tempReal) {
                        $tempReal = $tempReal2;
                    }

                    if ($tempReal <= 0.0) {
                        $outReal[$outIdx++] = (double) 0.0;
                    } else {
                        $outReal[$outIdx++] = $diffM / $tempReal;
                    }
                } else {
                    $outReal[$outIdx++] = (double) 0.0;
                }
                $prevClose = $inClose[$today];
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $today = $startIdx;
        $prevMinusDM = 0.0;
        $prevTR = 0.0;
        $today = $startIdx - $lookbackTotal;
        $prevHigh = $inHigh[$today];
        $prevLow = $inLow[$today];
        $prevClose = $inClose[$today];
        $i = $optInTimePeriod - 1;
        while ($i-- > 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            }

            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }

            $prevTR += $tempReal;
            $prevClose = $inClose[$today];
        }
        $i = (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MINUS_DI]) + 1;
        while ($i-- != 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM = $prevMinusDM - ($prevMinusDM / $optInTimePeriod) + $diffM;
            } else {
                $prevMinusDM = $prevMinusDM - ($prevMinusDM / $optInTimePeriod);
            }

            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }

            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
        }
        if ($prevTR > 0.0) {
            $outReal[0] = (100.0 * ($prevMinusDM / $prevTR));
        } else {
            $outReal[0] = 0.0;
        }
        $outIdx = 1;
        while ($today < $endIdx) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM = $prevMinusDM - ($prevMinusDM / $optInTimePeriod) + $diffM;
            } else {
                $prevMinusDM = $prevMinusDM - ($prevMinusDM / $optInTimePeriod);
            }

            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }

            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
            if ($prevTR > 0.0) {
                $outReal[$outIdx++] = (100.0 * ($prevMinusDM / $prevTR));
            } else {
                $outReal[$outIdx++] = 0.0;
            }
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function minusDM(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod > 1) {
            $lookbackTotal = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MINUS_DM]) - 1;
        } else {
            $lookbackTotal = 1;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        if ($optInTimePeriod <= 1) {
            $outBegIdx = $startIdx;
            $today = $startIdx - 1;
            $prevHigh = $inHigh[$today];
            $prevLow = $inLow[$today];
            while ($today < $endIdx) {
                $today++;
                $tempReal = $inHigh[$today];
                $diffP = $tempReal - $prevHigh;
                $prevHigh = $tempReal;
                $tempReal = $inLow[$today];
                $diffM = $prevLow - $tempReal;
                $prevLow = $tempReal;
                if (($diffM > 0) && ($diffP < $diffM)) {
                    $outReal[$outIdx++] = $diffM;
                } else {
                    $outReal[$outIdx++] = 0;
                }
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $prevMinusDM = 0.0;
        $today = $startIdx - $lookbackTotal;
        $prevHigh = $inHigh[$today];
        $prevLow = $inLow[$today];
        $i = $optInTimePeriod - 1;
        while ($i-- > 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM += $diffM;
            }
        }
        $i = (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MINUS_DM]);
        while ($i-- != 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM = $prevMinusDM - ($prevMinusDM / $optInTimePeriod) + $diffM;
            } else {
                $prevMinusDM = $prevMinusDM - ($prevMinusDM / $optInTimePeriod);
            }
        }
        $outReal[0] = $prevMinusDM;
        $outIdx = 1;
        while ($today < $endIdx) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffM > 0) && ($diffP < $diffM)) {
                $prevMinusDM = $prevMinusDM - ($prevMinusDM / $optInTimePeriod) + $diffM;
            } else {
                $prevMinusDM = $prevMinusDM - ($prevMinusDM / $optInTimePeriod);
            }
            $outReal[$outIdx++] = $prevMinusDM;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function mom(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < $optInTimePeriod) {
            $startIdx = $optInTimePeriod;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $inIdx = $startIdx;
        $trailingIdx = $startIdx - $optInTimePeriod;
        while ($inIdx <= $endIdx) {
            $outReal[$outIdx++] = $inReal[$inIdx++] - $inReal[$trailingIdx++];
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function plusDI(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod > 1) {
            $lookbackTotal = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::PLUS_DI]);
        } else {
            $lookbackTotal = 1;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        if ($optInTimePeriod <= 1) {
            $outBegIdx = $startIdx;
            $today = $startIdx - 1;
            $prevHigh = $inHigh[$today];
            $prevLow = $inLow[$today];
            $prevClose = $inClose[$today];
            while ($today < $endIdx) {
                $today++;
                $tempReal = $inHigh[$today];
                $diffP = $tempReal - $prevHigh;
                $prevHigh = $tempReal;
                $tempReal = $inLow[$today];
                $diffM = $prevLow - $tempReal;
                $prevLow = $tempReal;
                if (($diffP > 0) && ($diffP > $diffM)) {
                    $tempReal = $prevHigh - $prevLow;
                    $tempReal2 = abs($prevHigh - $prevClose);
                    if ($tempReal2 > $tempReal) {
                        $tempReal = $tempReal2;
                    }
                    $tempReal2 = abs($prevLow - $prevClose);
                    if ($tempReal2 > $tempReal) {
                        $tempReal = $tempReal2;
                    }

                    if ($tempReal <= 0.0) {
                        $outReal[$outIdx++] = (double) 0.0;
                    } else {
                        $outReal[$outIdx++] = $diffP / $tempReal;
                    }
                } else {
                    $outReal[$outIdx++] = (double) 0.0;
                }
                $prevClose = $inClose[$today];
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $today = $startIdx;
        $prevPlusDM = 0.0;
        $prevTR = 0.0;
        $today = $startIdx - $lookbackTotal;
        $prevHigh = $inHigh[$today];
        $prevLow = $inLow[$today];
        $prevClose = $inClose[$today];
        $i = $optInTimePeriod - 1;
        while ($i-- > 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }
            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $prevTR += $tempReal;
            $prevClose = $inClose[$today];
        }
        $i = (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::PLUS_DI]) + 1;
        while ($i-- != 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM = $prevPlusDM - ($prevPlusDM / $optInTimePeriod) + $diffP;
            } else {
                $prevPlusDM = $prevPlusDM - ($prevPlusDM / $optInTimePeriod);
            }
            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }

            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
        }
        if ($prevTR > 0.0) {
            $outReal[0] = (100.0 * ($prevPlusDM / $prevTR));
        } else {
            $outReal[0] = 0.0;
        }
        $outIdx = 1;
        while ($today < $endIdx) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM = $prevPlusDM - ($prevPlusDM / $optInTimePeriod) + $diffP;
            } else {
                $prevPlusDM = $prevPlusDM - ($prevPlusDM / $optInTimePeriod);
            }
            $tempReal = $prevHigh - $prevLow;
            $tempReal2 = abs($prevHigh - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $tempReal2 = abs($prevLow - $prevClose);
            if ($tempReal2 > $tempReal) {
                $tempReal = $tempReal2;
            }
            $prevTR = $prevTR - ($prevTR / $optInTimePeriod) + $tempReal;
            $prevClose = $inClose[$today];
            if ($prevTR > 0.0) {
                $outReal[$outIdx++] = (100.0 * ($prevPlusDM / $prevTR));
            } else {
                $outReal[$outIdx++] = 0.0;
            }
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function plusDM(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInTimePeriod > 1) {
            $lookbackTotal = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::PLUS_DM]) - 1;
        } else {
            $lookbackTotal = 1;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        if ($optInTimePeriod <= 1) {
            $outBegIdx = $startIdx;
            $today = $startIdx - 1;
            $prevHigh = $inHigh[$today];
            $prevLow = $inLow[$today];
            while ($today < $endIdx) {
                $today++;
                $tempReal = $inHigh[$today];
                $diffP = $tempReal - $prevHigh;
                $prevHigh = $tempReal;
                $tempReal = $inLow[$today];
                $diffM = $prevLow - $tempReal;
                $prevLow = $tempReal;
                if (($diffP > 0) && ($diffP > $diffM)) {
                    $outReal[$outIdx++] = $diffP;
                } else {
                    $outReal[$outIdx++] = 0;
                }
            }
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $prevPlusDM = 0.0;
        $today = $startIdx - $lookbackTotal;
        $prevHigh = $inHigh[$today];
        $prevLow = $inLow[$today];
        $i = $optInTimePeriod - 1;
        while ($i-- > 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM += $diffP;
            }
        }
        $i = (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::PLUS_DM]);
        while ($i-- != 0) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM = $prevPlusDM - ($prevPlusDM / $optInTimePeriod) + $diffP;
            } else {
                $prevPlusDM = $prevPlusDM - ($prevPlusDM / $optInTimePeriod);
            }
        }
        $outReal[0] = $prevPlusDM;
        $outIdx = 1;
        while ($today < $endIdx) {
            $today++;
            $tempReal = $inHigh[$today];
            $diffP = $tempReal - $prevHigh;
            $prevHigh = $tempReal;
            $tempReal = $inLow[$today];
            $diffM = $prevLow - $tempReal;
            $prevLow = $tempReal;
            if (($diffP > 0) && ($diffP > $diffM)) {
                $prevPlusDM = $prevPlusDM - ($prevPlusDM / $optInTimePeriod) + $diffP;
            } else {
                $prevPlusDM = $prevPlusDM - ($prevPlusDM / $optInTimePeriod);
            }
            $outReal[$outIdx++] = $prevPlusDM;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function ppo(int $startIdx, int $endIdx, array $inReal, int $optInFastPeriod, int $optInSlowPeriod, int $optInMAType, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = CTrader_Enum_MovingAverageType::EMA;
        }
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInFastPeriod == (PHP_INT_MIN)) {
            $optInFastPeriod = 12;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (PHP_INT_MIN)) {
            $optInSlowPeriod = 26;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $tempBuffer = static::double($endIdx - $startIdx + 1);
        $one = 1;
        $ReturnCode = static::TA_INT_PO(
            $startIdx,
            $endIdx,
            $inReal,
            $optInFastPeriod,
            $optInSlowPeriod,
            $optInMAType,
            $outBegIdx,
            $outNBElement,
            $outReal,
            $tempBuffer,
            $one
        );

        return $ReturnCode;
    }

    public static function roc(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < $optInTimePeriod) {
            $startIdx = $optInTimePeriod;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $inIdx = $startIdx;
        $trailingIdx = $startIdx - $optInTimePeriod;
        while ($inIdx <= $endIdx) {
            $tempReal = $inReal[$trailingIdx++];
            if ($tempReal != 0.0) {
                $outReal[$outIdx++] = (($inReal[$inIdx] / $tempReal) - 1.0) * 100.0;
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            $inIdx++;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function rocP(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < $optInTimePeriod) {
            $startIdx = $optInTimePeriod;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $inIdx = $startIdx;
        $trailingIdx = $startIdx - $optInTimePeriod;
        while ($inIdx <= $endIdx) {
            $tempReal = $inReal[$trailingIdx++];
            if ($tempReal != 0.0) {
                $outReal[$outIdx++] = ($inReal[$inIdx] - $tempReal) / $tempReal;
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            $inIdx++;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function rocR(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < $optInTimePeriod) {
            $startIdx = $optInTimePeriod;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $inIdx = $startIdx;
        $trailingIdx = $startIdx - $optInTimePeriod;
        while ($inIdx <= $endIdx) {
            $tempReal = $inReal[$trailingIdx++];
            if ($tempReal != 0.0) {
                $outReal[$outIdx++] = ($inReal[$inIdx] / $tempReal);
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            $inIdx++;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function rocR100(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($startIdx < $optInTimePeriod) {
            $startIdx = $optInTimePeriod;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $inIdx = $startIdx;
        $trailingIdx = $startIdx - $optInTimePeriod;
        while ($inIdx <= $endIdx) {
            $tempReal = $inReal[$trailingIdx++];
            if ($tempReal != 0.0) {
                $outReal[$outIdx++] = ($inReal[$inIdx] / $tempReal) * 100.0;
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            $inIdx++;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function trix(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $nbElement = 0;
        $begIdx = 0;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $emaLookback = CTrader_Module_Lookback::emaLookback($optInTimePeriod);
        $rocLookback = CTrader_Module_Lookback::rocRLookback(1);
        $totalLookback = ($emaLookback * 3) + $rocLookback;
        if ($startIdx < $totalLookback) {
            $startIdx = $totalLookback;
        }
        if ($startIdx > $endIdx) {
            $outNBElement = 0;
            $outBegIdx = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $nbElementToOutput = ($endIdx - $startIdx) + 1 + $totalLookback;
        $tempBuffer = static::double($nbElementToOutput);
        $k = ((double) 2.0 / ((double) ($optInTimePeriod + 1)));
        $ReturnCode = static::TA_INT_EMA(
            ($startIdx - $totalLookback),
            $endIdx,
            $inReal,
            $optInTimePeriod,
            $k,
            $begIdx,
            $nbElement,
            $tempBuffer
        );
        if (($ReturnCode != CTrader_ReturnCode::SUCCESS) || ($nbElement == 0)) {
            $outNBElement = 0;
            $outBegIdx = 0;

            return $ReturnCode;
        }
        $nbElementToOutput--;
        $nbElementToOutput -= $emaLookback;
        $ReturnCode = static::TA_INT_EMA(
            0,
            $nbElementToOutput,
            $tempBuffer,
            $optInTimePeriod,
            $k,
            $begIdx,
            $nbElement,
            $tempBuffer
        );
        if (($ReturnCode != CTrader_ReturnCode::SUCCESS) || ($nbElement == 0)) {
            $outNBElement = 0;
            $outBegIdx = 0;

            return $ReturnCode;
        }
        $nbElementToOutput -= $emaLookback;
        $ReturnCode = static::TA_INT_EMA(
            0,
            $nbElementToOutput,
            $tempBuffer,
            $optInTimePeriod,
            $k,
            $begIdx,
            $nbElement,
            $tempBuffer
        );
        if (($ReturnCode != CTrader_ReturnCode::SUCCESS) || ($nbElement == 0)) {
            $outNBElement = 0;
            $outBegIdx = 0;

            return $ReturnCode;
        }
        $nbElementToOutput -= $emaLookback;
        $ReturnCode = self::roc(
            0,
            $nbElementToOutput,
            $tempBuffer,
            1,
            $begIdx,
            $outNBElement,
            $outReal
        );
        if (($ReturnCode != CTrader_ReturnCode::SUCCESS) || ((int) $outNBElement == 0)) {
            $outNBElement = 0;
            $outBegIdx = 0;

            return $ReturnCode;
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function ultOsc(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod1, int $optInTimePeriod2, int $optInTimePeriod3, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($RetCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $RetCode;
        }
        $usedFlag = \array_pad([], 3, 0);
        $periods = \array_pad([], 3, 0);
        $sortedPeriods = \array_pad([], 3, 0);
        if ((int) $optInTimePeriod1 == (PHP_INT_MIN)) {
            $optInTimePeriod1 = 7;
        } elseif (((int) $optInTimePeriod1 < 1) || ((int) $optInTimePeriod1 > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInTimePeriod2 == (PHP_INT_MIN)) {
            $optInTimePeriod2 = 14;
        } elseif (((int) $optInTimePeriod2 < 1) || ((int) $optInTimePeriod2 > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInTimePeriod3 == (PHP_INT_MIN)) {
            $optInTimePeriod3 = 28;
        } elseif (((int) $optInTimePeriod3 < 1) || ((int) $optInTimePeriod3 > 100000)) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $outBegIdx = 0;
        $outNBElement = 0;
        $periods[0] = $optInTimePeriod1;
        $periods[1] = $optInTimePeriod2;
        $periods[2] = $optInTimePeriod3;
        $usedFlag[0] = 0;
        $usedFlag[1] = 0;
        $usedFlag[2] = 0;
        for ($i = 0; $i < 3; ++$i) {
            $longestPeriod = 0;
            $longestIndex = 0;
            for ($j = 0; $j < 3; ++$j) {
                if (($usedFlag[$j] == 0) && ($periods[$j] > $longestPeriod)) {
                    $longestPeriod = $periods[$j];
                    $longestIndex = $j;
                }
            }
            $usedFlag[$longestIndex] = 1;
            $sortedPeriods[$i] = $longestPeriod;
        }
        $optInTimePeriod1 = $sortedPeriods[2];
        $optInTimePeriod2 = $sortedPeriods[1];
        $optInTimePeriod3 = $sortedPeriods[0];
        $lookbackTotal = CTrader_Module_Lookback::ultOscLookback($optInTimePeriod1, $optInTimePeriod2, $optInTimePeriod3);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $a1Total = 0;
        $b1Total = 0;
        for ($i = $startIdx - $optInTimePeriod1 + 1; $i < $startIdx; ++$i) {
            $tempLT = $inLow[$i];
            $tempHT = $inHigh[$i];
            $tempCY = $inClose[$i - 1];
            $trueLow = ((($tempLT) < ($tempCY)) ? ($tempLT) : ($tempCY));
            $closeMinusTrueLow = $inClose[$i] - $trueLow;
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }

            $a1Total += $closeMinusTrueLow;
            $b1Total += $trueRange;
        }

        $a2Total = 0;
        $b2Total = 0;
        for ($i = $startIdx - $optInTimePeriod2 + 1; $i < $startIdx; ++$i) {
            $tempLT = $inLow[$i];
            $tempHT = $inHigh[$i];
            $tempCY = $inClose[$i - 1];
            $trueLow = ((($tempLT) < ($tempCY)) ? ($tempLT) : ($tempCY));
            $closeMinusTrueLow = $inClose[$i] - $trueLow;
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }

            $a2Total += $closeMinusTrueLow;
            $b2Total += $trueRange;
        }

        $a3Total = 0;
        $b3Total = 0;
        for ($i = $startIdx - $optInTimePeriod3 + 1; $i < $startIdx; ++$i) {
            $tempLT = $inLow[$i];
            $tempHT = $inHigh[$i];
            $tempCY = $inClose[$i - 1];
            $trueLow = ((($tempLT) < ($tempCY)) ? ($tempLT) : ($tempCY));
            $closeMinusTrueLow = $inClose[$i] - $trueLow;
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }

            $a3Total += $closeMinusTrueLow;
            $b3Total += $trueRange;
        }

        $today = $startIdx;
        $outIdx = 0;
        $trailingIdx1 = $today - $optInTimePeriod1 + 1;
        $trailingIdx2 = $today - $optInTimePeriod2 + 1;
        $trailingIdx3 = $today - $optInTimePeriod3 + 1;
        while ($today <= $endIdx) {
            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $trueLow = ((($tempLT) < ($tempCY)) ? ($tempLT) : ($tempCY));
            $closeMinusTrueLow = $inClose[$today] - $trueLow;
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }

            $a1Total += $closeMinusTrueLow;
            $a2Total += $closeMinusTrueLow;
            $a3Total += $closeMinusTrueLow;
            $b1Total += $trueRange;
            $b2Total += $trueRange;
            $b3Total += $trueRange;
            $output = 0.0;
            if ($b1Total > 0.0) {
                $output += 4.0 * ($a1Total / $b1Total);
            }
            if ($b2Total > 0.0) {
                $output += 2.0 * ($a2Total / $b2Total);
            }
            if ($b3Total > 0.0) {
                $output += $a3Total / $b3Total;
            }

            $tempLT = $inLow[$trailingIdx1];
            $tempHT = $inHigh[$trailingIdx1];
            $tempCY = $inClose[$trailingIdx1 - 1];
            $trueLow = ((($tempLT) < ($tempCY)) ? ($tempLT) : ($tempCY));
            $closeMinusTrueLow = $inClose[$trailingIdx1] - $trueLow;
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }

            $a1Total -= $closeMinusTrueLow;
            $b1Total -= $trueRange;

            $tempLT = $inLow[$trailingIdx2];
            $tempHT = $inHigh[$trailingIdx2];
            $tempCY = $inClose[$trailingIdx2 - 1];
            $trueLow = ((($tempLT) < ($tempCY)) ? ($tempLT) : ($tempCY));
            $closeMinusTrueLow = $inClose[$trailingIdx2] - $trueLow;
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }

            $a2Total -= $closeMinusTrueLow;
            $b2Total -= $trueRange;

            $tempLT = $inLow[$trailingIdx3];
            $tempHT = $inHigh[$trailingIdx3];
            $tempCY = $inClose[$trailingIdx3 - 1];
            $trueLow = ((($tempLT) < ($tempCY)) ? ($tempLT) : ($tempCY));
            $closeMinusTrueLow = $inClose[$trailingIdx3] - $trueLow;
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }

            $a3Total -= $closeMinusTrueLow;
            $b3Total -= $trueRange;
            $outReal[$outIdx] = 100.0 * ($output / 7.0);
            $outIdx++;
            $today++;
            $trailingIdx1++;
            $trailingIdx2++;
            $trailingIdx3++;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    public static function willR(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        $diff = 0.0;
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        $lowestIdx = $highestIdx = -1;
        $diff = $highest = $lowest = 0.0;
        while ($today <= $endIdx) {
            $tmp = $inLow[$today];
            if ($lowestIdx < $trailingIdx) {
                $lowestIdx = $trailingIdx;
                $lowest = $inLow[$lowestIdx];
                $i = $lowestIdx;
                while (++$i <= $today) {
                    $tmp = $inLow[$i];
                    if ($tmp < $lowest) {
                        $lowestIdx = $i;
                        $lowest = $tmp;
                    }
                }
                $diff = ($highest - $lowest) / (-100.0);
            } elseif ($tmp <= $lowest) {
                $lowestIdx = $today;
                $lowest = $tmp;
                $diff = ($highest - $lowest) / (-100.0);
            }
            $tmp = $inHigh[$today];
            if ($highestIdx < $trailingIdx) {
                $highestIdx = $trailingIdx;
                $highest = $inHigh[$highestIdx];
                $i = $highestIdx;
                while (++$i <= $today) {
                    $tmp = $inHigh[$i];
                    if ($tmp > $highest) {
                        $highestIdx = $i;
                        $highest = $tmp;
                    }
                }
                $diff = ($highest - $lowest) / (-100.0);
            } elseif ($tmp >= $highest) {
                $highestIdx = $today;
                $highest = $tmp;
                $diff = ($highest - $lowest) / (-100.0);
            }
            if ($diff != 0.0) {
                $outReal[$outIdx++] = ($highest - $inClose[$today]) / $diff;
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            $trailingIdx++;
            $today++;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Accelerator/Decelerator Oscillator (TA-Lib AC).
     */
    public static function ac(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_oscBuffer = [];
        $oscBuffer = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 5;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 34;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 5;
        }
        elseif ((int) $optInSignalPeriod < 2 || (int) $optInSignalPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::acLookback($optInFastPeriod, $optInSlowPeriod, $optInSignalPeriod);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        if ($optInSignalPeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSignalPeriod > 32) {
            $oscBuffer = [];

        }
        else {
            $oscBuffer = [];
        }
        $maxIdx_oscBuffer = ($optInSignalPeriod - 1);
        $oscBuffer_Idx = 0;

        $oscStartIdx = $startIdx - ($optInSignalPeriod - 1);
        $sumFast = 0.0;
        $sumSlow = 0.0;
        $sumSignal = 0.0;
        $trailingFastIdx = $oscStartIdx - ($optInFastPeriod - 1);
        $trailingSlowIdx = $oscStartIdx - ($optInSlowPeriod - 1);
        $i = $startIdx - $lookbackTotal;
        while ($i < $oscStartIdx) {
            $medianPrice = ($inHigh[$i] + $inLow[$i]) / 2.0;
            if ($i >= $trailingFastIdx) {
                $sumFast += $medianPrice;
            }
            if ($i >= $trailingSlowIdx) {
                $sumSlow += $medianPrice;
            }
            $i = $i + 1;
        } while ($i < $startIdx) {
            $medianPrice = ($inHigh[$i] + $inLow[$i]) / 2.0;
            $sumFast += $medianPrice;
            $sumSlow += $medianPrice;
            $osc = $sumFast / (float) $optInFastPeriod - $sumSlow / (float) $optInSlowPeriod;
            $sumFast -= ($inHigh[$trailingFastIdx] + $inLow[$trailingFastIdx]) / 2.0;
            $sumSlow -= ($inHigh[$trailingSlowIdx] + $inLow[$trailingSlowIdx]) / 2.0;
            $trailingFastIdx = $trailingFastIdx + 1;
            $trailingSlowIdx = $trailingSlowIdx + 1;
            $i = $i + 1;
            $oscBuffer[$oscBuffer_Idx] = $osc;
            $sumSignal += $osc;
            $oscBuffer_Idx++;
            if ($oscBuffer_Idx > $maxIdx_oscBuffer) {
            $oscBuffer_Idx = 0;
            }
        }

        $outIdx = 0;
        while ($i <= $endIdx) {
            $medianPrice = ($inHigh[$i] + $inLow[$i]) / 2.0;
            $sumFast += $medianPrice;
            $sumSlow += $medianPrice;

            $osc = $sumFast / (float) $optInFastPeriod - $sumSlow / (float) $optInSlowPeriod;
            $sumFast -= ($inHigh[$trailingFastIdx] + $inLow[$trailingFastIdx]) / 2.0;
            $sumSlow -= ($inHigh[$trailingSlowIdx] + $inLow[$trailingSlowIdx]) / 2.0;
            $trailingFastIdx = $trailingFastIdx + 1;
            $trailingSlowIdx = $trailingSlowIdx + 1;
            $i = $i + 1;

            $oscBuffer[$oscBuffer_Idx] = $osc;
            $sumSignal += $osc;
            $tempReal = $osc - $sumSignal / (float) $optInSignalPeriod;
            $oscBuffer_Idx++;
            if ($oscBuffer_Idx > $maxIdx_oscBuffer) {
            $oscBuffer_Idx = 0;
            }
            $sumSignal -= $oscBuffer[$oscBuffer_Idx];
            $outReal[$outIdx] = $tempReal;
            $outIdx = $outIdx + 1;
        }
        if ($oscBuffer != []) {
        $oscBuffer = [];
        }

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Awesome Oscillator (TA-Lib AO).
     */
    public static function ao(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInFastPeriod, int $optInSlowPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 5;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 34;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = (int) CTrader_Module_Lookback::aoLookback($optInFastPeriod, $optInSlowPeriod);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $sumFast = 0.0;
        $sumSlow = 0.0;
        $trailingFastIdx = $startIdx - (int) ($optInFastPeriod - 1);
        $trailingSlowIdx = $startIdx - (int) ($optInSlowPeriod - 1);
        $i = $startIdx - $lookbackTotal;
        while ($i < $startIdx) {
            $medianPrice = ($inHigh[$i] + $inLow[$i]) / 2.0;
            if ($i >= $trailingFastIdx) {
                $sumFast += $medianPrice;
            }
            if ($i >= $trailingSlowIdx) {
                $sumSlow += $medianPrice;
            }
            $i = $i + 1;
        }

        $outIdx = 0;
        while ($i <= $endIdx) {
            $medianPrice = ($inHigh[$i] + $inLow[$i]) / 2.0;
            $sumFast += $medianPrice;
            $sumSlow += $medianPrice;
            $i = $i + 1;

            $tempReal = $sumFast / (float) $optInFastPeriod - $sumSlow / (float) $optInSlowPeriod;

            $sumFast -= ($inHigh[$trailingFastIdx] + $inLow[$trailingFastIdx]) / 2.0;
            $sumSlow -= ($inHigh[$trailingSlowIdx] + $inLow[$trailingSlowIdx]) / 2.0;
            $trailingFastIdx = $trailingFastIdx + 1;
            $trailingSlowIdx = $trailingSlowIdx + 1;
            $outReal[$outIdx] = $tempReal;
            $outIdx = $outIdx + 1;
        }

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Wilder Accumulative Swing Index (TA-Lib ASI).
     */
    public static function asi(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInLimitMove, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInLimitMove == (-4e+37)) {
            $optInLimitMove = 3;
        }
        elseif (!($optInLimitMove >= 1e-8 && $optInLimitMove <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $prevClose = $inClose[$startIdx];
        $prevBody = $prevClose - $inOpen[$startIdx];
        $sum = 0.0;
        $outReal[0] = $sum;
        $outIdx = 1;
        for ($i = $startIdx + 1; $i <= $endIdx; $i += 1) {
            $tempOpen = $inOpen[$i];
            $tempHigh = $inHigh[$i];
            $tempLow = $inLow[$i];
            $tempClose = $inClose[$i];
            $body = $tempClose - $tempOpen;
            $n = $tempClose - $prevClose;
            $n += 0.5 * $body;
            $n += 0.25 * $prevBody;
            $up = abs($tempHigh - $prevClose);
            $dn = abs($tempLow - $prevClose);
            $rg = abs($tempHigh - $tempLow);
            $k = ((($up) > ($dn)) ? ($up) : ($dn));
            $r = ((($up - 0.5 * $dn) > ($dn - 0.5 * $up)) ? ($up - 0.5 * $dn) : ($dn - 0.5 * $up));
            $r = ((($r) > ($rg)) ? ($r) : ($rg));
            $r += 0.25 * abs($prevBody);
            if ($r == 0.0) {
                $swing = 0.0;
            } else {
                $swing = 50.0 * ($n / $r) * ($k / $optInLimitMove);
            }
            $sum += $swing;
            $outReal[$outIdx] = $sum;
            $outIdx += 1;
            $prevClose = $tempClose;
            $prevBody = $body;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Center of Gravity Oscillator (TA-Lib CG).
     */
    public static function cg(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $limbs = 0;

        $stickyBars = 0;

        $maxAbs = 0.0;

        $x = 0.0;
        $y = 0.0;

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

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::cgLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $periodDouble = (float) $optInTimePeriod;
        $flatValue = -($periodDouble + 1.0) * 0.5;
        $weightTotal = 1.0;
        while ($weightTotal < $periodDouble * ($periodDouble + 1.0) * 0.5) {
            $weightTotal *= 2.0;
        }
        $width2 = 9.007199254740992e15 / $weightTotal;
        $ylim2 = 0.25 * $width2 * $width2;
        $width3 = $width2;
        if ($width3 > 67108864.0) {
            $width3 = 67108864.0;
        }
        $ylim3 = 0.25 * $width2 * $width3 * $width3;

        $head2 = 1.0;
        while ($head2 * $head2 * 9.007199254740992e15 < $ylim2) {
            $head2 *= 2.0;
        }
        $head3 = 1.0;
        while ($head3 * $head3 * 9.007199254740992e15 < $ylim3) {
            $head3 *= 2.0;
        }
        $limbs = 0;
        $stickyBars = 0;
        $scale = 1.0;
        $width = 1.0;
        $invWidth = 1.0;
        $widthSq = 1.0;
        $invWidthSq = 1.0;
        $ylim = 0.0;
        $half = 1.0;
        $denA = 0.0;
        $denB = 0.0;
        $denC = 0.0;
        $numA = 0.0;
        $numB = 0.0;
        $numC = 0.0;
        $num = 0.0;
        $den = 0.0;
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $lookbackTotal;
        while ($today <= $endIdx) {

            $fits = 0;
            $x = $inReal[$today];
            $y = $x * $scale;
            if ($limbs == 2) {
                if (abs($y) < $ylim && ($y != 0.0 || $x == 0.0)) {
                    $t = $y * $invWidth;
                    $a = $t + 6.755399441055744e15 - 6.755399441055744e15;
                    $t = $a * $width;
                    $c = $y - $t;
                    if ($c + 6.755399441055744e15 - 6.755399441055744e15 == $c) {
                        $denA += $a;
                        $denC += $c;
                        $numA += $denA;
                        $numC += $denC;
                        $fits = 1;
                    }
                }
            } elseif ($limbs == 3) {
                if (abs($y) < $ylim && ($y != 0.0 || $x == 0.0)) {
                    $t = $y * $invWidthSq;
                    $a = $t + 6.755399441055744e15 - 6.755399441055744e15;
                    $t = $a * $widthSq;
                    $q = $y - $t;
                    $t = $q * $invWidth;
                    $b = $t + 6.755399441055744e15 - 6.755399441055744e15;
                    $t = $b * $width;
                    $c = $q - $t;
                    if ($c + 6.755399441055744e15 - 6.755399441055744e15 == $c) {
                        $denA += $a;
                        $denB += $b;
                        $denC += $c;
                        $numA += $denA;
                        $numB += $denB;
                        $numC += $denC;
                        $fits = 1;
                    }
                }
            }
            if ($fits == 0 && $limbs == 0 && $stickyBars > 0) {

                $stickyBars -= 1;
                $num = 0.0;
                $den = 0.0;
                for ($j = $today - $lookbackTotal; $j <= $today; $j += 1) {
                    $den += $inReal[$j];
                    $num += $den;
                }
            } elseif ($fits == 0) {

                $maxAbs = 0.0;
                $maxAt = 0;
                $k = 0;
                for ($j = $today - $lookbackTotal; $j <= $today; $j += 1) {
                    $x = abs($inReal[$j]);
                    if ($x >= $maxAbs) {
                        $maxAbs = $x;
                        $maxAt = $k;
                    }
                    $k += 1;
                }

                if ($maxAbs > 0.0 && $maxAbs <= 1.7976931348623157e308) {
                    while ($half * 65536.0 <= $maxAbs) {
                        $half *= 65536.0;
                    } while ($half * 2.0 <= $maxAbs) {
                        $half *= 2.0;
                    } while ($half > $maxAbs * 65536.0) {
                        $half *= 0.0000152587890625;
                    } while ($half > $maxAbs) {
                        $half *= 0.5;
                    }
                }

                $scale2Lo = $ylim2 * 0.5 / $half;
                if ($scale2Lo > 4.49423283715579e307) {
                    $scale2Lo = 4.49423283715579e307;
                }
                $scale2Mid = $scale2Lo / $head2;
                $scale3Lo = $ylim3 * 0.5 / $half;
                if ($scale3Lo > 4.49423283715579e307) {
                    $scale3Lo = 4.49423283715579e307;
                }
                $scale3Mid = $scale3Lo / $head3;

                $fit2Mid = 1;
                $fit2Lo = 1;
                $fit3Mid = 1;
                $failAt = -1;
                $num = 0.0;
                $den = 0.0;
                $k = 0;
                for ($j = $today - $lookbackTotal; $j <= $today; $j += 1) {
                    $x = $inReal[$j];
                    $den += $x;
                    $num += $den;
                    $y = abs($x * $scale2Mid);
                    if (!($y < $ylim2) || ($y < 4.503599627370496e15 && $y + 4.503599627370496e15 - 4.503599627370496e15 != $y) || ($y == 0.0 && $x != 0.0)) {
                        $fit2Mid = 0;
                    }
                    $y = abs($x * $scale2Lo);
                    if (!($y < $ylim2) || ($y < 4.503599627370496e15 && $y + 4.503599627370496e15 - 4.503599627370496e15 != $y) || ($y == 0.0 && $x != 0.0)) {
                        $fit2Lo = 0;
                    }
                    $y = abs($x * $scale3Mid);
                    if (!($y < $ylim3) || ($y < 4.503599627370496e15 && $y + 4.503599627370496e15 - 4.503599627370496e15 != $y) || ($y == 0.0 && $x != 0.0)) {
                        $fit3Mid = 0;
                    }
                    $y = abs($x * $scale3Lo);
                    if (!($y < $ylim3) || ($y < 4.503599627370496e15 && $y + 4.503599627370496e15 - 4.503599627370496e15 != $y) || ($y == 0.0 && $x != 0.0)) {
                        $failAt = $k;
                    }
                    $k += 1;
                }
                $limbs = 0;
                if ($failAt >= 0) {
                    if ($failAt < $maxAt) {
                        $stickyBars = $failAt;
                    } else {
                        $stickyBars = $maxAt;
                    }
                } else {
                    if ($fit2Mid == 1 || $fit2Lo == 1) {
                        $limbs = 2;
                        $width = $width2;
                        $ylim = $ylim2;
                        if ($fit2Mid == 1) {
                            $scale = $scale2Mid;
                        } else {
                            $scale = $scale2Lo;
                        }
                    } else {
                        $limbs = 3;
                        $width = $width3;
                        $ylim = $ylim3;
                        if ($fit3Mid == 1) {
                            $scale = $scale3Mid;
                        } else {
                            $scale = $scale3Lo;
                        }
                    }
                    $invWidth = 1.0 / $width;
                    $widthSq = $width * $width;
                    $invWidthSq = $invWidth * $invWidth;
                    $denA = 0.0;
                    $denB = 0.0;
                    $denC = 0.0;
                    $numA = 0.0;
                    $numB = 0.0;
                    $numC = 0.0;
                    if ($limbs == 2) {
                        for ($j = $today - $lookbackTotal; $j <= $today; $j += 1) {
                            $y = $inReal[$j] * $scale;
                            $t = $y * $invWidth;
                            $a = $t + 6.755399441055744e15 - 6.755399441055744e15;
                            $t = $a * $width;
                            $c = $y - $t;
                            $denA += $a;
                            $denC += $c;
                            $numA += $denA;
                            $numC += $denC;
                        }
                    } else {
                        for ($j = $today - $lookbackTotal; $j <= $today; $j += 1) {
                            $y = $inReal[$j] * $scale;
                            $t = $y * $invWidthSq;
                            $a = $t + 6.755399441055744e15 - 6.755399441055744e15;
                            $t = $a * $widthSq;
                            $q = $y - $t;
                            $t = $q * $invWidth;
                            $b = $t + 6.755399441055744e15 - 6.755399441055744e15;
                            $t = $b * $width;
                            $c = $q - $t;
                            $denA += $a;
                            $denB += $b;
                            $denC += $c;
                            $numA += $denA;
                            $numB += $denB;
                            $numC += $denC;
                        }
                    }
                }
            }

            if ($limbs == 2) {
                $t = $denA * $width;
                $den = $t + $denC;
                $t = $numA * $width;
                $num = $t + $numC;
            } elseif ($limbs == 3) {
                $t = $denC * $invWidth;
                $q = $t + 6.755399441055744e15 - 6.755399441055744e15;
                $b = $denB + $q;
                $t = $q * $width;
                $c = $denC - $t;
                $t = $b * $invWidth;
                $q = $t + 6.755399441055744e15 - 6.755399441055744e15;
                $t = $q * $width;
                $b = $b - $t;
                $t = $b * $width;
                $c = $t + $c;
                $t = $denA + $q;
                $t = $t * $widthSq;
                $den = $t + $c;
                $t = $numC * $invWidth;
                $q = $t + 6.755399441055744e15 - 6.755399441055744e15;
                $b = $numB + $q;
                $t = $q * $width;
                $c = $numC - $t;
                $t = $b * $invWidth;
                $q = $t + 6.755399441055744e15 - 6.755399441055744e15;
                $t = $q * $width;
                $b = $b - $t;
                $t = $b * $width;
                $c = $t + $c;
                $t = $numA + $q;
                $t = $t * $widthSq;
                $num = $t + $c;
            }

            if ($den != 0.0) {
                $value = -$num / $den;
            } else {
                $value = $flatValue;
            }
            if ($limbs == 2) {
                $y = $inReal[$trailingIdx] * $scale;
                $t = $y * $invWidth;
                $a = $t + 6.755399441055744e15 - 6.755399441055744e15;
                $t = $a * $width;
                $c = $y - $t;
                $denA -= $a;
                $denC -= $c;
                $numA -= $periodDouble * $a;
                $numC -= $periodDouble * $c;
            } elseif ($limbs == 3) {
                $y = $inReal[$trailingIdx] * $scale;
                $t = $y * $invWidthSq;
                $a = $t + 6.755399441055744e15 - 6.755399441055744e15;
                $t = $a * $widthSq;
                $q = $y - $t;
                $t = $q * $invWidth;
                $b = $t + 6.755399441055744e15 - 6.755399441055744e15;
                $t = $b * $width;
                $c = $q - $t;
                $denA -= $a;
                $denB -= $b;
                $denC -= $c;
                $numA -= $periodDouble * $a;
                $numB -= $periodDouble * $b;
                $numC -= $periodDouble * $c;
            }

            $outReal[$outIdx] = $value;
            $trailingIdx += 1;
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Choppiness Index (TA-Lib CHOP).
     */
    public static function chop(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        $lookbackTotal = CTrader_Module_Lookback::chopLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $logPeriod = log10((float) $optInTimePeriod);
        $outIdx = 0;
        $today = $startIdx;
        while ($today <= $endIdx) {

            $highest = $inHigh[$today];
            $lowest = $inLow[$today];
            $sumTR = 0.0;
            $prevClose = 0.0;
            for ($i = $optInTimePeriod; $i >= 0; $i -= 1) {
                if ($i < $optInTimePeriod) {
                    $tempHT = $inHigh[$today - $i];
                    $tempLT = $inLow[$today - $i];
                    $trueHigh = $tempHT;
                    if ($prevClose > $trueHigh) {
                        $trueHigh = $prevClose;
                    }
                    $trueLow = $tempLT;
                    if ($prevClose < $trueLow) {
                        $trueLow = $prevClose;
                    }
                    $sumTR += $trueHigh - $trueLow;
                    if ($tempHT > $highest) {
                        $highest = $tempHT;
                    }
                    if ($tempLT < $lowest) {
                        $lowest = $tempLT;
                    }
                }
                $prevClose = $inClose[$today - $i];
            }

            if ($highest - $lowest <= 0.0 || $sumTR <= 0.0) {
                $outReal[$outIdx] = 100.0;
            } else {
                $outReal[$outIdx] = 100.0 * (log10($sumTR / ($highest - $lowest)) / $logPeriod);
            }
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Choppiness Index (True Range Box) (TA-Lib CHOPTR).
     */
    public static function chopTr(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        $lookbackTotal = CTrader_Module_Lookback::chopTrLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $logPeriod = log10((float) $optInTimePeriod);
        $outIdx = 0;
        $today = $startIdx;
        while ($today <= $endIdx) {

            $highest = $inHigh[$today];
            $lowest = $inLow[$today];
            $sumTR = 0.0;
            $prevClose = 0.0;
            for ($i = $optInTimePeriod; $i >= 0; $i -= 1) {
                if ($i < $optInTimePeriod) {
                    $tempHT = $inHigh[$today - $i];
                    $tempLT = $inLow[$today - $i];
                    $trueHigh = $tempHT;
                    if ($prevClose > $trueHigh) {
                        $trueHigh = $prevClose;
                    }
                    $trueLow = $tempLT;
                    if ($prevClose < $trueLow) {
                        $trueLow = $prevClose;
                    }
                    $sumTR += $trueHigh - $trueLow;
                    if ($trueHigh > $highest) {
                        $highest = $trueHigh;
                    }
                    if ($trueLow < $lowest) {
                        $lowest = $trueLow;
                    }
                }
                $prevClose = $inClose[$today - $i];
            }
            if ($sumTR <= 0.0) {
                $outReal[$outIdx] = 100.0;
            } else {
                $outReal[$outIdx] = 100.0 * (log10($sumTR / ($highest - $lowest)) / $logPeriod);
            }
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Chande Momentum Oscillator (Unsmoothed) (TA-Lib CMOU).
     */
    public static function cmoU(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        $lookbackTotal = CTrader_Module_Lookback::cmoULookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }

        $today = $startIdx - $lookbackTotal;
        $trailingIdx = $today + 1;
        $prevValue = $inReal[$today];
        $trailingValue = $prevValue;
        $upSum = 0.0;
        $downSum = 0.0;
        $nullRun = 0;
        for ($i = 0; $i < $optInTimePeriod; $i += 1) {
            $today += 1;
            $tempReal = $inReal[$today];
            $diff = $tempReal - $prevValue;
            $prevValue = $tempReal;
            $up = ($diff + abs($diff)) * 0.5;
            $upSum += $up;
            $downSum += $up - $diff;
            $live = (abs($diff) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
        }
        $outIdx = 0;
        $sum = $upSum + $downSum;
        if ($sum > 0.0) {
            $outReal[$outIdx++] = 100.0 * ($upSum - $downSum) / $sum;
        } else {
            $outReal[$outIdx++] = 0.0;
        }

        $tempReal = $inReal[$trailingIdx];
        $diff = $tempReal - $trailingValue;
        $trailingValue = $tempReal;
        $trailingIdx += 1;
        $up = ($diff + abs($diff)) * 0.5;
        $upSum -= $up;
        $downSum -= $up - $diff;
        $today += 1;
        while ($today <= $endIdx) {

            $tempReal = $inReal[$today];
            $diff = $tempReal - $prevValue;
            $prevValue = $tempReal;
            $up = ($diff + abs($diff)) * 0.5;
            $upSum += $up;
            $downSum += $up - $diff;

            $live = (abs($diff) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
            if (($nullRun >= $optInTimePeriod)) {
                $nullRun = $optInTimePeriod;
                $upSum = 0.0;
                $downSum = 0.0;
                $outReal[$outIdx++] = 0.0;
            } else {
                $sum = $upSum + $downSum;
                if ($sum > 0.0) {
                    $outReal[$outIdx++] = 100.0 * ($upSum - $downSum) / $sum;
                } else {
                    $outReal[$outIdx++] = 0.0;
                }
            }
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
     * Coppock Curve (TA-Lib COPPOCK).
     */
    public static function coppock(int $startIdx, int $endIdx, array $inReal, int $optInWMAPeriod, int $optInROC1Period, int $optInROC2Period, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_sRing = [];
        $sRing = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInWMAPeriod == (
            PHP_INT_MIN
        )) {
            $optInWMAPeriod = 10;
        }
        elseif ((int) $optInWMAPeriod < 1 || (int) $optInWMAPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROC1Period == (
            PHP_INT_MIN
        )) {
            $optInROC1Period = 11;
        }
        elseif ((int) $optInROC1Period < 1 || (int) $optInROC1Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROC2Period == (
            PHP_INT_MIN
        )) {
            $optInROC2Period = 14;
        }
        elseif ((int) $optInROC2Period < 1 || (int) $optInROC2Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::coppockLookback($optInWMAPeriod, $optInROC1Period, $optInROC2Period);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $divider = (float) $optInWMAPeriod * ($optInWMAPeriod + 1) / 2.0;
        $outIdx = 0;

        $ringSize = $optInWMAPeriod - 1;
        if ($ringSize < 1) {
            $ringSize = 1;
        }
        if ($ringSize < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $ringSize > 50) {
            $sRing = [];

        }
        else {
            $sRing = [];
        }
        $maxIdx_sRing = ($ringSize - 1);
        $sRing_Idx = 0;

        $sRing[0] = 0.0;

        $inIdx = $startIdx - ($optInWMAPeriod - 1);
        $roc1Idx = $inIdx - $optInROC1Period;
        $roc2Idx = $inIdx - $optInROC2Period;

        $periodSub = (float) 0.0;
        $periodSum = $periodSub;
        $i = 1;
        while ($inIdx < $startIdx) {
            $base1 = $inReal[$roc1Idx];
            $roc1Idx += 1;
            $base2 = $inReal[$roc2Idx];
            $roc2Idx += 1;
            $roc1 = ($base1 != 0.0) ? ($inReal[$inIdx] / $base1 - 1.0) * 100.0 : 0.0;
            $roc2 = ($base2 != 0.0) ? ($inReal[$inIdx] / $base2 - 1.0) * 100.0 : 0.0;
            $tempReal = $roc1 + $roc2;
            $periodSub += $tempReal;
            $periodSum += $tempReal * $i;
            $i += 1;
            $sRing[$sRing_Idx] = $tempReal;
            $sRing_Idx++;
            if ($sRing_Idx > $maxIdx_sRing) {
            $sRing_Idx = 0;
            }
            $inIdx += 1;
        }
        $barsSinceReseed = 8 * $optInWMAPeriod;
        $trailingValue = 0.0;

        while ($inIdx <= $endIdx) {
            $base1 = $inReal[$roc1Idx];
            $roc1Idx += 1;
            $base2 = $inReal[$roc2Idx];
            $roc2Idx += 1;
            $roc1 = ($base1 != 0.0) ? ($inReal[$inIdx] / $base1 - 1.0) * 100.0 : 0.0;
            $roc2 = ($base2 != 0.0) ? ($inReal[$inIdx] / $base2 - 1.0) * 100.0 : 0.0;
            $tempReal = $roc1 + $roc2;
            $periodSub += $tempReal;
            $periodSub -= $trailingValue;
            $periodSum += $tempReal * $optInWMAPeriod;

            $barsSinceReseed -= 1;
            if ($barsSinceReseed <= 0) {
                $barsSinceReseed = 8 * $optInWMAPeriod;
                $periodSub = (float) 0.0;
                $periodSum = (float) 0.0;
                $rw = 1;
                $ringWalk = $sRing_Idx;
                for ($q = 0; $q < $ringSize; $q += 1) {
                    $tempReal2 = $sRing[$ringWalk];
                    $periodSub += $tempReal2;
                    $periodSum += $tempReal2 * $rw;
                    $rw += 1;
                    $ringWalk += 1;
                    if ($ringWalk >= $ringSize) {
                        $ringWalk = 0;
                    }
                }
                $periodSub += $tempReal;
                $periodSum += $tempReal * $optInWMAPeriod;
            }

            $trailingValue = $sRing[$sRing_Idx];
            $sRing[$sRing_Idx] = $tempReal;
            $sRing_Idx++;
            if ($sRing_Idx > $maxIdx_sRing) {
            $sRing_Idx = 0;
            }

            if ($optInWMAPeriod == 1) {
                $outReal[$outIdx] = $tempReal;
            } else {
                $outReal[$outIdx] = $periodSum / $divider;
            }
            $outIdx += 1;
            $periodSum -= $periodSub;
            $inIdx += 1;
        }
        if ($sRing != []) {
        $sRing = [];
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Connors Relative Strength Index (TA-Lib CRSI).
     */
    public static function crsi(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int $optInStreakPeriod, int $optInRankPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $tempBegIdx = 0;
        $rsiNb = 0;
        $streakNb = 0;
        $rocNb = 0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 3;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInStreakPeriod == (
            PHP_INT_MIN
        )) {
            $optInStreakPeriod = 2;
        }
        elseif ((int) $optInStreakPeriod < 2 || (int) $optInStreakPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInRankPeriod == (
            PHP_INT_MIN
        )) {
            $optInRankPeriod = 100;
        }
        elseif ((int) $optInRankPeriod < 2 || (int) $optInRankPeriod > 10000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::crsiLookback($optInTimePeriod, $optInStreakPeriod, $optInRankPeriod);
        if ($lookbackTotal > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        $anchorIdx = $startIdx - $lookbackTotal;
        $tempStreak = [];

        $tempRSI = [];

        $tempStreakRSI = [];

        $streak = 0.0;
        $prevClose = $inReal[$anchorIdx];
        $outIdx = 0;
        $today = $anchorIdx + 1;
        while ($today <= $endIdx) {
            $close = $inReal[$today];
            if ($close > $prevClose) {
                $streak = ($streak > 0.0) ? $streak + 1.0 : 1.0;
            } elseif ($close < $prevClose) {
                $streak = ($streak < 0.0) ? $streak - 1.0 : -1.0;
            } else {
                $streak = 0.0;
            }
            $tempStreak[$outIdx++] = $streak;
            $prevClose = $close;
            $today += 1;
        }
        $retCode = CTrader_Module_MomentumIndicators::rsi(0, $outIdx - 1, $tempStreak, $optInStreakPeriod, $tempBegIdx, $streakNb, $tempStreakRSI);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_MomentumIndicators::rsi($anchorIdx + CTrader_Module_Lookback::rsiLookback($optInTimePeriod), $endIdx, $inReal, $optInTimePeriod, $tempBegIdx, $rsiNb, $tempRSI);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }

        $retCode = CTrader_Module_MomentumIndicators::rocP($startIdx - $optInRankPeriod, $endIdx, $inReal, 1, $tempBegIdx, $rocNb, $tempStreak);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_StatisticFunctions::percentRank(0, $rocNb - 1, $tempStreak, $optInRankPeriod, $outBegIdx, $outNBElement, $outReal);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        $offsetRSI = $rsiNb - $outNBElement;
        $offsetStreak = $streakNb - $outNBElement;
        for ($i = 0; $i < (int) $outNBElement; $i += 1) {
            $outReal[$i] = ($tempRSI[$i + $offsetRSI] + $tempStreakRSI[$i + $offsetStreak] + $outReal[$i]) / 3.0;
        }

        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Correlation Trend Indicator (TA-Lib CTI).
     */
    public static function cti(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $ssX = 0.0;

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

        $lookbackTotal = $optInTimePeriod - 1;
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $trailingIdx = $startIdx - $lookbackTotal;
        $dPeriod = (float) $optInTimePeriod;
        $invPeriod = 1.0 / $dPeriod;
        $sumY = $dPeriod * ($dPeriod - 1.0) * 0.5;
        $ssY = $dPeriod * ($dPeriod * $dPeriod - 1.0) / 12.0;
        $shift = $inReal[$trailingIdx];

        $sumXY = 0.0;
        $sumX2 = $sumXY;
        $sumX = $sumX2;
        for ($j = $trailingIdx; $j < $startIdx; $j += 1) {
            $x = $inReal[$j] - $shift;
            $sumX += $x;
            $sumX2 += $x * $x;
            $sumXY += $x * (float) ($startIdx - $j);
        }
        $today = $startIdx;
        $outIdx = 0;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $peakX2 = $sumX2;
        do {

            $x = $inReal[$today] - $shift;
            $sumX += $x;
            $sumX2 += $x * $x;
            $peakX2 = ($sumX2 > $peakX2) ? $sumX2 : $peakX2;
            $ssX = $sumX2 - $sumX * $sumX * $invPeriod;
            $spXY = $sumXY - $sumX * $sumY * $invPeriod;
            $barsSinceReseed -= 1;
            if ($ssX < 0.000001 * $peakX2 || $barsSinceReseed <= 0) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $today - $lookbackTotal;
                $tempReal = 0.0;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempReal += $inReal[$j];
                }
                $shift = $tempReal * $invPeriod;
                $sumXY = 0.0;
                $sumX2 = $sumXY;
                $sumX = $sumX2;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $x = $inReal[$j] - $shift;
                    $sumX += $x;
                    $sumX2 += $x * $x;
                    $sumXY += $x * (float) ($today - $j);
                }

                if ($sumX2 - $sumX * $sumX * $invPeriod < 0.000001 * $sumX2) {
                    $shift = $inReal[$today];
                    $sumXY = 0.0;
                    $sumX2 = $sumXY;
                    $sumX = $sumX2;
                    for ($j = $windowStart; $j <= $today; $j += 1) {
                        $x = $inReal[$j] - $shift;
                        $sumX += $x;
                        $sumX2 += $x * $x;
                        $sumXY += $x * (float) ($today - $j);
                    }
                }
                $peakX2 = $sumX2;
                $ssX = $sumX2 - $sumX * $sumX * $invPeriod;
                $spXY = $sumXY - $sumX * $sumY * $invPeriod;
            }

            $trailingX = $inReal[$trailingIdx] - $shift;
            $trailingIdx += 1;
            if ($ssX > 0.00000000000001 * $sumX2 && $ssX * $ssY > 0.0) {
                $tempReal = -$spXY / sqrt($ssX * $ssY);

                if ($tempReal > 1.0) {
                    $tempReal = 1.0;
                } elseif ($tempReal < -1.0) {
                    $tempReal = -1.0;
                }
                $outReal[$outIdx++] = $tempReal;
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            $sumXY = $sumXY + $sumX - $dPeriod * $trailingX;
            $sumX -= $trailingX;
            $sumX2 -= $trailingX * $trailingX;
            $today += 1;
        } while ($today <= $endIdx);
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Derivative Oscillator (TA-Lib DOSC).
     */
    public static function dOsc(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int $optInFirstPeriod, int $optInSecondPeriod, int $optInSignalPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_dsBuffer = [];
        $dsBuffer = [];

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
        if ((int) $optInFirstPeriod == (
            PHP_INT_MIN
        )) {
            $optInFirstPeriod = 5;
        }
        elseif ((int) $optInFirstPeriod < 2 || (int) $optInFirstPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSecondPeriod == (
            PHP_INT_MIN
        )) {
            $optInSecondPeriod = 3;
        }
        elseif ((int) $optInSecondPeriod < 2 || (int) $optInSecondPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 9;
        }
        elseif ((int) $optInSignalPeriod < 2 || (int) $optInSignalPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::dOscLookback($optInTimePeriod, $optInFirstPeriod, $optInSecondPeriod, $optInSignalPeriod);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInSignalPeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSignalPeriod > 32) {
            $dsBuffer = [];

        }
        else {
            $dsBuffer = [];
        }
        $maxIdx_dsBuffer = ($optInSignalPeriod - 1);
        $dsBuffer_Idx = 0;
        $lookbackRSI = CTrader_Module_Lookback::rsiLookback($optInTimePeriod);
        $lookbackEMA1 = CTrader_Module_Lookback::emaLookback($optInFirstPeriod);
        $lookbackEMA2 = CTrader_Module_Lookback::emaLookback($optInSecondPeriod);

        $skipRSI = $lookbackRSI - $optInTimePeriod;

        $beta1 = (float) ($optInFirstPeriod - 1) / (float) ($optInFirstPeriod + 1);
        $k1 = 1.0 - $beta1;
        if ($beta1 < 0.5) {
            $beta1 = 1.0 - $k1;
        }
        $beta2 = (float) ($optInSecondPeriod - 1) / (float) ($optInSecondPeriod + 1);
        $k2 = 1.0 - $beta2;
        if ($beta2 < 0.5) {
            $beta2 = 1.0 - $k2;
        }
        $ema1 = 0.0;
        $ema2 = 0.0;
        $sum1 = 0.0;
        $sum2 = 0.0;
        $sumSignal = 0.0;
        $nRsi = 0;
        $invPeriod = 1.0 / (float) $optInTimePeriod;
        $today = $startIdx - $lookbackTotal;
        $rsiBar = $today + $optInTimePeriod;
        $prevValue = $inReal[$today];
        $prevGain = 0.0;
        $prevLoss = 0.0;
        $today = $today + 1;
        for ($i = $optInTimePeriod; $i > 0; $i -= 1) {
            $tempValue1 = $inReal[$today];
            $today = $today + 1;
            $tempValue2 = $tempValue1 - $prevValue;
            $prevValue = $tempValue1;
            $gainDelta = ($tempValue2 > 0.0) ? $tempValue2 : 0.0;
            $prevGain += $gainDelta;
            $prevLoss += $gainDelta - $tempValue2;
        }
        $prevLoss *= $invPeriod;
        $prevGain *= $invPeriod;
        $tempValue1 = $prevGain + $prevLoss;
        if ($tempValue1 > 0.0) {
            $rsiValue = 100.0 * ($prevGain / $tempValue1);
        } else {
            $rsiValue = 50.0;
        } while ($rsiBar < $startIdx) {
            if ($nRsi >= $skipRSI) {
                $n1 = $nRsi - $skipRSI;
                if ($n1 < $optInFirstPeriod) {
                    $sum1 = $sum1 + $rsiValue;
                    if ($n1 == $optInFirstPeriod - 1) {
                        $ema1 = $sum1 / $optInFirstPeriod;
                    }
                } else {
                    $ema1 = static::fma($beta1, $ema1, $k1 * $rsiValue);
                }
                if ($n1 >= $lookbackEMA1) {
                    $n2 = $n1 - $lookbackEMA1;
                    if ($n2 < $optInSecondPeriod) {
                        $sum2 = $sum2 + $ema1;
                        if ($n2 == $optInSecondPeriod - 1) {
                            $ema2 = $sum2 / $optInSecondPeriod;
                        }
                    } else {
                        $ema2 = static::fma($beta2, $ema2, $k2 * $ema1);
                    }
                    if ($n2 >= $lookbackEMA2) {
                        $dsBuffer[$dsBuffer_Idx] = $ema2;
                        $sumSignal = $sumSignal + $ema2;
                        $dsBuffer_Idx++;
                        if ($dsBuffer_Idx > $maxIdx_dsBuffer) {
                        $dsBuffer_Idx = 0;
                        }
                    }
                }
            }
            $nRsi = $nRsi + 1;
            $tempValue1 = $inReal[$today];
            $today = $today + 1;
            $tempValue2 = $tempValue1 - $prevValue;
            $prevValue = $tempValue1;
            $prevLoss *= (float) ($optInTimePeriod - 1);
            $prevGain *= (float) ($optInTimePeriod - 1);
            $gainDelta = ($tempValue2 > 0.0) ? $tempValue2 : 0.0;
            $prevGain += $gainDelta;
            $prevLoss += $gainDelta - $tempValue2;
            $prevLoss *= $invPeriod;
            $prevGain *= $invPeriod;
            $tempValue1 = $prevGain + $prevLoss;
            if ($tempValue1 > 0.0) {
                $rsiValue = 100.0 * ($prevGain / $tempValue1);
            } else {
                $rsiValue = 50.0;
            }
            $rsiBar = $rsiBar + 1;
        }

        $ema1 = static::fma($beta1, $ema1, $k1 * $rsiValue);
        $ema2 = static::fma($beta2, $ema2, $k2 * $ema1);
        $dsBuffer[$dsBuffer_Idx] = $ema2;
        $sumSignal = $sumSignal + $ema2;
        $outReal[0] = $ema2 - $sumSignal / (float) $optInSignalPeriod;
        $outIdx = 1;
        $dsBuffer_Idx++;
        if ($dsBuffer_Idx > $maxIdx_dsBuffer) {
        $dsBuffer_Idx = 0;
        }
        $sumSignal = $sumSignal - $dsBuffer[$dsBuffer_Idx];

        while ($today <= $endIdx) {
            $tempValue1 = $inReal[$today];
            $today = $today + 1;
            $tempValue2 = $tempValue1 - $prevValue;
            $prevValue = $tempValue1;
            $prevLoss *= (float) ($optInTimePeriod - 1);
            $prevGain *= (float) ($optInTimePeriod - 1);
            $gainDelta = ($tempValue2 > 0.0) ? $tempValue2 : 0.0;
            $prevGain += $gainDelta;
            $prevLoss += $gainDelta - $tempValue2;
            $prevLoss *= $invPeriod;
            $prevGain *= $invPeriod;
            $tempValue1 = $prevGain + $prevLoss;
            if ($tempValue1 > 0.0) {
                $rsiValue = 100.0 * ($prevGain / $tempValue1);
            } else {
                $rsiValue = 50.0;
            }
            $ema1 = static::fma($beta1, $ema1, $k1 * $rsiValue);
            $ema2 = static::fma($beta2, $ema2, $k2 * $ema1);
            $dsBuffer[$dsBuffer_Idx] = $ema2;
            $sumSignal = $sumSignal + $ema2;
            $outReal[$outIdx] = $ema2 - $sumSignal / (float) $optInSignalPeriod;
            $outIdx = $outIdx + 1;
            $dsBuffer_Idx++;
            if ($dsBuffer_Idx > $maxIdx_dsBuffer) {
            $dsBuffer_Idx = 0;
            }
            $sumSignal = $sumSignal - $dsBuffer[$dsBuffer_Idx];
        }
        if ($dsBuffer != []) {
        $dsBuffer = [];
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Detrended Price Oscillator (TA-Lib DPO).
     */
    public static function dpo(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $lookbackTotal = CTrader_Module_Lookback::dpoLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $periodTotal = 0.0;
        $trailingIdx = $startIdx - ($optInTimePeriod - 1);
        $dispIdx = $startIdx - (intdiv($optInTimePeriod, 2) + 1);
        $i = $trailingIdx;
        while ($i < $startIdx) {
            $periodTotal += $inReal[$i];
            $i = $i + 1;
        }
        $outIdx = 0;
        while ($i <= $endIdx) {
            $periodTotal += $inReal[$i];
            $i = $i + 1;
            $tempReal = $periodTotal;
            $periodTotal -= $inReal[$trailingIdx];
            $trailingIdx = $trailingIdx + 1;

            $dispVal = $inReal[$dispIdx];
            $dispIdx = $dispIdx + 1;
            $outReal[$outIdx] = $dispVal - $tempReal / (float) $optInTimePeriod;
            $outIdx = $outIdx + 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Kaufman Efficiency Ratio (TA-Lib ER).
     */
    public static function er(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $lookbackTotal = CTrader_Module_Lookback::erLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $sumROC1 = 0.0;
        $nullRun = 0;
        $today = $startIdx - $lookbackTotal;
        $trailingIdx = $today;
        $i = $optInTimePeriod;
        while ($i-- > 0) {
            $tempReal = $inReal[$today++];
            $tempReal -= $inReal[$today];
            $sumROC1 += abs($tempReal);
            $live = (abs($tempReal) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
        }

        $tempReal = $inReal[$today];
        $tempReal2 = $inReal[$trailingIdx++];
        $periodROC = $tempReal - $tempReal2;
        $trailingValue = $tempReal2;

        if ($sumROC1 <= 0.0 || $sumROC1 <= $periodROC) {
            $outReal[0] = 1.0;
        } else {
            $tempReal = abs($periodROC / $sumROC1);
            if ($tempReal > 1.0) {
                $tempReal = 1.0;
            }
            $outReal[0] = $tempReal;
        }
        $outIdx = 1;
        $today += 1;
        while ($today <= $endIdx) {
            $tempReal = $inReal[$today];
            $tempReal2 = $inReal[$trailingIdx++];
            $periodROC = $tempReal - $tempReal2;

            $sumROC1 -= abs($trailingValue - $tempReal2);
            $sumROC1 += abs($tempReal - $inReal[$today - 1]);

            $live = (abs($tempReal - $inReal[$today - 1]) <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
            if (($nullRun >= $optInTimePeriod)) {
                $nullRun = $optInTimePeriod;
                $sumROC1 = 0.0;
                $outReal[$outIdx++] = 1.0;
            } elseif ($sumROC1 <= 0.0 || $sumROC1 <= $periodROC) {
                $outReal[$outIdx++] = 1.0;
            } else {
                $tempReal = abs($periodROC / $sumROC1);
                if ($tempReal > 1.0) {
                    $tempReal = 1.0;
                }
                $outReal[$outIdx++] = $tempReal;
            }

            $trailingValue = $tempReal2;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Elder Ray Index (Bull Power / Bear Power) (TA-Lib ERI).
     */
    public static function eri(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outBullPower, array &$outBearPower): int {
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

        $lookbackTotal = CTrader_Module_Lookback::eriLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        if ($optInTimePeriod == 1) {
            $outIdx = 0;
            $today = $startIdx;
            while ($today <= $endIdx) {
                $tempHT = $inHigh[$today];
                $tempLT = $inLow[$today];
                $tempReal = $inClose[$today];
                $outBullPower[$outIdx] = $tempHT - $tempReal;
                $outBearPower[$outIdx] = $tempLT - $tempReal;
                $outIdx += 1;
                $today += 1;
            }
            $outBegIdx = $startIdx;
            $outNBElement = $outIdx;

            return CTrader_ReturnCode::SUCCESS;
        }
        $beta = (float) ($optInTimePeriod - 1) / (float) ($optInTimePeriod + 1);
        $k = 1.0 - $beta;
        if ($beta < 0.5) {
            $beta = 1.0 - $k;
        }

        $today = $startIdx - $lookbackTotal;
        $i = $optInTimePeriod;
        $tempReal = 0.0;
        while ($i-- > 0) {
            $tempReal += $inClose[$today++];
        }
        $prevMA = $tempReal / $optInTimePeriod;

        while ($today <= $startIdx) {
            $prevMA = static::fma($beta, $prevMA, $k * $inClose[$today++]);
        }

        $tempHT = $inHigh[$startIdx];
        $tempLT = $inLow[$startIdx];
        $outBullPower[0] = $tempHT - $prevMA;
        $outBearPower[0] = $tempLT - $prevMA;
        $outIdx = 1;
        while ($today <= $endIdx) {
            $prevMA = static::fma($beta, $prevMA, $k * $inClose[$today]);
            $tempHT = $inHigh[$today];
            $tempLT = $inLow[$today];
            $outBullPower[$outIdx] = $tempHT - $prevMA;
            $outBearPower[$outIdx] = $tempLT - $prevMA;
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Fisher Transform (TA-Lib FISHER).
     */
    public static function fisher(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outFisher, array &$outTrigger): int {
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
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $nbInitialElementNeeded = CTrader_Module_Lookback::fisherLookback($optInTimePeriod);
        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $lookbackTotal = $optInTimePeriod - 1;
        $unstablePeriod = $nbInitialElementNeeded - $lookbackTotal;
        $smoothed = 0.0;
        $prevFish = 0.0;
        $today = $startIdx - $unstablePeriod;
        $blockStart = $today - $lookbackTotal;
        $outIdx = 0;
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
        } while ($today <= $endIdx) {

            $i = $today;
            $tempHigh = $inHigh[$i];
            $tempLow = $inLow[$i];
            $highest = ($tempHigh + $tempLow) / 2.0;
            $lowest = $highest;
            $sufHighest[$optInTimePeriod - 1] = $highest;
            $sufLowest[$optInTimePeriod - 1] = $lowest;

            while ($i > $blockStart) {
                $i -= 1;
                $tempHigh = $inHigh[$i];
                $tempLow = $inLow[$i];
                $tempReal = ($tempHigh + $tempLow) / 2.0;
                if ($tempReal > $highest) {
                    $highest = $tempReal;
                }
                if ($tempReal < $lowest) {
                    $lowest = $tempReal;
                }
                $sufHighest[$i - $blockStart] = $highest;
                $sufLowest[$i - $blockStart] = $lowest;
            }

            $blockNext = $blockStart + $optInTimePeriod;
            $nAvail = $endIdx + 1 - $blockNext;
            if ($nAvail > $optInTimePeriod - 1) {
                $nAvail = $optInTimePeriod - 1;
            }
            $preHighest[0] = $sufHighest[0];
            $preLowest[0] = $sufLowest[0];
            if ($nAvail > 0) {
                $tempHigh = $inHigh[$blockNext];
                $tempLow = $inLow[$blockNext];
                $highest = ($tempHigh + $tempLow) / 2.0;
                $lowest = $highest;
                $preHighest[1] = $highest;
                $preLowest[1] = $lowest;
                $i = 1;

                while ($i < $nAvail) {
                    $tempHigh = $inHigh[$blockNext + $i];
                    $tempLow = $inLow[$blockNext + $i];
                    $tempReal = ($tempHigh + $tempLow) / 2.0;
                    if ($tempReal > $highest) {
                        $highest = $tempReal;
                    }
                    if ($tempReal < $lowest) {
                        $lowest = $tempReal;
                    }
                    $preHighest[$i + 1] = $highest;
                    $preLowest[$i + 1] = $lowest;
                    $i += 1;
                }
            }
            $m = 0;
            while ($m <= $nAvail) {
                $highest = $sufHighest[$m];
                if ($preHighest[$m] > $highest) {
                    $highest = $preHighest[$m];
                }
                $lowest = $sufLowest[$m];
                if ($preLowest[$m] < $lowest) {
                    $lowest = $preLowest[$m];
                }
                $tempHigh = $inHigh[$today + $m];
                $tempLow = $inLow[$today + $m];
                $price = ($tempHigh + $tempLow) / 2.0;
                $tempReal = $highest - $lowest;
                if (!(abs($tempReal) <= ((0.00000000000001) * (abs($highest) + abs($lowest))))) {
                    $ratio = ($price - $lowest) / $tempReal;
                } else {
                    $ratio = 0.5;
                }
                $smoothed = static::fma(0.67, $smoothed, 0.33 * 2.0 * ($ratio - 0.5));
                if ($smoothed > 0.99) {
                    $smoothed = 0.999;
                }
                if ($smoothed < -0.99) {
                    $smoothed = -0.999;
                }
                $fish = static::fma(0.5, log((1.0 + $smoothed) / (1.0 - $smoothed)), 0.5 * $prevFish);
                if ($today + $m >= $startIdx) {
                    $outFisher[$outIdx] = $fish;
                    $outTrigger[$outIdx] = $prevFish;
                    $outIdx = $outIdx + 1;
                }
                $prevFish = $fish;
                $m += 1;
            }
            $today = $today + $nAvail + 1;
            $blockStart = $blockNext;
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
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Forecast Oscillator (TA-Lib FOSC).
     */
    public static function fOsc(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 5;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::fOscLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $lookbackTotal;
        $SumX = (float) $optInTimePeriod * ($optInTimePeriod - 1) * 0.5;
        $SumXSqr = (float) $optInTimePeriod * ($optInTimePeriod - 1) * (2 * $optInTimePeriod - 1) / 6.0;
        $Divisor = $SumX * $SumX - $optInTimePeriod * $SumXSqr;
        $SumXY = 0;
        $SumY = 0;
        $sumAbs = 0;
        for ($i = $optInTimePeriod; $i-- != 0;) {
            $tempValue1 = $inReal[$today - 1 - $i];
            $SumY += $tempValue1;
            $SumXY += (float) $i * $tempValue1;
            $sumAbs += abs($tempValue1);
        }
        $m = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
        $b = ($SumY - $m * $SumX) / (float) $optInTimePeriod;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $trailingValue = $inReal[$trailingIdx];
        $trailingIdx += 1;
        $closeValue = $inReal[$today];
        if ($closeValue != 0.0) {
            $outReal[$outIdx++] = 100.0 * ($closeValue - (static::fma($m, (float) $optInTimePeriod, $b))) / $closeValue;
        } else {
            $outReal[$outIdx++] = 0.0;
        }
        $today += 1;
        while ($today <= $endIdx) {
            $weightedTrailing = (float) $optInTimePeriod * $trailingValue;
            $SumXY = $SumXY + $SumY - $weightedTrailing;
            $SumY = $SumY - $trailingValue + $inReal[$today - 1];
            $sumAbs = $sumAbs - abs($trailingValue) + abs($inReal[$today - 1]);
            $barsSinceReseed -= 1;
            if ($barsSinceReseed <= 0 || abs($weightedTrailing) > 100.0 * $sumAbs) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $today - $lookbackTotal;
                $SumY = 0;
                $SumXY = 0;
                $sumAbs = 0;
                $tempValue2 = (float) ($optInTimePeriod - 1);
                for ($j = $windowStart; $j < $today; $j += 1) {
                    $tempValue1 = $inReal[$j];
                    $SumY += $tempValue1;
                    $SumXY += $tempValue2 * $tempValue1;
                    $sumAbs += abs($tempValue1);
                    $tempValue2 -= 1.0;
                }
            }
            $m = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
            $b = ($SumY - $m * $SumX) / (float) $optInTimePeriod;
            $trailingValue = $inReal[$trailingIdx];
            $trailingIdx += 1;
            $closeValue = $inReal[$today];
            if ($closeValue != 0.0) {
                $outReal[$outIdx++] = 100.0 * ($closeValue - (static::fma($m, (float) $optInTimePeriod, $b))) / $closeValue;
            } else {
                $outReal[$outIdx++] = 0.0;
            }
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Williams Fractal (TA-Lib FRACTAL).
     */
    public static function fractal(int $startIdx, int $endIdx, array $inHigh, array $inLow, int $optInLeftBars, int $optInRightBars, int &$outBegIdx, int &$outNBElement, array &$outSwingHigh, array &$outSwingLow): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInLeftBars == (
            PHP_INT_MIN
        )) {
            $optInLeftBars = 2;
        }
        elseif ((int) $optInLeftBars < 1 || (int) $optInLeftBars > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInRightBars == (
            PHP_INT_MIN
        )) {
            $optInRightBars = 2;
        }
        elseif ((int) $optInRightBars < 1 || (int) $optInRightBars > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::fractalLookback($optInLeftBars, $optInRightBars);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        while ($today <= $endIdx) {
            $pivotHigh = 0.0;
            $pivotLow = 0.0;
            $otherHigh = 0.0;
            $otherLow = 0.0;
            for ($i = $optInLeftBars + $optInRightBars; $i >= 0; $i -= 1) {
                $tempHigh = $inHigh[$today - $i];
                $tempLow = $inLow[$today - $i];
                if ($i == $optInRightBars) {
                    $pivotHigh = $tempHigh;
                    $pivotLow = $tempLow;
                } elseif ($i == $optInLeftBars + $optInRightBars) {

                    $otherHigh = $tempHigh;
                    $otherLow = $tempLow;
                } else {
                    if ($tempHigh > $otherHigh) {
                        $otherHigh = $tempHigh;
                    }
                    if ($tempLow < $otherLow) {
                        $otherLow = $tempLow;
                    }
                }
            }
            if ($pivotHigh > $otherHigh) {
                $outSwingHigh[$outIdx] = 100;
            } else {
                $outSwingHigh[$outIdx] = 0;
            }
            if ($pivotLow < $otherLow) {
                $outSwingLow[$outIdx] = 100;
            } else {
                $outSwingLow[$outIdx] = 0;
            }
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Internal Bar Strength (TA-Lib IBS).
     */
    public static function ibs(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {

            $range = $inHigh[$i] - $inLow[$i];
            $outReal[$outIdx] = ($inClose[$i] - $inLow[$i]) / $range;
            if ($range <= 0.0) {
                $outReal[$outIdx] = 0.5;
            }
            $outIdx += 1;
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Intraday Momentum Index (TA-Lib IMI).
     */
    public static function imi(int $startIdx, int $endIdx, array $inOpen, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $outIdx = 0;
        $lookback = CTrader_Module_Lookback::imiLookback($optInTimePeriod);
        if ($startIdx < $lookback) {
            $startIdx = $lookback;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        while ($startIdx <= $endIdx) {
            $upsum = 0.0;
            $downsum = 0.0;

            for ($i = $startIdx - ($optInTimePeriod - 1); $i <= $startIdx; $i += 1) {
                $diff = $inClose[$i] - $inOpen[$i];

                $up = ($diff + abs($diff)) * 0.5;
                $upsum += $up;
                $downsum += $up - $diff;
            }

            $outReal[$outIdx] = ($upsum + $downsum == 0.0) ? 50.0 : 100.0 * ($upsum / ($upsum + $downsum));
            $startIdx += 1;
            $outIdx += 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * KDJ Stochastic (TA-Lib KDJ).
     */
    public static function kdj(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInFastK_Period, int $optInSlowK_Period, int $optInSlowK_MAType, int $optInSlowD_Period, int $optInSlowD_MAType, int &$outBegIdx, int &$outNBElement, array &$outK, array &$outD, array &$outJ): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFastK_Period == (
            PHP_INT_MIN
        )) {
            $optInFastK_Period = 9;
        }
        elseif ((int) $optInFastK_Period < 1 || (int) $optInFastK_Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowK_Period == (
            PHP_INT_MIN
        )) {
            $optInSlowK_Period = 3;
        }
        elseif ((int) $optInSlowK_Period < 1 || (int) $optInSlowK_Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowK_MAType == (
            PHP_INT_MIN
        ) || $optInSlowK_MAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInSlowK_MAType = 13;
        }
        elseif ((int) $optInSlowK_MAType < 0 || (int) $optInSlowK_MAType > 15) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowD_Period == (
            PHP_INT_MIN
        )) {
            $optInSlowD_Period = 3;
        }
        elseif ((int) $optInSlowD_Period < 1 || (int) $optInSlowD_Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowD_MAType == (
            PHP_INT_MIN
        ) || $optInSlowD_MAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInSlowD_MAType = 13;
        }
        elseif ((int) $optInSlowD_MAType < 0 || (int) $optInSlowD_MAType > 15) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::kdjLookback($optInFastK_Period, $optInSlowK_Period, $optInSlowK_MAType, $optInSlowD_Period, $optInSlowD_MAType);

        if ($lookbackTotal > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $retCode = CTrader_Module_MomentumIndicators::stoch($startIdx, $endIdx, $inHigh, $inLow, $inClose, $optInFastK_Period, $optInSlowK_Period, $optInSlowK_MAType, $optInSlowD_Period, $optInSlowD_MAType, $outBegIdx, $outNBElement, $outK, $outD);
        if ($retCode != CTrader_ReturnCode::SUCCESS || (int) $outNBElement == 0) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }

        for ($i = 0; $i < (int) $outNBElement; $i += 1) {
            $outJ[$i] = 3.0 * $outK[$i] - 2.0 * $outD[$i];
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Know Sure Thing (Pring) (TA-Lib KST).
     */
    public static function kst(int $startIdx, int $endIdx, array $inReal, int $optInROC1Period, int $optInROC2Period, int $optInROC3Period, int $optInROC4Period, int $optInSMA1Period, int $optInSMA2Period, int $optInSMA3Period, int $optInSMA4Period, int $optInSignalPeriod, int &$outBegIdx, int &$outNBElement, array &$outKST, array &$outKSTSignal): int {
        $local_ring1 = [];
        $ring1 = [];

        $local_ring2 = [];
        $ring2 = [];

        $local_ring3 = [];
        $ring3 = [];

        $local_ring4 = [];
        $ring4 = [];

        $local_sigRing = [];
        $sigRing = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInROC1Period == (
            PHP_INT_MIN
        )) {
            $optInROC1Period = 10;
        }
        elseif ((int) $optInROC1Period < 1 || (int) $optInROC1Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROC2Period == (
            PHP_INT_MIN
        )) {
            $optInROC2Period = 15;
        }
        elseif ((int) $optInROC2Period < 1 || (int) $optInROC2Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROC3Period == (
            PHP_INT_MIN
        )) {
            $optInROC3Period = 20;
        }
        elseif ((int) $optInROC3Period < 1 || (int) $optInROC3Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROC4Period == (
            PHP_INT_MIN
        )) {
            $optInROC4Period = 30;
        }
        elseif ((int) $optInROC4Period < 1 || (int) $optInROC4Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSMA1Period == (
            PHP_INT_MIN
        )) {
            $optInSMA1Period = 10;
        }
        elseif ((int) $optInSMA1Period < 1 || (int) $optInSMA1Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSMA2Period == (
            PHP_INT_MIN
        )) {
            $optInSMA2Period = 10;
        }
        elseif ((int) $optInSMA2Period < 1 || (int) $optInSMA2Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSMA3Period == (
            PHP_INT_MIN
        )) {
            $optInSMA3Period = 10;
        }
        elseif ((int) $optInSMA3Period < 1 || (int) $optInSMA3Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSMA4Period == (
            PHP_INT_MIN
        )) {
            $optInSMA4Period = 15;
        }
        elseif ((int) $optInSMA4Period < 1 || (int) $optInSMA4Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 9;
        }
        elseif ((int) $optInSignalPeriod < 1 || (int) $optInSignalPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::kstLookback($optInROC1Period, $optInROC2Period, $optInROC3Period, $optInROC4Period, $optInSMA1Period, $optInSMA2Period, $optInSMA3Period, $optInSMA4Period, $optInSignalPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInSMA1Period < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSMA1Period > 30) {
            $ring1 = [];

        }
        else {
            $ring1 = [];
        }
        $maxIdx_ring1 = ($optInSMA1Period - 1);
        $ring1_Idx = 0;
        if ($optInSMA2Period < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSMA2Period > 30) {
            $ring2 = [];

        }
        else {
            $ring2 = [];
        }
        $maxIdx_ring2 = ($optInSMA2Period - 1);
        $ring2_Idx = 0;
        if ($optInSMA3Period < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSMA3Period > 30) {
            $ring3 = [];

        }
        else {
            $ring3 = [];
        }
        $maxIdx_ring3 = ($optInSMA3Period - 1);
        $ring3_Idx = 0;
        if ($optInSMA4Period < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSMA4Period > 30) {
            $ring4 = [];

        }
        else {
            $ring4 = [];
        }
        $maxIdx_ring4 = ($optInSMA4Period - 1);
        $ring4_Idx = 0;
        if ($optInSignalPeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSignalPeriod > 30) {
            $sigRing = [];

        }
        else {
            $sigRing = [];
        }
        $maxIdx_sigRing = ($optInSignalPeriod - 1);
        $sigRing_Idx = 0;
        $sigStart = $startIdx - ($optInSignalPeriod - 1);
        $sigTotal = 0.0;
        $total4 = $sigTotal;
        $total3 = $total4;
        $total2 = $total3;
        $total1 = $total2;
        $inIdx = $sigStart - ($optInSMA1Period - 1);
        $den1 = $inIdx - $optInROC1Period;
        while ($inIdx < $sigStart) {
            $prior = $inReal[$den1];
            $den1 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total1 += $roc;
            $ring1[$ring1_Idx] = $roc;
            $ring1_Idx++;
            if ($ring1_Idx > $maxIdx_ring1) {
            $ring1_Idx = 0;
            }
            $inIdx += 1;
        }
        $inIdx = $sigStart - ($optInSMA2Period - 1);
        $den2 = $inIdx - $optInROC2Period;
        while ($inIdx < $sigStart) {
            $prior = $inReal[$den2];
            $den2 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total2 += $roc;
            $ring2[$ring2_Idx] = $roc;
            $ring2_Idx++;
            if ($ring2_Idx > $maxIdx_ring2) {
            $ring2_Idx = 0;
            }
            $inIdx += 1;
        }
        $inIdx = $sigStart - ($optInSMA3Period - 1);
        $den3 = $inIdx - $optInROC3Period;
        while ($inIdx < $sigStart) {
            $prior = $inReal[$den3];
            $den3 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total3 += $roc;
            $ring3[$ring3_Idx] = $roc;
            $ring3_Idx++;
            if ($ring3_Idx > $maxIdx_ring3) {
            $ring3_Idx = 0;
            }
            $inIdx += 1;
        }
        $inIdx = $sigStart - ($optInSMA4Period - 1);
        $den4 = $inIdx - $optInROC4Period;
        while ($inIdx < $sigStart) {
            $prior = $inReal[$den4];
            $den4 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total4 += $roc;
            $ring4[$ring4_Idx] = $roc;
            $ring4_Idx++;
            if ($ring4_Idx > $maxIdx_ring4) {
            $ring4_Idx = 0;
            }
            $inIdx += 1;
        }
        $inIdx = $sigStart;
        while ($inIdx < $startIdx) {
            $prior = $inReal[$den1];
            $den1 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total1 += $roc;
            $rcma1 = $total1 / (float) $optInSMA1Period;
            $ring1[$ring1_Idx] = $roc;
            $ring1_Idx++;
            if ($ring1_Idx > $maxIdx_ring1) {
            $ring1_Idx = 0;
            }
            $total1 -= $ring1[$ring1_Idx];
            $prior = $inReal[$den2];
            $den2 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total2 += $roc;
            $rcma2 = $total2 / (float) $optInSMA2Period;
            $ring2[$ring2_Idx] = $roc;
            $ring2_Idx++;
            if ($ring2_Idx > $maxIdx_ring2) {
            $ring2_Idx = 0;
            }
            $total2 -= $ring2[$ring2_Idx];
            $prior = $inReal[$den3];
            $den3 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total3 += $roc;
            $rcma3 = $total3 / (float) $optInSMA3Period;
            $ring3[$ring3_Idx] = $roc;
            $ring3_Idx++;
            if ($ring3_Idx > $maxIdx_ring3) {
            $ring3_Idx = 0;
            }
            $total3 -= $ring3[$ring3_Idx];
            $prior = $inReal[$den4];
            $den4 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total4 += $roc;
            $rcma4 = $total4 / (float) $optInSMA4Period;
            $ring4[$ring4_Idx] = $roc;
            $ring4_Idx++;
            if ($ring4_Idx > $maxIdx_ring4) {
            $ring4_Idx = 0;
            }
            $total4 -= $ring4[$ring4_Idx];
            $kst = static::fma(4.0, $rcma4, static::fma(3.0, $rcma3, static::fma(2.0, $rcma2, $rcma1)));
            $sigTotal += $kst;
            $sigRing[$sigRing_Idx] = $kst;
            $sigRing_Idx++;
            if ($sigRing_Idx > $maxIdx_sigRing) {
            $sigRing_Idx = 0;
            }
            $inIdx += 1;
        }
        $outIdx = 0;
        while ($inIdx <= $endIdx) {
            $prior = $inReal[$den1];
            $den1 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total1 += $roc;
            $rcma1 = $total1 / (float) $optInSMA1Period;
            $ring1[$ring1_Idx] = $roc;
            $ring1_Idx++;
            if ($ring1_Idx > $maxIdx_ring1) {
            $ring1_Idx = 0;
            }
            $total1 -= $ring1[$ring1_Idx];
            $prior = $inReal[$den2];
            $den2 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total2 += $roc;
            $rcma2 = $total2 / (float) $optInSMA2Period;
            $ring2[$ring2_Idx] = $roc;
            $ring2_Idx++;
            if ($ring2_Idx > $maxIdx_ring2) {
            $ring2_Idx = 0;
            }
            $total2 -= $ring2[$ring2_Idx];
            $prior = $inReal[$den3];
            $den3 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total3 += $roc;
            $rcma3 = $total3 / (float) $optInSMA3Period;
            $ring3[$ring3_Idx] = $roc;
            $ring3_Idx++;
            if ($ring3_Idx > $maxIdx_ring3) {
            $ring3_Idx = 0;
            }
            $total3 -= $ring3[$ring3_Idx];
            $prior = $inReal[$den4];
            $den4 += 1;
            $roc = ($prior != 0.0) ? ($inReal[$inIdx] / $prior - 1.0) * 100.0 : 0.0;
            $total4 += $roc;
            $rcma4 = $total4 / (float) $optInSMA4Period;
            $ring4[$ring4_Idx] = $roc;
            $ring4_Idx++;
            if ($ring4_Idx > $maxIdx_ring4) {
            $ring4_Idx = 0;
            }
            $total4 -= $ring4[$ring4_Idx];
            $kst = static::fma(4.0, $rcma4, static::fma(3.0, $rcma3, static::fma(2.0, $rcma2, $rcma1)));
            $sigTotal += $kst;
            $sig = $sigTotal / (float) $optInSignalPeriod;
            $sigRing[$sigRing_Idx] = $kst;
            $sigRing_Idx++;
            if ($sigRing_Idx > $maxIdx_sigRing) {
            $sigRing_Idx = 0;
            }
            $sigTotal -= $sigRing[$sigRing_Idx];
            $outKST[$outIdx] = $kst;
            $outKSTSignal[$outIdx] = $sig;
            $outIdx += 1;
            $inIdx += 1;
        }
        if ($ring1 != []) {
        $ring1 = [];
        }
        if ($ring2 != []) {
        $ring2 = [];
        }
        if ($ring3 != []) {
        $ring3 = [];
        }
        if ($ring4 != []) {
        $ring4 = [];
        }
        if ($sigRing != []) {
        $sigRing = [];
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Know Sure Thing with controllable MA type (TA-Lib KSTEXT).
     */
    public static function kstExt(int $startIdx, int $endIdx, array $inReal, int $optInROC1Period, int $optInROC2Period, int $optInROC3Period, int $optInROC4Period, int $optInMA1Period, int $optInMA2Period, int $optInMA3Period, int $optInMA4Period, int $optInSignalPeriod, int $optInROCMAType, int $optInSignalMAType, int &$outBegIdx, int &$outNBElement, array &$outKST, array &$outKSTSignal): int {
        $tempBegIdx = 0;
        $rocNb = 0;
        $kstNb = 0;
        $legNb = 0;
        $sigNb = 0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInROC1Period == (
            PHP_INT_MIN
        )) {
            $optInROC1Period = 10;
        }
        elseif ((int) $optInROC1Period < 1 || (int) $optInROC1Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROC2Period == (
            PHP_INT_MIN
        )) {
            $optInROC2Period = 15;
        }
        elseif ((int) $optInROC2Period < 1 || (int) $optInROC2Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROC3Period == (
            PHP_INT_MIN
        )) {
            $optInROC3Period = 20;
        }
        elseif ((int) $optInROC3Period < 1 || (int) $optInROC3Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROC4Period == (
            PHP_INT_MIN
        )) {
            $optInROC4Period = 30;
        }
        elseif ((int) $optInROC4Period < 1 || (int) $optInROC4Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMA1Period == (
            PHP_INT_MIN
        )) {
            $optInMA1Period = 10;
        }
        elseif ((int) $optInMA1Period < 1 || (int) $optInMA1Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMA2Period == (
            PHP_INT_MIN
        )) {
            $optInMA2Period = 10;
        }
        elseif ((int) $optInMA2Period < 1 || (int) $optInMA2Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMA3Period == (
            PHP_INT_MIN
        )) {
            $optInMA3Period = 10;
        }
        elseif ((int) $optInMA3Period < 1 || (int) $optInMA3Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInMA4Period == (
            PHP_INT_MIN
        )) {
            $optInMA4Period = 15;
        }
        elseif ((int) $optInMA4Period < 1 || (int) $optInMA4Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 9;
        }
        elseif ((int) $optInSignalPeriod < 1 || (int) $optInSignalPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInROCMAType == (
            PHP_INT_MIN
        ) || $optInROCMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInROCMAType = 0;
        }
        elseif ((int) $optInROCMAType < 0 || (int) $optInROCMAType > 15) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalMAType == (
            PHP_INT_MIN
        ) || $optInSignalMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInSignalMAType = 0;
        }
        elseif ((int) $optInSignalMAType < 0 || (int) $optInSignalMAType > 15) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;

        $lookbackSignal = CTrader_Module_Lookback::movingAverageLookback($optInSignalPeriod, $optInSignalMAType);
        $lookbackMA1 = CTrader_Module_Lookback::movingAverageLookback($optInMA1Period, $optInROCMAType);
        $lookbackMA2 = CTrader_Module_Lookback::movingAverageLookback($optInMA2Period, $optInROCMAType);
        $lookbackMA3 = CTrader_Module_Lookback::movingAverageLookback($optInMA3Period, $optInROCMAType);
        $lookbackMA4 = CTrader_Module_Lookback::movingAverageLookback($optInMA4Period, $optInROCMAType);
        $lookbackTotal = $optInROC1Period + $lookbackMA1;
        $tempInteger = $optInROC2Period + $lookbackMA2;
        if ($tempInteger > $lookbackTotal) {
            $lookbackTotal = $tempInteger;
        }
        $tempInteger = $optInROC3Period + $lookbackMA3;
        if ($tempInteger > $lookbackTotal) {
            $lookbackTotal = $tempInteger;
        }
        $tempInteger = $optInROC4Period + $lookbackMA4;
        if ($tempInteger > $lookbackTotal) {
            $lookbackTotal = $tempInteger;
        }
        $lookbackTotal += $lookbackSignal;
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $sigStart = $startIdx - $lookbackSignal;

        $lookbackMA = $lookbackMA1;
        if ($lookbackMA2 > $lookbackMA) {
            $lookbackMA = $lookbackMA2;
        }
        if ($lookbackMA3 > $lookbackMA) {
            $lookbackMA = $lookbackMA3;
        }
        if ($lookbackMA4 > $lookbackMA) {
            $lookbackMA = $lookbackMA4;
        }
        $tempInteger = $endIdx - $sigStart + 1 + $lookbackMA;
        $kstBuffer = [];

        $tempBuffer = [];

        $retCode = CTrader_Module_MomentumIndicators::roc($sigStart - $lookbackMA1, $endIdx, $inReal, $optInROC1Period, $tempBegIdx, $rocNb, $kstBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::movingAverage(0, $rocNb - 1, $kstBuffer, $optInMA1Period, $optInROCMAType, $tempBegIdx, $kstNb, $kstBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_MomentumIndicators::roc($sigStart - $lookbackMA2, $endIdx, $inReal, $optInROC2Period, $tempBegIdx, $rocNb, $tempBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::movingAverage(0, $rocNb - 1, $tempBuffer, $optInMA2Period, $optInROCMAType, $tempBegIdx, $legNb, $tempBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        for ($i = 0; $i < $kstNb; $i += 1) {
            $kstBuffer[$i] = static::fma(2.0, $tempBuffer[$i], $kstBuffer[$i]);
        }
        $retCode = CTrader_Module_MomentumIndicators::roc($sigStart - $lookbackMA3, $endIdx, $inReal, $optInROC3Period, $tempBegIdx, $rocNb, $tempBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::movingAverage(0, $rocNb - 1, $tempBuffer, $optInMA3Period, $optInROCMAType, $tempBegIdx, $legNb, $tempBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        for ($i = 0; $i < $kstNb; $i += 1) {
            $kstBuffer[$i] = static::fma(3.0, $tempBuffer[$i], $kstBuffer[$i]);
        }
        $retCode = CTrader_Module_MomentumIndicators::roc($sigStart - $lookbackMA4, $endIdx, $inReal, $optInROC4Period, $tempBegIdx, $rocNb, $tempBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::movingAverage(0, $rocNb - 1, $tempBuffer, $optInMA4Period, $optInROCMAType, $tempBegIdx, $legNb, $tempBuffer);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            return $retCode;
        }
        for ($i = 0; $i < $kstNb; $i += 1) {
            $kstBuffer[$i] = static::fma(4.0, $tempBuffer[$i], $kstBuffer[$i]);
        }

        $outKST = \array_replace($outKST, \array_slice($kstBuffer, $lookbackSignal, ($endIdx - $startIdx + 1)));
        $retCode = CTrader_Module_OverlapStudies::movingAverage(0, $kstNb - 1, $kstBuffer, $optInSignalPeriod, $optInSignalMAType, $tempBegIdx, $sigNb, $outKSTSignal);

        if ($retCode != CTrader_ReturnCode::SUCCESS) {
            return $retCode;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $sigNb;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Premier Stochastic Oscillator (TA-Lib PSO).
     */
    public static function pso(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInFastK_Period, int $optInEMAPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        if ((int) $optInFastK_Period == (
            PHP_INT_MIN
        )) {
            $optInFastK_Period = 8;
        }
        elseif ((int) $optInFastK_Period < 1 || (int) $optInFastK_Period > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInEMAPeriod == (
            PHP_INT_MIN
        )) {
            $optInEMAPeriod = 5;
        }
        elseif ((int) $optInEMAPeriod < 1 || (int) $optInEMAPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::psoLookback($optInFastK_Period, $optInEMAPeriod);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $emaBeta = (float) ($optInEMAPeriod - 1) / (float) ($optInEMAPeriod + 1);
        $emaK = 1.0 - $emaBeta;
        if ($emaBeta < 0.5) {
            $emaBeta = 1.0 - $emaK;
        }
        $lookbackEMA = CTrader_Module_Lookback::emaLookback($optInEMAPeriod);
        $warmBars = $lookbackEMA + $lookbackEMA;
        $ema1 = 0.0;
        $ema2 = 0.0;
        $sum1 = 0.0;
        $sum2 = 0.0;
        $nBar = 0;
        $today = $startIdx - $warmBars;
        $blockStart = $today - ($optInFastK_Period - 1);
        $outIdx = 0;
        if ($optInFastK_Period < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInFastK_Period > 30) {
            $sufHighest = [];

        }
        else {
            $sufHighest = [];
        }
        if ($optInFastK_Period < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInFastK_Period > 30) {
            $preHighest = [];

        }
        else {
            $preHighest = [];
        }
        if ($optInFastK_Period < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInFastK_Period > 30) {
            $sufLowest = [];

        }
        else {
            $sufLowest = [];
        }
        if ($optInFastK_Period < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInFastK_Period > 30) {
            $preLowest = [];

        }
        else {
            $preLowest = [];
        } while ($today <= $endIdx) {

            $i = $today;
            $highest = $inHigh[$i];
            $lowest = $inLow[$i];
            $sufHighest[$optInFastK_Period - 1] = $highest;
            $sufLowest[$optInFastK_Period - 1] = $lowest;

            while ($i > $blockStart) {
                $i -= 1;
                $tmp = $inHigh[$i];
                if ($tmp > $highest) {
                    $highest = $tmp;
                }
                $tmp = $inLow[$i];
                if ($tmp < $lowest) {
                    $lowest = $tmp;
                }
                $sufHighest[$i - $blockStart] = $highest;
                $sufLowest[$i - $blockStart] = $lowest;
            }

            $blockNext = $blockStart + $optInFastK_Period;
            $nAvail = $endIdx + 1 - $blockNext;
            if ($nAvail > $optInFastK_Period - 1) {
                $nAvail = $optInFastK_Period - 1;
            }
            $preHighest[0] = $sufHighest[0];
            $preLowest[0] = $sufLowest[0];
            if ($nAvail > 0) {
                $i = 1;
                $highest = $inHigh[$blockNext];
                $lowest = $inLow[$blockNext];
                $preHighest[1] = $highest;
                $preLowest[1] = $lowest;

                while ($i < $nAvail) {
                    $tmp = $inHigh[$blockNext + $i];
                    if ($tmp > $highest) {
                        $highest = $tmp;
                    }
                    $tmp = $inLow[$blockNext + $i];
                    if ($tmp < $lowest) {
                        $lowest = $tmp;
                    }
                    $preHighest[$i + 1] = $highest;
                    $preLowest[$i + 1] = $lowest;
                    $i += 1;
                }
            }

            $nOut = 0;
            $m = 0;
            while ($m <= $nAvail) {
                $highest = $sufHighest[$m];
                if ($preHighest[$m] > $highest) {
                    $highest = $preHighest[$m];
                }
                $lowest = $sufLowest[$m];
                if ($preLowest[$m] < $lowest) {
                    $lowest = $preLowest[$m];
                }
                $tempReal = $highest - $lowest;
                if (!(abs($tempReal) <= ((0.00000000000001) * (abs($highest) + abs($lowest))))) {
                    $fastK = ($inClose[$today + $m] - $lowest) / $tempReal * 100.0;
                } else {
                    $fastK = 50.0;
                }
                $nsk = 0.1 * ($fastK - 50.0);
                if ($nBar > $warmBars) {
                    $ema1 = static::fma($emaBeta, $ema1, $emaK * $nsk);
                    $ema2 = static::fma($emaBeta, $ema2, $emaK * $ema1);
                    $outReal[$outIdx + $nOut] = 0.5 * $ema2;
                    $nOut = $nOut + 1;
                } else {

                    if ($nBar < $optInEMAPeriod) {
                        $sum1 = $sum1 + $nsk;
                        if ($nBar == $optInEMAPeriod - 1) {
                            $ema1 = $sum1 / $optInEMAPeriod;
                        }
                    } else {
                        $ema1 = static::fma($emaBeta, $ema1, $emaK * $nsk);
                    }
                    if ($nBar >= $lookbackEMA) {
                        $n2 = $nBar - $lookbackEMA;
                        if ($n2 < $optInEMAPeriod) {
                            $sum2 = $sum2 + $ema1;
                            if ($n2 == $optInEMAPeriod - 1) {
                                $ema2 = $sum2 / $optInEMAPeriod;
                            }
                        } else {
                            $ema2 = static::fma($emaBeta, $ema2, $emaK * $ema1);
                        }
                    }
                    if ($nBar == $warmBars) {
                        $outReal[$outIdx + $nOut] = 0.5 * $ema2;
                        $nOut = $nOut + 1;
                    }
                }
                $nBar = $nBar + 1;
                $m += 1;
            }
            $i = 0;
            while ($i < $nOut) {
                $outReal[$outIdx] = tanh($outReal[$outIdx]);
                $outIdx = $outIdx + 1;
                $i += 1;
            }
            $today = $today + $nAvail + 1;
            $blockStart = $blockNext;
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
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Qstick (TA-Lib QSTICK).
     */
    public static function qStick(int $startIdx, int $endIdx, array $inOpen, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
                $periodTotal += (float) ($inClose[$i] - $inOpen[$i]);
                $i = $i + 1;
            }
        }

        $outIdx = 0;
        while ($i <= $endIdx) {
            $periodTotal += (float) ($inClose[$i] - $inOpen[$i]);
            $i = $i + 1;
            $tempReal = $periodTotal;
            $periodTotal -= (float) ($inClose[$trailingIdx] - $inOpen[$trailingIdx]);
            $trailingIdx = $trailingIdx + 1;
            $outReal[$outIdx] = $tempReal / (float) $optInTimePeriod;
            $outIdx = $outIdx + 1;
        }

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Wilder Swing Index (TA-Lib SI).
     */
    public static function si(int $startIdx, int $endIdx, array $inOpen, array $inHigh, array $inLow, array $inClose, float $optInLimitMove, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ($optInLimitMove == (-4e+37)) {
            $optInLimitMove = 3;
        }
        elseif (!($optInLimitMove >= 1e-8 && $optInLimitMove <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::siLookback($optInLimitMove);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $prevClose = $inClose[$startIdx - 1];
        $prevBody = $prevClose - $inOpen[$startIdx - 1];
        $outIdx = 0;
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $tempOpen = $inOpen[$i];
            $tempHigh = $inHigh[$i];
            $tempLow = $inLow[$i];
            $tempClose = $inClose[$i];
            $body = $tempClose - $tempOpen;
            $n = $tempClose - $prevClose;
            $n += 0.5 * $body;
            $n += 0.25 * $prevBody;
            $up = abs($tempHigh - $prevClose);
            $dn = abs($tempLow - $prevClose);
            $rg = abs($tempHigh - $tempLow);
            $k = ((($up) > ($dn)) ? ($up) : ($dn));

            $r = ((($up - 0.5 * $dn) > ($dn - 0.5 * $up)) ? ($up - 0.5 * $dn) : ($dn - 0.5 * $up));
            $r = ((($r) > ($rg)) ? ($r) : ($rg));
            $r += 0.25 * abs($prevBody);
            if ($r == 0.0) {
                $swing = 0.0;
            } else {
                $swing = 50.0 * ($n / $r) * ($k / $optInLimitMove);
            }
            $outReal[$outIdx] = $swing;
            $outIdx += 1;
            $prevClose = $tempClose;
            $prevBody = $body;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Stochastic Momentum Index (TA-Lib SMI).
     */
    public static function smi(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod, int &$outBegIdx, int &$outNBElement, array &$outSMI, array &$outSMISignal): int {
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
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 2;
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
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 9;
        }
        elseif ((int) $optInSignalPeriod < 2 || (int) $optInSignalPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::smiLookback($optInTimePeriod, $optInFastPeriod, $optInSlowPeriod, $optInSignalPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $betaSlow = (float) ($optInSlowPeriod - 1) / (float) ($optInSlowPeriod + 1);
        $kSlow = 1.0 - $betaSlow;
        if ($betaSlow < 0.5) {
            $betaSlow = 1.0 - $kSlow;
        }
        $betaFast = (float) ($optInFastPeriod - 1) / (float) ($optInFastPeriod + 1);
        $kFast = 1.0 - $betaFast;
        if ($betaFast < 0.5) {
            $betaFast = 1.0 - $kFast;
        }
        $betaSignal = (float) ($optInSignalPeriod - 1) / (float) ($optInSignalPeriod + 1);
        $kSignal = 1.0 - $betaSignal;
        if ($betaSignal < 0.5) {
            $betaSignal = 1.0 - $kSignal;
        }
        $lookbackSlow = CTrader_Module_Lookback::emaLookback($optInSlowPeriod);
        $lookbackFast = CTrader_Module_Lookback::emaLookback($optInFastPeriod);
        $emaSlowNum = 0.0;
        $emaSlowDen = 0.0;
        $emaFastNum = 0.0;
        $emaFastDen = 0.0;
        $prevSignal = 0.0;
        $smiValue = 0.0;
        $sumSlowNum = 0.0;
        $sumSlowDen = 0.0;
        $sumFastNum = 0.0;
        $sumFastDen = 0.0;
        $sumSignal = 0.0;
        $highest = 0.0;
        $lowest = 0.0;
        $highestIdx = -1;
        $lowestIdx = -1;

        $trailingIdx = $startIdx - $lookbackTotal;
        $today = $trailingIdx + ($optInTimePeriod - 1);
        $nBar = 0;

        while ($today <= $startIdx) {

            $tmp = $inLow[$today];
            if ($lowestIdx < $trailingIdx) {
                $lowestIdx = $trailingIdx;
                $lowest = $inLow[$lowestIdx];
                $i = $lowestIdx;
                while (++$i <= $today) {
                    $tmp = $inLow[$i];
                    if ($tmp < $lowest) {
                        $lowestIdx = $i;
                        $lowest = $tmp;
                    }
                }
            } elseif ($tmp <= $lowest) {
                $lowestIdx = $today;
                $lowest = $tmp;
            }

            $tmp = $inHigh[$today];
            if ($highestIdx < $trailingIdx) {
                $highestIdx = $trailingIdx;
                $highest = $inHigh[$highestIdx];
                $i = $highestIdx;
                while (++$i <= $today) {
                    $tmp = $inHigh[$i];
                    if ($tmp > $highest) {
                        $highestIdx = $i;
                        $highest = $tmp;
                    }
                }
            } elseif ($tmp >= $highest) {
                $highestIdx = $today;
                $highest = $tmp;
            }
            $den = $highest - $lowest;
            $num = $inClose[$today] - ($highest + $lowest) * 0.5;

            if ($nBar < $optInSlowPeriod) {
                $sumSlowNum = $sumSlowNum + $num;
                $sumSlowDen = $sumSlowDen + $den;
                if ($nBar == $optInSlowPeriod - 1) {
                    $emaSlowNum = $sumSlowNum / $optInSlowPeriod;
                    $emaSlowDen = $sumSlowDen / $optInSlowPeriod;
                }
            } else {
                $emaSlowNum = static::fma($betaSlow, $emaSlowNum, $kSlow * $num);
                $emaSlowDen = static::fma($betaSlow, $emaSlowDen, $kSlow * $den);
            }
            if ($nBar >= $lookbackSlow) {
                $nFast = $nBar - $lookbackSlow;
                if ($nFast < $optInFastPeriod) {
                    $sumFastNum = $sumFastNum + $emaSlowNum;
                    $sumFastDen = $sumFastDen + $emaSlowDen;
                    if ($nFast == $optInFastPeriod - 1) {
                        $emaFastNum = $sumFastNum / $optInFastPeriod;
                        $emaFastDen = $sumFastDen / $optInFastPeriod;
                    }
                } else {
                    $emaFastNum = static::fma($betaFast, $emaFastNum, $kFast * $emaSlowNum);
                    $emaFastDen = static::fma($betaFast, $emaFastDen, $kFast * $emaSlowDen);
                }
            }

            if ($nBar >= $lookbackSlow + $lookbackFast) {
                $nSignal = $nBar - $lookbackSlow - $lookbackFast;
                $halfDen = 0.5 * $emaFastDen;
                if ($halfDen > 0.0) {
                    $smiValue = 100.0 * $emaFastNum / $halfDen;
                } else {
                    $smiValue = 0.0;
                }
                if ($nSignal < $optInSignalPeriod) {
                    $sumSignal = $sumSignal + $smiValue;
                    if ($nSignal == $optInSignalPeriod - 1) {
                        $prevSignal = $sumSignal / $optInSignalPeriod;
                    }
                } else {
                    $prevSignal = static::fma($betaSignal, $prevSignal, $kSignal * $smiValue);
                }
            }
            $nBar = $nBar + 1;
            $trailingIdx = $trailingIdx + 1;
            $today = $today + 1;
        }
        $outSMI[0] = $smiValue;
        $outSMISignal[0] = $prevSignal;
        $outIdx = 1;

        while ($today <= $endIdx) {

            $tmp = $inLow[$today];
            if ($lowestIdx < $trailingIdx) {
                $lowestIdx = $trailingIdx;
                $lowest = $inLow[$lowestIdx];
                $i = $lowestIdx;
                while (++$i <= $today) {
                    $tmp = $inLow[$i];
                    if ($tmp < $lowest) {
                        $lowestIdx = $i;
                        $lowest = $tmp;
                    }
                }
            } elseif ($tmp <= $lowest) {
                $lowestIdx = $today;
                $lowest = $tmp;
            }

            $tmp = $inHigh[$today];
            if ($highestIdx < $trailingIdx) {
                $highestIdx = $trailingIdx;
                $highest = $inHigh[$highestIdx];
                $i = $highestIdx;
                while (++$i <= $today) {
                    $tmp = $inHigh[$i];
                    if ($tmp > $highest) {
                        $highestIdx = $i;
                        $highest = $tmp;
                    }
                }
            } elseif ($tmp >= $highest) {
                $highestIdx = $today;
                $highest = $tmp;
            }
            $den = $highest - $lowest;
            $num = $inClose[$today] - ($highest + $lowest) * 0.5;
            $emaSlowNum = static::fma($betaSlow, $emaSlowNum, $kSlow * $num);
            $emaSlowDen = static::fma($betaSlow, $emaSlowDen, $kSlow * $den);
            $emaFastNum = static::fma($betaFast, $emaFastNum, $kFast * $emaSlowNum);
            $emaFastDen = static::fma($betaFast, $emaFastDen, $kFast * $emaSlowDen);
            $halfDen = 0.5 * $emaFastDen;
            if ($halfDen > 0.0) {
                $smiValue = 100.0 * $emaFastNum / $halfDen;
            } else {
                $smiValue = 0.0;
            }
            $prevSignal = static::fma($betaSignal, $prevSignal, $kSignal * $smiValue);
            $outSMI[$outIdx] = $smiValue;
            $outSMISignal[$outIdx] = $prevSignal;
            $outIdx = $outIdx + 1;
            $trailingIdx = $trailingIdx + 1;
            $today = $today + 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Squeeze Momentum and Level (TA-Lib SQZMOM).
     */
    public static function sqzMom(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInBBPeriod, float $optInNbDev, int $optInKCPeriod, float $optInFactorWide, float $optInFactorNormal, float $optInFactorNarrow, int &$outBegIdx, int &$outNBElement, array &$outMomentum, array &$outSqueeze): int {
        $tempBegIdx = 0;
        $tempNbElement = 0;
        $kcmNb = 0;
        $sdNb = 0;

        $up = 0.0;

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInBBPeriod == (
            PHP_INT_MIN
        )) {
            $optInBBPeriod = 20;
        }
        elseif ((int) $optInBBPeriod < 2 || (int) $optInBBPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInNbDev == (-4e+37)) {
            $optInNbDev = 2;
        }
        elseif (!($optInNbDev >= 0e0 && $optInNbDev <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInKCPeriod == (
            PHP_INT_MIN
        )) {
            $optInKCPeriod = 20;
        }
        elseif ((int) $optInKCPeriod < 2 || (int) $optInKCPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInFactorWide == (-4e+37)) {
            $optInFactorWide = 2;
        }
        elseif (!($optInFactorWide >= 0e0 && $optInFactorWide <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInFactorNormal == (-4e+37)) {
            $optInFactorNormal = 1.5;
        }
        elseif (!($optInFactorNormal >= 0e0 && $optInFactorNormal <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInFactorNarrow == (-4e+37)) {
            $optInFactorNarrow = 1;
        }
        elseif (!($optInFactorNarrow >= 0e0 && $optInFactorNarrow <= (3e+37))) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        if ($optInFactorNormal > $optInFactorWide || $optInFactorNarrow > $optInFactorNormal) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        $lookbackTotal = CTrader_Module_Lookback::sqzMomLookback($optInBBPeriod, $optInNbDev, $optInKCPeriod, $optInFactorWide, $optInFactorNormal, $optInFactorNarrow);
        if ($lookbackTotal > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $n = $endIdx - $startIdx + 1;
        $stageLookback = CTrader_Module_Lookback::linearRegLookback($optInKCPeriod);
        $stageIdx = $startIdx - $stageLookback;
        $stageLen = $n + $stageLookback;
        $tempDev = [];

        $tempWork = [];

        $tempKCM = [];

        $tempMid = [];

        $tempSD = [];

        $retCode = CTrader_Module_OverlapStudies::midPrice($stageIdx, $endIdx, $inHigh, $inLow, $optInKCPeriod, $outBegIdx, $outNBElement, $tempDev);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::sma($stageIdx, $endIdx, $inClose, $optInKCPeriod, $tempBegIdx, $kcmNb, $tempKCM);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }

        for ($i = 0; $i < $stageLen; $i += 1) {
            $tempDev[$i] = $inClose[$outBegIdx + $i] - ($tempDev[$i] + $tempKCM[$i]) / 2.0;
        }

        $retCode = CTrader_Module_VolatilityIndicators::trueRange($stageIdx, $endIdx, $inHigh, $inLow, $inClose, $tempBegIdx, $tempNbElement, $tempWork);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::sma(0, $stageLen - 1, $tempWork, $optInKCPeriod, $tempBegIdx, $tempNbElement, $tempWork);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        $retCode = CTrader_Module_OverlapStudies::sma($startIdx, $endIdx, $inClose, $optInBBPeriod, $tempBegIdx, $tempNbElement, $tempMid);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        $retCode = CTrader_Module_StatisticFunctions::stdDev($startIdx, $endIdx, $inClose, $optInBBPeriod, 1.0, $tempBegIdx, $sdNb, $tempSD);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }

        $kcmShift = $kcmNb - $sdNb;
        $retCode = CTrader_Module_StatisticFunctions::linearReg(0, $stageLen - 1, $tempDev, $optInKCPeriod, $tempBegIdx, $tempNbElement, $outMomentum);
        if ($retCode != CTrader_ReturnCode::SUCCESS) {

            $outBegIdx = 0;
            $outNBElement = 0;

            return $retCode;
        }
        for ($i = 0; $i < $n; $i += 1) {
            $dev = $tempSD[$i] * $optInNbDev;
            $up = $tempMid[$i] + $dev;
            $lo = $tempMid[$i] - $dev;
            $centre = $tempKCM[$i + $kcmShift];
            $band = $tempWork[$i];
            if ($lo > $centre - $optInFactorNarrow * $band && $up < $centre + $optInFactorNarrow * $band) {
                $outSqueeze[$i] = 3;
            } elseif ($lo > $centre - $optInFactorNormal * $band && $up < $centre + $optInFactorNormal * $band) {
                $outSqueeze[$i] = 2;
            } elseif ($lo > $centre - $optInFactorWide * $band && $up < $centre + $optInFactorWide * $band) {
                $outSqueeze[$i] = 1;
            } elseif ($lo < $centre - $optInFactorWide * $band && $up > $centre + $optInFactorWide * $band) {
                $outSqueeze[$i] = -1;
            } else {
                $outSqueeze[$i] = 0;
            }
        }

        $outBegIdx = $startIdx;
        $outNBElement = $n;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Schaff Trend Cycle (TA-Lib STC).
     */
    public static function stc(int $startIdx, int $endIdx, array $inReal, int $optInFastPeriod, int $optInSlowPeriod, int $optInCyclePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_lineRing = [];
        $lineRing = [];
        $lineRing_Idx = 0;

        $local_lineSufHi = [];
        $lineSufHi = [];
        $local_lineSufLo = [];
        $lineSufLo = [];
        $local_pfRing = [];
        $pfRing = [];
        $pfRing_Idx = 0;

        $local_pfSufHi = [];
        $pfSufHi = [];
        $local_pfSufLo = [];
        $pfSufLo = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 23;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 50;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInCyclePeriod == (
            PHP_INT_MIN
        )) {
            $optInCyclePeriod = 10;
        }
        elseif ((int) $optInCyclePeriod < 2 || (int) $optInCyclePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        if ($optInSlowPeriod < $optInFastPeriod) {
            $tempInteger = $optInSlowPeriod;
            $optInSlowPeriod = $optInFastPeriod;
            $optInFastPeriod = $tempInteger;
        }
        $lookbackTotal = CTrader_Module_Lookback::stcLookback($optInFastPeriod, $optInSlowPeriod, $optInCyclePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $fastBeta = (float) ($optInFastPeriod - 1) / (float) ($optInFastPeriod + 1);
        $fastK = 1.0 - $fastBeta;
        if ($fastBeta < 0.5) {
            $fastBeta = 1.0 - $fastK;
        }
        $slowBeta = (float) ($optInSlowPeriod - 1) / (float) ($optInSlowPeriod + 1);
        $slowK = 1.0 - $slowBeta;
        if ($slowBeta < 0.5) {
            $slowBeta = 1.0 - $slowK;
        }

        if ($optInCyclePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInCyclePeriod > 30) {
            $lineRing = [];

        }
        else {
            $lineRing = [];
        }
        $maxIdx_lineRing = ($optInCyclePeriod - 1);
        $lineRing_Idx = 0;
        if ($optInCyclePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInCyclePeriod > 30) {
            $lineSufHi = [];

        }
        else {
            $lineSufHi = [];
        }
        if ($optInCyclePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInCyclePeriod > 30) {
            $lineSufLo = [];

        }
        else {
            $lineSufLo = [];
        }
        if ($optInCyclePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInCyclePeriod > 30) {
            $pfRing = [];

        }
        else {
            $pfRing = [];
        }
        $maxIdx_pfRing = ($optInCyclePeriod - 1);
        $pfRing_Idx = 0;
        if ($optInCyclePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInCyclePeriod > 30) {
            $pfSufHi = [];

        }
        else {
            $pfSufHi = [];
        }
        if ($optInCyclePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInCyclePeriod > 30) {
            $pfSufLo = [];

        }
        else {
            $pfSufLo = [];
        }
        $lastIdx = $optInCyclePeriod - 1;
        $lookbackSlow = CTrader_Module_Lookback::emaLookback($optInSlowPeriod);
        $lineStart = $startIdx - ($lookbackTotal - $lookbackSlow);
        $today = $startIdx - $lookbackTotal;
        $tempReal = 0.0;
        $i = $optInSlowPeriod;
        while ($i-- > 0) {
            $tempReal += $inReal[$today++];
        }
        $prevSlow = $tempReal / $optInSlowPeriod;
        $fastToday = $startIdx - $lookbackTotal + ($lookbackSlow - CTrader_Module_Lookback::emaLookback($optInFastPeriod));
        $prevFast = 0.0;
        $i = $optInFastPeriod;
        while ($i-- > 0) {
            $prevFast += $inReal[$fastToday++];
        }
        $prevFast = $prevFast / $optInFastPeriod;
        while ($today < $fastToday) {
            $tempReal = $inReal[$today++];
            $prevSlow = static::fma($slowBeta, $prevSlow, $slowK * $tempReal);
        } while ($today <= $lineStart) {
            $tempReal = $inReal[$today++];
            $prevFast = static::fma($fastBeta, $prevFast, $fastK * $tempReal);
            $prevSlow = static::fma($slowBeta, $prevSlow, $slowK * $tempReal);
        }

        $frac1 = 0.0;
        $frac2 = 0.0;
        $pf = 0.0;
        $pff = 0.0;
        $pfHi = 0.0;
        $pfLo = 0.0;
        $nPF = 0;
        $lineValue = $prevFast - $prevSlow;
        $lineRing[$lineRing_Idx] = $lineValue;
        $lineRing_Idx++;
        if ($lineRing_Idx > $maxIdx_lineRing) {
        $lineRing_Idx = 0;
        }
        $lineHi = $lineValue;
        $lineLo = $lineValue;
        $nLine = 1;

        while ($today <= $startIdx) {
            $tempReal = $inReal[$today];
            $prevFast = static::fma($fastBeta, $prevFast, $fastK * $tempReal);
            $prevSlow = static::fma($slowBeta, $prevSlow, $slowK * $tempReal);
            $lineValue = $prevFast - $prevSlow;
            $nLine = $nLine + 1;
            $lineRing[$lineRing_Idx] = $lineValue;
            if ($lineRing_Idx == 0) {
                $lineHi = $lineValue;
                $lineLo = $lineValue;
            } else {
                if ($lineValue > $lineHi) {
                    $lineHi = $lineValue;
                }
                if ($lineValue < $lineLo) {
                    $lineLo = $lineValue;
                }
            }
            $highest = $lineHi;
            $lowest = $lineLo;
            if ($nLine >= $optInCyclePeriod && $lineRing_Idx < $lastIdx) {
                $tempReal = $lineSufHi[$lineRing_Idx + 1];
                if ($tempReal > $highest) {
                    $highest = $tempReal;
                }
                $tempReal = $lineSufLo[$lineRing_Idx + 1];
                if ($tempReal < $lowest) {
                    $lowest = $tempReal;
                }
            }
            $lineRing_Idx++;
            if ($lineRing_Idx > $maxIdx_lineRing) {
            $lineRing_Idx = 0;
            }
            if ($lineRing_Idx == 0) {
                $sufHi = $lineRing[$lastIdx];
                $sufLo = $sufHi;
                $lineSufHi[$lastIdx] = $sufHi;
                $lineSufLo[$lastIdx] = $sufLo;
                $i = $lastIdx;
                while ($i > 0) {
                    $i -= 1;
                    $tempReal = $lineRing[$i];
                    if ($tempReal > $sufHi) {
                        $sufHi = $tempReal;
                    }
                    if ($tempReal < $sufLo) {
                        $sufLo = $tempReal;
                    }
                    $lineSufHi[$i] = $sufHi;
                    $lineSufLo[$i] = $sufLo;
                }
            }
            if ($nLine >= $optInCyclePeriod) {
                $range = $highest - $lowest;
                if ($range > 0.0) {
                    $frac1 = ($lineValue - $lowest) / $range * 100.0;
                }
                if ($nPF == 0) {
                    $pf = $frac1;
                } else {
                    $pf = static::fma(0.5, $frac1 - $pf, $pf);
                }
                $nPF = $nPF + 1;
                $pfRing[$pfRing_Idx] = $pf;
                if ($pfRing_Idx == 0) {
                    $pfHi = $pf;
                    $pfLo = $pf;
                } else {
                    if ($pf > $pfHi) {
                        $pfHi = $pf;
                    }
                    if ($pf < $pfLo) {
                        $pfLo = $pf;
                    }
                }
                $highest = $pfHi;
                $lowest = $pfLo;
                if ($nPF >= $optInCyclePeriod && $pfRing_Idx < $lastIdx) {
                    $tempReal = $pfSufHi[$pfRing_Idx + 1];
                    if ($tempReal > $highest) {
                        $highest = $tempReal;
                    }
                    $tempReal = $pfSufLo[$pfRing_Idx + 1];
                    if ($tempReal < $lowest) {
                        $lowest = $tempReal;
                    }
                }
                $pfRing_Idx++;
                if ($pfRing_Idx > $maxIdx_pfRing) {
                $pfRing_Idx = 0;
                }
                if ($pfRing_Idx == 0) {
                    $sufHi = $pfRing[$lastIdx];
                    $sufLo = $sufHi;
                    $pfSufHi[$lastIdx] = $sufHi;
                    $pfSufLo[$lastIdx] = $sufLo;
                    $i = $lastIdx;
                    while ($i > 0) {
                        $i -= 1;
                        $tempReal = $pfRing[$i];
                        if ($tempReal > $sufHi) {
                            $sufHi = $tempReal;
                        }
                        if ($tempReal < $sufLo) {
                            $sufLo = $tempReal;
                        }
                        $pfSufHi[$i] = $sufHi;
                        $pfSufLo[$i] = $sufLo;
                    }
                }
                if ($nPF >= $optInCyclePeriod) {
                    $range = $highest - $lowest;
                    if ($range > 0.0) {
                        $frac2 = ($pf - $lowest) / $range * 100.0;
                    }
                    if ($nPF == $optInCyclePeriod) {
                        $pff = $frac2;
                    } else {
                        $pff = static::fma(0.5, $frac2 - $pff, $pff);
                    }
                }
            }
            $today = $today + 1;
        }
        $outReal[0] = $pff;
        $outIdx = 1;
        while ($today <= $endIdx) {
            $tempReal = $inReal[$today];
            $prevFast = static::fma($fastBeta, $prevFast, $fastK * $tempReal);
            $prevSlow = static::fma($slowBeta, $prevSlow, $slowK * $tempReal);
            $lineValue = $prevFast - $prevSlow;
            $lineRing[$lineRing_Idx] = $lineValue;
            if ($lineRing_Idx == 0) {
                $lineHi = $lineValue;
                $lineLo = $lineValue;
            } else {
                if ($lineValue > $lineHi) {
                    $lineHi = $lineValue;
                }
                if ($lineValue < $lineLo) {
                    $lineLo = $lineValue;
                }
            }
            $highest = $lineHi;
            $lowest = $lineLo;
            if ($lineRing_Idx < $lastIdx) {
                $tempReal = $lineSufHi[$lineRing_Idx + 1];
                if ($tempReal > $highest) {
                    $highest = $tempReal;
                }
                $tempReal = $lineSufLo[$lineRing_Idx + 1];
                if ($tempReal < $lowest) {
                    $lowest = $tempReal;
                }
            }
            $lineRing_Idx++;
            if ($lineRing_Idx > $maxIdx_lineRing) {
            $lineRing_Idx = 0;
            }
            if ($lineRing_Idx == 0) {
                $sufHi = $lineRing[$lastIdx];
                $sufLo = $sufHi;
                $lineSufHi[$lastIdx] = $sufHi;
                $lineSufLo[$lastIdx] = $sufLo;
                $i = $lastIdx;
                while ($i > 0) {
                    $i -= 1;
                    $tempReal = $lineRing[$i];
                    if ($tempReal > $sufHi) {
                        $sufHi = $tempReal;
                    }
                    if ($tempReal < $sufLo) {
                        $sufLo = $tempReal;
                    }
                    $lineSufHi[$i] = $sufHi;
                    $lineSufLo[$i] = $sufLo;
                }
            }
            $range = $highest - $lowest;
            if ($range > 0.0) {
                $frac1 = ($lineValue - $lowest) / $range * 100.0;
            }
            $pf = static::fma(0.5, $frac1 - $pf, $pf);
            $pfRing[$pfRing_Idx] = $pf;
            if ($pfRing_Idx == 0) {
                $pfHi = $pf;
                $pfLo = $pf;
            } else {
                if ($pf > $pfHi) {
                    $pfHi = $pf;
                }
                if ($pf < $pfLo) {
                    $pfLo = $pf;
                }
            }
            $highest = $pfHi;
            $lowest = $pfLo;
            if ($pfRing_Idx < $lastIdx) {
                $tempReal = $pfSufHi[$pfRing_Idx + 1];
                if ($tempReal > $highest) {
                    $highest = $tempReal;
                }
                $tempReal = $pfSufLo[$pfRing_Idx + 1];
                if ($tempReal < $lowest) {
                    $lowest = $tempReal;
                }
            }
            $pfRing_Idx++;
            if ($pfRing_Idx > $maxIdx_pfRing) {
            $pfRing_Idx = 0;
            }
            if ($pfRing_Idx == 0) {
                $sufHi = $pfRing[$lastIdx];
                $sufLo = $sufHi;
                $pfSufHi[$lastIdx] = $sufHi;
                $pfSufLo[$lastIdx] = $sufLo;
                $i = $lastIdx;
                while ($i > 0) {
                    $i -= 1;
                    $tempReal = $pfRing[$i];
                    if ($tempReal > $sufHi) {
                        $sufHi = $tempReal;
                    }
                    if ($tempReal < $sufLo) {
                        $sufLo = $tempReal;
                    }
                    $pfSufHi[$i] = $sufHi;
                    $pfSufLo[$i] = $sufLo;
                }
            }
            $range = $highest - $lowest;
            if ($range > 0.0) {
                $frac2 = ($pf - $lowest) / $range * 100.0;
            }
            $pff = static::fma(0.5, $frac2 - $pff, $pff);
            $outReal[$outIdx++] = $pff;
            $today = $today + 1;
        }
        if ($lineRing != []) {
        $lineRing = [];
        }
        if ($lineSufHi != []) {
        $lineSufHi = [];
        }
        if ($lineSufLo != []) {
        $lineSufLo = [];
        }
        if ($pfRing != []) {
        $pfRing = [];
        }
        if ($pfSufHi != []) {
        $pfSufHi = [];
        }
        if ($pfSufLo != []) {
        $pfSufLo = [];
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * True Strength Index (TA-Lib TSI).
     */
    public static function tsi(int $startIdx, int $endIdx, array $inReal, int $optInFirstPeriod, int $optInSecondPeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInFirstPeriod == (
            PHP_INT_MIN
        )) {
            $optInFirstPeriod = 25;
        }
        elseif ((int) $optInFirstPeriod < 2 || (int) $optInFirstPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSecondPeriod == (
            PHP_INT_MIN
        )) {
            $optInSecondPeriod = 13;
        }
        elseif ((int) $optInSecondPeriod < 2 || (int) $optInSecondPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::tsiLookback($optInFirstPeriod, $optInSecondPeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }
        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        $outBegIdx = $startIdx;
        $betaFirst = (float) ($optInFirstPeriod - 1) / (float) ($optInFirstPeriod + 1);
        $kFirst = 1.0 - $betaFirst;
        if ($betaFirst < 0.5) {
            $betaFirst = 1.0 - $kFirst;
        }
        $betaSecond = (float) ($optInSecondPeriod - 1) / (float) ($optInSecondPeriod + 1);
        $kSecond = 1.0 - $betaSecond;
        if ($betaSecond < 0.5) {
            $betaSecond = 1.0 - $kSecond;
        }
        $lookbackFirst = CTrader_Module_Lookback::emaLookback($optInFirstPeriod);
        $emaFirstNum = 0.0;
        $emaFirstDen = 0.0;
        $emaSecondNum = 0.0;
        $emaSecondDen = 0.0;
        $sumFirstNum = 0.0;
        $sumFirstDen = 0.0;
        $sumSecondNum = 0.0;
        $sumSecondDen = 0.0;

        $today = $startIdx - $lookbackTotal + 1;
        $prevClose = $inReal[$today - 1];
        $nBar = 0;

        while ($today <= $startIdx) {
            $mom = $inReal[$today] - $prevClose;
            $prevClose = $inReal[$today];
            $absMom = abs($mom);

            if ($nBar < $optInFirstPeriod) {
                $sumFirstNum = $sumFirstNum + $mom;
                $sumFirstDen = $sumFirstDen + $absMom;
                if ($nBar == $optInFirstPeriod - 1) {
                    $emaFirstNum = $sumFirstNum / $optInFirstPeriod;
                    $emaFirstDen = $sumFirstDen / $optInFirstPeriod;
                }
            } else {
                $emaFirstNum = static::fma($betaFirst, $emaFirstNum, $kFirst * $mom);
                $emaFirstDen = static::fma($betaFirst, $emaFirstDen, $kFirst * $absMom);
            }
            if ($nBar >= $lookbackFirst) {
                $nSecond = $nBar - $lookbackFirst;
                if ($nSecond < $optInSecondPeriod) {
                    $sumSecondNum = $sumSecondNum + $emaFirstNum;
                    $sumSecondDen = $sumSecondDen + $emaFirstDen;
                    if ($nSecond == $optInSecondPeriod - 1) {
                        $emaSecondNum = $sumSecondNum / $optInSecondPeriod;
                        $emaSecondDen = $sumSecondDen / $optInSecondPeriod;
                    }
                } else {
                    $emaSecondNum = static::fma($betaSecond, $emaSecondNum, $kSecond * $emaFirstNum);
                    $emaSecondDen = static::fma($betaSecond, $emaSecondDen, $kSecond * $emaFirstDen);
                }
            }
            $nBar = $nBar + 1;
            $today = $today + 1;
        }
        if ($emaSecondDen > 0.0) {
            $tsiValue = 100.0 * $emaSecondNum / $emaSecondDen;
        } else {
            $tsiValue = 0.0;
        }
        $outReal[0] = $tsiValue;
        $outIdx = 1;

        while ($today <= $endIdx) {
            $mom = $inReal[$today] - $prevClose;
            $prevClose = $inReal[$today];
            $absMom = abs($mom);
            $emaFirstNum = static::fma($betaFirst, $emaFirstNum, $kFirst * $mom);
            $emaFirstDen = static::fma($betaFirst, $emaFirstDen, $kFirst * $absMom);
            $emaSecondNum = static::fma($betaSecond, $emaSecondNum, $kSecond * $emaFirstNum);
            $emaSecondDen = static::fma($betaSecond, $emaSecondDen, $kSecond * $emaFirstDen);
            if ($emaSecondDen > 0.0) {
                $tsiValue = 100.0 * $emaSecondNum / $emaSecondDen;
            } else {
                $tsiValue = 0.0;
            }
            $outReal[$outIdx] = $tsiValue;
            $outIdx = $outIdx + 1;
            $today = $today + 1;
        }
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Vertical Horizontal Filter (TA-Lib VHF).
     */
    public static function vhf(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 28;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::vhfLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        while ($today <= $endIdx) {

            $highest = $inReal[$today];
            $lowest = $highest;
            $prev = $highest;
            $sumChange = 0.0;
            for ($i = $optInTimePeriod; $i >= 0; $i -= 1) {
                $tempReal = $inReal[$today - $i];
                if ($i < $optInTimePeriod) {
                    $sumChange += abs($tempReal - $prev);
                    if ($tempReal > $highest) {
                        $highest = $tempReal;
                    }
                    if ($tempReal < $lowest) {
                        $lowest = $tempReal;
                    }
                }
                $prev = $tempReal;
            }

            if ($sumChange > 0.0) {
                $outReal[$outIdx] = ($highest - $lowest) / $sumChange;
            } else {
                $outReal[$outIdx] = 0.0;
            }
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Vortex Indicator (TA-Lib VORTEX).
     */
    public static function vortex(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outPlusVI, array &$outMinusVI): int {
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

        $lookbackTotal = CTrader_Module_Lookback::vortexLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $sTR = 0.0;
        $sVMP = 0.0;
        $sVMM = 0.0;
        $nullRun = 0;
        for ($i = $startIdx - $optInTimePeriod + 1; $i < $startIdx; $i += 1) {
            $tempLT = $inLow[$i];
            $tempHT = $inHigh[$i];
            $tempCY = $inClose[$i - 1];
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $sTR += $trueRange;
            $sVMP += abs($inHigh[$i] - $inLow[$i - 1]);
            $sVMM += abs($inLow[$i] - $inHigh[$i - 1]);
            $live = ($trueRange <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
        }
        $outIdx = 0;
        $today = $startIdx;
        $trailingIdx = $startIdx - $optInTimePeriod + 1;
        while ($today <= $endIdx) {

            $tempLT = $inLow[$today];
            $tempHT = $inHigh[$today];
            $tempCY = $inClose[$today - 1];
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $sTR += $trueRange;
            $sVMP += abs($inHigh[$today] - $inLow[$today - 1]);
            $sVMM += abs($inLow[$today] - $inHigh[$today - 1]);
            $live = ($trueRange <= 0.0) ? 0 : 1;
            $nullRun = ($nullRun + 1) & ($live - 1);
            if (($nullRun >= $optInTimePeriod)) {
                $nullRun = $optInTimePeriod;
                $sTR = 0.0;
            }

            $curTR = $sTR;
            $curVMP = $sVMP;
            $curVMM = $sVMM;
            $tempLT = $inLow[$trailingIdx];
            $tempHT = $inHigh[$trailingIdx];
            $tempCY = $inClose[$trailingIdx - 1];
            $trueRange = $tempHT - $tempLT;
            $tempDouble = abs($tempCY - $tempHT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $tempDouble = abs($tempCY - $tempLT);
            if ($tempDouble > $trueRange) {
                $trueRange = $tempDouble;
            }
            $sTR -= $trueRange;
            $sVMP -= abs($inHigh[$trailingIdx] - $inLow[$trailingIdx - 1]);
            $sVMM -= abs($inLow[$trailingIdx] - $inHigh[$trailingIdx - 1]);
            $trailingIdx += 1;
            if ($curTR > 0.0) {
                $outPlusVI[$outIdx] = $curVMP / $curTR;
                $outMinusVI[$outIdx] = $curVMM / $curTR;
            } else {
                $outPlusVI[$outIdx] = 0.0;
                $outMinusVI[$outIdx] = 0.0;
            }
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Williams' Accumulation/Distribution (TA-Lib WAD).
     */
    public static function wad(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        $sum = 0.0;
        $outIdx = 0;

        $prevClose = $inClose[$startIdx];
        for ($i = $startIdx; $i <= $endIdx; $i += 1) {
            $close = $inClose[$i];
            if ($close > $prevClose) {
                $trueExtreme = $inLow[$i];
                if ($prevClose < $trueExtreme) {
                    $trueExtreme = $prevClose;
                }
                $sum += $close - $trueExtreme;
            } elseif ($close < $prevClose) {
                $trueExtreme = $inHigh[$i];
                if ($prevClose > $trueExtreme) {
                    $trueExtreme = $prevClose;
                }
                $sum += $close - $trueExtreme;
            }
            $outReal[$outIdx] = $sum;
            $outIdx = $outIdx + 1;
            $prevClose = $close;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * WaveTrend Oscillator (TA-Lib WAVETREND).
     */
    public static function waveTrend(int $startIdx, int $endIdx, array $inHigh, array $inLow, array $inClose, int $optInChannelPeriod, int $optInAveragePeriod, int $optInSignalPeriod, int &$outBegIdx, int &$outNBElement, array &$outWT1, array &$outWT2): int {
        $ap = 0.0;
        $esa = 0.0;

        $local_wtBuffer = [];
        $wtBuffer = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInChannelPeriod == (
            PHP_INT_MIN
        )) {
            $optInChannelPeriod = 10;
        }
        elseif ((int) $optInChannelPeriod < 2 || (int) $optInChannelPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInAveragePeriod == (
            PHP_INT_MIN
        )) {
            $optInAveragePeriod = 21;
        }
        elseif ((int) $optInAveragePeriod < 1 || (int) $optInAveragePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 4;
        }
        elseif ((int) $optInSignalPeriod < 1 || (int) $optInSignalPeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $lookbackTotal = CTrader_Module_Lookback::waveTrendLookback($optInChannelPeriod, $optInAveragePeriod, $optInSignalPeriod);

        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }
        if ($optInSignalPeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInSignalPeriod > 32) {
            $wtBuffer = [];

        }
        else {
            $wtBuffer = [];
        }
        $maxIdx_wtBuffer = ($optInSignalPeriod - 1);
        $wtBuffer_Idx = 0;
        $lookbackChannel = CTrader_Module_Lookback::emaLookback($optInChannelPeriod);
        $lookbackAverage = CTrader_Module_Lookback::emaLookback($optInAveragePeriod);

        $beta1 = (float) ($optInChannelPeriod - 1) / (float) ($optInChannelPeriod + 1);
        $k1 = 1.0 - $beta1;
        if ($beta1 < 0.5) {
            $beta1 = 1.0 - $k1;
        }
        $beta2 = (float) ($optInAveragePeriod - 1) / (float) ($optInAveragePeriod + 1);
        $k2 = 1.0 - $beta2;
        if ($beta2 < 0.5) {
            $beta2 = 1.0 - $k2;
        }
        $esa = 0.0;
        $d = 0.0;
        $ci = 0.0;
        $wt1 = 0.0;
        $sumEsa = 0.0;
        $sumD = 0.0;
        $sumCi = 0.0;
        $sumSignal = 0.0;
        $nAp = 0;
        $prevAp = 0.0;
        $prevEsa = 0.0;
        $today = $startIdx - $lookbackTotal;

        while ($today <= $startIdx) {
            $ap = ($inHigh[$today] + $inLow[$today] + $inClose[$today]) / 3.0;

            if ($nAp < $optInChannelPeriod) {
                $sumEsa = $sumEsa + $ap;
                if ($nAp == $optInChannelPeriod - 1) {
                    $esa = $sumEsa / $optInChannelPeriod;
                }
            } else {
                $esa = static::fma($beta1, $esa, $k1 * $ap);
            }

            if ($nAp >= $lookbackChannel) {
                $nDev = $nAp - $lookbackChannel;
                $num = $ap - $esa;
                if ($nAp >= $optInChannelPeriod && $ap == $prevAp && $esa == $prevEsa) {
                    $num = 0.0;
                }
                $dev = abs($num);
                if ($nDev < $optInChannelPeriod) {
                    $sumD = $sumD + $dev;
                    if ($nDev == $optInChannelPeriod - 1) {
                        $d = $sumD / $optInChannelPeriod;
                    }
                } else {
                    $d = static::fma($beta1, $d, $k1 * $dev);
                }

                if ($nDev >= $lookbackChannel) {
                    $nCi = $nDev - $lookbackChannel;

                    $scaledDev = 0.015 * $d;
                    if ($scaledDev > 0.0) {
                        $ci = $num / $scaledDev;
                    } else {
                        $ci = 0.0;
                    }
                    if ($nCi < $optInAveragePeriod) {
                        $sumCi = $sumCi + $ci;
                        if ($nCi == $optInAveragePeriod - 1) {
                            $wt1 = $sumCi / $optInAveragePeriod;
                        }
                    } else {
                        $wt1 = static::fma($beta2, $wt1, $k2 * $ci);
                    }
                    if ($nCi >= $lookbackAverage) {
                        $wtBuffer[$wtBuffer_Idx] = $wt1;
                        $sumSignal = $sumSignal + $wt1;
                        $wtBuffer_Idx++;
                        if ($wtBuffer_Idx > $maxIdx_wtBuffer) {
                        $wtBuffer_Idx = 0;
                        }
                    }
                }
            }
            $prevAp = $ap;
            $prevEsa = $esa;
            $nAp = $nAp + 1;
            $today = $today + 1;
        }

        $outWT1[0] = $wt1;
        $outWT2[0] = $sumSignal / (float) $optInSignalPeriod;
        $outIdx = 1;
        $sumSignal = $sumSignal - $wtBuffer[$wtBuffer_Idx];

        while ($today <= $endIdx) {
            $ap = ($inHigh[$today] + $inLow[$today] + $inClose[$today]) / 3.0;
            $esa = static::fma($beta1, $esa, $k1 * $ap);
            $num = $ap - $esa;
            if ($ap == $prevAp && $esa == $prevEsa) {
                $num = 0.0;
            }
            $dev = abs($num);
            $d = static::fma($beta1, $d, $k1 * $dev);
            $scaledDev = 0.015 * $d;
            if ($scaledDev > 0.0) {
                $ci = $num / $scaledDev;
            } else {
                $ci = 0.0;
            }
            $wt1 = static::fma($beta2, $wt1, $k2 * $ci);
            $wtBuffer[$wtBuffer_Idx] = $wt1;
            $sumSignal = $sumSignal + $wt1;
            $outWT1[$outIdx] = $wt1;
            $outWT2[$outIdx] = $sumSignal / (float) $optInSignalPeriod;
            $outIdx = $outIdx + 1;
            $wtBuffer_Idx++;
            if ($wtBuffer_Idx > $maxIdx_wtBuffer) {
            $wtBuffer_Idx = 0;
            }
            $sumSignal = $sumSignal - $wtBuffer[$wtBuffer_Idx];
            $prevAp = $ap;
            $prevEsa = $esa;
            $today = $today + 1;
        }
        if ($wtBuffer != []) {
        $wtBuffer = [];
        }
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
