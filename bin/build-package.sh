#!/usr/bin/env bash
# Build an installable ZIP with all of the plugin's dependencies: build/evo-meilisearch.zip
# Run `pnpm run prod` first, so that dist is up to date.
#
# Usage: bin/build-package.sh <version>
set -euo pipefail

slug=evo-meilisearch
version=${1:?Missing version}

cd "$(dirname "$0")/.."
stage=build/$slug
rm -rf "$stage" "build/$slug.zip"
mkdir -p "$stage"

cp -R evo-meilisearch.php src dist composer.json composer.lock readme.txt LICENSE "$stage/"

bin/set-version.sh "$version" "$stage"
sed -i "s|define('WP_MEILISEARCH_IS_RELEASE', false)|define('WP_MEILISEARCH_IS_RELEASE', true)|" "$stage/$slug.php"

composer install --working-dir="$stage" --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader

(cd build && zip -qr "$slug.zip" "$slug" -x '*.DS_Store')
rm -rf "$stage"

echo "Built build/$slug.zip"
