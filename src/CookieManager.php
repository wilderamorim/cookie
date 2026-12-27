<?php

declare(strict_types=1);

namespace ElePHPant\Cookie;

use ElePHPant\Cookie\Codec\Codec;
use ElePHPant\Cookie\Codec\EncryptedCodec;
use ElePHPant\Cookie\Codec\PlainCodec;
use ElePHPant\Cookie\Codec\SignedCodec;
use ElePHPant\Cookie\Config\Configuration;
use ElePHPant\Cookie\Config\Profile;
use ElePHPant\Cookie\Encryption\Aes256GcmEncrypter;
use ElePHPant\Cookie\Security\KeyRing;
use ElePHPant\Cookie\Transport\Transport;

final class CookieManager
{
    private readonly CookieBag $bag;

    /** @var \Closure(): int */
    private readonly \Closure $clock;

    /** @var array<string, Jar> */
    private array $jars = [];

    /** @param (\Closure(): int)|null $clock */
    public function __construct(
        private readonly Configuration $config,
        Transport $transport,
        ?\Closure $clock = null,
    ) {
        $this->bag = new CookieBag($transport);
        $this->clock = $clock ?? time(...);
    }

    public function profile(string $name = 'default'): Jar
    {
        return $this->jars[$name] ??= $this->jar($this->config->profile($name));
    }

    public function set(string $name, mixed $value, string|int|\DateInterval|\DateTimeInterface|null $ttl = null): void
    {
        $this->profile()->set($name, $value, $ttl);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->profile()->get($name, $default);
    }

    public function has(string $name): bool
    {
        return $this->profile()->has($name);
    }

    /** @return array<array-key, mixed> */
    public function all(): array
    {
        return $this->profile()->all();
    }

    public function add(string $name, mixed $value, string|int|\DateInterval|\DateTimeInterface|null $ttl = null): bool
    {
        return $this->profile()->add($name, $value, $ttl);
    }

    public function forget(string $name): void
    {
        $this->profile()->forget($name);
    }

    /** Call at the end of each request in long running servers, such as FrankenPHP workers or Octane. */
    public function flush(): void
    {
        $this->bag->flush();
    }

    private function jar(Profile $profile): Jar
    {
        return new Jar($profile, $this->codec($profile), $this->bag, $this->clock);
    }

    private function codec(Profile $profile): Codec
    {
        $encrypter = $profile->encrypter;

        return match ($profile->protection) {
            'none' => new PlainCodec(),
            'signed' => new SignedCodec(new KeyRing($this->config->keys)),
            'encrypted' => $encrypter === null
                ? new EncryptedCodec(new Aes256GcmEncrypter(new KeyRing($this->config->keys)), 'e1.')
                : new EncryptedCodec(is_string($encrypter) ? new $encrypter() : $encrypter, 'c1.'),
        };
    }
}
