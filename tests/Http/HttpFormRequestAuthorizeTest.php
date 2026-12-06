<?php

use PHPUnit\Framework\TestCase;

/**
 * CHTTP_FormRequest::authorize() boleh mengembalikan CAuth_Access_Response: deny() melempar dengan
 * pesan dan kode miliknya, allow() lolos; tanpa authorize() default tetap menolak.
 */
class HttpFormRequestAuthorizeResponseForTest extends CHTTP_FormRequest {
    /**
     * @var CAuth_Access_Response
     */
    public static $response;

    /**
     * @return CAuth_Access_Response
     */
    public function authorize() {
        return static::$response;
    }

    /**
     * @return array
     */
    public function rules() {
        return ['name' => 'required'];
    }
}

class HttpFormRequestAuthorizeMissingForTest extends CHTTP_FormRequest {
    /**
     * @return array
     */
    public function rules() {
        return ['name' => 'required'];
    }
}

class HttpFormRequestAuthorizeTest extends TestCase {
    /**
     * @param string $class
     *
     * @return CHTTP_FormRequest
     */
    private function make($class) {
        $request = $class::create('/uji', 'POST', ['name' => 'Budi']);
        $request->setContainer(c::container());
        $request->setRedirector(CHTTP_Redirector::instance());

        return $request;
    }

    public function testDeniedResponseThrowsWithItsMessageAndCode() {
        HttpFormRequestAuthorizeResponseForTest::$response = CAuth_Access_Response::deny('Bukan pemilik toko', 'not_owner');

        try {
            $this->make(HttpFormRequestAuthorizeResponseForTest::class)->validateResolved();
            $this->fail('harus melempar');
        } catch (CAuth_Exception_AuthorizationException $e) {
            $this->assertSame('Bukan pemilik toko', $e->getMessage());
            $this->assertSame('not_owner', $e->response()->code());
        }
    }

    public function testAllowedResponsePasses() {
        HttpFormRequestAuthorizeResponseForTest::$response = CAuth_Access_Response::allow();
        $request = $this->make(HttpFormRequestAuthorizeResponseForTest::class);

        $request->validateResolved();

        $this->assertSame(['name' => 'Budi'], $request->validated());
    }

    public function testMissingAuthorizeStillDenies() {
        $this->expectException(CAuth_Exception_AuthorizationException::class);

        $this->make(HttpFormRequestAuthorizeMissingForTest::class)->validateResolved();
    }
}
