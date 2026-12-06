<?php

class CSocialLogin_OAuth2_Provider_SignInWithAppleProvider extends CSocialLogin_OAuth2_AbstractProvider implements CSocialLogin_OAuth2_ProviderInterface {
    protected $encodingType = PHP_QUERY_RFC3986;

    protected $scopeSeparator = ' ';

    /**
     * Audience (client id / bundle id) yang diterima selain client id.
     *
     * @var array
     */
    protected $audiences = [];

    const NONCE_COOKIE = 'csociallogin_apple_nonce';

    /**
     * Whether the web flow binds the id_token to the browser with a nonce cookie.
     *
     * @var bool
     */
    protected $cookieNonce = false;

    /**
     * Bind the web redirect flow to the browser through a nonce cookie checked against the id_token.
     *
     * @param bool $enabled
     *
     * @return $this
     */
    public function cookieNonce($enabled = true) {
        $this->cookieNonce = (bool) $enabled;

        return $this;
    }

    /**
     * Generate the ES256 client secret from an Apple key when no client secret is configured.
     *
     * @param string $teamId
     * @param string $keyId
     * @param string $privateKey PEM content or path to the .p8 file
     *
     * @return $this
     */
    public function setClientSecretKey($teamId, $keyId, $privateKey) {
        if (strlen((string) $this->clientSecret) > 0 || !strlen((string) $teamId) || !strlen((string) $keyId) || !strlen((string) $privateKey)) {
            return $this;
        }
        if (strpos($privateKey, '-----BEGIN') === false && is_file($privateKey)) {
            $privateKey = (string) file_get_contents($privateKey);
        }
        $now = time();
        $this->clientSecret = \Firebase\JWT\JWT::encode([
            'iss' => (string) $teamId,
            'iat' => $now,
            'exp' => $now + 86400 * 180,
            'aud' => 'https://appleid.apple.com',
            'sub' => (string) $this->clientId,
        ], $privateKey, 'ES256', (string) $keyId);

        return $this;
    }

    public function redirect() {
        if ($this->cookieNonce) {
            $nonce = cstr::random(40);
            $this->setNonceCookie($nonce, time() + 600);
            $this->parameters['nonce'] = $nonce;
        }

        return parent::redirect();
    }

    /**
     * @param string $value
     * @param int    $expires
     *
     * @return void
     */
    protected function setNonceCookie($value, $expires) {
        if (!headers_sent()) {
            setcookie(static::NONCE_COOKIE, $value, [
                'expires' => $expires,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'None',
            ]);
        }
    }

    /**
     * Ensure the id_token nonce matches the nonce cookie set by redirect().
     *
     * @param array $claims
     *
     * @throws CSocialLogin_Exception_InvalidStateException
     *
     * @return void
     */
    protected function checkNonce(array $claims) {
        $expected = isset($_COOKIE[static::NONCE_COOKIE]) ? (string) $_COOKIE[static::NONCE_COOKIE] : '';
        $this->setNonceCookie('', time() - 3600);
        $given = carr::get($claims, 'nonce');
        if ($expected === '' || !is_string($given) || !hash_equals($expected, $given)) {
            throw new CSocialLogin_Exception_InvalidStateException('Invalid Apple id_token nonce.');
        }
    }

    /**
     * Set the accepted id_token audiences; once set, any other audience is rejected.
     *
     * @param array $audiences
     *
     * @return $this
     */
    public function setAudiences(array $audiences) {
        $this->audiences = array_values(array_filter($audiences, 'strlen'));

        return $this;
    }

    protected function getAuthUrl($state) {
        return $this->buildAuthUrlFromBase(
            'https://appleid.apple.com/auth/authorize',
            $state
        );
    }

    protected function getCodeFields($state = null) {
        $fields = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUrl,
            'scope' => $this->formatScopes($this->getScopes(), $this->scopeSeparator),
            'response_type' => 'code',
            'response_mode' => 'form_post',
        ];

        if ($this->usesState()) {
            $fields['state'] = $state;
        }

