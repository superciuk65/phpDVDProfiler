#!/usr/bin/env bash
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
name="dvdtest$(openssl rand -hex 8)"
export DVD_TEST_SECRET="$(openssl rand -hex 24)"
compose() { docker compose -f "${DVD_TEST_COMPOSE:-tests/import/compose.yaml}" "$@"; }
admin() {
    compose exec -T db sh -c 'if [ -n "$MARIADB_ROOT_PASSWORD" ]; then MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb --default-character-set=utf8mb4 -N -uroot; else MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql --default-character-set=utf8mb4 -N -uroot; fi'
}
sql() { admin <<< "USE $name; $(cat)"; }
web() {
    compose exec -T -e DVD_TEST_SECRET -e DVD_TEST_NAME="$name" -w "/tmp/$name" web "$@"
}
admin <<< "CREATE DATABASE $name;"
cleanup() {
    admin <<< "DROP DATABASE IF EXISTS ${name}remote; DROP DATABASE IF EXISTS ${name}setup; DROP DATABASE $name;"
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
sql <<< "SELECT VERSION(), @@SESSION.sql_mode, @@character_set_client"
git show HEAD:schema.sql | sql
compose exec -T web mkdir "/tmp/$name"
git archive HEAD | web tar -xf -
admin <<< "CREATE DATABASE ${name}setup; GRANT ALL ON ${name}setup.* TO '$name'@'%';"
web sh -ec 'mkdir setup-test; cp -R *.php schema.sql installer cineteca gfx languages includes import admin setup-test/
    cp tests/import/valid.xml setup-test/collection.xml
    cd setup-test
    php -S 127.0.0.1:8125 >server.log 2>&1 & pid=$!
    trap "kill $pid" EXIT
    sleep 1
    php ../tests/import/installer.php'
admin <<< "CREATE DATABASE ${name}remote; GRANT ALL ON ${name}remote.* TO '$name'@'%';"
# Simulate TLS metadata only in the isolated test server, outside the document root.
web sh -ec 'mkdir remote-test; cp -R install.php schema.sql installer includes remote-test/
    echo "<?php if (!isset(\$_GET[\"plain\"])) \$_SERVER[\"HTTPS\"]=\"on\";" > tls-test.php
    cd remote-test
    php -d auto_prepend_file=../tls-test.php -S 127.0.0.1:8126 >server.log 2>&1 & pid=$!
    trap "kill $pid" EXIT
    sleep 1
    php ../tests/import/remote-setup.php'
web php tests/import/italian.php
web php tests/import/direct-client.php
web php tests/import/photo-queue.php
web php tests/import/photo-aliases.php 0
web php tests/import/photo-aliases.php 1
for scenario in series season wrongSeason wrongYear ambiguous duplicate manual ordinal cardinal italian episode final part disc complete conflict; do web php tests/import/photo-tv.php "$scenario"; done
web sh -ec 'test ! -e lang_en.php
    for code in de dk en fi fr it nl no ru sv; do
        php -l "languages/$code.php" >/dev/null
    done'
echo 'PASS language layout and syntax'
web sh -c 'cat > localsiteconfig.php' <<'PHP'
<?php
$dbhost='db';
$dbuser=$dbname=getenv('DVD_TEST_NAME');
$dbpasswd=getenv('DVD_TEST_SECRET');
$table_prefix='DVDPROFILER_';
$xmlfile='collection.xml';
$allowupdate=true;
$force_formlogin=1;
$update_login=$dbuser;
$update_pass=$dbpasswd;
$sitetitle='Test <DVD>';
$sitetitle_translation['it']='Film &amp; DVD';
PHP
run_import() {
    web sh -c 'cat > collection.xml'
    web php index.php 'action=update'
}
years() {
    sql <<< "SELECT GROUP_CONCAT(productionyear ORDER BY id) FROM DVDPROFILER_dvd"
}
# Exercise both import paths without changing the main fixture tables.
web cp localsiteconfig.php before-person-test
for mode in true false; do
    prefix="PERSON${mode}_"
    git show HEAD:schema.sql | sed "s/DVDPROFILER_/$prefix/g" | sql
    printf "\n\$table_prefix='%s'; \$db_fast_update=%s;\n" "$prefix" "$mode" | web sh -c 'cat >> localsiteconfig.php'
    git show HEAD:tests/import/valid.xml | sed 's@</MediaTypes>@</MediaTypes><Actors><Actor FirstName="Ada" LastName="Moon"/></Actors><Credits><Credit FirstName="Leo" LastName="Sun" BirthYear="" CreditType="Direction" CreditSubtype="Director"/></Credits>@' | run_import
    for kind in actor credits; do
        test "$(sql <<< "SELECT COUNT(*) FROM ${prefix}dvd_$kind a JOIN ${prefix}dvd_common_$kind b USING(caid) WHERE b.birthyear='0' AND b.fullname IN ('Ada Moon','Leo Sun') AND a.creditedas=''")" = 3
    done
done
web mv before-person-test localsiteconfig.php
echo 'PASS sparse actor and crew attributes in both import modes'
# First import must keep the profile, leave its year empty and continue.
git show HEAD:tests/import/invalid.xml | run_import
test "$(years)" = '2020,,2023'
test "$(sql <<< "SELECT COUNT(*) FROM DVDPROFILER_dvd WHERE id='TEST00000002' AND productionyear=''")" = 1
# Exercise both XML banner switches and the two automatic spellings.
git show HEAD:tests/import/invalid.xml | sed '
 /<ID>TEST00000001<\//,/<\/MediaTypes>/ {
  s/<DVD>true/<DVD>false/
  s/<BluRay>false/<BluRay>true/
  s/<MediaBanners .*\/>/<CaseType>HD Keep Case<\/CaseType><MediaBanners Front="Auto" Back="Off"\/>/
 }
 /<ID>TEST00000002<\//,/<\/MediaTypes>/ {
  s/<DVD>true/<DVD>false/
  s/<UltraHD>false/<UltraHD>true/
  s/<MediaBanners .*\/>/<CaseType>HD Slim<\/CaseType><MediaBanners Front="Off" Back="Automatic"\/>/
 }
 /<ID>TEST00000003<\//,/<\/MediaTypes>/s/Front="Auto"/Front="On"/' | run_import
web php -r '$_GET=["catalogo"=>1]; include "cineteca.php";' | web php -r '
    $films=array_column(json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR),null,"id");
    exit(array_column($films,"frontBanner","id")===["TEST00000001"=>"gfx/Banner_BluRay.png"]
      && array_column($films,"backBanner","id")===["TEST00000002"=>"gfx/Banner_UltraHD.png"] ? 0 : 1);'
echo 'PASS imported front and rear HD banners, automatic cases, disabled sides and plain DVD'
git show HEAD:tests/import/invalid.xml | run_import
web sh -ec 'php -d display_errors=1 -d error_log=db-test.log -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php tests/import/access.php'
web sh -ec 'mkdir -p images/thumbnails
    for side in f b; do
        cp gfx/unknown.jpg images/TEST00000001${side}.jpg
        cp gfx/unknown.jpg images/thumbnails/TEST00000001${side}.jpg
    done'
web sh -ec 'php -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php' <<'PHP'
<?php
require 'tests/import/http.php';
$base = 'http://127.0.0.1:8124/';
$ctx = stream_context_create(['http'=>['ignore_errors'=>true,'header'=>'Referer: '.$base.'index.php']]);
foreach (['f','b'] as $side) {
    $path = "images/TEST00000001$side.jpg";
    [$body,$headers] = testHttpResponse($base."index.php?mediaid=TEST00000001&img=$path", $ctx);
    if (!str_contains($body,'<img src="'.$path.'"') || str_contains($body,'Warning')) throw new Exception('Cover failed');
    [$body,$headers] = testHttpResponse($base."index.php?action=GimmeAFrontThumb&mediaid=TEST00000001&side=$side", $ctx);
    if ($body !== file_get_contents('gfx/unknown.jpg')) throw new Exception('Thumbnail failed');
}
foreach (['includes/cover-request.php','index.php?mediaid=TEST00000001&img=images/OTHERf.jpg'] as $path) {
    [$body,$headers] = testHttpResponse($base.$path, $ctx);
    if (!str_contains($headers[0],' 404 ') || $body !== '') throw new Exception('Unexpected cover response');
}
echo "PASS both cover sides and thumbnails without classic handler\n";
[$body,$headers] = testHttpResponse($base.'import/entry.php', $ctx);
if ($body !== '' || !str_contains($headers[0],' 404 ')) throw new Exception('Import entry exposed');
[$body,$headers] = testHttpResponse($base.'import/status.php', $ctx);
if ($body !== '' || !str_contains($headers[0],' 404 ')) throw new Exception('Status module exposed');
[$body,$headers] = testHttpResponse($base.'index.php?action=info', $ctx);
if (!str_starts_with($body,'phpDVDProfiler:Version=')) throw new Exception('Missing import information');
[$body,$headers] = testHttpResponse($base.'index.php?action=UpdateStatus&QueryNumber=7', $ctx);
if (!str_starts_with($body,'7-UpdateStatus:Status=')) throw new Exception('Missing status');
$url = $base.'index.php?action=HealthCheck&QueryNumber=8';
foreach ([$ctx,stream_context_create(['http'=>['method'=>'POST','ignore_errors'=>true]])] as $unauth) {
    [$body,$headers] = testHttpResponse($url, $unauth);
    if (!str_contains($headers[0],' 401 ')) throw new Exception('Unauthenticated status reset');
}
$post = stream_context_create(['http'=>['method'=>'POST','header'=>'Content-Type: application/x-www-form-urlencoded',
    'content'=>http_build_query(['auth_login'=>getenv('DVD_TEST_NAME'),'auth_pass'=>getenv('DVD_TEST_SECRET')])]]);
