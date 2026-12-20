<?php

class CCrypt_HashManager extends CBase_ManagerAbstract implements CCrypt_HasherInterface {
    /**
     * Get current instances.
     *
     * @return CCrypt_HashManager
     */
    protected $config;

    protected $driverName;

    /**
     * Current singleton instance.
     *
     * @var CCrypt_HashManager
     */
    private static $instance;

    public static function instance($driver = null) {
        if (static::$instance == null) {
            static::$instance = [];
        }
        if (!isset(static::$instance[$driver])) {
            static::$instance[$driver] = new static($driver);
        }

        return static::$instance[$driver];
    }

    /**
     * Create a new manager instance.
     *
     * @param null|string $driverName
     *
     * @return void
     */
    public function __construct($driverName = null) {
        parent::__construct();
        $this->config = CConfig::instance('hashing');
        if ($driverName == null) {
            $driverName = $this->getDefaultDriver();
        }
        $this->driverName = $driverName;
    }

    /**
     * Create an instance of the Bcrypt hash Driver.
     *
     * @return CCrypt_Hasher_BcryptHasher
     */
    public function createBcryptDriver() {
        return new CCrypt_Hasher_BcryptHasher($this->config->get('bcrypt', []));
    }

    /**
     * Create an instance of the Argon2i hash Driver.
     *
     * @return CCrypt_Hasher_ArgonHasher
     */
    public function createArgonDriver() {
        return new CCrypt_Hasher_ArgonHasher($this->config->get('argon', []));
    }

    /**
     * Create an instance of the Argon2id hash Driver.
     *
     * @return CCrypt_Hasher_Argon2IdHasher
     */
    public function createArgon2idDriver() {
        return new CCrypt_Hasher_Argon2IdHasher($this->config->get('argon', []));
    }

    /**
     * Create an instance of the Bcrypt hash Driver.
     *
     * @return CCrypt_Hasher_Md5Hasher
     */
    public function createMd5Driver() {
        return new CCrypt_Hasher_Md5Hasher($this->config->get('md5', []));
    }

    /**
     * Create a hasher that verifies legacy MD5 hashes and writes Bcrypt.
     *
     * @return CCrypt_Hasher_Md5BcryptHasher
     */
    public function createMd5BcryptDriver() {
        return new CCrypt_Hasher_Md5BcryptHasher($this->config->get('bcrypt', []));
    }

    /**
     * Get information about the given hashed value.
     *
     * @param string $hashedValue
     *
     * @return array
     */
    public function info($hashedValue) {
        return $this->driver()->info($hashedValue);
    }

    /**
     * Hash the given value.
     *
     * @param string $value
     * @param array  $options
     *
     * @return string
     */
    public function make($value, array $options = []) {
        return $this->driver()->make($value, $options);
    }

    /**
     * Check the given plain value against a hash.
     *
     * @param string $value
     * @param string $hashedValue
     * @param array  $options
     *
     * @return bool
     */
    public function check($value, $hashedValue, array $options = []) {
        return $this->driver()->check($value, $hashedValue, $options);
    }

    /**
     * Check if the given hash has been hashed using the given options.
     *
     * @param string $hashedValue
     * @param array  $options
     *
     * @return bool
     */
    public function needsRehash($hashedValue, array $options = []) {
        return $this->driver()->needsRehash($hashedValue, $options);
    }

    /**
     * Get the default driver name.
     *
     * @return string
     */
    public function getDefaultDriver() {
        return $this->config->get('driver', 'bcrypt');
    }

    /**
     * @param null|string $driver
     *
     * @return CCrypt_HasherInterface
     */
    public function driver($driver = null) {
        if ($driver == null) {
            $driver = $this->driverName;
        }

        return parent::driver($driver);
    }

    /**
     * Determine if a given string is already hashed.
     *
     * @param string $value
     *
     * @return bool
     */
    public function isHashed($value) {
        return password_get_info($value)['algo'] !== null;
    }
}
