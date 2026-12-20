<?php

class CCrypt_Hasher_Md5BcryptHasher extends CCrypt_Hasher_BcryptHasher {
    /**
     * Check the given plain value against a legacy MD5 or a Bcrypt hash.
     *
     * @param string $value
     * @param string $hashedValue
     * @param array  $options
     *
     * @return bool
     */
    public function check($value, $hashedValue, array $options = []) {
        if ($this->isMd5Hash($hashedValue)) {
            return hash_equals(strtolower($hashedValue), md5($value));
        }

        return parent::check($value, $hashedValue, $options);
    }

    /**
     * Legacy MD5 hashes always need a rehash.
     *
     * @param string $hashedValue
     * @param array  $options
     *
     * @return bool
     */
    public function needsRehash($hashedValue, array $options = []) {
        if ($this->isMd5Hash($hashedValue)) {
            return true;
        }

        return parent::needsRehash($hashedValue, $options);
    }

    /**
     * Determine if the given hash is a legacy MD5 hex digest.
     *
     * @param string $hashedValue
     *
     * @return bool
     */
    public function isMd5Hash($hashedValue) {
        return is_string($hashedValue) && preg_match('/^[a-f0-9]{32}$/i', $hashedValue) === 1;
    }
}
