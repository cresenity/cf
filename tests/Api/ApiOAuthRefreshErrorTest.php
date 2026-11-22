<?php

use PHPUnit\Framework\TestCase;
use League\OAuth2\Server\Exception\OAuthServerException as LeagueException;

/**
 * Refresh token tidak valid dijawab invalid_grant (RFC 6749 5.2) dengan status HTTP tetap 401.
 */
class ApiOAuthRefreshErrorTest extends TestCase {
    /**
     * @param \Closure $callback
     *
     * @return CApi_OAuth_Exception_OAuthServerException
     */
    private function capture($callback) {
        $handler = new class() {
            use CApi_OAuth_Trait_HandleOAuthErrorTrait;

            public function run($callback) {
                return $this->withErrorHandling($callback);
            }
        };

        try {
            $handler->run($callback);
        } catch (CApi_OAuth_Exception_OAuthServerException $e) {
            return $e;
        }
        $this->fail('exception tidak dilempar');
    }

    public function testInvalidRefreshTokenIsReportedAsInvalidGrant() {
        $e = $this->capture(function () {
            throw LeagueException::invalidRefreshToken('Token has been revoked');
        });

        $body = json_decode($e->render(null)->getContent(), true);
        $this->assertSame('invalid_grant', $body['error']);
        $this->assertSame('The refresh token is invalid.', $body['error_description']);
        $this->assertSame('Token has been revoked', $body['hint']);
        $this->assertSame(401, $e->statusCode(), 'status 401 dipertahankan agar klien yang logout saat 401 tetap bekerja');
    }

    public function testOtherErrorsAreUnchanged() {
        $e = $this->capture(function () {
            throw LeagueException::invalidRequest('refresh_token');
        });

        $body = json_decode($e->render(null)->getContent(), true);
        $this->assertSame('invalid_request', $body['error']);
        $this->assertSame(400, $e->statusCode());
    }
}
