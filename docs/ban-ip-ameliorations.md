# Ban IP / http_error_logs — pistes d’amélioration

Constat (code actuel) :
- `SecurityService::set()` (appelé sur 404 via `SiteSubscriber`) logue dans `http_error_logs` avec dédup stricte `(domain, url, referer, httpCode, requestMethod)`. Ignore `apple-touch-icon` et `private/disable.txt`.
- Ban immédiat (`SecurityService::setBan()`) : User-Agent vide/`"0"` ; ou URL matchant `private/forbidden.txt` **mais ban seulement si l’utilisateur est connecté** (et pas de log). Un anonyme qui probe une URL forbidden n’est pas banni.
- Cron horaire `BanIpMessage` (`0 */1 * * *`) : `BanIpMessageHandler` bannit les IP anonymes (`refuser IS NULL`) avec `>= 5` entrées `http_error_logs` **sur tout l’historique** (cache 1h, `HttpErrorLogsRepository::getAllinternetProtocolWithNbr()`), puis débannit les `ban_ip` créés il y a > 1 jour. `SecurityService::addBan()` ne renseigne pas `reason`. `getCurrentClientIp()` retombe sur `0.0.0.0`.
- Table observée (prod actuelle) : 3 lignes, toutes 404 (`/favicon.ico`, `/login` curl).

## Pistes (ordre impact/effort)

1. **Fenêtre temporelle (prioritaire)**
   - Compter les erreurs sur une fenêtre glissante (`createdAt >= :since`, ex. 1h/24h) au lieu de tout l’historique.
   - Exposer seuil + fenêtre (paramètre/const) plutôt que `5` en dur dans le handler.

2. **Corriger la logique `forbidden` / ban immédiat**
   - Bannir l’anonyme qui tape une URL de `private/forbidden.txt` (cas scanner). Pour un user connecté, préférer log/alerte plutôt que ban IP.
   - Garder le `return true` pour éviter de polluer les logs avec ces probes.

3. **Traçabilité et garde-fous**
   - Renseigner `BanIp.reason` : `auto: empty-ua`, `auto: forbidden-url`, `auto: 404-threshold`.
   - Ne jamais bannir `0.0.0.0` ni une whitelist (IP admin/monitoring) pour éviter les faux positifs irrécupérables.

4. **Réaction plus rapide**
   - Cron horaire = jusqu’à ~60 min de délai. Réduire la cadence (ex. `*/5 * * * *`) ou déclencher le ban dans `set()` quand le seuil fenêtré est franchi (COUNT ciblé).
   - Conserver le cron pour l’unban + la purge.

5. **Hygiène des données**
   - Purger les vieux `http_error_logs` (ex. > 30 j) dans le handler cron (aujourd’hui seuls les bans > 1 j sont supprimés).
   - Limiter/filtrer `requestData` (POST) pour ne pas stocker de données sensibles.
   - Ajouter un index `(internet_protocol, created_at)` (et vérifier l’index sur `refuser_id`) si le volume augmente.

6. **Signal utile**
   - La dédup stricte fait qu’une même URL martelée ne compte qu’1 fois (bot mono-URL sous le radar) ; les scans multi-URL sont bien captés. Option : compteur `hits` + `lastSeenAt` au lieu de lever la dédup.
   - Ignorer aussi `/favicon.ico` quand aucun favicon public n’est configuré (bruit vu en table), comme `apple-touch-icon`.

## Fichiers concernés
- `apps/src/Service/SecurityService.php` (log + ban immédiat + IP)
- `apps/src/MessageHandler/BanIpMessageHandler.php` (seuil/fenêtre/purge/unban)
- `apps/src/Repository/HttpErrorLogsRepository.php` (requête de comptage)
- `apps/src/Repository/BanIpRepository.php` (purge/unban)
- `apps/src/Entity/BanIp.php` (reason déjà présent)
- `apps/src/Event/Subscriber/SiteSubscriber.php` (déclenchement 404)
- `apps/src/Scheduler/CronSchedule.php` (cadence)

## Décisions (validées)

- Bans auto distingués par `ban_ip.automatic = true` + `reason` (`auto: empty-ua`, `auto: forbidden-url`, `auto: 404-threshold`). Les bans manuels (`automatic=false`) ne sont jamais purgés automatiquement.
- Seuil/fenêtre : constantes PHP `5` erreurs sur `24 h` (fenêtre glissante).
- Comptage du seuil : nombre de **lignes distinctes** actives (`lastSeenAt >= now-24h`, IP anonyme) ; `hits` garde le volume réel.
- Réaction : contrôle du seuil dans `set()` après log + cron `*/5` pour filet/unban/purge.
- Garde-fous : jamais bannir `0.0.0.0` ni les IP de `apps/private/whitelist-ip.txt`.
- URL forbidden + anonyme : ban auto immédiat, pas de log. URL forbidden + user connecté : pas de ban, log `http_error_logs` + notification admin.
- `requestData` : GET seulement (POST non stocké).
- Purge `http_error_logs` > 30 j dans le cron. Unban auto > 1 j.
