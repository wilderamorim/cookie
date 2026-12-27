# Contributing

Pull requests are welcome and credited. You only need Docker.

```bash
docker compose build
docker compose run --rm php composer install
docker compose run --rm php composer test
docker compose run --rm php composer stan
docker compose run --rm php composer cs
```

To use another PHP version: `PHP_VERSION=8.5 docker compose build`.

- Write the test first. A change in behaviour comes with a test and a README update.
- Code and documentation in English. `README.pt-BR.md` mirrors `README.md`.
- One change per pull request.
