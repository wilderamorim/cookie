<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

final class ExamplesTest extends ServerTestCase
{
    private const SCRIPT = '<script>alert(1)</script>';

    /** @var array<string, string> what the browser holds, still URL encoded */
    private array $browser = [];

    protected static function serverArguments(): array
    {
        return ['-t', dirname(__DIR__, 2) . '/examples'];
    }

    #[DataProvider('pages')]
    public function test_page_renders(string $path, string $heading): void
    {
        [$status, $body] = $this->visit($path);

        self::assertSame(200, $status);
        self::assertStringContainsString("<h1>{$heading}</h1>", $body);
        self::assertStringContainsString('</html>', $body);
        self::assertStringNotContainsString('Warning', $body);
    }

    /** @return iterable<string, array{string, string}> */
    public static function pages(): iterable
    {
        yield 'index' => ['/', 'elephpant/cookie examples'];
        yield 'basic' => ['/basic.php', 'Set, read and forget'];
        yield 'profiles' => ['/profiles.php', 'Three levels of protection'];
    }

    public function test_sets_reads_and_forgets_a_cookie(): void
    {
        [, $body] = $this->submit('/basic.php', ['action' => 'set', 'name' => 'theme', 'value' => 'dark blue']);
        self::assertSame('dark blue', $this->textOf($body, 'current-value'));
        self::assertSame(['theme' => 'dark%20blue'], $this->browser);

        [, $body] = $this->submit('/basic.php', ['action' => 'read', 'name' => 'other']);
        self::assertStringContainsString('no cookie', $this->textOf($body, 'current-value'));

        [, $body] = $this->submit('/basic.php', ['action' => 'read', 'name' => 'theme']);
        self::assertSame('dark blue', $this->textOf($body, 'current-value'));

        [, $body] = $this->submit('/basic.php', ['action' => 'forget', 'name' => 'theme']);
        self::assertStringContainsString('no cookie', $this->textOf($body, 'current-value'));
        self::assertSame([], $this->browser);
    }

    public function test_says_so_when_the_browser_drops_the_cookie(): void
    {
        [, $body] = $this->visit('/basic.php?name=theme&done=set');

        self::assertStringContainsString('did not keep the cookie', $this->textOf($body, 'notice'));
    }

    /** @param array<string, mixed> $fields */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_gets_an_explanation(string $path, array $fields, string $message): void
    {
        [$status, $body] = $this->submit($path, $fields);

        self::assertSame(422, $status);
        self::assertStringContainsString($message, $this->textOf($body, 'notice'));
        self::assertStringContainsString('</html>', $body);
        self::assertStringNotContainsString('Warning', $body);
        self::assertStringNotContainsString(self::SCRIPT, $body);
        self::assertSame([], $this->browser);
    }

    /** @return iterable<string, array{string, array<string, mixed>, string}> */
    public static function invalidInput(): iterable
    {
        yield 'space in the name' => ['/basic.php', ['action' => 'set', 'name' => 'my theme', 'value' => 'x'], 'letters, numbers'];
        yield 'markup in the name' => ['/basic.php', ['action' => 'set', 'name' => self::SCRIPT, 'value' => self::SCRIPT], 'letters, numbers'];
        yield 'header injection' => ['/basic.php', ['action' => 'forget', 'name' => "a\r\nSet-Cookie: b=c"], 'letters, numbers'];
        yield 'empty name' => ['/basic.php', ['action' => 'read', 'name' => ''], 'letters, numbers'];
        yield 'long name' => ['/basic.php', ['action' => 'forget', 'name' => str_repeat('a', 5000)], '64 characters'];
        yield 'array as name' => ['/basic.php', ['action' => 'set', 'name' => ['x'], 'value' => ['x']], 'letters, numbers'];
        yield 'large value' => ['/basic.php', ['action' => 'set', 'name' => 'theme', 'value' => str_repeat('a', 5000)], 'too large'];
        yield 'large role' => ['/profiles.php', ['action' => 'save', 'role' => str_repeat('a', 5000)], 'too large'];
        // Fits in the plain cookie but not in the protected ones: none of them may be written.
        yield 'role that fits only one' => ['/profiles.php', ['action' => 'save', 'role' => str_repeat('a', 4000)], 'too large'];
        yield 'invalid UTF-8' => ['/profiles.php', ['action' => 'save', 'role' => "\xFF"], 'cannot be stored'];
        yield 'large altered cookie' => ['/profiles.php', ['action' => 'tamper', 'profile' => 'none', 'raw' => str_repeat('a', 5000)], 'too large'];
        yield 'empty altered cookie' => ['/profiles.php', ['action' => 'tamper', 'profile' => 'none', 'raw' => ''], 'Type something'];
        yield 'unknown profile' => ['/profiles.php', ['action' => 'tamper', 'profile' => 'nope', 'raw' => 'x'], 'Unknown action'];
        yield 'unknown action' => ['/basic.php', ['action' => 'nope'], 'Unknown action'];
    }

    public function test_every_profile_reads_what_it_wrote(): void
    {
        [, $body] = $this->submit('/profiles.php', ['action' => 'save', 'role' => 'visitor']);

        foreach (['none', 'signed', 'encrypted'] as $profile) {
            self::assertSame('visitor', $this->textOf($body, "read-{$profile}"));
        }

        self::assertSame('visitor', $this->textOf($body, 'raw-none'));
        self::assertStringStartsWith('s1.', $this->textOf($body, 'raw-signed'));
        self::assertStringContainsString('"v":"visitor"', $this->textOf($body, 'decoded-signed'));
        self::assertStringStartsWith('e1.', $this->textOf($body, 'raw-encrypted'));

        [, $body] = $this->submit('/profiles.php', ['action' => 'forget']);
        self::assertStringContainsString('no cookie', $this->textOf($body, 'raw-none'));
        self::assertSame([], $this->browser);
    }

