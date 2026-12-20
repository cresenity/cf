<?php

/**
 * Normalizes session config: upstream key names win over the older keys, and both are filled.
 */
class CSession_Config {
    /**
     * Upstream key => older key.
     *
     * @var array
     */
    public static $aliases = [
        'encrypt' => 'encryption',
        'cookie' => 'name',
        'http_only' => 'httponly',
        'lottery' => 'gc_probability',
    ];

    /**
     * Normalize a session config array.
     *
     * @param array $config
     *
     * @return array
     */
    public static function normalize(array $config) {
        foreach (static::$aliases as $upstream => $legacy) {
            if (isset($config[$upstream])) {
                $config[$legacy] = $config[$upstream];
            } elseif (array_key_exists($legacy, $config)) {
                $config[$upstream] = $config[$legacy];
            }
        }

        // lifetime dalam menit (upstream), expiration dalam detik.
        if (isset($config['lifetime'])) {
            $config['expiration'] = (int) round($config['lifetime'] * 60);
        } elseif (isset($config['expiration'])) {
            $config['lifetime'] = $config['expiration'] / 60;
        }

        $storageKey = static::storageKeyFor(isset($config['driver']) ? $config['driver'] : null);
        if ($storageKey !== null) {
            if (isset($config[$storageKey])) {
                $config['storage'] = $config[$storageKey];
            } elseif (array_key_exists('storage', $config)) {
                $config[$storageKey] = $config['storage'];
            }
        }

        return $config;
    }

    /**
     * Upstream key holding the storage location for a driver.
     *
     * @param null|string $driver
     *
     * @return null|string
     */
    public static function storageKeyFor($driver) {
        switch ($driver) {
            case 'file':
            case 'native':
                return 'files';
            case 'database':
            case 'redis':
                return 'connection';
            case 'apc':
            case 'memcached':
            case 'dynamodb':
                return 'store';
        }

        return null;
    }
}
