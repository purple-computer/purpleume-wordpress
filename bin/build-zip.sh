#!/usr/bin/env bash
# Builds build/purpleume.zip: the plugin with the PHP SDK (moved into the
# plugin's own namespace, PurpleumeWP\Vendor\Purpleume, in vendor-prefixed/)
# and the browser SDK. The same zip goes to WordPress.org and to the GitHub
# release. Also leaves the unpacked folder in build/purpleume.
#
# Needs PHP 8.3 with the zip extension, Composer and npm. Set PHP or COMPOSER_CMD
# to use other commands, for example COMPOSER_CMD="php composer.phar".
set -euo pipefail

cd "$(dirname "$0")/.."
PHP="${PHP:-php}"
COMPOSER_CMD="${COMPOSER_CMD:-composer}"
SLUG=purpleume
OUT="build/$SLUG"

# The browser SDK, at the exact version in package-lock.json.
npm ci --no-audit --no-fund

# The PHP SDK at the exact version in composer.lock. Installing also runs
# Strauss (post-install-cmd), which writes the prefixed copy to vendor-prefixed/.
rm -rf "$SLUG/vendor-prefixed"
(cd "$SLUG" && COMPOSER_MEMORY_LIMIT=-1 $COMPOSER_CMD install --no-interaction --no-progress)
test -f "$SLUG/vendor-prefixed/autoload.php"

rm -rf "$OUT" "build/$SLUG.zip"
mkdir -p "$OUT"
# The plugin's own files, without the tools and anything a previous build added.
(cd "$SLUG" && tar --exclude=./vendor --exclude=./vendor-prefixed --exclude=./assets/vendor --exclude=./phpstan.neon -cf - .) | (cd "$OUT" && tar -xf -)

# The prefixed PHP SDK: its autoloader, its source and its licence. Not its
# tests, examples or development files.
SDK=vendor-prefixed/purpleume/purpleume
mkdir -p "$OUT/$SDK"
cp "$SLUG/vendor-prefixed/autoload.php" "$OUT/vendor-prefixed/"
cp -r "$SLUG/vendor-prefixed/composer" "$OUT/vendor-prefixed/"
cp -r "$SLUG/$SDK/src" "$SLUG/$SDK/LICENSE" "$SLUG/$SDK/NOTICE" "$SLUG/$SDK/README.md" "$OUT/$SDK/"

# The browser SDK, not minified, with its licence.
mkdir -p "$OUT/assets/vendor/purpleume-rtc"
cp node_modules/@purpleume/rtc/dist/index.js node_modules/@purpleume/rtc/LICENSE node_modules/@purpleume/rtc/NOTICE "$OUT/assets/vendor/purpleume-rtc/"
cp LICENSE NOTICE "$OUT/"

"$PHP" bin/zip.php "$OUT" "build/$SLUG.zip"
echo "Built build/$SLUG.zip"
