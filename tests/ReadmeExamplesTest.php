<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests;

use ElePHPant\Cookie\Cookie;
use PHPUnit\Framework\TestCase;

use function ElePHPant\Cookie\cookie;

/** Keeps the snippets of README.md honest. */
final class ReadmeExamplesTest extends TestCase
{
    protected function tearDown(): void
    {
        Cookie::reset();
    }

    public function test_quick_start(): void
    {
        $fake = Cookie::fake();

        Cookie::set('theme', 'dark');
        self::assertSame('dark', Cookie::get('theme', 'light'));
        Cookie::set('cart', [10, 25], '7 days');
        self::assertSame([10, 25], Cookie::get('cart'));
        self::assertTrue(Cookie::has('cart'));
        self::assertTrue(Cookie::add('visitor', 'abc'));
        Cookie::forget('cart');
        self::assertSame('dark', cookie('theme'));

        $fake->assertSet('theme', 'dark');
        $fake->assertForgotten('cart');
    }

    public function test_profiles(): void
    {
        $fake = Cookie::fake();
        Cookie::configure([
            'keys' => [str_repeat('k', 32)],
            'default' => ['lifetime' => '30 days'],
            'profiles' => [
                'private' => ['protection' => 'encrypted'],
                'signed' => ['protection' => 'signed'],
                'js' => ['httponly' => false],
                'device' => ['prefix' => '__Host-', 'lifetime' => '1 year'],
            ],
        ]);

        Cookie::profile('private')->set('user', ['id' => 10]);
        self::assertSame(['id' => 10], Cookie::profile('private')->get('user'));
        Cookie::profile('signed')->set('plan', 'pro');
        Cookie::profile('js')->set('locale', 'pt-BR');
        Cookie::profile('device')->set('id', 'xyz');

        $fake->assertSet('user', ['id' => 10], 'private');
        $fake->assertSet('plan', 'pro', 'signed');
        $fake->assertSet('id', profile: 'device');
    }
}
