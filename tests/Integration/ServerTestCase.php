<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Integration;

use PHPUnit\Framework\TestCase;

/** Runs PHP's built-in web server while the tests of the class run. */
abstract class ServerTestCase extends TestCase
{
    protected static string $url;

    /** @var resource */
    private static $server;

    /** @return list<string> what comes after "php -S address" */
    abstract protected static function serverArguments(): array;

    public static function setUpBeforeClass(): void
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($probe);
        $address = (string) stream_socket_get_name($probe, false);
        fclose($probe);

        $server = proc_open(
            [PHP_BINARY, '-d', 'output_buffering=0', '-S', $address, ...static::serverArguments()],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );
        self::assertIsResource($server);
        self::$server = $server;
        self::$url = "http://{$address}";
        $anyStatus = stream_context_create(['http' => ['ignore_errors' => true]]);

        for ($attempt = 0; $attempt < 100; $attempt++) {
            if (@file_get_contents(self::$url . '/', false, $anyStatus) !== false) {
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
}