        return array_merge($fields, $this->parameters);
    }

    protected function getTokenUrl() {
        return 'https://appleid.apple.com/auth/token';
    }

    public function getAccessToken($code) {
        $response = $this->getHttpClient()
            ->post(
                $this->getTokenUrl(),
                [
                    'headers' => [
                        'Authorization' => 'Basic ' . base64_encode(
                            $this->clientId . ':' . $this->clientSecret
                        ),
                    ],
                    'body' => $this->getTokenFields($code),
                ]
            );

        return $this->parseAccessToken($response->getBody());
    }

    protected function parseAccessToken($response) {
        $data = $response->json();

        return $data['access_token'];
    }

    protected function getTokenFields($code) {
        $fields = parent::getTokenFields($code);
        $fields['grant_type'] = 'authorization_code';

        return $fields;
    }

    /**
     * Get the user claims from an Apple id_token, verifying its signature, issuer and expiry.
     *
     * @param string $token
     *
     * @throws CSocialLogin_Exception_InvalidAudienceException
     * @throws Exception
     *
     * @return array
     */
    protected function getUserByToken($token) {
        $leeway = \Firebase\JWT\JWT::$leeway;
        \Firebase\JWT\JWT::$leeway = max($leeway, 3);

        try {
            $claims = (array) \Firebase\JWT\JWT::decode((string) $token, \Firebase\JWT\JWK::parseKeySet($this->getAppleJwks(), 'RS256'));
        } catch (Exception $e) {
            throw new Exception('Failed to verify Apple id_token: ' . $e->getMessage(), 0, $e);
        } finally {
            \Firebase\JWT\JWT::$leeway = $leeway;
        }
        if (carr::get($claims, 'iss') !== 'https://appleid.apple.com') {
            throw new Exception('Invalid Apple id_token issuer.');
        }
        $aud = (array) carr::get($claims, 'aud', []);
        $allowed = array_merge([(string) $this->clientId], $this->audiences);
        if (!array_intersect($aud, $allowed)) {
            if (!empty($this->audiences)) {
                throw new CSocialLogin_Exception_InvalidAudienceException('Invalid Apple id_token audience: ' . implode(',', $aud));
            }
            CLogger::channel()->warning('Apple id_token audience ' . implode(',', $aud) . ' differs from client id; set the driver "audiences" config to enforce it.');
        }

        return $claims;
    }

    /**
     * Get Apple's JSON Web Key Set for id_token verification.
     *
     * @return array
     */
    protected function getAppleJwks() {
        $cacheKey = 'csociallogin:apple-jwks';

        try {
            $cached = c::cache()->get($cacheKey);
        } catch (Exception $e) {
            $cached = null;
        }
        if (is_array($cached) && !empty($cached['keys'])) {
            return $cached;
        }

        $jwks = json_decode((string) $this->getHttpClient()->get('https://appleid.apple.com/auth/keys')->getBody(), true);
        if (!is_array($jwks) || empty($jwks['keys'])) {
            throw new Exception('Invalid Apple JWKS response.');
        }

        try {
            c::cache()->put($cacheKey, $jwks, 300);
        } catch (Exception $e) {
            // Cache hanya mempercepat; kegagalannya tidak boleh menggagalkan login.
        }

        return $jwks;
    }

    public function user() {
        $response = $this->getAccessTokenResponse($this->getCode());

        $claims = $this->getUserByToken(carr::get($response, 'id_token'));
        if ($this->cookieNonce) {
            $this->checkNonce($claims);
        }
        $user = $this->mapUserToObject($claims);

        return $user
            ->setToken(carr::get($response, 'access_token'))
            ->setRefreshToken(carr::get($response, 'refresh_token'))
            ->setExpiresIn(carr::get($response, 'expires_in'));
    }

    protected function mapUserToObject(array $user) {
        $fullName = null;
        $getRequest = array_merge($_GET, $_POST);
        if (isset($getRequest['user'])) {
            $userRequest = json_decode($getRequest['user'], true);

            if (array_key_exists('name', $userRequest)) {
                $user['name'] = $userRequest['name'];
                $fullName = trim(carr::get($user, 'name.firstName', '') . ' ' . carr::get($user, 'name.lastName', ''));
            }
        }

        return (new CSocialLogin_OAuth2_User())
            ->setRaw($user)
            ->map([
                'id' => $user['sub'],
                'name' => strlen($fullName) > 0 ? $fullName : null,
                'email' => carr::get($user, 'email'),
            ]);
    }
}
