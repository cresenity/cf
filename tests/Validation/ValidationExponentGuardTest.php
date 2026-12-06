<?php

use PHPUnit\Framework\TestCase;

/**
 * Rule ukuran numerik menolak notasi ilmiah dengan eksponen di luar -1000..1000,
 * yang tanpa guard membuat BigNumber membangun bilangan raksasa.
 */
class ValidationExponentGuardTest extends TestCase {
    /**
     * @param array $data
     * @param array $rules
     *
     * @return CValidation_Validator
     */
    private function validator(array $data, array $rules) {
        return CValidation_Factory::instance()->make($data, $rules);
    }

    /**
     * @return array
     */
    public function sizeRuleProvider() {
        return [
            'min' => ['numeric|min:1'],
            'max' => ['numeric|max:10'],
            'between' => ['numeric|between:1,10'],
            'size' => ['numeric|size:5'],
        ];
    }

    /**
     * @dataProvider sizeRuleProvider
     *
     * @param string $rule
     */
    public function testHugeExponentThrows($rule) {
        $this->expectException(CBase_Exception_MathException::class);

        $this->validator(['amount' => '1e999999999'], ['amount' => $rule])->passes();
    }

    public function testNegativeHugeExponentThrows() {
        $this->expectException(CBase_Exception_MathException::class);

        $this->validator(['amount' => '1E-999999999'], ['amount' => 'numeric|max:10'])->passes();
    }

    public function testNormalExponentStillValidates() {
        $this->assertTrue($this->validator(['amount' => '1e10'], ['amount' => 'numeric|min:1'])->passes());
        $this->assertFalse($this->validator(['amount' => '1e10'], ['amount' => 'numeric|max:10'])->passes());
        $this->assertTrue($this->validator(['amount' => '1e1000'], ['amount' => 'numeric|min:1'])->passes(), 'batas 1000 masih diizinkan');
    }

    public function testNonNumericRuleIsNotGuarded() {
        $this->assertTrue($this->validator(['code' => '1e999999999'], ['code' => 'string|max:20'])->passes(), 'tanpa rule numerik ukuran = panjang string');
    }

    public function testCallbackOverridesAllowedRange() {
        $calls = [];
        $validator = $this->validator(['amount' => '1e5000'], ['amount' => 'numeric|min:1'])
            ->ensureExponentWithinAllowedRangeUsing(function ($exponent, $attribute, $value) use (&$calls) {
                $calls[] = [$exponent, $attribute, $value];

                return $exponent <= 6000;
            });

        $this->assertTrue($validator->passes());
        $this->assertSame([5000, 'amount', '1e5000'], $calls[0]);
    }
}
