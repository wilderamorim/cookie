<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Codec;

use ElePHPant\Cookie\Codec\SignedCodec;
use ElePHPant\Cookie\Exceptions\InvalidValue;
use ElePHPant\Cookie\Security\Base64Url;
use ElePHPant\Cookie\Security\KeyRing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;

final class SignedCodecTest extends TestCase
{
    private const OLD = 'old-key-old-key-old-key-old-key-';
    private const NEW = 'new-key-new-key-new-key-new-key-';

    #[DataProviderExternal(Values::class, 'all')]
    public function test_round_trips_types(mixed $value): void
    {
        $encoded = $this->codec()->encode($value, 'n', 100);
        $decoded = $this->codec()->decode($encoded, 'n', 99);

        self::assertStringStartsWith('s1.', $encoded);
        self::assertNotNull($decoded);
        self::assertSame($value, $decoded->value);
    }

    public function test_rejects_any_flipped_byte(): void
    {
        $bytes = Base64Url::decode(substr($this->codec()->encode(['role' => 'user'], 'n', 100), 3));
        self::assertNotNull($bytes);

        for ($i = 0; $i < strlen($bytes); $i++) {
            $tampered = $bytes;
            $tampered[$i] = chr(ord($tampered[$i]) ^ 1);

            self::assertNull($this->codec()->decode('s1.' . Base64Url::encode($tampered), 'n', 0), "byte {$i}");
        }
    }

    public function test_rejects_other_name_other_key_and_expired(): void
    {
        $encoded = $this->codec()->encode('v', 'n', 100);

        self::assertNull($this->codec()->decode($encoded, 'other', 0));
        self::assertNull($this->codec(self::NEW)->decode($encoded, 'n', 0));
        self::assertNull($this->codec()->decode($encoded, 'n', 100));
    }

    /** @return iterable<string, array{string}> */
    public static function garbage(): iterable
    {
        yield 'empty' => [''];
        yield 'prefix only' => ['s1.'];
        yield 'not base64' => ['s1.@@@'];
        yield 'plain value' => ['dark'];
        yield 'too short' => ['s1.YWJj'];
    }

    #[DataProvider('garbage')]
    public function test_rejects_garbage(string $raw): void
    {
        self::assertNull($this->codec()->decode($raw, 'n', 0));
    }

    public function test_rotation_reads_old_keys_and_writes_with_the_first(): void
    {
        $encoded = $this->codec()->encode('v', 'n', 100);
        $rotated = new SignedCodec(new KeyRing([self::NEW, self::OLD]));

        self::assertSame('v', $rotated->decode($encoded, 'n', 0)?->value);
        self::assertSame('w', $this->codec(self::NEW)->decode($rotated->encode('w', 'n', 100), 'n', 0)?->value);
        self::assertNull($this->codec(self::NEW)->decode($encoded, 'n', 0));
    }

    public function test_rejects_binary_strings(): void
    {
        $this->expectException(InvalidValue::class);

        $this->codec()->encode("\xff", 'n', 100);
    }

    private function codec(string $key = self::OLD): SignedCodec
    {
        return new SignedCodec(new KeyRing([$key]));
    }
}
