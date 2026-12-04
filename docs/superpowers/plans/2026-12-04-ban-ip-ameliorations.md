# Ban IP / http_error_logs Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Fiabiliser le ban IP / `http_error_logs` en appliquant les 6 pistes de `docs/ban-ip-ameliorations.md` (fenêtre glissante, correctif forbidden, traçabilité/garde-fous, réaction rapide, hygiène, signal hits).

**Architecture:** Retouches directes dans les entités/services/repositories existants + 1 migration Doctrine. Pas de nouvelle abstraction. Le seuil est contrôlé dans `SecurityService::set()` après log et en filet par le cron `*/5`.

**Tech Stack:** PHP 8.4/Symfony 8.1, Doctrine ORM (Gedmo softdelete/timestampable), PHPUnit (unit), Messenger scheduler.

**Spec:** `docs/ban-ip-ameliorations.md`

## Global Constraints

- Git Flow (branche `feature/ban-ip-ameliorations`, pas de commit sur `main`).
- Seuil/ fenêtre en constantes PHP : `BAN_THRESHOLD = 5`, `BAN_WINDOW_HOURS = 24`, rétention logs `BAN_LOG_RETENTION_DAYS = 30`.
- Ban auto seulement ; bannir jamais `0.0.0.0` ni IP listée dans `apps/private/whitelist-ip.txt`.
- `requestData` ne stocke plus POST (GET seulement).
- Bans manuels (`automatic=false`) jamais purgés par le cron.
- Après modif code : `task fix:all`.

## Review Focus

- `0.0.0.0` / IP whitelistée ne doit jamais être insérée dans `ban_ip` (ni par `set()`, ni par le handler).
- URL `forbidden` + user connecté : pas de ban, mais log `http_error_logs` + notification admin.
- URL `forbidden` + anonyme : ban auto immédiat (`reason=auto: forbidden-url`), aucun log.
- Dédup : même clé (domain,url,referer,httpCode,requestMethod) => `hits++` + `lastSeenAt` mis à jour, pas de doublon.
- Seuil fenêtré compte les lignes distinctes actives (`lastSeenAt >= now-24h`, `refuser IS NULL`), pas le total historique.

---

### Task 1: Modèle de données (entités + migration)

**Files:**
- Modify: `apps/src/Entity/BanIp.php`
- Modify: `apps/src/Entity/HttpErrorLogs.php`
- Create: migration via `task doctrine:migration:diff` (ou `make:migration` dans le conteneur)

- [ ] **Step 1: `BanIp` — ajouter `automatic`**

Ajouter :
```php
#[ORM\Column]
protected bool $automatic = false;

public function isAutomatic(): bool { return $this->automatic; }
public function setAutomatic(bool $automatic): static { $this->automatic = $automatic; return $this; }
```

- [ ] **Step 2: `HttpErrorLogs` — ajouter `hits` + `lastSeenAt`**

Ajouter :
```php
#[ORM\Column(options: ['default' => 1])]
protected int $hits = 1;

#[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
protected ?DateTime $lastSeenAt = null;
```
(+ getters/setters `getHits/setHits/incrementHits/getLastSeenAt/setLastSeenAt`). `incrementHits()` fait `$this->hits++; return $this;`. Importer `DateTime` déjà présent via trait, mais utiliser `\DateTime`.

- [ ] **Step 3: Générer la migration**

Run (stack lancée) : `task doctrine:migration:diff` (ou commande équivalente du projet). Vérifier la migration : ajoute `automatic` (bool, default false, not null) à `ban_ip` ; ajoute `hits` (int, default 1) + `last_seen_at` (datetime nullable) + index sur `(internet_protocol, created_at)` à `http_error_logs`.

- [ ] **Step 4: Vérifier le mapping**

Run: `task doctrine:schema:validate`
Expected: mapping OK (la DB peut différer avant migrate).

- [ ] **Step 5: Commit**

```bash
git add apps/src/Entity/BanIp.php apps/src/Entity/HttpErrorLogs.php apps/migrations/
git commit -m "feat: add ban_ip.automatic and http_error_logs hits/lastSeenAt"
```

### Task 2: Repositories (fenêtre, comptage, purge)

**Files:**
- Modify: `apps/src/Repository/HttpErrorLogsRepository.php`
- Modify: `apps/src/Repository/BanIpRepository.php`