[$body,$headers] = testHttpResponse($url, $post);
if (!str_starts_with($body,'8-UpdateStatus:Status=*0**0*0*0*0*')) throw new Exception('Status reset failed');
echo "PASS import status, information and authenticated reset without classic handler\n";
[$body,$headers] = testHttpResponse($base.'index.php?action=update', $ctx);
if (!str_contains($body,'name=auth_login')) throw new Exception('Missing import authentication');
$ctx = stream_context_create(['http'=>['method'=>'POST','ignore_errors'=>true]]);
[$body,$headers] = testHttpResponse($base.'index.php?action=update', $ctx);
if (!str_contains($headers[0],' 401 ')) throw new Exception('Unauthenticated import accepted');
echo "PASS CLI import and web authentication without classic handler\n";
PHP
web sh -ec 'for side in f b; do
    unlink images/TEST00000001${side}.jpg
    unlink images/thumbnails/TEST00000001${side}.jpg
done'
web sh -ec 'php -d upload_max_filesize=1M -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php tests/import/device.php'
test "$(years)" = '1998,,2023'
web sh -ec 'php -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php tests/import/brand.php'
# The modern endpoint must work without the classic front controller.
web sh -ec 'php -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php tests/import/device.php plugin'
web sh -ec 'php -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php tests/import/device.php rollback'
test "$(years)" = '1998,,2023'
web sh -ec 'php -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php tests/import/device.php server'
test "$(years)" = '2020,,2023'
web sh -ec 'php -S 127.0.0.1:8127 >maintenance.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php' <<'PHP'
<?php
require 'tests/import/http.php';
foreach (['GET'=>'', 'HEAD'=>'index.php', 'POST'=>'index.php'] as $method=>$path) {
    $ctx = stream_context_create(['http'=>['method'=>$method,'follow_location'=>0,'ignore_errors'=>true]]);
    [$body,$headers] = testHttpResponse('http://127.0.0.1:8127/'.$path, $ctx);
    if (!str_contains($headers[0], $method === 'POST' ? ' 405 ' : ' 200 ') || ($method === 'GET' && !str_contains($body,'id="grid"'))
        || ($method === 'POST' && str_contains($body,'id="grid"')))
        throw new Exception("Unexpected homepage response for $method ".$headers[0]);
}
$ctx = stream_context_create(['http'=>['follow_location'=>0,'ignore_errors'=>true]]);
foreach (['index.php?classic=1','index.php?action=main','index.php?utm_source=test',
          'index.php','index.php?shelf=owned&profile=TEST00000001','cineteca.php'] as $path) {
    [$body,$headers] = testHttpResponse('http://127.0.0.1:8127/'.$path, $ctx);
    if (!str_contains($headers[0],' 200 ') || !$body || !str_contains($body,'id="grid"'))
        throw new Exception("Unexpected route $path ".$headers[0]);
}
foreach (['classic=1&lastmedia=','classic=1&action=show&mediaid=','lastmedia=','action=show&mediaid=','mediaid='] as $prefix) {
    $suffix = $prefix === 'mediaid=' ? '&action=show' : '';
    foreach (['TEST00000001','TEST%2B2.5','UNKNOWN'] as $id) {
        [$body,$headers] = testHttpResponse('http://127.0.0.1:8127/index.php?'.$prefix.$id.$suffix, $ctx);
        if (!str_contains($headers[0],' 302 ') || !in_array('Location: index.php?shelf=all&profile='.$id,$headers,true)
            || $body !== '') throw new Exception('Legacy film bookmark failed');
    }
}
$frame = stream_context_create(['http'=>['header'=>'Sec-Fetch-Dest: frame','follow_location'=>0]]);
[$body,$headers] = testHttpResponse('http://127.0.0.1:8127/index.php?mediaid=TEST00000001&action=show', $frame);
if (!str_contains($headers[0],' 302 ')) throw new Exception('Frame bypassed bookmark routing');
echo "PASS old RSS and film bookmarks, encoded profile IDs and frame requests\n";
foreach (['catalogo=1','film=TEST00000001','rankings=people','technical=1'] as $query) {
    [$data] = testHttpResponse('http://127.0.0.1:8127/index.php?'.$query, $ctx);
    [$alias] = testHttpResponse('http://127.0.0.1:8127/cineteca.php?'.$query, $ctx);
    if ($data !== $alias || !json_decode($data,true,512,JSON_THROW_ON_ERROR)) throw new Exception($query);
}
foreach (['includes/classic.php','admin/classic-menu.php','gallery.php','userpref.php','Chooser.php','statistics/statistics.php'] as $file) {
    if (file_exists($file)) throw new Exception("Retired page present: $file");
}
echo "PASS single catalogue and retired pages\n";
foreach (['ws.php','BorrowADVD.php','handleloans.php','rss.php?type=loaned','rss.php?filter=Loaned','index.php?collection=loaned'] as $path) {
    $ctx=stream_context_create(['http'=>['ignore_errors'=>true,'follow_location'=>0]]);
    [$body,$headers]=testHttpResponse('http://127.0.0.1:8127/'.$path,$ctx);
    if ($body!=='' || !str_contains($headers[0],' 410 ')) throw new Exception("Retired route $path ".$headers[0]);
}
echo "PASS retired loan requests, reminders, feeds and shelf\n";
foreach (glob('maintenance/*.php') as $file) {
    $paths = [$file];
    if (basename($file) !== 'bootstrap.php') $paths[] = basename($file);
    foreach ($paths as $path) {
        foreach (['GET','POST'] as $method) {
            $ctx = stream_context_create(['http'=>['method'=>$method,'ignore_errors'=>true]]);
            [$body, $lines] = testHttpResponse('http://127.0.0.1:8127/'.$path, $ctx);
            if ($body !== '' || !str_contains($lines[0], ' 403 '))
                throw new Exception("Expected empty 403 for $method $path");
        }
    }
}
PHP
web sh -ec '
    for f in check_credits checkruntimes checktables wrong_srp no_coo; do
        php -d display_errors=stderr "maintenance/$f.php" > report 2> errors
        test ! -s errors || { cat errors; exit 1; }
    done
    php maintenance/checkruntimes.php runtimeslack=3 > report
    php maintenance/no_coo.php collection=owned > report
    php checktables.php table=DVDPROFILER_dvd > report
    grep -q TEST0000000 report
    for cmd in "CleanCommon.php" "maintenance/ForceDatabaseUpgrade.php" "checktables.php table=unknown"; do
        rc=0
        php $cmd > report 2>&1 || rc=$?
        test "$rc" = 2 || { cat report; exit 1; }
    done'
echo 'PASS maintenance HTTP denial, CLI reports and write confirmation'
viewings() {
    web php -r '$_GET["viewings"]=1; include "cineteca.php";'
}
echo '$handlewatched=0;' | web sh -c 'cat >> localsiteconfig.php'
test "$(viewings)" = '[]'
sql <<< "INSERT INTO DVDPROFILER_dvd_users (uid, firstname) VALUES (42,'Ada');
         INSERT INTO DVDPROFILER_dvd_events (id,uid,eventtype,timestamp) VALUES ('TEST00000001',42,'Watched','2024-01-15 12:00:00')"
