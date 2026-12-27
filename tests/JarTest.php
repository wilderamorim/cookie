<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests;

use ElePHPant\Cookie\Config\Configuration;
use ElePHPant\Cookie\CookieManager;
use ElePHPant\Cookie\Exceptions\CookieTooLarge;
use ElePHPant\Cookie\Exceptions\InvalidLifetime;
use ElePHPant\Cookie\Exceptions\InvalidName;
use ElePHPant\Cookie\Transport\ArrayTransport;
use ElePHPant\Cookie\Transport\SentCookie;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JarTest extends TestCase
{
    private const NOW = 1_800_000_000;

    private int $now = self::NOW;

    private ArrayTransport $transport;

    /** @return iterable<string, array{string|int|\DateInterval|\DateTimeInterface|null, int}> */
    public static function lifetimes(): iterable
    {
        yield 'profile default' => [null, self::NOW + 30 * 86400];
        yield 'text' => ['7 days', self::NOW + 7 * 86400];
        yield 'seconds' => [60, self::NOW + 60];
        yield 'interval' => [new \DateInterval('PT1H'), self::NOW + 3600];
        yield 'date' => [new \DateTimeImmutable('@' . (self::NOW + 10)), self::NOW + 10];
    }

    #[DataProvider('lifetimes')]
    public function test_lifetime_becomes_the_expiry(string|int|\DateInterval|\DateTimeInterface|null $ttl, int $expected): void
    {
        $this->manager()->set('a', 'v', $ttl);

        self::assertSame($expected, $this->lastSent()->expires);
    }

    /** @return iterable<string, array{string|int|\DateTimeInterface}> */
    public static function invalidLifetimes(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'past date' => [new \DateTimeImmutable('@' . (self::NOW - 1))];
        yield 'timezone letter' => ['x'];
        yield 'negative text' => ['-1 day'];
    }

    #[DataProvider('invalidLifetimes')]
    public function test_rejects_lifetime_that_is_not_in_the_future(string|int|\DateTimeInterface $ttl): void
    {
        $this->expectException(InvalidLifetime::class);

        $this->manager()->set('a', 'v', $ttl);
    }

    public function test_protected_session_cookie_still_expires_on_the_server(): void
    {
        $manager = $this->manager(['default' => ['protection' => 'signed', 'lifetime' => null, 'max_age' => '1 hour']]);

        $manager->set('a', 'v');

        self::assertSame(0, $this->lastSent()->expires);
        $this->now = self::NOW + 3599;
        self::assertSame('v', $manager->get('a'));
        $this->now = self::NOW + 3600;
        self::assertNull($manager->get('a'));
        self::assertFalse($manager->has('a'));
    }

    public function test_plain_value_of_another_type_gives_the_default(): void
    {
        $manager = $this->manager(incoming: ['theme' => 'j:["x"]']);

        self::assertSame('light', $manager->get('theme', 'light'));
        self::assertSame(['x'], $manager->get('theme'));
        self::assertSame('fallback', $manager->get('missing', 'fallback'));
    }

    public function test_add_only_sets_when_missing(): void
    {
        $manager = $this->manager();

        self::assertTrue($manager->add('a', 'first'));
        self::assertFalse($manager->add('a', 'second'));
        self::assertSame('first', $manager->get('a'));
    }

    public function test_tampered_cookie_is_treated_as_absent(): void
    {
        $manager = $this->manager(['default' => ['protection' => 'encrypted']], ['a' => 'e1.forged']);

        self::assertFalse($manager->has('a'));
        self::assertSame('d', $manager->get('a', 'd'));
    }

    public function test_forget_expires_with_the_profile_attributes(): void
    {
        $manager = $this->manager(['default' => ['path' => '/app', 'domain' => 'example.com', 'samesite' => 'Strict']]);

        $manager->forget('a');

        self::assertEquals(new SentCookie('a', '', 1, '/app', 'example.com', true, true, 'Strict'), $this->lastSent());
    }

    public function test_the_last_operation_of_the_request_wins(): void
    {
        $manager = $this->manager(incoming: ['a' => 'old', 'b' => 'old']);

        $manager->forget('a');
        $manager->set('a', 'new');
        $manager->set('b', 'new');
        $manager->forget('b');

        self::assertSame('new', $manager->get('a'));
        self::assertNull($manager->get('b'));
    }

    public function test_prefix_is_sent_and_stripped_from_all(): void
    {
        $manager = $this->manager(['profiles' => ['p' => ['prefix' => '__Host-']]], ['other' => 'x', '__Host-' => 'y']);

        $manager->profile('p')->set('a', 'v');

        self::assertSame('__Host-a', $this->lastSent()->name);
        self::assertSame(['a' => 'v'], $manager->profile('p')->all());
    }

    public function test_protected_all_returns_only_trusted_cookies(): void
    {
        $manager = $this->manager(['default' => ['protection' => 'signed']], ['PHPSESSID' => 'abc', '123' => 'x']);

        $manager->set('a', ['id' => 1]);

        self::assertSame(['a' => ['id' => 1]], $manager->all());
    }

    public function test_plain_all_returns_everything_including_numeric_names(): void
    {
        $manager = $this->manager(incoming: ['123' => 'x', 'PHPSESSID' => 'abc']);

        self::assertSame(['123' => 'x', 'PHPSESSID' => 'abc'], $manager->all());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'dot' => ['a.b'];
        yield 'space' => ['a b'];
        yield 'semicolon' => ['a;b'];
        yield 'bracket' => ['a[0]'];
        yield 'new line' => ["a\n"];
    }

    #[DataProvider('invalidNames')]
    public function test_rejects_invalid_names(string $name): void
    {
        $this->expectException(InvalidName::class);

        $this->manager()->set($name, 'v');
    }

    public function test_too_large_cookie_is_not_sent(): void
    {
        $manager = $this->manager(['profiles' => ['p' => ['protection' => 'encrypted']]]);
        $value = str_repeat('a', 3500);
        $manager->set('plain', $value);
        self::assertCount(1, $this->transport->sent);

        try {
            $manager->profile('p')->set('a', $value);
            self::fail('Expected CookieTooLarge.');
        } catch (CookieTooLarge) {
            self::assertCount(1, $this->transport->sent);
            self::assertNull($manager->get('a'));
        }
    }

    public function test_custom_encrypter_is_used_with_its_own_prefix(): void
    {
        $manager = $this->manager(['default' => [
            'protection' => 'encrypted',
            'encrypter' => Config\NullEncrypter::class,
        ]]);

        $manager->set('a', 'v');

        self::assertStringStartsWith('c1.', $this->lastSent()->value);
        self::assertSame('v', $manager->get('a'));
    }

    public function test_flush_forgets_what_was_written(): void
    {
        $manager = $this->manager();
        $manager->set('a', 'v');

        $manager->flush();

        self::assertNull($manager->get('a'));
    }

    /**
     * @param array<string, mixed> $config
     * @param array<array-key, string> $incoming
     */
    private function manager(array $config = [], array $incoming = []): CookieManager
    {
        $this->transport = new ArrayTransport($incoming);

        return new CookieManager(
            Configuration::fromArray($config + ['keys' => [str_repeat('k', 32)]]),
            $this->transport,
            fn(): int => $this->now,
        );
    }

    private function lastSent(): SentCookie
    {
        $cookie = $this->transport->sent[count($this->transport->sent) - 1] ?? null;
        self::assertNotNull($cookie);

        return $cookie;
    }
}
