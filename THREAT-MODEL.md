# Threat model

The library runs inside someone else's application. Everything in `$_COOKIE` is attacker controlled.

## Assets
- Integrity of `signed` and `encrypted` values, often used to keep identifiers between requests.
- Confidentiality of `encrypted` values.
- The application keys.

## Attackers
- The visitor, who can read, change, replay and copy any of their own cookies.
- A script injected in the page (cookies without `HttpOnly`) or a sibling subdomain that writes cookies.

## Guarantees
- No browser input raises an exception or yields a trusted value without a valid MAC or authentication tag.
- A protected value is bound to its full cookie name and expires on the server.
- Defaults are `Secure`, `HttpOnly`, `SameSite=Lax`.
- One request never reads what another wrote, provided long running servers call `flush()`.

## Not covered
- Replay of a copied cookie before it expires, and revocation.
- `none` cookies.
- Custom `Encrypter` implementations.
- CSRF, XSS and transport security of the application.
