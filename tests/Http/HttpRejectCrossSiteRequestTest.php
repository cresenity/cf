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
}
