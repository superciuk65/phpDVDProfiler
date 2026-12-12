#!/usr/bin/env bash
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
name="dvdtest$(openssl rand -hex 8)"
export DVD_TEST_SECRET="$(openssl rand -hex 24)"
compose() { docker compose -f "${DVD_TEST_COMPOSE:-tests/import/compose.yaml}" "$@"; }
admin() {
    compose exec -T db sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -N -uroot'
}
sql() { admin <<< "USE $name; $(cat)"; }
web() {
    compose exec -T -e DVD_TEST_SECRET -e DVD_TEST_NAME="$name" -w "/tmp/$name" web "$@"
}
admin <<< "CREATE DATABASE $name;"
cleanup() {
    admin <<< "DROP DATABASE $name;"
    admin <<< "DROP USER IF EXISTS '$name'@'%';"
    compose exec -T web php -r '
        $dir = "/tmp/".$argv[1];
        if (!is_dir($dir)) exit;
        $files = new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $file)
            $file->isLink() || !$file->isDir() ? unlink($file) : rmdir($file);
        rmdir($dir);
    ' "$name"
}
trap cleanup EXIT
admin <<< "CREATE USER '$name'@'%' IDENTIFIED BY '$DVD_TEST_SECRET'; GRANT ALL ON $name.* TO '$name'@'%';"
git show HEAD:schema.sql | sql
compose exec -T web mkdir "/tmp/$name"
git archive HEAD | web tar -xf -
web sh -c 'cat > localsiteconfig.php' <<'PHP'
<?php
$dbhost='db';
$dbuser=$dbname=getenv('DVD_TEST_NAME');
$dbpasswd=getenv('DVD_TEST_SECRET');
$table_prefix='DVDPROFILER_';
$xmlfile='collection.xml';
$update_login=$dbuser;
$update_pass=$dbpasswd;
PHP
run_import() {
    web sh -c 'cat > collection.xml'
    web php index.php 'action=update'
}
years() {
    sql <<< "SELECT GROUP_CONCAT(productionyear ORDER BY id) FROM DVDPROFILER_dvd"
}
# First import must keep the profile, leave its year empty and continue.
git show HEAD:tests/import/invalid.xml | run_import
test "$(years)" = '2020,,2023'
test "$(sql <<< "SELECT COUNT(*) FROM DVDPROFILER_dvd WHERE id='TEST00000002' AND productionyear=''")" = 1
git show HEAD:tests/import/valid.xml | run_import
test "$(years)" = '2020,2024,2023'
git show HEAD:tests/import/invalid.xml | run_import
test "$(years)" = '2020,2024,2023'
if git show HEAD:tests/import/valid.xml | sed 's/2020/1999/; /<\/Collection>/d' | run_import; then
    echo 'Truncated XML unexpectedly accepted' >&2
    exit 1
fi
test "$(years)" = '2020,2024,2023'
echo 'PASS initial and incremental production years and rollback'