    public function test_an_altered_plain_cookie_is_accepted(): void
    {
        $this->submit('/profiles.php', ['action' => 'save', 'role' => 'visitor']);
        [, $body] = $this->submit('/profiles.php', ['action' => 'tamper', 'profile' => 'none', 'raw' => 'admin']);

        self::assertSame('admin', $this->textOf($body, 'read-none'));
    }

    #[DataProvider('protectedProfiles')]
    public function test_an_altered_protected_cookie_is_refused(string $profile): void
    {
        [, $body] = $this->submit('/profiles.php', ['action' => 'save', 'role' => 'visitor']);
        $raw = $this->textOf($body, "raw-{$profile}");
        $raw[20] = $raw[20] === 'A' ? 'B' : 'A';

        [$status, $body] = $this->submit('/profiles.php', ['action' => 'tamper', 'profile' => $profile, 'raw' => $raw]);

        self::assertSame(200, $status);
        self::assertSame($raw, $this->browser["role_{$profile}"]);
        self::assertSame($raw, $this->textOf($body, "raw-{$profile}"));
        self::assertStringContainsString('Refused', $this->textOf($body, "read-{$profile}"));
        self::assertSame('visitor', $this->textOf($body, 'read-none'));
    }

    /** @return iterable<string, array{string}> */
    public static function protectedProfiles(): iterable
    {
        yield 'signed' => ['signed'];
        yield 'encrypted' => ['encrypted'];
    }

    public function test_markup_in_a_cookie_comes_out_escaped(): void
    {
        [, $basic] = $this->submit('/basic.php', ['action' => 'set', 'name' => 'theme', 'value' => self::SCRIPT]);
        [, $saved] = $this->submit('/profiles.php', ['action' => 'save', 'role' => self::SCRIPT]);
        [, $altered] = $this->submit('/profiles.php', ['action' => 'tamper', 'profile' => 'signed', 'raw' => '">' . self::SCRIPT]);

        self::assertSame(self::SCRIPT, $this->textOf($basic, 'current-value'));
        self::assertSame(self::SCRIPT, $this->textOf($saved, 'read-encrypted'));

        foreach ([$basic, $saved, $altered] as $body) {
            self::assertStringContainsString('&lt;script&gt;', $body);
            self::assertStringNotContainsString('<script', $body);
        }
    }

    public function test_cookies_of_an_unexpected_shape_do_not_break_the_page(): void
    {
        $this->browser = ['role_none[]' => 'x', 'role_signed' => 's1.AA', 'theme' => 'j:%7B%22a%22:1%7D'];

        [$status, $body] = $this->visit('/profiles.php');
        self::assertSame(200, $status);
        self::assertStringNotContainsString('Warning', $body);
        self::assertStringContainsString('Refused', $this->textOf($body, 'read-signed'));

        [, $body] = $this->visit('/basic.php?name=theme');
        self::assertSame('{"a":1}', $this->textOf($body, 'current-value'));

        [$status, $body] = $this->visit('/basic.php?name[]=theme&done[]=set');
        self::assertSame(200, $status);
        self::assertStringNotContainsString('Warning', $body);
    }

    /** @return array{int, string} */
    private function visit(string $path): array
    {
        return $this->request('GET', $path);
    }

    /**
     * Posts a form and follows the redirect, as a browser does.
     *
     * @param array<string, mixed> $fields
     * @return array{int, string}
     */
    private function submit(string $path, array $fields): array
    {
        return $this->request('POST', $path, http_build_query($fields));
    }

    /** @return array{int, string} */
    private function request(string $method, string $path, string $content = ''): array
    {
        $cookies = [];
        foreach ($this->browser as $name => $value) {
            $cookies[] = "{$name}={$value}";
        }

        $stream = fopen(self::$url . $path, 'r', false, stream_context_create(['http' => [
            'method' => $method,
            'header' => [
                'Content-Type: application/x-www-form-urlencoded',
                ...($cookies === [] ? [] : ['Cookie: ' . implode('; ', $cookies)]),
            ],
            'content' => $content,
            'follow_location' => 0,
            'ignore_errors' => true,
        ]]));
        self::assertIsResource($stream);
        $body = (string) stream_get_contents($stream);
        /** @var list<string> $headers */
        $headers = stream_get_meta_data($stream)['wrapper_data'];
        fclose($stream);

        $location = null;
        foreach ($headers as $header) {
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)(.*)$/i', $header, $match) === 1) {
                if (str_contains($match[3], '1970')) {
                    unset($this->browser[$match[1]]);
                } else {
                    $this->browser[$match[1]] = $match[2];
                }
            } elseif (preg_match('/^Location: (.+)$/i', $header, $match) === 1) {
                $location = $match[1];
            }
        }

        if ($location !== null) {
            self::assertSame('POST', $method, 'Only a form redirects.');

            return $this->visit('/' . $location);
        }

        return [(int) explode(' ', $headers[0] ?? '')[1], $body];
    }

    /** Returns the visible text of the element with this id. It must not contain other elements. */
    private function textOf(string $body, string $id): string
    {
        self::assertSame(1, preg_match('/ id="' . preg_quote($id, '/') . '"[^>]*>([^<]*)</', $body, $match), "No text in #{$id}.");

        return trim(html_entity_decode($match[1] ?? '', ENT_QUOTES | ENT_HTML5));
    }
}