viewings | web php -r 'exit(array_column(json_decode(stream_get_contents(STDIN),true),"day")===["2024-01-15"] ? 0 : 1);'
echo 'PASS empty and populated viewing history'
web cp localsiteconfig.php before-independent
check_menu() {
    web php -r '
        $_SERVER["SERVER_ADDR"]="127.0.0.1";
        $_SERVER["REMOTE_ADDR"]=$argv[1];
        if ($argv[3]) $_SERVER["HTTP_X_FORWARDED_FOR"]="127.0.0.1";
        ob_start(); include "cineteca.php"; $html=ob_get_clean();
        foreach (["watched","front","back"] as $i=>$page)
            if (str_contains($html,"data-page=\"$page\"") !== (bool)$argv[2][$i])
                throw new Exception("Unexpected menu state for ".$page);' "$1" "$2" "${3:-0}"
}
check_menu 203.0.113.1 110
echo '$handlewatched=1; $BackGallery=true;' | web sh -c 'cat >> localsiteconfig.php'
check_menu 127.0.0.1 111
check_menu 203.0.113.1 011
check_menu 203.0.113.1 011 1
for client in private public proxy; do
    web php -r '
        $_SERVER["SERVER_ADDR"]="127.0.0.1";
        $_SERVER["REMOTE_ADDR"]=$argv[1]==="private"?"127.0.0.1":"203.0.113.1";
        if ($argv[1]==="proxy") $_SERVER["HTTP_X_FORWARDED_FOR"]="127.0.0.1";
        $_GET["viewings"]=1;
        register_shutdown_function(function() use ($argv) {
            if ($argv[1]!=="private" && http_response_code()!==403) exit(1);
        });
        include "cineteca.php";' "$client" | web php -r '
            $days=array_column(json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR),"day");
            exit($days===($argv[1]==="private"?["2024-01-15"]:[]) ? 0 : 1);' "$client"
done
echo '$handlewatched=2; $catalogueGallery=false;' | web sh -c 'cat >> localsiteconfig.php'
check_menu 127.0.0.1 000
echo '$catalogueGallery=true; $getimages=0;' | web sh -c 'cat >> localsiteconfig.php'
check_menu 127.0.0.1 000
web mv before-independent localsiteconfig.php
echo 'PASS independent Cineteca menus and direct viewing privacy'
echo '$handlewatched=2;' | web sh -c 'cat >> localsiteconfig.php'
test "$(viewings)" = '[]'
sql <<< "DELETE FROM DVDPROFILER_dvd_events WHERE uid=42; DELETE FROM DVDPROFILER_dvd_users WHERE uid=42"
echo 'PASS watched totals with zero and one viewing'
# A missing main row may still own dependent rows or be referenced as a box.
sql <<'SQL'
DELETE FROM DVDPROFILER_dvd WHERE id IN ('TEST00000001','TEST00000003');
INSERT INTO DVDPROFILER_dvd_tags(id,name) VALUES ('TEST00000001','stale');
INSERT INTO DVDPROFILER_dvd_actor(id,lineno,caid,role) VALUES ('TEST00000001',1,999,'stale');
INSERT INTO DVDPROFILER_dvd_credits(id,lineno,caid,creditsubtype) VALUES ('TEST00000001',1,999,'stale');
UPDATE DVDPROFILER_dvd SET boxparent='TEST00000003' WHERE id='TEST00000002';
SQL
if git show HEAD:tests/import/invalid.xml | sed '/<\/Collection>/d' | run_import; then
    echo 'Incomplete mixed import unexpectedly succeeded' >&2
    exit 1
fi
test "$(sql <<< 'SELECT COUNT(*) FROM DVDPROFILER_dvd_tags')" = 1
test "$(sql <<< 'SELECT boxparent FROM DVDPROFILER_dvd')" = TEST00000003
git show HEAD:tests/import/invalid.xml | run_import
test "$(years)" = '2020,,2023'
for table in tags actor credits; do
    test "$(sql <<< "SELECT COUNT(*) FROM DVDPROFILER_dvd_$table WHERE id='TEST00000001'")" = 0
done
test "$(sql <<< "SELECT COUNT(*) FROM DVDPROFILER_dvd WHERE id='TEST00000002' AND boxparent=''")" = 1
echo 'PASS new profile cleanup, stale box references and rollback'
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

# Change the first title's year so a partial commit is observable.
reject_import() {
    local reason=$1
    if run_import; then
        echo "Unexpected success for $reason" >&2
        exit 1
    fi
    test "$(years)" = '2020,2024,2023'
    echo "PASS $reason"
}
git show HEAD:tests/import/valid.xml | sed 's/2020/1999/;s/TEST00000002/TEST00000001/g' | reject_import duplicate
git show HEAD:tests/import/valid.xml | awk '
    /^  <DVD>$/ {profile++}
    profile==2 && /^  <\/?DVD>$/ {sub("DVD","Item")}
    {sub("2020","1999"); print}
' | reject_import unknown-element

for language in en it de fr dk fi nl no ru sv; do
    web php tests/import/catalogue-language.php "$language"
done

catalogue() {
    web php -r '$_GET["catalogo"]=1; include "cineteca.php";'
}
detail() {
    web php -r '$_GET["film"]="TEST00000001"; include "cineteca.php";'
}
catalogue | web php -r 'exit(count(json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR))===3 ? 0 : 1);'
detail | web php -r 'exit(is_object(json_decode(stream_get_contents(STDIN))) ? 0 : 1);'
# Equal IDs in cast and crew, plus two different actors with the same name.
sql <<'SQL'
INSERT INTO DVDPROFILER_dvd_common_actor (caid,fullname) VALUES (41,'Ada Luna'),(42,'Ada Luna');
INSERT INTO DVDPROFILER_dvd_common_credits (caid,fullname) VALUES (41,'Nilo Mori');
INSERT INTO DVDPROFILER_dvd_actor (id,lineno,caid,role) VALUES
 ('TEST00000001',1,41,'Eva'),('TEST00000001',2,41,'Mia'),
 ('TEST00000002',1,41,'Lia'),('TEST00000003',1,42,'Ari');
INSERT INTO DVDPROFILER_dvd_credits (id,lineno,caid,creditsubtype) VALUES
 ('TEST00000001',1,41,'Director'),('TEST00000003',1,41,'Director');
SQL
person() {
    web php -r '$_GET=["person"=>$argv[1],"kind"=>$argv[2]]; include "cineteca.php";' -- "$1" "$2"
}
person 41 cast | web php -r 'exit(array_column(json_decode(stream_get_contents(STDIN),true),"role")===["Lia","Eva","Mia"] ? 0 : 1);'
person 41 crew | web php -r 'exit(array_column(json_decode(stream_get_contents(STDIN),true),"id")===["TEST00000003","TEST00000001"] ? 0 : 1);'
web sh -ec 'mkdir -p headshots/cast/TEST00000001 headshots/crew
    touch "headshots/cast/TEST00000001/Ada Luna.jpg" "headshots/crew/Nilo Mori.jpg"'
person 41 cast | web php -r 'exit((json_decode(stream_get_contents(STDIN),true)[0]["photo"]??null)==="headshots/cast/TEST00000001/Ada%20Luna.jpg" ? 0 : 1);'
person 41 director | web php -r 'exit((json_decode(stream_get_contents(STDIN),true)[0]["photo"]??null)==="headshots/crew/Nilo%20Mori.jpg" ? 0 : 1);'
person 42 cast | web php -r 'exit(array_column(json_decode(stream_get_contents(STDIN),true),"photo")===[] ? 0 : 1);'
detail | web php -r 'exit(json_decode(stream_get_contents(STDIN),true)["cast"][0]["photo"]==="headshots/cast/TEST00000001/Ada%20Luna.jpg" ? 0 : 1);'
echo 'PASS filmography portraits from visible profiles and separate cast and crew directories'
sql <<< "INSERT INTO DVDPROFILER_dvd_boxset (id,child) VALUES ('TEST00000003','TEST00000002');"
sql <<< "CREATE TABLE DVDPROFILER_dvd_tmdb_movies (film_key CHAR(64) PRIMARY KEY, tmdb_id BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB;"
sql <<< "INSERT INTO DVDPROFILER_dvd_common_credits (caid,fullname) VALUES (72,'Test Person');
INSERT INTO DVDPROFILER_dvd_credits (id,lineno,caid,creditsubtype) VALUES ('TEST00000001',72,72,'Writer');"
# Test a disposable copy with a fixed transport instead of making external requests.
web sh -ec 'mkdir photo-test
    cp -R *.php installer cineteca gfx languages includes import admin headshots tests photo-test/
    cd photo-test
    echo "define(\"PHPDVD_TMDB\",\"testfixture\"); define(\"PHPDVD_TMDB_BULK\",true); define(\"PHPDVD_PHOTO_DIAGNOSTICS\",true);" >> localsiteconfig.php
    sed -i "3i if (\$op===\"fixtureFailure\") throw new RuntimeException(\"fixture-private\");" admin/catalogue-photos.php
    sed -i "/^require_once .*catalogue-photo-review.php/a\ if (\$op===\"fixtureRole\") {photoQueueSave(\"TEST00000003\",[[\"kind\"=>\"cast\",\"person\"=>42,\"ref\"=>\$photoInput[\"ref\"],\"reason\"=>\"role\",\"hint\"=>\"Example\",\"suggestion\"=>77]]); photoReply([]);}" admin/catalogue-photos.php
    sed -i "/^function photoFetch.*{/a\    return json_encode(match(\$path){\"search/person\"=>[\"results\"=>[[\"name\"=>\"김은영\",\"original_name\"=>\"김은영\",\"id\"=>77,\"profile_path\"=>\"/photo.jpg\"],[\"id\"=>78,\"name\"=>\"김은영\",\"profile_path\"=>null]]],\"person/78\"=>[\"id\"=>78,\"name\"=>\"Example\",\"birthday\"=>\"1970-01-02\",\"profile_path\"=>is_file(\"available.flag\")?\"/later.jpg\":null,\"combined_credits\"=>[\"crew\"=>[]]],\"movie/88/credits\"=>[\"id\"=>88,\"cast\"=>[],\"crew\"=>[]],\"person/77\"=>[\"id\"=>77,\"name\"=>\"Example\",\"profile_path\"=>\"/photo.jpg\",\"birthday\"=>\"1970-01-02\",\"also_known_as\"=>[\"Alias\"]],\"tv/88\"=>[\"id\"=>88,\"name\"=>\"Test Series\"],\"tv/88/season/1\"=>[\"season_number\"=>1,\"name\"=>\"Season 1\"],\"tv/88/season/1/aggregate_credits\",\"tv/88/aggregate_credits\"=>[\"id\"=>88,\"cast\"=>[],\"crew\"=>[]],default=>[\"id\"=>88,\"title\"=>\"Test Film\"]});" admin/catalogue-photos.php
    php -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!
    trap "kill $pid" EXIT
    sleep 1
    php tests/import/photos.php'