- [ ] **Step 1: `HttpErrorLogsRepository` — requêtes fenêtrées**

Remplacer/ajouter :
```php
public function getAllinternetProtocolWithNbr(int $nbr, DateTime $since): array
```
- filtre `hel.refuser IS NULL AND hel.lastSeenAt >= :since` (param `since`), groupe par IP, `HAVING COUNT(hel.internetProtocol) >= :nbr`, order desc. Clé cache inclut `$nbr` et timestamp du `$since` (ex. `...'-'.$since->getTimestamp()`).

```php
public function countRecentByInternetProtocol(string $internetProtocol, DateTime $since): int
```
- `COUNT(hel.id)` où `internetProtocol = :ip AND refuser IS NULL AND lastSeenAt >= :since`. Retourne `(int)`.

```php
public function deleteOlderThan(DateTime $before): int
```
- DQL `DELETE` sur les lignes `createdAt <= :before`, retourne nombre supprimé.

Imports : `DateTime`.

- [ ] **Step 2: `BanIpRepository` — purge des seuls bans auto**

```php
public function findOlderThanOneDayAutomatic(): array
```
- même fenêtre `createdAt <= now-1day` ET `b.automatic = true`.

- [ ] **Step 3: Commit**

```bash
git add apps/src/Repository/HttpErrorLogsRepository.php apps/src/Repository/BanIpRepository.php
git commit -m "feat: windowed http_error_logs queries and auto-ban purge"
```

### Task 3: SecurityService (garde-fous, forbidden, upsert, seuil)

**Files:**
- Modify: `apps/src/Service/SecurityService.php`
- Modify: `apps/tests/Unit/Service/SecurityServiceTest.php`

**Interfaces:**
- Consumes: `HttpErrorLogsRepository::countRecentByInternetProtocol(string, DateTime): int`
- Produces: `SecurityService::addBan(string $internetProtocol, string $reason = '', bool $automatic = false): void` ; constantes `BAN_THRESHOLD/BAN_WINDOW_HOURS`.

- [ ] **Step 1: Écrire les tests unitaires (rouge)**

Dans `apps/tests/Unit/Service/SecurityServiceTest.php`, ajouter :
- `addBanIgnoresZeroIp()` : `addBan('0.0.0.0')` ne doit pas appeler `save`.
- `addBanIgnoresWhitelistedIp()` : fichier whitelist contient l’IP => pas de `save`.
- `addBanSetsReasonAndAutomatic()` : appelle `save` avec un `BanIp` ayant reason+automatic.

Pattern du test existant (stubs PHPUnit). Pour whitelist, pointer `FileService::getFileInAdapter` vers un fichier temp contenant l’IP.

- [ ] **Step 2: Lancer pour voir l’échec**

Run: `task labstag:cmd-exec COMMAND="php bin/phpunit --filter SecurityServiceTest tests/Unit/Service/SecurityServiceTest.php" INTERACTIVE=false`
Expected: FAIL (signature/behavior pas encore en place).

- [ ] **Step 3: Implémenter**

Dans `SecurityService` :
- constantes : `private const BAN_THRESHOLD = 5; private const BAN_WINDOW_HOURS = 24;`
- constructeur : ajouter `private NotificationService $notificationService`.
- `addBan(string $internetProtocol, string $reason = '', bool $automatic = false): void` : return si `$internetProtocol === '0.0.0.0'` ou `$this->isWhitelistedIp($internetProtocol)` ou déjà existant ; sinon créer `BanIp`, set ip/enable/reason/automatic, save.
- `isWhitelistedIp(string $ip): bool` : lit `private/whitelist-ip.txt` (même pattern que `isForbiddenUrl`), compare exacte ligne par ligne (trim, ignore vides).
- `isIgnoredUrl()` : retourner true aussi si basename est `favicon.ico`.
- `set()` : extraire la création/upsert du log dans `logHttpError(Request $request, mixed $server, string $domain, string $url, string $agent, int $httpCode, ?User $user): void` (privé). `requestData` = `['get' => $request->query->all()]` (pas de POST). Sur clé existante : `incrementHits()`, `setLastSeenAt(new DateTime())`, save. Sur nouvelle : set `lastSeenAt(new DateTime())`, save.
- flux `set()` :
  - disable/ignored => return
  - agent vide/`0` => `addBan(ip, 'auto: empty-ua', true); return;`
  - forbidden + user connecté => `logHttpError(...)`; `notificationService->setNotification('Forbidden URL hit', sprintf('User %s hit forbidden url %s', $user->getUserIdentifier(), $url)); return;`
  - forbidden + anonyme => `addBan(ip, 'auto: forbidden-url', true); return;`
  - sinon `logHttpError(...)`; puis, uniquement si `$user === null`, `banIfThresholdReached($this->getCurrentClientIp())`.
