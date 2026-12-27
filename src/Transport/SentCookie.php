<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Transport;

final readonly class SentCookie
{
    /**
     * @param string $value an empty value deletes the cookie
     * @param int $expires Unix timestamp, or 0 for a session cookie
     * @param 'Lax'|'Strict'|'None' $samesite
     */
    public function __construct(
        public string $name,
        public string $value,
        public int $expires,
        public string $path,
        public string $domain,
        public bool $secure,
        public bool $httponly,
        public string $samesite,
    ) {}
}
