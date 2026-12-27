<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests;

use ElePHPant\Cookie\Cookie;
use ElePHPant\Cookie\Encryption\Encrypter;
use ElePHPant\Cookie\Exceptions\InvalidConfiguration;
use ElePHPant\Cookie\Testing\EncrypterContractTest;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;

final class ReviewFindingsTest extends TestCase
{
    private const KEY = '0123456789abcdef0123456789abcdef';

    protected function tearDown(): void
    {
        Cookie::reset();
    }

    /** UPGRADE.md: what a 2.x cookie looks like to 3.0. */
    public function test_cookies_written_by_2x_as_documented(): void
    {
        Cookie::fake(['visits' => '5', 'user' => 'aGVsbG8gd29ybGQ=']);
        Cookie::configure(['keys' => [self::KEY], 'profiles' => ['private' => ['protection' => 'encrypted']]]);

        self::assertSame('5', Cookie::get('visits'));
        self::assertSame(0, Cookie::get('visits', 0));
        self::assertSame('aGVsbG8gd29ybGQ=', Cookie::get('user'));
        self::assertFalse(Cookie::profile('private')->has('user'));
    }

    public function test_every_name_returned_by_all_can_be_forgotten(): void
    {
        Cookie::fake(['x:y' => '1', 'ok' => '2']);

        foreach (array_keys(Cookie::all()) as $name) {
            Cookie::forget((string) $name);
        }

        self::assertSame([], Cookie::all());
    }

    public function test_keys_do_not_appear_in_exception_traces(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');

        try {
            foreach ([['typo' => 1], ['default' => ['path' => 'x']]] as $mistake) {
                try {
                    Cookie::configure(['keys' => [self::KEY]] + $mistake);
                    self::fail('Expected InvalidConfiguration.');
                } catch (InvalidConfiguration $exception) {
                    self::assertStringNotContainsString(self::KEY, print_r(self::libraryFrames($exception), true));
                }
            }
        } finally {
            ini_set('zend.exception_ignore_args', (string) $previous);
        }
    }

    /** @return list<array<string, mixed>> */
    private static function libraryFrames(\Throwable $exception): array
    {
        return array_values(array_filter($exception->getTrace(), static function (array $frame): bool {
            $class = $frame['class'] ?? '';

            return str_starts_with($class, 'ElePHPant\\Cookie\\') && !str_starts_with($class, 'ElePHPant\\Cookie\\Tests\\');
        }));
    }

    public function test_contract_catches_an_encrypter_with_a_random_key_per_instance(): void
    {
        $contract = new class ('contract') extends EncrypterContractTest {
            protected function encrypter(): Encrypter
            {
                // Broken: ignores the context and only "works" because each instance has its own key.
                return new class (random_bytes(32)) implements Encrypter {
                    public function __construct(private readonly string $key) {}

                    public function encrypt(string $plain, string $context): string
                    {
                        return hash_hmac('sha256', $plain, $this->key, true) . $plain;
                    }

                    public function decrypt(string $payload, string $context): ?string
                    {
                        $plain = substr($payload, 32);

                        return hash_equals($this->encrypt($plain, $context), $payload) ? $plain : null;
                    }
                };
            }
        };

        $this->expectException(AssertionFailedError::class);

        $contract->test_rejects_other_context();
    }
}