sql <<'SQL'
INSERT INTO DVDPROFILER_dvd (id,title,collectiontype) VALUES
 ('PTEST1','One','owned'),('PTEST2','Two','owned'),('PTEST3','Three','owned'),
 ('PTEST4','Four','owned'),('PTEST5','Five','owned'),('PTEST6','Six','owned'),('PTEST7','Seven','wish');
INSERT INTO DVDPROFILER_dvd_common_actor (caid,fullname) VALUES (81,'Test Actor'),(82,'Test Minor'),(83,'Test Absent');
INSERT INTO DVDPROFILER_dvd_actor (id,lineno,caid,role)
 SELECT id,1,81,'Lead' FROM DVDPROFILER_dvd WHERE id LIKE 'PTEST%' AND id<>'PTEST6';
INSERT INTO DVDPROFILER_dvd_actor (id,lineno,caid,role)
 SELECT id,2,82,'Minor' FROM DVDPROFILER_dvd WHERE id LIKE 'PTEST%' AND id<'PTEST5';
INSERT INTO DVDPROFILER_dvd_actor (id,lineno,caid,role) VALUES ('PTEST1',3,82,'Other');
INSERT INTO DVDPROFILER_dvd_actor (id,lineno,caid,role)
 SELECT id,4,83,'Lead' FROM DVDPROFILER_dvd WHERE id LIKE 'PTEST%';
INSERT INTO DVDPROFILER_dvd_credits (id,lineno,caid,creditsubtype)
 SELECT id,1,84,'Writer' FROM DVDPROFILER_dvd WHERE id LIKE 'PTEST%';
INSERT INTO DVDPROFILER_dvd_common_credits (caid,fullname) VALUES (84,'Test Writer');
INSERT INTO DVDPROFILER_dvd_credits (id,lineno,caid,creditsubtype) VALUES ('TEST00000001',84,84,'Writer');
INSERT INTO DVDPROFILER_dvd_tmdb_review (ref,profile,kind,person,reason,hint,retry_at)
 VALUES (SHA2('cast|83|Test Absent.jpg',256),'PTEST1','cast',83,'noPhoto','',UNIX_TIMESTAMP()+86400);
SQL
web sh -ec 'cd photo-test
    php -S 127.0.0.1:8124 >priority.log 2>&1 & pid=$!
    trap "kill $pid" EXIT
    sleep 1
    php tests/import/photo-priority.php'
sql <<'SQL'
DELETE FROM DVDPROFILER_dvd_tmdb_review WHERE profile LIKE 'PTEST%';
DELETE FROM DVDPROFILER_dvd_credits WHERE caid=84;
DELETE FROM DVDPROFILER_dvd_common_credits WHERE caid=84;
DELETE FROM DVDPROFILER_dvd_actor WHERE id LIKE 'PTEST%';
DELETE FROM DVDPROFILER_dvd_common_actor WHERE caid IN (81,82,83);
DELETE FROM DVDPROFILER_dvd WHERE id LIKE 'PTEST%';
SQL
sql <<< "DELETE FROM DVDPROFILER_dvd_credits WHERE caid=72; DELETE FROM DVDPROFILER_dvd_common_credits WHERE caid=72;"
sql <<< "DELETE FROM DVDPROFILER_dvd_boxset WHERE id='TEST00000003' AND child='TEST00000002';"

web php -r '
    define("IN_SCRIPT", 1);
    require "includes/functions.php";
    $dir="headshots/cast/";
    $dirs=[];
    $person=["fullname"=>"Kō Ren","firstname"=>"Kō","middlename"=>"","lastname"=>"Ren","birthyear"=>"1971","creditedas"=>"星　海"];
    $alias=$dir."星海.JPG";
    $other=$dir."Kō Ren 1972.jpg";
    $exact=$dir."Ko\u{0304} Ren 1971.jpg";
    touch($other);
    if (HeadImage($person,$dir,$dirs,$log)!=="") exit(1);
    touch($alias);
    if (HeadImage($person,$dir,$dirs,$log)!==$alias) exit(1);
    touch($exact);
    if (HeadImage($person,$dir,$dirs,$log)!==$exact) exit(1);
    if (portraitSpellings("a&#47;b")[0]!=="a&#47;b" || in_array("a/b",portraitSpellings("a&#47;b"),true)) exit(1);
    echo "PASS portrait Unicode normalization, alias and birth year priority\n";'
test "$(person 41 invalid)" = 'null'
test "$(person -1 cast)" = 'null'
rankings() {
    web php -r '$_GET["rankings"]=1; include "cineteca.php";'
}
sql <<'SQL'
INSERT INTO DVDPROFILER_dvd_credits (id,lineno,caid,creditsubtype) VALUES ('TEST00000002',1,41,'Producer');
INSERT INTO DVDPROFILER_dvd_credits (id,lineno,caid,creditsubtype) VALUES
 ('TEST00000001',2,41,'Screenwriter'),('TEST00000001',3,41,'Writer'),
 ('TEST00000002',2,41,'Composer'),('TEST00000003',2,41,'Cinematographer'),
 ('TEST00000001',4,41,'Director of Photography');
INSERT INTO DVDPROFILER_dvd_boxset (id,child) VALUES ('TEST00000003','TEST00000002');
UPDATE DVDPROFILER_dvd SET countryoforigin='Italy',countryoforigin2='France',countryoforigin3='Italy' WHERE id='TEST00000001';
UPDATE DVDPROFILER_dvd SET countas=CASE id WHEN 'TEST00000003' THEN 0 WHEN 'TEST00000002' THEN 2 ELSE NULL END;
SQL
boxset_index() {
    sql <<< "SELECT GROUP_CONCAT(column_name ORDER BY seq_in_index), MIN(non_unique)
        FROM information_schema.statistics WHERE table_schema=DATABASE()
        AND table_name='DVDPROFILER_dvd_boxset' AND index_name='idx_boxset_child'"
}
boxset_rows() {
    sql <<< "SELECT id,child FROM DVDPROFILER_dvd_boxset ORDER BY id,child"
}
expected=$(boxset_rows)
test -n "$expected"
test "$(boxset_index)" = $'child,id\t1'
git show HEAD:migrations/drop-boxset-child-index.sql | sql
test "$(boxset_index)" = $'NULL\tNULL'
test "$(boxset_rows)" = "$expected"
git show HEAD:migrations/add-boxset-child-index.sql | sql
test "$(boxset_index)" = $'child,id\t1'
test "$(boxset_rows)" = "$expected"
echo 'PASS reverse box-set index removal and installation preserve links'
rankings | web php -r '
$r=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
exit(array_map("intval",array_column($r["cast"],"titles"))===[2,1] &&
    array_map("intval",array_column($r["director"],"titles"))===[2] ? 0 : 1);'
