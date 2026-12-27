<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Security;

/** Derives one key for signing and another for encrypting. The first key writes, all of them read. */
final readonly class KeyRing
{
    /** @param list<string> $keys */
    public function __construct(#[\SensitiveParameter] private array $keys) {}

    /** @return list<string> */
    public function signingKeys(): array
    {
        return $this->derive('elephpant-cookie/sign');
    }

    /** @return list<string> */
    public function encryptionKeys(): array
    {
        return $this->derive('elephpant-cookie/encrypt');
    }

    /** @return list<string> */
    private function derive(string $purpose): array
    {
        return array_map(static fn(#[\SensitiveParameter] string $key): string => hash_hkdf('sha256', $key, 32, $purpose), $this->keys);
    }
}
