#!/usr/bin/env bash
# Print the version to release, or nothing if there's nothing to release.
#
# The version is bumped by the largest of #major, #minor or #patch in the commit messages since the last tag.
set -euo pipefail

initial_version=1.0.0

tag=$(git tag --list 'v[0-9]*' --sort=-v:refname | grep -E '^v[0-9]+\.[0-9]+\.[0-9]+$' | head -n 1 || true)
version=${tag#v}
messages=$(git log --format=%B "${tag:+$tag..}HEAD")

IFS=. read -r major minor patch <<< "${version:-$initial_version}"

if grep -qw '#major' <<< "$messages"; then
	echo "$((major + 1)).0.0"
elif grep -qw '#minor' <<< "$messages"; then
	echo "$major.$((minor + 1)).0"
elif grep -qw '#patch' <<< "$messages"; then
	echo "$major.$minor.$((patch + 1))"
fi
