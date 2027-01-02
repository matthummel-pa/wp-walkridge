#!/usr/bin/env bash
#
# Build the installable theme packages. Both unzip to a walkridge/ folder.
#
#   dist-theme/walkridge-pro.zip   Walkridge Pro. Upload this one to Freemius. Carries
#                                  the two companion plugins as zips in the Pro folder.
#   dist-theme/walkridge-free.zip  The same files without app/pro__premium_only, which
#                                  is what Freemius strips to make the free version.
#
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SLUG="walkridge"
OUT="$ROOT/dist-theme"
STAGE_PARENT="$(mktemp -d)"
STAGE="$STAGE_PARENT/$SLUG"
PRO="$STAGE/app/pro__premium_only"
trap 'rm -rf "$STAGE_PARENT"' EXIT
cd "$ROOT"

# Vite reads CSS from vendor/, so the working copy needs its Composer packages too.
[ -f vendor/autoload.php ] || composer install --no-interaction --no-progress
[ -d node_modules ] || npm ci
npm run build

echo "==> Staging theme files"
# An allowlist, so dev tools, AI files and the companion plugin source never ship.
# Of docs/, only the three guides SUPPORT.md links to ship; the rest is 22 MB of images.
mkdir -p "$STAGE"
for item in app blocks child-theme languages public resources woocommerce \
            functions.php index.php woocommerce.php style.css theme.json screenshot.png \
            composer.json composer.lock readme.txt license.txt LICENSE LICENSE.md \
            CREDITS.md CHANGELOG.md SUPPORT.md; do
  [ -e "$item" ] && cp -a "$item" "$STAGE/$item"
done
mkdir -p "$STAGE/docs"
cp docs/BLOCKS.md docs/THEME-SETTINGS.md docs/UPDATE-THEME.md "$STAGE/docs/"

echo "==> Installing production Composer packages"
( cd "$STAGE" && composer install --no-dev --no-interaction --no-progress --optimize-autoloader )

# Third-party tests, fixtures and CI files never run on a site. Licenses stay.
find "$STAGE/vendor" -mindepth 3 -type d \
  \( -name tests -o -name Tests -o -name test -o -name __fixtures__ -o -name examples -o -name .github \) \
  -prune -exec rm -rf {} +
# Fail if that removed a file Composer loads.
php -r '
  foreach (["autoload_classmap.php", "autoload_files.php"] as $name) {
    foreach (require $argv[1]."/".$name as $file) {
      if (! is_file($file)) { fwrite(STDERR, "ERROR: pruned autoloaded file $file\n"); exit(1); }
    }
  }
' "$STAGE/vendor/composer"

echo "==> Packing the companion plugins into the Pro folder"
mkdir -p "$PRO/plugins"
manifest=""
for dir in "$ROOT"/plugins/*/; do
  name="$(basename "$dir")"
  version="$(sed -n 's/^[ *]*Version:[[:space:]]*//p' "$dir/$name.php" | head -n1 | tr -d '[:space:]')"
  [ -n "$version" ] || { echo "ERROR: no Version header in $name" >&2; exit 1; }
  ( cd "$ROOT/plugins" && zip -rq9X "$PRO/plugins/$name.zip" "$name" -x '*.DS_Store' )
  manifest+="${manifest:+,}\"$name\":\"$version\""
done
printf '{%s}\n' "$manifest" > "$PRO/plugins/manifest.json"

mkdir -p "$OUT"
rm -f "$OUT"/*.zip
( cd "$STAGE_PARENT" && zip -rq9X "$OUT/$SLUG-pro.zip" "$SLUG" -x '*.DS_Store' )

rm -rf "$PRO"
if find "$STAGE" -path "$STAGE/vendor" -prune -o -name '*__premium_only*' -print | grep -q .; then
  echo "ERROR: Pro code found outside app/pro__premium_only." >&2
  exit 1
fi
# Freemius makes the same change in the free version it generates. Without it, a free
# install opens on "enter your license key".
sed -i.bak "s/'is_premium' => true,/'is_premium' => false,/" "$STAGE/functions.php" && rm "$STAGE/functions.php.bak"
grep -q "'is_premium' => false," "$STAGE/functions.php" || { echo "ERROR: is_premium not switched off in the free zip" >&2; exit 1; }
( cd "$STAGE_PARENT" && zip -rq9X "$OUT/$SLUG-free.zip" "$SLUG" -x '*.DS_Store' )

ls -lh "$OUT"
