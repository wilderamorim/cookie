<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Codec;

use ElePHPant\Cookie\Encryption\Encrypter;
use ElePHPant\Cookie\Security\Base64Url;
use ElePHPant\Cookie\Security\Envelope;

final readonly class EncryptedCodec implements Codec
{
    public function __construct(private Encrypter $encrypter, private string $prefix) {}

    public function encode(mixed $value, string $name, int $expiresAt): string
    {
        return $this->prefix . Base64Url::encode($this->encrypter->encrypt(Envelope::wrap($value, $expiresAt), $name));
    }

    public function decode(string $raw, string $name, int $now): ?Decoded
    {
        if (!str_starts_with($raw, $this->prefix)) {
            return null;
        }

        $payload = Base64Url::decode(substr($raw, strlen($this->prefix)));

        if ($payload === null) {
            return null;
        }

        try {
            $json = $this->encrypter->decrypt($payload, $name);
        } catch (\Throwable) {
            // A user supplied encrypter must not turn a forged cookie into an error page.
            return null;
        }

        return $json === null ? null : Envelope::open($json, $now);
    }
}
