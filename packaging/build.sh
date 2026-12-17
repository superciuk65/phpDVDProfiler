#!/usr/bin/env bash
set -euo pipefail
umask 022
cd "$(git rev-parse --show-toplevel)"
rev=$(git rev-parse --short=12 HEAD)
mkdir "${1:?Specify a new output directory}"
out=$(realpath "$1")
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir -p "$tmp/app"
git archive HEAD | tar -xf - -C "$tmp/app"
cd "$tmp"
mv app/packaging templates
mv app/schema.sql .
cp app/CHANGELOG.md .
cp -R app/docs .
cp app/tests/import/{valid,invalid}.xml .
cp templates/config.php app/localsiteconfig.php
cp CHANGELOG.md "$out/"
zip -qr "$out/phpDVDProfiler-Manuale-$rev.zip" app docs CHANGELOG.md schema.sql *.xml
cp app/tests/import/Dockerfile templates/compose.yaml .
printf '*\n!Dockerfile\n' > .dockerignore
zip -qr "$out/phpDVDProfiler-Docker-$rev.zip" app docs CHANGELOG.md schema.sql *.xml Dockerfile compose.yaml .dockerignore
cd "$out"
sha256sum phpDVDProfiler-*.zip CHANGELOG.md > SHA256SUMS.txt