people_rankings() {
    web php -r '$_GET["rankings"]="people"; include "cineteca.php";'
}
previous_overview=$(sql <<< "SELECT HEX(overview) FROM DVDPROFILER_dvd WHERE id='TEST00000003'")
# The actor is credited on a child. The container mentions her only in the overview.
sql <<'SQL'
INSERT INTO DVDPROFILER_dvd_common_actor (caid,fullname) VALUES (43,'Iris Nova');
INSERT INTO DVDPROFILER_dvd_actor (id,lineno,caid,role) VALUES
 ('TEST00000002',2,43,'Pilot'),('TEST00000001',3,41,'Iris Nova');
UPDATE DVDPROFILER_dvd SET overview='Documentary about Iris Nova' WHERE id='TEST00000003';
SQL
for source in rankings people_rankings; do
    actor_id=$("$source" | web php -r '
        $rows=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR)["cast"];
        foreach ($rows as $row) if ($row["actorname"]==="Iris Nova" && (int)$row["titles"]===1) {echo $row["caid"];exit;}
        exit(1);')
    test "$actor_id" = 43
    person "$actor_id" cast | web php -r '
        $rows=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
        exit(array_column($rows,"id")===["TEST00000002"] && $rows[0]["role"]==="Pilot" ? 0 : 1);'
done
web php -r '$_GET=["credits"=>1,"actor"=>"Iris Nova"];include "cineteca.php";' | web php -r '
    $ids=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    sort($ids); exit($ids===["TEST00000001","TEST00000002"] ? 0 : 1);'
sql <<'SQL'
DELETE FROM DVDPROFILER_dvd_actor WHERE caid=43 OR (id='TEST00000001' AND lineno=3);
DELETE FROM DVDPROFILER_dvd_common_actor WHERE caid=43;
SQL
sql <<< "UPDATE DVDPROFILER_dvd SET overview=UNHEX('$previous_overview') WHERE id='TEST00000003'"
echo 'PASS actor filmography excludes plot mentions, character names and uncredited containers'
people_rankings | web php -r '
$r=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
foreach (["cast"=>2,"director"=>2,"writer"=>1,"producer"=>1,"composer"=>1,"camera"=>2] as $kind=>$expected)
    if ((int)($r[$kind][0]["titles"]??0)!==$expected) exit(1);'
for kind in writer producer composer camera; do
    person 41 "$kind" | web php -r '
    $ids=array_unique(array_column(json_decode(stream_get_contents(STDIN),true),"id"));
    $expected=["writer"=>["TEST00000001"],"producer"=>["TEST00000002"],"composer"=>["TEST00000002"],"camera"=>["TEST00000003","TEST00000001"]];
    exit(array_values($ids)===$expected[$argv[1]] ? 0 : 1);' -- "$kind"
done
person 41 director | web php -r 'exit(count(json_decode(stream_get_contents(STDIN),true))===2 ? 0 : 1);'
catalogue | web php -r 'exit(array_column(json_decode(stream_get_contents(STDIN),true),"hasVisibleChildren")===[true] ? 0 : 1);'
web sh -c 'mkdir -p images/thumbnails; touch images/TEST00000001f.jpg images/thumbnails/TEST00000001f.jpg'
catalogue | web php -r '
$f=array_column(json_decode(stream_get_contents(STDIN),true),null,"id");
exit(($f["TEST00000002"]["parentIds"]??[])===["TEST00000003"] &&
    count($f["TEST00000001"]["countries"])===2 && $f["TEST00000002"]["countries"]===[] &&
    array_map("intval",[$f["TEST00000003"]["countas"],$f["TEST00000002"]["countas"],$f["TEST00000001"]["countas"]])===[0,2,1] &&
    str_ends_with($f["TEST00000001"]["cover"],"thumbnails/TEST00000001f.jpg") &&
    str_ends_with($f["TEST00000001"]["fullCover"],"images/TEST00000001f.jpg") ? 0 : 1);'
web sh -ec 'touch images/TeSt00000001B.JPG images/TeSt00000002F.JPG images/thumbnails/tEst00000003f.JPG
    cp localsiteconfig.php config-before-covers
    echo "\$BackGallery=true; \$img_webpathb=\"rear/\";" >> localsiteconfig.php'
web php -r '$_GET["backs"]=1; include "cineteca.php";' | web php -r '
$b=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
exit(($b["TEST00000001"]??"")==="rear/TeSt00000001B.JPG" ? 0 : 1);'
detail | web php -r '
$d=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
exit(($d["back"]??"")==="rear/TeSt00000001B.JPG" ? 0 : 1);'
catalogue | web php -r '
$f=array_column(json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR),null,"id");
exit($f["TEST00000002"]["cover"]==="images/TeSt00000002F.JPG" &&
     $f["TEST00000003"]["cover"]==="images/thumbnails/tEst00000003f.JPG" ? 0 : 1);'
web sh -ec 'mv config-before-covers localsiteconfig.php; test ! -f images/thumbnails/TEST00000002f.jpg'
web php -r '
define("IN_SCRIPT",1);
require "includes/covers.php";
$img_physpath=$img_webpathf="images/";
$img_webpathb="rear/";
$try_prev3_images=true;
$getimages=1;
touch("images/123456789012f.jpg");
if (catalogueCoverUrl("0123456789012",true)!=="images/123456789012f.jpg" ||
    catalogueCoverUrl("MISSING",true)!=="") exit(1);
touch("images/MISSINGf.jpg");
if (catalogueCoverUrl("MISSING",true)!=="images/MISSINGf.jpg") exit(1);
$getimages=3;
if (catalogueCoverUrl("REMOTE",false)!=="rear/REMOTEb.jpg" ||
    catalogueCoverUrl("REMOTE",true,true)!=="" || catalogueCoverUrl("../bad",true)!=="") exit(1);
$getimages=0;
if (catalogueCoverUrl("MISSING",true)!=="") exit(1);'
echo 'PASS mixed case, missing, legacy, remote and separate rear cover paths'
credits() {
    web php -r '$_GET=["credits"=>1,"actor"=>$argv[1],"director"=>$argv[2]]; include "cineteca.php";' -- "$1" "$2"
}
sql <<'SQL'
UPDATE DVDPROFILER_dvd_actor SET creditedas='Lúna Blu' WHERE id='TEST00000001';
INSERT INTO DVDPROFILER_dvd_genres (id,genre) VALUES ('TEST00000001','Avventura'),('TEST00000001','Commedia');
INSERT INTO DVDPROFILER_dvd_audio (id,audiocontent) VALUES ('TEST00000001','Italian'),('TEST00000001','Italian'),('TEST00000002','French');
UPDATE DVDPROFILER_dvd_audio SET audioformat='DTS',audiochannels='5.1 Surround' WHERE id='TEST00000001';
INSERT INTO DVDPROFILER_dvd_studio (id,ismediacompany,dborder,studio) VALUES
 ('TEST00000001',0,2,'Studio Beta'),('TEST00000001',1,1,'Distributor'),('TEST00000001',0,1,'Studio Alpha');
UPDATE DVDPROFILER_dvd SET upc='000000000001',released=1704110400,region='AB',formatvideostandard='PAL',formataspectratio='1.85',formatcolorbw=1 WHERE id='TEST00000001';
INSERT INTO DVDPROFILER_dvd_discs (id,discno) VALUES ('TEST00000001',1),('TEST00000001',2);
INSERT INTO DVDPROFILER_dvd_subtitle (id,subtitle) VALUES ('TEST00000001','English');
SQL
detail | web php -r '
$f=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
exit($f["regions"]===["A","B"] && $f["upc"]==="000000000001" && str_contains($f["released"],"2024")
    && $f["studios"]===["Studio Alpha","Studio Beta"] && $f["distributors"]===["Distributor"]
    && !array_intersect(["notes","purchaseprice"],array_keys($f)) ? 0 : 1);'
echo 'PASS film edition details and ordered studios'
sql <<'SQL'
INSERT INTO DVDPROFILER_dvd_links (id,dborder,url,description) VALUES
 ('TEST00000001',1,'https://example.invalid/title','Trailer'),
 ('TEST00000001',2,'javascript:alert(1)','Bad'),
 ('TEST00000001',3,'file:///test','Local'),
 ('TEST00000001',4,'https://name@example.invalid/','Credentials');
INSERT INTO DVDPROFILER_dvd_genres (id,genre) VALUES ('TEST00000001','Television');
UPDATE DVDPROFILER_dvd_actor SET voice=1 WHERE id='TEST00000001' AND caid=41;
SQL
detail | web php -r '$d=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
exit(array_column($d["links"],"name")===["Trailer"] ? 0 : 1);'
people_rankings | web php -r '$d=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
exit(count($d["companies"])===3 && array_sum(array_column($d["companies"],"distributor"))===1 ? 0 : 1);'
for skip in noTV noVoice; do
    web php -r '$_GET=["rankings"=>"people",$argv[1]=>1]; include "cineteca.php";' "$skip" | web php -r '
        $r=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
        $cast=array_column($r["cast"],"titles","caid");
        exit((int)($cast[41]??0)===1 && count($r["companies"])===($argv[1]==="noTV"?0:3) ? 0 : 1);' "$skip"
    web php -r '$_GET=["person"=>41,"kind"=>"cast",$argv[1]=>1];include "cineteca.php";' "$skip" | web php -r '
        $ids=array_unique(array_column(json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR),"id"));
        exit(count($ids)===1 && !in_array("TEST00000001",$ids,true) ? 0 : 1);'
