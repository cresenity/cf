<?php

class CAuth_Recaller {
    /**
     * The "recaller" / "remember me" cookie string.
     *
     * @var string
     */
    protected $recaller;

    /**
     * Create a new recaller instance.
     *
     * @param string $recaller
     *
     * @return void
     */
    public function __construct($recaller) {
        $this->recaller = @unserialize($recaller, ['allowed_classes' => false]) ?: $recaller;
    }

    /**
     * Get the user ID from the recaller.
     *
     * @return string
     */
    public function id() {
        return explode('|', $this->recaller, 3)[0];
    }

    /**
     * Get the "remember token" token from the recaller.
     *
     * @return string
     */
    public function token() {
        return explode('|', $this->recaller, 3)[1];
    }

    /**
     * Get the password from the recaller.
     *
     * @return string
     */
    public function hash() {
        return explode('|', $this->recaller, 3)[2];
    }

    /**
     * Whether the cookie carries a password digest instead of the raw password hash.
     *
     * @return bool
     */
    public function hasDigest() {
        $hash = $this->properString() ? (string) carr::get(explode('|', $this->recaller, 3), 2) : '';

        return strlen($hash) === 64 && ctype_xdigit($hash);
    }

    /**
     * Whether the cookie's password segment matches the given password hash, in either format.
     *
     * @param string $passwordHash
     *
     * @return bool
     */
    public function matchesPassword($passwordHash) {
        if (!$this->properString() || count(explode('|', $this->recaller, 3)) < 3) {
            return false;
        }
        $hash = (string) $this->hash();

        return hash_equals(static::passwordDigest($passwordHash), $hash) || hash_equals((string) $passwordHash, $hash);
    }

    /**
     * Digest of a password hash stored in the cookie in place of the hash itself.
     *
     * @param string $passwordHash
     *
     * @return string
     */
    public static function passwordDigest($passwordHash) {
        return hash('sha256', (string) $passwordHash);
    }

    /**
     * Determine if the recaller is valid.
     *
     * @return bool
     */
    #[\ReturnTypeWillChange]
    public function valid() {
        return $this->properString() && $this->hasAllSegments();
    }

    /**
     * Determine if the recaller is an invalid string.
     *
     * @return bool
     */
    protected function properString() {
        return is_string($this->recaller) && cstr::contains($this->recaller, '|');
    }

    /**
     * Determine if the recaller has all segments.
     *
     * @return bool
     */
    protected function hasAllSegments() {
        $segments = explode('|', $this->recaller);

        return count($segments) === 3 && trim($segments[0]) !== '' && trim($segments[1]) !== '';
    }
}
