<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Codec;

/** Wraps a decoded value, so that a stored null differs from an unreadable cookie. */
final readonly class Decoded
{
    public function __construct(public mixed $value) {}
}