done
sql <<< "DELETE FROM DVDPROFILER_dvd_genres WHERE id='TEST00000001' AND genre='Television'; UPDATE DVDPROFILER_dvd_actor SET voice=0 WHERE id='TEST00000001' AND caid=41"
echo 'PASS film links, companies and matching TV and voice exclusions'
sql <<'SQL'
INSERT INTO DVDPROFILER_dvd_studio (id,ismediacompany,dborder,studio) VALUES
 ('TEST00000001',0,4,'L''Arte & Co.'),('TEST00000001',1,5,'L''Arte & Co.'),
 ('TEST00000002',1,1,'L''Arte & Co.'),('TEST00000003',0,1,'L''Arte & Co. Extra');
SQL
web php -r '$_GET=["company"=>"L\x27Arte & Co."]; $_SERVER["REQUEST_METHOD"]="GET"; include "index.php";' | web php -r '
    $ids=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    sort($ids);
    exit($ids===["TEST00000001","TEST00000002"] ? 0 : 1);'
web php -r '$_GET=["company"=>"L\x27Arte & Co.","shelf"=>"wishlist"]; $_SERVER["REQUEST_METHOD"]="GET"; include "index.php";' | web php -r 'exit(stream_get_contents(STDIN)==="[]" ? 0 : 1);'
sql <<< "DELETE FROM DVDPROFILER_dvd_studio WHERE studio IN ('L''Arte & Co.','L''Arte & Co. Extra')"
echo 'PASS studio and distributor links, exact names, distinct profiles and shelf scope'
technical() {
    web php -r '$_GET["technical"]=1; include "cineteca.php";'
}
technical | web php -r '
$r=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$f=$r["TEST00000001"];
exit(count($r)===3 && $f["regions"]===["A","B"] && $f["video"]==="PAL" &&
    $f["aspect"]==="1.85" && !empty($f["colors"]) && $f["discs"]===2 &&
    $f["codecs"]===["DTS"] && $f["channels"]===["5.1 Surround"] &&
    !isset($r["TEST00000002"]["discs"]) ? 0 : 1);'
echo 'PASS technical metadata, audio and discs'
sql <<< "UPDATE DVDPROFILER_dvd_actor SET creditedas='Ada Lúna Blu' WHERE id='TEST00000001' AND caid=41"
test "$(sql <<< "SELECT DISTINCT HEX(creditedas) FROM DVDPROFILER_dvd_actor WHERE id='TEST00000001' AND caid=41")" = '416461204CC3BA6E6120426C75'
echo 'PASS UTF-8 credit alias fixture'
test "$(credits 'Ada Luna Blu' '')" = '["TEST00000001"]'
echo 'PASS accent-insensitive alias lookup'
test "$(credits 'Ada Luna' 'Mori' | web php -r '$ids=json_decode(stream_get_contents(STDIN),true); sort($ids); echo implode(",",$ids);')" = 'TEST00000001,TEST00000003'
test "$(credits 'Luna Ada' 'Mori Nilo')" = "$(credits 'Ada Luna' 'Nilo Mori')"
test "$(credits 'Luna Ada' 'Mori Nilo')" != '[]'
echo 'PASS repeated actor aliases, alternate name order and combined director search'
test "$(credits 'Eva' '')" = '["TEST00000001"]'
test "$(web php -r '$_GET=["credits"=>1,"crewName"=>"Nilo Mori","actor"=>"Lia"]; include "cineteca.php";')" = '["TEST00000002"]'
sql <<'SQL'
INSERT INTO DVDPROFILER_dvd_supplier (sid,suppliername) VALUES (45678,'Test shop');
UPDATE DVDPROFILER_dvd SET eastereggs='Test extra',purchaseplace=45678,paid=12.50,purchaseprice='12.50',purchasepricecurrencyid='EUR',gift=0,ratingsystem='Test',rating='PG',countryoforigin2='Italy' WHERE id='TEST00000001';
INSERT INTO DVDPROFILER_dvd_tags (id,fullyqualifiedname) VALUES ('TEST00000001','QA / Test');
INSERT INTO DVDPROFILER_dvd_locks (id,title) VALUES ('TEST00000001',1) ON DUPLICATE KEY UPDATE title=1;
SQL
sql <<'SQL'
UPDATE DVDPROFILER_dvd SET notes='Test <b>note</b>' WHERE id='TEST00000001';
UPDATE DVDPROFILER_dvd_discs SET location='Shelf A',slot='0' WHERE id='TEST00000001' AND discno=1;
INSERT INTO DVDPROFILER_dvd_properties (property,value) VALUES ('CataloguePrivacyV1','1100');
SQL
for mode in local remote forwarded; do
    web php -r '
        $_SERVER["SERVER_ADDR"]="127.0.0.1";
        $_SERVER["REMOTE_ADDR"]=$argv[1]==="local"?"127.0.0.1":"203.0.113.1";
        if($argv[1]==="forwarded") $_SERVER["HTTP_X_FORWARDED_FOR"]="127.0.0.1";
        $_GET["film"]="TEST00000001"; include "cineteca.php";' "$mode" | web php -r '
        $f=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
        if ($argv[1]==="local") {
            if ($f["notes"]!=="Test <b>note</b>" || $f["discs"][0]["location"]!=="Shelf A" || $f["discs"][0]["slot"]!=="0") exit(1);
        } elseif (array_key_exists("notes",$f) || array_intersect(["location","slot"],array_keys($f["discs"][0]))) exit(1);
        exit(is_array($f) && ($argv[1]==="local" ? $f["purchaseprice"]==="12.50 EUR" : !array_key_exists("purchaseprice",$f)) ? 0 : 1);' "$mode"
done
web cp localsiteconfig.php before-notes
echo '$AlwaysRemoveFromNotes="Test "; $DisplayNotesAsHTML=false;' | web sh -c 'cat >> localsiteconfig.php'
check_legacy_notes() {
    web sh -ec 'php -S 127.0.0.1:8124 >server.log 2>&1 & pid=$!; trap "kill $pid" EXIT; sleep 1; php -- "$1"' sh "$1" <<'PHP'
<?php
require 'tests/import/http.php';
$base = 'http://127.0.0.1:8124/';
$ctx = stream_context_create(['http'=>['ignore_errors'=>true]]);
$url = $base.'index.php?action=notes&mediaid=';
foreach ([$base.'includes/notes-request.php',$url.'MISSING',$url.'TEST00000001'] as $path) {
    [$body,$headers] = testHttpResponse($path, $ctx);
    $visible = $argv[1] === 'yes' && $path === $url.'TEST00000001';
    if (!str_contains($headers[0], $visible ? ' 200 ' : ' 404 ') || $body !== ($visible ? '<b>note</b>' : ''))
        throw new Exception('Unexpected notes response');
    if ($visible && (!in_array('Cache-Control: private, no-store',$headers,true)
        || !str_contains(strtolower(implode(" ",$headers)),'text/plain'))) throw new Exception('Invalid notes headers');
}
$proxy = stream_context_create(['http'=>['ignore_errors'=>true,'header'=>'X-Forwarded-For: 127.0.0.1']]);
[$body,$headers] = testHttpResponse($url.'TEST00000001', $proxy);
if ($body !== '' || !str_contains($headers[0],' 403 ')) throw new Exception('Proxy notes access');
PHP
}
check_legacy_notes yes
echo '$hideowned=true;' | web sh -c 'cat >> localsiteconfig.php'
check_legacy_notes no
web mv before-notes localsiteconfig.php
echo 'PASS isolated notes, hidden profiles, proxy denial and private headers'
sql <<< "UPDATE DVDPROFILER_dvd_properties SET value='1100221' WHERE property='CataloguePrivacyV1'"
web php -r '$_SERVER["REMOTE_ADDR"]="127.0.0.1"; $_GET["film"]="TEST00000001"; include "cineteca.php";' | web php -r '
    $f=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    exit(!array_key_exists("notes",$f) && !array_key_exists("location",$f["discs"][0]) && $f["discs"][0]["slot"]==="0" ? 0 : 1);'
web php -r '$_SERVER["REMOTE_ADDR"]="127.0.0.1"; $_GET=["action"=>"notes","mediaid"=>"TEST00000001"];
    ob_start(); include "index.php";' | web php -r 'exit(stream_get_contents(STDIN)==="" ? 0 : 1);'
