<?php

declare(strict_types=1);

use ElePHPant\Cookie\Cookie;
use ElePHPant\Cookie\Exceptions\CookieException;
use ElePHPant\Cookie\Exceptions\InvalidName;

use function ElePHPant\Cookie\Examples\e;
use function ElePHPant\Cookie\Examples\explain;
use function ElePHPant\Cookie\Examples\field;
use function ElePHPant\Cookie\Examples\notice;
use function ElePHPant\Cookie\Examples\page_end;
use function ElePHPant\Cookie\Examples\page_start;
use function ElePHPant\Cookie\Examples\redirect;
use function ElePHPant\Cookie\Examples\text;

use const ElePHPant\Cookie\Examples\NOT_KEPT;
use const ElePHPant\Cookie\Examples\SECURE;

require __DIR__ . '/support.php';

// Optional: without this call the library uses the same safe defaults, for 30 days.
Cookie::configure(['default' => ['lifetime' => '1 hour', 'secure' => SECURE]]);

$name = field($_GET, 'name', 'theme');
$typed = null;
$error = null;

// Cookies are headers, so the form is handled before any output. A real form also needs a CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = field($_POST, 'action');
    $name = field($_POST, 'name');
    $typed = field($_POST, 'value');

    try {
        if (strlen($name) > 64) {
            throw new DomainException('Use a name with up to 64 characters.');
        }

        match ($action) {
            'set' => Cookie::set($name, $typed),
            'read' => Cookie::get($name),
            'forget' => Cookie::forget($name),
            default => throw new DomainException('Unknown action. Use one of the buttons.'),
        };

        redirect('basic.php', ['name' => $name, 'done' => $action]);
    } catch (CookieException|DomainException $problem) {
        http_response_code(422);
        $error = explain($problem);
    }
}

try {
    $exists = Cookie::has($name);
    $current = $exists ? text(Cookie::get($name)) : '';
} catch (InvalidName) {
    $exists = false;
    $current = '';
}

$message = $error ?? match (field($_GET, 'done')) {
    'set' => $exists ? 'Cookie saved.' : NOT_KEPT,
    'read' => $exists ? 'Cookie found.' : 'There is no cookie with this name.',
    'forget' => 'Cookie deleted.',
    default => null,
};

page_start('Set, read and forget');
notice($message, $error !== null);
?>
<form method="post" action="basic.php" class="panel">
    <label for="name">Cookie name</label>
    <input id="name" name="name" value="<?= e($name) ?>" placeholder="theme" required maxlength="64"
           autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="name-hint">
    <p id="name-hint" class="hint">Letters, numbers, "-" and "_". No spaces or dots.</p>

    <label for="value">Value to save</label>
    <input id="value" name="value" value="<?= e($typed ?? $current) ?>" placeholder="dark"
           autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="value-hint">
    <p id="value-hint" class="hint">Any text, up to about 4,000 letters. Only "Set" uses it.</p>

    <div class="buttons">
        <button name="action" value="set">Set</button>
        <button name="action" value="read" class="secondary">Read</button>
        <button name="action" value="forget" class="secondary">Forget</button>
    </div>
</form>

<h2>Current value of <code><?= e($name === '' ? '(no name)' : $name) ?></code></h2>
<?php if (!$exists): ?>
<p id="current-value" class="value empty">There is no cookie with this name.</p>
<?php elseif ($current === ''): ?>
<p id="current-value" class="value empty">The cookie exists and its text is empty.</p>
<?php else: ?>
<p id="current-value" class="value"><?= e($current) ?></p>
<?php endif ?>

<h2>The code behind the buttons</h2>
<pre><code>Cookie::set('theme', 'dark');
Cookie::get('theme');
Cookie::forget('theme');</code></pre>
<?php page_end();
