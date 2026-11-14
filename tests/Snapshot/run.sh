#!/usr/bin/env bash
# Lance une copie propre de l'application (code + storage vierge) sur un serveur PHP local,
# puis exécute le mode demandé du filet de non-régression.
#   tests/Snapshot/run.sh record|verify [source_dir] [port]
set -euo pipefail
MODE="${1:?record|verify}"
SRC="$(cd "${2:-$(dirname "$0")/../..}" && pwd)"
PORT="${3:-8191}"
HERE="$(cd "$(dirname "$0")" && pwd)"
WORK="$(mktemp -d)"
trap '[ -n "${PID:-}" ] && kill "$PID" 2>/dev/null; rm -rf "$WORK"' EXIT
tar -C "$SRC" --exclude=.git --exclude=./v1 --exclude=./vendor --exclude=storage/cache --exclude=storage/sessions --exclude=storage/logs -cf - . | tar -C "$WORK" -xf -
mkdir -p "$WORK/storage/cache" "$WORK/storage/sessions" "$WORK/storage/logs"
git -C "$SRC" checkout -q -- storage/data 2>/dev/null || true
cp -r "$SRC/storage/data/." "$WORK/storage/data/" 2>/dev/null || true
rm -f "$WORK/storage/data/preview_secret.json" "$WORK/storage/data/rate"* 2>/dev/null || true
# Mode base de données (SNAP_DB=sqlite) : base SQLite vierge, comme une première mise en service.
if [ "${SNAP_DB:-}" = "sqlite" ]; then
  printf "<?php return ['db' => ['dsn' => 'sqlite:%s/storage/test.sqlite', 'user' => null, 'password' => null]];\n" "$WORK" > "$WORK/config/app.local.php"
  php -r '$p = new PDO("sqlite:".$argv[1]); $p->exec("CREATE TABLE cms_records (record_key TEXT PRIMARY KEY, record_value TEXT NOT NULL, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)");' "$WORK/storage/test.sqlite"
fi
# Heure figée pour les dates affichées : non nécessaire tant que les pages n'affichent pas l'heure courante.
# Mode MySQL (SNAP_DB=mysql, CI) : base neuve avec le schéma de production et un compte d'administration de test.
if [ "${SNAP_DB:-}" = "mysql" ]; then
  DBN="pvs_snap_${PORT}"
  MY="mysql -h127.0.0.1 -uroot -proot"
  $MY -e "DROP DATABASE IF EXISTS $DBN; CREATE DATABASE $DBN CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  for f in pvs_site.sql newsletter.sql; do $MY "$DBN" < "$SRC/database/$f"; done
  HASH=$(php -r 'echo password_hash("Test-Admin-2026!", PASSWORD_DEFAULT);')
  $MY "$DBN" -e "INSERT INTO admin_users (first_name,last_name,name,email,password_hash,role,is_active) VALUES ('Test','Admin','Test Admin','admin@example.test','$HASH','super_admin',1)"
  printf "<?php return ['db' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => '%s', 'user' => 'root', 'password' => 'root'], 'install_key' => 'test'];\n" "$DBN" > "$WORK/config/app.local.php"
fi
DOCROOT="$WORK/public"
# Routeur de test reproduisant Apache : un fichier existant de public/ (dont /admin/*.php) est servi directement,
# tout le reste passe par le contrôleur frontal.
ROUTER="$WORK/snap-router.php"
cat > "$ROUTER" <<'PHP'
<?php
$p = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($p !== '/' && !str_contains($p, '..') && is_file(__DIR__.'/public'.$p)) return false;
require __DIR__.'/public/index.php';
PHP
php -S "127.0.0.1:${PORT}" -t "$DOCROOT" "$ROUTER" >"$WORK/server.log" 2>&1 &
PID=$!
for _ in $(seq 1 50); do curl -s -o /dev/null "http://127.0.0.1:${PORT}/robots.txt" && break; sleep 0.1; done
DEFAULT_DIR="$HERE/__snapshots__"; [ "${SNAP_DB:-}" = "sqlite" ] && DEFAULT_DIR="$HERE/__snapshots_sqlite__"; [ "${SNAP_DB:-}" = "mysql" ] && DEFAULT_DIR="${RUNNER_TEMP:-/tmp}/snap_mysql"
php "$HERE/snapshot.php" "$MODE" "http://127.0.0.1:${PORT}" "${SNAP_DIR:-$DEFAULT_DIR}"