sql <<< "DELETE FROM DVDPROFILER_dvd_properties WHERE property='CataloguePrivacyV1'"
echo 'PASS private notes, independent storage controls and RC3 settings'
sql <<'SQL'
UPDATE DVDPROFILER_dvd SET purchasedate=1704110400,paid=12.50,purchasepricecurrencyid='EUR',srpdec=22,srpcurrencyid='EUR',gift=0 WHERE id='TEST00000001';
UPDATE DVDPROFILER_dvd SET paid=8,purchasepricecurrencyid='USD',gift=0 WHERE id='TEST00000002';
UPDATE DVDPROFILER_dvd SET paid=90,purchasepricecurrencyid='EUR',gift=1 WHERE id='TEST00000003';
SQL
check_sort_dates() {
    web php -r '$_SERVER["SERVER_ADDR"]="127.0.0.1"; $_SERVER["REMOTE_ADDR"]=$argv[1];
        $_GET=["catalogo"=>1]; include "cineteca.php";' "$1" | web php -r '
        $rows=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
        $film=array_column($rows,null,"id")["TEST00000001"];
        exit($film["released"]==="20240101" && ($argv[1]==="yes"
            ? $film["purchasedate"]==="20240101" : !array_key_exists("purchasedate",$film)) ? 0 : 1);' "$2"
}
check_sort_dates 127.0.0.1 yes
check_sort_dates 203.0.113.1 no
costs() {
 web php -r '$_SERVER["REMOTE_ADDR"]=$argv[1]; $_SERVER["SERVER_ADDR"]="127.0.0.1";
 if ($argv[2]==="proxy") $_SERVER["HTTP_X_FORWARDED_FOR"]="127.0.0.1";
 $_GET=["costs"=>1,"shelf"=>$argv[2]==="proxy"?"owned":$argv[2]]; include "cineteca.php";' "$1" "$2"
}
costs 127.0.0.1 owned | web php -r '
 $data=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
 $r=array_column($data["paid"],null,"currency");
 exit(count($r)===2 && (float)$r["EUR"]["total"]===12.5 && (float)$r["USD"]["average"]===8.0
  && $r["EUR"]["top"][0]["id"]==="TEST00000001" && (float)$data["list"][0]["total"]===22.0 ? 0 : 1);'
test "$(costs 203.0.113.1 owned)" = '[]'
for address in 127.0.0.1 203.0.113.1; do
    web php -r '$_SERVER["REMOTE_ADDR"]=$argv[1]; $_SERVER["SERVER_ADDR"]="127.0.0.1"; $_GET=["film"=>"TEST00000001"]; include "cineteca.php";' "$address" | web php -r '
        $row=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
        if ($argv[1]==="127.0.0.1") exit(str_contains($row["bought"],"2024") && (float)$row["listprice"]===22.0 ? 0 : 1);
        exit(array_intersect(["bought","listprice"],array_keys($row)) ? 1 : 0);' "$address"
done
echo 'PASS purchase date and list price privacy'
sql <<< "INSERT INTO DVDPROFILER_dvd_properties (property,value) VALUES ('CataloguePrivacyV1','12001110')"
check_sort_dates 203.0.113.1 yes
test "$(costs 203.0.113.1 owned)" = '[]'
web php -r '$_SERVER["REMOTE_ADDR"]="203.0.113.1"; $_SERVER["SERVER_ADDR"]="127.0.0.1"; $_GET=["film"=>"TEST00000001"]; include "cineteca.php";' | web php -r '
    $row=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    exit(str_contains($row["bought"],"2024") && !array_intersect(["purchaseprice","listprice"],array_keys($row)) ? 0 : 1);'
sql <<< "UPDATE DVDPROFILER_dvd_properties SET value='11001112' WHERE property='CataloguePrivacyV1'"
check_sort_dates 127.0.0.1 no
sql <<< "DELETE FROM DVDPROFILER_dvd_properties WHERE property='CataloguePrivacyV1'"
echo 'PASS opt-in public dates without prices'
test "$(costs 127.0.0.1 proxy)" = '[]'
test "$(costs 127.0.0.1 wishlist)" = '[]'
sql <<< "INSERT INTO DVDPROFILER_dvd_properties (property,value) VALUES ('CataloguePrivacyV1','1200111')"
check_sort_dates 127.0.0.1 no
echo 'PASS release and private purchase date sorting fields'
test "$(costs 127.0.0.1 owned)" = '[]'
sql <<< "DELETE FROM DVDPROFILER_dvd_properties WHERE property='CataloguePrivacyV1'"
echo 'PASS private purchase statistics, separate currencies and gifts'
echo 'PASS private purchase price'
web cp localsiteconfig.php before-feed
echo '$collectionurl="https://example.invalid/subdir/";' | web sh -c 'cat >> localsiteconfig.php'
sql <<< "INSERT INTO DVDPROFILER_dvd_properties (property,value) VALUES ('CataloguePrivacyV1','1100111')"
check_feed() {
    web php -r '$_SERVER["REMOTE_ADDR"]=$argv[1]; $_SERVER["SERVER_ADDR"]="127.0.0.1";
        $_GET=["type"=>"owned","noimage"=>""];
        if ($argv[2]) $_GET["direct"]=1;
        include "rss.php";' "$1" "$2" | web php -r '
        $feed=simplexml_load_string(stream_get_contents(STDIN),SimpleXMLElement::class,LIBXML_NONET);
        $item=$feed->xpath("//item[guid=\"TEST00000001\"]")[0] ?? null;
        if (!$item || (string)$item->link !== "https://example.invalid/subdir/".$argv[1]."TEST00000001"
            || isset($item->pubDate) !== (bool)$argv[2]) exit(1);' "$3" "$4"
}
check_feed 203.0.113.1 0 'index.php?shelf=owned&profile=' 0
check_feed 127.0.0.1 1 'index.php?shelf=owned&profile=' 1
echo '$rss_classic_links=true;' | web sh -c 'cat >> localsiteconfig.php'
check_feed 203.0.113.1 0 'index.php?shelf=owned&profile=' 0
check_feed 203.0.113.1 1 'index.php?shelf=owned&profile=' 0
sql <<< "DELETE FROM DVDPROFILER_dvd_properties WHERE property='CataloguePrivacyV1'"
web mv before-feed localsiteconfig.php
echo 'PASS RSS profile links, obsolete switch ignored and private dates'
web cp localsiteconfig.php before-filters
echo '$displayplace=1;' | web sh -c 'cat >> localsiteconfig.php'
web php -r '$_SERVER["REMOTE_ADDR"]="203.0.113.1"; $_SERVER["SERVER_ADDR"]="192.0.2.1";
    ob_start(); include "cineteca.php"; $html=ob_get_clean();
    exit(!str_contains($html,"id=\"supplier\"") && str_contains($html,"<select disabled>") ? 0 : 1);'
web php -r '$_SERVER["REMOTE_ADDR"]=$_SERVER["SERVER_ADDR"]="127.0.0.1";
    ob_start(); include "cineteca.php"; exit(str_contains(ob_get_clean(),"id=\"supplier\"") ? 0 : 1);'
echo '$displaytags=0; $displayplace=$searchlocks=$searchtags=2;' | web sh -c 'cat >> localsiteconfig.php'
catalogue | web php -r '
    foreach(json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR) as $f)
        if(array_intersect(["supplier","locks","tags"],array_keys($f))) exit(1);'
detail | web php -r '
    $f=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    exit(in_array("QA / Test",$f["tags"],true) && $f["eastereggs"]==="Test extra" ? 0 : 1);'
echo '$displaytags=2; $displayplace=$searchlocks=$searchtags=0;' | web sh -c 'cat >> localsiteconfig.php'
catalogue | web php -r '
    $f=array_column(json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR),null,"id")["TEST00000001"];
    exit($f["supplier"]==="Test shop" && in_array("QA / Test",$f["tags"]) && !empty($f["locks"])
        && !empty($f["countries"]) && str_contains($f["classification"],"Test · PG") ? 0 : 1);'
detail | web php -r '
    $f=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    exit(is_array($f) && !array_key_exists("tags",$f) ? 0 : 1);'
