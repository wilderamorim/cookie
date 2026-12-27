<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Testing;

use ElePHPant\Cookie\Encryption\Encrypter;
use PHPUnit\Framework\TestCase;

/** Extend this to check your own Encrypter. */
abstract class EncrypterContractTest extends TestCase
{
    abstract protected function encrypter(): Encrypter;

    public function test_round_trip(): void
    {
        foreach (['', 'value', "\x00\xff", str_repeat('a', 3000)] as $plain) {
            $encrypter = $this->encrypter();

            self::assertSame($plain, $encrypter->decrypt($encrypter->encrypt($plain, 'name'), 'name'));
        }
    }

    public function test_rejects_any_flipped_byte(): void
    {
        $encrypter = $this->encrypter();
        $payload = $encrypter->encrypt('{"role":"user"}', 'name');

        for ($i = 0; $i < strlen($payload); $i++) {
            $tampered = $payload;
            $tampered[$i] = chr(ord($tampered[$i]) ^ 1);

            self::assertNull($encrypter->decrypt($tampered, 'name'), "Byte {$i} was changed and accepted.");
        }
    }

    public function test_rejects_other_context(): void
    {
        $encrypter = $this->encrypter();
        $payload = $encrypter->encrypt('value', 'name');

        self::assertSame('value', $encrypter->decrypt($payload, 'name'));
        self::assertNull($encrypter->decrypt($payload, 'other'));
    }

    public function test_rejects_a_truncated_payload(): void
    {
        $encrypter = $this->encrypter();
        $payload = $encrypter->encrypt('value', 'name');

        for ($length = 0; $length < strlen($payload); $length++) {
            self::assertNull($encrypter->decrypt(substr($payload, 0, $length), 'name'), "Cut at {$length} bytes.");
        }
    }

    public function test_rejects_garbage(): void
    {
        self::assertNull($this->encrypter()->decrypt('', 'name'));
        self::assertNull($this->encrypter()->decrypt('garbage', 'name'));
        self::assertNull($this->encrypter()->decrypt(str_repeat('x', 64), 'name'));
    }
}
