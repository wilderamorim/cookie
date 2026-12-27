<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests;

use ElePHPant\Cookie\Cookie;
use ElePHPant\Cookie\Exceptions\InvalidLifetime;
use ElePHPant\Cookie\Exceptions\InvalidValue;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeRabbitFindingsTest extends TestCase
{
    protected function tearDown(): void
    {
        Cookie::reset();
    }

    /** @return iterable<string, array{string|int|\DateTimeInterface}> */
    public static function hugeLifetimes(): iterable
    {
        yield 'integer overflow' => [PHP_INT_MAX];
        yield 'year above 9999' => ['9000 years'];
        yield 'date above 9999' => [new \DateTimeImmutable('@253402300800')];
    }

    #[DataProvider('hugeLifetimes')]
    public function test_absurd_lifetimes_are_rejected_by_the_package(string|int|\DateTimeInterface $ttl): void
    {
        Cookie::fake();

        $this->expectException(InvalidLifetime::class);

        Cookie::set('a', 'v', $ttl);
    }

    public function test_recursive_array_is_refused(): void
    {
        Cookie::fake();
        $value = [];
        $value['self'] = &$value;

        $this->expectException(InvalidValue::class);

        Cookie::set('a', $value);
    }

    public function test_too_deep_array_is_refused_instead_of_read_back_differently(): void
    {
        Cookie::fake();
        $value = 'x';
        for ($i = 0; $i < 600; $i++) {
            $value = [$value];
        }

        $this->expectException(InvalidValue::class);

        Cookie::set('a', $value);
    }

    public function test_fake_treats_a_leading_dot_in_the_domain_as_the_same_domain(): void
    {
        $fake = Cookie::fake();
        Cookie::configure(['profiles' => [
            'dotted' => ['domain' => '.example.com'],
            'bare' => ['domain' => 'example.com'],
        ]]);

        Cookie::profile('dotted')->set('id', '1');
        Cookie::profile('bare')->forget('id');

        $fake->assertForgotten('id', 'dotted');
    }

    public function test_fake_does_not_mix_profiles_that_differ_by_path(): void
    {
        $fake = Cookie::fake();
        Cookie::configure(['profiles' => ['admin' => ['path' => '/admin']]]);

        Cookie::profile('admin')->set('id', '1');

        $fake->assertSet('id', profile: 'admin');
        $this->expectException(AssertionFailedError::class);
        $fake->assertSet('id');
    }
}
