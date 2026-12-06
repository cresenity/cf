<?php

class CTrader {
    const COMPATIBILITY_DEFAULT = 0;

    const COMPATIBILITY_METASTOCK = 1;

    /**
     * @var CTrader_MomentumIndicators
     */
    protected static $momentumIndicators = null;

    /**
     * @var null|CTrader_Module_OverlapStudies
     */
    protected static $overlapStudies = null;

    /**
     * @var bool
     */
    protected static $constructed = false;

    /**
     * @var int
     */
    protected static $outBegIdx;

    /**
     * @var int
     */
    protected static $outNBElement;

    /**
     * Slow Stochastic Relative Strength Index.
     *
     * @param array $real         array of real values
     * @param int   $slowK_Period [OPTIONAL] [DEFAULT 3, SUGGESTED 1-200] Smoothing for making the Slow-K line. Valid range from 1 to 100000, usually set to 3.
     * @param int   $slowK_MAType [OPTIONAL] [DEFAULT TRADER_MA_TYPE_SMA] Type of Moving Average for Slow-K. MovingAverageType::* series of constants should be used.
     * @param int   $slowD_Period [OPTIONAL] [DEFAULT 3, SUGGESTED 1-200] Smoothing for making the Slow-D line. Valid range from 1 to 100000.
     * @param int   $slowD_MAType [OPTIONAL] [DEFAULT TRADER_MA_TYPE_SMA] Type of Moving Average for Slow-D. MovingAverageType::* series of constants should be used.
     *
     * @throws \Exception
     *
     * @return array Returns an array with calculated data. [SlowK => [...], SlowD => [...]]
     */
    public static function slowstochrsi(array $real, int $rsiPeriod = 14, int $fastKPeriod = 5, int $slowK_Period = 3, int $slowK_MAType = CTrader_Enum_MovingAverageType::SMA, int $slowD_Period = 3, int $slowD_MAType = CTrader_Enum_MovingAverageType::SMA): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['SlowK', 'SlowD'], []);
        }
        $endIdx = count($real) - 1;
        $rsi = [];
        self::checkForError(self::getMomentumIndicators()::rsi(0, $endIdx, $real, $rsiPeriod, self::$outBegIdx, self::$outNBElement, $rsi));
        $rsi = array_values($rsi);
        if (!$rsi) {
            return array_fill_keys(['SlowK', 'SlowD'], []);
        }
        $skip += self::$outBegIdx;
        $endIdx = self::verifyArrayCounts([&$rsi]);
        $outSlowK = [];
        $outSlowD = [];
        self::checkForError(self::getMomentumIndicators()::stoch(0, $endIdx, $rsi, $rsi, $rsi, $fastKPeriod, $slowK_Period, $slowK_MAType, $slowD_Period, $slowD_MAType, self::$outBegIdx, self::$outNBElement, $outSlowK, $outSlowD));

        return [
            'SlowK' => self::adjustIndexes($outSlowK, self::$outBegIdx + $skip),
            'SlowD' => self::adjustIndexes($outSlowD, self::$outBegIdx + $skip),
        ];
    }

    protected static function prep() {
        self::$outBegIdx = 0;
        self::$outNBElement = 0;
    }

    /**
     * @throws \CTrader_Exception
     */
    protected static function checkForError(int $returnCode) {
        switch ($returnCode) {
            case CTrader_ReturnCode::SUCCESS:
                return;
            default:
                throw new \CTrader_Exception(CTrader_ReturnCode::getMessage($returnCode), $returnCode);
        }
    }

    /**
     * @return \CTrader_MomentumIndicators
     */
    protected static function getMomentumIndicators() {
        self::prep();
        if (\is_null(self::$momentumIndicators)) {
            self::$momentumIndicators = new CTrader_Module_MomentumIndicators();
            self::$momentumIndicators::construct();
        }

        return self::$momentumIndicators;
    }

    /**
     * @return \CTrader_Module_OverlapStudies
     */
    protected static function getOverlapStudies() {
        self::prep();
        if (\is_null(self::$overlapStudies)) {
            self::$overlapStudies = new CTrader_Module_OverlapStudies();
            self::$overlapStudies::construct();
        }

        return self::$overlapStudies;
    }

    /**
     * Buang NaN di awal input seperti wrapper TA-Lib: mulai dari indeks pertama yang semua inputnya terisi.
     *
     * @param array $inputs referensi ke array input berindeks 0..n-1 dengan panjang sama
     *
     * @return null|int jumlah elemen yang dibuang, null bila tidak ada data tersisa
     */
    protected static function skipLeadingNan(array $inputs) {
        $count = count($inputs[0]);
        $skip = 0;
        while ($skip < $count) {
            foreach ($inputs as $input) {
                if (is_float($input[$skip]) && is_nan($input[$skip])) {
                    $skip++;

                    continue 2;
                }
            }

            break;
        }
        if ($skip >= $count) {
            return null;
        }
        if ($skip > 0) {
            foreach ($inputs as &$input) {
                $input = \array_slice($input, $skip);
            }
        }

        return $skip;
    }

    protected static function adjustIndexes(array $outReal, int $offset): array {
        $newOutReal = [];
        $outReal = \array_values($outReal);
        foreach ($outReal as $index => $inDouble) {
            $newOutReal[$index + $offset] = $inDouble;
        }

        return $newOutReal;
    }

    /**
     * @throws \Exception
     *
     * @return int
     */
    protected static function verifyArrayCounts(array $arrays) {
        $count = count($arrays[0]);
        foreach ($arrays as &$array) {
            if (count($array) !== $count) {
                throw new \CTrader_Exception(CTrader_ReturnCode::getMessage(CTrader_ReturnCode::UNEVEN_PARAMETERS), CTrader_ReturnCode::UNEVEN_PARAMETERS);
            }
            $array = \array_values($array);
        }

        return $count - 1;
    }

    /**
     * Moving Average Convergence/Divergence.
     *
     * @param array $real         array of real values
     * @param int   $fastPeriod   [OPTIONAL] [DEFAULT 12, SUGGESTED 4-200] Number of period for the fast MA. Valid range from 2 to 100000.
     * @param int   $slowPeriod   [OPTIONAL] [DEFAULT 26, SUGGESTED 4-200] Number of period for the slow MA. Valid range from 2 to 100000.
     * @param int   $signalPeriod [OPTIONAL] [DEFAULT 9, SUGGESTED 1-200] Smoothing for the signal line (nb of period). Valid range from 1 to 100000.
     *
     * @throws \Exception
     *
     * @return array Returns an array with calculated data. [MACD => [...], MACDSignal => [...], MACDHist => [...]]
     */
    public static function macd(array $real, int $fastPeriod = 12, int $slowPeriod = 26, int $signalPeriod = 9): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['MACD', 'MACDSignal', 'MACDHist'], []);
        }
        $endIdx = count($real) - 1;
        $outMACD = [];
        $outMACDSignal = [];
        $outMACDHist = [];
        self::checkForError(self::getMomentumIndicators()::macd(0, $endIdx, $real, $fastPeriod, $slowPeriod, $signalPeriod, self::$outBegIdx, self::$outNBElement, $outMACD, $outMACDSignal, $outMACDHist));

        return
            [
                'MACD' => self::adjustIndexes($outMACD, self::$outBegIdx + $skip),
                'MACDSignal' => self::adjustIndexes($outMACDSignal, self::$outBegIdx + $skip),
                'MACDHist' => self::adjustIndexes($outMACDHist, self::$outBegIdx + $skip),
            ];
    }

    /**
     * Simple Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function sma(array $real, int $timePeriod = 30): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $outReal = [];
        self::checkForError(self::getOverlapStudies()::sma(0, count($real) - 1, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    /**
     * Exponential Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function ema(array $real, int $timePeriod = 30): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $outReal = [];
        self::checkForError(self::getOverlapStudies()::ema(0, count($real) - 1, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    /**
     * Weighted Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function wma(array $real, int $timePeriod = 30): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $outReal = [];
        self::checkForError(self::getOverlapStudies()::wma(0, count($real) - 1, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    /**
     * Relative Strength Index.
     *
     * @throws CTrader_Exception
     */
    public static function rsi(array $real, int $timePeriod = 14): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $outReal = [];
        self::checkForError(self::getMomentumIndicators()::rsi(0, count($real) - 1, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    /**
     * Bollinger Bands.
     *
     * @param int $maType salah satu CTrader_Enum_MovingAverageType
     *
     * @throws CTrader_Exception
     *
     * @return array ['UpperBand' => array, 'MiddleBand' => array, 'LowerBand' => array]
     */
    public static function bbands(array $real, int $timePeriod = 20, float $deviationsUp = 2.0, float $deviationsDown = 2.0, int $maType = 0): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['UpperBand', 'MiddleBand', 'LowerBand'], []);
        }
        $outRealUpperBand = [];
        $outRealMiddleBand = [];
        $outRealLowerBand = [];
        self::checkForError(self::getOverlapStudies()::bbands(
            0,
            count($real) - 1,
            $real,
            $timePeriod,
            $deviationsUp,
            $deviationsDown,
            $maType,
            self::$outBegIdx,
            self::$outNBElement,
            $outRealUpperBand,
            $outRealMiddleBand,
            $outRealLowerBand
        ));

        return [
            'UpperBand' => self::adjustIndexes($outRealUpperBand, self::$outBegIdx + $skip),
            'MiddleBand' => self::adjustIndexes($outRealMiddleBand, self::$outBegIdx + $skip),
            'LowerBand' => self::adjustIndexes($outRealLowerBand, self::$outBegIdx + $skip),
        ];
    }

    /**
     * Momentum.
     *
     * @throws CTrader_Exception
     */
    public static function mom(array $real, int $timePeriod = 10): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $outReal = [];
        self::checkForError(self::getMomentumIndicators()::mom(0, count($real) - 1, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    /**
     * Average Directional Movement Index - kekuatan tren, bukan arahnya.
     *
     * @throws CTrader_Exception
     */
    public static function adx(array $high, array $low, array $close, int $timePeriod = 14): array {
        $endIdx = self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::getMomentumIndicators()::adx(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    /**
     * Commodity Channel Index.
     *
     * @throws CTrader_Exception
     */
    public static function cci(array $high, array $low, array $close, int $timePeriod = 14): array {
        $endIdx = self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::getMomentumIndicators()::cci(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    /**
     * Williams %R.
     *
     * @throws CTrader_Exception
     */
    public static function willR(array $high, array $low, array $close, int $timePeriod = 14): array {
        $endIdx = self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::getMomentumIndicators()::willR(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    /**
     * Aroon.
     *
     * Perhatikan urutannya: TA-Lib mengeluarkan Down lebih dulu, baru Up.
     * Menukarnya menghasilkan angka yang tetap masuk akal tetapi terbalik
     * artinya, dan itu tidak akan terlihat sebagai galat.
     *
     * @throws CTrader_Exception
     *
     * @return array ['AroonDown' => array, 'AroonUp' => array]
     */
    public static function aroon(array $high, array $low, int $timePeriod = 14): array {
        $endIdx = self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return array_fill_keys(['AroonDown', 'AroonUp'], []);
        }
        $endIdx = count($high) - 1;
        $outAroonDown = [];
        $outAroonUp = [];
        self::checkForError(self::getMomentumIndicators()::aroon(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outAroonDown, $outAroonUp));

        return [
            'AroonDown' => self::adjustIndexes($outAroonDown, self::$outBegIdx + $skip),
            'AroonUp' => self::adjustIndexes($outAroonUp, self::$outBegIdx + $skip),
        ];
    }

    /**
     * Stochastic - garis SlowK dan SlowD.
     *
     * @throws CTrader_Exception
     *
     * @return array ['SlowK' => array, 'SlowD' => array]
     */
    public static function stoch(array $high, array $low, array $close, int $fastKPeriod = 5, int $slowKPeriod = 3, int $slowDPeriod = 3): array {
        $endIdx = self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['SlowK', 'SlowD'], []);
        }
        $endIdx = count($high) - 1;
        $outSlowK = [];
        $outSlowD = [];
        self::checkForError(self::getMomentumIndicators()::stoch(
            0,
            $endIdx,
            $high,
            $low,
            $close,
            $fastKPeriod,
            $slowKPeriod,
            CTrader_Enum_MovingAverageType::SMA,
            $slowDPeriod,
            CTrader_Enum_MovingAverageType::SMA,
            self::$outBegIdx,
            self::$outNBElement,
            $outSlowK,
            $outSlowD
        ));

        return [
            'SlowK' => self::adjustIndexes($outSlowK, self::$outBegIdx + $skip),
            'SlowD' => self::adjustIndexes($outSlowD, self::$outBegIdx + $skip),
        ];
    }

    /**
     * Rate of Change.
     *
     * @throws CTrader_Exception
     */
    public static function roc(array $real, int $timePeriod = 10): array {
        $real = \array_values($real);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $outReal = [];
        self::checkForError(self::getMomentumIndicators()::roc(0, count($real) - 1, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::adjustIndexes($outReal, self::$outBegIdx + $skip);
    }

    // TA-Lib 0.8.3 port: generated facade begin
    /**
     * Modul TA-Lib yang sudah diinisialisasi.
     *
     * @param string $class
     *
     * @return string
     */
    protected static function module($class) {
        self::prep();
        if (!self::$constructed) {
            CTrader_ModuleAbstract::construct();
            self::$constructed = true;
        }

        return $class;
    }

    /**
     * Output modul berindeks asli input: urut, sebanyak outNBElement, digeser begIdx + NaN yang dilewati.
     *
     * @param int $skip
     *
     * @return array
     */
    protected static function output(array $out, $skip) {
        ksort($out);

        return self::adjustIndexes(\array_slice($out, 0, self::$outNBElement), self::$outBegIdx + $skip);
    }

    /**
     * Accelerator/Decelerator Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function ac(array $high, array $low, int $fastPeriod = 5, int $slowPeriod = 34, int $signalPeriod = 5): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::ac(0, $endIdx, $high, $low, $fastPeriod, $slowPeriod, $signalPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Acceleration Bands.
     *
     * @throws CTrader_Exception
     *
     * @return array ['UpperBand' => array, 'MiddleBand' => array, 'LowerBand' => array]
     */
    public static function accBands(array $high, array $low, array $close, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['UpperBand', 'MiddleBand', 'LowerBand'], []);
        }
        $endIdx = count($high) - 1;
        $outRealUpperBand = [];
        $outRealMiddleBand = [];
        $outRealLowerBand = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::accBands(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outRealUpperBand, $outRealMiddleBand, $outRealLowerBand));

        return [
            'UpperBand' => self::output($outRealUpperBand, $skip),
            'MiddleBand' => self::output($outRealMiddleBand, $skip),
            'LowerBand' => self::output($outRealLowerBand, $skip),
        ];
    }

    /**
     * Vector Trigonometric ACos.
     *
     * @throws CTrader_Exception
     */
    public static function acos(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::acos(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Chaikin A/D Line.
     *
     * @throws CTrader_Exception
     */
    public static function ad(array $high, array $low, array $close, array $volume): array {
        self::verifyArrayCounts([&$high, &$low, &$close, &$volume]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::ad(0, $endIdx, $high, $low, $close, $volume, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Arithmetic Add.
     *
     * @throws CTrader_Exception
     */
    public static function add(array $real0, array $real1): array {
        self::verifyArrayCounts([&$real0, &$real1]);
        $skip = self::skipLeadingNan([&$real0, &$real1]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real0) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::add(0, $endIdx, $real0, $real1, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Chaikin A/D Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function adOsc(array $high, array $low, array $close, array $volume, int $fastPeriod = 3, int $slowPeriod = 10): array {
        self::verifyArrayCounts([&$high, &$low, &$close, &$volume]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::adOsc(0, $endIdx, $high, $low, $close, $volume, $fastPeriod, $slowPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Average Day Range.
     *
     * @throws CTrader_Exception
     */
    public static function adr(array $high, array $low, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::adr(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Average Directional Movement Index Rating.
     *
     * @throws CTrader_Exception
     */
    public static function adxr(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::adxr(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Arnaud Legoux Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function alma(array $real, int $timePeriod = 9, float $sigma = 6.0, float $offset = 0.85): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::alma(0, $endIdx, $real, $timePeriod, $sigma, $offset, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Awesome Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function ao(array $high, array $low, int $fastPeriod = 5, int $slowPeriod = 34): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::ao(0, $endIdx, $high, $low, $fastPeriod, $slowPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Absolute Price Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function apo(array $real, int $fastPeriod = 12, int $slowPeriod = 26, int $maType = 1): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::apo(0, $endIdx, $real, $fastPeriod, $slowPeriod, $maType, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Aroon Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function aroonOsc(array $high, array $low, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::aroonOsc(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Wilder Accumulative Swing Index.
     *
     * @throws CTrader_Exception
     */
    public static function asi(array $open, array $high, array $low, array $close, float $limitMove = 3.0): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::asi(0, $endIdx, $open, $high, $low, $close, $limitMove, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Trigonometric ASin.
     *
     * @throws CTrader_Exception
     */
    public static function asin(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::asin(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Trigonometric ATan.
     *
     * @throws CTrader_Exception
     */
    public static function atan(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::atan(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Average True Range.
     *
     * @throws CTrader_Exception
     */
    public static function atr(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::atr(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Average Deviation.
     *
     * @throws CTrader_Exception
     */
    public static function avgDev(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_PriceTransform::class)::avgDev(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Average Price.
     *
     * @throws CTrader_Exception
     */
    public static function avgPrice(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_PriceTransform::class)::avgPrice(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Bollinger BandWidth.
     *
     * @throws CTrader_Exception
     */
    public static function bbw(array $real, int $timePeriod = 20, float $nbDevUp = 2.0, float $nbDevDn = 2.0, int $maType = 0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::bbw(0, $endIdx, $real, $timePeriod, $nbDevUp, $nbDevDn, $maType, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Beta.
     *
     * @throws CTrader_Exception
     */
    public static function beta(array $real0, array $real1, int $timePeriod = 5): array {
        self::verifyArrayCounts([&$real0, &$real1]);
        $skip = self::skipLeadingNan([&$real0, &$real1]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real0) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::beta(0, $endIdx, $real0, $real1, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Balance Of Power.
     *
     * @throws CTrader_Exception
     */
    public static function bop(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::bop(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Two Crows.
     *
     * @throws CTrader_Exception
     */
    public static function cdl2Crows(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdl2Crows(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Three Black Crows.
     *
     * @throws CTrader_Exception
     */
    public static function cdl3BlackCrows(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdl3BlackCrows(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Three Inside Up/Down.
     *
     * @throws CTrader_Exception
     */
    public static function cdl3Inside(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdl3Inside(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Three-Line Strike.
     *
     * @throws CTrader_Exception
     */
    public static function cdl3LineStrike(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdl3LineStrike(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Three Outside Up/Down.
     *
     * @throws CTrader_Exception
     */
    public static function cdl3Outside(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdl3Outside(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Three Stars In The South.
     *
     * @throws CTrader_Exception
     */
    public static function cdl3StarsInSouth(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdl3StarsInSouth(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Three Advancing White Soldiers.
     *
     * @throws CTrader_Exception
     */
    public static function cdl3WhiteSoldiers(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdl3WhiteSoldiers(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Abandoned Baby.
     *
     * @throws CTrader_Exception
     */
    public static function cdlAbandonedBaby(array $open, array $high, array $low, array $close, float $penetration = 0.3): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlAbandonedBaby(0, $endIdx, $open, $high, $low, $close, $penetration, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Advance Block.
     *
     * @throws CTrader_Exception
     */
    public static function cdlAdvanceBlock(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlAdvanceBlock(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Belt-hold.
     *
     * @throws CTrader_Exception
     */
    public static function cdlBeltHold(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlBeltHold(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Breakaway.
     *
     * @throws CTrader_Exception
     */
    public static function cdlBreakaway(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlBreakaway(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Closing Marubozu.
     *
     * @throws CTrader_Exception
     */
    public static function cdlClosingMarubozu(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlClosingMarubozu(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Concealing Baby Swallow.
     *
     * @throws CTrader_Exception
     */
    public static function cdlConcealBabysWall(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlConcealBabysWall(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Counterattack.
     *
     * @throws CTrader_Exception
     */
    public static function cdlCounterAttack(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlCounterAttack(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Dark Cloud Cover.
     *
     * @throws CTrader_Exception
     */
    public static function cdlDarkCloudCover(array $open, array $high, array $low, array $close, float $penetration = 0.5): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlDarkCloudCover(0, $endIdx, $open, $high, $low, $close, $penetration, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Doji.
     *
     * @throws CTrader_Exception
     */
    public static function cdlDoji(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlDoji(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Doji Star.
     *
     * @throws CTrader_Exception
     */
    public static function cdlDojiStar(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlDojiStar(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Dragonfly Doji.
     *
     * @throws CTrader_Exception
     */
    public static function cdlDragonflyDoji(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlDragonflyDoji(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Engulfing Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlEngulfing(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlEngulfing(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Evening Doji Star.
     *
     * @throws CTrader_Exception
     */
    public static function cdlEveningDojiStar(array $open, array $high, array $low, array $close, float $penetration = 0.3): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlEveningDojiStar(0, $endIdx, $open, $high, $low, $close, $penetration, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Evening Star.
     *
     * @throws CTrader_Exception
     */
    public static function cdlEveningStar(array $open, array $high, array $low, array $close, float $penetration = 0.3): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlEveningStar(0, $endIdx, $open, $high, $low, $close, $penetration, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Up/Down-gap side-by-side white lines.
     *
     * @throws CTrader_Exception
     */
    public static function cdlGapSideSideWhite(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlGapSideSideWhite(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Gravestone Doji.
     *
     * @throws CTrader_Exception
     */
    public static function cdlGravestoneDoji(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlGravestoneDoji(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Hammer.
     *
     * @throws CTrader_Exception
     */
    public static function cdlHammer(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlHammer(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Hanging Man.
     *
     * @throws CTrader_Exception
     */
    public static function cdlHangingMan(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlHangingMan(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Harami Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlHarami(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlHarami(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Harami Cross Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlHaramiCross(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlHaramiCross(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * High-Wave Candle.
     *
     * @throws CTrader_Exception
     */
    public static function cdlHighWave(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlHighWave(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Hikkake Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlHikkake(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlHikkake(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Modified Hikkake Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlHikkakeMod(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlHikkakeMod(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Homing Pigeon.
     *
     * @throws CTrader_Exception
     */
    public static function cdlHomingPigeon(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlHomingPigeon(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Identical Three Crows.
     *
     * @throws CTrader_Exception
     */
    public static function cdlIdentical3Crows(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlIdentical3Crows(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * In-Neck Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlInNeck(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlInNeck(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Inverted Hammer.
     *
     * @throws CTrader_Exception
     */
    public static function cdlInvertedHammer(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlInvertedHammer(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Kicking.
     *
     * @throws CTrader_Exception
     */
    public static function cdlKicking(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlKicking(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Kicking - bull/bear determined by the longer marubozu.
     *
     * @throws CTrader_Exception
     */
    public static function cdlKickingByLength(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlKickingByLength(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Ladder Bottom.
     *
     * @throws CTrader_Exception
     */
    public static function cdlLadderBottom(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlLadderBottom(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Long Legged Doji.
     *
     * @throws CTrader_Exception
     */
    public static function cdlLongLeggedDoji(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlLongLeggedDoji(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Long Line Candle.
     *
     * @throws CTrader_Exception
     */
    public static function cdlLongLine(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlLongLine(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Marubozu.
     *
     * @throws CTrader_Exception
     */
    public static function cdlMarubozu(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlMarubozu(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Matching Low.
     *
     * @throws CTrader_Exception
     */
    public static function cdlMatchingLow(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlMatchingLow(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Mat Hold.
     *
     * @throws CTrader_Exception
     */
    public static function cdlMatHold(array $open, array $high, array $low, array $close, float $penetration = 0.5): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlMatHold(0, $endIdx, $open, $high, $low, $close, $penetration, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Morning Doji Star.
     *
     * @throws CTrader_Exception
     */
    public static function cdlMorningDojiStar(array $open, array $high, array $low, array $close, float $penetration = 0.3): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlMorningDojiStar(0, $endIdx, $open, $high, $low, $close, $penetration, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Morning Star.
     *
     * @throws CTrader_Exception
     */
    public static function cdlMorningStar(array $open, array $high, array $low, array $close, float $penetration = 0.3): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlMorningStar(0, $endIdx, $open, $high, $low, $close, $penetration, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * On-Neck Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlOnNeck(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlOnNeck(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Piercing Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlPiercing(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlPiercing(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Rickshaw Man.
     *
     * @throws CTrader_Exception
     */
    public static function cdlRickshawMan(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlRickshawMan(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Rising/Falling Three Methods.
     *
     * @throws CTrader_Exception
     */
    public static function cdlRiseFall3Methods(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlRiseFall3Methods(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Separating Lines.
     *
     * @throws CTrader_Exception
     */
    public static function cdlSeparatingLines(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlSeparatingLines(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Shooting Star.
     *
     * @throws CTrader_Exception
     */
    public static function cdlShootingStar(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlShootingStar(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Short Line Candle.
     *
     * @throws CTrader_Exception
     */
    public static function cdlShortLine(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlShortLine(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Spinning Top.
     *
     * @throws CTrader_Exception
     */
    public static function cdlSpinningTop(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlSpinningTop(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Stalled Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlStalledPattern(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlStalledPattern(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Stick Sandwich.
     *
     * @throws CTrader_Exception
     */
    public static function cdlStickSandwich(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlStickSandwich(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Takuri (Dragonfly Doji with very long lower shadow).
     *
     * @throws CTrader_Exception
     */
    public static function cdlTakuri(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlTakuri(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Tasuki Gap.
     *
     * @throws CTrader_Exception
     */
    public static function cdlTasukiGap(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlTasukiGap(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Thrusting Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlThrusting(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlThrusting(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Tristar Pattern.
     *
     * @throws CTrader_Exception
     */
    public static function cdlTristar(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlTristar(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Unique 3 River.
     *
     * @throws CTrader_Exception
     */
    public static function cdlUnique3River(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlUnique3River(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Upside Gap Two Crows.
     *
     * @throws CTrader_Exception
     */
    public static function cdlUpsideGap2Crows(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlUpsideGap2Crows(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Upside/Downside Gap Three Methods.
     *
     * @throws CTrader_Exception
     */
    public static function cdlXSideGap3Methods(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_PatternRecognition::class)::cdlXSideGap3Methods(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Vector Ceil.
     *
     * @throws CTrader_Exception
     */
    public static function ceil(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::ceil(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Center of Gravity Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function cg(array $real, int $timePeriod = 10): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::cg(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Choppiness Index.
     *
     * @throws CTrader_Exception
     */
    public static function chop(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::chop(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Choppiness Index (True Range Box).
     *
     * @throws CTrader_Exception
     */
    public static function chopTr(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::chopTr(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Chande Kroll Stop.
     *
     * @throws CTrader_Exception
     *
     * @return array ['HighStop' => array, 'LowStop' => array]
     */
    public static function cksp(array $high, array $low, array $close, int $timePeriod = 10, float $multiplier = 1.0, int $stopPeriod = 9): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['HighStop', 'LowStop'], []);
        }
        $endIdx = count($high) - 1;
        $outHighStop = [];
        $outLowStop = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::cksp(0, $endIdx, $high, $low, $close, $timePeriod, $multiplier, $stopPeriod, self::$outBegIdx, self::$outNBElement, $outHighStop, $outLowStop));

        return [
            'HighStop' => self::output($outHighStop, $skip),
            'LowStop' => self::output($outLowStop, $skip),
        ];
    }

    /**
     * Chaikin Money Flow.
     *
     * @throws CTrader_Exception
     */
    public static function cmf(array $high, array $low, array $close, array $volume, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$high, &$low, &$close, &$volume]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::cmf(0, $endIdx, $high, $low, $close, $volume, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Chande Momentum Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function cmo(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::cmo(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Chande Momentum Oscillator (Unsmoothed).
     *
     * @throws CTrader_Exception
     */
    public static function cmoU(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::cmoU(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Coppock Curve.
     *
     * @throws CTrader_Exception
     */
    public static function coppock(array $real, int $wMAPeriod = 10, int $rOC1Period = 11, int $rOC2Period = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::coppock(0, $endIdx, $real, $wMAPeriod, $rOC1Period, $rOC2Period, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Pearson's Correlation Coefficient (r).
     *
     * @throws CTrader_Exception
     */
    public static function correl(array $real0, array $real1, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real0, &$real1]);
        $skip = self::skipLeadingNan([&$real0, &$real1]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real0) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::correl(0, $endIdx, $real0, $real1, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Trigonometric Cos.
     *
     * @throws CTrader_Exception
     */
    public static function cos(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::cos(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Trigonometric Cosh.
     *
     * @throws CTrader_Exception
     */
    public static function cosh(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::cosh(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Connors Relative Strength Index.
     *
     * @throws CTrader_Exception
     */
    public static function crsi(array $real, int $timePeriod = 3, int $streakPeriod = 2, int $rankPeriod = 100): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::crsi(0, $endIdx, $real, $timePeriod, $streakPeriod, $rankPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Correlation Trend Indicator.
     *
     * @throws CTrader_Exception
     */
    public static function cti(array $real, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::cti(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Cumulative Sum.
     *
     * @throws CTrader_Exception
     */
    public static function cumSum(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::cumSum(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Chaikin's Volatility.
     *
     * @throws CTrader_Exception
     */
    public static function cvi(array $high, array $low, int $timePeriod = 10, int $rOCPeriod = 10): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::cvi(0, $endIdx, $high, $low, $timePeriod, $rOCPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Double Exponential Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function dema(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::dema(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Arithmetic Div.
     *
     * @throws CTrader_Exception
     */
    public static function div(array $real0, array $real1): array {
        self::verifyArrayCounts([&$real0, &$real1]);
        $skip = self::skipLeadingNan([&$real0, &$real1]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real0) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::div(0, $endIdx, $real0, $real1, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Donchian Channels.
     *
     * @throws CTrader_Exception
     *
     * @return array ['UpperBand' => array, 'MiddleBand' => array, 'LowerBand' => array]
     */
    public static function donchian(array $high, array $low, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return array_fill_keys(['UpperBand', 'MiddleBand', 'LowerBand'], []);
        }
        $endIdx = count($high) - 1;
        $outRealUpperBand = [];
        $outRealMiddleBand = [];
        $outRealLowerBand = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::donchian(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outRealUpperBand, $outRealMiddleBand, $outRealLowerBand));

        return [
            'UpperBand' => self::output($outRealUpperBand, $skip),
            'MiddleBand' => self::output($outRealMiddleBand, $skip),
            'LowerBand' => self::output($outRealLowerBand, $skip),
        ];
    }

    /**
     * Derivative Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function dOsc(array $real, int $timePeriod = 14, int $firstPeriod = 5, int $secondPeriod = 3, int $signalPeriod = 9): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::dOsc(0, $endIdx, $real, $timePeriod, $firstPeriod, $secondPeriod, $signalPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Detrended Price Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function dpo(array $real, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::dpo(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Directional Movement Index.
     *
     * @throws CTrader_Exception
     */
    public static function dx(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::dx(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Elder's Force Index.
     *
     * @throws CTrader_Exception
     */
    public static function efi(array $close, array $volume, int $timePeriod = 13): array {
        self::verifyArrayCounts([&$close, &$volume]);
        $skip = self::skipLeadingNan([&$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($close) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::efi(0, $endIdx, $close, $volume, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Arms Ease of Movement.
     *
     * @throws CTrader_Exception
     */
    public static function emv(array $high, array $low, array $volume, int $timePeriod = 14, float $volumeDivisor = 10000.0): array {
        self::verifyArrayCounts([&$high, &$low, &$volume]);
        $skip = self::skipLeadingNan([&$high, &$low, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::emv(0, $endIdx, $high, $low, $volume, $timePeriod, $volumeDivisor, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Kaufman Efficiency Ratio.
     *
     * @throws CTrader_Exception
     */
    public static function er(array $real, int $timePeriod = 10): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::er(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Elder Ray Index (Bull Power / Bear Power).
     *
     * @throws CTrader_Exception
     *
     * @return array ['BullPower' => array, 'BearPower' => array]
     */
    public static function eri(array $high, array $low, array $close, int $timePeriod = 13): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['BullPower', 'BearPower'], []);
        }
        $endIdx = count($high) - 1;
        $outBullPower = [];
        $outBearPower = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::eri(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outBullPower, $outBearPower));

        return [
            'BullPower' => self::output($outBullPower, $skip),
            'BearPower' => self::output($outBearPower, $skip),
        ];
    }

    /**
     * Vector Arithmetic Exp.
     *
     * @throws CTrader_Exception
     */
    public static function exp(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::exp(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Fisher Transform.
     *
     * @throws CTrader_Exception
     *
     * @return array ['Fisher' => array, 'Trigger' => array]
     */
    public static function fisher(array $high, array $low, int $timePeriod = 10): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return array_fill_keys(['Fisher', 'Trigger'], []);
        }
        $endIdx = count($high) - 1;
        $outFisher = [];
        $outTrigger = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::fisher(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outFisher, $outTrigger));

        return [
            'Fisher' => self::output($outFisher, $skip),
            'Trigger' => self::output($outTrigger, $skip),
        ];
    }

    /**
     * Vector Floor.
     *
     * @throws CTrader_Exception
     */
    public static function floor(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::floor(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Forecast Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function fOsc(array $real, int $timePeriod = 5): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::fOsc(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Williams Fractal.
     *
     * @throws CTrader_Exception
     *
     * @return array ['SwingHigh' => array, 'SwingLow' => array]
     */
    public static function fractal(array $high, array $low, int $leftBars = 2, int $rightBars = 2): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return array_fill_keys(['SwingHigh', 'SwingLow'], []);
        }
        $endIdx = count($high) - 1;
        $outSwingHigh = [];
        $outSwingLow = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::fractal(0, $endIdx, $high, $low, $leftBars, $rightBars, self::$outBegIdx, self::$outNBElement, $outSwingHigh, $outSwingLow));

        return [
            'SwingHigh' => self::output($outSwingHigh, $skip),
            'SwingLow' => self::output($outSwingLow, $skip),
        ];
    }

    /**
     * Fractal Adaptive Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function frama(array $high, array $low, int $timePeriod = 16): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::frama(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Heikin-Ashi Candles.
     *
     * @throws CTrader_Exception
     *
     * @return array ['HAOpen' => array, 'HAHigh' => array, 'HALow' => array, 'HAClose' => array]
     */
    public static function ha(array $open, array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['HAOpen', 'HAHigh', 'HALow', 'HAClose'], []);
        }
        $endIdx = count($open) - 1;
        $outHAOpen = [];
        $outHAHigh = [];
        $outHALow = [];
        $outHAClose = [];
        self::checkForError(self::module(CTrader_Module_PriceTransform::class)::ha(0, $endIdx, $open, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outHAOpen, $outHAHigh, $outHALow, $outHAClose));

        return [
            'HAOpen' => self::output($outHAOpen, $skip),
            'HAHigh' => self::output($outHAHigh, $skip),
            'HALow' => self::output($outHALow, $skip),
            'HAClose' => self::output($outHAClose, $skip),
        ];
    }

    /**
     * Hull Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function hma(array $real, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::hma(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Hilbert Transform - Dominant Cycle Period.
     *
     * @throws CTrader_Exception
     */
    public static function htDcPeriod(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_CycleIndicators::class)::htDcPeriod(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Hilbert Transform - Dominant Cycle Phase.
     *
     * @throws CTrader_Exception
     */
    public static function htDcPhase(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_CycleIndicators::class)::htDcPhase(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Hilbert Transform - Phasor Components.
     *
     * @throws CTrader_Exception
     *
     * @return array ['InPhase' => array, 'Quadrature' => array]
     */
    public static function htPhasor(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['InPhase', 'Quadrature'], []);
        }
        $endIdx = count($real) - 1;
        $outInPhase = [];
        $outQuadrature = [];
        self::checkForError(self::module(CTrader_Module_CycleIndicators::class)::htPhasor(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outInPhase, $outQuadrature));

        return [
            'InPhase' => self::output($outInPhase, $skip),
            'Quadrature' => self::output($outQuadrature, $skip),
        ];
    }

    /**
     * Hilbert Transform - SineWave.
     *
     * @throws CTrader_Exception
     *
     * @return array ['Sine' => array, 'LeadSine' => array]
     */
    public static function htSine(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['Sine', 'LeadSine'], []);
        }
        $endIdx = count($real) - 1;
        $outSine = [];
        $outLeadSine = [];
        self::checkForError(self::module(CTrader_Module_CycleIndicators::class)::htSine(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outSine, $outLeadSine));

        return [
            'Sine' => self::output($outSine, $skip),
            'LeadSine' => self::output($outLeadSine, $skip),
        ];
    }

    /**
     * Hilbert Transform - Instantaneous Trendline.
     *
     * @throws CTrader_Exception
     */
    public static function htTrendline(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::htTrendline(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Hilbert Transform - Trend vs Cycle Mode.
     *
     * @throws CTrader_Exception
     */
    public static function htTrendMode(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_CycleIndicators::class)::htTrendMode(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Internal Bar Strength.
     *
     * @throws CTrader_Exception
     */
    public static function ibs(array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::ibs(0, $endIdx, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Ichimoku Kinko Hyo.
     *
     * @throws CTrader_Exception
     *
     * @return array ['TenkanSen' => array, 'KijunSen' => array, 'SenkouSpanA' => array, 'SenkouSpanB' => array]
     */
    public static function ichimoku(array $high, array $low, int $tenkanPeriod = 9, int $kijunPeriod = 26, int $senkouBPeriod = 52): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return array_fill_keys(['TenkanSen', 'KijunSen', 'SenkouSpanA', 'SenkouSpanB'], []);
        }
        $endIdx = count($high) - 1;
        $outTenkanSen = [];
        $outKijunSen = [];
        $outSenkouSpanA = [];
        $outSenkouSpanB = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::ichimoku(0, $endIdx, $high, $low, $tenkanPeriod, $kijunPeriod, $senkouBPeriod, self::$outBegIdx, self::$outNBElement, $outTenkanSen, $outKijunSen, $outSenkouSpanA, $outSenkouSpanB));

        return [
            'TenkanSen' => self::output($outTenkanSen, $skip),
            'KijunSen' => self::output($outKijunSen, $skip),
            'SenkouSpanA' => self::output($outSenkouSpanA, $skip),
            'SenkouSpanB' => self::output($outSenkouSpanB, $skip),
        ];
    }

    /**
     * Intraday Momentum Index.
     *
     * @throws CTrader_Exception
     */
    public static function imi(array $open, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$open, &$close]);
        $skip = self::skipLeadingNan([&$open, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::imi(0, $endIdx, $open, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Kaufman Adaptive Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function kama(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::kama(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Keltner Channels.
     *
     * @throws CTrader_Exception
     *
     * @return array ['UpperBand' => array, 'MiddleBand' => array, 'LowerBand' => array]
     */
    public static function kc(array $high, array $low, array $close, int $timePeriod = 20, int $aTRPeriod = 10, float $nbDev = 2.0): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['UpperBand', 'MiddleBand', 'LowerBand'], []);
        }
        $endIdx = count($high) - 1;
        $outRealUpperBand = [];
        $outRealMiddleBand = [];
        $outRealLowerBand = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::kc(0, $endIdx, $high, $low, $close, $timePeriod, $aTRPeriod, $nbDev, self::$outBegIdx, self::$outNBElement, $outRealUpperBand, $outRealMiddleBand, $outRealLowerBand));

        return [
            'UpperBand' => self::output($outRealUpperBand, $skip),
            'MiddleBand' => self::output($outRealMiddleBand, $skip),
            'LowerBand' => self::output($outRealLowerBand, $skip),
        ];
    }

    /**
     * KDJ Stochastic.
     *
     * @throws CTrader_Exception
     *
     * @return array ['K' => array, 'D' => array, 'J' => array]
     */
    public static function kdj(array $high, array $low, array $close, int $fastKPeriod = 9, int $slowKPeriod = 3, int $slowKMAType = 13, int $slowDPeriod = 3, int $slowDMAType = 13): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['K', 'D', 'J'], []);
        }
        $endIdx = count($high) - 1;
        $outK = [];
        $outD = [];
        $outJ = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::kdj(0, $endIdx, $high, $low, $close, $fastKPeriod, $slowKPeriod, $slowKMAType, $slowDPeriod, $slowDMAType, self::$outBegIdx, self::$outNBElement, $outK, $outD, $outJ));

        return [
            'K' => self::output($outK, $skip),
            'D' => self::output($outD, $skip),
            'J' => self::output($outJ, $skip),
        ];
    }

    /**
     * Know Sure Thing (Pring).
     *
     * @throws CTrader_Exception
     *
     * @return array ['KST' => array, 'KSTSignal' => array]
     */
    public static function kst(array $real, int $rOC1Period = 10, int $rOC2Period = 15, int $rOC3Period = 20, int $rOC4Period = 30, int $sMA1Period = 10, int $sMA2Period = 10, int $sMA3Period = 10, int $sMA4Period = 15, int $signalPeriod = 9): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['KST', 'KSTSignal'], []);
        }
        $endIdx = count($real) - 1;
        $outKST = [];
        $outKSTSignal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::kst(0, $endIdx, $real, $rOC1Period, $rOC2Period, $rOC3Period, $rOC4Period, $sMA1Period, $sMA2Period, $sMA3Period, $sMA4Period, $signalPeriod, self::$outBegIdx, self::$outNBElement, $outKST, $outKSTSignal));

        return [
            'KST' => self::output($outKST, $skip),
            'KSTSignal' => self::output($outKSTSignal, $skip),
        ];
    }

    /**
     * Know Sure Thing with controllable MA type.
     *
     * @throws CTrader_Exception
     *
     * @return array ['KST' => array, 'KSTSignal' => array]
     */
    public static function kstExt(array $real, int $rOC1Period = 10, int $rOC2Period = 15, int $rOC3Period = 20, int $rOC4Period = 30, int $mA1Period = 10, int $mA2Period = 10, int $mA3Period = 10, int $mA4Period = 15, int $signalPeriod = 9, int $rOCMAType = 0, int $signalMAType = 0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['KST', 'KSTSignal'], []);
        }
        $endIdx = count($real) - 1;
        $outKST = [];
        $outKSTSignal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::kstExt(0, $endIdx, $real, $rOC1Period, $rOC2Period, $rOC3Period, $rOC4Period, $mA1Period, $mA2Period, $mA3Period, $mA4Period, $signalPeriod, $rOCMAType, $signalMAType, self::$outBegIdx, self::$outNBElement, $outKST, $outKSTSignal));

        return [
            'KST' => self::output($outKST, $skip),
            'KSTSignal' => self::output($outKSTSignal, $skip),
        ];
    }

    /**
     * Rolling Excess Kurtosis.
     *
     * @throws CTrader_Exception
     */
    public static function kurtosis(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::kurtosis(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Klinger Volume Oscillator.
     *
     * @throws CTrader_Exception
     *
     * @return array ['KVO' => array, 'KVOSignal' => array]
     */
    public static function kvo(array $high, array $low, array $close, array $volume, int $fastPeriod = 34, int $slowPeriod = 55, int $signalPeriod = 13): array {
        self::verifyArrayCounts([&$high, &$low, &$close, &$volume]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close, &$volume]);
        if ($skip === null) {
            return array_fill_keys(['KVO', 'KVOSignal'], []);
        }
        $endIdx = count($high) - 1;
        $outKVO = [];
        $outKVOSignal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::kvo(0, $endIdx, $high, $low, $close, $volume, $fastPeriod, $slowPeriod, $signalPeriod, self::$outBegIdx, self::$outNBElement, $outKVO, $outKVOSignal));

        return [
            'KVO' => self::output($outKVO, $skip),
            'KVOSignal' => self::output($outKVOSignal, $skip),
        ];
    }

    /**
     * Linear Regression.
     *
     * @throws CTrader_Exception
     */
    public static function linearReg(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::linearReg(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Linear Regression Angle.
     *
     * @throws CTrader_Exception
     */
    public static function linearRegAngle(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::linearRegAngle(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Linear Regression Intercept.
     *
     * @throws CTrader_Exception
     */
    public static function linearRegIntercept(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::linearRegIntercept(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Linear Regression Slope.
     *
     * @throws CTrader_Exception
     */
    public static function linearRegSlope(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::linearRegSlope(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Log Natural.
     *
     * @throws CTrader_Exception
     */
    public static function ln(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::ln(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Log10.
     *
     * @throws CTrader_Exception
     */
    public static function log10(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::log10(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Moving average.
     *
     * @throws CTrader_Exception
     */
    public static function movingAverage(array $real, int $timePeriod = 30, int $maType = 0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::movingAverage(0, $endIdx, $real, $timePeriod, $maType, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * MACD with controllable MA type.
     *
     * @throws CTrader_Exception
     *
     * @return array ['MACD' => array, 'MACDSignal' => array, 'MACDHist' => array]
     */
    public static function macdExt(array $real, int $fastPeriod = 12, int $fastMAType = 0, int $slowPeriod = 26, int $slowMAType = 0, int $signalPeriod = 9, int $signalMAType = 0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['MACD', 'MACDSignal', 'MACDHist'], []);
        }
        $endIdx = count($real) - 1;
        $outMACD = [];
        $outMACDSignal = [];
        $outMACDHist = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::macdExt(0, $endIdx, $real, $fastPeriod, $fastMAType, $slowPeriod, $slowMAType, $signalPeriod, $signalMAType, self::$outBegIdx, self::$outNBElement, $outMACD, $outMACDSignal, $outMACDHist));

        return [
            'MACD' => self::output($outMACD, $skip),
            'MACDSignal' => self::output($outMACDSignal, $skip),
            'MACDHist' => self::output($outMACDHist, $skip),
        ];
    }

    /**
     * Moving Average Convergence/Divergence Fix 12/26.
     *
     * @throws CTrader_Exception
     *
     * @return array ['MACD' => array, 'MACDSignal' => array, 'MACDHist' => array]
     */
    public static function macdFix(array $real, int $signalPeriod = 9): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['MACD', 'MACDSignal', 'MACDHist'], []);
        }
        $endIdx = count($real) - 1;
        $outMACD = [];
        $outMACDSignal = [];
        $outMACDHist = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::macdFix(0, $endIdx, $real, $signalPeriod, self::$outBegIdx, self::$outNBElement, $outMACD, $outMACDSignal, $outMACDHist));

        return [
            'MACD' => self::output($outMACD, $skip),
            'MACDSignal' => self::output($outMACDSignal, $skip),
            'MACDHist' => self::output($outMACDHist, $skip),
        ];
    }

    /**
     * MESA Adaptive Moving Average.
     *
     * @throws CTrader_Exception
     *
     * @return array ['MAMA' => array, 'FAMA' => array]
     */
    public static function mama(array $real, float $fastLimit = 0.5, float $slowLimit = 0.05): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['MAMA', 'FAMA'], []);
        }
        $endIdx = count($real) - 1;
        $outMAMA = [];
        $outFAMA = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::mama(0, $endIdx, $real, $fastLimit, $slowLimit, self::$outBegIdx, self::$outNBElement, $outMAMA, $outFAMA));

        return [
            'MAMA' => self::output($outMAMA, $skip),
            'FAMA' => self::output($outFAMA, $skip),
        ];
    }

    /**
     * Market Facilitation Index.
     *
     * @throws CTrader_Exception
     */
    public static function marketFi(array $high, array $low, array $volume): array {
        self::verifyArrayCounts([&$high, &$low, &$volume]);
        $skip = self::skipLeadingNan([&$high, &$low, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::marketFi(0, $endIdx, $high, $low, $volume, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Mass Index.
     *
     * @throws CTrader_Exception
     */
    public static function massi(array $high, array $low, int $fastPeriod = 9, int $slowPeriod = 25): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::massi(0, $endIdx, $high, $low, $fastPeriod, $slowPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Moving average with variable period.
     *
     * @throws CTrader_Exception
     */
    public static function movingAverageVariablePeriod(array $real, array $periods, int $minPeriod = 2, int $maxPeriod = 30, int $maType = 0): array {
        self::verifyArrayCounts([&$real, &$periods]);
        $skip = self::skipLeadingNan([&$real, &$periods]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::movingAverageVariablePeriod(0, $endIdx, $real, $periods, $minPeriod, $maxPeriod, $maType, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Highest value over a specified period.
     *
     * @throws CTrader_Exception
     */
    public static function max(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::max(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Index of highest value over a specified period.
     *
     * @throws CTrader_Exception
     */
    public static function maxIndex(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::maxIndex(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * McGinley Dynamic.
     *
     * @throws CTrader_Exception
     */
    public static function mcgd(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::mcgd(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Rolling Median.
     *
     * @throws CTrader_Exception
     */
    public static function median(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::median(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Median Price.
     *
     * @throws CTrader_Exception
     */
    public static function medPrice(array $high, array $low): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_PriceTransform::class)::medPrice(0, $endIdx, $high, $low, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Money Flow Index.
     *
     * @throws CTrader_Exception
     */
    public static function mfi(array $high, array $low, array $close, array $volume, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close, &$volume]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::mfi(0, $endIdx, $high, $low, $close, $volume, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * MidPoint over period.
     *
     * @throws CTrader_Exception
     */
    public static function midPoint(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::midPoint(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Midpoint Price over period.
     *
     * @throws CTrader_Exception
     */
    public static function midPrice(array $high, array $low, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::midPrice(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Lowest value over a specified period.
     *
     * @throws CTrader_Exception
     */
    public static function min(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::min(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Index of lowest value over a specified period.
     *
     * @throws CTrader_Exception
     */
    public static function minIndex(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outInteger = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::minIndex(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outInteger));

        return self::output($outInteger, $skip);
    }

    /**
     * Lowest and highest values over a specified period.
     *
     * @throws CTrader_Exception
     *
     * @return array ['Min' => array, 'Max' => array]
     */
    public static function minMax(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['Min', 'Max'], []);
        }
        $endIdx = count($real) - 1;
        $outMin = [];
        $outMax = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::minMax(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outMin, $outMax));

        return [
            'Min' => self::output($outMin, $skip),
            'Max' => self::output($outMax, $skip),
        ];
    }

    /**
     * Indexes of lowest and highest values over a specified period.
     *
     * @throws CTrader_Exception
     *
     * @return array ['MinIdx' => array, 'MaxIdx' => array]
     */
    public static function minMaxIndex(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['MinIdx', 'MaxIdx'], []);
        }
        $endIdx = count($real) - 1;
        $outMinIdx = [];
        $outMaxIdx = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::minMaxIndex(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outMinIdx, $outMaxIdx));

        return [
            'MinIdx' => self::output($outMinIdx, $skip),
            'MaxIdx' => self::output($outMaxIdx, $skip),
        ];
    }

    /**
     * Minus Directional Indicator.
     *
     * @throws CTrader_Exception
     */
    public static function minusDI(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::minusDI(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Minus Directional Movement.
     *
     * @throws CTrader_Exception
     */
    public static function minusDM(array $high, array $low, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::minusDM(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Arithmetic Mult.
     *
     * @throws CTrader_Exception
     */
    public static function mult(array $real0, array $real1): array {
        self::verifyArrayCounts([&$real0, &$real1]);
        $skip = self::skipLeadingNan([&$real0, &$real1]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real0) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::mult(0, $endIdx, $real0, $real1, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Normalized Average True Range.
     *
     * @throws CTrader_Exception
     */
    public static function natr(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::natr(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Negative Volume Index.
     *
     * @throws CTrader_Exception
     */
    public static function nvi(array $close, array $volume): array {
        self::verifyArrayCounts([&$close, &$volume]);
        $skip = self::skipLeadingNan([&$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($close) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::nvi(0, $endIdx, $close, $volume, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * On Balance Volume.
     *
     * @throws CTrader_Exception
     */
    public static function obv(array $real, array $volume): array {
        self::verifyArrayCounts([&$real, &$volume]);
        $skip = self::skipLeadingNan([&$real, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::obv(0, $endIdx, $real, $volume, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Bollinger Bands %B.
     *
     * @throws CTrader_Exception
     */
    public static function percentB(array $real, int $timePeriod = 20, float $nbDevUp = 2.0, float $nbDevDn = 2.0, int $maType = 0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::percentB(0, $endIdx, $real, $timePeriod, $nbDevUp, $nbDevDn, $maType, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Percentile (nearest rank).
     *
     * @throws CTrader_Exception
     */
    public static function percentile(array $real, int $timePeriod = 100, float $percentile = 50.0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::percentile(0, $endIdx, $real, $timePeriod, $percentile, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Percent Rank.
     *
     * @throws CTrader_Exception
     */
    public static function percentRank(array $real, int $timePeriod = 100): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::percentRank(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Plus Directional Indicator.
     *
     * @throws CTrader_Exception
     */
    public static function plusDI(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::plusDI(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Plus Directional Movement.
     *
     * @throws CTrader_Exception
     */
    public static function plusDM(array $high, array $low, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::plusDM(0, $endIdx, $high, $low, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Percentage Price Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function ppo(array $real, int $fastPeriod = 12, int $slowPeriod = 26, int $maType = 1): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::ppo(0, $endIdx, $real, $fastPeriod, $slowPeriod, $maType, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Premier Stochastic Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function pso(array $high, array $low, array $close, int $fastKPeriod = 8, int $eMAPeriod = 5): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::pso(0, $endIdx, $high, $low, $close, $fastKPeriod, $eMAPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Positive Volume Index.
     *
     * @throws CTrader_Exception
     */
    public static function pvi(array $close, array $volume): array {
        self::verifyArrayCounts([&$close, &$volume]);
        $skip = self::skipLeadingNan([&$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($close) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::pvi(0, $endIdx, $close, $volume, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Percentage Volume Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function pvo(array $volume, int $fastPeriod = 12, int $slowPeriod = 26, int $maType = 1): array {
        self::verifyArrayCounts([&$volume]);
        $skip = self::skipLeadingNan([&$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($volume) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::pvo(0, $endIdx, $volume, $fastPeriod, $slowPeriod, $maType, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Price Volume Trend.
     *
     * @throws CTrader_Exception
     */
    public static function pvt(array $close, array $volume): array {
        self::verifyArrayCounts([&$close, &$volume]);
        $skip = self::skipLeadingNan([&$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($close) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::pvt(0, $endIdx, $close, $volume, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Qstick.
     *
     * @throws CTrader_Exception
     */
    public static function qStick(array $open, array $close, int $timePeriod = 10): array {
        self::verifyArrayCounts([&$open, &$close]);
        $skip = self::skipLeadingNan([&$open, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::qStick(0, $endIdx, $open, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Wilder's Smoothed Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function rma(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::rma(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Rate of change Percentage: (price-prevPrice)/prevPrice.
     *
     * @throws CTrader_Exception
     */
    public static function rocP(array $real, int $timePeriod = 10): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::rocP(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Rate of change ratio: (price/prevPrice).
     *
     * @throws CTrader_Exception
     */
    public static function rocR(array $real, int $timePeriod = 10): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::rocR(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Rate of change ratio 100 scale: (price/prevPrice)*100.
     *
     * @throws CTrader_Exception
     */
    public static function rocR100(array $real, int $timePeriod = 10): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::rocR100(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Rogers-Satchell Volatility.
     *
     * @throws CTrader_Exception
     */
    public static function rogersSatchell(array $open, array $high, array $low, array $close, int $timePeriod = 10, float $annualization = 252.0): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::rogersSatchell(0, $endIdx, $open, $high, $low, $close, $timePeriod, $annualization, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Relative Volatility Index.
     *
     * @throws CTrader_Exception
     */
    public static function rvi(array $real, int $timePeriod = 14, int $stdDevPeriod = 10): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::rvi(0, $endIdx, $real, $timePeriod, $stdDevPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Relative Volatility Index, refined high/low form.
     *
     * @throws CTrader_Exception
     */
    public static function rvir(array $high, array $low, int $timePeriod = 14, int $stdDevPeriod = 10): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::rvir(0, $endIdx, $high, $low, $timePeriod, $stdDevPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Relative Volume.
     *
     * @throws CTrader_Exception
     */
    public static function rvol(array $volume, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$volume]);
        $skip = self::skipLeadingNan([&$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($volume) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::rvol(0, $endIdx, $volume, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Parabolic SAR.
     *
     * @throws CTrader_Exception
     */
    public static function sar(array $high, array $low, float $acceleration = 0.02, float $maximum = 0.2): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::sar(0, $endIdx, $high, $low, $acceleration, $maximum, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Parabolic SAR - Extended.
     *
     * @throws CTrader_Exception
     */
    public static function sarExt(array $high, array $low, float $startValue = 0.0, float $offsetOnReverse = 0.0, float $accelerationInitLong = 0.02, float $accelerationLong = 0.02, float $accelerationMaxLong = 0.2, float $accelerationInitShort = 0.02, float $accelerationShort = 0.02, float $accelerationMaxShort = 0.2): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::sarExt(0, $endIdx, $high, $low, $startValue, $offsetOnReverse, $accelerationInitLong, $accelerationLong, $accelerationMaxLong, $accelerationInitShort, $accelerationShort, $accelerationMaxShort, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Wilder Swing Index.
     *
     * @throws CTrader_Exception
     */
    public static function si(array $open, array $high, array $low, array $close, float $limitMove = 3.0): array {
        self::verifyArrayCounts([&$open, &$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$open, &$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($open) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::si(0, $endIdx, $open, $high, $low, $close, $limitMove, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Trigonometric Sin.
     *
     * @throws CTrader_Exception
     */
    public static function sin(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::sin(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Trigonometric Sinh.
     *
     * @throws CTrader_Exception
     */
    public static function sinh(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::sinh(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Stochastic Momentum Index.
     *
     * @throws CTrader_Exception
     *
     * @return array ['SMI' => array, 'SMISignal' => array]
     */
    public static function smi(array $high, array $low, array $close, int $timePeriod = 13, int $fastPeriod = 2, int $slowPeriod = 25, int $signalPeriod = 9): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['SMI', 'SMISignal'], []);
        }
        $endIdx = count($high) - 1;
        $outSMI = [];
        $outSMISignal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::smi(0, $endIdx, $high, $low, $close, $timePeriod, $fastPeriod, $slowPeriod, $signalPeriod, self::$outBegIdx, self::$outNBElement, $outSMI, $outSMISignal));

        return [
            'SMI' => self::output($outSMI, $skip),
            'SMISignal' => self::output($outSMISignal, $skip),
        ];
    }

    /**
     * Vector Square Root.
     *
     * @throws CTrader_Exception
     */
    public static function sqrt(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::sqrt(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Squeeze Momentum and Level.
     *
     * @throws CTrader_Exception
     *
     * @return array ['Momentum' => array, 'Squeeze' => array]
     */
    public static function sqzMom(array $high, array $low, array $close, int $bBPeriod = 20, float $nbDev = 2.0, int $kCPeriod = 20, float $factorWide = 2.0, float $factorNormal = 1.5, float $factorNarrow = 1.0): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['Momentum', 'Squeeze'], []);
        }
        $endIdx = count($high) - 1;
        $outMomentum = [];
        $outSqueeze = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::sqzMom(0, $endIdx, $high, $low, $close, $bBPeriod, $nbDev, $kCPeriod, $factorWide, $factorNormal, $factorNarrow, self::$outBegIdx, self::$outNBElement, $outMomentum, $outSqueeze));

        return [
            'Momentum' => self::output($outMomentum, $skip),
            'Squeeze' => self::output($outSqueeze, $skip),
        ];
    }

    /**
     * Schaff Trend Cycle.
     *
     * @throws CTrader_Exception
     */
    public static function stc(array $real, int $fastPeriod = 23, int $slowPeriod = 50, int $cyclePeriod = 10): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::stc(0, $endIdx, $real, $fastPeriod, $slowPeriod, $cyclePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Standard Deviation.
     *
     * @throws CTrader_Exception
     */
    public static function stdDev(array $real, int $timePeriod = 5, float $nbDev = 1.0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::stdDev(0, $endIdx, $real, $timePeriod, $nbDev, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Stochastic Fast.
     *
     * @throws CTrader_Exception
     *
     * @return array ['FastK' => array, 'FastD' => array]
     */
    public static function stochF(array $high, array $low, array $close, int $fastKPeriod = 5, int $fastDPeriod = 3, int $fastDMAType = 0): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['FastK', 'FastD'], []);
        }
        $endIdx = count($high) - 1;
        $outFastK = [];
        $outFastD = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::stochF(0, $endIdx, $high, $low, $close, $fastKPeriod, $fastDPeriod, $fastDMAType, self::$outBegIdx, self::$outNBElement, $outFastK, $outFastD));

        return [
            'FastK' => self::output($outFastK, $skip),
            'FastD' => self::output($outFastD, $skip),
        ];
    }

    /**
     * Stochastic Relative Strength Index.
     *
     * @throws CTrader_Exception
     *
     * @return array ['FastK' => array, 'FastD' => array]
     */
    public static function stochRsi(array $real, int $timePeriod = 14, int $fastKPeriod = 5, int $fastDPeriod = 3, int $fastDMAType = 0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return array_fill_keys(['FastK', 'FastD'], []);
        }
        $endIdx = count($real) - 1;
        $outFastK = [];
        $outFastD = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::stochRsi(0, $endIdx, $real, $timePeriod, $fastKPeriod, $fastDPeriod, $fastDMAType, self::$outBegIdx, self::$outNBElement, $outFastK, $outFastD));

        return [
            'FastK' => self::output($outFastK, $skip),
            'FastD' => self::output($outFastD, $skip),
        ];
    }

    /**
     * Vector Arithmetic Subtraction.
     *
     * @throws CTrader_Exception
     */
    public static function sub(array $real0, array $real1): array {
        self::verifyArrayCounts([&$real0, &$real1]);
        $skip = self::skipLeadingNan([&$real0, &$real1]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real0) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::sub(0, $endIdx, $real0, $real1, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Summation.
     *
     * @throws CTrader_Exception
     */
    public static function sum(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathOperators::class)::sum(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * SuperTrend.
     *
     * @throws CTrader_Exception
     *
     * @return array ['Supertrend' => array, 'Trend' => array]
     */
    public static function superTrend(array $high, array $low, array $close, int $timePeriod = 10, float $multiplier = 3.0): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['Supertrend', 'Trend'], []);
        }
        $endIdx = count($high) - 1;
        $outSupertrend = [];
        $outTrend = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::superTrend(0, $endIdx, $high, $low, $close, $timePeriod, $multiplier, self::$outBegIdx, self::$outNBElement, $outSupertrend, $outTrend));

        return [
            'Supertrend' => self::output($outSupertrend, $skip),
            'Trend' => self::output($outTrend, $skip),
        ];
    }

    /**
     * Swiss Army Knife - Two-Pole High-Pass Filter.
     *
     * @throws CTrader_Exception
     */
    public static function swak2Php(array $real, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_CycleIndicators::class)::swak2Php(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Swiss Army Knife - Band-Pass Filter.
     *
     * @throws CTrader_Exception
     */
    public static function swakBp(array $real, int $timePeriod = 20, float $delta = 0.1): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_CycleIndicators::class)::swakBp(0, $endIdx, $real, $timePeriod, $delta, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Swiss Army Knife - Butterworth Filter.
     *
     * @throws CTrader_Exception
     */
    public static function swakButter(array $real, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::swakButter(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Swiss Army Knife - Gaussian Filter.
     *
     * @throws CTrader_Exception
     */
    public static function swakGauss(array $real, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::swakGauss(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Swiss Army Knife - High-Pass Filter.
     *
     * @throws CTrader_Exception
     */
    public static function swakHp(array $real, int $timePeriod = 20): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_CycleIndicators::class)::swakHp(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Triple Exponential Moving Average (T3).
     *
     * @throws CTrader_Exception
     */
    public static function t3(array $real, int $timePeriod = 5, float $vFactor = 0.7): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::t3(0, $endIdx, $real, $timePeriod, $vFactor, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Trigonometric Tan.
     *
     * @throws CTrader_Exception
     */
    public static function tan(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::tan(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vector Trigonometric Tanh.
     *
     * @throws CTrader_Exception
     */
    public static function tanh(array $real): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MathTransform::class)::tanh(0, $endIdx, $real, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Triple Exponential Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function tema(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::tema(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * True Range.
     *
     * @throws CTrader_Exception
     */
    public static function trueRange(array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolatilityIndicators::class)::trueRange(0, $endIdx, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Triangular Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function trima(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::trima(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * 1-day Rate-Of-Change (ROC) of a Triple Smooth EMA.
     *
     * @throws CTrader_Exception
     */
    public static function trix(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::trix(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Time Series Forecast.
     *
     * @throws CTrader_Exception
     */
    public static function tsf(array $real, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::tsf(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * True Strength Index.
     *
     * @throws CTrader_Exception
     */
    public static function tsi(array $real, int $firstPeriod = 25, int $secondPeriod = 13): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::tsi(0, $endIdx, $real, $firstPeriod, $secondPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Typical Price.
     *
     * @throws CTrader_Exception
     */
    public static function typPrice(array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_PriceTransform::class)::typPrice(0, $endIdx, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Ultimate Oscillator.
     *
     * @throws CTrader_Exception
     */
    public static function ultOsc(array $high, array $low, array $close, int $timePeriod1 = 7, int $timePeriod2 = 14, int $timePeriod3 = 28): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::ultOsc(0, $endIdx, $high, $low, $close, $timePeriod1, $timePeriod2, $timePeriod3, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Variance.
     *
     * @throws CTrader_Exception
     */
    public static function variance(array $real, int $timePeriod = 5, float $nbDev = 1.0): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_StatisticFunctions::class)::variance(0, $endIdx, $real, $timePeriod, $nbDev, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vertical Horizontal Filter.
     *
     * @throws CTrader_Exception
     */
    public static function vhf(array $real, int $timePeriod = 28): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::vhf(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Variable Index Dynamic Average.
     *
     * @throws CTrader_Exception
     */
    public static function vidya(array $real, int $timePeriod = 12, int $cMOPeriod = 9): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::vidya(0, $endIdx, $real, $timePeriod, $cMOPeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Vortex Indicator.
     *
     * @throws CTrader_Exception
     *
     * @return array ['PlusVI' => array, 'MinusVI' => array]
     */
    public static function vortex(array $high, array $low, array $close, int $timePeriod = 14): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['PlusVI', 'MinusVI'], []);
        }
        $endIdx = count($high) - 1;
        $outPlusVI = [];
        $outMinusVI = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::vortex(0, $endIdx, $high, $low, $close, $timePeriod, self::$outBegIdx, self::$outNBElement, $outPlusVI, $outMinusVI));

        return [
            'PlusVI' => self::output($outPlusVI, $skip),
            'MinusVI' => self::output($outMinusVI, $skip),
        ];
    }

    /**
     * Volume Weighted Average Price.
     *
     * @throws CTrader_Exception
     */
    public static function vwap(array $high, array $low, array $close, array $volume): array {
        self::verifyArrayCounts([&$high, &$low, &$close, &$volume]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_VolumeIndicators::class)::vwap(0, $endIdx, $high, $low, $close, $volume, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Volume Weighted Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function vwma(array $real, array $volume, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real, &$volume]);
        $skip = self::skipLeadingNan([&$real, &$volume]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::vwma(0, $endIdx, $real, $volume, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Williams' Accumulation/Distribution.
     *
     * @throws CTrader_Exception
     */
    public static function wad(array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::wad(0, $endIdx, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * WaveTrend Oscillator.
     *
     * @throws CTrader_Exception
     *
     * @return array ['WT1' => array, 'WT2' => array]
     */
    public static function waveTrend(array $high, array $low, array $close, int $channelPeriod = 10, int $averagePeriod = 21, int $signalPeriod = 4): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return array_fill_keys(['WT1', 'WT2'], []);
        }
        $endIdx = count($high) - 1;
        $outWT1 = [];
        $outWT2 = [];
        self::checkForError(self::module(CTrader_Module_MomentumIndicators::class)::waveTrend(0, $endIdx, $high, $low, $close, $channelPeriod, $averagePeriod, $signalPeriod, self::$outBegIdx, self::$outNBElement, $outWT1, $outWT2));

        return [
            'WT1' => self::output($outWT1, $skip),
            'WT2' => self::output($outWT2, $skip),
        ];
    }

    /**
     * Weighted Close Price.
     *
     * @throws CTrader_Exception
     */
    public static function wclPrice(array $high, array $low, array $close): array {
        self::verifyArrayCounts([&$high, &$low, &$close]);
        $skip = self::skipLeadingNan([&$high, &$low, &$close]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($high) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_PriceTransform::class)::wclPrice(0, $endIdx, $high, $low, $close, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }

    /**
     * Zig Zag.
     *
     * @throws CTrader_Exception
     *
     * @return array ['ZigZag' => array, 'Trend' => array, 'PivotIdx' => array]
     */
    public static function zigZag(array $high, array $low, float $sensitivity = 5.0, int $minTrendLength = 1): array {
        self::verifyArrayCounts([&$high, &$low]);
        $skip = self::skipLeadingNan([&$high, &$low]);
        if ($skip === null) {
            return array_fill_keys(['ZigZag', 'Trend', 'PivotIdx'], []);
        }
        $endIdx = count($high) - 1;
        $outZigZag = [];
        $outTrend = [];
        $outPivotIdx = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::zigZag(0, $endIdx, $high, $low, $sensitivity, $minTrendLength, self::$outBegIdx, self::$outNBElement, $outZigZag, $outTrend, $outPivotIdx));

        return [
            'ZigZag' => self::output($outZigZag, $skip),
            'Trend' => self::output($outTrend, $skip),
            'PivotIdx' => self::output($outPivotIdx, $skip),
        ];
    }

    /**
     * Zero-Lag Exponential Moving Average.
     *
     * @throws CTrader_Exception
     */
    public static function zlema(array $real, int $timePeriod = 30): array {
        self::verifyArrayCounts([&$real]);
        $skip = self::skipLeadingNan([&$real]);
        if ($skip === null) {
            return [];
        }
        $endIdx = count($real) - 1;
        $outReal = [];
        self::checkForError(self::module(CTrader_Module_OverlapStudies::class)::zlema(0, $endIdx, $real, $timePeriod, self::$outBegIdx, self::$outNBElement, $outReal));

        return self::output($outReal, $skip);
    }
    // TA-Lib 0.8.3 port: generated facade end
}
