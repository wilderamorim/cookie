<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Transport;

final class ArrayTransport implements Transport
{
    /** @var list<SentCookie> */
    public array $sent = [];

    /** @param array<array-key, string> $incoming */
    public function __construct(private readonly array $incoming = []) {}

    public function incoming(): array
    {
        return $this->incoming;
    }

    public function send(SentCookie $cookie): void
    {
        $this->sent[] = $cookie;
    }
}
