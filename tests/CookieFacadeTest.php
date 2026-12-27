<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests;

use ElePHPant\Cookie\Cookie;
use ElePHPant\Cookie\CookieManager;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function ElePHPant\Cookie\cookie;

final class CookieFacadeTest extends TestCase
{
    private const KEY = '0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        Cookie::reset();
    }

    protected function tearDown(): void
    {
        Cookie::reset();
    }

    public function test_works_without_configuration(): void
    {
        Cookie::fake();

        Cookie::set('theme', 'dark');

        self::assertSame('dark', Cookie::get('theme'));
        self::assertTrue(Cookie::has('theme'));
        self::assertSame(['theme' => 'dark'], Cookie::all());
        self::assertFalse(Cookie::add('theme', 'light'));
        Cookie::forget('theme');
        self::assertFalse(Cookie::has('theme'));
    }

    public function test_profiles_do_not_leak_into_each_other(): void
    {
        $fake = Cookie::fake();
        Cookie::configure(['keys' => [self::KEY], 'profiles' => ['private' => ['protection' => 'encrypted']]]);

        Cookie::profile('private')->set('secret', 'x');
        Cookie::set('theme', 'dark');

        $fake->assertSet('theme', 'dark');
        self::assertSame('dark', $fake->sent()[1]->value);
        self::assertStringStartsWith('e1.', $fake->sent()[0]->value);
    }

    public function test_configure_after_fake_keeps_the_fake(): void
    {
        $fake = Cookie::fake(['seen' => '1']);

        Cookie::configure(['default' => ['prefix' => 'app_']]);
        Cookie::set('a', 'v');

        $fake->assertSet('a', 'v');
        self::assertSame('app_a', $fake->sent()[0]->name);
    }

    public function test_helper_reads_and_returns_the_manager(): void
    {
        Cookie::fake(['theme' => 'dark']);

        self::assertSame('dark', cookie('theme'));
        self::assertSame('light', cookie('missing', 'light'));
        self::assertInstanceOf(CookieManager::class, cookie());
    }

    public function test_reset_clears_configuration_and_fake(): void
    {
        Cookie::fake();
        Cookie::configure(['default' => ['prefix' => 'app_']]);
        Cookie::reset();
        $fake = Cookie::fake();

        Cookie::set('a', 'v');

        self::assertSame('a', $fake->sent()[0]->name);
    }

    public function test_fake_assertions_pass(): void
    {
        $fake = Cookie::fake();
        Cookie::configure(['keys' => [self::KEY], 'profiles' => ['p' => ['protection' => 'signed']]]);
        $fake->assertNothingSet();
        Cookie::forget('old');
        $fake->assertNothingSet();
        $fake->assertForgotten('old');

        Cookie::profile('p')->set('a', ['id' => 1]);

        $fake->assertSet('a', ['id' => 1], 'p');
        $fake->assertSet('a', profile: 'p');
    }

    /** @return iterable<string, array{string}> */
    public static function failingAssertions(): iterable
    {
        yield 'never set' => ['missing'];
        yield 'other value' => ['value'];
        yield 'null expected' => ['null'];
        yield 'forgotten is not set' => ['set-after-forget'];
        yield 'not forgotten' => ['forgotten'];
        yield 'something set' => ['nothing'];
    }

    #[DataProvider('failingAssertions')]
    public function test_fake_assertions_fail(string $case): void
    {
        $fake = Cookie::fake();
        Cookie::set('a', 'v');
        Cookie::set('gone', 'v');
        Cookie::forget('gone');

        $this->expectException(AssertionFailedError::class);

        match ($case) {
            'missing' => $fake->assertSet('b'),
            'value' => $fake->assertSet('a', 'other'),
            'null' => $fake->assertSet('a', null),
            'set-after-forget' => $fake->assertSet('gone'),
            'forgotten' => $fake->assertForgotten('a'),
            default => $fake->assertNothingSet(),
        };
    }
}
