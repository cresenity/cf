<?php

class CTrader_Module_Lookback extends CTrader_ModuleAbstract {
    public static function acosLookback(): int {
        return 0;
    }

    public static function adLookback(): int {
        return 0;
    }

    public static function addLookback(): int {
        return 0;
    }

    public static function adOscLookback(int $optInFastPeriod, int $optInSlowPeriod): int {
        if ((int) $optInFastPeriod == (\PHP_INT_MIN)) {
            $optInFastPeriod = 3;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (\PHP_INT_MIN)) {
            $optInSlowPeriod = 10;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return -1;
        }
        if ($optInFastPeriod < $optInSlowPeriod) {
            $slowestPeriod = $optInSlowPeriod;
        } else {
            $slowestPeriod = $optInFastPeriod;
        }

        return self::emaLookback($slowestPeriod);
    }

    public static function adxLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return (2 * $optInTimePeriod) + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::ADX]) - 1;
    }

    public static function adxrLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInTimePeriod > 1) {
            return $optInTimePeriod + self::adxLookback($optInTimePeriod) - 1;
        } else {
            return 3;
        }
    }

    public static function apoLookback(int $optInFastPeriod, int $optInSlowPeriod, int $optInMAType): int {
        if ($optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = CTrader_Enum_MovingAverageType::EMA;
        }
        if ((int) $optInFastPeriod == (PHP_INT_MIN)) {
            $optInFastPeriod = 12;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (PHP_INT_MIN)) {
            $optInSlowPeriod = 26;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return -1;
        }

        return self::movingAverageLookback(((($optInSlowPeriod) > ($optInFastPeriod)) ? ($optInSlowPeriod) : ($optInFastPeriod)), $optInMAType);
    }

    public static function aroonLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod;
    }

    public static function aroonOscLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod;
    }

    public static function asinLookback(): int {
        return 0;
    }

    public static function atanLookback(): int {
        return 0;
    }

    public static function atrLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::ATR]);
    }

    public static function avgPriceLookback(): int {
        return 0;
    }

    public static function bbandsLookback(int $optInTimePeriod, float $optInNbDevUp, float $optInNbDevDn, int $optInMAType): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 5;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInNbDevUp == (-4e+37)) {
            $optInNbDevUp = 2.000000e+0;
        } elseif (($optInNbDevUp < -3.000000e+37) || ($optInNbDevUp > 3.000000e+37)) {
            return -1;
        }
        if ($optInNbDevDn == (-4e+37)) {
            $optInNbDevDn = 2.000000e+0;
        } elseif (($optInNbDevDn < -3.000000e+37) || ($optInNbDevDn > 3.000000e+37)) {
            return -1;
        }

        return max(self::movingAverageLookback($optInTimePeriod, $optInMAType), self::stdDevLookback($optInTimePeriod, 1.0));
    }

    public static function betaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 5;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod;
    }

    public static function bopLookback(): int {
        return 0;
    }

    public static function cciLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function cdl2CrowsLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod + 2;
    }

    public static function cdl3BlackCrowsLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod + 3;
    }

    public static function cdl3InsideLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 2;
    }

    public static function cdl3LineStrikeLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod + 3;
    }

    public static function cdl3OutsideLookback(): int {
        return 3;
    }

    public static function cdl3StarsInSouthLookback(): int {
        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) > (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) : (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))))) + 2;
    }

    public static function cdl3WhiteSoldiersLookback(): int {
        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)))) > (((((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)))) : (((((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))))) + 2;
    }

    public static function cdlAbandonedBabyLookback(float $optInPenetration): int {
        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 3.000000e-1;
        } elseif (($optInPenetration < 0.000000e+0) || ($optInPenetration > 3.000000e+37)) {
            return -1;
        }

        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) + 2;
    }

    public static function cdlAdvanceBlockLookback(): int {
        return ((((((((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod)))) > (((((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod)))) : (((((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod)))))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((((((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod)))) > (((((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod)))) : (((((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_FAR]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod)))))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 2;
    }

    public static function cdlBeltHoldLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod));
    }

    public static function cdlBreakawayLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod + 4;
    }

    public static function cdlClosingMarubozuLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod));
    }

    public static function cdlConcealBabysWallLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod + 3;
    }

    public static function cdlCounterAttackLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlDarkCloudCoverLookback(float $optInPenetration): int {
        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 5.000000e-1;
        } elseif (($optInPenetration < 0.000000e+0) || ($optInPenetration > 3.000000e+37)) {
            return -1;
        }

        return static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod + 1;
    }

    public static function cdlDojiLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod;
    }

    public static function cdlDojiStarLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlDragonflyDojiLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod));
    }

    public static function cdlEngulfingLookback(): int {
        return 2;
    }

    public static function cdlEveningDojiStarLookback(float $optInPenetration): int {
        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 3.000000e-1;
        } elseif (($optInPenetration < 0.000000e+0) || ($optInPenetration > 3.000000e+37)) {
            return -1;
        }

        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) + 2;
    }

    public static function cdlEveningStarLookback(float $optInPenetration): int {
        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 3.000000e-1;
        } elseif (($optInPenetration < 0.000000e+0) || ($optInPenetration > 3.000000e+37)) {
            return -1;
        }

        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 2;
    }

    public static function cdlGapSideSideWhiteLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod))) + 2;
    }

    public static function cdlGravestoneDojiLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod));
    }

    public static function cdlHammerLookback(): int {
        return ((((((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) + 1;
    }

    public static function cdlHangingManLookback(): int {
        return ((((((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) + 1;
    }

    public static function cdlHaramiLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlHaramiCrossLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlHighWaveLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG]->avgPeriod));
    }

    public static function cdlHikkakeLookback(): int {
        return 5;
    }

    public static function cdlHikkakeModLookback(): int {
        return (((1) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? (1) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) + 5;
    }

    public static function cdlHomingPigeonLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlIdentical3CrowsLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod))) + 2;
    }

    public static function cdlInNeckLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlInvertedHammerLookback(): int {
        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) + 1;
    }

    public static function cdlKickingLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlKickingByLengthLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlLadderBottomLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod + 4;
    }

    public static function cdlLongLeggedDojiLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod));
    }

    public static function cdlLongLineLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod));
    }

    public static function cdlMarubozuLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod));
    }

    public static function cdlMatchingLowLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod + 1;
    }

    public static function cdlMatHoldLookback(float $optInPenetration): int {
        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 5.000000e-1;
        } elseif (($optInPenetration < 0.000000e+0) || ($optInPenetration > 3.000000e+37)) {
            return -1;
        }

        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 4;
    }

    public static function cdlMorningDojiStarLookback(float $optInPenetration): int {
        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 3.000000e-1;
        } elseif (($optInPenetration < 0.000000e+0) || ($optInPenetration > 3.000000e+37)) {
            return -1;
        }

        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) + 2;
    }

    public static function cdlMorningStarLookback(float $optInPenetration): int {
        if ($optInPenetration == (-4e+37)) {
            $optInPenetration = 3.000000e-1;
        } elseif (($optInPenetration < 0.000000e+0) || ($optInPenetration > 3.000000e+37)) {
            return -1;
        }

        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 2;
    }

    public static function cdlOnNeckLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlPiercingLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod + 1;
    }

    public static function cdlRickshawManLookback(): int {
        return ((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod));
    }

    public static function cdlRiseFall3MethodsLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 4;
    }

    public static function cdlSeparatingLinesLookback(): int {
        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod))) + 1;
    }

    public static function cdlShootingStarLookback(): int {
        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_LONG]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) + 1;
    }

    public static function cdlShortLineLookback(): int {
        return (((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_SHORT]->avgPeriod));
    }

    public static function cdlSpinningTopLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod;
    }

    public static function cdlStalledPatternLookback(): int {
        return (((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)))) > (((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)))) : (((((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod))))) + 2;
    }

    public static function cdlStickSandwichLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod + 2;
    }

    public static function cdlTakuriLookback(): int {
        return ((((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)))) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG]->avgPeriod))) ? (((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_SHORT]->avgPeriod)))) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_SHADOW_VERY_LONG]->avgPeriod));
    }

    public static function cdlTasukiGapLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_NEAR]->avgPeriod + 2;
    }

    public static function cdlThrustingLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_EQUAL]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 1;
    }

    public static function cdlTristarLookback(): int {
        return static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_DOJI]->avgPeriod + 2;
    }

    public static function cdlUnique3RiverLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 2;
    }

    public static function cdlUpsideGap2CrowsLookback(): int {
        return ((((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) > ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) ? ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_SHORT]->avgPeriod)) : ((static::$candleSettings[CTrader_CandleSetting::TYPE_BODY_LONG]->avgPeriod))) + 2;
    }

    public static function cdlXSideGap3MethodsLookback(): int {
        return 2;
    }

    public static function ceilLookback(): int {
        return 0;
    }

    public static function cmoLookback(int $optInTimePeriod): int {
        //int $retValue;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        $retValue = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::CMO]);
        if ((static::$compatibility) == CTrader::COMPATIBILITY_METASTOCK) {
            $retValue--;
        }

        return $retValue;
    }

    public static function correlLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function cosLookback(): int {
        return 0;
    }

    public static function coshLookback(): int {
        return 0;
    }

    public static function demaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return self::emaLookback($optInTimePeriod) * 2;
    }

    public static function divLookback(): int {
        return 0;
    }

    public static function dxLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInTimePeriod > 1) {
            return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::DX]);
        } else {
            return 2;
        }
    }

    public static function emaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } else {
            if (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
                return -1;
            }
        }

        return $optInTimePeriod - 1 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::EMA]);
    }

    public static function expLookback(): int {
        return 0;
    }

    public static function floorLookback(): int {
        return 0;
    }

    public static function htDcPeriodLookback(): int {
        return 32 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HT_DC_PERIOD]);
    }

    public static function htDcPhaseLookback(): int {
        return 63 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HT_DC_PHASE]);
    }

    public static function htPhasorLookback(): int {
        return 32 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HT_PHASOR]);
    }

    public static function htSineLookback(): int {
        return 63 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HT_SINE]);
    }

    public static function htTrendlineLookback(): int {
        return 63 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HT_TREND_LINE]);
    }

    public static function htTrendModeLookback(): int {
        return 63 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HT_TREND_MODE]);
    }

    public static function kamaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        if ($optInTimePeriod == 1) {
            return (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::KAMA];
        }

        return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::KAMA]);
    }

    public static function linearRegLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function linearRegAngleLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function linearRegInterceptLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function linearRegSlopeLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function lnLookback(): int {
        return 0;
    }

    public static function log10Lookback(): int {
        return 0;
    }

    public static function movingAverageLookback(int $optInTimePeriod, int $optInMAType): int {
        //int $retValue;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = CTrader_Enum_MovingAverageType::SMA;
        }
        if ($optInTimePeriod <= 1 || $optInMAType == CTrader_Enum_MovingAverageType::DISABLED) {
            return 0;
        }
        switch ($optInMAType) {
            case CTrader_Enum_MovingAverageType::SMA:
                $retValue = self::smaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::EMA:
                $retValue = self::emaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::WMA:
                $retValue = self::wmaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::DEMA:
                $retValue = self::demaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::TEMA:
                $retValue = self::temaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::TRIMA:
                $retValue = self::trimaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::KAMA:
                $retValue = self::kamaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::MAMA:
                $retValue = self::mamaLookback(0.5, 0.05);

                break;
            case CTrader_Enum_MovingAverageType::T3:
                $retValue = self::t3Lookback($optInTimePeriod, 0.7);

                break;
            case CTrader_Enum_MovingAverageType::HMA:
                $retValue = self::hmaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::ZLEMA:
                $retValue = self::zlemaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::RMA:
                $retValue = self::rmaLookback($optInTimePeriod);

                break;
            case CTrader_Enum_MovingAverageType::VIDYA:
                $retValue = self::vidyaLookback($optInTimePeriod, intdiv(3 * $optInTimePeriod + 2, 4));

                break;
            case CTrader_Enum_MovingAverageType::ALMA:
                $retValue = self::almaLookback($optInTimePeriod, 6.0, 0.85);

                break;
            default:
                $retValue = 0;
        }

        return $retValue;
    }

    public static function macdLookback(int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod): int {
        //int $tempInteger;
        if ((int) $optInFastPeriod == (PHP_INT_MIN)) {
            $optInFastPeriod = 12;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (PHP_INT_MIN)) {
            $optInSlowPeriod = 26;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (PHP_INT_MIN)) {
            $optInSignalPeriod = 9;
        } elseif (((int) $optInSignalPeriod < 1) || ((int) $optInSignalPeriod > 100000)) {
            return -1;
        }
        if ($optInSlowPeriod < $optInFastPeriod) {
            $tempInteger = $optInSlowPeriod;
            $optInSlowPeriod = $optInFastPeriod;
            $optInFastPeriod = $tempInteger;
        }

        return self::emaLookback($optInSlowPeriod)
               + self::emaLookback($optInSignalPeriod);
    }

    public static function macdExtLookback(int $optInFastPeriod, int $optInFastMAType, int $optInSlowPeriod, int $optInSlowMAType, int $optInSignalPeriod, int $optInSignalMAType): int {
        //int $tempInteger, $lookbackLargest;
        if ((int) $optInFastPeriod == (PHP_INT_MIN)) {
            $optInFastPeriod = 12;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (PHP_INT_MIN)) {
            $optInSlowPeriod = 26;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (PHP_INT_MIN)) {
            $optInSignalPeriod = 9;
        } elseif (((int) $optInSignalPeriod < 1) || ((int) $optInSignalPeriod > 100000)) {
            return -1;
        }
        $lookbackLargest = self::movingAverageLookback($optInFastPeriod, $optInFastMAType);
        $tempInteger = self::movingAverageLookback($optInSlowPeriod, $optInSlowMAType);
        if ($tempInteger > $lookbackLargest) {
            $lookbackLargest = $tempInteger;
        }

        return $lookbackLargest + self::movingAverageLookback($optInSignalPeriod, $optInSignalMAType);
    }

    public static function macdFixLookback(int $optInSignalPeriod): int {
        if ((int) $optInSignalPeriod == (PHP_INT_MIN)) {
            $optInSignalPeriod = 9;
        } elseif (((int) $optInSignalPeriod < 1) || ((int) $optInSignalPeriod > 100000)) {
            return -1;
        }

        return self::emaLookback(26)
               + self::emaLookback($optInSignalPeriod);
    }

    public static function mamaLookback(float $optInFastLimit, float $optInSlowLimit): int {
        if ($optInFastLimit == (-4e+37)) {
            $optInFastLimit = 5.000000e-1;
        } elseif (($optInFastLimit < 1.000000e-2) || ($optInFastLimit > 9.900000e-1)) {
            return -1;
        }
        if ($optInSlowLimit == (-4e+37)) {
            $optInSlowLimit = 5.000000e-2;
        } elseif (($optInSlowLimit < 1.000000e-2) || ($optInSlowLimit > 9.900000e-1)) {
            return -1;
        }

        return 32 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MAMA]);
    }

    public static function movingAverageVariablePeriodLookback(int $optInMinPeriod, int $optInMaxPeriod, int $optInMAType): int {
        if ((int) $optInMinPeriod == (PHP_INT_MIN)) {
            $optInMinPeriod = 2;
        } elseif (((int) $optInMinPeriod < 2) || ((int) $optInMinPeriod > 100000)) {
            return -1;
        }
        if ((int) $optInMaxPeriod == (PHP_INT_MIN)) {
            $optInMaxPeriod = 30;
        } elseif (((int) $optInMaxPeriod < 2) || ((int) $optInMaxPeriod > 100000)) {
            return -1;
        }

        return self::movingAverageLookback($optInMaxPeriod, $optInMAType);
    }

    public static function maxLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function maxIndexLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function medPriceLookback(): int {
        return 0;
    }

    public static function mfiLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MFI]);
    }

    public static function midPointLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function midPriceLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function minLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function minIndexLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function minMaxLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function minMaxIndexLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function minusDILookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInTimePeriod > 1) {
            return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MINUS_DI]);
        } else {
            return 1;
        }
    }

    public static function minusDMLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInTimePeriod > 1) {
            return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MINUS_DM]) - 1;
        } else {
            return 1;
        }
    }

    public static function momLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod;
    }

    public static function multLookback(): int {
        return 0;
    }

    public static function natrLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::NATR]);
    }

    public static function obvLookback(): int {
        return 0;
    }

    public static function plusDILookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInTimePeriod > 1) {
            return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::PLUS_DI]);
        } else {
            return 1;
        }
    }

    public static function plusDMLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInTimePeriod > 1) {
            return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::PLUS_DM]) - 1;
        } else {
            return 1;
        }
    }

    public static function ppoLookback(int $optInFastPeriod, int $optInSlowPeriod, int $optInMAType): int {
        if ($optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = CTrader_Enum_MovingAverageType::EMA;
        }
        if ((int) $optInFastPeriod == (PHP_INT_MIN)) {
            $optInFastPeriod = 12;
        } elseif (((int) $optInFastPeriod < 2) || ((int) $optInFastPeriod > 100000)) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (PHP_INT_MIN)) {
            $optInSlowPeriod = 26;
        } elseif (((int) $optInSlowPeriod < 2) || ((int) $optInSlowPeriod > 100000)) {
            return -1;
        }

        return self::movingAverageLookback(((($optInSlowPeriod) > ($optInFastPeriod)) ? ($optInSlowPeriod) : ($optInFastPeriod)), $optInMAType);
    }

    public static function rocLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod;
    }

    public static function rocPLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod;
    }

    public static function rocRLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod;
    }

    public static function rocR100Lookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 10;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod;
    }

    public static function rsiLookback(int $optInTimePeriod): int {
        //int $retValue;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        $retValue = $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::RSI]);
        if ((static::$compatibility) == CTrader::COMPATIBILITY_METASTOCK) {
            $retValue--;
        }

        return $retValue;
    }

    public static function sarLookback(float $optInAcceleration, float $optInMaximum): int {
        if ($optInAcceleration == (-4e+37)) {
            $optInAcceleration = 2.000000e-2;
        } elseif (($optInAcceleration < 0.000000e+0) || ($optInAcceleration > 3.000000e+37)) {
            return -1;
        }
        if ($optInMaximum == (-4e+37)) {
            $optInMaximum = 2.000000e-1;
        } elseif (($optInMaximum < 0.000000e+0) || ($optInMaximum > 3.000000e+37)) {
            return -1;
        }

        return 1;
    }

    public static function sarExtLookback(float $optInStartValue, float $optInOffsetOnReverse, float $optInAccelerationInitLong, float $optInAccelerationLong, float $optInAccelerationMaxLong, float $optInAccelerationInitShort, float $optInAccelerationShort, float $optInAccelerationMaxShort): int {
        if ($optInStartValue == (-4e+37)) {
            $optInStartValue = 0.000000e+0;
        } elseif (($optInStartValue < -3.000000e+37) || ($optInStartValue > 3.000000e+37)) {
            return -1;
        }
        if ($optInOffsetOnReverse == (-4e+37)) {
            $optInOffsetOnReverse = 0.000000e+0;
        } elseif (($optInOffsetOnReverse < 0.000000e+0) || ($optInOffsetOnReverse > 3.000000e+37)) {
            return -1;
        }
        if ($optInAccelerationInitLong == (-4e+37)) {
            $optInAccelerationInitLong = 2.000000e-2;
        } elseif (($optInAccelerationInitLong < 0.000000e+0) || ($optInAccelerationInitLong > 3.000000e+37)) {
            return -1;
        }
        if ($optInAccelerationLong == (-4e+37)) {
            $optInAccelerationLong = 2.000000e-2;
        } elseif (($optInAccelerationLong < 0.000000e+0) || ($optInAccelerationLong > 3.000000e+37)) {
            return -1;
        }
        if ($optInAccelerationMaxLong == (-4e+37)) {
            $optInAccelerationMaxLong = 2.000000e-1;
        } elseif (($optInAccelerationMaxLong < 0.000000e+0) || ($optInAccelerationMaxLong > 3.000000e+37)) {
            return -1;
        }
        if ($optInAccelerationInitShort == (-4e+37)) {
            $optInAccelerationInitShort = 2.000000e-2;
        } elseif (($optInAccelerationInitShort < 0.000000e+0) || ($optInAccelerationInitShort > 3.000000e+37)) {
            return -1;
        }
        if ($optInAccelerationShort == (-4e+37)) {
            $optInAccelerationShort = 2.000000e-2;
        } elseif (($optInAccelerationShort < 0.000000e+0) || ($optInAccelerationShort > 3.000000e+37)) {
            return -1;
        }
        if ($optInAccelerationMaxShort == (-4e+37)) {
            $optInAccelerationMaxShort = 2.000000e-1;
        } elseif (($optInAccelerationMaxShort < 0.000000e+0) || ($optInAccelerationMaxShort > 3.000000e+37)) {
            return -1;
        }

        return 1;
    }

    public static function sinLookback(): int {
        return 0;
    }

    public static function sinhLookback(): int {
        return 0;
    }

    public static function smaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function sqrtLookback(): int {
        return 0;
    }

    public static function stdDevLookback(int $optInTimePeriod, float $optInNbDev): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 5;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInNbDev == (-4e+37)) {
            $optInNbDev = 1.000000e+0;
        } elseif (($optInNbDev < -3.000000e+37) || ($optInNbDev > 3.000000e+37)) {
            return -1;
        }

        return self::varianceLookback($optInTimePeriod, $optInNbDev);
    }

    public static function stochLookback(int $optInFastK_Period, int $optInSlowK_Period, int $optInSlowK_MAType, int $optInSlowD_Period, int $optInSlowD_MAType): int {
        //int $retValue;
        if ((int) $optInFastK_Period == (PHP_INT_MIN)) {
            $optInFastK_Period = 5;
        } elseif (((int) $optInFastK_Period < 1) || ((int) $optInFastK_Period > 100000)) {
            return -1;
        }
        if ((int) $optInSlowK_Period == (PHP_INT_MIN)) {
            $optInSlowK_Period = 3;
        } elseif (((int) $optInSlowK_Period < 1) || ((int) $optInSlowK_Period > 100000)) {
            return -1;
        }
        if ((int) $optInSlowD_Period == (PHP_INT_MIN)) {
            $optInSlowD_Period = 3;
        } elseif (((int) $optInSlowD_Period < 1) || ((int) $optInSlowD_Period > 100000)) {
            return -1;
        }
        $retValue = ($optInFastK_Period - 1);
        $retValue += self::movingAverageLookback($optInSlowK_Period, $optInSlowK_MAType);
        $retValue += self::movingAverageLookback($optInSlowD_Period, $optInSlowD_MAType);

        return $retValue;
    }

    public static function stochFLookback(int $optInFastK_Period, int $optInFastD_Period, int $optInFastD_MAType): int {
        //int $retValue;
        if ((int) $optInFastK_Period == (PHP_INT_MIN)) {
            $optInFastK_Period = 5;
        } elseif (((int) $optInFastK_Period < 1) || ((int) $optInFastK_Period > 100000)) {
            return -1;
        }
        if ((int) $optInFastD_Period == (PHP_INT_MIN)) {
            $optInFastD_Period = 3;
        } elseif (((int) $optInFastD_Period < 1) || ((int) $optInFastD_Period > 100000)) {
            return -1;
        }
        $retValue = ($optInFastK_Period - 1);
        $retValue += self::movingAverageLookback($optInFastD_Period, $optInFastD_MAType);

        return $retValue;
    }

    public static function stochRsiLookback(int $optInTimePeriod, int $optInFastK_Period, int $optInFastD_Period, int $optInFastD_MAType): int {
        //int $retValue;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ((int) $optInFastK_Period == (PHP_INT_MIN)) {
            $optInFastK_Period = 5;
        } elseif (((int) $optInFastK_Period < 1) || ((int) $optInFastK_Period > 100000)) {
            return -1;
        }
        if ((int) $optInFastD_Period == (PHP_INT_MIN)) {
            $optInFastD_Period = 3;
        } elseif (((int) $optInFastD_Period < 1) || ((int) $optInFastD_Period > 100000)) {
            return -1;
        }
        $retValue = self::rsiLookback($optInTimePeriod) + self::stochFLookback($optInFastK_Period, $optInFastD_Period, $optInFastD_MAType);

        return $retValue;
    }

    public static function subLookback(): int {
        return 0;
    }

    public static function sumLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function t3Lookback(int $optInTimePeriod, float $optInVFactor): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 5;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInVFactor == (-4e+37)) {
            $optInVFactor = 7.000000e-1;
        } elseif (($optInVFactor < 0.000000e+0) || ($optInVFactor > 1.000000e+0)) {
            return -1;
        }

        return 6 * ($optInTimePeriod - 1) + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::T3]);
    }

    public static function tanLookback(): int {
        return 0;
    }

    public static function tanhLookback(): int {
        return 0;
    }

    public static function temaLookback(int $optInTimePeriod): int {
        //int $retValue;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        $retValue = self::emaLookback($optInTimePeriod);

        return $retValue * 3;
    }

    public static function trueRangeLookback(): int {
        return 1;
    }

    public static function trimaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function trixLookback(int $optInTimePeriod): int {
        //int $emaLookback;
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        $emaLookback = self::emaLookback($optInTimePeriod);

        return ($emaLookback * 3) + self::rocRLookback(1);
    }

    public static function tsfLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function typPriceLookback(): int {
        return 0;
    }

    public static function ultOscLookback(int $optInTimePeriod1, int $optInTimePeriod2, int $optInTimePeriod3): int {
        //int $maxPeriod;
        if ((int) $optInTimePeriod1 == (PHP_INT_MIN)) {
            $optInTimePeriod1 = 7;
        } elseif (((int) $optInTimePeriod1 < 1) || ((int) $optInTimePeriod1 > 100000)) {
            return -1;
        }
        if ((int) $optInTimePeriod2 == (PHP_INT_MIN)) {
            $optInTimePeriod2 = 14;
        } elseif (((int) $optInTimePeriod2 < 1) || ((int) $optInTimePeriod2 > 100000)) {
            return -1;
        }
        if ((int) $optInTimePeriod3 == (PHP_INT_MIN)) {
            $optInTimePeriod3 = 28;
        } elseif (((int) $optInTimePeriod3 < 1) || ((int) $optInTimePeriod3 > 100000)) {
            return -1;
        }
        $maxPeriod = (((((($optInTimePeriod1) > ($optInTimePeriod2)) ? ($optInTimePeriod1) : ($optInTimePeriod2))) > ($optInTimePeriod3)) ? (((($optInTimePeriod1) > ($optInTimePeriod2)) ? ($optInTimePeriod1) : ($optInTimePeriod2))) : ($optInTimePeriod3));

        return self::smaLookback($maxPeriod) + 1;
    }

    public static function varianceLookback(int $optInTimePeriod, float $optInNbDev): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 5;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }
        if ($optInNbDev == (-4e+37)) {
            $optInNbDev = 1.000000e+0;
        } elseif (($optInNbDev < -3.000000e+37) || ($optInNbDev > 3.000000e+37)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function wclPriceLookback(): int {
        return 0;
    }

    public static function willRLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 14;
        } elseif (((int) $optInTimePeriod < 2) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    public static function wmaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (PHP_INT_MIN)) {
            $optInTimePeriod = 30;
        } elseif (((int) $optInTimePeriod < 1) || ((int) $optInTimePeriod > 100000)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    // TA-Lib 0.8.3 port: generated block begin
    /**
     * Lookback AC (Accelerator/Decelerator Oscillator).
     */
    public static function acLookback(int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod): int {
        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 5;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 34;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 5;
        }
        elseif ((int) $optInSignalPeriod < 2 || (int) $optInSignalPeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::aoLookback($optInFastPeriod, $optInSlowPeriod) + CTrader_Module_Lookback::smaLookback($optInSignalPeriod);
    }

    /**
     * Lookback ACCBANDS (Acceleration Bands).
     */
    public static function accBandsLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::smaLookback($optInTimePeriod);
    }

    /**
     * Lookback ADR (Average Day Range).
     */
    public static function adrLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback ALMA (Arnaud Legoux Moving Average).
     */
    public static function almaLookback(int $optInTimePeriod, float $optInSigma, float $optInOffset): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 9;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ($optInSigma == (-4e+37)) {
            $optInSigma = 6;
        }
        elseif (!($optInSigma >= 1e-2 && $optInSigma <= (3e+37))) {
            return -1;
        }
        if ($optInOffset == (-4e+37)) {
            $optInOffset = 0.85;
        }
        elseif (!($optInOffset >= 0e0 && $optInOffset <= 1e0)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback AO (Awesome Oscillator).
     */
    public static function aoLookback(int $optInFastPeriod, int $optInSlowPeriod): int {
        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 5;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 34;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::smaLookback(((($optInFastPeriod) > ($optInSlowPeriod)) ? ($optInFastPeriod) : ($optInSlowPeriod)));
    }

    /**
     * Lookback ASI (Wilder Accumulative Swing Index).
     */
    public static function asiLookback(float $optInLimitMove): int {
        if ($optInLimitMove == (-4e+37)) {
            $optInLimitMove = 3;
        }
        elseif (!($optInLimitMove >= 1e-8 && $optInLimitMove <= (3e+37))) {
            return -1;
        }

        return 0;
    }

    /**
     * Lookback AVGDEV (Average Deviation).
     */
    public static function avgDevLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback BBW (Bollinger BandWidth).
     */
    public static function bbwLookback(int $optInTimePeriod, float $optInNbDevUp, float $optInNbDevDn, int $optInMAType): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ($optInNbDevUp == (-4e+37)) {
            $optInNbDevUp = 2;
        }
        elseif (!($optInNbDevUp >= (-3e+37) && $optInNbDevUp <= (3e+37))) {
            return -1;
        }
        if ($optInNbDevDn == (-4e+37)) {
            $optInNbDevDn = 2;
        }
        elseif (!($optInNbDevDn >= (-3e+37) && $optInNbDevDn <= (3e+37))) {
            return -1;
        }
        if ((int) $optInMAType == (
            PHP_INT_MIN
        ) || $optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = 0;
        }
        elseif ((int) $optInMAType < 0 || (int) $optInMAType > 15) {
            return -1;
        }

        return CTrader_Module_Lookback::bbandsLookback($optInTimePeriod, $optInNbDevUp, $optInNbDevDn, $optInMAType);
    }

    /**
     * Lookback CG (Center of Gravity Oscillator).
     */
    public static function cgLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback CHOP (Choppiness Index).
     */
    public static function chopLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback CHOPTR (Choppiness Index (True Range Box)).
     */
    public static function chopTrLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback CKSP (Chande Kroll Stop).
     */
    public static function ckspLookback(int $optInTimePeriod, float $optInMultiplier, int $optInStopPeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ($optInMultiplier == (-4e+37)) {
            $optInMultiplier = 1;
        }
        elseif (!($optInMultiplier >= 0e0 && $optInMultiplier <= (3e+37))) {
            return -1;
        }
        if ((int) $optInStopPeriod == (
            PHP_INT_MIN
        )) {
            $optInStopPeriod = 9;
        }
        elseif ((int) $optInStopPeriod < 1 || (int) $optInStopPeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::atrLookback($optInTimePeriod) + $optInStopPeriod - 1 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::ATR] <= (int) 100000000 ? 0 : (static::ckspAutoOffset($optInTimePeriod, $optInMultiplier, $optInStopPeriod)));
    }

    /**
     * Lookback CMF (Chaikin Money Flow).
     */
    public static function cmfLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback CMOU (Chande Momentum Oscillator (Unsmoothed)).
     */
    public static function cmoULookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback COPPOCK (Coppock Curve).
     */
    public static function coppockLookback(int $optInWMAPeriod, int $optInROC1Period, int $optInROC2Period): int {
        if ((int) $optInWMAPeriod == (
            PHP_INT_MIN
        )) {
            $optInWMAPeriod = 10;
        }
        elseif ((int) $optInWMAPeriod < 1 || (int) $optInWMAPeriod > 100000) {
            return -1;
        }
        if ((int) $optInROC1Period == (
            PHP_INT_MIN
        )) {
            $optInROC1Period = 11;
        }
        elseif ((int) $optInROC1Period < 1 || (int) $optInROC1Period > 100000) {
            return -1;
        }
        if ((int) $optInROC2Period == (
            PHP_INT_MIN
        )) {
            $optInROC2Period = 14;
        }
        elseif ((int) $optInROC2Period < 1 || (int) $optInROC2Period > 100000) {
            return -1;
        }

        if ($optInROC1Period > $optInROC2Period) {
            return $optInROC1Period + $optInWMAPeriod - 1;
        }

        return $optInROC2Period + $optInWMAPeriod - 1;
    }

    /**
     * Lookback CRSI (Connors Relative Strength Index).
     */
    public static function crsiLookback(int $optInTimePeriod, int $optInStreakPeriod, int $optInRankPeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 3;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ((int) $optInStreakPeriod == (
            PHP_INT_MIN
        )) {
            $optInStreakPeriod = 2;
        }
        elseif ((int) $optInStreakPeriod < 2 || (int) $optInStreakPeriod > 100000) {
            return -1;
        }
        if ((int) $optInRankPeriod == (
            PHP_INT_MIN
        )) {
            $optInRankPeriod = 100;
        }
        elseif ((int) $optInRankPeriod < 2 || (int) $optInRankPeriod > 10000) {
            return -1;
        }
        $retValue = CTrader_Module_Lookback::rsiLookback($optInTimePeriod);
        $retValue = ((($retValue) > (CTrader_Module_Lookback::rsiLookback($optInStreakPeriod) + 1)) ? ($retValue) : (CTrader_Module_Lookback::rsiLookback($optInStreakPeriod) + 1));
        $retValue = ((($retValue) > (CTrader_Module_Lookback::percentRankLookback($optInRankPeriod) + CTrader_Module_Lookback::rocPLookback(1))) ? ($retValue) : (CTrader_Module_Lookback::percentRankLookback($optInRankPeriod) + CTrader_Module_Lookback::rocPLookback(1)));

        return $retValue;
    }

    /**
     * Lookback CTI (Correlation Trend Indicator).
     */
    public static function ctiLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback CUMSUM (Cumulative Sum).
     */
    public static function cumSumLookback(): int {
        return 0;
    }

    /**
     * Lookback CVI (Chaikin's Volatility).
     */
    public static function cviLookback(int $optInTimePeriod, int $optInROCPeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ((int) $optInROCPeriod == (
            PHP_INT_MIN
        )) {
            $optInROCPeriod = 10;
        }
        elseif ((int) $optInROCPeriod < 1 || (int) $optInROCPeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::emaLookback($optInTimePeriod) + CTrader_Module_Lookback::rocPLookback($optInROCPeriod);
    }

    /**
     * Lookback DONCHIAN (Donchian Channels).
     */
    public static function donchianLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback DOSC (Derivative Oscillator).
     */
    public static function dOscLookback(int $optInTimePeriod, int $optInFirstPeriod, int $optInSecondPeriod, int $optInSignalPeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ((int) $optInFirstPeriod == (
            PHP_INT_MIN
        )) {
            $optInFirstPeriod = 5;
        }
        elseif ((int) $optInFirstPeriod < 2 || (int) $optInFirstPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSecondPeriod == (
            PHP_INT_MIN
        )) {
            $optInSecondPeriod = 3;
        }
        elseif ((int) $optInSecondPeriod < 2 || (int) $optInSecondPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 9;
        }
        elseif ((int) $optInSignalPeriod < 2 || (int) $optInSignalPeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::rsiLookback($optInTimePeriod) + CTrader_Module_Lookback::emaLookback($optInFirstPeriod) + CTrader_Module_Lookback::emaLookback($optInSecondPeriod) + CTrader_Module_Lookback::smaLookback($optInSignalPeriod);
    }

    /**
     * Lookback DPO (Detrended Price Oscillator).
     */
    public static function dpoLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return (($optInTimePeriod - 1) > (intdiv($optInTimePeriod, 2) + 1)) ? ($optInTimePeriod - 1) : (intdiv($optInTimePeriod, 2) + 1);
    }

    /**
     * Lookback EFI (Elder's Force Index).
     */
    public static function efiLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 13;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return 1 + CTrader_Module_Lookback::emaLookback($optInTimePeriod);
    }

    /**
     * Lookback EMV (Arms Ease of Movement).
     */
    public static function emvLookback(int $optInTimePeriod, float $optInVolumeDivisor): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ($optInVolumeDivisor == (-4e+37)) {
            $optInVolumeDivisor = 10000;
        }
        elseif (!($optInVolumeDivisor >= 1e0 && $optInVolumeDivisor <= (3e+37))) {
            return -1;
        }

        return 1 + CTrader_Module_Lookback::smaLookback($optInTimePeriod);
    }

    /**
     * Lookback ER (Kaufman Efficiency Ratio).
     */
    public static function erLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback ERI (Elder Ray Index (Bull Power / Bear Power)).
     */
    public static function eriLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 13;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::emaLookback($optInTimePeriod);
    }

    /**
     * Lookback FISHER (Fisher Transform).
     */
    public static function fisherLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::FISHER] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::FISHER] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::FISHER] == (int) (100000000 + 4) ? (int) (intdiv((5 * (10 + 6) + 1), 2)) : (int) (intdiv((5 * (19 + 6) + 1), 2))));
    }

    /**
     * Lookback FOSC (Forecast Oscillator).
     */
    public static function fOscLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 5;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback FRACTAL (Williams Fractal).
     */
    public static function fractalLookback(int $optInLeftBars, int $optInRightBars): int {
        if ((int) $optInLeftBars == (
            PHP_INT_MIN
        )) {
            $optInLeftBars = 2;
        }
        elseif ((int) $optInLeftBars < 1 || (int) $optInLeftBars > 100000) {
            return -1;
        }
        if ((int) $optInRightBars == (
            PHP_INT_MIN
        )) {
            $optInRightBars = 2;
        }
        elseif ((int) $optInRightBars < 1 || (int) $optInRightBars > 100000) {
            return -1;
        }

        return $optInLeftBars + $optInRightBars;
    }

    /**
     * Lookback FRAMA (Fractal Adaptive Moving Average).
     */
    public static function framaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 16;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        $root = (int) sqrt((float) $optInTimePeriod);

        if ($optInTimePeriod % 2 != 0) {
            return -1;
        }

        return $optInTimePeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::FRAMA] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::FRAMA] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::FRAMA] == (int) (100000000 + 4) ? (int) (((9 * (4 + 4) * intdiv(($root + 2), 2) < 99 * 10) ? 9 * (4 + 4) * intdiv(($root + 2), 2) : 99 * 10)) : (int) (((9 * (8 + 4) * intdiv(($root + 2), 2) < 99 * 19) ? 9 * (8 + 4) * intdiv(($root + 2), 2) : 99 * 19))));
    }

    /**
     * Lookback HA (Heikin-Ashi Candles).
     */
    public static function haLookback(): int {
        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HA] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HA] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::HA] == (int) (100000000 + 4) ? (int) (intdiv((13 * 10 + 8), 9)) : (int) (intdiv((13 * 19 + 8), 9)));
    }

    /**
     * Lookback HMA (Hull Moving Average).
     */
    public static function hmaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        $sqrtPeriod = (int) sqrt((float) $optInTimePeriod);

        return CTrader_Module_Lookback::wmaLookback($optInTimePeriod) + CTrader_Module_Lookback::wmaLookback($sqrtPeriod);
    }

    /**
     * Lookback IBS (Internal Bar Strength).
     */
    public static function ibsLookback(): int {
        return 0;
    }

    /**
     * Lookback ICHIMOKU (Ichimoku Kinko Hyo).
     */
    public static function ichimokuLookback(int $optInTenkanPeriod, int $optInKijunPeriod, int $optInSenkouBPeriod): int {
        if ((int) $optInTenkanPeriod == (
            PHP_INT_MIN
        )) {
            $optInTenkanPeriod = 9;
        }
        elseif ((int) $optInTenkanPeriod < 2 || (int) $optInTenkanPeriod > 100000) {
            return -1;
        }
        if ((int) $optInKijunPeriod == (
            PHP_INT_MIN
        )) {
            $optInKijunPeriod = 26;
        }
        elseif ((int) $optInKijunPeriod < 2 || (int) $optInKijunPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSenkouBPeriod == (
            PHP_INT_MIN
        )) {
            $optInSenkouBPeriod = 52;
        }
        elseif ((int) $optInSenkouBPeriod < 2 || (int) $optInSenkouBPeriod > 100000) {
            return -1;
        }

        $longest = $optInTenkanPeriod;
        if ($optInKijunPeriod > $longest) {
            $longest = $optInKijunPeriod;
        }
        if ($optInSenkouBPeriod > $longest) {
            $longest = $optInSenkouBPeriod;
        }

        return $longest - 1;
    }

    /**
     * Lookback IMI (Intraday Momentum Index).
     */
    public static function imiLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback KC (Keltner Channels).
     */
    public static function kcLookback(int $optInTimePeriod, int $optInATRPeriod, float $optInNbDev): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ((int) $optInATRPeriod == (
            PHP_INT_MIN
        )) {
            $optInATRPeriod = 10;
        }
        elseif ((int) $optInATRPeriod < 1 || (int) $optInATRPeriod > 100000) {
            return -1;
        }
        if ($optInNbDev == (-4e+37)) {
            $optInNbDev = 2;
        }
        elseif (!($optInNbDev >= (-3e+37) && $optInNbDev <= (3e+37))) {
            return -1;
        }

        $emaLookback = CTrader_Module_Lookback::emaLookback($optInTimePeriod);
        $atrLookback = CTrader_Module_Lookback::atrLookback($optInATRPeriod);

        return ($emaLookback > $atrLookback) ? $emaLookback : $atrLookback;
    }

    /**
     * Lookback KDJ (KDJ Stochastic).
     */
    public static function kdjLookback(int $optInFastK_Period, int $optInSlowK_Period, int $optInSlowK_MAType, int $optInSlowD_Period, int $optInSlowD_MAType): int {
        if ((int) $optInFastK_Period == (
            PHP_INT_MIN
        )) {
            $optInFastK_Period = 9;
        }
        elseif ((int) $optInFastK_Period < 1 || (int) $optInFastK_Period > 100000) {
            return -1;
        }
        if ((int) $optInSlowK_Period == (
            PHP_INT_MIN
        )) {
            $optInSlowK_Period = 3;
        }
        elseif ((int) $optInSlowK_Period < 1 || (int) $optInSlowK_Period > 100000) {
            return -1;
        }
        if ((int) $optInSlowK_MAType == (
            PHP_INT_MIN
        ) || $optInSlowK_MAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInSlowK_MAType = 13;
        }
        elseif ((int) $optInSlowK_MAType < 0 || (int) $optInSlowK_MAType > 15) {
            return -1;
        }
        if ((int) $optInSlowD_Period == (
            PHP_INT_MIN
        )) {
            $optInSlowD_Period = 3;
        }
        elseif ((int) $optInSlowD_Period < 1 || (int) $optInSlowD_Period > 100000) {
            return -1;
        }
        if ((int) $optInSlowD_MAType == (
            PHP_INT_MIN
        ) || $optInSlowD_MAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInSlowD_MAType = 13;
        }
        elseif ((int) $optInSlowD_MAType < 0 || (int) $optInSlowD_MAType > 15) {
            return -1;
        }

        return CTrader_Module_Lookback::stochLookback($optInFastK_Period, $optInSlowK_Period, $optInSlowK_MAType, $optInSlowD_Period, $optInSlowD_MAType);
    }

    /**
     * Lookback KST (Know Sure Thing (Pring)).
     */
    public static function kstLookback(int $optInROC1Period, int $optInROC2Period, int $optInROC3Period, int $optInROC4Period, int $optInSMA1Period, int $optInSMA2Period, int $optInSMA3Period, int $optInSMA4Period, int $optInSignalPeriod): int {
        if ((int) $optInROC1Period == (
            PHP_INT_MIN
        )) {
            $optInROC1Period = 10;
        }
        elseif ((int) $optInROC1Period < 1 || (int) $optInROC1Period > 100000) {
            return -1;
        }
        if ((int) $optInROC2Period == (
            PHP_INT_MIN
        )) {
            $optInROC2Period = 15;
        }
        elseif ((int) $optInROC2Period < 1 || (int) $optInROC2Period > 100000) {
            return -1;
        }
        if ((int) $optInROC3Period == (
            PHP_INT_MIN
        )) {
            $optInROC3Period = 20;
        }
        elseif ((int) $optInROC3Period < 1 || (int) $optInROC3Period > 100000) {
            return -1;
        }
        if ((int) $optInROC4Period == (
            PHP_INT_MIN
        )) {
            $optInROC4Period = 30;
        }
        elseif ((int) $optInROC4Period < 1 || (int) $optInROC4Period > 100000) {
            return -1;
        }
        if ((int) $optInSMA1Period == (
            PHP_INT_MIN
        )) {
            $optInSMA1Period = 10;
        }
        elseif ((int) $optInSMA1Period < 1 || (int) $optInSMA1Period > 100000) {
            return -1;
        }
        if ((int) $optInSMA2Period == (
            PHP_INT_MIN
        )) {
            $optInSMA2Period = 10;
        }
        elseif ((int) $optInSMA2Period < 1 || (int) $optInSMA2Period > 100000) {
            return -1;
        }
        if ((int) $optInSMA3Period == (
            PHP_INT_MIN
        )) {
            $optInSMA3Period = 10;
        }
        elseif ((int) $optInSMA3Period < 1 || (int) $optInSMA3Period > 100000) {
            return -1;
        }
        if ((int) $optInSMA4Period == (
            PHP_INT_MIN
        )) {
            $optInSMA4Period = 15;
        }
        elseif ((int) $optInSMA4Period < 1 || (int) $optInSMA4Period > 100000) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 9;
        }
        elseif ((int) $optInSignalPeriod < 1 || (int) $optInSignalPeriod > 100000) {
            return -1;
        }
        $legMax = $optInROC1Period + $optInSMA1Period - 1;
        $leg = $optInROC2Period + $optInSMA2Period - 1;
        if ($leg > $legMax) {
            $legMax = $leg;
        }
        $leg = $optInROC3Period + $optInSMA3Period - 1;
        if ($leg > $legMax) {
            $legMax = $leg;
        }
        $leg = $optInROC4Period + $optInSMA4Period - 1;
        if ($leg > $legMax) {
            $legMax = $leg;
        }

        return $legMax + $optInSignalPeriod - 1;
    }

    /**
     * Lookback KSTEXT (Know Sure Thing with controllable MA type).
     */
    public static function kstExtLookback(int $optInROC1Period, int $optInROC2Period, int $optInROC3Period, int $optInROC4Period, int $optInMA1Period, int $optInMA2Period, int $optInMA3Period, int $optInMA4Period, int $optInSignalPeriod, int $optInROCMAType, int $optInSignalMAType): int {
        if ((int) $optInROC1Period == (
            PHP_INT_MIN
        )) {
            $optInROC1Period = 10;
        }
        elseif ((int) $optInROC1Period < 1 || (int) $optInROC1Period > 100000) {
            return -1;
        }
        if ((int) $optInROC2Period == (
            PHP_INT_MIN
        )) {
            $optInROC2Period = 15;
        }
        elseif ((int) $optInROC2Period < 1 || (int) $optInROC2Period > 100000) {
            return -1;
        }
        if ((int) $optInROC3Period == (
            PHP_INT_MIN
        )) {
            $optInROC3Period = 20;
        }
        elseif ((int) $optInROC3Period < 1 || (int) $optInROC3Period > 100000) {
            return -1;
        }
        if ((int) $optInROC4Period == (
            PHP_INT_MIN
        )) {
            $optInROC4Period = 30;
        }
        elseif ((int) $optInROC4Period < 1 || (int) $optInROC4Period > 100000) {
            return -1;
        }
        if ((int) $optInMA1Period == (
            PHP_INT_MIN
        )) {
            $optInMA1Period = 10;
        }
        elseif ((int) $optInMA1Period < 1 || (int) $optInMA1Period > 100000) {
            return -1;
        }
        if ((int) $optInMA2Period == (
            PHP_INT_MIN
        )) {
            $optInMA2Period = 10;
        }
        elseif ((int) $optInMA2Period < 1 || (int) $optInMA2Period > 100000) {
            return -1;
        }
        if ((int) $optInMA3Period == (
            PHP_INT_MIN
        )) {
            $optInMA3Period = 10;
        }
        elseif ((int) $optInMA3Period < 1 || (int) $optInMA3Period > 100000) {
            return -1;
        }
        if ((int) $optInMA4Period == (
            PHP_INT_MIN
        )) {
            $optInMA4Period = 15;
        }
        elseif ((int) $optInMA4Period < 1 || (int) $optInMA4Period > 100000) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 9;
        }
        elseif ((int) $optInSignalPeriod < 1 || (int) $optInSignalPeriod > 100000) {
            return -1;
        }
        if ((int) $optInROCMAType == (
            PHP_INT_MIN
        ) || $optInROCMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInROCMAType = 0;
        }
        elseif ((int) $optInROCMAType < 0 || (int) $optInROCMAType > 15) {
            return -1;
        }
        if ((int) $optInSignalMAType == (
            PHP_INT_MIN
        ) || $optInSignalMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInSignalMAType = 0;
        }
        elseif ((int) $optInSignalMAType < 0 || (int) $optInSignalMAType > 15) {
            return -1;
        }
        $legMax = $optInROC1Period + CTrader_Module_Lookback::movingAverageLookback($optInMA1Period, $optInROCMAType);
        $leg = $optInROC2Period + CTrader_Module_Lookback::movingAverageLookback($optInMA2Period, $optInROCMAType);
        if ($leg > $legMax) {
            $legMax = $leg;
        }
        $leg = $optInROC3Period + CTrader_Module_Lookback::movingAverageLookback($optInMA3Period, $optInROCMAType);
        if ($leg > $legMax) {
            $legMax = $leg;
        }
        $leg = $optInROC4Period + CTrader_Module_Lookback::movingAverageLookback($optInMA4Period, $optInROCMAType);
        if ($leg > $legMax) {
            $legMax = $leg;
        }

        return $legMax + CTrader_Module_Lookback::movingAverageLookback($optInSignalPeriod, $optInSignalMAType);
    }

    /**
     * Lookback KURTOSIS (Rolling Excess Kurtosis).
     */
    public static function kurtosisLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 4 || (int) $optInTimePeriod > 10000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback KVO (Klinger Volume Oscillator).
     */
    public static function kvoLookback(int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod): int {
        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 34;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 55;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 13;
        }
        elseif ((int) $optInSignalPeriod < 2 || (int) $optInSignalPeriod > 100000) {
            return -1;
        }

        $longestPeriod = $optInFastPeriod;
        if ($optInSlowPeriod > $longestPeriod) {
            $longestPeriod = $optInSlowPeriod;
        }
        if ($optInSignalPeriod > $longestPeriod) {
            $longestPeriod = $optInSignalPeriod;
        }

        return 1 + CTrader_Module_Lookback::emaLookback($longestPeriod) + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::EMA] <= (int) 100000000 ? 0 : (static::kvoAutoOffset($optInFastPeriod, $optInSlowPeriod, $optInSignalPeriod)));
    }

    /**
     * Lookback MARKETFI (Market Facilitation Index).
     */
    public static function marketFiLookback(): int {
        return 0;
    }

    /**
     * Lookback MASSI (Mass Index).
     */
    public static function massiLookback(int $optInFastPeriod, int $optInSlowPeriod): int {
        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 9;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 25;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::emaLookback($optInFastPeriod) * 2 + ($optInSlowPeriod - 1);
    }

    /**
     * Lookback MCGD (McGinley Dynamic).
     */
    public static function mcgdLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MCGD] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MCGD] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::MCGD] == (int) (100000000 + 4) ? (int) (5 * 4 * $optInTimePeriod) : (int) (5 * 8 * $optInTimePeriod)));
    }

    /**
     * Lookback MEDIAN (Rolling Median).
     */
    public static function medianLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback NVI (Negative Volume Index).
     */
    public static function nviLookback(): int {
        return 0;
    }

    /**
     * Lookback PERCENTB (Bollinger Bands %B).
     */
    public static function percentBLookback(int $optInTimePeriod, float $optInNbDevUp, float $optInNbDevDn, int $optInMAType): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ($optInNbDevUp == (-4e+37)) {
            $optInNbDevUp = 2;
        }
        elseif (!($optInNbDevUp >= (-3e+37) && $optInNbDevUp <= (3e+37))) {
            return -1;
        }
        if ($optInNbDevDn == (-4e+37)) {
            $optInNbDevDn = 2;
        }
        elseif (!($optInNbDevDn >= (-3e+37) && $optInNbDevDn <= (3e+37))) {
            return -1;
        }
        if ((int) $optInMAType == (
            PHP_INT_MIN
        ) || $optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = 0;
        }
        elseif ((int) $optInMAType < 0 || (int) $optInMAType > 15) {
            return -1;
        }

        return CTrader_Module_Lookback::bbandsLookback($optInTimePeriod, $optInNbDevUp, $optInNbDevDn, $optInMAType);
    }

    /**
     * Lookback PERCENTILE (Percentile (nearest rank)).
     */
    public static function percentileLookback(int $optInTimePeriod, float $optInPercentile): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 100;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return -1;
        }
        if ($optInPercentile == (-4e+37)) {
            $optInPercentile = 50;
        }
        elseif (!($optInPercentile >= 0e0 && $optInPercentile <= 1e2)) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback PERCENTRANK (Percent Rank).
     */
    public static function percentRankLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 100;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback PSO (Premier Stochastic Oscillator).
     */
    public static function psoLookback(int $optInFastK_Period, int $optInEMAPeriod): int {
        if ((int) $optInFastK_Period == (
            PHP_INT_MIN
        )) {
            $optInFastK_Period = 8;
        }
        elseif ((int) $optInFastK_Period < 1 || (int) $optInFastK_Period > 100000) {
            return -1;
        }
        if ((int) $optInEMAPeriod == (
            PHP_INT_MIN
        )) {
            $optInEMAPeriod = 5;
        }
        elseif ((int) $optInEMAPeriod < 1 || (int) $optInEMAPeriod > 100000) {
            return -1;
        }

        return $optInFastK_Period - 1 + CTrader_Module_Lookback::emaLookback($optInEMAPeriod) + CTrader_Module_Lookback::emaLookback($optInEMAPeriod);
    }

    /**
     * Lookback PVI (Positive Volume Index).
     */
    public static function pviLookback(): int {
        return 0;
    }

    /**
     * Lookback PVO (Percentage Volume Oscillator).
     */
    public static function pvoLookback(int $optInFastPeriod, int $optInSlowPeriod, int $optInMAType): int {
        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 12;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 26;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return -1;
        }
        if ((int) $optInMAType == (
            PHP_INT_MIN
        ) || $optInMAType == CTrader_Enum_MovingAverageType::DEFAULT) {
            $optInMAType = 1;
        }
        elseif ((int) $optInMAType < 0 || (int) $optInMAType > 15) {
            return -1;
        }

        return CTrader_Module_Lookback::movingAverageLookback(((($optInSlowPeriod) > ($optInFastPeriod)) ? ($optInSlowPeriod) : ($optInFastPeriod)), $optInMAType);
    }

    /**
     * Lookback PVT (Price Volume Trend).
     */
    public static function pvtLookback(): int {
        return 0;
    }

    /**
     * Lookback QSTICK (Qstick).
     */
    public static function qStickLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback RMA (Wilder's Smoothed Moving Average).
     */
    public static function rmaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1 + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::RMA] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::RMA] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::RMA] == (int) (100000000 + 4) ? (int) ((($optInTimePeriod > 1) ? intdiv((10 * (2 * $optInTimePeriod - 1) + 1), 2) : 0)) : (int) ((($optInTimePeriod > 1) ? intdiv((19 * (2 * $optInTimePeriod - 1) + 1), 2) : 0))));
    }

    /**
     * Lookback ROGERSSATCHELL (Rogers-Satchell Volatility).
     */
    public static function rogersSatchellLookback(int $optInTimePeriod, float $optInAnnualization): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ($optInAnnualization == (-4e+37)) {
            $optInAnnualization = 252;
        }
        elseif (!($optInAnnualization >= 0e0 && $optInAnnualization <= (3e+37))) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback RVI (Relative Volatility Index).
     */
    public static function rviLookback(int $optInTimePeriod, int $optInStdDevPeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ((int) $optInStdDevPeriod == (
            PHP_INT_MIN
        )) {
            $optInStdDevPeriod = 10;
        }
        elseif ((int) $optInStdDevPeriod < 2 || (int) $optInStdDevPeriod > 100000) {
            return -1;
        }

        return $optInStdDevPeriod - 1 + ($optInTimePeriod - 1) + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::RVI] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::RVI] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::RVI] == (int) (100000000 + 4) ? (int) ((($optInTimePeriod > 1) ? 10 * $optInTimePeriod : 0)) : (int) ((($optInTimePeriod > 1) ? 19 * $optInTimePeriod : 0))));
    }

    /**
     * Lookback RVIR (Relative Volatility Index, refined high/low form).
     */
    public static function rvirLookback(int $optInTimePeriod, int $optInStdDevPeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ((int) $optInStdDevPeriod == (
            PHP_INT_MIN
        )) {
            $optInStdDevPeriod = 10;
        }
        elseif ((int) $optInStdDevPeriod < 2 || (int) $optInStdDevPeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::rviLookback($optInTimePeriod, $optInStdDevPeriod);
    }

    /**
     * Lookback RVOL (Relative Volume).
     */
    public static function rvolLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback SI (Wilder Swing Index).
     */
    public static function siLookback(float $optInLimitMove): int {
        if ($optInLimitMove == (-4e+37)) {
            $optInLimitMove = 3;
        }
        elseif (!($optInLimitMove >= 1e-8 && $optInLimitMove <= (3e+37))) {
            return -1;
        }

        return 1;
    }

    /**
     * Lookback SMI (Stochastic Momentum Index).
     */
    public static function smiLookback(int $optInTimePeriod, int $optInFastPeriod, int $optInSlowPeriod, int $optInSignalPeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 13;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 2;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 25;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 9;
        }
        elseif ((int) $optInSignalPeriod < 2 || (int) $optInSignalPeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1 + CTrader_Module_Lookback::emaLookback($optInSlowPeriod) + CTrader_Module_Lookback::emaLookback($optInFastPeriod) + CTrader_Module_Lookback::emaLookback($optInSignalPeriod);
    }

    /**
     * Lookback SQZMOM (Squeeze Momentum and Level).
     */
    public static function sqzMomLookback(int $optInBBPeriod, float $optInNbDev, int $optInKCPeriod, float $optInFactorWide, float $optInFactorNormal, float $optInFactorNarrow): int {
        if ((int) $optInBBPeriod == (
            PHP_INT_MIN
        )) {
            $optInBBPeriod = 20;
        }
        elseif ((int) $optInBBPeriod < 2 || (int) $optInBBPeriod > 100000) {
            return -1;
        }
        if ($optInNbDev == (-4e+37)) {
            $optInNbDev = 2;
        }
        elseif (!($optInNbDev >= 0e0 && $optInNbDev <= (3e+37))) {
            return -1;
        }
        if ((int) $optInKCPeriod == (
            PHP_INT_MIN
        )) {
            $optInKCPeriod = 20;
        }
        elseif ((int) $optInKCPeriod < 2 || (int) $optInKCPeriod > 100000) {
            return -1;
        }
        if ($optInFactorWide == (-4e+37)) {
            $optInFactorWide = 2;
        }
        elseif (!($optInFactorWide >= 0e0 && $optInFactorWide <= (3e+37))) {
            return -1;
        }
        if ($optInFactorNormal == (-4e+37)) {
            $optInFactorNormal = 1.5;
        }
        elseif (!($optInFactorNormal >= 0e0 && $optInFactorNormal <= (3e+37))) {
            return -1;
        }
        if ($optInFactorNarrow == (-4e+37)) {
            $optInFactorNarrow = 1;
        }
        elseif (!($optInFactorNarrow >= 0e0 && $optInFactorNarrow <= (3e+37))) {
            return -1;
        }

        if ($optInFactorNormal > $optInFactorWide || $optInFactorNarrow > $optInFactorNormal) {
            return -1;
        }
        $lookbackTotal = CTrader_Module_Lookback::smaLookback($optInBBPeriod);
        $leg = CTrader_Module_Lookback::stdDevLookback($optInBBPeriod, 1.0);
        if ($leg > $lookbackTotal) {
            $lookbackTotal = $leg;
        }
        $leg = CTrader_Module_Lookback::trueRangeLookback() + CTrader_Module_Lookback::smaLookback($optInKCPeriod);
        if ($leg > $lookbackTotal) {
            $lookbackTotal = $leg;
        }
        $leg = CTrader_Module_Lookback::midPriceLookback($optInKCPeriod) + CTrader_Module_Lookback::linearRegLookback($optInKCPeriod);
        if ($leg > $lookbackTotal) {
            $lookbackTotal = $leg;
        }

        return $lookbackTotal;
    }

    /**
     * Lookback STC (Schaff Trend Cycle).
     */
    public static function stcLookback(int $optInFastPeriod, int $optInSlowPeriod, int $optInCyclePeriod): int {
        if ((int) $optInFastPeriod == (
            PHP_INT_MIN
        )) {
            $optInFastPeriod = 23;
        }
        elseif ((int) $optInFastPeriod < 2 || (int) $optInFastPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSlowPeriod == (
            PHP_INT_MIN
        )) {
            $optInSlowPeriod = 50;
        }
        elseif ((int) $optInSlowPeriod < 2 || (int) $optInSlowPeriod > 100000) {
            return -1;
        }
        if ((int) $optInCyclePeriod == (
            PHP_INT_MIN
        )) {
            $optInCyclePeriod = 10;
        }
        elseif ((int) $optInCyclePeriod < 2 || (int) $optInCyclePeriod > 100000) {
            return -1;
        }
        if ($optInSlowPeriod < $optInFastPeriod) {
            $tempInteger = $optInSlowPeriod;
            $optInSlowPeriod = $optInFastPeriod;
            $optInFastPeriod = $tempInteger;
        }

        return CTrader_Module_Lookback::emaLookback($optInSlowPeriod) + 2 * ($optInCyclePeriod - 1) + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::STC] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::STC] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::STC] == (int) (100000000 + 4) ? (int) (intdiv((5 * 10 + 1), 2) + 3 * ($optInSlowPeriod + 1)) : (int) (intdiv((5 * 19 + 1), 2) + 3 * ($optInSlowPeriod + 1))));
    }

    /**
     * Lookback SUPERTREND (SuperTrend).
     */
    public static function superTrendLookback(int $optInTimePeriod, float $optInMultiplier): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 10;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ($optInMultiplier == (-4e+37)) {
            $optInMultiplier = 3;
        }
        elseif (!($optInMultiplier >= 0e0 && $optInMultiplier <= (3e+37))) {
            return -1;
        }

        return CTrader_Module_Lookback::atrLookback($optInTimePeriod);
    }

    /**
     * Lookback SWAK_2PHP (Swiss Army Knife - Two-Pole High-Pass Filter).
     */
    public static function swak2PhpLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return -1;
        }

        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_2PHP] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_2PHP] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_2PHP] == (int) (100000000 + 4) ? (int) ((intdiv(((10 + 3) * ($optInTimePeriod + 2) + 8), 9))) : (int) ((intdiv(((19 + 3) * ($optInTimePeriod + 2) + 8), 9))));
    }

    /**
     * Lookback SWAK_BP (Swiss Army Knife - Band-Pass Filter).
     */
    public static function swakBpLookback(int $optInTimePeriod, float $optInDelta): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 5 || (int) $optInTimePeriod > 2000) {
            return -1;
        }
        if ($optInDelta == (-4e+37)) {
            $optInDelta = 0.1;
        }
        elseif (!($optInDelta >= 5e-2 && $optInDelta <= 5e-1)) {
            return -1;
        }

        $count4 = (int) ceil((float) (11 * $optInTimePeriod) / (6.0 * $optInDelta));
        $count8 = (int) ceil((float) (20 * $optInTimePeriod) / (6.0 * $optInDelta));

        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_BP] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_BP] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_BP] == (int) (100000000 + 4) ? (int) ($count4) : (int) ($count8));
    }

    /**
     * Lookback SWAK_BUTTER (Swiss Army Knife - Butterworth Filter).
     */
    public static function swakButterLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return -1;
        }

        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_BUTTER] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_BUTTER] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_BUTTER] == (int) (100000000 + 4) ? (int) ((intdiv(((10 + 3) * ($optInTimePeriod + 2) + 8), 9))) : (int) ((intdiv(((19 + 3) * ($optInTimePeriod + 2) + 8), 9))));
    }

    /**
     * Lookback SWAK_GAUSS (Swiss Army Knife - Gaussian Filter).
     */
    public static function swakGaussLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 10000) {
            return -1;
        }

        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_GAUSS] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_GAUSS] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_GAUSS] == (int) (100000000 + 4) ? (int) ((intdiv(((10 + 3) * ($optInTimePeriod + 2) + 8), 9))) : (int) ((intdiv(((19 + 3) * ($optInTimePeriod + 2) + 8), 9))));
    }

    /**
     * Lookback SWAK_HP (Swiss Army Knife - High-Pass Filter).
     */
    public static function swakHpLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 20;
        }
        elseif ((int) $optInTimePeriod < 5 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_HP] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_HP] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::SWAK_HP] == (int) (100000000 + 4) ? (int) (intdiv((10 * $optInTimePeriod + 5), 6)) : (int) (intdiv((19 * $optInTimePeriod + 5), 6)));
    }

    /**
     * Lookback TSI (True Strength Index).
     */
    public static function tsiLookback(int $optInFirstPeriod, int $optInSecondPeriod): int {
        if ((int) $optInFirstPeriod == (
            PHP_INT_MIN
        )) {
            $optInFirstPeriod = 25;
        }
        elseif ((int) $optInFirstPeriod < 2 || (int) $optInFirstPeriod > 100000) {
            return -1;
        }
        if ((int) $optInSecondPeriod == (
            PHP_INT_MIN
        )) {
            $optInSecondPeriod = 13;
        }
        elseif ((int) $optInSecondPeriod < 2 || (int) $optInSecondPeriod > 100000) {
            return -1;
        }

        return 1 + CTrader_Module_Lookback::emaLookback($optInFirstPeriod) + CTrader_Module_Lookback::emaLookback($optInSecondPeriod);
    }

    /**
     * Lookback VHF (Vertical Horizontal Filter).
     */
    public static function vhfLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 28;
        }
        elseif ((int) $optInTimePeriod < 2 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback VIDYA (Variable Index Dynamic Average).
     */
    public static function vidyaLookback(int $optInTimePeriod, int $optInCMOPeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 12;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }
        if ((int) $optInCMOPeriod == (
            PHP_INT_MIN
        )) {
            $optInCMOPeriod = 9;
        }
        elseif ((int) $optInCMOPeriod < 2 || (int) $optInCMOPeriod > 100000) {
            return -1;
        }
        $root = (int) sqrt((float) $optInCMOPeriod);
        if ($optInTimePeriod == 1) {
            return  static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::VIDYA] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::VIDYA] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::VIDYA] == (int) (100000000 + 4) ? (int) (0) : (int) (0));
        }

        return $optInCMOPeriod + (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::VIDYA] <= (int) 100000000 ? (int) static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::VIDYA] : (static::$unstablePeriod[CTrader_Enum_UnstablePeriodFunctionID::VIDYA] == (int) (100000000 + 4) ? (int) (((2 * 4 * ($optInTimePeriod + 1) * $root > 100000000) ? 100000000 : 2 * 4 * ($optInTimePeriod + 1) * $root)) : (int) (((2 * 8 * ($optInTimePeriod + 1) * $root > 100000000) ? 100000000 : 2 * 8 * ($optInTimePeriod + 1) * $root))));
    }

    /**
     * Lookback VORTEX (Vortex Indicator).
     */
    public static function vortexLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 14;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod;
    }

    /**
     * Lookback VWAP (Volume Weighted Average Price).
     */
    public static function vwapLookback(): int {
        return 0;
    }

    /**
     * Lookback VWMA (Volume Weighted Moving Average).
     */
    public static function vwmaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return $optInTimePeriod - 1;
    }

    /**
     * Lookback WAD (Williams' Accumulation/Distribution).
     */
    public static function wadLookback(): int {
        return 0;
    }

    /**
     * Lookback WAVETREND (WaveTrend Oscillator).
     */
    public static function waveTrendLookback(int $optInChannelPeriod, int $optInAveragePeriod, int $optInSignalPeriod): int {
        if ((int) $optInChannelPeriod == (
            PHP_INT_MIN
        )) {
            $optInChannelPeriod = 10;
        }
        elseif ((int) $optInChannelPeriod < 2 || (int) $optInChannelPeriod > 100000) {
            return -1;
        }
        if ((int) $optInAveragePeriod == (
            PHP_INT_MIN
        )) {
            $optInAveragePeriod = 21;
        }
        elseif ((int) $optInAveragePeriod < 1 || (int) $optInAveragePeriod > 100000) {
            return -1;
        }
        if ((int) $optInSignalPeriod == (
            PHP_INT_MIN
        )) {
            $optInSignalPeriod = 4;
        }
        elseif ((int) $optInSignalPeriod < 1 || (int) $optInSignalPeriod > 100000) {
            return -1;
        }

        return CTrader_Module_Lookback::emaLookback($optInChannelPeriod) + CTrader_Module_Lookback::emaLookback($optInChannelPeriod) + CTrader_Module_Lookback::emaLookback($optInAveragePeriod) + CTrader_Module_Lookback::smaLookback($optInSignalPeriod);
    }

    /**
     * Lookback ZIGZAG (Zig Zag).
     */
    public static function zigZagLookback(float $optInSensitivity, int $optInMinTrendLength): int {
        if ($optInSensitivity == (-4e+37)) {
            $optInSensitivity = 5;
        }
        elseif (!($optInSensitivity >= 0e0 && $optInSensitivity <= 1e2)) {
            return -1;
        }
        if ((int) $optInMinTrendLength == (
            PHP_INT_MIN
        )) {
            $optInMinTrendLength = 1;
        }
        elseif ((int) $optInMinTrendLength < 1 || (int) $optInMinTrendLength > 100000) {
            return -1;
        }

        return $optInMinTrendLength;
    }

    /**
     * Lookback ZLEMA (Zero-Lag Exponential Moving Average).
     */
    public static function zlemaLookback(int $optInTimePeriod): int {
        if ((int) $optInTimePeriod == (
            PHP_INT_MIN
        )) {
            $optInTimePeriod = 30;
        }
        elseif ((int) $optInTimePeriod < 1 || (int) $optInTimePeriod > 100000) {
            return -1;
        }

        return intdiv(($optInTimePeriod - 1), 2) + CTrader_Module_Lookback::emaLookback($optInTimePeriod);
    }
    // TA-Lib 0.8.3 port: generated block end
}
