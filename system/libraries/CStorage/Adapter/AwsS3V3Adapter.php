<?php

use Aws\S3\S3Client;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter as S3Adapter;

class CStorage_Adapter_AwsS3V3Adapter extends CStorage_Adapter {
    /**
     * The AWS S3 client.
     *
     * @var \Aws\S3\S3Client
     */
    protected $client;

    /**
     * @var null|string
     */
    protected $objectUrlBase;

    /**
     * Create a new AwsS3V3FilesystemAdapter instance.
     *
     * @param \League\Flysystem\FilesystemOperator     $driver
     * @param \League\Flysystem\AwsS3V3\AwsS3V3Adapter $adapter
     * @param array                                    $config
     * @param \Aws\S3\S3Client                         $client
     *
     * @return void
     */
    public function __construct(FilesystemOperator $driver, S3Adapter $adapter, array $config, S3Client $client) {
        parent::__construct($driver, $adapter, $config);

        $this->client = $client;
    }

    /**
     * Get the URL for the file at the given path.
     *
     * @param string $path
     *
     * @throws \RuntimeException
     *
     * @return string
     */
    public function url($path) {
        // If an explicit base URL has been set on the disk configuration then we will use
        // it as the base URL instead of the default path. This allows the developer to
        // have full control over the base path for this filesystem's generated URLs.
        if (isset($this->config['url'])) {
            return $this->concatPathToUrl($this->config['url'], $this->prefixer->prefixPath($path));
        }

        $key = $this->prefixer->prefixPath($path);
        if ((string) $key === '') {
            return $this->client->getObjectUrl($this->config['bucket'], $key);
        }

        return $this->objectUrlBase() . str_replace('%2F', '/', rawurlencode($key));
    }

    /**
     * Object URL without the key, resolved once by the client; getObjectUrl() is too slow to call per file.
     *
     * @return string
     */
    protected function objectUrlBase() {
        if ($this->objectUrlBase === null) {
            $this->objectUrlBase = substr($this->client->getObjectUrl($this->config['bucket'], 'p'), 0, -1);
        }

        return $this->objectUrlBase;
    }

    /**
     * Get a temporary URL for the file at the given path.
     *
     * @param string             $path
     * @param \DateTimeInterface $expiration
     * @param array              $options
     *
     * @return string
     */
    public function temporaryUrl($path, $expiration, array $options = []) {
        $command = $this->client->getCommand('GetObject', array_merge([
            'Bucket' => $this->config['bucket'],
            'Key' => $this->prefixer->prefixPath($path),
        ], $options));

        $uri = $this->client->createPresignedRequest(
            $command,
            $expiration,
            $options
        )->getUri();

        // If an explicit base URL has been set on the disk configuration then we will use
        // it as the base URL instead of the default path. This allows the developer to
        // have full control over the base path for this filesystem's generated URLs.
        if (isset($this->config['temporary_url'])) {
            $uri = $this->replaceBaseUrl($uri, $this->config['temporary_url']);
        }

        return (string) $uri;
    }

    /**
     * Get a temporary, presigned upload URL (PutObject) for the file at the given path.
     *
     * @param string             $path
     * @param \DateTimeInterface $expiration
     * @param array              $options
     *
     * @return string
     */
    public function temporaryUploadUrl($path, $expiration, array $options = []) {
        $command = $this->client->getCommand('PutObject', array_merge([
            'Bucket' => $this->config['bucket'],
            'Key' => $this->prefixer->prefixPath($path),
        ], $options));

        $uri = $this->client->createPresignedRequest($command, $expiration)->getUri();

        if (isset($this->config['temporary_url'])) {
            $uri = $this->replaceBaseUrl($uri, $this->config['temporary_url']);
        }

        return (string) $uri;
    }

    /**
     * Get the underlying S3 client.
     *
     * @return \Aws\S3\S3Client
     */
    public function getClient() {
        return $this->client;
    }
}
