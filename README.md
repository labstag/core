# @labstag/core

![Version](https://img.shields.io/badge/version-1.14.7-blue.svg?cacheSeconds=2592000)
![Documentation](https://img.shields.io/badge/documentation-yes-brightgreen.svg)
[![Maintenance](https://img.shields.io/badge/Maintained%3F-yes-green.svg)](https://github.com/labstag/core/graphs/commit-activity)
![Continuous Integration](https://github.com/labstag/core/workflows/CI%20Pipeline/badge.svg?branch=develop)

Application web basée sur **Symfony 8.1** et **PHP 8.5**, avec un front-end compilé via **Webpack Encore**.

## Prérequis

- **PHP** >= 8.5 (le conteneur fournit PHP 8.5 ; un PHP système plus ancien ne suffit pas)
- **Node.js** 26 (voir `.nvmrc`) + **npm**
- **Docker** + **Docker Swarm** initialisé (`docker swarm init`)
- **task** ([go-task](https://taskfile.dev/)) — runner Taskfile
- Sous-module **`taskfiles/`** (`git clone --recurse-submodules`)
- Dépôt **[koromerzhin/lampy](https://github.com/koromerzhin/lampy)** disponible au chemin `FOLDERLAMPY` (par défaut `./lampy`)

## Installation

```sh
git clone --recurse-submodules git@github.com:labstag/core.git labstag
cd labstag
cp .env.example .env
# Adapter les valeurs dans .env (SERVERNAME, FOLDERLAMPY, UID/GID, ...) 
# Les variables applicatives (APP_SECRET, DATABASE_URL, MAILER_DSN, ...) sont définies dans docker-compose-*.yml
npm install
```

## Stack de développement (Docker Swarm + lampy)

La stack complète repose sur `lampy` et les taskfiles. Commandes principales :

```sh
task exec                # Prépare l'env, récupère les images, déploie la stack, attend les services
task install-first       # Première installation Composer dans le conteneur www
task deploy              # Déploie les stacks Docker Compose
task waiting             # Attend que les services www/messenger soient prêts
task ls                  # Liste les services de la stack
task shell:www            # Shell dans le conteneur www
task shell:messenger      # Shell dans le conteneur messenger
```

> Le travail PHP/Symfony s'exécute dans le service Docker `www` via `task`.

## Commandes utiles

### Symfony / Composer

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

### Lint / Qualité

```sh
task lint:all
task quality:all          # lint + tests + phpstan
task quality:ci           # phpaudit + tests unitaires + phpstan
task phpstan              # niveau par défaut: 5 (config apps/phpstan.neon)
task fix:all
npm run eslint
npm run lint:stylelint
```

### Tests

Les tests PHPUnit utilisent SQLite (`apps/var/test.db`, défini dans `phpunit.xml.dist`) ; DAMA Doctrine Test Bundle encapsule les tests dans des transactions.

```sh
task test:setup           # Supprime var/test.db, crée le schéma + fixtures
task test:unit
task test:integration
task test:functional
task test:performance
task test:all             # setup + toutes les suites + cleanup
task test:cleanup
```

Test unique :

```sh
task cmd:www COMMAND="php bin/phpunit --filter 'TestName' tests/Unit/..." INTERACTIVE=false
```

## Structure du projet

- `apps/` — application Symfony : code PHP (`src/`), config, templates, migrations, tests, public.
- `apps/src/` — code applicatif (PSR-4 `Labstag\`), contrôleurs, entités, services, formulaires, extensions Twig, etc.
- `apps/tests/{Unit,Integration,Functional,Performance}` — suites PHPUnit (PSR-4 `Labstag\Tests\`).
- `assets/` — sources front (JS/SCSS) compilées par Webpack Encore vers `apps/public/build`.
- `taskfiles/` — sous-module contenant les includes Taskfile.
- `docker-compose-lampy.yml` / `docker-compose-hackariens.yml` / `docker-compose-test.yml` — définitions des stacks Docker.

## Images Docker

Images publiées :

- `koromerzhin/labstag:<version>` (application web, Apache/PHP)
- `koromerzhin/labstag-messenger:<version>` (worker Messenger, Supervisor)

Build/push (version par défaut `latest`) :

```sh
task docker:image VERSION=x.y.z
```

Exemple d'exécution :

```sh
docker run -d --name labstag \
  -p 80:80 \
  -e APP_ENV=prod \
  -e APP_SECRET=change_me \
  -e DATABASE_URL="mysql://user:pass@db:3306/labstag" \
  -v /host/public:/var/www/public \
  koromerzhin/labstag:latest
```

## Release

Le projet utilise [release-it](https://github.com/release-it/release-it) (config `.release-it.json`) :

```sh
npm run release
```

## Auteur

👤 **Koromerzhin**

- Site : [https://www.letoullec.fr](https://www.letoullec.fr)
- X/Twitter : [@koromerzhin](https://twitter.com/koromerzhin)
- GitHub : [@koromerzhin](https://github.com/koromerzhin)
- LinkedIn : [@koromerzhin](https://linkedin.com/in/koromerzhin)

## 🤝 Contributions

Les contributions, issues et demandes de fonctionnalités sont les bienvenues.
Consultez la page [issues](https://github.com/labstag/core/issues).

## 📝 Licence

Copyright © 2020 [Koromerzhin](https://github.com/koromerzhin).

Ce projet est sous licence [MIT](https://github.com/labstag/core/blob/develop/LICENSE).

## ✨ Contributeurs

Merci à ces personnes formidables ([emoji key](https://allcontributors.org/docs/en/emoji-key)) :

<!-- ALL-CONTRIBUTORS-LIST:START - Do not remove or modify this section -->
<!-- prettier-ignore-start -->
<!-- markdownlint-disable -->
<table>
  <tbody>
    <tr>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/koromerzhin"><img src="https://avatars0.githubusercontent.com/u/308012?v=4" width="100px;" alt=""/><br /><sub><b>Le TOULLEC Martial</b></sub></a></td>
    </tr>
  </tbody>
</table>

<!-- markdownlint-restore -->
<!-- prettier-ignore-end -->

<!-- ALL-CONTRIBUTORS-LIST:END -->

Ce projet suit la spécification [all-contributors](https://github.com/all-contributors/all-contributors). Contributions de tout type bienvenues !
