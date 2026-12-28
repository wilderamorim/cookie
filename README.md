# elephpant/cookie

Secure cookies for plain PHP, in one line, with no framework.

[![CI](https://github.com/wilderamorim/cookie/actions/workflows/ci.yml/badge.svg)](https://github.com/wilderamorim/cookie/actions/workflows/ci.yml)
[![Quality score](https://scrutinizer-ci.com/g/wilderamorim/cookie/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/wilderamorim/cookie)
[![Latest version](https://img.shields.io/packagist/v/elephpant/cookie.svg)](https://packagist.org/packages/elephpant/cookie)
[![PHP](https://img.shields.io/packagist/php-v/elephpant/cookie.svg)](https://packagist.org/packages/elephpant/cookie)
[![Downloads](https://img.shields.io/packagist/dt/elephpant/cookie.svg)](https://packagist.org/packages/elephpant/cookie)
[![License](https://img.shields.io/badge/license-MIT-brightgreen.svg)](LICENSE)

[Leia em português](README.pt-BR.md)

```php
use ElePHPant\Cookie\Cookie;

Cookie::set('theme', 'dark');            // Secure, HttpOnly, SameSite=Lax, 30 days
Cookie::get('theme', 'light');           // 'dark', already in this request
Cookie::set('cart', [10, 25], '7 days'); // arrays come back as arrays
Cookie::forget('cart');
```

## What you get

- Safe defaults: `Secure`, `HttpOnly`, `SameSite=Lax`, `Path=/`.
- Signed cookies (readable, not changeable) and encrypted cookies (AES-256-GCM).
- Profiles, so each kind of cookie has its own rules.
- Types are preserved: `'123'` stays a string, `false` stays `false`.
- A fake for your tests.
- No runtime dependencies besides `ext-json` and `ext-openssl`.

## Installation

```bash
composer require elephpant/cookie
```

Requires PHP 8.3 or newer. `Secure` cookies need HTTPS. For local development over plain HTTP, set `'secure' => false`.

## Everyday use

```php
Cookie::set('visits', 3);
Cookie::get('visits');           // 3
Cookie::has('visits');           // true
Cookie::add('visitor', 'abc');   // sets only if missing, returns true or false
Cookie::all();                   // every cookie the profile can read
Cookie::forget('visits');
```

Prefer a function?

```php
use function ElePHPant\Cookie\cookie;

cookie('theme', 'light');            // read
cookie()->set('theme', 'dark');      // the manager behind the facade
```

The function is namespaced on purpose, so it does not clash with Laravel's global `cookie()`.

Cookies are sent as headers, so write them before any output. Otherwise `HeadersAlreadySent` is thrown.

## Lifetime

The third argument of `set()` and `add()` accepts:

| Value | Meaning |
|---|---|
| `null` (default) | the profile lifetime |
| `'2 hours'`, `'1 week 3 days'` | from now; units: seconds, minutes, hours, days, weeks, fortnights, months, years |
| `3600` | seconds |
| `DateInterval`, `DateTimeInterface` | interval from now, or an exact moment |

A profile with `'lifetime' => null` creates session cookies.

## Profiles

```php
Cookie::configure([
    'keys' => [getenv('COOKIE_KEY')],   // at least 32 bytes
    'default' => ['lifetime' => '30 days'],
    'profiles' => [
        'private' => ['protection' => 'encrypted'],
        'signed' => ['protection' => 'signed'],
        'js' => ['httponly' => false],
        'device' => ['prefix' => '__Host-', 'lifetime' => '1 year'],
    ],
]);

Cookie::profile('private')->set('user', ['id' => 10]);
Cookie::profile('private')->get('user'); // ['id' => 10]
```

Every profile inherits from `default`.

| Option | Default | Accepts |
|---|---|---|
| `lifetime` | `'30 days'` | duration text or `null` |
| `path` | `'/'` | starts with `/` |
| `domain` | `''` | empty or a host name |
| `secure` | `true` | bool |
| `httponly` | `true` | bool |
| `samesite` | `'Lax'` | `Lax`, `Strict`, `None` (needs `secure`) |
| `protection` | `'none'` | `none`, `signed`, `encrypted` |
| `prefix` | `''` | text before the name; `__Host-` and `__Secure-` rules are enforced |
| `max_age` | `'1 day'` | server side validity of protected session cookies |
| `encrypter` | `null` | your own `Encrypter`, for `encrypted` profiles |

Generate a key once and keep it out of the repository:

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

To rotate, put the new key first: `'keys' => [$new, $old]`. The first key writes, all of them read.

## What is protected

| Profile | Visitor can read it | Visitor can change it |
|---|---|---|
| `none` | yes | yes |
| `signed` | yes | no |
| `encrypted` | no | no |

- Treat `none` cookies as user input. With a default of another type, `get()` returns the default.
- A tampered, expired or unknown cookie behaves as if it did not exist.
- Protected values are bound to the cookie name, so they cannot be copied to another cookie.
- A copy of a protected cookie keeps working until it expires. To revoke a login, keep state on the server.
- Names accept letters, digits and ``!#$%&'*+-^_`|~``. Dots and spaces are refused, because PHP rewrites them.
- Protected profiles only take valid UTF-8. Encode binary data first, with `base64_encode` for example.
- If your own encrypter throws while reading, the cookie counts as absent, so `add()` replaces it.
- Cookies over 4096 bytes throw `CookieTooLarge` instead of being dropped by the browser.

Reading a plain cookie from JavaScript: the value is URL encoded, and anything that is not a non-empty string is stored as
`j:` followed by JSON.

## Your own encryption

Implement `ElePHPant\Cookie\Encryption\Encrypter`. It must use authenticated encryption and authenticate `$context`,
which is the cookie name.

```php
interface Encrypter
{
    public function encrypt(string $plain, string $context): string;
    public function decrypt(string $payload, string $context): ?string; // null if tampered
}
```

```php
'vault' => ['protection' => 'encrypted', 'encrypter' => new SodiumEncrypter($key)],
```

Check it with the contract test shipped in the package (needs PHPUnit):

```php
final class SodiumEncrypterTest extends ElePHPant\Cookie\Testing\EncrypterContractTest
{
    protected function encrypter(): Encrypter
    {
        return new SodiumEncrypter(str_repeat('k', 32));
    }
}
```

The security of your own encrypter is up to you.

## Testing

```php
$fake = Cookie::fake(['theme' => 'dark']); // cookies the request arrives with

$controller->switchTheme();

$fake->assertSet('theme', 'light');
$fake->assertForgotten('cart');
```

When the code under test should not set any cookie, use `$fake->assertNothingSet()`. Deleting one still passes.

Call `Cookie::reset()` between tests.

## Long running servers

Under PHP-FPM or `mod_php` there is nothing to do. In servers that keep the process alive (FrankenPHP worker mode,
Laravel Octane), call `Cookie::flush()` at the end of every request. **Without it, one visitor can read values written
for another.** Swoole and RoadRunner are not supported, as they do not use PHP's own cookie functions.

## Upgrading from 2.x

3.0 is a rewrite. Read [UPGRADE.md](UPGRADE.md) before updating: some changes do not raise errors.

## Try it in the browser

Clone the repository and run the pages in [`examples/`](examples). You only need Docker:

```bash
docker compose run --rm php composer install
docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t examples
```

Open http://localhost:8000 (not `0.0.0.0`): Chrome and Firefox accept `Secure` cookies there without HTTPS. Safari may
need `'secure' => false`. One of the pages lets you alter a cookie and see the library refuse it.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md).

## License

MIT. See [LICENSE](LICENSE).
