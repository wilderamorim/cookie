<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Config;

use ElePHPant\Cookie\Encryption\Encrypter;

final class NullEncrypter implements Encrypter
{
    public function encrypt(string $plain, string $context): string
    {
        return $plain;
    }

    public function decrypt(string $payload, string $context): ?string
    {
        return $payload === '' ? null : $payload;
    }
}
