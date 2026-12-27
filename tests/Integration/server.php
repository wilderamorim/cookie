<?php

declare(strict_types=1);

use ElePHPant\Cookie\Exceptions\HeadersAlreadySent;
use ElePHPant\Cookie\Transport\NativeTransport;
use ElePHPant\Cookie\Transport\SentCookie;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$transport = new NativeTransport();
$cookie = static fn(string $value, int $expires): SentCookie
    => new SentCookie('probe', $value, $expires, '/', '', true, true, 'Lax');

$uri = $_SERVER['REQUEST_URI'] ?? '/';

match (parse_url(is_string($uri) ? $uri : '/', PHP_URL_PATH)) {
    '/set' => $transport->send($cookie('a; b=c% +é', 0)),
    '/delete' => $transport->send($cookie('', 1)),
    '/read' => print(json_encode($transport->incoming()['probe'] ?? null)),
    '/late' => (static function () use ($transport, $cookie): void {
        echo 'body';
        flush();

        try {
            $transport->send($cookie('x', 0));
        } catch (HeadersAlreadySent) {
            echo ' refused';
        }
    })(),
    default => null,
};
