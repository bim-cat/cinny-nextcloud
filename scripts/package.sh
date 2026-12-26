#!/usr/bin/env bash
# Creates the installable archive build/cinny.tar.gz
set -euo pipefail

cd "$(dirname "$0")/.."
for f in 3rdparty/cinny/index.html js/cinny-main.mjs; do
	[ -f "$f" ] || { echo "$f is missing, run: npm run build:cinny && npm run build" >&2; exit 1; }
done

stage=build/package
rm -rf "$stage"
mkdir -p "$stage/cinny"
cp -r 3rdparty appinfo css img js lib templates CHANGELOG.md LICENSE README.md "$stage/cinny/"
find "$stage" -name '*.map' -delete
tar -czf build/cinny.tar.gz -C "$stage" cinny
echo "Created build/cinny.tar.gz"
