<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Encryption;

use ElePHPant\Cookie\Security\KeyRing;

/** Authenticated encryption. Payload layout: iv (12 bytes), tag (16 bytes), ciphertext. */
final readonly class Aes256GcmEncrypter implements Encrypter
{
    private const CIPHER = 'aes-256-gcm';
    private const IV_BYTES = 12;
    private const TAG_BYTES = 16;

    public function __construct(private KeyRing $keys) {}

    public function encrypt(string $plain, string $context): string
    {
        $iv = random_bytes(self::IV_BYTES);
        $tag = '';
        $encrypted = openssl_encrypt(
            $plain,
            self::CIPHER,
            $this->keys->encryptionKeys()[0],
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $context,
            self::TAG_BYTES,
        );

        if ($encrypted === false) {
            throw new \RuntimeException('Encryption failed.');
        }

        return $iv . $tag . $encrypted;
    }

    public function decrypt(string $payload, string $context): ?string
    {
        // The tag is always cut with its full length: OpenSSL would accept a shorter one.
        if (strlen($payload) < self::IV_BYTES + self::TAG_BYTES) {
            return null;
        }

        $iv = substr($payload, 0, self::IV_BYTES);
        $tag = substr($payload, self::IV_BYTES, self::TAG_BYTES);
        $encrypted = substr($payload, self::IV_BYTES + self::TAG_BYTES);

        foreach ($this->keys->encryptionKeys() as $key) {
            $plain = openssl_decrypt($encrypted, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, $context);

            if ($plain !== false) {
                return $plain;
            }
        }

        return null;
    }
}
