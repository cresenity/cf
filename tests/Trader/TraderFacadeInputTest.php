<?php

use PHPUnit\Framework\TestCase;

/**
 * Fasad CTrader mengikuti wrapper TA-Lib 0.8.3: input kosong menghasilkan hasil kosong, dan NaN
 * di awal deret dilewati. Angka acuan dari TA-Lib Python 0.8.3.
 */
class TraderFacadeInputTest extends TestCase {
    /**
     * @return array
     */
    private function series() {
        $real = [];
        for ($i = 0; $i < 60; $i++) {
            $real[] = 100 + sin($i / 5) * 3 + $i * 0.1;
        }

        return $real;
    }

    public function testEmptyInputGivesEmptyResult() {
        $this->assertSame([], CTrader::ema([], 12));
        $this->assertSame([], CTrader::sma([], 20));
        $this->assertSame([], CTrader::wma([], 20));
        $this->assertSame([], CTrader::rsi([], 14));
        $this->assertSame([], CTrader::mom([], 10));
        $this->assertSame([], CTrader::roc([], 10));
        $this->assertSame([], CTrader::adx([], [], [], 14));
        $this->assertSame([], CTrader::cci([], [], [], 14));
        $this->assertSame([], CTrader::willR([], [], [], 14));
        $this->assertSame(['MACD' => [], 'MACDSignal' => [], 'MACDHist' => []], CTrader::macd([]));
        $this->assertSame(['UpperBand' => [], 'MiddleBand' => [], 'LowerBand' => []], CTrader::bbands([]));
        $this->assertSame(['AroonDown' => [], 'AroonUp' => []], CTrader::aroon([], []));
        $this->assertSame(['SlowK' => [], 'SlowD' => []], CTrader::stoch([], [], []));
        $this->assertSame(['SlowK' => [], 'SlowD' => []], CTrader::slowstochrsi([]));
    }

    public function testAllNanInputGivesEmptyResult() {
        $this->assertSame([], CTrader::ema(array_fill(0, 20, NAN), 5));
    }

    public function testLeadingNanIsSkipped() {
        $real = $this->series();
        $withNan = $real;
        $withNan[0] = $withNan[1] = $withNan[2] = NAN;

        $ema = CTrader::ema($withNan, 12);

        //TA-Lib 0.8.3: begIdx 14, nilai pertama 103.164532 (dulu beg 11 dan semua NaN)
        $this->assertSame(14, array_key_first($ema));
        $this->assertCount(60 - 14, $ema);
        $this->assertEqualsWithDelta(103.164532, $ema[14], 1e-6);
        $clean = CTrader::ema(array_slice($real, 3), 12);
        $this->assertSame(array_values($clean), array_values($ema));
    }

    public function testLeadingNanIsSkippedAcrossAllInputs() {
        $close = $this->series();
        $high = array_map(function ($value) {
            return $value + 1;
        }, $close);
        $low = array_map(function ($value) {
            return $value - 1;
        }, $close);
        $high[0] = $high[1] = NAN;
        for ($i = 0; $i < 5; $i++) {
            $low[$i] = NAN;
        }

        $adx = CTrader::adx($high, $low, $close, 14);

        //TA-Lib 0.8.3: data mulai saat semua input terisi (indeks 5), begIdx 32
        $this->assertSame(32, array_key_first($adx));
        $this->assertEqualsWithDelta(45.596139, $adx[32], 1e-6);
    }

    public function testUnevenInputsStillThrow() {
        $this->expectException(CTrader_Exception::class);
        CTrader::adx([1.0, 2.0], [1.0], [1.0, 2.0], 14);
    }
}
