<?php

use PHPUnit\Framework\TestCase;

/**
 * Instrumen berharga sangat kecil tidak boleh dianggap nol: TA-Lib 0.8.3 mengganti pita tetap 1e-8
 * dengan uji persis atau relatif skala. Indikator rasio harus sama untuk harga x1e-9, dan indikator
 * berdimensi harga harus ikut terskala.
 */
class TraderSmallPriceTest extends TestCase {
    const SCALE = 1e-9;

    /**
     * @param float $scale
     *
     * @return array [open, high, low, close, volume]
     */
    private function ohlcv($scale) {
        $open = $high = $low = $close = $volume = [];
        for ($i = 0; $i < 300; $i++) {
            $c = 100 + 3 * sin($i / 5) + 2 * sin(1.7 * $i) + 0.05 * $i;
            $o = $c - 0.3 * sin($i * 0.9);
            $close[] = $c * $scale;
            $open[] = $o * $scale;
            $high[] = (max($o, $c) + 0.5 + 0.3 * abs(sin($i * 1.3))) * $scale;
            $low[] = (min($o, $c) - 0.5 - 0.3 * abs(cos($i * 1.1))) * $scale;
            $volume[] = 1000 + 500 * sin($i * 0.7);
        }

        return [$open, $high, $low, $close, $volume];
    }

    /**
     * @param string $name
     * @param array  $data
     *
     * @return array output keyed by original index
     */
    private function compute($name, array $data) {
        CTrader::sma([1, 2, 3], 2);
        CTrader::rsi([1, 2, 3, 4], 2);
        CTrader_Module_StatisticFunctions::construct();
        list($o, $h, $l, $c, $v) = $data;
        $e = count($c) - 1;
        $m = CTrader_Module_MomentumIndicators::class;
        $ov = CTrader_Module_OverlapStudies::class;
        $b = 0;
        $n = 0;
        $x = [];
        $mid = [];
        $low = [];
        switch ($name) {
            case 'stddev': $code = CTrader_Module_StatisticFunctions::stdDev(0, $e, $c, 5, 1.0, $b, $n, $x); break;
            case 'bbands': $code = $ov::bbands(0, $e, $c, 5, 2.0, 2.0, 0, $b, $n, $x, $mid, $low); break;
            case 'kama': $code = $ov::kama(0, $e, $c, 10, $b, $n, $x); break;
            case 'cmo': $code = $m::cmo(0, $e, $c, 14, $b, $n, $x); break;
            case 'bop': $code = $m::bop(0, $e, $o, $h, $l, $c, $b, $n, $x); break;
            case 'mfi': $code = $m::mfi(0, $e, $h, $l, $c, $v, 14, $b, $n, $x); break;
            case 'plusDI1': $code = $m::plusDI(0, $e, $h, $l, $c, 1, $b, $n, $x); break;
            case 'minusDI1': $code = $m::minusDI(0, $e, $h, $l, $c, 1, $b, $n, $x); break;
            case 'plusDI': $code = $m::plusDI(0, $e, $h, $l, $c, 14, $b, $n, $x); break;
            case 'dx': $code = $m::dx(0, $e, $h, $l, $c, 14, $b, $n, $x); break;
            case 'adx': $code = $m::adx(0, $e, $h, $l, $c, 14, $b, $n, $x); break;
            case 'ultOsc': $code = $m::ultOsc(0, $e, $h, $l, $c, 7, 14, 28, $b, $n, $x); break;
            case 'ppo': $code = $m::ppo(0, $e, $c, 12, 26, 0, $b, $n, $x); break;
        }
        $this->assertSame(CTrader_ReturnCode::SUCCESS, $code, $name);
        $out = [];
        foreach (array_values($x) as $k => $value) {
            $out[$b + $k] = $value;
        }

        return $out;
    }

    /**
     * @return array
     */
    public function ratioIndicatorProvider() {
        return [['cmo'], ['bop'], ['mfi'], ['plusDI1'], ['minusDI1'], ['plusDI'], ['dx'], ['adx'], ['ultOsc'], ['ppo']];
    }

    /**
     * @dataProvider ratioIndicatorProvider
     *
     * @param string $name
     */
    public function testRatioIndicatorIgnoresPriceScale($name) {
        $expected = $this->compute($name, $this->ohlcv(1.0));
        $actual = $this->compute($name, $this->ohlcv(self::SCALE));

        $this->assertSame(array_keys($expected), array_keys($actual), $name);
        foreach ($expected as $index => $value) {
            $this->assertEqualsWithDelta($value, $actual[$index], 1e-6 * max(1.0, abs($value)), $name . ' indeks ' . $index);
        }
    }

    /**
     * @return array
     */
    public function priceIndicatorProvider() {
        return [['stddev'], ['bbands'], ['kama']];
    }

    /**
     * @dataProvider priceIndicatorProvider
     *
     * @param string $name
     */
    public function testPriceIndicatorScalesWithPrice($name) {
        $expected = $this->compute($name, $this->ohlcv(1.0));
        $actual = $this->compute($name, $this->ohlcv(self::SCALE));

        $this->assertSame(array_keys($expected), array_keys($actual), $name);
        foreach ($expected as $index => $value) {
            $this->assertEqualsWithDelta($value * self::SCALE, $actual[$index], 1e-6 * abs($value * self::SCALE), $name . ' indeks ' . $index);
        }
    }

    public function testMatchesTaLibOnSmallPrices() {
        $data = $this->ohlcv(self::SCALE);

        //TA-Lib 0.8.3 pada data yang sama
        $this->assertGreaterThan(0.0, $this->compute('stddev', $data)[4], 'dulu 0');
        $this->assertNotEquals(0.0, $this->compute('cmo', $data)[14], 'dulu 0');
        $this->assertNotEquals(0.0, $this->compute('mfi', $data)[14], 'dulu 0');
    }

    public function testFlatSeriesStaysZero() {
        $flat = array_fill(0, 300, 50.0);
        $data = [$flat, $flat, $flat, $flat, array_fill(0, 300, 1000.0)];

        foreach (['stddev', 'cmo', 'mfi', 'dx', 'ultOsc', 'bop'] as $name) {
            foreach ($this->compute($name, $data) as $index => $value) {
                $this->assertSame(0.0, $value, $name . ' indeks ' . $index);
            }
        }
    }
}
