<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Codec;

use ElePHPant\Cookie\Codec\EncryptedCodec;
use ElePHPant\Cookie\Encryption\Aes256GcmEncrypter;
use ElePHPant\Cookie\Encryption\Encrypter;
use ElePHPant\Cookie\Security\KeyRing;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;

final class EncryptedCodecTest extends TestCase
{
    #[DataProviderExternal(Values::class, 'all')]
    public function test_round_trips_types(mixed $value): void
    {
        $decoded = $this->codec()->decode($this->codec()->encode($value, 'n', 100), 'n', 99);

        self::assertNotNull($decoded);
        self::assertSame($value, $decoded->value);
    }

    public function test_uses_the_prefix_and_hides_the_value(): void
    {
        $encoded = $this->codec('c1.')->encode('top-secret', 'n', 100);

        self::assertStringStartsWith('c1.', $encoded);
        self::assertStringNotContainsString('top-secret', (string) base64_decode(strtr(substr($encoded, 3), '-_', '+/')));
        self::assertNull($this->codec('e1.')->decode($encoded, 'n', 0));
    }

    public function test_rejects_expired_and_garbage(): void
    {
        $encoded = $this->codec()->encode('v', 'n', 100);

        self::assertNull($this->codec()->decode($encoded, 'n', 100));
        self::assertNull($this->codec()->decode('e1.@@', 'n', 0));
        self::assertNull($this->codec()->decode('dark', 'n', 0));
    }

    public function test_custom_encrypter_exception_on_read_returns_null(): void
    {
        $broken = new class implements Encrypter {
            public function encrypt(string $plain, string $context): string
            {
                return $plain;
            }

            public function decrypt(string $payload, string $context): ?string
            {
                throw new \RuntimeException('boom');
            }
        };

        self::assertNull((new EncryptedCodec($broken, 'c1.'))->decode('c1.YWJj', 'n', 0));
    }

    private function codec(string $prefix = 'e1.'): EncryptedCodec
    {
        return new EncryptedCodec(new Aes256GcmEncrypter(new KeyRing([str_repeat('k', 32)])), $prefix);
    }
}
