#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"
sed -ri -e "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri -e "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Run one-time DB bootstrap in background so Apache binds $PORT immediately
if [ -n "${DATABASE_URL:-}" ] || [ -n "${CRAFT_DB_SERVER:-}" ]; then
  (
    php -r '
      require "vendor/autoload.php";
      $cfg = require "config/db.php";
      $schema = getenv("CRAFT_DB_SCHEMA") ?: "public";
      $prefix = getenv("CRAFT_DB_TABLE_PREFIX") ?: "";
      $pdo = new PDO($cfg->dsn, $cfg->user, $cfg->password, $cfg->attributes ?? []);
      if ($schema !== "public") {
        $pdo->exec("CREATE SCHEMA IF NOT EXISTS \"" . str_replace("\"", "", $schema) . "\"");
      }
      $stmt = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ?");
      $stmt->execute([$schema, $prefix . "info"]);
      if ($stmt->fetchColumn()) {
        exit(0);
      }
      if ($schema !== "public") {
        $pdo->exec("DROP SCHEMA IF EXISTS \"" . str_replace("\"", "", $schema) . "\" CASCADE");
        $pdo->exec("CREATE SCHEMA \"" . str_replace("\"", "", $schema) . "\"");
      }
      exit(2);
    '
    STATUS=$?
    if [ "$STATUS" -eq 2 ]; then
      php craft install --interactive=0 \
        --username=admin \
        --password="${CRAFT_ADMIN_PASSWORD:-AtlasAdmin2026!}" \
        --email=admin@atlasacademy.edu \
        --site-name="Atlas Learning Academy" \
        --site-url='${PRIMARY_SITE_URL}' \
        --language=en-US || true
      php craft plugin/install ckeditor --interactive=0 || true
      php craft migrate/all --interactive=0 || true
    elif [ "$STATUS" -eq 0 ]; then
      php craft up --interactive=0 || true
    fi
  ) >/proc/1/fd/1 2>/proc/1/fd/2 &
fi

exec apache2-foreground
