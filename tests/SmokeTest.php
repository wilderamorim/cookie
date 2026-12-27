<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests;

use PHPUnit\Framework\TestCase;

final class SmokeTest extends TestCase
{
    public function test_runs_on_supported_php(): void
    {
        self::assertTrue(PHP_VERSION_ID >= 80300);
    }
}
