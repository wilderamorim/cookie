<?php

declare(strict_types=1);

namespace ElePHPant\Cookie;

use ElePHPant\Cookie\Codec\Codec;
use ElePHPant\Cookie\Codec\Decoded;
use ElePHPant\Cookie\Config\Duration;
use ElePHPant\Cookie\Config\Profile;
use ElePHPant\Cookie\Exceptions\CookieTooLarge;
use ElePHPant\Cookie\Exceptions\InvalidLifetime;
use ElePHPant\Cookie\Exceptions\InvalidName;
use ElePHPant\Cookie\Transport\SentCookie;

/** Reads and writes cookies with the rules of one profile. */
final readonly class Jar
{
    private const MAXIMUM_BYTES = 4096;

    /** 31 December 9999: PHP refuses to send a later expiry. */
    private const LATEST_EXPIRY = 253402300799;

    /** @param \Closure(): int $clock */
    public function __construct(
        private Profile $profile,
        private Codec $codec,
        private CookieBag $bag,
        private \Closure $clock,
    ) {}

    public function set(string $name, mixed $value, string|int|\DateInterval|\DateTimeInterface|null $ttl = null): void
    {
        $fullName = $this->fullName($name);
        $expires = $this->expires($ttl);
        // A session cookie still needs an expiry inside protected payloads, or a copy would work forever.
        $trustedUntil = $expires !== 0 ? $expires : (int) Duration::after($this->profile->maxAge, ($this->clock)());
        $encoded = $this->codec->encode($value, $fullName, $trustedUntil);

        if (strlen($fullName) + strlen(rawurlencode($encoded)) > self::MAXIMUM_BYTES) {
            throw new CookieTooLarge("Cookie \"{$fullName}\" is larger than 4096 bytes.");
        }

        $this->bag->write($this->cookie($fullName, $encoded, $expires));
    }

    public function get(string $name, mixed $default = null): mixed
    {
        $decoded = $this->decode($this->fullName($name));

        if ($decoded === null) {
            return $default;
        }

        // An unprotected cookie is written by whoever wants to, including its type.
        if ($this->profile->protection === 'none' && $default !== null
            && get_debug_type($decoded->value) !== get_debug_type($default)) {
            return $default;
        }

        return $decoded->value;
    }

    public function has(string $name): bool
    {
        return $this->decode($this->fullName($name)) !== null;
    }

    /** @return array<array-key, mixed> */
    public function all(): array
    {
        $prefix = $this->profile->prefix;
        $cookies = [];

        foreach (array_keys($this->bag->all()) as $fullName) {
            $fullName = (string) $fullName;

            // Names set() and forget() would refuse are left out: a third party can create them.
            if (!str_starts_with($fullName, $prefix) || $fullName === $prefix || !self::isValidName($fullName)) {
                continue;
            }

            $decoded = $this->decode($fullName);

            if ($decoded !== null) {
                $cookies[substr($fullName, strlen($prefix))] = $decoded->value;
            }
        }

        return $cookies;
    }

    /** Sets the cookie only when it is missing. Returns whether it was set. */
    public function add(string $name, mixed $value, string|int|\DateInterval|\DateTimeInterface|null $ttl = null): bool
    {
        if ($this->has($name)) {
            return false;
        }

        $this->set($name, $value, $ttl);

        return true;
    }

    public function forget(string $name): void
    {
        $this->bag->delete($this->cookie($this->fullName($name), '', 1));
    }

    private function decode(string $fullName): ?Decoded
    {
        $raw = $this->bag->read($fullName);

        return $raw === null ? null : $this->codec->decode($raw, $fullName, ($this->clock)());
    }

    private function fullName(string $name): string
    {
        // Dots and spaces are rewritten to "_" by PHP on the way in, so they could never be read back.
        if (!self::isValidName($name)) {
            throw new InvalidName("Invalid cookie name \"{$name}\".");
        }

        return $this->profile->prefix . $name;
    }

    private static function isValidName(string $name): bool
    {
        return preg_match('/^[!#$%&\'*+\-^_`|~0-9A-Za-z]+$/D', $name) === 1;
    }

    /** Returns the Unix timestamp to send, or 0 for a session cookie. */
    private function expires(string|int|\DateInterval|\DateTimeInterface|null $ttl): int
    {
        $now = ($this->clock)();
        $ttl ??= $this->profile->lifetime;

        $expires = match (true) {
            $ttl === null => 0,
            is_string($ttl) => Duration::after($ttl, $now),
            is_int($ttl) => $ttl > 0 && $ttl <= self::LATEST_EXPIRY - $now ? $now + $ttl : null,
            $ttl instanceof \DateInterval => (new \DateTimeImmutable("@{$now}"))->add($ttl)->getTimestamp(),
            default => $ttl->getTimestamp(),
        };

        if ($expires === null || $expires > self::LATEST_EXPIRY || ($ttl !== null && $expires <= $now)) {
            throw new InvalidLifetime('The lifetime must end in the future and before the year 10000. Use forget() to delete a cookie.');
        }

        return $expires;
    }

    private function cookie(string $fullName, string $value, int $expires): SentCookie
    {
        return new SentCookie(
            $fullName,
            $value,
            $expires,
            $this->profile->path,
            $this->profile->domain,
            $this->profile->secure,
            $this->profile->httponly,
            $this->profile->samesite,
        );
    }
}
