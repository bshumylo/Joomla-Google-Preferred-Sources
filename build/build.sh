#!/usr/bin/env bash
# Builds the installable extension zip into dist/.
set -euo pipefail
cd "$(dirname "$0")/.."

VERSION=$(sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' preferredsources.xml)
OUT="dist/plg_content_preferredsources-${VERSION}.zip"

mkdir -p dist
rm -f "$OUT"

zip -r -q "$OUT" \
    preferredsources.xml \
    services \
    src \
    tmpl \
    language \
    media \
    LICENSE

echo "Built $OUT"
