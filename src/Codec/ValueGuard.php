<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Codec;

use ElePHPant\Cookie\Exceptions\InvalidValue;

final class ValueGuard
{
    /** Below the JSON limit of 512, and it also stops arrays that contain themselves. */
    private const MAXIMUM_DEPTH = 500;

    public static function assertSupported(mixed $value, int $depth = 0): void
    {
        if (is_array($value)) {
            if ($depth >= self::MAXIMUM_DEPTH) {
                throw new InvalidValue('The array is nested too deeply.');
            }

            foreach ($value as $item) {
                self::assertSupported($item, $depth + 1);
            }

            return;
        }

        if ($value !== null && !is_scalar($value)) {
            throw new InvalidValue('Cookies accept strings, numbers, booleans, null and arrays of these.');
        }

        if (is_float($value) && !is_finite($value)) {
            throw new InvalidValue('Cookies do not accept NAN or INF.');
        }
    }

    public static function toJson(mixed $data): string
    {
        try {
            return json_encode(
                $data,
                JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            );
        } catch (\JsonException $exception) {
            throw new InvalidValue('The value cannot be encoded: ' . $exception->getMessage(), 0, $exception);
        }
    }
}
