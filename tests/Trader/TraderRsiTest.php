<?php

use PHPUnit\Framework\TestCase;

/**
 * CTrader::rsi() harus sama dengan TA-Lib 0.8.3: deret datar bernilai netral 50, dan harga kecil
 * tidak dianggap nol hanya karena gain + loss < 1e-8.
 */
class TraderRsiTest extends TestCase {
    public function testFlatSeriesIsNeutral() {
        $rsi = CTrader::rsi(array_fill(0, 80, 50.0), 14);

        $this->assertCount(80 - 14, $rsi);
        $this->assertSame(14, array_key_first($rsi));
        foreach ($rsi as $value) {
            $this->assertSame(50.0, $value);
        }
    }

    public function testTinyPricesGiveTheSameRsiAsScaledPrices() {
        $real = [];
        for ($i = 0; $i < 80; $i++) {
            $real[] = 100 + sin($i / 4) * 3 + $i * 0.05;
        }
        $tiny = array_map(function ($value) {
            return $value * 1e-9;
        }, $real);

        $expected = CTrader::rsi($real, 14);
        $actual = CTrader::rsi($tiny, 14);

        $this->assertSame(array_keys($expected), array_keys($actual));
        foreach ($expected as $index => $value) {
            $this->assertEqualsWithDelta($value, $actual[$index], 1e-6, 'indeks ' . $index);
        }
        $this->assertNotEquals(0.0, $actual[14], 'harga kecil dulu selalu 0');
    }

    public function testMetastockSeedIsNeutralOnFlatSeries() {
        $previous = CTrader_ModuleAbstract::$compatibility;
        CTrader_ModuleAbstract::$compatibility = CTrader::COMPATIBILITY_METASTOCK;
        try {
            $rsi = CTrader::rsi(array_fill(0, 40, 7.0), 14);
        } finally {
            CTrader_ModuleAbstract::$compatibility = $previous;
        }

        $this->assertNotEmpty($rsi);
        foreach ($rsi as $value) {
            $this->assertSame(50.0, $value);
        }
    }
}