- `banIfThresholdReached(string $ip): void` privé : ignore `0.0.0.0`/whitelist ; `$since = new DateTime('-'.self::BAN_WINDOW_HOURS.' hours')`; si `countRecentByInternetProtocol($ip, $since) >= self::BAN_THRESHOLD` => `addBan($ip, 'auto: 404-threshold', true)`.

- [ ] **Step 4: Lancer les tests**

Run: `task labstag:cmd-exec COMMAND="php bin/phpunit --filter SecurityServiceTest tests/Unit/Service/SecurityServiceTest.php" INTERACTIVE=false`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add apps/src/Service/SecurityService.php apps/tests/Unit/Service/SecurityServiceTest.php
git commit -m "feat: harden security service ban logic (window, whitelist, reasons)"
```

### Task 4: Handler cron + cadence + whitelist file

**Files:**
- Modify: `apps/src/MessageHandler/BanIpMessageHandler.php`
- Modify: `apps/src/Scheduler/CronSchedule.php`
- Create: `apps/private/whitelist-ip.txt` (vide, commentaire)

- [ ] **Step 1: Handler**

Constantes : `private const THRESHOLD = 5; private const WINDOW_HOURS = 24; private const LOG_RETENTION_DAYS = 30;`
- `$since = new DateTime('-'.self::WINDOW_HOURS.' hours');`
- `$data = $this->httpErrorLogsRepository->getAllinternetProtocolWithNbr(self::THRESHOLD, $since);`
- sur chaque IP : ignorer si == current client IP ; `addBan($internetProtocol, 'auto: 404-threshold', true)`.
- purge logs : `$before = new DateTime('-'.self::LOG_RETENTION_DAYS.' days'); $this->httpErrorLogsRepository->deleteOlderThan($before);`
- unban : `findOlderThanOneDayAutomatic()` seulement.

- [ ] **Step 2: Cron**

Dans `CronSchedule` : `RecurringMessage::cron('*/5 * * * *', new BanIpMessage())`.

- [ ] **Step 3: Créer `apps/private/whitelist-ip.txt`**

Contenu :
```
# Une IP par ligne. Ces IP ne seront jamais bannies automatiquement.
```

- [ ] **Step 4: Mettre à jour le test unitaire existant (constructeur SecurityService)**

Le constructeur de `SecurityService` a un argument de plus (`NotificationService`). Mettre à jour `SecurityServiceTest`.

- [ ] **Step 5: Lancer les tests unitaires**

Run: `task test:unit`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add apps/src/MessageHandler/BanIpMessageHandler.php apps/src/Scheduler/CronSchedule.php apps/private/whitelist-ip.txt apps/tests/Unit/Service/SecurityServiceTest.php
git commit -m "feat: tighten ban-ip cron (window, purge, */5, whitelist file)"
```

### Task 5: Vérification finale

**Files:**
- None (vérif)

- [ ] **Step 1: Lint/fix**

Run: `task fix:all`
Expected: propre (PHPCS/PHPCBF, rector, eslint/stylelint si assets touchés — non).

- [ ] **Step 2: Qualité ciblée**

Run: `task test:unit` (au minimum). Si stack dispo : `task quality:all`.
Expected: PASS.

- [ ] **Step 3: Mise à jour doc**

Ajouter dans `docs/ban-ip-ameliorations.md` une section `## Décisions` avec les choix validés (automatic bool, 5/24h constantes, POST non stocké, seuil sur lignes distinctes lastSeenAt, cron */5 + check dans set(), whitelist file).

- [ ] **Step 4: Commit doc**

```bash
git add docs/ban-ip-ameliorations.md docs/superpowers/plans/2026-12-04-ban-ip-ameliorations.md
git commit -m "docs: record ban-ip decisions and plan"
```
