#!/usr/bin/env bash
# Check that the built ZIP can be installed and will be able to update itself.
#
# Usage: bin/verify-package.sh <version>
set -euo pipefail

slug=evo-meilisearch
version=${1:?Missing version}

cd "$(dirname "$0")/.."
dir=build/verify
rm -rf "$dir"
unzip -q "build/$slug.zip" -d "$dir"

fail() { echo "$1" >&2; exit 1; }

[ "$(ls -A "$dir")" = "$slug" ] || fail "The ZIP must only contain a $slug directory"
grep -qE "^ \* Version: +$version$" "$dir/$slug/$slug.php" || fail "The plugin header doesn't have version $version"
grep -qF "define('WP_MEILISEARCH_IS_RELEASE', true)" "$dir/$slug/$slug.php" || fail "Updates aren't enabled"

jq -r '.[] | .file, (.css // [])[]' "$dir/$slug/dist/manifest.json" | while read -r file; do
	[ -f "$dir/$slug/dist/$file" ] || fail "Missing asset: $file"
done

php -r '
	require $argv[1] . "/vendor/autoload.php";
	foreach ([\EvoMark\WpMeilisearch\Updater::class, \EvoWpRestRegistration\RestApi::class, \EvoMark\WpVite\WpVite::class, \GuzzleHttp\Client::class, \YahnisElsts\PluginUpdateChecker\v5\PucFactory::class] as $class) {
		if (!class_exists($class)) {
			fwrite(STDERR, "Missing class: $class\n");
			exit(1);
		}
	}
' "$dir/$slug"

rm -rf "$dir"
echo "build/$slug.zip is valid"
