# Git hooks — Design court

**Date :** 2026-12-05
**Statut :** approuvé

## Demande
Ajouter des git hooks au repo.

## Décision
- Hook `pre-commit` « complet ».
- Implémentation native, sans dépendance : dossier `.githooks/` versionné + `core.hooksPath`.
- Le hook lance `task fix:all` (auto-fix) puis `task lint:all` (bloquant). `fix:all` seul ne suffit pas car il est configuré avec `ignore_error: true` dans le Taskfile.
- Installation en une commande : `task hooks:install`.

## Hors scope
- `pre-push`, `commit-msg`, CI hooks.
- Gestionnaire externe (husky/lefthook/grumphp).
