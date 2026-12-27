#!/usr/bin/env bash
# WHAT IF? — build the static GitHub Pages export from the PHP source.
#
# GitHub Pages cannot run PHP, so this script renders the pages through a local
# PHP server, rewrites the internal links from .php to .html, and copies the
# assets and docs the pages link to. Output: _site/ (not committed to main).
#
# Usage:   PHP=/path/to/php tools/build-static.sh
#          PORT=8123 OUT=/some/dir tools/build-static.sh
# Needs:   php 8+, curl, sed, a free localhost port.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PHP="${PHP:-php}"
PORT="${PORT:-8123}"
OUT="${OUT:-$ROOT/_site}"
BASE="http://127.0.0.1:$PORT"
LOG="${TMPDIR:-/tmp}/whatif-static-server.log"

cd "$ROOT"
rm -rf "$OUT"
mkdir -p "$OUT"

# WHATIF_STATIC=1 switches the chapter page to pure static mode:
# window.WHATIF_API is null, so no request to a PHP endpoint is ever made.
WHATIF_STATIC=1 PHP_CLI_SERVER_WORKERS=4 "$PHP" -S "127.0.0.1:$PORT" -t "$ROOT" >"$LOG" 2>&1 &
PID=$!
trap 'kill "$PID" 2>/dev/null || true' EXIT

ready=0
for _ in $(seq 1 60); do
  if curl -fsS -o /dev/null "$BASE/index.php" 2>/dev/null; then ready=1; break; fi
  sleep 0.25
done
if [ "$ready" != "1" ]; then
  echo "PHP server did not start; see $LOG" >&2
  exit 1
fi

curl -fsS "$BASE/index.php" -o "$OUT/index.html"
curl -fsS "$BASE/scenario.php?slug=alexandria" -o "$OUT/scenario.html"
curl -fsS "$BASE/read.php?slug=alexandria" -o "$OUT/read.html"
curl -fsS "$BASE/credits.php" -o "$OUT/credits.html"
# The styled 404 page (the server answers 404; -f would fail, so ignore the code).
curl -sS "$BASE/scenario.php?slug=missing" -o "$OUT/404.html"

for f in index.html scenario.html read.html credits.html 404.html; do
  sed -i -E \
    -e 's#scenario\.php\?slug=[A-Za-z0-9_-]+#scenario.html#g' \
    -e 's#scenario\.php#scenario.html#g' \
    -e 's#read\.php\?slug=[A-Za-z0-9_-]+#read.html#g' \
    -e 's#read\.php#read.html#g' \
    -e 's#index\.php#index.html#g' \
    -e 's#credits\.php#credits.html#g' \
    -e 's#account\.php#credits.html#g' \
    -e 's#leaderboard\.php#credits.html#g' \
    "$OUT/$f"
done

cp -R assets "$OUT/assets"
mkdir -p "$OUT/docs"
for d in history-research.md history-check.md phase5-audit.md phase5-plan.md qa-phase5.md qa-phase6.md qa-phase6-1.md qa-phase6-2.md qa-phase7.md qa-phase7-content.md phase7-plan.md phase8-accounts.md google-sign-in.md qa-phase8.md content-policy.md image-register.md backend.md cpanel-deployment.md performance.md standards.md audio-listening-checklist.md real-device-checklist.md; do
  if [ -f "docs/$d" ]; then cp "docs/$d" "$OUT/docs/$d"; fi
done
touch "$OUT/.nojekyll"

echo "Static export written to $OUT"
echo "Pages: index.html, scenario.html, read.html, credits.html, 404.html (+ assets/, docs/)"
