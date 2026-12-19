#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if [[ ! -d .git ]]; then
  echo "ERROR: project Git checkout not found."
  exit 2
fi

if [[ -n "$(git status --porcelain)" ]]; then
  echo "ERROR: working tree is not clean. Commit or safely stash your work before updating."
  git status --short
  exit 2
fi

echo "===== UPDATE SOURCE FROM CONFIGURED UPSTREAM ====="
git pull --ff-only

echo
echo "===== APPLY CHANGED CANONICAL DATABASE SCHEMA ====="
php bin/local-db-rebuild.php

echo
echo "UPDATE COMPLETE: source is current and local schema check finished."
