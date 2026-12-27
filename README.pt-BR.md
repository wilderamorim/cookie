# elephpant/cookie

Cookies seguros para PHP puro, em uma linha, sem framework.

[Read in English](README.md)

```php
use ElePHPant\Cookie\Cookie;

Cookie::set('theme', 'dark');            // Secure, HttpOnly, SameSite=Lax, 30 dias
Cookie::get('theme', 'light');           // 'dark', já nesta requisição
Cookie::set('cart', [10, 25], '7 days'); // array volta como array
Cookie::forget('cart');
```

## O que vem pronto

- Padrões seguros: `Secure`, `HttpOnly`, `SameSite=Lax`, `Path=/`.
- Cookie assinado (dá para ler, não dá para alterar) e cifrado (AES-256-GCM).
- Perfis, para cada tipo de cookie ter a sua regra.
- O tipo é preservado: `'123'` continua texto, `false` continua `false`.
- Um fake para os seus testes.
- Nenhuma dependência além de `ext-json` e `ext-openssl`.

## Instalação

```bash
composer require elephpant/cookie
```

Exige PHP 8.3 ou mais novo. Cookie `Secure` precisa de HTTPS. Em desenvolvimento sem HTTPS, use `'secure' => false`.

## Uso do dia a dia

```php
Cookie::set('visits', 3);
Cookie::get('visits');           // 3
Cookie::has('visits');           // true
Cookie::add('visitor', 'abc');   // grava só se não existir; devolve true ou false
Cookie::all();                   // todos os cookies que o perfil consegue ler
Cookie::forget('visits');
```

Prefere função?

```php
use function ElePHPant\Cookie\cookie;

cookie('theme', 'light');            // lê
cookie()->set('theme', 'dark');      // o gerenciador por trás da classe
```

A função tem namespace de propósito, para não brigar com o `cookie()` global do Laravel.

Cookie vai no cabeçalho, então grave antes de qualquer saída. Senão, `HeadersAlreadySent` é lançada.

## Validade

O terceiro argumento de `set()` e `add()` aceita:

| Valor | Significado |
|---|---|
| `null` (padrão) | a validade do perfil |
| `'2 hours'`, `'1 week 3 days'` | a partir de agora; unidades em inglês, de segundos a anos |
| `3600` | segundos |
| `DateInterval`, `DateTimeInterface` | intervalo a partir de agora, ou um momento exato |

Perfil com `'lifetime' => null` cria cookie de sessão.

## Perfis

```php
Cookie::configure([
    'keys' => [getenv('COOKIE_KEY')],   // pelo menos 32 bytes
    'default' => ['lifetime' => '30 days'],
    'profiles' => [
        'private' => ['protection' => 'encrypted'],
        'signed' => ['protection' => 'signed'],
        'js' => ['httponly' => false],
        'device' => ['prefix' => '__Host-', 'lifetime' => '1 year'],
    ],
]);

Cookie::profile('private')->set('user', ['id' => 10]);
Cookie::profile('private')->get('user'); // ['id' => 10]
```

Todo perfil herda de `default`.

| Opção | Padrão | Aceita |
|---|---|---|
| `lifetime` | `'30 days'` | texto de duração ou `null` |
| `path` | `'/'` | começa com `/` |
| `domain` | `''` | vazio ou um domínio |
| `secure` | `true` | bool |
| `httponly` | `true` | bool |
| `samesite` | `'Lax'` | `Lax`, `Strict`, `None` (exige `secure`) |
| `protection` | `'none'` | `none`, `signed`, `encrypted` |
| `prefix` | `''` | texto antes do nome; as regras de `__Host-` e `__Secure-` são cobradas |
| `max_age` | `'1 day'` | validade no servidor do cookie protegido de sessão |
| `encrypter` | `null` | o seu `Encrypter`, em perfil `encrypted` |

