<?php

declare(strict_types=1);

// What the example pages share. Nothing here is needed to use the library.

namespace ElePHPant\Cookie\Examples;

use ElePHPant\Cookie\Exceptions\CookieTooLarge;
use ElePHPant\Cookie\Exceptions\InvalidName;
use ElePHPant\Cookie\Exceptions\InvalidValue;

require dirname(__DIR__) . '/vendor/autoload.php';

// The library's default. Safari may refuse Secure cookies on http://localhost: use false there, for local development only.
const SECURE = true;

const NOT_KEPT = 'The browser did not keep the cookie. Open the page as http://localhost:8000. '
    . 'If you use Safari, see the note on the first page.';

/** Escapes text for HTML. Every value that is not written in the page itself goes through here. */
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Turns whatever a cookie contained into text. */
function text(mixed $value): string
{
    return is_string($value)
        ? $value
        : (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
}

/**
 * Reads one field of $_POST, $_GET or $_COOKIE. A visitor can send an array where text is expected.
 *
 * @param array<array-key, mixed> $source
 */
function field(array $source, string $name, string $default = ''): string
{
    $value = $source[$name] ?? null;

    return is_string($value) ? $value : $default;
}

/**
 * Sends the browser back with a GET, so the next page shows what it really holds.
 *
 * @param array<string, string> $query
 */
function redirect(string $page, array $query): never
{
    header('Location: ' . $page . '?' . http_build_query($query), true, 303);
    exit;
}

/** Says how to fix the problem. */
function explain(\Throwable $problem): string
{
    return match (true) {
        $problem instanceof InvalidName => 'Use only letters, numbers, "-" or "_" in the name. Spaces and dots are not allowed.',
        $problem instanceof CookieTooLarge => 'That is too large: a cookie holds up to 4096 bytes. Use a shorter text.',
        $problem instanceof InvalidValue => 'That text cannot be stored. Use valid UTF-8 text.',
        default => $problem->getMessage(),
    };
}

function page_start(string $title): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'");
    header('Cache-Control: no-store');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav aria-label="Examples">
    <a href="index.php">Examples</a>
    <a href="basic.php">Basic</a>
    <a href="profiles.php">Profiles</a>
</nav>
<main>
<h1><?= e($title) ?></h1>
<?php
}

function notice(?string $message, bool $isError): void
{
    if ($message !== null) {
        printf(
            '<p id="notice" class="notice%s" role="%s">%s</p>' . PHP_EOL,
            $isError ? ' error' : '',
            $isError ? 'alert' : 'status',
            e($message),
        );
    }
}

function page_end(): void
{
    ?>
</main>
</body>
</html>
<?php
}
