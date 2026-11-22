<?php

use PHPUnit\Framework\TestCase;

/**
 * Seluruh 237 fungsi TA-Lib 0.8.3 lewat fasad CTrader, dibandingkan dengan angka acuan TA-Lib Python 0.8.3
 * (parameter default TA-Lib 0.8.3, 400 bar OHLCV) di fixtures/talib-0.8.3.json; kasus "FUNGSI/n" memakai tipe MA n (9-15).
 */
class TraderTaLibFunctionsTest extends TestCase {
    /**
     * @var null|array
     */
    private static $fixture;

    /**
     * @return array
     */
    private static function fixture() {
        if (self::$fixture === null) {
            self::$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/talib-0.8.3.json'), true);
        }

        return self::$fixture;
    }

    /**
     * @return array
     */
    public function functionProvider() {
        $cases = [];
        foreach (self::fixture()['functions'] as $name => $function) {
            $cases[$name] = [$name];
        }

        return $cases;
    }

    /**
     * @dataProvider functionProvider
     *
     * @param string $name
     */
    public function testFunctionMatchesTaLib($name) {
        $fixture = self::fixture();
        $function = $fixture['functions'][$name];
        $args = [];
        foreach ($function['inputs'] as $column) {
            $args[] = $fixture['input'][$column];
        }
        foreach ($function['params'] as $param) {
            $args[] = $param;
        }

        $result = call_user_func_array(['CTrader', $function['method']], $args);

        $outputs = count($function['outputs']) == 1 ? [$result] : array_values($result);
        $this->assertCount(count($function['outputs']), $outputs, $name . ': jumlah output');
        foreach ($function['outputs'] as $k => $expected) {
            $out = $outputs[$k];
            $label = $name . '.' . $expected['name'];
            if ($expected['begin'] !== null) {
                $first = null;
                foreach ($out as $index => $value) {
                    if (!is_nan($value)) {
                        $first = $index;

                        break;
                    }
                }
                $this->assertSame($expected['begin'], $first, $label . ': indeks nilai pertama');
            }
            foreach ($expected['samples'] as $index => $value) {
                if ($value == 0 && !array_key_exists((int) $index, $out) && (empty($out) || (int) $index < min(array_keys($out)))) {
                    //TA-Lib Python mengisi 0 sebelum lookback untuk output integer
                    continue;
                }
                $this->assertArrayHasKey((int) $index, $out, $label . ': indeks ' . $index);
                $this->assertEqualsWithDelta($value, $out[(int) $index], 1e-8 * max(1, abs($value)), $label . ': nilai indeks ' . $index);
            }
        }
    }
}
