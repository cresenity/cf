<?php

defined('SYSPATH') or die('No direct access allowed.');

/**
 * @see CDebug_DebugBar
 */
class CDebug {
    const COLLECTOR_TYPE_DEPRECATED = 'deprecated';

    const COLLECTOR_TYPE_EXCEPTION = 'exception';

    const COLLECTOR_TYPE_PROFILER = 'profiler';

    protected static $bar;

    private static $variables;

    /**
     * Whether a debug cookie (capp-debugbar, capp-profiler, ...) is honoured for the current request; production requires a value from signedCookieValue().
     *
     * @param string     $name
     * @param null|mixed $value cookie value, read from the request when null
     *
     * @return bool
     */
    public static function cookieEnabled($name, $value = null) {
        if ($value === null) {
            $value = CHTTP::request()->cookie($name);
        }
        if (!$value) {
            return false;
        }
        if (!CF::isProduction()) {
            return true;
        }
        $key = static::cookieKey();

        return $key !== null && static::validSignedCookie($name, $value, $key);
    }

    /**
     * @param string $name
     * @param mixed  $value
     * @param string $key
     *
     * @return bool
     */
    protected static function validSignedCookie($name, $value, $key) {
        $decoded = is_string($value) ? base64_decode($value, true) : false;
        $payload = $decoded === false ? null : json_decode($decoded, true);
        if (!is_array($payload) || !isset($payload['expires_at'], $payload['mac'])) {
            return false;
        }
        $expected = hash_hmac('sha256', $name . '|' . (int) $payload['expires_at'], $key);

        return hash_equals($expected, (string) $payload['mac']) && (int) $payload['expires_at'] > time();
    }

    /**
     * Build a signed, expiring value for a debug cookie accepted in production.
     *
     * @param string $name
     * @param int    $ttl  seconds
     *
     * @return null|string null when the app has no own APP_KEY
     */
    public static function signedCookieValue($name, $ttl = 3600) {
        $key = static::cookieKey();
        if ($key === null) {
            return null;
        }

        return static::signValue($name, time() + (int) $ttl, $key);
    }

    /**
     * @param string $name
     * @param int    $expiresAt
     * @param string $key
     *
     * @return string
     */
    protected static function signValue($name, $expiresAt, $key) {
        return base64_encode(json_encode([
            'expires_at' => (int) $expiresAt,
            'mac' => hash_hmac('sha256', $name . '|' . (int) $expiresAt, $key),
        ]));
    }

    /**
     * Signature authorising cresenity/cache/delete for one cache key and tag set.
     *
     * @param string $key
     * @param string $tags JSON-encoded tags as sent in the URL, empty when none
     *
     * @return null|string null in production when the app has no own APP_KEY
     */
    public static function cacheDeleteSignature($key, $tags = '') {
        $secret = static::cookieKey();
        if ($secret === null) {
            if (CF::isProduction()) {
                return null;
            }
            $secret = (string) CF::config('app.key');
        }

        return hash_hmac('sha256', 'cache-delete|' . $key . '|' . $tags, $secret);
    }

    /**
     * @return null|string
     */
    protected static function cookieKey() {
        $key = (string) CF::config('app.key');
        if ($key === '' || $key === CCrypt::DEFAULT_KEY) {
            return null;
        }

        return $key;
    }

    /**
     * @param array $options
     *
     * @return CDebug_DebugBar
     */
    public static function bar($options = []) {
        if (self::$bar == null) {
            self::$bar = new CDebug_DebugBar($options);
        } else {
            self::$bar->setOptions($options);
        }

        return self::$bar;
    }

    /**
     * Whether the debug bar is enabled, without instantiating it.
     *
     * @return bool
     */
    public static function isBarEnabled() {
        return self::$bar !== null && self::$bar->isEnabled();
    }

    public static function dump($var) {
        if (self::isBarEnabled()) {
            /** @var CDebug_DataCollector_MessagesCollector $collector */
            $collector = self::bar()->getCollector('messages');
            $collector->debug($var);
        }
    }

    /**
     * @return CDebug_CollectorManager
     */
    public static function collector() {
        return CDebug_CollectorManager::instance();
    }

    public static function variable($key, $value) {
        static::$variables[$key] = $value;
    }

    public static function getVariables() {
        return static::$variables;
    }

    /**
     * @return CDebug_Dumper|CBase_ForwarderStaticClass
     */
    public static function dumper() {
        return new CBase_ForwarderStaticClass(CDebug_Dumper::class);
    }
}
