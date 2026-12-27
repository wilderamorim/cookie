<?php

declare(strict_types=1);

namespace ElePHPant\Cookie;

use ElePHPant\Cookie\Config\Configuration;
use ElePHPant\Cookie\Testing\CookieFake;
use ElePHPant\Cookie\Transport\ArrayTransport;
use ElePHPant\Cookie\Transport\NativeTransport;

/** Static access to one shared CookieManager. */
final class Cookie
{
    private static ?Configuration $configuration = null;

    private static ?ArrayTransport $fake = null;

    private static ?CookieManager $manager = null;

    /** @param array<array-key, mixed> $config */
    public static function configure(#[\SensitiveParameter] array $config): void
    {
        self::$configuration = Configuration::fromArray($config);
        self::$manager = null;
    }

    public static function manager(): CookieManager
    {
        return self::$manager ??= new CookieManager(self::configuration(), self::$fake ?? new NativeTransport());
    }

    public static function profile(string $name = 'default'): Jar
    {
        return self::manager()->profile($name);
    }

    public static function set(string $name, mixed $value, string|int|\DateInterval|\DateTimeInterface|null $ttl = null): void
    {
        self::manager()->set($name, $value, $ttl);
    }

    public static function get(string $name, mixed $default = null): mixed
    {
        return self::manager()->get($name, $default);
    }

    public static function has(string $name): bool
    {
        return self::manager()->has($name);
    }

    /** @return array<array-key, mixed> */
    public static function all(): array
    {
        return self::manager()->all();
    }

    public static function add(string $name, mixed $value, string|int|\DateInterval|\DateTimeInterface|null $ttl = null): bool
    {
        return self::manager()->add($name, $value, $ttl);
    }

    public static function forget(string $name): void
    {
        self::manager()->forget($name);
    }

    public static function flush(): void
    {
        self::manager()->flush();
    }

    /**
     * Keeps cookies in memory instead of sending headers, for tests.
     *
     * @param array<array-key, string> $incoming cookies the fake request arrives with
     */
    public static function fake(array $incoming = []): CookieFake
    {
        self::$fake = new ArrayTransport($incoming);
        self::$manager = null;

        return new CookieFake(self::$fake, self::configuration(...), self::manager(...));
    }

    public static function reset(): void
    {
        self::$configuration = null;
        self::$fake = null;
        self::$manager = null;
    }

    private static function configuration(): Configuration
    {
        return self::$configuration ??= Configuration::fromArray([]);
    }
}
