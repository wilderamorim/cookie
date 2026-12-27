<?php

declare(strict_types=1);

use ElePHPant\Cookie\Cookie;
use ElePHPant\Cookie\Exceptions\CookieException;
use ElePHPant\Cookie\Exceptions\CookieTooLarge;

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

const PROFILES = [
    'none' => 'A postcard. Anyone can read it and rewrite it.',
    'signed' => 'A postcard with a seal. Anyone can read it, but a change breaks the seal.',
    'encrypted' => 'A locked box. No one can read it or change it without the key.',
];

Cookie::configure([
    // Never do this in a real application: a key in the source code is a public key.
    // Generate your own and read it from the environment, as the README shows.
    'keys' => ['demo-key-for-the-examples-page-only'],
    'default' => ['lifetime' => '1 hour', 'secure' => SECURE],
    'profiles' => [
        'none' => ['protection' => 'none'],
        'signed' => ['protection' => 'signed'],
        'encrypted' => ['protection' => 'encrypted'],
    ],
]);

/** Plays the visitor who edits a cookie in the developer tools: the library is left out on purpose. */
function tamper(string $profile, string $raw): void
{
    if (!isset(PROFILES[$profile])) {
        throw new DomainException('Unknown action. Use one of the buttons.');
    }

    if ($raw === '') {
        throw new DomainException('Type something in the altered cookie. An empty one would just be deleted.');
    }

    if (strlen("role_{$profile}") + strlen(rawurlencode($raw)) > 4096) {
        throw new CookieTooLarge();
    }

    setcookie("role_{$profile}", $raw, [
        'expires' => time() + 3600,
        'path' => '/',
        'secure' => SECURE,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

$typed = null;
$error = null;

// A real form also needs a CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = field($_POST, 'action');
    $target = field($_POST, 'profile');

    try {
        switch ($action) {
            case 'save':
                $typed = field($_POST, 'role');
                foreach (array_keys(PROFILES) as $profile) {
                    Cookie::profile($profile)->set("role_{$profile}", $typed);
                }
                break;
            case 'forget':
                foreach (array_keys(PROFILES) as $profile) {
                    Cookie::profile($profile)->forget("role_{$profile}");
                }
                break;
            case 'tamper':
                tamper($target, field($_POST, 'raw'));
                break;
            default:
                throw new DomainException('Unknown action. Use one of the buttons.');
        }

        redirect('profiles.php', ['done' => $action, 'profile' => $target]);
    } catch (CookieException|DomainException $problem) {
        // All three cookies or none: drop the ones written before the problem.
        header_remove('Set-Cookie');
        Cookie::flush();
        http_response_code(422);
        $error = explain($problem);
    }
}

$cards = [];

foreach (PROFILES as $profile => $summary) {
    $jar = Cookie::profile($profile);
    $raw = field($_COOKIE, "role_{$profile}");
    $cards[$profile] = [
        'summary' => $summary,
        'raw' => $raw,
        'accepted' => $raw !== '' && $jar->has("role_{$profile}"),
        'value' => text($jar->get("role_{$profile}")),
        // Signing hides nothing: this needs no key. The first 32 bytes are the seal.
        'decoded' => $profile === 'signed' && str_starts_with($raw, 's1.')
            ? substr((string) base64_decode(strtr(substr($raw, 3), '-_', '+/')), 32)
            : '',
    ];
}

$done = field($_GET, 'done');
$target = field($_GET, 'profile');
$altered = $cards[$target] ?? null;

$message = $error ?? match (true) {
    $done === 'save' => $cards['none']['raw'] === '' ? NOT_KEPT : 'Saved in three cookies. Now alter one of them below.',
    $done === 'forget' => 'The three cookies were deleted.',
    $done !== 'tamper' || $altered === null => null,
    $altered['raw'] === '' => NOT_KEPT,
    !$altered['accepted'] => "Refused: the {$target} cookie was altered, so the library treats it as missing.",
    $target === 'none' => 'Accepted: nothing stops a visitor from rewriting a cookie without protection.',
    default => 'Accepted, because the content is still the original. Change a few characters in the middle.',
};

page_start('Three levels of protection');
notice($message, $error !== null);
?>
<form method="post" action="profiles.php" class="panel">
    <label for="role">Role to save</label>
    <input id="role" name="role" value="<?= e($typed ?? ($cards['encrypted']['accepted'] ? $cards['encrypted']['value'] : 'visitor')) ?>"
           placeholder="visitor" required autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="role-hint">
    <p id="role-hint" class="hint">Save "visitor", then try to become "admin" by altering the cookies.</p>
    <div class="buttons">
        <button name="action" value="save">Save in three cookies</button>
        <button name="action" value="forget" class="secondary" formnovalidate>Forget them</button>
    </div>
</form>

<div class="cards">
<?php foreach ($cards as $profile => $card): ?>
    <section class="card" aria-labelledby="title-<?= $profile ?>">
        <h2 id="title-<?= $profile ?>"><code><?= $profile ?></code></h2>
        <p class="summary"><?= e($card['summary']) ?></p>

        <h3>The browser holds</h3>
<?php if ($card['raw'] === ''): ?>
        <p id="raw-<?= $profile ?>" class="value empty">There is no cookie yet.</p>
<?php else: ?>
        <p id="raw-<?= $profile ?>" class="value"><?= e($card['raw']) ?></p>
<?php if ($card['decoded'] !== ''): ?>
        <p class="hint">Anyone can decode it, without the key:</p>
        <p id="decoded-<?= $profile ?>" class="value"><?= e($card['decoded']) ?></p>
<?php endif ?>

        <h3>The library reads</h3>
<?php if (!$card['accepted']): ?>
        <p id="read-<?= $profile ?>" class="value refused">Refused. has() is false and get() returns your default.</p>
<?php elseif ($card['value'] === ''): ?>
        <p id="read-<?= $profile ?>" class="value empty">An empty text.</p>
<?php else: ?>
        <p id="read-<?= $profile ?>" class="value accepted"><?= e($card['value']) ?></p>
<?php endif ?>

        <form method="post" action="profiles.php">
            <input type="hidden" name="profile" value="<?= $profile ?>">
            <label for="tamper-<?= $profile ?>">Alter the cookie</label>
            <textarea id="tamper-<?= $profile ?>" name="raw" rows="4" required autocomplete="off" autocapitalize="none"
                      spellcheck="false" placeholder="admin" aria-describedby="tamper-hint-<?= $profile ?>"><?= e($card['raw']) ?></textarea>
            <p id="tamper-hint-<?= $profile ?>" class="hint"><?= $profile === 'none'
                ? 'Type "admin" in its place.'
                : 'Change a few characters in the middle.' ?></p>
            <button name="action" value="tamper" class="secondary">Send altered cookie</button>
        </form>
<?php endif ?>
    </section>
<?php endforeach ?>
</div>

<h2>The code behind the page</h2>
<pre><code>Cookie::configure([
    'keys' =&gt; [getenv('COOKIE_KEY')],
    'profiles' =&gt; [
        'signed' =&gt; ['protection' =&gt; 'signed'],
        'encrypted' =&gt; ['protection' =&gt; 'encrypted'],
    ],
]);

Cookie::profile('signed')-&gt;set('role', 'visitor');
Cookie::profile('signed')-&gt;get('role', 'guest'); // 'guest' if someone altered it</code></pre>
<?php page_end();
