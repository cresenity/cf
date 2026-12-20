<?php

use League\OAuth2\Server\Grant\AbstractGrant;
use Psr\Http\Message\ServerRequestInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;

/**
 * Terbitkan pasangan access+refresh untuk pengguna yang identitasnya sudah dipastikan kode server, tanpa
 * kredensial HTTP. Tidak didaftarkan ke AuthorizationServer; hanya dipakai CApi_OAuth::issueTokenPair().
 */
class CApi_OAuth_Bridge_InternalIssueGrant extends AbstractGrant {
    /**
     * @param \DateInterval         $accessTokenTTL
     * @param ClientEntityInterface $client
     * @param int|string            $userIdentifier
     * @param string                $scope
     *
     * @return array
     */
    public function issuePair(\DateInterval $accessTokenTTL, ClientEntityInterface $client, $userIdentifier, $scope = '') {
        $scopes = $this->validateScopes($scope);
        $finalizedScopes = $this->scopeRepository->finalizeScopes($scopes, $this->getIdentifier(), $client, (string) $userIdentifier);
        $accessToken = $this->issueAccessToken($accessTokenTTL, $client, (string) $userIdentifier, $finalizedScopes);
        $refreshToken = $this->issueRefreshToken($accessToken);

        return ['accessToken' => $accessToken, 'refreshToken' => $refreshToken];
    }

    /**
     * @param ServerRequestInterface $request
     * @param ResponseTypeInterface  $responseType
     * @param \DateInterval          $accessTokenTTL
     *
     * @return ResponseTypeInterface
     */
    public function respondToAccessTokenRequest(ServerRequestInterface $request, ResponseTypeInterface $responseType, \DateInterval $accessTokenTTL) {
        throw new LogicException('CApi_OAuth_Bridge_InternalIssueGrant hanya untuk penerbitan token internal, bukan permintaan HTTP');
    }

    /**
     * @return string
     */
    public function getIdentifier() {
        return 'internal_issue';
    }
}
