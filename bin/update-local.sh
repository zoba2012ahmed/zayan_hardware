#!/usr/bin/env bash
set -euo pipefail

ROOT="$(git rev-parse --show-toplevel 2>/dev/null)" || {
  echo "STOP: run this command inside the Zayan Hardware Git repository."
  exit 2
}
cd "$ROOT"

BRANCH="$(git branch --show-current)"
if [[ "$BRANCH" != "main" ]]; then
  echo "STOP: local updates are supported only from main (current: $BRANCH)."
  exit 2
fi

if [[ -n "$(git status --porcelain)" ]]; then
  echo "STOP: local tracked/untracked changes exist. Commit or safely preserve them before updating."
  git status --short
  exit 2
fi

PHP_BIN="/opt/lampp/bin/php"
if [[ ! -x "$PHP_BIN" ]]; then
  echo "STOP: XAMPP PHP CLI was not found at $PHP_BIN."
  exit 2
fi
command -v git >/dev/null 2>&1 || { echo "STOP: Git is required."; exit 2; }

echo "===== UPDATE SOURCE FROM GITHUB MAIN ====="
git pull --ff-only origin main

echo
echo "===== CHECK LOCAL XAMPP DATABASE UPDATE PLAN ====="
"$PHP_BIN" bin/db-update.php --database=zayanhardware_db --confirm-database=zayanhardware_db --dry-run

echo
echo "===== CONFIRM LOCAL DATABASE UPDATE ====="
read -r -p "Type zayanhardware_db to apply updates to the verified local XAMPP database: " DB_CONFIRM
if [[ "$DB_CONFIRM" != "zayanhardware_db" ]]; then
  echo "STOP: database confirmation did not match; no updates were applied."
  exit 2
fi

echo
echo "===== APPLY REVIEWED LOCAL DATABASE UPDATES ====="
"$PHP_BIN" bin/db-update.php --database=zayanhardware_db --confirm-database=zayanhardware_db

echo
echo "LOCAL UPDATE FINISHED. Source branch: main"
git log -1 --oneline
