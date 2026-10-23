#!/usr/bin/env bash
# Sync upgraded sbip code/vendor into bip and/or vbip (same BIP project).
# Preserves per-tree secrets and runtime.
set -euo pipefail
SRC=/data/www/sbip
if [ "$#" -eq 0 ]; then
  TARGETS=(/data/www/bip /data/www/vbip)
else
  TARGETS=("$@")
fi

EXCLUDES=(
  --exclude 'runtime/'
  --exclude 'web/assets/'
  --exclude 'config/db.php'
  --exclude 'config/params-local.php'
  --exclude 'config/params.php'
  --exclude '.git/'
  --exclude 'docker-compose.php85.yml'
)

for dest in "${TARGETS[@]}"; do
  echo "=== Syncing $SRC -> $dest ==="
  rsync -a "${EXCLUDES[@]}" "$SRC/" "$dest/"
  echo "done: $dest"
done
