<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Codec;

final class Values
{
    /** @return iterable<string, array{mixed}> */
    public static function all(): iterable
    {
        yield 'empty string' => [''];
        yield 'zero string' => ['0'];
        yield 'numeric string' => ['123'];
        yield 'bool string' => ['true'];
        yield 'marker string' => ['j:x'];
        yield 'unicode' => ['héllo'];
        yield 'zero' => [0];
        yield 'int' => [123];
        yield 'whole float' => [1.0];
        yield 'float' => [1.5];
        yield 'true' => [true];
        yield 'false' => [false];
        yield 'null' => [null];
        yield 'empty array' => [[]];
        yield 'nested array' => [['a' => ['b' => 1]]];
    }

    /** @return iterable<string, array{mixed}> */
    public static function unsupported(): iterable
    {
        yield 'object' => [new \stdClass()];
        yield 'resource' => [STDIN];
        yield 'nan' => [NAN];
        yield 'object in array' => [['a' => new \stdClass()]];
    }
}
