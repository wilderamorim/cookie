# Changelog

## 3.0.0 (unreleased)

A rewrite. See [UPGRADE.md](UPGRADE.md).

### Added
- Static facade, namespaced `cookie()` function and injectable `CookieManager`.
- Profiles, signed cookies, key rotation, swappable `Encrypter`.
- `Cookie::fake()` and an encrypter contract test.
- Test suite, static analysis, Docker setup and CI.

### Changed
- PHP 8.3 or newer.
- Cookies are `Secure`, `HttpOnly` and `SameSite=Lax` by default.

### Fixed
- Encryption is authenticated (AES-256-GCM): 2.x accepted altered AES cookies.
- Values keep their type and are visible in the same request.

### Removed
- Base64 strategy and the "delete all cookies" call.
