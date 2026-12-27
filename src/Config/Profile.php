<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Config;

use ElePHPant\Cookie\Encryption\Encrypter;

final readonly class Profile
{
    /**
     * @param 'Lax'|'Strict'|'None' $samesite
     * @param 'none'|'signed'|'encrypted' $protection
     * @param Encrypter|class-string<Encrypter>|null $encrypter
     */
    public function __construct(
        public ?string $lifetime,
        public string $path,
        public string $domain,
        public bool $secure,
        public bool $httponly,
        public string $samesite,
        public string $protection,
        public string $prefix,
        public string $maxAge,
        public Encrypter|string|null $encrypter,
    ) {}
}
