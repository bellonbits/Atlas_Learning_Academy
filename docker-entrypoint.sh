#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"
sed -ri -e "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri -e "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Initialize Craft CMS or apply pending project config & migrations if DB is configured
if [ -n "${DATABASE_URL:-}" ] || [ -n "${CRAFT_DB_SERVER:-}" ]; then
  HAS_INFO=$(php -r '
    require "vendor/autoload.php";
    $cfg = require "config/db.php";
    try {
      $prefix = getenv("CRAFT_DB_TABLE_PREFIX") ?: "";
      $schema = getenv("CRAFT_DB_SCHEMA") ?: "public";
      $pdo = new PDO($cfg->dsn, $cfg->user, $cfg->password, $cfg->attributes ?? []);
      $stmt = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ?");
      $stmt->execute([$schema, $prefix . "info"]);
      echo $stmt->fetchColumn() ? "1" : "0";
    } catch (Throwable $e) {
      echo "err";
    }
  ' || echo "err")

  if [ "$HAS_INFO" = "0" ]; then
    php craft install --interactive=0 \
      --username=admin \
      --password="${CRAFT_ADMIN_PASSWORD:-AtlasAdmin2026!}" \
      --email=admin@atlasacademy.edu \
      --site-name="Atlas Learning Academy" \
      --site-url='${PRIMARY_SITE_URL}' \
      --language=en-US || true
    php craft plugin/install ckeditor --interactive=0 || true
    php craft migrate/all --interactive=0 || true
  elif [ "$HAS_INFO" = "1" ]; then
    php craft up --interactive=0 || true
  fi
fi

exec apache2-foreground
