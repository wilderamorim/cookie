<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Transport;

use ElePHPant\Cookie\Exceptions\HeadersAlreadySent;

final class NativeTransport implements Transport
{
    public function incoming(): array
    {
        // PHP turns "name[]=x" into an array: that is not a cookie this package wrote.
        return array_filter($_COOKIE, is_string(...));
    }

    public function send(SentCookie $cookie): void
    {
        if (headers_sent($file, $line)) {
            throw new HeadersAlreadySent("Cannot send cookie \"{$cookie->name}\": output started at {$file}:{$line}.");
        }

        setcookie($cookie->name, $cookie->value, [
            'expires' => $cookie->expires,
            'path' => $cookie->path,
            'domain' => $cookie->domain,
            'secure' => $cookie->secure,
            'httponly' => $cookie->httponly,
            'samesite' => $cookie->samesite,
        ]);
    }
}
