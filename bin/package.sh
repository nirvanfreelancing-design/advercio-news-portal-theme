#!/usr/bin/env bash
# Build an installable theme ZIP in dist/ containing only runtime files.
# Usage: bin/package.sh   (works in Git Bash on Windows too)
set -euo pipefail
cd "$(dirname "$0")/.."
SLUG=advercio-news-portal-theme
VERSION=$(grep -m1 '^Version:' style.css | awk '{print $2}')
OUT=dist/$SLUG-$VERSION.zip
STAGE=$(mktemp -d)
mkdir -p dist "$STAGE/$SLUG"
# Runtime files only: no tests, docs-for-developers, design references or tooling.
for item in style.css functions.php theme.json screenshot.png readme.txt README.md CHANGELOG.md \
            *.php assets inc template-parts languages; do
	[ -e "$item" ] && cp -R $item "$STAGE/$SLUG/" 2>/dev/null || true
done
rm -f "$OUT"
( cd "$STAGE" && if command -v zip >/dev/null; then zip -qr9 "$OLDPWD/$OUT" "$SLUG"; else python3 -c "import shutil,sys; shutil.make_archive(sys.argv[1][:-4], 'zip', '.', sys.argv[2])" "$OLDPWD/$OUT" "$SLUG"; fi )
rm -rf "$STAGE"
echo "Built $OUT"
