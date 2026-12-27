<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Encryption;

/**
 * Encrypts cookie payloads. Implementations must use authenticated encryption
 * and must authenticate the context, which is the full cookie name.
 */
interface Encrypter
{
    public function encrypt(string $plain, string $context): string;

    /** Returns null when the payload was tampered with or cannot be read. */
    public function decrypt(string $payload, string $context): ?string;
}
