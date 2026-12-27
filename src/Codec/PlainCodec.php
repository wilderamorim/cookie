<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Codec;

/** Readable by JavaScript and by anyone else: the value is not trustworthy. */
final class PlainCodec implements Codec
{
    private const JSON_MARKER = 'j:';

    public function encode(mixed $value, string $name, int $expiresAt): string
    {
        ValueGuard::assertSupported($value);

        if (is_string($value) && $value !== '' && !str_starts_with($value, self::JSON_MARKER)) {
            return $value;
        }

        return self::JSON_MARKER . ValueGuard::toJson($value);
    }

    public function decode(string $raw, string $name, int $now): Decoded
    {
        if (!str_starts_with($raw, self::JSON_MARKER)) {
            return new Decoded($raw);
        }

        try {
            return new Decoded(json_decode(substr($raw, strlen(self::JSON_MARKER)), true, 512, JSON_THROW_ON_ERROR));
        } catch (\JsonException) {
            return new Decoded($raw);
        }
    }
}