echo 'PASS independent tag display and search settings'
echo 'PASS classic filters, role and crew search, restricted metadata'
web mv before-filters localsiteconfig.php
test "$(credits 'luna blu' 'mori')" = '["TEST00000001"]'
test "$(credits 'Luna' 'Nessuno')" = '[]'
test "$(credits '%' '')" = '[]'
test "$(credits '_' '')" = '[]'
catalogue | web php -r '
$f=array_column(json_decode(stream_get_contents(STDIN),true),"id");
exit(count($f)===3 ? 0 : 1);'
catalogue | web php -r '
$f=array_column(json_decode(stream_get_contents(STDIN),true),null,"id")["TEST00000001"];
exit(count($f["genres"])===2 && $f["audio"]===["Italian"] && $f["subtitles"]===["English"] ? 0 : 1);'
sql <<< "UPDATE DVDPROFILER_dvd SET collectiontype='wishlist' WHERE id='TEST00000002'"
person 41 cast | web php -r 'exit(count(json_decode(stream_get_contents(STDIN),true))===2 ? 0 : 1);'
test "$(credits 'Ada Luna' '' | web php -r 'echo count(json_decode(stream_get_contents(STDIN),true));')" = 2
catalogue | web php -r 'exit(array_column(json_decode(stream_get_contents(STDIN),true),"hasVisibleChildren")===[] ? 0 : 1);'
shelf() {
    web php -r '$_GET=["catalogo"=>1,"shelf"=>$argv[1]]; include "cineteca.php";' -- "$1"
}
echo '$hidewishlist=false;' | web sh -c 'cat >> localsiteconfig.php'
web php -r '$_GET=["credits"=>1,"shelf"=>"wishlist","actor"=>"Ada Luna"]; include "cineteca.php";' |
    web php -r 'exit(json_decode(stream_get_contents(STDIN),true)===["TEST00000002"] ? 0 : 1);'
web php -r '$_GET=["credits"=>1,"shelf"=>"all","actor"=>"Ada Luna"]; include "cineteca.php";' |
    web php -r 'exit(count(json_decode(stream_get_contents(STDIN),true))===3 ? 0 : 1);'
shelf wishlist | web php -r 'exit(array_column(json_decode(stream_get_contents(STDIN),true),"id")===["TEST00000002"] ? 0 : 1);'
test "$(shelf invalid)" = '[]'
sql <<< "UPDATE DVDPROFILER_dvd SET realcollectiontype='L''Arte & Co', auxcolltype='/100%/100%/' WHERE id='TEST00000001'"
custom="custom-$(printf %s "L'Arte & Co" | sha256sum | cut -d' ' -f1)"
tab="tab-$(printf %s '100%' | sha256sum | cut -d' ' -f1)"
web php -r '$_GET=["shelf"=>$argv[1]]; ob_start(); include "cineteca.php"; $html=ob_get_clean();
    exit(str_contains($html,"data-shelf=\"".$argv[1]."\"") && str_contains($html,"L&#039;Arte &amp; Co<small>1</small>") && str_contains($html,"100%<small>1</small>") ? 0 : 1);' -- "$custom"
for key in "$custom" "$tab"; do
    shelf "$key" | web php -r 'exit(array_column(json_decode(stream_get_contents(STDIN),true),"id")===["TEST00000001"] ? 0 : 1);'
done
echo '$searchtags=2; $displaytags=2; $hideowned=true;' | web sh -c 'cat >> localsiteconfig.php'
test "$(shelf "$custom")" = '[]'
test "$(shelf "$tab")" = '[]'
web php -r 'ob_start(); include "cineteca.php"; $html=ob_get_clean();
    exit(str_contains($html,"data-shelf=\"all\"") && !str_contains($html,"?shelf=custom-") && !str_contains($html,"?shelf=tab-") ? 0 : 1);'
echo '$hideowned=false;' | web sh -c 'cat >> localsiteconfig.php'
test "$(shelf "$tab")" = '[]'
echo '$searchtags=0;' | web sh -c 'cat >> localsiteconfig.php'
sql <<< "UPDATE DVDPROFILER_dvd SET realcollectiontype='Owned',auxcolltype='' WHERE id='TEST00000001'"
test "$(shelf "$custom")" = '[]'
echo 'PASS dynamic custom collections, tab counts, hidden shelves and tag privacy'
echo '$hidewishlist=true;' | web sh -c 'cat >> localsiteconfig.php'
test "$(shelf wishlist)" = '[]'
shelf all | web php -r 'exit(count(json_decode(stream_get_contents(STDIN),true))===2 ? 0 : 1);'
web php -r 'ob_start(); include "cineteca.php"; ob_end_clean();
    exit((int)$counts["all"]===2 && (int)$counts["owned"]===2 && !isset($counts["wishlist"]) ? 0 : 1);'
echo 'PASS modern catalogue shelves and viewing access'
web php -r '$_GET["manifest"]=1; include "cineteca.php";' | web php -r '
$app=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
if ($app["name"]==="" || $app["display"]!=="standalone" || $app["start_url"]!=="index.php") exit(1);
if (array_diff(["152x152","167x167","180x180"],array_column($app["icons"],"sizes"))) exit(1);
foreach ($app["icons"] as $icon) {
    [$width,$height]=getimagesize($icon["src"]);
    if ($icon["sizes"]!==$width."x".$height) exit(1);
}'
echo 'PASS installable app manifest and icons'
echo '$hideowned=true;'   | web sh -c 'cat >> localsiteconfig.php'
test "$(technical)" = '{}'
test "$(rankings)" = '{"cast":[],"director":[]}'
people_rankings | web php -r 'exit(array_filter(json_decode(stream_get_contents(STDIN),true)) ? 1 : 0);'
echo 'PASS rankings, distinct profiles and visible box-set children'
test "$(person 41 cast)" = '[]'
test "$(person 41 crew)" = '[]'
echo 'PASS filmography identity, roles and visibility'
test "$(credits 'Ada' '')" = '[]'
echo 'PASS advanced filters and search visibility'
test "$(catalogue)" = '[]'
test "$(detail)" = 'null'
echo 'PASS hidden catalogue and details'

# Recreate legacy table settings under a separate prefix, without needing git history.
git show HEAD:schema.sql | sed '/^  KEY idx_boxparent /d;s/DVDPROFILER_/LEGACY_/g;s/ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci/ENGINE=MyISAM DEFAULT CHARSET=latin1/g' | sql
sql <<< "INSERT INTO LEGACY_dvd(id,title) VALUES ('TEST00000004', _latin1 0x43616666E82080)"
test "$(sql <<< 'SELECT HEX(title) FROM LEGACY_dvd')" = '43616666E82080'
for migration in innodb utf8; do
    git show "HEAD:migrations/migrate-$migration.sql" | sed 's/DVDPROFILER_/LEGACY_/g' | sql
done
test "$(sql <<< "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND LEFT(table_name,7)='LEGACY_' AND engine='InnoDB' AND table_collation='utf8mb4_unicode_520_ci'")" = 20
test "$(sql <<< 'SELECT HEX(title) FROM LEGACY_dvd')" = '43616666C3A820E282AC'
echo 'PASS legacy migration with accented text and euro sign'

# Compare fresh and migrated indexes, then reverse only the legacy migration.
parent_index() {
    sql <<< "SELECT column_name,non_unique,seq_in_index,IFNULL(sub_part,0)
             FROM information_schema.statistics
             WHERE table_schema=DATABASE() AND table_name='$1' AND index_name='idx_boxparent'"
}
test "$(parent_index DVDPROFILER_dvd)" = $'boxparent\t1\t1\t0'
test -z "$(parent_index LEGACY_dvd)"
sql <<< "INSERT INTO LEGACY_dvd(id,boxparent) VALUES
    ('TEST00000005','TEST00000004'),('TEST00000006','TEST00000004'),('TEST00000007','')"
links() {
    sql <<< "SELECT id,boxparent FROM LEGACY_dvd ORDER BY id"
}
before=$(links)
git show HEAD:migrations/add-boxparent-index.sql | sed 's/DVDPROFILER_/LEGACY_/g' | sql
test "$(parent_index LEGACY_dvd)" = "$(parent_index DVDPROFILER_dvd)"
test "$(links)" = "$before"
test "$(sql <<< "START TRANSACTION;
    UPDATE LEGACY_dvd SET boxparent='' WHERE boxparent='TEST00000004';
    SELECT ROW_COUNT();
    ROLLBACK;")" = 2
test "$(links)" = "$before"
git show HEAD:migrations/drop-boxparent-index.sql | sed 's/DVDPROFILER_/LEGACY_/g' | sql
test -z "$(parent_index LEGACY_dvd)"
test "$(links)" = "$before"
echo 'PASS boxparent index installation, link rollback and index removal'

sql <<< "INSERT INTO DVDPROFILER_dvd_common_actor (fullname) VALUES ('Synthetic orphan');"
web php maintenance/CleanCommon.php --apply
test "$(sql <<< "SELECT COUNT(*) FROM DVDPROFILER_dvd_common_actor WHERE fullname='Synthetic orphan'")" = 0
web php ForceDatabaseUpgrade.php --apply
test "$(sql <<< "SELECT value FROM DVDPROFILER_dvd_properties WHERE property='db_schema_version'")" = 0.0
echo 'PASS explicit maintenance writes on disposable database'
