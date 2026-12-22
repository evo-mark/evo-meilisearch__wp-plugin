#!/usr/bin/env bash
# Set the version in the plugin header and readme.txt.
#
# Usage: bin/set-version.sh <version> <plugin directory>
set -euo pipefail

version=${1:?Missing version}
dir=${2:?Missing plugin directory}

[[ $version =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "Invalid version: $version" >&2; exit 1; }

sed -i -E "s|^( \* Version: +).*|\1$version|" "$dir/evo-meilisearch.php"
sed -i -E "s|^(Stable tag: ).*|\1$version|" "$dir/readme.txt"

# Make sure that both were actually replaced
grep -qE "^ \* Version: +$version$" "$dir/evo-meilisearch.php"
grep -qx "Stable tag: $version" "$dir/readme.txt"
