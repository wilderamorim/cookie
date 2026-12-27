<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Tests\Encryption;

use ElePHPant\Cookie\Encryption\Aes256GcmEncrypter;
use ElePHPant\Cookie\Encryption\Encrypter;
use ElePHPant\Cookie\Security\KeyRing;
use ElePHPant\Cookie\Testing\EncrypterContractTest;

final class Aes256GcmEncrypterTest extends EncrypterContractTest
{
    private const OLD = 'old-key-old-key-old-key-old-key-';
    private const NEW = 'new-key-new-key-new-key-new-key-';

    protected function encrypter(): Encrypter
    {
        return new Aes256GcmEncrypter(new KeyRing([self::OLD]));
    }

    public function test_same_text_never_gives_the_same_payload(): void
    {
        self::assertNotSame($this->encrypter()->encrypt('v', 'n'), $this->encrypter()->encrypt('v', 'n'));
    }

    public function test_rejects_a_truncated_payload(): void
    {
        $payload = $this->encrypter()->encrypt('', 'n');

        self::assertNull($this->encrypter()->decrypt(substr($payload, 0, -1), 'n'));
        self::assertNull($this->encrypter()->decrypt(substr($payload, 0, 16), 'n'));
    }

    public function test_rotation_reads_old_keys_and_writes_with_the_first(): void
    {
        $payload = $this->encrypter()->encrypt('v', 'n');
        $rotated = new Aes256GcmEncrypter(new KeyRing([self::NEW, self::OLD]));
        $newOnly = new Aes256GcmEncrypter(new KeyRing([self::NEW]));

        self::assertSame('v', $rotated->decrypt($payload, 'n'));
        self::assertSame('w', $newOnly->decrypt($rotated->encrypt('w', 'n'), 'n'));
        self::assertNull($newOnly->decrypt($payload, 'n'));
    }
}
