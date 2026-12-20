<?php

defined('SYSPATH') or die('No direct access allowed.');

/**
 * Cache store that keeps its items inside the current session.
 */
class CCache_Driver_SessionDriver extends CCache_DriverAbstract {
    use CTrait_Helper_InteractsWithTime, CCache_Trait_RetrievesMultipleKeys;

    /**
     * @var CSession_Store
     */
    protected $session;

    /**
     * Session key holding the cached items.
     *
     * @var string
     */
    protected $key;

    /**
     * @param array $options keys: session (CSession_Store), key (default _cache)
     */
    public function __construct($options = []) {
        parent::__construct($options);
        $this->session = carr::get($options, 'session');
        $this->key = carr::get($options, 'key', '_cache');
    }

    /**
     * @param string $key
     *
     * @return mixed
     */
    public function get($key) {
        $item = $this->session->get($this->itemKey($key));
        if (!is_array($item)) {
            return null;
        }
        $expiresAt = isset($item['expiresAt']) ? $item['expiresAt'] : 0;
        if ($expiresAt !== 0 && $this->currentTime() >= $expiresAt) {
            $this->forget($key);

            return null;
        }

        return $item['value'];
    }

    /**
     * @param string $key
     * @param mixed  $value
     * @param int    $seconds
     *
     * @return bool
     */
    public function put($key, $value, $seconds) {
        $this->session->put($this->itemKey($key), [
            'value' => $value,
            'expiresAt' => $seconds > 0 ? $this->availableAt($seconds) : 0,
        ]);

        return true;
    }

    /**
     * @param string $key
     * @param mixed  $value
     *
     * @return int
     */
    public function increment($key, $value = 1) {
        $item = $this->session->get($this->itemKey($key));
        if (is_array($item) && (!isset($item['expiresAt']) || $item['expiresAt'] === 0 || $this->currentTime() < $item['expiresAt'])) {
            $item['value'] = ((int) $item['value']) + $value;
            $this->session->put($this->itemKey($key), $item);

            return $item['value'];
        }

        return $this->forever($key, $value) ? $value : false;
    }

    /**
     * @param string $key
     * @param mixed  $value
     *
     * @return int
     */
    public function decrement($key, $value = 1) {
        return $this->increment($key, $value * -1);
    }

    /**
     * @param string $key
     * @param mixed  $value
     *
     * @return bool
     */
    public function forever($key, $value) {
        return $this->put($key, $value, 0);
    }

    /**
     * @param string $key
     *
     * @return bool
     */
    public function forget($key) {
        $this->session->forget($this->itemKey($key));

        return true;
    }

    /**
     * @return bool
     */
    public function flush() {
        $this->session->put($this->key, []);

        return true;
    }

    /**
     * @return string
     */
    public function getPrefix() {
        return '';
    }

    /**
     * @param string $key
     *
     * @return string
     */
    protected function itemKey($key) {
        return $this->key . '.' . $key;
    }
}
