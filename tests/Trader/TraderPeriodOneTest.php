<?php

use PHPUnit\Framework\TestCase;

/**
 * Periode 1 mengikuti TA-Lib 0.8.3: moving average berperiode 1 adalah salinan input,
 * MACD signal 1 tanpa smoothing, TRIX(1) mulai di indeks 1. Angka acuan dari TA-Lib Python 0.8.3.
 */
class TraderPeriodOneTest extends TestCase {
    /**
     * @return array
     */
    private function series() {
        $real = [];
        for ($i = 0; $i < 400; $i++) {
            $real[] = 100 + sin($i / 5) * 3 + $i * 0.1;
        }

        return $real;
    }

    /**
     * @param string $function
     * @param array  $arguments
     *
     * @return array [code, begIdx, nbElement, out]
     */
    private function overlap($function, array $arguments) {
        CTrader::sma([1, 2, 3], 2);
        $real = $this->series();
        $begin = 0;
        $count = 0;
        $out = [];
        $params = array_merge([0, count($real) - 1, $real], $arguments);
        $params[] = &$begin;
        $params[] = &$count;
        $params[] = &$out;
        $code = call_user_func_array([CTrader_Module_OverlapStudies::class, $function], $params);

        return [$code, $begin, $count, $out];
    }

    /**
     * @param int $value
     */
    private function setUnstablePeriod($value) {
        $property = new ReflectionProperty(CTrader_ModuleAbstract::class, 'unstablePeriod');
        $property->setAccessible(true);
        $property->setValue(null, array_pad([], CTrader_Enum_UnstablePeriodFunctionID::ALL, $value));
    }

    protected function tearDown(): void {
        $this->setUnstablePeriod(0);
        parent::tearDown();
    }

    public function testMovingAveragesWithPeriodOneCopyTheInput() {
        $real = $this->series();
        $cases = [
            'ema' => [1], 'sma' => [1], 'wma' => [1], 'dema' => [1], 'tema' => [1],
            'trima' => [1], 'kama' => [1], 't3' => [1, 0.7],
        ];
        foreach ($cases as $function => $arguments) {
            list($code, $begin, $count, $out) = $this->overlap($function, $arguments);
            $this->assertSame(CTrader_ReturnCode::SUCCESS, $code, $function . ' dulu BAD_PARAM');
            $this->assertSame(0, $begin, $function);
            $this->assertSame(count($real), $count, $function);
            $this->assertSame($real, $out, $function);
        }
    }

    public function testFacadeAcceptsPeriodOne() {
        $real = $this->series();

        $this->assertSame($real, CTrader::ema($real, 1));
        $this->assertSame($real, CTrader::sma($real, 1));
        $this->assertSame($real, CTrader::wma($real, 1));
    }

    public function testUnstablePeriodStillDelaysTheStart() {
        $this->setUnstablePeriod(5);
        $expected = ['ema' => [[1], 5], 'dema' => [[1], 10], 'tema' => [[1], 15], 'kama' => [[1], 5], 't3' => [[1, 0.7], 5]];
        $real = $this->series();
        foreach ($expected as $function => list($arguments, $beginIdx)) {
            list($code, $begin, $count, $out) = $this->overlap($function, $arguments);
            $this->assertSame(CTrader_ReturnCode::SUCCESS, $code, $function);
            $this->assertSame($beginIdx, $begin, $function);
            $this->assertSame($real[$beginIdx], $out[0], $function);
        }
    }

    public function testMacdWithSignalOneIsUnsmoothed() {
        $macd = CTrader::macd($this->series(), 2, 3, 1);

        //TA-Lib 0.8.3: begIdx 2, 398 nilai; signal = macd, hist = 0
        $this->assertSame(2, array_key_first($macd['MACD']));
        $this->assertCount(398, $macd['MACD']);
        $this->assertEqualsWithDelta(0.3440438366, $macd['MACD'][2], 1e-9);
        $this->assertEqualsWithDelta(0.3323212367, $macd['MACD'][3], 1e-9);
        $this->assertEqualsWithDelta(0.3440438366, $macd['MACDSignal'][2], 1e-9, 'dulu 0.3797');
        $this->assertEqualsWithDelta(0.0, $macd['MACDHist'][2], 1e-12);
    }

    public function testTrixPeriodOneStartsAtIndexOne() {
        CTrader::sma([1, 2, 3], 2);
        $real = $this->series();
        $begin = 0;
        $count = 0;
        $out = [];

        $code = CTrader_Module_MomentumIndicators::trix(0, count($real) - 1, $real, 1, $begin, $count, $out);

        $this->assertSame(CTrader_ReturnCode::SUCCESS, $code);
        $this->assertSame(1, $begin);
        $this->assertSame(399, $count);
        $this->assertEqualsWithDelta(0.6960079924, $out[0], 1e-9);
        $this->assertEqualsWithDelta(0.6676004818, $out[1], 1e-9);
    }
}
