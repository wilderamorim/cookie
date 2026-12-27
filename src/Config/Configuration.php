<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Config;

use ElePHPant\Cookie\Encryption\Encrypter;
use ElePHPant\Cookie\Exceptions\InvalidConfiguration;
use ElePHPant\Cookie\Exceptions\UnknownProfile;

final readonly class Configuration
{
    private const DEFAULTS = [
        'lifetime' => '30 days',
        'path' => '/',
        'domain' => '',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
        'protection' => 'none',
        'prefix' => '',
        'max_age' => '1 day',
        'encrypter' => null,
    ];

    private const MINIMUM_KEY_BYTES = 32;

    /**
     * @param list<string> $keys
     * @param array<string, Profile> $profiles
     */
    private function __construct(public array $keys, private array $profiles) {}

    /** @param array<array-key, mixed> $config */
    public static function fromArray(array $config): self
    {
        self::assertKnown($config, ['keys', 'default', 'profiles'], 'configuration');

        $keys = self::keys($config['keys'] ?? []);
        $default = self::options($config['default'] ?? [], 'default');
        $custom = $config['profiles'] ?? [];

        if (!is_array($custom)) {
            throw new InvalidConfiguration('"profiles" must be an array.');
        }

        $profiles = ['default' => self::profileFrom('default', $default, [], $keys)];

        foreach ($custom as $name => $options) {
            $name = (string) $name;
            $profiles[$name] = self::profileFrom($name, $default, self::options($options, $name), $keys);
        }

        return new self($keys, $profiles);
    }

    public function profile(string $name): Profile
    {
        return $this->profiles[$name] ?? throw new UnknownProfile("Unknown cookie profile \"{$name}\".");
    }

    /** @return list<string> */
    private static function keys(mixed $keys): array
    {
        if (!is_array($keys)) {
            throw new InvalidConfiguration('"keys" must be an array of strings.');
        }

        $valid = [];

        foreach ($keys as $key) {
            if (!is_string($key) || strlen($key) < self::MINIMUM_KEY_BYTES) {
                throw new InvalidConfiguration('Every key must be a string with at least 32 bytes.');
            }

            $valid[] = $key;
        }

        return $valid;
    }

    /** @return array<array-key, mixed> */
    private static function options(mixed $options, string $profile): array
    {
        if (!is_array($options)) {
            throw new InvalidConfiguration("Profile \"{$profile}\" must be an array.");
        }

        self::assertKnown($options, array_keys(self::DEFAULTS), "profile \"{$profile}\"");

        return $options;
    }

    /**
     * @param array<array-key, mixed> $given
     * @param list<string> $known
     */
    private static function assertKnown(array $given, array $known, string $where): void
    {
        $unknown = array_diff(array_keys($given), $known);

        if ($unknown !== []) {
            throw new InvalidConfiguration("Unknown option in {$where}: " . implode(', ', $unknown) . '.');
        }
    }

    /**
     * @param array<array-key, mixed> $default
     * @param array<array-key, mixed> $own
     * @param list<string> $keys
     */
    private static function profileFrom(string $name, array $default, array $own, array $keys): Profile
    {
        $options = array_replace(self::DEFAULTS, $default, $own);
        $fail = static fn(string $option): InvalidConfiguration
            => new InvalidConfiguration("Invalid \"{$option}\" in profile \"{$name}\".");

        $lifetime = $options['lifetime'] === null
            ? null
            : (self::duration($options['lifetime']) ?? throw $fail('lifetime'));
        $maxAge = self::duration($options['max_age']) ?? throw $fail('max_age');

        $path = $options['path'];
        if (!is_string($path) || preg_match('#^/[^;,\s\x00-\x1F\x7F]*$#', $path) !== 1) {
            throw $fail('path');
        }

        $domain = $options['domain'];
        if (!is_string($domain) || ($domain !== ''
            && filter_var(ltrim($domain, '.'), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false)) {
            throw $fail('domain');
        }

        $secure = is_bool($options['secure']) ? $options['secure'] : throw $fail('secure');
        $httponly = is_bool($options['httponly']) ? $options['httponly'] : throw $fail('httponly');

        $samesite = $options['samesite'];
        if (!in_array($samesite, ['Lax', 'Strict', 'None'], true) || ($samesite === 'None' && !$secure)) {
            throw $fail('samesite');
        }

        $protection = $options['protection'];
        if (!in_array($protection, ['none', 'signed', 'encrypted'], true)) {
            throw $fail('protection');
        }

        $prefix = $options['prefix'];
        if (!is_string($prefix) || preg_match('/^[!#$%&\'*+\-^_`|~0-9A-Za-z]*$/D', $prefix) !== 1
            || (str_starts_with($prefix, '__Secure-') && !$secure)
            || (str_starts_with($prefix, '__Host-') && (!$secure || $path !== '/' || $domain !== ''))) {
            throw $fail('prefix');
        }

        if ($protection !== 'encrypted' && isset($own['encrypter'])) {
            throw $fail('encrypter');
        }

        $encrypter = $protection === 'encrypted' ? $options['encrypter'] : null;
        if ($encrypter !== null && !$encrypter instanceof Encrypter
            && !(is_string($encrypter) && is_subclass_of($encrypter, Encrypter::class))) {
            throw $fail('encrypter');
        }

        if ($protection !== 'none' && $encrypter === null && $keys === []) {
            throw new InvalidConfiguration("Profile \"{$name}\" is {$protection} and needs \"keys\".");
        }

        return new Profile(
            $lifetime,
            $path,
            $domain,
            $secure,
            $httponly,
            $samesite,
            $protection,
            $prefix,
            $maxAge,
            $encrypter,
        );
    }

    /** Returns the text when it is a positive relative duration, such as "2 hours". */
    private static function duration(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $seconds = strtotime($value, 0);

        return $seconds !== false && $seconds > 0 ? $value : null;
    }
}
