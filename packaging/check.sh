#!/usr/bin/env bash
set -euo pipefail
cd "${1:?Specify the kit directory}"
sha256sum -c SHA256SUMS.txt
tmp=$(mktemp -d)
export DVD_SECRET=$(openssl rand -hex 24)
project="dvdcheck$(openssl rand -hex 6)"
compose() { docker compose -p "$project" -f "$tmp/Docker/compose.yaml" "$@"; }
cleanup() {
    compose down
    rm -rf "$tmp"
}
trap cleanup EXIT
for kit in Docker Manuale; do
    unzip -q phpDVDProfiler-"$kit"-*.zip -d "$tmp/$kit"
    for file in docs/installation-{en,it}.md CHANGELOG.md app/localsiteconfig.php; do
        test -s "$tmp/$kit/$file"
    done
    for code in de dk en fi fr it nl no ru sv; do
        test -s "$tmp/$kit/app/languages/$code.php"
        test ! -e "$tmp/$kit/app/lang_$code.php"
    done
    for file in covers functions globalinits locale monetary php-8.1-strftime version; do
        test -s "$tmp/$kit/app/includes/$file.php"
        test ! -e "$tmp/$kit/app/$file.php"
    done
    for file in incupdate imagedata device run; do
        test -s "$tmp/$kit/app/import/$file.php"
        test ! -e "$tmp/$kit/app/$file.php"
    done
    test -s "$tmp/$kit/app/catalogue-update.php"
    test -s "$tmp/$kit/app/maintenance/bootstrap.php"
    for file in check_credits checkruntimes checktables no_coo wrong_srp CleanCommon ForceDatabaseUpgrade; do
        test -s "$tmp/$kit/app/$file.php"
        test -s "$tmp/$kit/app/maintenance/$file.php"
    done
    for file in catalogue-menu catalogue-update classic-menu update-form; do
        test -s "$tmp/$kit/app/admin/$file.php"
    done
    for file in statistics bootstrap gr_by{currency,genre,locality,month,neworigin,origin,place,primarygenre,production}; do
        test -s "$tmp/$kit/app/statistics/$file.php"
        test ! -e "$tmp/$kit/app/$file.php"
    done
    cmp CHANGELOG.md "$tmp/$kit/CHANGELOG.md"
    test ! -e "$tmp/$kit/.env"
done
compose up --build -d
# Cineteca loads the profiles separately after the homepage redirect.
base=http://127.0.0.1:8123
target=$(curl -fsSL --max-redirs 1 --retry 15 --retry-delay 2 --retry-all-errors \
    "$base/" -o "$tmp/home" -w '%{url_effective}')
test "$target" = "$base/cineteca.php"
grep -q 'id="grid"' "$tmp/home"
curl -fsS "$base/cineteca.php?catalogo=1" -o "$tmp/catalogue"
grep -q 'TEST0000000' "$tmp/catalogue"
curl -fsS "$base/index.php?classic=1" -o "$tmp/classic"
grep -q 'TEST0000000' "$tmp/classic"
years() {
    compose exec -T db sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" mariadb -N -udvdtest dvdtest' <<< 'SELECT GROUP_CONCAT(productionyear ORDER BY id) FROM DVDPROFILER_dvd'
}
test "$(years)" = '2020,,2023'
image=$(compose images -q web)
compose down
# Start another empty database with the manual kit's schema.
cp "$tmp/Manuale/schema.sql" "$tmp/Docker/schema.sql"
compose up -d --wait db
sed -i "s/\$dbhost='db'/\$dbhost='127.0.0.1'/" "$tmp/Manuale/app/localsiteconfig.php"
for fixture in invalid valid; do
    cp "$tmp/Manuale/$fixture.xml" "$tmp/Manuale/app/collection.xml"
    docker run --rm --network "container:$(compose ps -q db)" -e DVD_SECRET \
        -v "$tmp/Manuale/app:/app" -w /app "$image" php index.php action=update
    expected='2020,,2023'
    if [[ $fixture == valid ]]; then expected='2020,2024,2023'; fi
    test "$(years)" = "$expected"
done
