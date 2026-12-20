<?php

use PHPUnit\Framework\TestCase;

class HttpRejectCrossSiteRequestTest extends TestCase {
    /**
     * @param string $method
     * @param array  $server
     *
     * @return CHTTP_Request
     */
    private function request($method, array $server = []) {
        return CHTTP_Request::create('https://app.example.com/api/save', $method, [], [], [], $server);
    }

    /**
     * @param CHTTP_Request $request
     *
     * @return null|int
     */
    private function statusOf($request) {
        try {
            (new CHTTP_Middleware_RejectCrossSiteRequest())->handle($request, function () {
                return 'ok';
            });

            return null;
        } catch (Throwable $e) {
            return $e instanceof CHTTP_Exception_HttpException ? $e->getStatusCode() : -1;
        }
    }

    public function testCrossSitePostIsRejected() {
        $this->assertSame(403, $this->statusOf($this->request('POST', ['HTTP_SEC_FETCH_SITE' => 'cross-site'])));
        $this->assertSame(403, $this->statusOf($this->request('POST', ['HTTP_ORIGIN' => 'https://evil.example'])));
        $this->assertSame(403, $this->statusOf($this->request('POST', ['HTTP_ORIGIN' => 'null'])));
    }

    public function testSameOriginAndNonBrowserRequestsPass() {
        $this->assertNull($this->statusOf($this->request('POST', ['HTTP_SEC_FETCH_SITE' => 'same-origin'])));
        $this->assertNull($this->statusOf($this->request('POST', ['HTTP_ORIGIN' => 'https://app.example.com'])));
        $this->assertNull($this->statusOf($this->request('POST')));
    }

    public function testSafeMethodsAreNeverRejected() {
        $this->assertNull($this->statusOf($this->request('GET', ['HTTP_SEC_FETCH_SITE' => 'cross-site'])));
    }

    public function testFetchSiteWinsOverOrigin() {
        $this->assertSame(403, $this->statusOf($this->request('POST', [
            'HTTP_SEC_FETCH_SITE' => 'same-site',
            'HTTP_ORIGIN' => 'https://app.example.com',
        ])));
    }

    public function testReportModeLetsRequestThroughAndReports() {
        $middleware = new HttpRejectCrossSiteRequestTestReportMiddleware();
        $result = $middleware->handle($this->request('POST', ['HTTP_SEC_FETCH_SITE' => 'cross-site']), function () {
            return 'ok';
        });
        $this->assertSame('ok', $result);
        $this->assertSame(1, $middleware->reported);

        $middleware->handle($this->request('POST', ['HTTP_SEC_FETCH_SITE' => 'same-origin']), function () {
            return 'ok';
        });
        $this->assertSame(1, $middleware->reported, 'permintaan same-origin tidak dilaporkan');
    }

    public function testOffModeSkipsCheck() {
        $middleware = new HttpRejectCrossSiteRequestTestOffMiddleware();
        $result = $middleware->handle($this->request('POST', ['HTTP_SEC_FETCH_SITE' => 'cross-site']), function () {
            return 'ok';
        });
        $this->assertSame('ok', $result);
    }

    public function testExceptPathsAreNotChecked() {
        $middleware = new HttpRejectCrossSiteRequestTestExceptMiddleware();
        $this->assertFalse($middleware->shouldReject(CHTTP_Request::create('https://app.example.com/callback/xendit', 'POST', [], [], [], ['HTTP_SEC_FETCH_SITE' => 'cross-site'])));
        $this->assertTrue($middleware->shouldReject(CHTTP_Request::create('https://app.example.com/api/save', 'POST', [], [], [], ['HTTP_SEC_FETCH_SITE' => 'cross-site'])));
    }

    public function testSessionCookieOnlySkipsRequestsWithoutSessionCookie() {
        $middleware = new HttpRejectCrossSiteRequestTestCookieMiddleware();
        $server = ['HTTP_SEC_FETCH_SITE' => 'cross-site'];
        $this->assertFalse($middleware->shouldReject(CHTTP_Request::create('https://app.example.com/api/save', 'POST', [], [], [], $server)));
        $cookieName = (string) CF::config('session.name', 'cfsession');
        $this->assertTrue($middleware->shouldReject(CHTTP_Request::create('https://app.example.com/api/save', 'POST', [], [$cookieName => 'abc'], [], $server)));
    }

    public function testInvalidModeFallsBackToEnforce() {
        $middleware = new HttpRejectCrossSiteRequestTestInvalidModeMiddleware();
        try {
            $middleware->handle($this->request('POST', ['HTTP_SEC_FETCH_SITE' => 'cross-site']), function () {
                return 'ok';
            });
            $this->fail('mode tidak dikenal harus enforce');
        } catch (Throwable $e) {
            $this->assertTrue($e instanceof CHTTP_Exception_HttpException);
            $this->assertSame(403, $e->getStatusCode());
        }
    }
}

class HttpRejectCrossSiteRequestTestReportMiddleware extends CHTTP_Middleware_RejectCrossSiteRequest {
    /**
     * @var null|string
     */
    protected $mode = self::MODE_REPORT;

    /**
     * @var int
     */
    public $reported = 0;

    /**
     * @param CHTTP_Request $request
     *
     * @return void
     */
    protected function report($request) {
        $this->reported++;
    }
}

class HttpRejectCrossSiteRequestTestOffMiddleware extends CHTTP_Middleware_RejectCrossSiteRequest {
    /**
     * @var null|string
     */
    protected $mode = self::MODE_OFF;
}

class HttpRejectCrossSiteRequestTestExceptMiddleware extends CHTTP_Middleware_RejectCrossSiteRequest {
    /**
     * @var string[]
     */
    protected $except = ['callback/*'];
}

class HttpRejectCrossSiteRequestTestCookieMiddleware extends CHTTP_Middleware_RejectCrossSiteRequest {
    /**
     * @var null|bool
     */
    protected $sessionCookieOnly = true;
}

class HttpRejectCrossSiteRequestTestInvalidModeMiddleware extends CHTTP_Middleware_RejectCrossSiteRequest {
    /**
     * @var null|string
     */
    protected $mode = 'bogus';
}
