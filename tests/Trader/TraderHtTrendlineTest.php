<?php

use PHPUnit\Framework\TestCase;

class TraderHtTrendlineTest extends TestCase {
    public function testHtTrendlineRunsAndStartsAfterItsLookback() {
        $method = new ReflectionMethod(CTrader::class, 'getOverlapStudies');
        $method->setAccessible(true);
        $module = $method->invoke(null);
        $real = [];
        for ($i = 0; $i < 120; $i++) {
            $real[] = 100 + sin($i / 5) * 3 + $i * 0.1;
        }
        $begin = 0;
        $count = 0;
        $out = [];

        //dulu fatal: konstanta UnstablePeriodFunctionID::HtTrendline tidak ada
        $code = $module::htTrendline(0, count($real) - 1, $real, $begin, $count, $out);

        $this->assertSame(CTrader_ReturnCode::SUCCESS, $code);
        $this->assertSame(CTrader_Module_Lookback::htTrendlineLookback(), $begin);
        $this->assertSame(count($real) - $begin, $count);
    }
}
