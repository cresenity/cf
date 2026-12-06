<?php

class CVendor_Google_Recaptcha_Http_Request implements CVendor_Google_Recaptcha_Http_RequestInterface {
    /* -----------------------------------------------------------------
      |  Properties
      | -----------------------------------------------------------------
     */

    /**
     * URL to request.
     *
     * @var string
     */
    protected $url;

    /* -----------------------------------------------------------------
      |  Getters & Setters
      | ------------------------------------------------    -----------------
     */

    /**
     * Set URL.
     *
     * @param string $url
     *
     * @return self
     */
    protected function setUrl($url) {
        $this->checkUrl($url);

        $this->url = $url;

        return $this;
    }

    /* -----------------------------------------------------------------
      |  Main Methods
      | -----------------------------------------------------------------
     */

    /**
     * Create an api request using curl.
     *
     * @return string
     */
    protected function curl() {
        list($url, $body) = $this->splitQuery();
        $verify = static::verifyOption();
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => $verify !== false,
            CURLOPT_SSL_VERIFYHOST => $verify !== false ? 2 : 0,
        ];
        if (is_string($verify)) {
            $options[CURLOPT_CAINFO] = $verify;
        }
        $curl = curl_init();
        curl_setopt_array($curl, $options);
        $result = curl_exec($curl);
        curl_close($curl);

        return $result;
    }

    /**
     * Send the request without curl, as a POST form.
     *
     * @return false|string
     */
    protected function stream() {
        list($url, $body) = $this->splitQuery();
        $verify = static::verifyOption();
        $ssl = ['verify_peer' => $verify !== false, 'verify_peer_name' => $verify !== false];
        if (is_string($verify)) {
            $ssl['cafile'] = $verify;
        }
        $context = stream_context_create([
            'http' => ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => $body, 'timeout' => 30],
            'ssl' => $ssl,
        ]);

        return @file_get_contents($url, false, $context);
    }

    /**
     * Url without its query string, and the query string as a form body (keeps the secret out of the url).
     *
     * @return array{0: string, 1: string}
     */
    protected function splitQuery() {
        $parts = explode('?', $this->url, 2);

        return [$parts[0], isset($parts[1]) ? $parts[1] : ''];
    }

    /**
     * TLS verification from vendor.google.recaptcha_verify: true, false, or a CA bundle path.
     *
     * @return bool|string
     */
    protected static function verifyOption() {
        $verify = CF::config('vendor.google.recaptcha_verify', true);
        if (is_string($verify)) {
            $bool = filter_var($verify, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            return $bool === null ? $verify : $bool;
        }

        return $verify !== false && $verify !== 0;
    }

    /**
     * Run the request and get response.
     *
     * @param string $url
     * @param bool   $curled
     *
     * @return string
     */
    public function send($url, $curled = true) {
        $this->setUrl($url);

        $result = ($this->isCurlExists() && $curled === true) ? $this->curl() : $this->stream();

        return $this->checkResult($result) ? $result : '{}';
    }

    /* -----------------------------------------------------------------
      |  Check Methods
      | -----------------------------------------------------------------
     */

    /**
     * Check URL.
     *
     * @param string $url
     *
     * @throws CVendor_Google_Recaptcha_Exception_InvalidUrlException
     */
    private function checkUrl(&$url) {
        if (!is_string($url)) {
            throw new CVendor_Google_Recaptcha_Exception_InvalidUrlException(
                'The url must be a string value, ' . gettype($url) . ' given'
            );
        }

        $url = trim($url);

        if (empty($url)) {
            throw new CVendor_Google_Recaptcha_Exception_InvalidUrlException('The url must not be empty');
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new CVendor_Google_Recaptcha_Exception_InvalidUrlException('The url [' . $url . '] is invalid');
        }
    }

    /**
     * Check if curl exists.
     *
     * @return bool
     */
    private function isCurlExists() {
        return function_exists('curl_version');
    }

    /**
     * Check Result.
     *
     * @param string $result
     *
     * @return bool
     */
    private function checkResult($result) {
        return is_string($result) && !empty($result);
    }
}
