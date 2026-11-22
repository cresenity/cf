<?php

use Nyholm\Psr7\Response as Psr7Response;
use League\OAuth2\Server\Exception\OAuthServerException as LeagueException;

trait CApi_OAuth_Trait_HandleOAuthErrorTrait {
    use CApi_OAuth_Trait_ConvertPsrResponseTrait;

    /**
     * Perform the given callback with exception handling.
     *
     * @param \Closure $callback
     *
     * @throws \CApi_OAuth_Exception_OAuthServerException
     *
     * @return mixed
     */
    protected function withErrorHandling($callback) {
        try {
            return $callback();
        } catch (LeagueException $e) {
            $e = $this->normalizeOAuthException($e);

            throw new CApi_OAuth_Exception_OAuthServerException(
                $e,
                $this->convertResponse($e->generateHttpResponse(new Psr7Response()))
            );
        }
    }

    /**
     * Report an invalid refresh token as invalid_grant (RFC 6749 5.2), keeping its HTTP status.
     *
     * @return LeagueException
     */
    protected function normalizeOAuthException(LeagueException $e) {
        if ($e->getCode() !== 8 || $e->getErrorType() !== 'invalid_request') {
            return $e;
        }

        return new LeagueException(
            $e->getMessage(),
            $e->getCode(),
            'invalid_grant',
            $e->getHttpStatusCode(),
            $e->getHint(),
            $e->getRedirectUri(),
            $e
        );
    }
}
