<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Codec;

use ElePHPant\Cookie\Security\Base64Url;
use ElePHPant\Cookie\Security\Envelope;
use ElePHPant\Cookie\Security\KeyRing;

/** Readable by anyone, changeable by no one without the key. */
final readonly class SignedCodec implements Codec
{
    private const PREFIX = 's1.';
    private const MAC_BYTES = 32;

    public function __construct(private KeyRing $keys) {}

    public function encode(mixed $value, string $name, int $expiresAt): string
    {
        $json = Envelope::wrap($value, $expiresAt);
        $key = $this->keys->signingKeys()[0];

        return self::PREFIX . Base64Url::encode($this->mac($name, $json, $key) . $json);
    }

    public function decode(string $raw, string $name, int $now): ?Decoded
    {
        if (!str_starts_with($raw, self::PREFIX)) {
            return null;
        }

        $bytes = Base64Url::decode(substr($raw, strlen(self::PREFIX)));

        if ($bytes === null || strlen($bytes) <= self::MAC_BYTES) {
            return null;
        }

        $mac = substr($bytes, 0, self::MAC_BYTES);
        $json = substr($bytes, self::MAC_BYTES);

        foreach ($this->keys->signingKeys() as $key) {
            if (hash_equals($this->mac($name, $json, $key), $mac)) {
                return Envelope::open($json, $now);
            }
        }

        return null;
    }

    private function mac(string $name, string $json, #[\SensitiveParameter] string $key): string
    {
        return hash_hmac('sha256', "s1\0{$name}\0{$json}", $key, true);
    }
}
