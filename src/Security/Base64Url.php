<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Security;

final class Base64Url
{
    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function decode(string $text): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]*$/D', $text) !== 1) {
            return null;
        }

        $bytes = base64_decode(strtr($text, '-_', '+/'), true);

        // Unused trailing bits would let different texts stand for the same bytes.
        return $bytes === false || self::encode($bytes) !== $text ? null : $bytes;
    }
}
