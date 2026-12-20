#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"
sed -ri -e "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri -e "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Apply pending project config and migrations if database is reachable
if [ -n "${DATABASE_URL:-}" ] || [ -n "${CRAFT_DB_SERVER:-}" ]; then
  php craft up --interactive=0 || true
fi

exec apache2-foreground
