<?php

/**
 * Fungsi statistik TA-Lib.
 *
 * Modul ini tidak pernah ikut ter-port, padahal OverlapStudies::bbands()
 * memanggilnya: pada maType selain SMA, bbands mengambil cabang
 * `StatisticFunctions::stdDev(...)` dan kelas itu tidak ada di mana pun -
 * fatal seketika. Cabang SMA memakai jalur lain
 * (TA_INT_stddev_using_precalc_ma) sehingga tidak pernah tersentuh, dan itulah
 * sebabnya kekurangan ini bertahan lama tanpa ketahuan.
 *
 * Isinya mengikuti TA-Lib asli: simpangan baku dihitung dari
 * mean(x^2) - mean(x)^2 atas rata-rata bergerak sederhana periode yang sama,
 * bukan atas rata-rata jenis lain. Itu bukan penyederhanaan - TA_STDDEV di
 * hulu memang menghitung SMA-nya sendiri lebih dulu lalu memakai helper yang
 * sama, jadi hasilnya identik dengan cabang SMA bila keduanya dijalankan atas
 * masukan yang sama.
 */
class CTrader_Module_StatisticFunctions extends CTrader_ModuleAbstract {
    /**
     * Standard Deviation.
     *
     * @param float[] $inReal
     * @param float   $optInNbDev pengali simpangan baku
     * @param float[] $outReal
     */
    public static function stdDev(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInNbDev, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if ($returnCode = static::validateStartEndIndexes($startIdx, $endIdx)) {
            return $returnCode;
        }
        if ($optInTimePeriod < 2 || $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        //rata-rata bergerak sederhana lebih dulu, persis seperti TA_STDDEV
        $movingAverage = [];
        $returnCode = CTrader_Module_OverlapStudies::sma($startIdx, $endIdx, $inReal, $optInTimePeriod, $outBegIdx, $outNBElement, $movingAverage);
        if ($returnCode != CTrader_ReturnCode::SUCCESS || (int) $outNBElement == 0) {
            $outNBElement = 0;

            return $returnCode;
        }

        static::TA_INT_stddev_using_precalc_ma($inReal, $movingAverage, (int) $outBegIdx, (int) $outNBElement, $optInTimePeriod, $outReal);

        if ($optInNbDev != 1.0) {
            for ($i = 0; $i < (int) $outNBElement; $i++) {
                $outReal[$i] *= $optInNbDev;
            }
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Beta (TA-Lib BETA).
     */
    public static function beta(int $startIdx, int $endIdx, array $inReal0, array $inReal1, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $S_xx = 0.0;
        $S_xy = 0.0;
        $S_x = 0.0;
        $S_y = 0.0;
        $last_price_x = 0.0;
        $last_price_y = 0.0;
        $trailing_last_price_x = 0.0;
        $trailing_last_price_y = 0.0;
        $tmp_real = 0.0;
        $shift_x = 0.0;
        $shift_y = 0.0;
        $denom = 0.0;
        $denom_scale = 0.0;
        $prev_x = 0.0;
        $leaving_xx = 0.0;
        $leaving_yy = 0.0;
        $S_yy = 0.0;
        $prev_y = 0.0;
        $n = 0.0;
        $nbInitialElementNeeded = $optInTimePeriod;

        if ($startIdx < $nbInitialElementNeeded) {
            $startIdx = $nbInitialElementNeeded;
        }

        if ($startIdx > $endIdx) {
            $outBegIdx = 0;
            $outNBElement = 0;

            return CTrader_ReturnCode::SUCCESS;
        }

        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        $trailing_last_price_x = $inReal0[$trailingIdx];
        $last_price_x = $trailing_last_price_x;
        $trailing_last_price_y = $inReal1[$trailingIdx];
        $last_price_y = $trailing_last_price_y;
        $i = ++$trailingIdx;

        if ($last_price_x != 0.0) {
            $shift_x = ($inReal0[$i] - $last_price_x) / $last_price_x;
        }
        if ($last_price_y != 0.0) {
            $shift_y = ($inReal1[$i] - $last_price_y) / $last_price_y;
        } while ($i < $startIdx) {
            $tmp_real = $inReal0[$i];
            if ($last_price_x != 0.0) {
                $x = ($tmp_real - $last_price_x) / $last_price_x - $shift_x;
            } else {
                $x = -$shift_x;
            }
            $last_price_x = $tmp_real;
            $tmp_real = $inReal1[$i++];
            if ($last_price_y != 0.0) {
                $y = ($tmp_real - $last_price_y) / $last_price_y - $shift_y;
            } else {
                $y = -$shift_y;
            }
            $last_price_y = $tmp_real;
            $S_xx += $x * $x;
            $S_yy += $y * $y;
            $S_xy += $x * $y;
            $S_x += $x;
            $S_y += $y;
        }
        $outIdx = 0;

        $n = (float) $optInTimePeriod;
        $barsSinceReseed = 32 * $optInTimePeriod;
        do {
            $tmp_real = $inReal0[$i];
            if ($last_price_x != 0.0) {
                $x = ($tmp_real - $last_price_x) / $last_price_x - $shift_x;
            } else {
                $x = -$shift_x;
            }
            $last_price_x = $tmp_real;
            $tmp_real = $inReal1[$i++];
            if ($last_price_y != 0.0) {
                $y = ($tmp_real - $last_price_y) / $last_price_y - $shift_y;
            } else {
                $y = -$shift_y;
            }
            $last_price_y = $tmp_real;
            $S_xx += $x * $x;
            $S_yy += $y * $y;
            $S_xy += $x * $y;
            $S_x += $x;
            $S_y += $y;
            $denom_scale = $n * $S_xx;
            $denom = $denom_scale - $S_x * $S_x;
            $barsSinceReseed -= 1;
            if ($denom < 0.000001 * $denom_scale || $leaving_xx > 1000.0 * $S_xx || $leaving_yy > 1000.0 * $S_yy || $barsSinceReseed <= 0) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $trailingIdx;

                $prev_x = $trailing_last_price_x;
                $prev_y = $trailing_last_price_y;
                $tmp_real = 0.0;
                $shift_y = 0.0;
                for ($j = $windowStart; $j < $i; $j += 1) {
                    if ($prev_x != 0.0) {
                        $tmp_real += ($inReal0[$j] - $prev_x) / $prev_x;
                    }
                    $prev_x = $inReal0[$j];
                    if ($prev_y != 0.0) {
                        $shift_y += ($inReal1[$j] - $prev_y) / $prev_y;
                    }
                    $prev_y = $inReal1[$j];
                }
                $shift_x = $tmp_real / $n;
                $shift_y = $shift_y / $n;
                $prev_x = $trailing_last_price_x;
                $prev_y = $trailing_last_price_y;
                $S_xx = 0.0;
                $S_yy = 0.0;
                $S_xy = 0.0;
                $S_x = 0.0;
                $S_y = 0.0;
                for ($j = $windowStart; $j < $i; $j += 1) {
                    if ($prev_x != 0.0) {
                        $x = ($inReal0[$j] - $prev_x) / $prev_x - $shift_x;
                    } else {
                        $x = -$shift_x;
                    }
                    $prev_x = $inReal0[$j];
                    if ($prev_y != 0.0) {
                        $y = ($inReal1[$j] - $prev_y) / $prev_y - $shift_y;
                    } else {
                        $y = -$shift_y;
                    }
                    $prev_y = $inReal1[$j];
                    $S_xx += $x * $x;
                    $S_yy += $y * $y;
                    $S_xy += $x * $y;
                    $S_x += $x;
                    $S_y += $y;
                }
                $denom_scale = $n * $S_xx;
                $denom = $denom_scale - $S_x * $S_x;
                if ($denom < 0.0) {
                    $denom = 0.0;
                }
            }

            $tmp_real = $inReal0[$trailingIdx];
            if ($trailing_last_price_x != 0.0) {
                $x = ($tmp_real - $trailing_last_price_x) / $trailing_last_price_x - $shift_x;
            } else {
                $x = -$shift_x;
            }
            $trailing_last_price_x = $tmp_real;
            $tmp_real = $inReal1[$trailingIdx];
            $trailingIdx += 1;
            if ($trailing_last_price_y != 0.0) {
                $y = ($tmp_real - $trailing_last_price_y) / $trailing_last_price_y - $shift_y;
            } else {
                $y = -$shift_y;
            }
            $trailing_last_price_y = $tmp_real;
            if ($denom > 0.00000000000001 * $denom_scale) {
                $outReal[$outIdx++] = ($n * $S_xy - $S_x * $S_y) / $denom;
            } else {
                $outReal[$outIdx++] = 0.0;
            }

            $leaving_xx = $x * $x;
            $leaving_yy = $y * $y;
            $S_xx -= $x * $x;
            $S_yy -= $y * $y;
            $S_xy -= $x * $y;
            $S_x -= $x;
            $S_y -= $y;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Pearson's Correlation Coefficient (r) (TA-Lib CORREL).
     */
    public static function correl(int $startIdx, int $endIdx, array $inReal0, array $inReal1, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $ssX = 0.0;
        $ssY = 0.0;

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

        $invPeriod = 1.0 / (float) $optInTimePeriod;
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
        $shiftX = $inReal0[$trailingIdx];
        $shiftY = $inReal1[$trailingIdx];

        $sumY2 = 0.0;
        $sumX2 = $sumY2;
        $sumY = $sumX2;
        $sumX = $sumY;
        $sumXY = $sumX;
        for ($j = $trailingIdx; $j < $startIdx; $j += 1) {
            $x = $inReal0[$j] - $shiftX;
            $sumX += $x;
            $sumX2 += $x * $x;
            $y = $inReal1[$j] - $shiftY;
            $sumXY += $x * $y;
            $sumY += $y;
            $sumY2 += $y * $y;
        }
        $today = $startIdx;
        $outIdx = 0;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $peakX2 = $sumX2;
        $peakY2 = $sumY2;
        do {

            $x = $inReal0[$today] - $shiftX;
            $sumX += $x;
            $sumX2 += $x * $x;
            $y = $inReal1[$today] - $shiftY;
            $sumXY += $x * $y;
            $sumY += $y;
            $sumY2 += $y * $y;
            $peakX2 = ($sumX2 > $peakX2) ? $sumX2 : $peakX2;
            $peakY2 = ($sumY2 > $peakY2) ? $sumY2 : $peakY2;
            $ssX = $sumX2 - $sumX * $sumX * $invPeriod;
            $ssY = $sumY2 - $sumY * $sumY * $invPeriod;
            $spXY = $sumXY - $sumX * $sumY * $invPeriod;
            $barsSinceReseed -= 1;
            if ($ssX < 0.000001 * $peakX2 || $ssY < 0.000001 * $peakY2 || $barsSinceReseed <= 0) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $today - $lookbackTotal;

                $tempReal = 0.0;
                $shiftY = 0.0;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempReal += $inReal0[$j];
                    $shiftY += $inReal1[$j];
                }
                $shiftX = $tempReal * $invPeriod;
                $shiftY = $shiftY * $invPeriod;
                $sumY2 = 0.0;
                $sumX2 = $sumY2;
                $sumY = $sumX2;
                $sumX = $sumY;
                $sumXY = $sumX;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $x = $inReal0[$j] - $shiftX;
                    $sumX += $x;
                    $sumX2 += $x * $x;
                    $y = $inReal1[$j] - $shiftY;
                    $sumXY += $x * $y;
                    $sumY += $y;
                    $sumY2 += $y * $y;
                }
                $ssX = $sumX2 - $sumX * $sumX * $invPeriod;
                $ssY = $sumY2 - $sumY * $sumY * $invPeriod;
                $spXY = $sumXY - $sumX * $sumY * $invPeriod;

                if ($ssX < 0.000001 * $sumX2 || $ssY < 0.000001 * $sumY2) {
                    if ($ssX < 0.000001 * $sumX2) {
                        $shiftX = $inReal0[$today];
                    }
                    if ($ssY < 0.000001 * $sumY2) {
                        $shiftY = $inReal1[$today];
                    }
                    $sumY2 = 0.0;
                    $sumX2 = $sumY2;
                    $sumY = $sumX2;
                    $sumX = $sumY;
                    $sumXY = $sumX;
                    for ($j = $windowStart; $j <= $today; $j += 1) {
                        $x = $inReal0[$j] - $shiftX;
                        $sumX += $x;
                        $sumX2 += $x * $x;
                        $y = $inReal1[$j] - $shiftY;
                        $sumXY += $x * $y;
                        $sumY += $y;
                        $sumY2 += $y * $y;
                    }
                    $ssX = $sumX2 - $sumX * $sumX * $invPeriod;
                    $ssY = $sumY2 - $sumY * $sumY * $invPeriod;
                    $spXY = $sumXY - $sumX * $sumY * $invPeriod;
                }
                $peakX2 = $sumX2;
                $peakY2 = $sumY2;
                if ($ssX < 0.0) {
                    $ssX = 0.0;
                }
                if ($ssY < 0.0) {
                    $ssY = 0.0;
                }
            }

            $trailingX = $inReal0[$trailingIdx] - $shiftX;
            $trailingY = $inReal1[$trailingIdx] - $shiftY;
            $trailingIdx += 1;
            if ($ssX > 0.00000000000001 * $sumX2 && $ssY > 0.00000000000001 * $sumY2 && $ssX * $ssY > 0.0) {
                $tempReal = $spXY / sqrt($ssX * $ssY);

                if ($tempReal > 1.0) {
                    $tempReal = 1.0;
                } elseif ($tempReal < -1.0) {
                    $tempReal = -1.0;
                }
                $outReal[$outIdx++] = $tempReal;
            } else {
                $outReal[$outIdx++] = 0.0;
            }

            $sumX -= $trailingX;
            $sumX2 -= $trailingX * $trailingX;
            $sumXY -= $trailingX * $trailingY;
            $sumY -= $trailingY;
            $sumY2 -= $trailingY * $trailingY;
            $today += 1;
        } while ($today <= $endIdx);
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Rolling Excess Kurtosis (TA-Lib KURTOSIS).
     */
    public static function kurtosis(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 4 || (int) $optInTimePeriod > 10000) {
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
        $dPeriod = (float) $optInTimePeriod;
        $coefA = $dPeriod * ($dPeriod + 1.0) / (($dPeriod - 1.0) * ($dPeriod - 2.0) * ($dPeriod - 3.0));
        $coefB = 3.0 * ($dPeriod - 1.0) * ($dPeriod - 1.0) / (($dPeriod - 2.0) * ($dPeriod - 3.0));
        $invPeriod = 1.0 / $dPeriod;

        $reseedPeriod = 32 * $optInTimePeriod;
        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        $shift = $inReal[$trailingIdx];
        $total1 = 0.0;
        $total2 = 0.0;
        $total3 = 0.0;
        $total4 = 0.0;
        for ($j = $trailingIdx; $j < $startIdx; $j += 1) {
            $dev = $inReal[$j] - $shift;
            $dev2 = $dev * $dev;
            $total1 += $dev;
            $total2 += $dev2;
            $total3 += $dev2 * $dev;
            $total4 += $dev2 * $dev2;
        }
        $i = $startIdx;
        $outIdx = 0;
        $barsSinceReseed = $reseedPeriod;
        $peak2 = $total2;
        $peak4 = $total4;
        do {
            $dev = $inReal[$i] - $shift;
            $dev2 = $dev * $dev;
            $total1 += $dev;
            $total2 += $dev2;
            $total3 += $dev2 * $dev;
            $total4 += $dev2 * $dev2;
            if ($total2 > $peak2) {
                $peak2 = $total2;
            }
            if ($total4 > $peak4) {
                $peak4 = $total4;
            }
            $residue = $total1 * $invPeriod;
            $residueSq = $residue * $residue;
            $moment2 = $total2 - $dPeriod * $residueSq;
            $moment4 = static::fma(6.0 * $residueSq, $total2, $total4 - 4.0 * $residue * $total3) - 3.0 * $dPeriod * $residueSq * $residueSq;

            $barsSinceReseed -= 1;
            if ($moment2 < 0.01 * $peak2 || $moment4 < 0.01 * $peak4 || $barsSinceReseed <= 0) {
                $barsSinceReseed = $reseedPeriod;
                $windowStart = $i - $nbInitialElementNeeded;
                $tempReal = 0.0;
                for ($j = $windowStart; $j <= $i; $j += 1) {
                    $tempReal += $inReal[$j];
                }
                $shift = $tempReal * $invPeriod;
                $total1 = 0.0;
                $total2 = 0.0;
                $total3 = 0.0;
                $total4 = 0.0;
                for ($j = $windowStart; $j <= $i; $j += 1) {
                    $dev = $inReal[$j] - $shift;
                    $dev2 = $dev * $dev;
                    $total1 += $dev;
                    $total2 += $dev2;
                    $total3 += $dev2 * $dev;
                    $total4 += $dev2 * $dev2;
                }
                $residue = $total1 * $invPeriod;
                $residueSq = $residue * $residue;
                $moment2 = $total2 - $dPeriod * $residueSq;
                $moment4 = static::fma(6.0 * $residueSq, $total2, $total4 - 4.0 * $residue * $total3) - 3.0 * $dPeriod * $residueSq * $residueSq;

                if ($moment2 < 0.01 * $total2 || $moment4 < 0.01 * $total4) {
                    $shift += $residue;
                    $total1 = 0.0;
                    $total2 = 0.0;
                    $total3 = 0.0;
                    $total4 = 0.0;
                    for ($j = $windowStart; $j <= $i; $j += 1) {
                        $dev = $inReal[$j] - $shift;
                        $dev2 = $dev * $dev;
                        $total1 += $dev;
                        $total2 += $dev2;
                        $total3 += $dev2 * $dev;
                        $total4 += $dev2 * $dev2;
                    }
                    $residue = $total1 * $invPeriod;
                    $residueSq = $residue * $residue;
                    $moment2 = $total2 - $dPeriod * $residueSq;
                    $moment4 = static::fma(6.0 * $residueSq, $total2, $total4 - 4.0 * $residue * $total3) - 3.0 * $dPeriod * $residueSq * $residueSq;
                }
                $peak2 = $total2;
                $peak4 = $total4;
            }

            $sampleVar = $moment2 / ($dPeriod - 1.0);
            $varSquared = $sampleVar * $sampleVar;
            $kurt = $coefA * ($moment4 / $varSquared) - $coefB;

            $dev = $inReal[$trailingIdx] - $shift;
            $dev2 = $dev * $dev;
            $total1 -= $dev;
            $total2 -= $dev2;
            $total3 -= $dev2 * $dev;
            $total4 -= $dev2 * $dev2;
            $trailingIdx += 1;
            $outReal[$outIdx++] = $kurt;
            $i += 1;
        } while ($i <= $endIdx);
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Linear Regression (TA-Lib LINEARREG).
     */
    public static function linearReg(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $lookbackTotal = CTrader_Module_Lookback::linearRegLookback($optInTimePeriod);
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
            $tempValue1 = $inReal[$today - $i];
            $SumY += $tempValue1;
            $SumXY += (float) $i * $tempValue1;
            $sumAbs += abs($tempValue1);
        }
        $m = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
        $b = ($SumY - $m * $SumX) / (float) $optInTimePeriod;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $trailingValue = $inReal[$trailingIdx];
        $trailingIdx += 1;
        $outReal[$outIdx++] = static::fma($m, (float) ($optInTimePeriod - 1), $b);
        $today += 1;
        while ($today <= $endIdx) {
            $weightedTrailing = (float) $optInTimePeriod * $trailingValue;
            $SumXY = $SumXY + $SumY - $weightedTrailing;
            $SumY = $SumY - $trailingValue + $inReal[$today];
            $sumAbs = $sumAbs - abs($trailingValue) + abs($inReal[$today]);
            $barsSinceReseed -= 1;
            if ($barsSinceReseed <= 0 || abs($weightedTrailing) > 100.0 * $sumAbs) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $today - $lookbackTotal;
                $SumY = 0;
                $SumXY = 0;
                $sumAbs = 0;
                $tempValue2 = (float) $lookbackTotal;
                for ($j = $windowStart; $j <= $today; $j += 1) {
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
            $outReal[$outIdx++] = static::fma($m, (float) ($optInTimePeriod - 1), $b);
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Linear Regression Angle (TA-Lib LINEARREG_ANGLE).
     */
    public static function linearRegAngle(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $lookbackTotal = CTrader_Module_Lookback::linearRegAngleLookback($optInTimePeriod);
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
            $tempValue1 = $inReal[$today - $i];
            $SumY += $tempValue1;
            $SumXY += (float) $i * $tempValue1;
            $sumAbs += abs($tempValue1);
        }
        $m = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $trailingValue = $inReal[$trailingIdx];
        $trailingIdx += 1;
        $outReal[$outIdx++] = atan($m) * (180.0 / 3.141592653589793);
        $today += 1;
        while ($today <= $endIdx) {
            $weightedTrailing = (float) $optInTimePeriod * $trailingValue;
            $SumXY = $SumXY + $SumY - $weightedTrailing;
            $SumY = $SumY - $trailingValue + $inReal[$today];
            $sumAbs = $sumAbs - abs($trailingValue) + abs($inReal[$today]);
            $barsSinceReseed -= 1;
            if ($barsSinceReseed <= 0 || abs($weightedTrailing) > 100.0 * $sumAbs) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $today - $lookbackTotal;
                $SumY = 0;
                $SumXY = 0;
                $sumAbs = 0;
                $tempValue2 = (float) $lookbackTotal;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempValue1 = $inReal[$j];
                    $SumY += $tempValue1;
                    $SumXY += $tempValue2 * $tempValue1;
                    $sumAbs += abs($tempValue1);
                    $tempValue2 -= 1.0;
                }
            }
            $m = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
            $trailingValue = $inReal[$trailingIdx];
            $trailingIdx += 1;
            $outReal[$outIdx++] = atan($m) * (180.0 / 3.141592653589793);
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Linear Regression Intercept (TA-Lib LINEARREG_INTERCEPT).
     */
    public static function linearRegIntercept(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $lookbackTotal = CTrader_Module_Lookback::linearRegInterceptLookback($optInTimePeriod);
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
            $tempValue1 = $inReal[$today - $i];
            $SumY += $tempValue1;
            $SumXY += (float) $i * $tempValue1;
            $sumAbs += abs($tempValue1);
        }
        $m = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $trailingValue = $inReal[$trailingIdx];
        $trailingIdx += 1;
        $outReal[$outIdx++] = ($SumY - $m * $SumX) / (float) $optInTimePeriod;
        $today += 1;
        while ($today <= $endIdx) {
            $weightedTrailing = (float) $optInTimePeriod * $trailingValue;
            $SumXY = $SumXY + $SumY - $weightedTrailing;
            $SumY = $SumY - $trailingValue + $inReal[$today];
            $sumAbs = $sumAbs - abs($trailingValue) + abs($inReal[$today]);
            $barsSinceReseed -= 1;
            if ($barsSinceReseed <= 0 || abs($weightedTrailing) > 100.0 * $sumAbs) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $today - $lookbackTotal;
                $SumY = 0;
                $SumXY = 0;
                $sumAbs = 0;
                $tempValue2 = (float) $lookbackTotal;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempValue1 = $inReal[$j];
                    $SumY += $tempValue1;
                    $SumXY += $tempValue2 * $tempValue1;
                    $sumAbs += abs($tempValue1);
                    $tempValue2 -= 1.0;
                }
            }
            $m = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
            $trailingValue = $inReal[$trailingIdx];
            $trailingIdx += 1;
            $outReal[$outIdx++] = ($SumY - $m * $SumX) / (float) $optInTimePeriod;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Linear Regression Slope (TA-Lib LINEARREG_SLOPE).
     */
    public static function linearRegSlope(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $lookbackTotal = CTrader_Module_Lookback::linearRegSlopeLookback($optInTimePeriod);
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
            $tempValue1 = $inReal[$today - $i];
            $SumY += $tempValue1;
            $SumXY += (float) $i * $tempValue1;
            $sumAbs += abs($tempValue1);
        }
        $barsSinceReseed = 32 * $optInTimePeriod;
        $trailingValue = $inReal[$trailingIdx];
        $trailingIdx += 1;
        $outReal[$outIdx++] = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
        $today += 1;
        while ($today <= $endIdx) {
            $weightedTrailing = (float) $optInTimePeriod * $trailingValue;
            $SumXY = $SumXY + $SumY - $weightedTrailing;
            $SumY = $SumY - $trailingValue + $inReal[$today];
            $sumAbs = $sumAbs - abs($trailingValue) + abs($inReal[$today]);
            $barsSinceReseed -= 1;
            if ($barsSinceReseed <= 0 || abs($weightedTrailing) > 100.0 * $sumAbs) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $today - $lookbackTotal;
                $SumY = 0;
                $SumXY = 0;
                $sumAbs = 0;
                $tempValue2 = (float) $lookbackTotal;
                for ($j = $windowStart; $j <= $today; $j += 1) {
                    $tempValue1 = $inReal[$j];
                    $SumY += $tempValue1;
                    $SumXY += $tempValue2 * $tempValue1;
                    $sumAbs += abs($tempValue1);
                    $tempValue2 -= 1.0;
                }
            }
            $trailingValue = $inReal[$trailingIdx];
            $trailingIdx += 1;
            $outReal[$outIdx++] = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Rolling Median (TA-Lib MEDIAN).
     */
    public static function median(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $local_ring = [];
        $ring = [];

        $local_sorted = [];
        $sorted = [];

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
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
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
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $ring = [];

        }
        else {
            $ring = [];
        }
        $maxIdx_ring = ($optInTimePeriod - 1);
        $ring_Idx = 0;
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 30) {
            $sorted = [];

        }
        else {
            $sorted = [];
        }

        $sorted[$lookbackTotal] = 0.0;

        $lowerIdx = intdiv(($optInTimePeriod - 1), 2);
        $upperIdx = intdiv($optInTimePeriod, 2);
        $nbSorted = 0;
        $i = $startIdx - $lookbackTotal;
        while ($i < $startIdx) {
            $newValue = $inReal[$i];
            if ($lookbackTotal < 128) {
                $j = $nbSorted;
                while ($j > 0 && $sorted[$j - 1] > $newValue) {
                    $sorted[$j] = $sorted[$j - 1];
                    $j -= 1;
                }
            } else {
                $lo = 0;
                $hi = $nbSorted;
                while ($lo < $hi) {
                    $mid = intdiv(($lo + $hi), 2);
                    if ($sorted[$mid] <= $newValue) {
                        $lo = $mid + 1;
                    } else {
                        $hi = $mid;
                    }
                }
                $j = $nbSorted;
                while ($j > $lo) {
                    $sorted[$j] = $sorted[$j - 1];
                    $j -= 1;
                }
            }
            $sorted[$j] = $newValue;
            $nbSorted += 1;
            $ring[$ring_Idx] = $newValue;
            $i += 1;
            $ring_Idx++;
            if ($ring_Idx > $maxIdx_ring) {
            $ring_Idx = 0;
            }
        }
        $outIdx = 0;
        do {
            $newValue = $inReal[$i];

            if ($lookbackTotal < 128) {
                $pos = 0;
                while ($pos < $lookbackTotal && $sorted[$pos] <= $newValue) {
                    $pos += 1;
                }
            } else {
                $lo = 0;
                $hi = $lookbackTotal;
                while ($lo < $hi) {
                    $mid = intdiv(($lo + $hi), 2);
                    if ($sorted[$mid] <= $newValue) {
                        $lo = $mid + 1;
                    } else {
                        $hi = $mid;
                    }
                }
                $pos = $lo;
            }
            if ($lowerIdx < $pos) {
                $lower = $sorted[$lowerIdx];
            } elseif ($lowerIdx == $pos) {
                $lower = $newValue;
            } else {
                $lower = $sorted[$lowerIdx - 1];
            }
            if ($upperIdx < $pos) {
                $upper = $sorted[$upperIdx];
            } elseif ($upperIdx == $pos) {
                $upper = $newValue;
            } else {
                $upper = $sorted[$upperIdx - 1];
            }

            if ($lowerIdx == $upperIdx) {
                $result = $lower;
            } else {
                $result = ($lower + $upper) / 2.0;
            }
            $outReal[$outIdx] = $result;
            $outIdx += 1;
            $ring[$ring_Idx] = $newValue;
            $ring_Idx++;
            if ($ring_Idx > $maxIdx_ring) {
            $ring_Idx = 0;
            }
            $oldValue = $ring[$ring_Idx];

            if ($lookbackTotal < 128) {
                $j = 0;
                while ($j < $lookbackTotal && $sorted[$j] < $oldValue) {
                    $j += 1;
                }
            } else {
                $lo = 0;
                $hi = $lookbackTotal;
                while ($lo < $hi) {
                    $mid = intdiv(($lo + $hi), 2);
                    if ($sorted[$mid] < $oldValue) {
                        $lo = $mid + 1;
                    } else {
                        $hi = $mid;
                    }
                }
                $j = $lo;
            }

            if ($j < $pos) {
                while ($j < $pos - 1) {
                    $sorted[$j] = $sorted[$j + 1];
                    $j += 1;
                }
                $sorted[$pos - 1] = $newValue;
            } else {
                while ($j > $pos) {
                    $sorted[$j] = $sorted[$j - 1];
                    $j -= 1;
                }
                $sorted[$pos] = $newValue;
            }
            $i += 1;
        } while ($i <= $endIdx);
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;
        if ($ring != []) {
        $ring = [];
        }
        if ($sorted != []) {
        $sorted = [];
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Percentile (nearest rank) (TA-Lib PERCENTILE).
     */
    public static function percentile(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInPercentile, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        $oldValue = 0.0;

        $b = 0;

        $local_ring = [];
        $ring = [];

        $local_sorted = [];
        $sorted = [];

        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 100;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInPercentile == (-4e+37)) {
            $optInPercentile = 50;
        }
        elseif (!($optInPercentile >= 0e0 && $optInPercentile <= 1e2)) {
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
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 100) {
            $ring = [];

        }
        else {
            $ring = [];
        }
        $maxIdx_ring = ($optInTimePeriod - 1);
        $ring_Idx = 0;
        if ($optInTimePeriod < 1) {
        return CTrader_ReturnCode::INTERNAL_ERROR;
        }
        if ((int) $optInTimePeriod > 100) {
            $sorted = [];

        }
        else {
            $sorted = [];
        }

        $sorted[$lookbackTotal] = 0.0;

        $rank = (int) ceil($optInPercentile * (float) $optInTimePeriod / 100.0);
        if ($rank < 1) {
            $rank = 1;
        }
        if ($rank > $optInTimePeriod) {
            $rank = $optInTimePeriod;
        }
        $hiRank = $rank - 1;
        $loRank = ($hiRank > 0) ? $hiRank - 1 : 0;

        $i = $startIdx - $lookbackTotal;
        if ($lookbackTotal < 100) {
            $nbSorted = 0;
            while ($i < $startIdx) {
                $newValue = $inReal[$i];
                $j = $nbSorted;
                while ($j > 0 && $sorted[$j - 1] > $newValue) {
                    $sorted[$j] = $sorted[$j - 1];
                    $j -= 1;
                }
                $sorted[$j] = $newValue;
                $nbSorted += 1;
                $ring[$ring_Idx] = $newValue;
                $i += 1;
                $ring_Idx++;
                if ($ring_Idx > $maxIdx_ring) {
                $ring_Idx = 0;
                }
            }
        } else {

            $sorted[0] = $inReal[$i];
            $j = 1;
            while ($j < $lookbackTotal && $inReal[$i + $j - 1] <= $inReal[$i + $j]) {
                $sorted[$j] = $inReal[$i + $j];
                $j += 1;
            }
            if ($j < $lookbackTotal) {
                $s = 0;
                while ($s < $lookbackTotal) {
                    $e = $s + 16;
                    if ($e > $lookbackTotal) {
                        $e = $lookbackTotal;
                    }
                    $t = $s;
                    while ($t < $e) {
                        $newValue = $inReal[$i + $t];
                        $j = $t;
                        while ($j > $s && $sorted[$j - 1] > $newValue) {
                            $sorted[$j] = $sorted[$j - 1];
                            $j -= 1;
                        }
                        $sorted[$j] = $newValue;
                        $t += 1;
                    }
                    $s = $e;
                }
                $w = 16;
                while ($w < $lookbackTotal) {
                    $lo = 0;
                    while ($lo < $lookbackTotal) {
                        $mid = $lo + $w;
                        if ($mid > $lookbackTotal) {
                            $mid = $lookbackTotal;
                        }
                        $hi = $mid + $w;
                        if ($hi > $lookbackTotal) {
                            $hi = $lookbackTotal;
                        }
                        $a = $lo;
                        $b = $mid;
                        $t = $lo;
                        if ($mid < $hi && $sorted[$mid - 1] > $sorted[$mid]) {
                            while ($a < $mid && $b < $hi) {
                                if ($sorted[$b] < $sorted[$a]) {
                                    $ring[$t] = $sorted[$b];
                                    $b += 1;
                                } else {
                                    $ring[$t] = $sorted[$a];
                                    $a += 1;
                                }
                                $t += 1;
                            }
                        } while ($a < $mid) {
                            $ring[$t] = $sorted[$a];
                            $a += 1;
                            $t += 1;
                        } while ($b < $hi) {
                            $ring[$t] = $sorted[$b];
                            $b += 1;
                            $t += 1;
                        }
                        $lo = $hi;
                    }
                    $w += $w;
                    if ($w < $lookbackTotal) {
                        $lo = 0;
                        while ($lo < $lookbackTotal) {
                            $mid = $lo + $w;
                            if ($mid > $lookbackTotal) {
                                $mid = $lookbackTotal;
                            }
                            $hi = $mid + $w;
                            if ($hi > $lookbackTotal) {
                                $hi = $lookbackTotal;
                            }
                            $a = $lo;
                            $b = $mid;
                            $t = $lo;
                            if ($mid < $hi && $ring[$mid - 1] > $ring[$mid]) {
                                while ($a < $mid && $b < $hi) {
                                    if ($ring[$b] < $ring[$a]) {
                                        $sorted[$t] = $ring[$b];
                                        $b += 1;
                                    } else {
                                        $sorted[$t] = $ring[$a];
                                        $a += 1;
                                    }
                                    $t += 1;
                                }
                            } while ($a < $mid) {
                                $sorted[$t] = $ring[$a];
                                $a += 1;
                                $t += 1;
                            } while ($b < $hi) {
                                $sorted[$t] = $ring[$b];
                                $b += 1;
                                $t += 1;
                            }
                            $lo = $hi;
                        }
                        $w += $w;
                    } else {
                        $t = 0;
                        while ($t < $lookbackTotal) {
                            $sorted[$t] = $ring[$t];
                            $t += 1;
                        }
                    }
                }
            }
            $t = 0;
            while ($t < $lookbackTotal) {
                $ring[$t] = $inReal[$i + $t];
                $t += 1;
            }
            $ring_Idx = $lookbackTotal;
            $i = $startIdx;
        }

        $tail = $lookbackTotal - $lookbackTotal % 2;
        $lim = ($lookbackTotal > 13) ? $lookbackTotal - 2 : 11;
        $run = -1;
        $dPrev = 0;
        $trend = 0;
        $last = $inReal[$startIdx - 1];
        $layout = ($lookbackTotal >= 2048) ? 1 : 0;
        $head = 0;
        $runLen = 0;
        $saving = 0;
        $pendNew = $sorted[0];
        $pendOld = $pendNew;
        $pendDel = 0;
        $pendPos = 1;
        $hiV = ($rank <= $lookbackTotal) ? $sorted[$hiRank] : 0.0;
        $loV = ($rank > 1) ? $sorted[$loRank] : 0.0;

        $outIdx = 0;
        do {
            $newValue = $inReal[$i];

            $result = $newValue;
            if ($rank <= $lookbackTotal) {
                $result = ($result < $hiV) ? $result : $hiV;
            }
            if ($rank > 1) {
                $result = ($result < $loV) ? $loV : $result;
            }
            $outReal[$outIdx] = $result;
            $outIdx += 1;
            $ring[$ring_Idx] = $newValue;
            $ring_Idx++;
            if ($ring_Idx > $maxIdx_ring) {
            $ring_Idx = 0;
            }
            $oldValue = $ring[$ring_Idx];
            if ($lookbackTotal < 32) {
                if ($lookbackTotal == 1) {
                    $sorted[0] = $newValue;
                    $hiV = $newValue;
                    $loV = $newValue;
                } else {

                    $dnStep = ($newValue < $last) ? 1 : 0;
                    $same = ($dnStep == $dPrev) ? 1 : 0;
                    $run = ($run + 1) * $same;
                    $dPrev = $dnStep;
                    $last = $newValue;
                    if ($run >= $lim) {

                        $run = $lim;
                        if ($dnStep == 0) {
                            $trend = 1;
                            $jh = $ring_Idx + $rank;
                            if ($jh >= $optInTimePeriod) {
                                $jh -= $optInTimePeriod;
                            }
                            $jl = ($jh == 0) ? $lookbackTotal : $jh - 1;
                        } else {
                            $trend = 2;
                            $jh = $ring_Idx + ($optInTimePeriod - $rank);
                            if ($jh >= $optInTimePeriod) {
                                $jh -= $optInTimePeriod;
                            }
                            $jl = ($jh == $lookbackTotal) ? 0 : $jh + 1;
                        }
                        if ($rank <= $lookbackTotal) {
                            $hiV = $ring[$jh];
                        }
                        if ($rank > 1) {
                            $loV = $ring[$jl];
                        }
                    } else {
                        if ($trend != 0) {
                            if ($trend == 1) {
                                $j = $ring_Idx;
                                $k = 0;
                                while ($k < $lookbackTotal) {
                                    $sorted[$k] = $ring[$j];
                                    $j = ($j == $lookbackTotal) ? 0 : $j + 1;
                                    $k += 1;
                                }
                            } else {
                                $j = $ring_Idx + $lookbackTotal - 1;
                                if ($j >= $optInTimePeriod) {
                                    $j -= $optInTimePeriod;
                                }
                                $k = 0;
                                while ($k < $lookbackTotal) {
                                    $sorted[$k] = $ring[$j];
                                    $j = ($j == 0) ? $lookbackTotal : $j - 1;
                                    $k += 1;
                                }
                            }
                            $trend = 0;
                        }

                        $sorted[$lookbackTotal] = $newValue;
                        $cur = $sorted[0];
                        $prv = ($newValue < $cur) ? $newValue : $cur;
                        $k = 0;
                        do {
                            $nxt = $sorted[$k + 1];
                            $nx2 = $sorted[$k + 2];
                            $ins = ($cur < $oldValue) ? $cur : $nxt;
                            $in2 = ($nxt < $oldValue) ? $nxt : $nx2;
                            $res = ($newValue < $ins) ? $newValue : $ins;
                            $sorted[$k] = ($prv > $res) ? $prv : $res;
                            $res = ($newValue < $in2) ? $newValue : $in2;
                            $sorted[$k + 1] = ($ins > $res) ? $ins : $res;
                            $prv = $in2;
                            $cur = $nx2;
                            $k += 2;
                        } while ($k < $tail);
                        $sorted[$tail] = ($prv > $newValue) ? $prv : $newValue;
                        if ($rank <= $lookbackTotal) {
                            $hiV = $sorted[$hiRank];
                        }
                        if ($rank > 1) {
                            $loV = $sorted[$loRank];
                        }
                    }
                }
            } else {
                if ($layout != 0) {
                    if ($layout == 2) {
                        if ($pendDel < $pendPos) {
                            for ($k = $pendDel; $k < $pendPos - 1; $k += 1) {
                                $sorted[$k] = $sorted[$k + 1];
                            }
                            $sorted[$pendPos - 1] = $pendNew;
                        } else {
                            for ($k = $pendDel; $k > $pendPos; $k -= 1) {
                                $sorted[$k] = $sorted[$k - 1];
                            }
                            $sorted[$pendPos] = $pendNew;
                        }
                        $layout = 1;
                    }
                    $freeSlot = ($head == 0) ? $lookbackTotal : $head - 1;
                    $maxSlot = ($freeSlot == 0) ? $lookbackTotal : $freeSlot - 1;
                    $nextSlot = ($maxSlot == 0) ? $lookbackTotal : $maxSlot - 1;

                    if ($newValue >= $sorted[$maxSlot] && $oldValue <= $sorted[$head]) {
                        $sorted[$freeSlot] = $newValue;
                        $head = ($head == $lookbackTotal) ? 0 : $head + 1;
                    } elseif ($newValue < $sorted[$head] && $oldValue > $sorted[$nextSlot]) {
                        $sorted[$freeSlot] = $newValue;
                        $head = $freeSlot;
                    } elseif ($saving > 0 || $lookbackTotal >= 2048) {

                        $bp = $freeSlot;
                        $bq = $bp;
                        $len = $optInTimePeriod;
                        while ($len > 2) {
                            $half = intdiv(($len + 3), 4);
                            $o3 = $len - $half;
                            $o2 = $half + $half;
                            $q1 = ($bp < $optInTimePeriod - $half) ? $bp + $half : $bp + $half - $optInTimePeriod;
                            $q2 = ($bp < $optInTimePeriod - $o2) ? $bp + $o2 : $bp + $o2 - $optInTimePeriod;
                            $q3 = ($bp < $optInTimePeriod - $o3) ? $bp + $o3 : $bp + $o3 - $optInTimePeriod;
                            $p1 = ($bq < $optInTimePeriod - $half) ? $bq + $half : $bq + $half - $optInTimePeriod;
                            $p2 = ($bq < $optInTimePeriod - $o2) ? $bq + $o2 : $bq + $o2 - $optInTimePeriod;
                            $p3 = ($bq < $optInTimePeriod - $o3) ? $bq + $o3 : $bq + $o3 - $optInTimePeriod;
                            $bp = ($sorted[$q1] <= $newValue) ? $q1 : $bp;
                            $bp = ($sorted[$q2] <= $newValue) ? $q2 : $bp;
                            $bp = ($sorted[$q3] <= $newValue) ? $q3 : $bp;
                            $bq = ($sorted[$p1] < $oldValue) ? $p1 : $bq;
                            $bq = ($sorted[$p2] < $oldValue) ? $p2 : $bq;
                            $bq = ($sorted[$p3] < $oldValue) ? $p3 : $bq;
                            $len = $half;
                        }
                        if ($len > 1) {
                            $sP = ($bp < $lookbackTotal) ? $bp + 1 : 0;
                            $sQ = ($bq < $lookbackTotal) ? $bq + 1 : 0;
                            $bp = ($sorted[$sP] <= $newValue) ? $sP : $bp;
                            $bq = ($sorted[$sQ] < $oldValue) ? $sQ : $bq;
                        }
                        $pos = ($bp >= $freeSlot) ? $bp - $freeSlot : $bp + $optInTimePeriod - $freeSlot;
                        $del = ($bq >= $freeSlot) ? $bq - $freeSlot : $bq + $optInTimePeriod - $freeSlot;
                        $gain = ($del < $pos) ? $pos - 1 - $del : $del - $pos;
                        $seg = $lookbackTotal + intdiv($lookbackTotal, 4) * 3;
                        $saving = ($saving + $gain + $gain > $seg) ? $saving + $gain + $gain - $seg : 0;
                        $saving = ($saving < $lookbackTotal * 16) ? $saving : $lookbackTotal * 16;

                        $slot = $head + $del;
                        if ($slot >= $optInTimePeriod) {
                            $slot -= $optInTimePeriod;
                        }
                        if ($del < $pos) {
                            $cnt = $pos - 1 - $del;
                            $dn = 1;
                        } else {
                            $cnt = $del - $pos;
                            $dn = 0;
                        }
                        if ($cnt + $cnt > $lookbackTotal) {
                            $cnt = $lookbackTotal - $cnt;
                            $dn = 1 - $dn;
                            if ($dn == 1) {
                                $head = $freeSlot;
                            } else {
                                $head = ($head == $lookbackTotal) ? 0 : $head + 1;
                            }
                        }
                        if ($dn == 1) {
                            $room = $lookbackTotal - $slot;
                            if ($cnt <= $room) {
                                $e = $slot + $cnt;
                                for ($k = $slot; $k < $e; $k += 1) {
                                    $sorted[$k] = $sorted[$k + 1];
                                }
                                $slot = $e;
                            } else {
                                for ($k = $slot; $k < $lookbackTotal; $k += 1) {
                                    $sorted[$k] = $sorted[$k + 1];
                                }
                                $sorted[$lookbackTotal] = $sorted[0];
                                $e = $cnt - $room - 1;
                                for ($k = 0; $k < $e; $k += 1) {
                                    $sorted[$k] = $sorted[$k + 1];
                                }
                                $slot = $e;
                            }
                        } elseif ($cnt <= $slot) {
                            $e = $slot - $cnt;
                            for ($k = $slot; $k > $e; $k -= 1) {
                                $sorted[$k] = $sorted[$k - 1];
                            }
                            $slot = $e;
                        } else {
                            for ($k = $slot; $k > 0; $k -= 1) {
                                $sorted[$k] = $sorted[$k - 1];
                            }
                            $sorted[0] = $sorted[$lookbackTotal];
                            $e = $lookbackTotal - ($cnt - $slot - 1);
                            for ($k = $lookbackTotal; $k > $e; $k -= 1) {
                                $sorted[$k] = $sorted[$k - 1];
                            }
                            $slot = $e;
                        }
                        $sorted[$slot] = $newValue;
                    } else {

                        if ($head != 0) {
                            $k = 0;
                            $e = $head - 1;
                            while ($k < $e) {
                                $held = $sorted[$k];
                                $sorted[$k] = $sorted[$e];
                                $sorted[$e] = $held;
                                $k += 1;
                                $e -= 1;
                            }
                            $k = $head;
                            $e = $lookbackTotal;
                            while ($k < $e) {
                                $held = $sorted[$k];
                                $sorted[$k] = $sorted[$e];
                                $sorted[$e] = $held;
                                $k += 1;
                                $e -= 1;
                            }
                            $k = 0;
                            $e = $lookbackTotal;
                            while ($k < $e) {
                                $held = $sorted[$k];
                                $sorted[$k] = $sorted[$e];
                                $sorted[$e] = $held;
                                $k += 1;
                                $e -= 1;
                            }
                            $head = 0;
                        }
                        $pendNew = $sorted[0];
                        $pendOld = $pendNew;
                        $pendDel = 0;
                        $pendPos = 1;
                        $sorted[$lookbackTotal] = $pendNew;
                        $layout = 0;
                        $runLen = 0;
                    }
                }
                if ($layout == 0) {

                    $pos = 0;
                    $del = 0;
                    $len = $optInTimePeriod;
                    while ($len > 2) {
                        $half = intdiv(($len + 3), 4);
                        $o3 = $len - $half;
                        $o2 = $half + $half;
                        $t1 = $pos + $half;
                        $t2 = $pos + $o2;
                        $t3 = $pos + $o3;
                        $u1 = $del + $half;
                        $u2 = $del + $o2;
                        $u3 = $del + $o3;
                        $pos = ($sorted[$t1 - 1] <= $newValue) ? $t1 : $pos;
                        $pos = ($sorted[$t2 - 1] <= $newValue) ? $t2 : $pos;
                        $pos = ($sorted[$t3 - 1] <= $newValue) ? $t3 : $pos;
                        $del = ($sorted[$u1 - 1] < $oldValue) ? $u1 : $del;
                        $del = ($sorted[$u2 - 1] < $oldValue) ? $u2 : $del;
                        $del = ($sorted[$u3 - 1] < $oldValue) ? $u3 : $del;
                        $len = $half;
                    }

                    if ($len > 1) {
                        $pos += ($sorted[$pos] <= $newValue) ? 1 : 0;
                        $del += ($sorted[$del] < $oldValue) ? 1 : 0;
                    }
                    $pos += ($pendNew <= $newValue) ? 1 : 0;
                    $del += ($pendNew < $oldValue) ? 1 : 0;
                    $dp = ($pendOld <= $newValue) ? 1 : 0;
                    $dq = ($pendOld < $oldValue) ? 1 : 0;

                    $pos = ($pos > $dp) ? $pos - $dp : 0;
                    $del = ($del > $dq) ? $del - $dq : 0;
                    $pos = ($pos < $lookbackTotal) ? $pos : $lookbackTotal;
                    $del = ($del < $lookbackTotal) ? $del : $lookbackTotal;
                    if ($pendDel < $pendPos) {
                        for ($k = $pendDel; $k < $pendPos - 1; $k += 1) {
                            $sorted[$k] = $sorted[$k + 1];
                        }
                        $sorted[$pendPos - 1] = $pendNew;
                    } else {
                        for ($k = $pendDel; $k > $pendPos; $k -= 1) {
                            $sorted[$k] = $sorted[$k - 1];
                        }
                        $sorted[$pendPos] = $pendNew;
                    }
                    $sorted[$lookbackTotal] = $newValue;
                    $pendPos = $pos;
                    $pendDel = $del;
                    $pendNew = $newValue;
                    $pendOld = $oldValue;

                    $runLen = ($pos == $del + $lookbackTotal || $del == $pos + $lookbackTotal - 1) ? $runLen + 1 : 0;
                    if ($lookbackTotal >= 300) {
                        $gain = ($del < $pos) ? $pos - 1 - $del : $del - $pos;
                        $seg = $lookbackTotal + intdiv($lookbackTotal, 4) * 3;
                        $saving = ($saving + $gain + $gain > $seg) ? $saving + $gain + $gain - $seg : 0;
                    }
                    if ($runLen >= 4 || $saving > $lookbackTotal * 8) {
                        $layout = 2;
                    }
                }
                if ($layout != 1) {
                    $pp = ($pendDel < $pendPos) ? $pendPos - 1 : $pendPos;
                    $hiSlot = ($hiRank > $pp) ? $hiRank - 1 : $hiRank;
                    $hiSlot += ($hiSlot >= $pendDel) ? 1 : 0;
                    $hiSlot = ($hiRank == $pp) ? $lookbackTotal : $hiSlot;
                    $loSlot = ($loRank > $pp) ? $loRank - 1 : $loRank;
                    $loSlot += ($loSlot >= $pendDel) ? 1 : 0;
                    $loSlot = ($loRank == $pp) ? $lookbackTotal : $loSlot;
                } else {
                    $hiSlot = $head + $hiRank;
                    if ($hiSlot >= $optInTimePeriod) {
                        $hiSlot -= $optInTimePeriod;
                    }
                    $loSlot = ($hiSlot == 0) ? $lookbackTotal : $hiSlot - 1;
                }
                if ($rank <= $lookbackTotal) {
                    $hiV = $sorted[$hiSlot];
                }
                if ($rank > 1) {
                    $loV = $sorted[$loSlot];
                }
            }
            $i += 1;
        } while ($i <= $endIdx);
        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;
        if ($ring != []) {
        $ring = [];
        }
        if ($sorted != []) {
        $sorted = [];
        }

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Percent Rank (TA-Lib PERCENTRANK).
     */
    public static function percentRank(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
        if (($startIdx < 0) || ($startIdx > 100000000)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_START_INDEX;
        }
        if (($endIdx < 0) || ($endIdx > 100000000) || ($endIdx < $startIdx)) {
            return CTrader_ReturnCode::OUT_OF_RANGE_END_INDEX;
        }

        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 100;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }

        $outBegIdx = 0;
        $outNBElement = 0;
        $lookbackTotal = CTrader_Module_Lookback::percentRankLookback($optInTimePeriod);
        if ($startIdx < $lookbackTotal) {
            $startIdx = $lookbackTotal;
        }

        if ($startIdx > $endIdx) {
            return CTrader_ReturnCode::SUCCESS;
        }
        $outIdx = 0;
        $today = $startIdx;
        while ($today <= $endIdx) {
            $current = $inReal[$today];
            $count = 0;
            for ($i = $optInTimePeriod; $i >= 1; $i -= 1) {
                if ($inReal[$today - $i] < $current) {
                    $count += 1;
                }
            }

            $outReal[$outIdx] = (float) $count / (float) $optInTimePeriod * 100.0;
            $outIdx += 1;
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Time Series Forecast (TA-Lib TSF).
     */
    public static function tsf(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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

        $lookbackTotal = CTrader_Module_Lookback::tsfLookback($optInTimePeriod);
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
            $tempValue1 = $inReal[$today - $i];
            $SumY += $tempValue1;
            $SumXY += (float) $i * $tempValue1;
            $sumAbs += abs($tempValue1);
        }
        $m = ($optInTimePeriod * $SumXY - $SumX * $SumY) / $Divisor;
        $b = ($SumY - $m * $SumX) / (float) $optInTimePeriod;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $trailingValue = $inReal[$trailingIdx];
        $trailingIdx += 1;
        $outReal[$outIdx++] = static::fma($m, (float) $optInTimePeriod, $b);
        $today += 1;
        while ($today <= $endIdx) {
            $weightedTrailing = (float) $optInTimePeriod * $trailingValue;
            $SumXY = $SumXY + $SumY - $weightedTrailing;
            $SumY = $SumY - $trailingValue + $inReal[$today];
            $sumAbs = $sumAbs - abs($trailingValue) + abs($inReal[$today]);
            $barsSinceReseed -= 1;
            if ($barsSinceReseed <= 0 || abs($weightedTrailing) > 100.0 * $sumAbs) {
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $today - $lookbackTotal;
                $SumY = 0;
                $SumXY = 0;
                $sumAbs = 0;
                $tempValue2 = (float) $lookbackTotal;
                for ($j = $windowStart; $j <= $today; $j += 1) {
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
            $outReal[$outIdx++] = static::fma($m, (float) $optInTimePeriod, $b);
            $today += 1;
        }
        $outBegIdx = $startIdx;
        $outNBElement = $outIdx;

        return CTrader_ReturnCode::SUCCESS;
    }

    /**
     * Variance (TA-Lib VAR).
     */
    public static function variance(int $startIdx, int $endIdx, array $inReal, int $optInTimePeriod, float $optInNbDev, int &$outBegIdx, int &$outNBElement, array &$outReal): int {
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
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return CTrader_ReturnCode::BAD_PARAM;
        }
        if ($optInNbDev == (-4e+37)) {
            $optInNbDev = 1;
        }
        elseif (!($optInNbDev >= (-3e+37) && $optInNbDev <= (3e+37))) {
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
        $invPeriod = 1.0 / (float) $optInTimePeriod;

        $trailingIdx = $startIdx - $nbInitialElementNeeded;
        $shift = $inReal[$trailingIdx];
        $periodTotal1 = 0.0;
        $periodTotal2 = 0.0;
        for ($j = $trailingIdx; $j < $startIdx; $j += 1) {
            $tempReal = $inReal[$j] - $shift;
            $periodTotal1 += $tempReal;
            $tempReal *= $tempReal;
            $periodTotal2 += $tempReal;
        }

        $i = $startIdx;
        $outIdx = 0;
        $barsSinceReseed = 32 * $optInTimePeriod;
        $peakTotal2 = $periodTotal2;
        do {

            $tempReal = $inReal[$i] - $shift;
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
                $barsSinceReseed = 32 * $optInTimePeriod;
                $windowStart = $i - $nbInitialElementNeeded;
                $tempReal = 0.0;
                for ($j = $windowStart; $j <= $i; $j += 1) {
                    $tempReal += $inReal[$j];
                }
                $shift = $tempReal * $invPeriod;
                $periodTotal1 = 0.0;
                $periodTotal2 = 0.0;
                for ($j = $windowStart; $j <= $i; $j += 1) {
                    $tempReal = $inReal[$j] - $shift;
                    $periodTotal1 += $tempReal;
                    $tempReal *= $tempReal;
                    $periodTotal2 += $tempReal;
                }
                $meanValue1 = $periodTotal1 * $invPeriod;
                $variance = $periodTotal2 * $invPeriod - $meanValue1 * $meanValue1;

                if ($variance < 0.000001 * ($periodTotal2 * $invPeriod)) {
                    $shift = $inReal[$i];
                    $periodTotal1 = 0.0;
                    $periodTotal2 = 0.0;
                    for ($j = $windowStart; $j <= $i; $j += 1) {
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
            $outReal[$outIdx++] = $variance;
            $i += 1;
        } while ($i <= $endIdx);

        $outNBElement = $outIdx;
        $outBegIdx = $startIdx;

        return CTrader_ReturnCode::SUCCESS;
    }
    // TA-Lib 0.8.3 port: generated block end
}
