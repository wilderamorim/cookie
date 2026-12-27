<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Testing;

use ElePHPant\Cookie\Config\Configuration;
use ElePHPant\Cookie\CookieManager;
use ElePHPant\Cookie\Transport\ArrayTransport;
use ElePHPant\Cookie\Transport\SentCookie;
use PHPUnit\Framework\Assert;

/** Assertions over the cookies sent during a test. Requires PHPUnit. */
final readonly class CookieFake
{
    /**
     * @param \Closure(): Configuration $configuration
     * @param \Closure(): CookieManager $manager
     */
    public function __construct(
        private ArrayTransport $transport,
        private \Closure $configuration,
        private \Closure $manager,
    ) {}

    /** @return list<SentCookie> */
    public function sent(): array
    {
        return $this->transport->sent;
    }

    /** The value is only compared when you pass it. */
    public function assertSet(string $name, mixed $value = new AnyValue(), string $profile = 'default'): void
    {
        $last = $this->last($name, $profile);

        Assert::assertTrue($last !== null && $last->value !== '', "Cookie \"{$name}\" was not set.");

        if (!$value instanceof AnyValue) {
            Assert::assertSame($value, ($this->manager)()->profile($profile)->get($name));
        }
    }

    public function assertForgotten(string $name, string $profile = 'default'): void
    {
        Assert::assertSame('', $this->last($name, $profile)?->value, "Cookie \"{$name}\" was not forgotten.");
    }

    public function assertNothingSet(): void
    {
        $set = array_filter($this->transport->sent, static fn(SentCookie $cookie): bool => $cookie->value !== '');

        Assert::assertSame([], array_values($set), 'Cookies were set.');
    }

    private function last(string $name, string $profile): ?SentCookie
    {
        $settings = ($this->configuration)()->profile($profile);
        $fullName = $settings->prefix . $name;

        foreach (array_reverse($this->transport->sent) as $cookie) {
            if ($cookie->name === $fullName && $cookie->path === $settings->path && ltrim($cookie->domain, '.') === ltrim($settings->domain, '.')) {
                return $cookie;
            }
        }

        return null;
    }
}
