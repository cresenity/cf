<?php

use PHPUnit\Framework\TestCase;

/**
 * Presisi harga besar mengikuti TA-Lib 0.8.3: STDDEV/VAR memakai jumlah tergeser yang dibangun
 * ulang saat varians runtuh, WMA membangun ulang jumlah berjalannya tiap 8x periode.
 * Angka acuan dari TA-Lib Python 0.8.3.
 */
class TraderPrecisionTest extends TestCase {
    /**
     * @param float $base
     * @param float $amplitude
     *
     * @return array
     */
    private function series($base, $amplitude) {
        $real = [];
        for ($i = 0; $i < 1000; $i++) {
            $real[] = $base + $amplitude * (sin($i / 7) + 0.6 * sin($i * 1.37) + 0.3 * sin($i * 3.1)) + $base * 0.0004 * $i;
        }

        return $real;
    }

    public function testStdDevOnLargePricesMatchesTaLib() {
        CTrader::sma([1, 2, 3], 2);
        $real = $this->series(3300.0, 4.5);
        $begin = 0;
        $count = 0;
        $out = [];

        $code = CTrader_Module_StatisticFunctions::stdDev(0, count($real) - 1, $real, 5, 1.0, $begin, $count, $out);

        $this->assertSame(CTrader_ReturnCode::SUCCESS, $code);
        //dulu meleset ~1.8e-8 relatif
        $this->assertEqualsWithDelta(1.2251671217082631, $out[683 - $begin], 1e-12);
        $this->assertEqualsWithDelta(1.3317615759959913, $out[541 - $begin], 1e-12);
    }

    public function testWmaBasedApoOnLargePricesMatchesTaLib() {
        CTrader::sma([1, 2, 3], 2);
        $real = $this->series(100000.0, 350.0);
        $begin = 0;
        $count = 0;
        $out = [];

        $code = CTrader_Module_MomentumIndicators::apo(0, count($real) - 1, $real, 12, 26, CTrader_Enum_MovingAverageType::WMA, $begin, $count, $out);

        $this->assertSame(CTrader_ReturnCode::SUCCESS, $code);
        //dulu meleset ~5.6e-7 relatif
        $this->assertEqualsWithDelta(0.0064383659046143293, $out[604 - $begin], 1e-11);
        $this->assertEqualsWithDelta(0.025367675058078021, $out[953 - $begin], 1e-11);
    }
}
