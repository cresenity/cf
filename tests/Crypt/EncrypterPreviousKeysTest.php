<?php

use PHPUnit\Framework\TestCase;

/**
 * CCrypt_Encrypter::previousKeys(): payload dari kunci lama masih terbaca setelah rotasi, enkripsi
 * selalu memakai kunci aktif, dan tanpa kunci lama perilakunya sama seperti sebelumnya.
 */
class EncrypterPreviousKeysTest extends TestCase {
    /**
     * @return array
     */
    public function cipherProvider() {
        return [
            'cbc' => ['aes-128-cbc', 16],
            'gcm' => ['aes-256-gcm', 32],
        ];
    }

    /**
     * @dataProvider cipherProvider
     *
     * @param string $cipher
     * @param int    $length
     */
    public function testPayloadFromAPreviousKeyIsDecrypted($cipher, $length) {
        $oldKey = str_repeat('a', $length);
        $newKey = str_repeat('b', $length);
        $payload = (new CCrypt_Encrypter($oldKey, $cipher))->encrypt('rahasia');

        $rotated = (new CCrypt_Encrypter($newKey, $cipher))->previousKeys([$oldKey]);

        $this->assertSame('rahasia', $rotated->decrypt($payload));
        $this->assertSame('baru', (new CCrypt_Encrypter($newKey, $cipher))->decrypt($rotated->encrypt('baru')), 'enkripsi memakai kunci aktif');
    }

    /**
     * @dataProvider cipherProvider
     *
     * @param string $cipher
     * @param int    $length
     */
    public function testWithoutPreviousKeysAnOldPayloadIsRejected($cipher, $length) {
        $payload = (new CCrypt_Encrypter(str_repeat('a', $length), $cipher))->encrypt('rahasia');

        $this->expectException(CCrypt_Exception_DecryptException::class);

        (new CCrypt_Encrypter(str_repeat('b', $length), $cipher))->decrypt($payload);
    }

    public function testMacIsInvalidWhenNoKeyMatches() {
        $payload = (new CCrypt_Encrypter(str_repeat('a', 16)))->encrypt('rahasia');

        $this->expectException(CCrypt_Exception_DecryptException::class);
        $this->expectExceptionMessage('The MAC is invalid.');

        (new CCrypt_Encrypter(str_repeat('b', 16)))->previousKeys([str_repeat('c', 16)])->decrypt($payload);
    }

    public function testKeysAccessors() {
        $encrypter = (new CCrypt_Encrypter(str_repeat('b', 16)))->previousKeys([str_repeat('a', 16)]);

        $this->assertSame([str_repeat('a', 16)], $encrypter->getPreviousKeys());
        $this->assertSame([str_repeat('b', 16), str_repeat('a', 16)], $encrypter->getAllKeys());
        $this->assertSame([str_repeat('b', 16)], (new CCrypt_Encrypter(str_repeat('b', 16)))->getAllKeys());
    }

    public function testPreviousKeyWithWrongLengthIsRejected() {
        $this->expectException(RuntimeException::class);

        (new CCrypt_Encrypter(str_repeat('b', 16)))->previousKeys(['pendek']);
    }
}