Gere a chave uma vez e deixe fora do repositório:

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Para trocar de chave, ponha a nova primeiro: `'keys' => [$nova, $antiga]`. A primeira grava, todas leem.

## O que fica protegido

| Perfil | O visitante lê | O visitante altera |
|---|---|---|
| `none` | sim | sim |
| `signed` | sim | não |
| `encrypted` | não | não |

- Trate cookie `none` como entrada do usuário. Se o padrão pedido for de outro tipo, `get()` devolve o padrão.
- Cookie adulterado, vencido ou desconhecido se comporta como se não existisse.
- O valor protegido fica preso ao nome do cookie, então não dá para copiar de um para outro.
- Uma cópia de cookie protegido continua valendo até vencer. Para revogar um login, guarde estado no servidor.
- O nome aceita letras, números e ``!#$%&'*+-^_`|~``. Ponto e espaço são recusados, porque o PHP os reescreve.
- Perfil protegido só aceita UTF-8 válido. Codifique dado binário antes, com `base64_encode` por exemplo.
- Se o seu `Encrypter` lançar exceção na leitura, o cookie conta como ausente, então `add()` o substitui.
- Cookie acima de 4096 bytes lança `CookieTooLarge`, em vez de ser descartado pelo navegador.

Para ler um cookie puro no JavaScript: o valor vai codificado para URL, e o que não for texto preenchido é gravado como
`j:` seguido de JSON.

## Sua própria criptografia

Implemente `ElePHPant\Cookie\Encryption\Encrypter`, com criptografia autenticada e autenticando o `$context`, que é o
nome do cookie.

```php
interface Encrypter
{
    public function encrypt(string $plain, string $context): string;
    public function decrypt(string $payload, string $context): ?string; // null se adulterado
}
```

```php
'vault' => ['protection' => 'encrypted', 'encrypter' => new SodiumEncrypter($key)],
```

Confira a sua classe com o teste de contrato que vem no pacote (precisa de PHPUnit):

```php
final class SodiumEncrypterTest extends ElePHPant\Cookie\Testing\EncrypterContractTest
{
    protected function encrypter(): Encrypter
    {
        return new SodiumEncrypter(str_repeat('k', 32));
    }
}
```

A segurança de um `Encrypter` próprio é responsabilidade sua.

## Testes

```php
$fake = Cookie::fake(['theme' => 'dark']); // cookies que chegam com a requisição

$controller->switchTheme();

$fake->assertSet('theme', 'light');
$fake->assertForgotten('cart');
```

Quando o código testado não deve definir cookie nenhum, use `$fake->assertNothingSet()`. Apagar um não reprova.

Chame `Cookie::reset()` entre os testes.

## Servidores que ficam no ar

Com PHP-FPM ou `mod_php` não precisa fazer nada. Em servidor que mantém o processo vivo (FrankenPHP em modo worker,
Laravel Octane), chame `Cookie::flush()` no fim de cada requisição. **Sem isso, um visitante pode ler valores gravados
para outro.** Swoole e RoadRunner não são suportados, porque não usam as funções de cookie do PHP.

## Vindo da 2.x

A 3.0 é uma reescrita. Leia o [UPGRADE.md](UPGRADE.md) antes de atualizar: algumas mudanças não geram erro.

## Teste no navegador

Clone o repositório e rode as páginas de [`examples/`](examples). Só precisa de Docker:

```bash
docker compose run --rm php composer install
docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t examples
```

Abra http://localhost:8000 (e não `0.0.0.0`): ali o Chrome e o Firefox aceitam cookie `Secure` sem HTTPS. O Safari pode
precisar de `'secure' => false`. Uma das páginas deixa você alterar um cookie e ver a biblioteca recusar.

## Contribuição e segurança

Veja [CONTRIBUTING.md](CONTRIBUTING.md) e [SECURITY.md](SECURITY.md).

## Licença

MIT. Veja [LICENSE](LICENSE).
