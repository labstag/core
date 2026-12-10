# Labstag

Application web basée sur **Symfony 8.1** / **PHP 8.5**, avec un front-end compilé via **Webpack Encore**.

![Version](https://img.shields.io/github/v/tag/labstag/core)
[![CI Pipeline](https://github.com/labstag/core/actions/workflows/ci.yml/badge.svg?branch=develop)](https://github.com/labstag/core/actions/workflows/ci.yml)
![Licence](https://img.shields.io/badge/licence-MIT-green.svg)

## Prérequis

- Docker + Docker Swarm (`docker swarm init`)
- [go-task](https://taskfile.dev/)
- Node.js 26 (voir `.nvmrc`) + npm
- Dépôt [koromerzhin/lampy](https://github.com/koromerzhin/lampy) disponible au chemin `FOLDERLAMPY` (par défaut `./lampy`)
- Sous-module `taskfiles/` (`git clone --recurse-submodules`)

> Le PHP local ne suffit pas (l’app requiert `>=8.5`, conteneur en 8.5). Les commandes PHP/Symfony passent par le service Docker `www` via `task`.

## Démarrage

```sh
git clone --recurse-submodules git@github.com:labstag/core.git labstag
cd labstag
cp .env.example .env
cp apps/.env.example apps/.env
# adapter .env (SERVERNAME, FOLDERLAMPY, UID/GID, DOCKERCOMPOSEFILE, ...)
npm install
task exec              # images + déploiement stack + attente services
task install-first     # première installation Composer (conteneur www)
```

## Commandes courantes

### Stack / conteneurs

```sh
task exec              # prépare l’env, déploie la stack, attend les services
task deploy            # déploie les stacks Docker Compose
task waiting           # attend www/messenger
task ls                # liste les services
task shell:www         # shell dans www
task shell:messenger   # shell dans messenger
task cmd:www COMMAND="php bin/console cache:clear"
```

### Symfony / Composer / Doctrine

```sh
task symfony:console CMD="cache:clear"
task composer:exec CMD="install"
task composer:outdated
task doctrine:migrate
task doctrine:schema:update
task doctrine:schema:validate
task doctrine:fixtures
```

### Assets (Webpack Encore)

```sh
npm run encore:dev
npm run encore:watch
npm run encore:build
```

### Lint / qualité

```sh
task lint:all
task fix:all
task phpstan
task quality:all       # lint + tests + phpstan
task quality:ci        # phpaudit + tests unitaires + phpstan
npm run eslint
npm run lint:stylelint
```

### Tests

Les tests PHPUnit tournent en SQLite (`apps/var/test.db`, `phpunit.xml.dist`) avec DAMA Doctrine Test Bundle (transactions).

```sh
task test:setup        # recrée var/test.db + schéma + fixtures
task test:unit
task test:integration
task test:functional
task test:performance
task test:all          # setup + toutes les suites + cleanup
task test:cleanup
```

Test unique :

```sh
task cmd:www COMMAND="php bin/phpunit --filter 'TestName' tests/Unit/..." INTERACTIVE=false
```

## Structure

- `apps/` — application Symfony (code PHP, config, templates, migrations, tests, public).
- `apps/src/` — code applicatif PSR-4 `Labstag\`.
- `apps/tests/{Unit,Integration,Functional,Performance}` — suites PHPUnit.
- `assets/` — sources front (JS/SCSS), compilées vers `apps/public/build`.
- `taskfiles/` — sous-module des includes Taskfile.
- `docker-compose-*.yml` — stacks Docker (lampy, hackariens, test).

## Images Docker

Images publiées :

- `koromerzhin/labstag:<version>` (web, Apache/PHP)
- `koromerzhin/labstag-messenger:<version>` (worker Messenger)

```sh
task docker:image VERSION=x.y.z
```

## Release

```sh
npm run release
```

## Licence

MIT — © [Koromerzhin](https://github.com/koromerzhin) (voir [LICENSE](LICENSE)).
