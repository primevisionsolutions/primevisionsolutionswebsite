#!/usr/bin/env bash
# Régénère la liste des cas (cases.json) et les références à partir de la VERSION 1 (comportement à conserver).
#   tests/Snapshot/rebaseline.sh [ref_git_v1]   (par défaut : 6c74cf6, dernier commit de main avant la v2)
set -euo pipefail
REF="${1:-6c74cf6}"
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$HERE/../.." && pwd)"
V1="$(mktemp -d)"
trap '[ -n "${PID:-}" ] && kill "$PID" 2>/dev/null; rm -rf "$V1"' EXIT
git -C "$ROOT" archive "$REF" | tar -x -C "$V1"
mkdir -p "$V1/tests/Snapshot" "$V1/storage/cache" "$V1/storage/sessions" "$V1/storage/logs"
cp "$HERE/snapshot.php" "$HERE/run.sh" "$V1/tests/Snapshot/"
cp -r "$HERE/fixtures" "$V1/tests/Snapshot/"
# 1. Découverte des routes sur la v1
php -S 127.0.0.1:8399 -t "$V1/public" "$V1/public/index.php" >/dev/null 2>&1 &
PID=$!
for _ in $(seq 1 50); do curl -s -o /dev/null http://127.0.0.1:8399/robots.txt && break; sleep 0.1; done
php "$V1/tests/Snapshot/snapshot.php" discover http://127.0.0.1:8399
kill "$PID"; unset PID
cp "$V1/tests/Snapshot/cases.json" "$HERE/cases.json"
# 2. Références sans base et SQLite, puis contrôle de stabilité
rm -rf "$HERE/__snapshots__" "$HERE/__snapshots_sqlite__"
SNAP_DIR="$HERE/__snapshots__" "$V1/tests/Snapshot/run.sh" record "$V1" 8398
SNAP_DB=sqlite SNAP_DIR="$HERE/__snapshots_sqlite__" "$V1/tests/Snapshot/run.sh" record "$V1" 8397
SNAP_DIR="$HERE/__snapshots__" "$V1/tests/Snapshot/run.sh" verify "$V1" 8396
SNAP_DB=sqlite SNAP_DIR="$HERE/__snapshots_sqlite__" "$V1/tests/Snapshot/run.sh" verify "$V1" 8395
