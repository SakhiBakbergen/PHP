#!/usr/bin/env bash
# Использование: scripts/build_release.sh release-a   ->  build/release-a
set -euo pipefail
REF="${1:?укажите git-тег или commit}"
DEST="build/${REF}"
rm -rf "$DEST" && mkdir -p "$DEST"
git archive "$REF" | tar -x -C "$DEST"          # без .env и без tests/ (.gitattributes)
git rev-parse "$REF" > "$DEST/REVISION"
( cd "$DEST" && composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction \
  && composer check-platform-reqs --no-dev )
echo "Релиз собран: $DEST ($(cat "$DEST/REVISION"))"
