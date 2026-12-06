<?php

use Http\Client\Common\HttpMethodsClient;
use Http\Discovery\Psr17FactoryDiscovery;
use Psr\Http\Client\ClientInterface as HttpClient;

final class CVendor_Qontak_ClientFactory {
    /**
     * @var null|CVendor_Qontak_Client
     */
    private static $client = null;

    /**
     * @var null|CVendor_Qontak_NullClient
     */
    private static $nullClient = null;

    /**
     * @param array           $config     credentials, plus optional `timeout` and `connect_timeout` in seconds
     * @param null|HttpClient $httpClient
     *
     * @return CVendor_Qontak_ClientInterface
     */
    public static function makeFromArray(array $config, ?HttpClient $httpClient = null): CVendor_Qontak_ClientInterface {
        if (!self::$client instanceof CVendor_Qontak_Client) {
            $httpOptions = array_intersect_key($config, array_flip(['timeout', 'connect_timeout']));
            $config = array_diff_key($config, $httpOptions);
            if ($httpClient === null && count($httpOptions) > 0) {
                $httpClient = self::makeHttpClient($httpOptions);
            }
            self::$client = new CVendor_Qontak_Client(
                CVendor_Qontak_Credential::fromArray($config),
                $httpClient
            );
        }

        return self::$client;
    }

    /**
     * @param array $httpOptions
     *
     * @return HttpMethodsClient
     */
    private static function makeHttpClient(array $httpOptions): HttpMethodsClient {
        return new HttpMethodsClient(
            new GuzzleHttp\Client(array_map('floatval', $httpOptions)),
            Psr17FactoryDiscovery::findRequestFactory(),
            Psr17FactoryDiscovery::findStreamFactory()
        );
    }

    public static function makeTestingClient(): CVendor_Qontak_ClientInterface {
        if (!self::$nullClient instanceof CVendor_Qontak_NullClient) {
            self::$nullClient = new CVendor_Qontak_NullClient();
        }

        return self::$nullClient;
    }
}
