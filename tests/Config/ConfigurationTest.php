<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Config;

use ElePHPant\Cookie\Config\Configuration;
use ElePHPant\Cookie\Exceptions\InvalidConfiguration;
use ElePHPant\Cookie\Exceptions\UnknownProfile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigurationTest extends TestCase
{
    private const KEY = '0123456789abcdef0123456789abcdef';

    public function test_default_profile_is_secure_without_configuration(): void
    {
        $profile = Configuration::fromArray([])->profile('default');

        self::assertSame('30 days', $profile->lifetime);
        self::assertSame('/', $profile->path);
        self::assertSame('', $profile->domain);
        self::assertTrue($profile->secure);
        self::assertTrue($profile->httponly);
        self::assertSame('Lax', $profile->samesite);
        self::assertSame('none', $profile->protection);
        self::assertSame('', $profile->prefix);
        self::assertSame('1 day', $profile->maxAge);
        self::assertNull($profile->encrypter);
    }

    public function test_profiles_inherit_from_default(): void
    {
        $config = Configuration::fromArray([
            'default' => ['lifetime' => '7 days'],
            'profiles' => ['js' => ['httponly' => false]],
        ]);

        self::assertFalse($config->profile('js')->httponly);
        self::assertSame('7 days', $config->profile('js')->lifetime);
        self::assertTrue($config->profile('default')->httponly);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidConfigurations(): iterable
    {
        $profile = static fn(array $options): array => [['keys' => [self::KEY], 'profiles' => ['p' => $options]]];

        yield 'unknown top key' => [['defaults' => []]];
        yield 'unknown option' => $profile(['lifetimes' => '1 day']);
        yield 'lifetime text' => $profile(['lifetime' => 'banana']);
        yield 'lifetime negative' => $profile(['lifetime' => '-1 day']);
        yield 'lifetime empty' => $profile(['lifetime' => '']);
        yield 'lifetime timezone letter' => $profile(['lifetime' => 'x']);
        yield 'lifetime not a duration' => $profile(['lifetime' => 'tomorrow']);
        yield 'max_age null' => $profile(['max_age' => null]);
        yield 'path' => $profile(['path' => 'x']);
        yield 'path with separator' => $profile(['path' => '/a;b']);
        yield 'domain' => $profile(['domain' => 'a b']);
        yield 'secure' => $profile(['secure' => 'yes']);
        yield 'httponly' => $profile(['httponly' => 1]);
        yield 'samesite' => $profile(['samesite' => 'lax2']);
        yield 'samesite none insecure' => $profile(['samesite' => 'None', 'secure' => false]);
        yield 'protection' => $profile(['protection' => 'base64']);
        yield 'prefix' => $profile(['prefix' => 'a.b']);
        yield 'secure prefix' => $profile(['prefix' => '__Secure-', 'secure' => false]);
        yield 'host prefix path' => $profile(['prefix' => '__Host-', 'path' => '/x']);
        yield 'host prefix domain' => $profile(['prefix' => '__Host-', 'domain' => 'example.com']);
        yield 'encrypter without encrypted' => $profile(['encrypter' => NullEncrypter::class]);
        yield 'encrypter class' => $profile(['protection' => 'encrypted', 'encrypter' => \stdClass::class]);
        yield 'keys not a list of strings' => [['keys' => [123]]];
        yield 'profiles not arrays' => [['profiles' => ['p' => 'x']]];
    }

    /** @param array<string, mixed> $config */
    #[DataProvider('invalidConfigurations')]
    public function test_rejects_invalid_option(array $config): void
    {
        $this->expectException(InvalidConfiguration::class);

        Configuration::fromArray($config);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function missingKeys(): iterable
    {
        yield 'signed' => [['default' => ['protection' => 'signed']]];
        yield 'encrypted' => [['profiles' => ['p' => ['protection' => 'encrypted']]]];
        yield 'short key' => [['keys' => [str_repeat('a', 31)]]];
    }

    /** @param array<string, mixed> $config */
    #[DataProvider('missingKeys')]
    public function test_protected_profile_requires_key(array $config): void
    {
        $this->expectException(InvalidConfiguration::class);

        Configuration::fromArray($config);
    }

    public function test_custom_encrypter_needs_no_key(): void
    {
        $encrypter = new NullEncrypter();
        $config = Configuration::fromArray([
            'profiles' => ['p' => ['protection' => 'encrypted', 'encrypter' => $encrypter]],
        ]);

        self::assertSame($encrypter, $config->profile('p')->encrypter);
    }

    public function test_inherited_encrypter_is_ignored_by_unencrypted_profile(): void
    {
        $config = Configuration::fromArray([
            'default' => ['protection' => 'encrypted', 'encrypter' => NullEncrypter::class],
            'profiles' => ['plain' => ['protection' => 'none']],
        ]);

        self::assertNull($config->profile('plain')->encrypter);
    }

    public function test_accepts_empty_domain_and_null_lifetime(): void
    {
        $profile = Configuration::fromArray(['default' => ['domain' => '', 'lifetime' => null]])->profile('default');

        self::assertNull($profile->lifetime);
    }

    public function test_unknown_profile_throws(): void
    {
        $this->expectException(UnknownProfile::class);

        Configuration::fromArray([])->profile('nope');
    }
}
