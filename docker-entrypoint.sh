#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"
sed -ri -e "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri -e "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Run one-time DB bootstrap in background using session-level advisory lock
if [ -n "${DATABASE_URL:-}" ] || [ -n "${CRAFT_DB_SERVER:-}" ]; then
  (
    set +e
    php -r '
      require "vendor/autoload.php";
      $cfg = require "config/db.php";
      $schema = preg_replace("/[^a-zA-Z0-9_]/", "", getenv("CRAFT_DB_SCHEMA") ?: "public");
      $prefix = getenv("CRAFT_DB_TABLE_PREFIX") ?: "atlas_";
      $pdo = new PDO($cfg->dsn, $cfg->user, $cfg->password, $cfg->attributes ?? []);
      $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
      if (!$pdo->query("SELECT pg_try_advisory_lock(987654321)")->fetchColumn()) {
        exit(1);
      }
      $stmt = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ?");
      $stmt->execute([$schema, $prefix . "info"]);
      if ($stmt->fetchColumn()) {
        $hasRow = $pdo->query("SELECT count(*) FROM \"" . $schema . "\".\"" . $prefix . "info\"")->fetchColumn();
        if ((int)$hasRow > 0) {
          exit(0);
        }
      }
      // Clean up any partial prefixed tables only (never touches non-prefixed tables)
      $tables = $pdo->prepare("SELECT tablename FROM pg_tables WHERE schemaname = ? AND tablename LIKE ?");
      $tables->execute([$schema, str_replace("_", "\\_", $prefix) . "%"]);
      foreach ($tables->fetchAll(PDO::FETCH_COLUMN) as $tbl) {
        $pdo->exec("DROP TABLE IF EXISTS \"" . $schema . "\".\"" . str_replace("\"", "", $tbl) . "\" CASCADE");
      }
      exit(2);
    '
    STATUS=$?
    if [ "$STATUS" -eq 2 ]; then
      echo "[atlas-bootstrap] Installing Craft CMS 5..."
      rm -rf /var/www/html/config/project
      php craft install --interactive=0 \
        --username=admin \
        --password="${CRAFT_ADMIN_PASSWORD:-AtlasAdmin2026!}" \
        --email=admin@atlasacademy.edu \
        --site-name="Atlas Learning Academy" \
        --site-url='${PRIMARY_SITE_URL}' \
        --language=en-US
      php craft plugin/install ckeditor --interactive=0
      php craft migrate/all --interactive=0
      echo "[atlas-bootstrap] Craft CMS 5 bootstrap complete."
    elif [ "$STATUS" -eq 0 ]; then
      php craft up --interactive=0
    fi
  ) >/proc/1/fd/1 2>/proc/1/fd/2 &
fi

exec apache2-foreground
