#!/bin/bash
set -e

echo "🚀 Démarrage Messenger"

MAX_ATTEMPTS="${DB_WAIT_MAX_ATTEMPTS:-60}"
SLEEP_SECONDS="${DB_WAIT_SLEEP_SECONDS:-2}"
attempt=1

# Attente base de données
until symfony console about >/dev/null 2>&1; do
  if [ "$attempt" -ge "$MAX_ATTEMPTS" ]; then
    echo "❌ Base de données indisponible après ${MAX_ATTEMPTS} tentatives"
    exit 1
  fi
  echo "⏳ Attente DB... (${attempt}/${MAX_ATTEMPTS})"
  attempt=$((attempt + 1))
  sleep "$SLEEP_SECONDS"
done

echo "▶️ Lancement Supervisor"
exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
