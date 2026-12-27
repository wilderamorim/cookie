<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Codec;

use ElePHPant\Cookie\Codec\PlainCodec;
use ElePHPant\Cookie\Exceptions\InvalidValue;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;

final class PlainCodecTest extends TestCase
{
    #[DataProviderExternal(Values::class, 'all')]
    public function test_round_trips_types(mixed $value): void
    {
        $codec = new PlainCodec();
        $decoded = $codec->decode($codec->encode($value, 'n', 100), 'n', 0);

        self::assertSame($value, $decoded->value);
    }

    public function test_strings_travel_raw_and_empty_string_is_marked(): void
    {
        $codec = new PlainCodec();

        self::assertSame('theme', $codec->encode('theme', 'n', 0));
        self::assertSame('j:""', $codec->encode('', 'n', 0));
    }

    public function test_third_party_invalid_json_stays_string(): void
    {
        self::assertSame('j:{oops', (new PlainCodec())->decode('j:{oops', 'n', 0)->value);
    }

    public function test_binary_string_passes_raw(): void
    {
        $codec = new PlainCodec();

        self::assertSame("\xff\x00", $codec->decode($codec->encode("\xff\x00", 'n', 0), 'n', 0)->value);
    }

    #[DataProviderExternal(Values::class, 'unsupported')]
    public function test_rejects_unsupported_values(mixed $value): void
    {
        $this->expectException(InvalidValue::class);

        (new PlainCodec())->encode($value, 'n', 0);
    }
}
