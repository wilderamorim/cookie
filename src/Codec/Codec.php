<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Codec;

interface Codec
{
    public function encode(mixed $value, string $name, int $expiresAt): string;

    /** Returns null when the cookie cannot be trusted. Never throws on browser input. */
    public function decode(string $raw, string $name, int $now): ?Decoded;
}
