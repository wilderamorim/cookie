<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Security;

use ElePHPant\Cookie\Codec\Decoded;
use ElePHPant\Cookie\Codec\ValueGuard;

/** The content protected by signing or encryption: the value and its expiry. */
final class Envelope
{
    public static function wrap(mixed $value, int $expiresAt): string
    {
        ValueGuard::assertSupported($value);

        return ValueGuard::toJson(['v' => $value, 'exp' => $expiresAt]);
    }

    public static function open(string $json, int $now): ?Decoded
    {
        $data = json_decode($json, true);

        if (!is_array($data) || !array_key_exists('v', $data) || !is_int($data['exp'] ?? null) || $now >= $data['exp']) {
            return null;
        }

        return new Decoded($data['v']);
    }
}
