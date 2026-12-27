<?php

declare(strict_types=1);

namespace ElePHPant\Cookie;

use ElePHPant\Cookie\Transport\SentCookie;
use ElePHPant\Cookie\Transport\Transport;

/** Incoming cookies plus what was written during the current request. */
final class CookieBag
{
    /** @var array<array-key, string|null> null marks a deleted cookie */
    private array $pending = [];

    public function __construct(private readonly Transport $transport) {}

    public function read(string $name): ?string
    {
        if (array_key_exists($name, $this->pending)) {
            return $this->pending[$name];
        }

        return $this->transport->incoming()[$name] ?? null;
    }

    /** @return array<array-key, string> */
    public function all(): array
    {
        // array_replace keeps numeric names, array_merge would renumber them.
        return array_filter(array_replace($this->transport->incoming(), $this->pending), is_string(...));
    }

    public function write(SentCookie $cookie): void
    {
        $this->transport->send($cookie);
        $this->pending[$cookie->name] = $cookie->value;
    }

    public function delete(SentCookie $cookie): void
    {
        $this->transport->send($cookie);
        $this->pending[$cookie->name] = null;
    }

    public function flush(): void
    {
        $this->pending = [];
    }
}
