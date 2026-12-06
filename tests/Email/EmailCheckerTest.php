<?php

use PHPUnit\Framework\TestCase;

class EmailCheckerTest extends TestCase {
    public function testBlacklistFileIsLoaded() {
        $domains = (new CEmail_Checker_BlacklistedDomain())->toArray();

        $this->assertGreaterThan(1000, count($domains));
        $this->assertContains('0815.ru', $domains);
    }

    public function testIsValidRejectsThrowawayAndAcceptsRegularDomains() {
        $this->assertTrue(CEmail::isValid('someone@gmail.com'));
        $this->assertFalse(CEmail::isValid('someone@0815.ru'), 'domain sekali pakai');
        $this->assertFalse(CEmail::isValid('bukan-email'));
    }
}
