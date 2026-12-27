<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Transport;

interface Transport
{
    /** @return array<array-key, string> cookies received with the request, keyed by name */
    public function incoming(): array;

    public function send(SentCookie $cookie): void;
}
