<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Integration;

use PHPUnit\Framework\TestCase;

final class NativeTransportTest extends TestCase
{
    /** @var resource */
    private static $server;

    private static string $url;

    public static function setUpBeforeClass(): void
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($probe);
        $address = (string) stream_socket_get_name($probe, false);
        fclose($probe);

        $server = proc_open(
            [PHP_BINARY, '-d', 'output_buffering=0', '-S', $address, __DIR__ . '/server.php'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );
        self::assertIsResource($server);
        self::$server = $server;
        self::$url = "http://{$address}";

        for ($attempt = 0; $attempt < 100; $attempt++) {
            if (@file_get_contents(self::$url . '/') !== false) {
                return;
            }
            usleep(50_000);
        }

        self::fail('The test server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$server);
        proc_close(self::$server);
    }

    public function test_sends_secure_attributes_and_round_trips_the_value(): void
    {
        [, $headers] = $this->request('/set');
        $header = $this->setCookieHeader($headers);

        self::assertStringContainsString('path=/', $header);
        self::assertStringContainsString('secure', $header);
        self::assertStringContainsString('HttpOnly', $header);
        self::assertStringContainsString('SameSite=Lax', $header);

        self::assertSame(1, preg_match('/probe=([^;]*)/', $header, $match));
        [$body] = $this->request('/read', 'Cookie: probe=' . ($match[1] ?? ''));

        self::assertSame('a; b=c% +é', json_decode($body));
    }

    public function test_delete_expires_the_cookie_in_the_past(): void
    {
        [, $headers] = $this->request('/delete');

        self::assertStringContainsString('1970', $this->setCookieHeader($headers));
    }

    public function test_refuses_to_send_after_the_body_started(): void
    {
        [$body, $headers] = $this->request('/late');

        self::assertSame('body refused', $body);
        self::assertStringNotContainsString('Set-Cookie', implode("\n", $headers));
    }

    /** @return array{string, list<string>} */
    private function request(string $path, string $header = ''): array
    {
        $context = stream_context_create(['http' => ['header' => $header]]);
        $stream = fopen(self::$url . $path, 'r', false, $context);
        self::assertIsResource($stream);
        $body = (string) stream_get_contents($stream);
        /** @var list<string> $headers */
        $headers = stream_get_meta_data($stream)['wrapper_data'];
        fclose($stream);

        return [$body, $headers];
    }

    /** @param list<string> $headers */
    private function setCookieHeader(array $headers): string
    {
        $matches = array_values(array_filter($headers, static fn(string $line): bool => stripos($line, 'Set-Cookie:') === 0));
        self::assertCount(1, $matches);

        return $matches[0];
    }
}
