# Upgrading from 2.x to 3.0

Requires PHP 8.3 or newer.

## Changes that raise no error

Check these first. Your code keeps running and behaves differently.

| In 2.x | In 3.0 |
|---|---|
| `set('a', 'v', 20)` meant 20 **minutes** (or your `expiration` unit) | an integer is **seconds**: use `'20 minutes'` |
| `has('a', 'v')` compared the value | the second argument is ignored: use `get('a') === 'v'` |
| AES cookies were readable | `signed` and `encrypted` profiles ignore them: users stored there must sign in again. A `none` profile, the default, returns the encrypted text as is, so `if (get('user'))` is still true |
| `5`, `1.5` and booleans came back as numbers and booleans | they come back as strings, and `get('visits', 0)` returns `0` because the type differs |
| Plain arrays came back as arrays | they come back as the JSON text |
| Base64 cookies came back decoded | they come back as the Base64 text |
| `secure` and `httponly` were off | both are on: over plain HTTP set `'secure' => false`, and JavaScript needs `'httponly' => false` |

To avoid reading old values, rename the cookies you write with 3.0.

## API

| 2.x | 3.0 |
|---|---|
| `use ElePHPant\Cookie\Cookie\Cookie;` | `use ElePHPant\Cookie\Cookie;` |
| `new Cookie($options)` | `Cookie::configure([...])`, optional |
| `'expiration' => 'days'` | `'lifetime' => '30 days'` |
| `'encrypt_key' => '...'` | `'keys' => ['...']`, at least 32 bytes |
| `'encryption' => AES256EncryptionStrategy::class` | `'protection' => 'encrypted'` |
| `'encryption' => Base64EncryptionStrategy::class` | removed, it did not protect anything |
| `EncryptionStrategyInterface` | `Encryption\Encrypter` |
| `get()` without a name | `all()` |
| `destroy('a')` | `forget('a')` |
| `destroy()` without a name | removed: it also deleted the PHP session cookie |
| `setDoesntHave('a', 'v', 60)` | `add('a', 'v', '60 minutes')` |
| `setDoesntHave('a', 'v', 60, true)` (toggle) | `has('a') ? forget('a') : set('a', 'v', '60 minutes')` |
| `set()` returned `false` for `'0'` and `false` | they are stored |
