<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Security;

use ElePHPant\Cookie\Security\Base64Url;
use PHPUnit\Framework\TestCase;

final class Base64UrlTest extends TestCase
{
    public function test_only_the_canonical_text_is_accepted(): void
    {
        self::assertSame('a', Base64Url::decode('YQ'));
        // Same byte, different unused bits at the end.
        self::assertNull(Base64Url::decode('YR'));
        self::assertNull(Base64Url::decode('Y'));
        self::assertSame('', Base64Url::decode(''));
    }
}
