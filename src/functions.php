<?php

declare(strict_types=1);

namespace ElePHPant\Cookie;

/**
 * Reads a cookie, or returns the manager when called without a name.
 * Namespaced on purpose: a global cookie() would clash with Laravel's.
 */
function cookie(?string $name = null, mixed $default = null): mixed
{
    return $name === null ? Cookie::manager() : Cookie::get($name, $default);
}
