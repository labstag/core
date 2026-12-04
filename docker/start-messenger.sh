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

SUPERVISOR_CONF="/etc/supervisor/supervisord.conf"
if [ "$(id -u)" -ne 0 ]; then
  # En dev (compose force user UID:GID), supervisor ne peut pas setuid vers www-data.
  RUNTIME_SUPERVISOR_DIR="$(mktemp -d /tmp/supervisor.XXXXXX)"
  cp -r /etc/supervisor/. "$RUNTIME_SUPERVISOR_DIR/"
  sed -i '/^user=/d' "$RUNTIME_SUPERVISOR_DIR"/conf.d/*.conf
  sed -i "s#^files = /etc/supervisor/conf.d/\*.conf#files = ${RUNTIME_SUPERVISOR_DIR}/conf.d/*.conf#" "$RUNTIME_SUPERVISOR_DIR/supervisord.conf"
  SUPERVISOR_CONF="$RUNTIME_SUPERVISOR_DIR/supervisord.conf"
fi

echo "▶️ Lancement Supervisor"
exec /usr/bin/supervisord -n -c "$SUPERVISOR_CONF"
