<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests;

use ElePHPant\Cookie\CookieBag;
use ElePHPant\Cookie\Transport\ArrayTransport;
use ElePHPant\Cookie\Transport\NativeTransport;
use ElePHPant\Cookie\Transport\SentCookie;
use PHPUnit\Framework\TestCase;

final class CookieBagTest extends TestCase
{
    public function test_writes_are_visible_in_the_same_request(): void
    {
        $transport = new ArrayTransport(['old' => '1']);
        $bag = new CookieBag($transport);

        $bag->write($this->cookie('new', '2'));

        self::assertSame('2', $bag->read('new'));
        self::assertSame(['old' => '1', 'new' => '2'], $bag->all());
        self::assertCount(1, $transport->sent);
    }

    public function test_delete_hides_an_incoming_cookie_until_flush(): void
    {
        $bag = new CookieBag(new ArrayTransport(['old' => '1']));

        $bag->delete($this->cookie('old', ''));

        self::assertNull($bag->read('old'));
        self::assertSame([], $bag->all());

        $bag->flush();

        self::assertSame('1', $bag->read('old'));
    }

    public function test_ignores_array_cookies_and_keeps_numeric_names(): void
    {
        $original = $_COOKIE;
        $_COOKIE = ['theme' => ['x'], 123 => 'a'];

        try {
            $incoming = (new NativeTransport())->incoming();
            $bag = new CookieBag(new NativeTransport());

            self::assertSame(['123' => 'a'], $incoming);
            self::assertSame('a', $bag->read('123'));
            self::assertNull($bag->read('theme'));
        } finally {
            $_COOKIE = $original;
        }
    }

    private function cookie(string $name, string $value): SentCookie
    {
        return new SentCookie($name, $value, 0, '/', '', true, true, 'Lax');
    }
}
