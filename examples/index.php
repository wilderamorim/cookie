<?php

declare(strict_types=1);

use function ElePHPant\Cookie\Examples\page_end;
use function ElePHPant\Cookie\Examples\page_start;

require __DIR__ . '/support.php';

page_start('elephpant/cookie examples');
?>
<p class="lead">Two small pages that write real cookies to your browser. Open the developer tools next to them
    (Application or Storage tab) to follow along.</p>

<ul class="links">
    <li>
        <a href="basic.php">Set, read and forget</a>
        <p>The three calls you use every day.</p>
    </li>
    <li>
        <a href="profiles.php">Three levels of protection</a>
        <p>The same text saved as <code>none</code>, <code>signed</code> and <code>encrypted</code>. Then you alter the
            cookies and see which ones the library refuses.</p>
    </li>
</ul>

<h2>If a cookie does not stick</h2>
<p>The library marks cookies as <code>Secure</code>. Chrome and Firefox accept that without HTTPS on
    <code>http://localhost</code>, so use that address and not <code>0.0.0.0</code> or your network IP.
    Safari may refuse it: there, change <code>SECURE</code> to <code>false</code> in
    <code>examples/support.php</code>. In your own project that is the <code>'secure' =&gt; false</code> option, for local
    development only.</p>
<?php page_end();
