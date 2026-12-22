<?php
if (!defined('DVD_CATALOGUE_UPDATE') || !isset($photoInput)) exit;

function photoReply(array $data, int $code=200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG);
    exit;
}
class PortraitFailure extends RuntimeException {}
function photoError(string $message): never {
    if (defined('DVD_PHOTO_BATCH') || defined('DVD_PHOTO_DEEP')) throw new PortraitFailure($message);
    photoReply(['error'=>$message],422);
}

// Only fixed HTTPS origins. The API credential never goes to the image CDN.
function photoFetch(string $path, array $params=[], bool $image=false): string {
    $headers = ['User-Agent: phpDVDProfiler/1.3', 'Accept: '.($image?'image/jpeg':'application/json')];
    $url = ($image?'https://image.tmdb.org/t/p/':'https://api.themoviedb.org/3/').$path;
    if (!$image) {
        $key = trim(PHPDVD_TMDB);
        if (preg_match('/^[a-f0-9]{32}$/iD',$key)) $params['api_key']=$key;
        elseif (preg_match('/^[a-zA-Z0-9._-]+$/D',$key)) $headers[]='Authorization: Bearer '.$key;
        else photoError('key');
        $url .= '?'.http_build_query($params);
    }
    $limit = 4194304;
    $lines=[];
    $timeout=false;
    if (function_exists('curl_init')) {
        // Reuse the TLS connection between search and credits within this request.
        static $client;
        $client ??= curl_init();
        $ch=$client;
        curl_reset($ch);
        curl_setopt($ch,CURLOPT_URL,$url);
        $body = '';
        curl_setopt_array($ch,[CURLOPT_HEADERFUNCTION=>static function($ch,$line) use (&$lines) {
                if (stripos($line,'Retry-After:')===0) $lines[]=trim($line);
                return strlen($line);
            }, CURLOPT_HTTPHEADER=>$headers, CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>12, CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2, CURLOPT_WRITEFUNCTION=>static function($ch,$bytes) use (&$body,$limit) {
                if (strlen($body)+strlen($bytes)>$limit) return 0;
                $body .= $bytes;
                return strlen($bytes);
            }]);
        // On Windows, use the system trust store when no CA file was configured.
        if (PHP_OS_FAMILY==='Windows' && defined('CURLSSLOPT_NATIVE_CA') && !ini_get('curl.cainfo')
            && curl_version()['version_number']>=0x074700)
            curl_setopt($ch,CURLOPT_SSL_OPTIONS,CURLSSLOPT_NATIVE_CA);
        $ok = curl_exec($ch);
        if (!$ok) {
            $reason=match(curl_errno($ch)) {
                5=>'proxyDns',6=>'dns',7=>'connect',35=>'tls',51,60=>'certificate',77=>'caFile',
                55,56=>'transfer',default=>null
            };
            if ($reason) photoError($reason);
        }
        $timeout=curl_errno($ch)===CURLE_OPERATION_TIMEDOUT;
        $code = curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    } else {
        if (!ini_get('allow_url_fopen') || !extension_loaded('openssl')) photoError('transport');
        $context=stream_context_create(['http'=>['header'=>$headers,'timeout'=>12,'follow_location'=>0,'ignore_errors'=>true]]);
        // Streams may include the credential in warning URLs. Keep only a fixed category.
        $reason=null;
        set_error_handler(static function($level,$warning) use (&$reason) {
            if (preg_match('/certificate verify failed|did not match expected/i',$warning)) $reason='certificate';
            elseif (preg_match('/getaddrinfo|php_network_getaddresses/i',$warning)) $reason='dns';
            elseif (stripos($warning,'connect failed')!==false) $reason??='tls';
            elseif (stripos($warning,'timed out')!==false) $reason??='timeout';
            return true;
        });
        try { $body=file_get_contents($url,false,$context,0,$limit+1); }
        finally { restore_error_handler(); }
        if ($body===false && $reason) photoError($reason);
        $lines=function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
        $code=(int)(explode(' ',$lines[0] ?? '')[1] ?? 0);
        $ok=$body!==false && strlen($body)<=$limit;
    }
    if ($code===429 || $code===503) {
        foreach ($lines as $line) {
            if (stripos($line,'Retry-After:')!==0) continue;
            $value=trim(substr($line,12));
            $delay=ctype_digit($value)?(int)$value:((int)strtotime($value)-time());
            if ($delay>0) header('Retry-After: '.$delay);
        }
    }
    if ($code===429) photoError('limit');
    if ($code===404) photoError($image?'missingImage':'missingRecord');
    if ($timeout || $code===408) photoError('timeout');
    if (!$code) photoError('connection');
    if ($code>=500) photoError('upstream');
    if ($code>=400 && !in_array($code,[401,403],true)) photoError('rejected');
    if ($code===401 || $code===403) photoError('key');
    if (!$ok || $code!==200 || $body==='') photoError('service');
    return $body;
}
function photoApi(string $path,array $params=[]): array {
    $result=json_decode(photoFetch($path,$params),true);
    if (!is_array($result)) photoError('service');
    return $result;
}
function photoPath($value): bool {
    return is_string($value) && preg_match('~^/[A-Za-z0-9_-]+\.jpg$~D',$value);
}
function photoTitle(string $s): string {
    $s=html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8');
    $s=strtr($s,["’"=>"'","–"=>"-","—"=>"-","…"=>"..."]);
    return mb_strtolower(trim(preg_replace('/[\s\p{Z}]+/u',' ',$s)));
}
function photoWrite(string $path,string $bytes): void {
    if (!extension_loaded('gd')) photoError('gd');
    $size=@getimagesizefromstring($bytes);
    if (!$size || $size[2]!==IMAGETYPE_JPEG || $size[0]>2048 || $size[1]>3072) photoError('image');
    $img=@imagecreatefromstring($bytes);
    if (!$img) photoError('image');
    ob_start();
    $ok=imagejpeg($img,null,92);
    $jpeg=ob_get_clean();
    if (!$ok || !$jpeg) photoError('image');
    $handle=@fopen($path,'xb');
    if (!$handle) photoError(file_exists($path)?'exists':'write');
    $written=@fwrite($handle,$jpeg);
    $closed=@fclose($handle);
    if (!$closed || $written!==strlen($jpeg)) {
        @unlink($path);
        photoError('write');
    }
    clearstatcache(true,$path);
    if (!is_file($path) || !is_readable($path) || @filesize($path)!==strlen($jpeg)
        || @file_get_contents($path)!==$jpeg) photoError('verify');
}

// A credit only changes the lookup when the alias or a profile directory differs.
function photoHasPortrait($person,$works,$names,$dir,$subs,&$found=null): bool {
    $checked=[];
    foreach ($works as $work) {
        $profile=$work['id'];
        $alias=(string)$work['creditedas'];
        if (isset($checked[$alias]) && preg_match('/^[a-zA-Z0-9._-]+$/D',$profile)
            && !str_contains($profile,'..') && !is_dir($dir.$profile)) continue;
        $person['creditedas']=$alias;
        $found=cataloguePortrait($person,$names,$dir,$subs,$profile);
        if ($found!==null) return true;
        if (preg_match('/^[a-zA-Z0-9._-]+$/D',$profile) && !str_contains($profile,'..')) $checked[$alias]=true;
    }
    return false;
}

foreach ($photoInput as $field=>$value) if (!is_string($value) || strlen($value)>($field==='batch'?4096:500)) catalogueReject(400);
$op=$photoInput['op'] ?? '';
require_once __DIR__.'/catalogue-photo-review.php';
if ($op==='connectionTest') {
    $config=photoApi('configuration');
    if (empty($config['images']['secure_base_url'])) photoError('service');
    photoReply(['transport'=>function_exists('curl_init')?'cURL':'PHP streams']);
}
if ($op==='review' || $op==='deep') {
    if (!defined('PHPDVD_TMDB_BULK') || PHPDVD_TMDB_BULK!==true) catalogueReject(403);
    if ($op==='review') photoQueuePage($photoInput);
    $ref=$photoInput['ref'] ?? '';
    if (!preg_match('/^[a-f0-9]{64}$/D',$ref)) catalogueReject(400);
    $queue=photoQueue();
    $entry=libraryRows("SELECT * FROM $queue WHERE ref='$ref' AND kind<>'film' AND retry_at<=UNIX_TIMESTAMP()")[0] ?? null;
    if (!$entry) photoReply(['skipped'=>true]);
    define('DVD_PHOTO_DEEP',true);
    try {
        $result=cataloguePhotoPerson(['op'=>'auto','ref'=>$ref,'person'=>$entry['person'],'kind'=>$entry['kind'],
            'hint'=>photoSuggestion($entry['hint'])['hint'],'profile'=>$entry['profile']]);
        photoReply($result);
    } catch (PortraitFailure $error) {
        $reason=$error->getMessage();
        if (!in_array($reason,['none','noCandidatePhoto','credits','multiple','spelling','birth','review','ambiguous','changed','missingRecord','missingImage','image','filename','exists'],true)) photoReply(['error'=>$reason],422);
        if ($reason==='none') $reason='noResult';
        if ($reason==='missingImage') $reason='noPhoto';
        photoQueueResolve($ref,$reason);
        photoReply(['reason'=>$reason]);
    }
}
function photoLinkTable() {
    global $db,$table_prefix;
    $links=$table_prefix.'dvd_tmdb_links';
    static $tableReady=false;
    if (!$tableReady) {
        if (!portraitTimed('sql',fn()=>$db->sql_query("CREATE TABLE IF NOT EXISTS $links (
            person_key CHAR(64) PRIMARY KEY, tmdb_id BIGINT UNSIGNED NOT NULL, profiles TEXT NOT NULL
        ) ENGINE=InnoDB"))) photoError('storage');
        $tableReady=true;
    }
    return $links;
}
function photoTicket($ref,$film,$id,$image) {
    return hash_hmac('sha256',json_encode([$ref,$film,$id,$image]),PHPDVD_TMDB);
}
if (in_array($op,['ignoreMovie','restoreMovie','ignoredMovies','previewMovie','linkMovie'],true) || $op==='films' || $op==='film' || $op==='inventory' || $op==='deepFilms' || $op==='deepFilm') {
    require __DIR__.'/catalogue-photo-films.php';
    exit;
}
if ($op==='portraits') {
    if (!defined('PHPDVD_TMDB_BULK') || PHPDVD_TMDB_BULK!==true) catalogueReject(403);
    $jobs=json_decode($photoInput['batch'] ?? '',true,4);
    if (!is_array($jobs) || !array_is_list($jobs) || !$jobs || count($jobs)>4) catalogueReject(400);
    define('DVD_PHOTO_BATCH',true);
    $GLOBALS['portraitTimes']=['image'=>0,'metadata'=>0,'write'=>0,'sql'=>0,
        'auth'=>round($photoAuthMs,1),'startup'=>max(0,round((microtime(true)-$_SERVER['REQUEST_TIME_FLOAT'])*1000-$photoAuthMs,1))];
    $results=[];
    foreach ($jobs as $job) {
        if (!is_array($job) || !isset($job['ticket'])) catalogueReject(400);
        foreach ($job as $value) if (!is_string($value) && !is_int($value)) catalogueReject(400);
        if (!in_array($job['kind'] ?? '',['cast','crew'],true) || (int)($job['person'] ?? 0)<1) catalogueReject(400);
    }
    $batchPeople=portraitTimed('sql',fn()=>portraitBatchPeople($jobs));
    foreach ($jobs as $job) {
        try {
            $results[]=cataloguePhotoPerson(['op'=>'auto','film'=>$photoInput['film'] ?? '']+$job,$batchPeople);
        } catch (PortraitFailure $error) {
            $results[]=['error'=>$error->getMessage()];
            if (in_array($error->getMessage(),['review','ambiguous','birth','missingImage','missingRecord','filename','image'],true)
                && preg_match('/^[a-f0-9]{64}$/D',$job['ref'] ?? '') && preg_match('/^[a-zA-Z0-9._-]{1,32}$/D',$photoInput['film'] ?? '')) {
                photoQueueSave($photoInput['film'],[['ref'=>$job['ref'],'kind'=>$job['kind'],'person'=>$job['person'],'reason'=>$error->getMessage()]]);
            }
            if (!in_array($error->getMessage(),['review','changed','filename','ambiguous','image','exists','birth','missingImage','missingRecord'],true)) break;
        }
    }
    $times=$GLOBALS['portraitTimes'];
    $times['sqlCount']=$db->sql_num_queries();
    $times['php']=max(0,round((microtime(true)-$_SERVER['REQUEST_TIME_FLOAT'])*1000,1));
    photoReply(['items'=>$results,'timing'=>$times]);
}
photoReply(cataloguePhotoPerson($photoInput));

function portraitTimed(string $stage,callable $action) {
    if (!defined('DVD_PHOTO_BATCH')) return $action();
    $start=hrtime(true);
    try {
        return $action();
    } finally {
        $GLOBALS['portraitTimes'][$stage]+=round((hrtime(true)-$start)/1000000,1);
    }
}

// A signed film batch needs profile IDs and aliases, not complete filmographies.
function portraitBatchPeople(array $jobs): array {
    global $DVD_TABLE,$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE;
    $groups=$people=[];
    foreach ($jobs as $job) $groups[$job['kind']][]=(int)$job['person'];
    foreach ($groups as $kind=>$ids) {
        [$table,$names]=$kind==='cast'?[$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE]:[$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE];
        $in=implode(',',array_unique($ids));
        $rows=libraryRows("SELECT c.caid,c.fullname,c.firstname,c.middlename,c.lastname,c.birthyear,a.id,a.creditedas,
            EXISTS(SELECT 1 FROM $names n WHERE n.fullname=c.fullname AND n.caid<>c.caid
                AND (n.birthyear=CAST(COALESCE(c.birthyear,'0') AS UNSIGNED)
                    OR n.birthyear=0 OR CAST(COALESCE(c.birthyear,'0') AS UNSIGNED)=0)) AS ambiguous
            FROM $names c JOIN $table a ON a.caid=c.caid JOIN $DVD_TABLE d ON d.id=a.id
            WHERE c.caid IN ($in) AND c.fullname<>'' AND d.collectiontype='owned' ORDER BY c.caid,a.id");
        foreach ($rows as $row) {
            $people[$kind][$row['caid']][]=$row;
        }
    }
    return $people;
}

function cataloguePhotoPerson(array $photoInput, ?array $batchPeople=null): array {
    global $db,$table_prefix,$locale,$DVD_TABLE,$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,
        $headcast,$castsubs,$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE,$headcrew,$crewsubs;
    $op=$photoInput['op'];
    $kind=$photoInput['kind'] ?? '';
    if (!in_array($kind,['cast','crew'],true)) catalogueReject(400);
    [$table,$names,$directory,$subs]=$kind==='cast'
        ? [$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,$headcast,$castsubs]
        : [$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE,$headcrew,$crewsubs];
    $dir=rtrim(str_replace('\\','/',$directory),'/').'/';
    if (!preg_match('~^(?:[.]/)?(?:[\w -]+/)+$~uD',$dir)) photoError('write');
    $coverage=$op==='coverage';
    if ($coverage) $op='list';
    $min=max(1,(int)($photoInput['min'] ?? 1));
    $id=(int)($photoInput['person'] ?? 0);
    $after=max(0,(int)($photoInput['after'] ?? 0));
    $q=trim($photoInput['q'] ?? '');
    $langCode=$locale==='it'?'it-IT':'en-US';
    if ($batchPeople!==null) {
        $works=$batchPeople[$kind][$id] ?? [];
        if (!$works) photoError('changed');
        $rows=[$works[0]+['total'=>count($works)]];
        $credits=[$id=>$works];
    } else {
        if ($op==='list') {
            $filter='';
            if ($q!=='') {
                $needle='_utf8mb4 0x'.bin2hex($q);
                $filter=" AND (LOCATE($needle,c.fullname)>0 OR LOCATE($needle,CONCAT_WS(' ',c.lastname,c.firstname))>0)";
            }
            $where="c.caid>$after $filter";
            // Fetch only the requested page of missing portraits. Recheck current credits and files.
            if (!$coverage && isset($photoInput['batch'])) {
                $page=json_decode($photoInput['batch'],true,3);
                if (!is_array($page) || !array_is_list($page) || !$page || count($page)>40) catalogueReject(400);
                foreach ($page as $personId) if (!is_int($personId) || $personId<1) catalogueReject(400);
                $where.=' AND c.caid IN ('.implode(',',$page).')';
            }
        } else {
            if (!in_array($op,['search','spellings','inspect','linkPerson','save','auto','upload','replace','rolePreview','roleSave','roleIgnore'],true) || $id<1) catalogueReject(400);
            $where="c.caid=$id";
        }
        // Bounded batches; a person with any visible portrait in Owned is skipped.
        $people="SELECT c.caid,c.fullname,c.firstname,c.middlename,c.lastname,c.birthyear,COUNT(DISTINCT a.id) AS total
         FROM $names c JOIN $table a ON a.caid=c.caid JOIN $DVD_TABLE d ON d.id=a.id
         WHERE d.collectiontype='owned' AND c.fullname<>'' AND $where
         GROUP BY c.caid,c.fullname,c.firstname,c.middlename,c.lastname,c.birthyear
         HAVING COUNT(DISTINCT a.id)>=$min";
        $pageSize=60;
        if ($coverage) {
            // Coverage needs only one owned credit, not a count across the entire catalogue.
            $pageSize=($photoInput['batch'] ?? '')==='small'?24:120;
            $people="SELECT c.caid,c.fullname,c.firstname,c.middlename,c.lastname,c.birthyear
             FROM $names c WHERE c.caid>$after AND c.fullname<>'' AND EXISTS (
                SELECT 1 FROM $table a JOIN $DVD_TABLE d ON d.id=a.id
                WHERE a.caid=c.caid AND d.collectiontype='owned')";
        }
        $rows=libraryRows("$people ORDER BY c.caid LIMIT $pageSize");
        $total=null;
        if (!$coverage && $op==='list' && !$after && isset($photoInput['bulk'])) {
            $total=(int)libraryRows("SELECT COUNT(*) AS n FROM ($people) AS filtered")[0]['n'];
        }
        if (!$rows && $op!=='list') photoError('changed');
        $credits=[];
        if ($rows) {
            $ids=implode(',',array_map('intval',array_column($rows,'caid')));
            $extra=$coverage?'':',d.title,d.originaltitle,d.productionyear';
            $order=$coverage?'a.caid':'a.caid,d.title';
            foreach (libraryRows("SELECT DISTINCT a.caid,a.id,a.creditedas$extra
              FROM $table a JOIN $DVD_TABLE d ON d.id=a.id WHERE a.caid IN ($ids) AND d.collectiontype='owned'
              ORDER BY $order") as $credit) $credits[$credit['caid']][]=$credit;
        }
    }
    if ($coverage) {
        $absent=[];
        $bands=array_fill_keys([1,2,5,10,20],['scanned'=>0,'covered'=>0]);
        foreach ($rows as $person) {
            $pid=(int)$person['caid'];
            $works=$credits[$pid] ?? [];
            $titles=count(array_unique(array_column($works,'id')));
            $found=photoHasPortrait($person,$works,$names,$dir,$subs);
            if (!$found) $absent[]=[$pid,$titles];
            foreach ($bands as $min=>$counts) {
                if ($min>$titles) break;
                $bands[$min]['scanned']++;
                if ($found) $bands[$min]['covered']++;
            }
        }
        photoReply($bands[1]+['absent'=>$absent,'bands'=>$bands,'after'=>count($rows)===$pageSize?$pid:null]);
    }
    $present=$missing=[];
    foreach ($rows as $person) {
        $pid=(int)$person['caid'];
        $works=$credits[$pid] ?? [];
        if (!$works) continue;
        $name=$person['fullname'];
        $year=(int)$person['birthyear'];
        $filename=$name.($year>0?' '.$year:'').'.jpg';
        $ref=hash('sha256',$kind.'|'.$pid.'|'.$filename);
        if (photoHasPortrait($person,$works,$names,$dir,$subs,$found)) {
            if ($op==='replace' || ($op==='list' && $q!=='' && empty($photoInput['bulk']))) {
                $path=rawurldecode($found);
                $digest=@hash_file('sha256',$path);
                if (!$digest) photoError('verify');
                $revision=hash('sha256',$ref.'|'.$path.'|'.$digest);
                if ($op==='replace') {
                    if (!hash_equals($revision,$photoInput['ref'] ?? '')) photoError('changed');
                    return replacePortrait($person,$names,$dir,$path,$digest);
                }
                $present[]=['name'=>$name,'person'=>$pid,'path'=>$path,'url'=>$found,'ref'=>$revision,
                    'filename'=>$filename,'titles'=>array_slice(array_unique(array_column($works,'title')),0,4)];
            }
            continue;
        }
        if ($op==='replace') photoError('changed');
        $missing[]=['person'=>$pid,'name'=>$name,'year'=>$year,'total'=>(int)$person['total'],'ref'=>$ref,
            'filename'=>$filename,'titles'=>array_slice(array_values(array_unique(array_column($works,'title'))),0,4)];
    }
    if ($op==='list') photoReply(['present'=>$present,'total'=>$total,'scanned'=>count($rows),'bulk'=>defined('PHPDVD_TMDB_BULK') && PHPDVD_TMDB_BULK===true,'items'=>$missing,'after'=>count($rows)===60?$pid:null]);
    if (!$missing || !hash_equals($ref,$photoInput['ref'] ?? '')) photoError('changed');
    if ($op==='search') {
        if ($q==='') catalogueReject(400);
        $results=photoApi('search/person',['query'=>$q,'language'=>$langCode,'include_adult'=>'false']);
        $items=[];
        foreach ($results['results'] ?? [] as $r) {
            if (empty($r['id']) || empty($r['name'])) continue;
            $known=[];
            foreach ($r['known_for'] ?? [] as $work) $known[]=$work['title'] ?? $work['name'] ?? '';
            $items[]=['id'=>(int)$r['id'],'name'=>$r['name'],'original'=>$r['original_name'] ?? '','image'=>photoPath($r['profile_path'] ?? null)?$r['profile_path']:'','known'=>$known];
        }
        photoReply(['items'=>$items]);
    }
    // Import can recreate caid. Confirm continuity using an owned profile as well.
    $auto=$op==='auto';
    if ($auto && (!defined('PHPDVD_TMDB_BULK') || PHPDVD_TMDB_BULK!==true)) catalogueReject(403);
    $links=$table_prefix.'dvd_tmdb_links';
    $key=hash('sha256',json_encode([$kind,$name,$year]));
    $profiles=array_values(array_unique(array_column($works,'id')));
    if (in_array($op,['rolePreview','roleSave','roleIgnore'],true)) {
        if (!defined('PHPDVD_TMDB_BULK') || PHPDVD_TMDB_BULK!==true) catalogueReject(403);
        $queue=photoQueue();
        $row=libraryRows("SELECT profile,hint FROM $queue WHERE ref='$ref' AND reason='role'")[0] ?? null;
        $candidate=(int)($photoInput['candidate'] ?? 0);
        if (!$row || !in_array($row['profile'],$profiles,true)
            || (photoSuggestion($row['hint'])['suggestion'] ?? null)!==$candidate) photoError('changed');
        if ($op==='roleIgnore') {
            $hint=$db->sql_escape($row['hint']);
            if (!$db->sql_query("DELETE FROM $queue WHERE ref='$ref' AND reason='role' AND hint='$hint'")) photoError('storage');
            photoReply(['ignored'=>true]);
        }
        if ($op==='roleSave') $op='save';
    }
    if ($op==='rolePreview' || $op==='spellings') {
        $candidate=(int)($photoInput['candidate'] ?? 0);
        if ($candidate<1) catalogueReject(400);
        $info=photoApi("person/$candidate",['language'=>'en-US']);
        if ((int)($info['id'] ?? 0)!==$candidate) photoError('changed');
        if ($op==='rolePreview' && !photoPath($info['profile_path'] ?? null)) photoError('missingImage');
        if ($op==='spellings' && ($info['profile_path'] ?? '')!==($photoInput['image'] ?? '')) photoError('changed');
        photoReply(['name'=>$info['name'] ?? '', 'image'=>$info['profile_path'] ?? '',
            'year'=>(int)substr($info['birthday'] ?? '',0,4),
            'aliases'=>array_values(array_unique(array_filter($info['also_known_as'] ?? [],'is_string')))]);
    }
    $deep=defined('DVD_PHOTO_DEEP');
    if ($deep && !in_array($photoInput['profile'],$profiles,true)) photoError('changed');
    $remembered=false;
    if ($auto || in_array($op,['save','linkPerson'],true)) photoLinkTable();
    $candidate=(int)($photoInput['candidate'] ?? 0);
    if ($op==='upload') {
        $file=$_FILES['portrait'] ?? [];
        if (($file['error'] ?? null)!==UPLOAD_ERR_OK || $file['size']>2097152
            || !is_uploaded_file($file['tmp_name'])) photoError('image');
    } elseif ($auto && isset($photoInput['ticket'])) {
        $image=$photoInput['image'] ?? '';
        $film=$photoInput['film'] ?? '';
        if (!photoPath($image) || !in_array($film,$profiles,true)
            || !hash_equals(photoTicket($ref,$film,$candidate,$image),$photoInput['ticket'])) photoError('changed');
        if ($year) {
            $info=portraitTimed('metadata',fn()=>photoApi('person/'.$candidate,['language'=>$langCode]));
            $born=(int)substr($info['birthday'] ?? '',0,4);
            if ((int)$info['id']!==$candidate || ($born && $year!==$born)) photoError('birth');
        }
        $old=portraitTimed('sql',fn()=>libraryRows("SELECT tmdb_id FROM $links WHERE person_key='$key'"))[0] ?? null;
        if ($old && (int)$old['tmdb_id']!==$candidate) photoError('review');
    } else {
        $candidates=[];
        $normalize=static fn($v)=>photoTitle(str_replace('-', ' ', $v));
        $reverse=trim($person['lastname'].' '.$person['firstname'].' '.$person['middlename']);
        $variants=array_filter(array_map($normalize,[$name,$reverse]));
        if ($deep) {
            $normalize=static fn($v)=>str_replace(' ','',photoLooseTitle($v));
            $localNames=[$name,$reverse,...array_column($works,'creditedas')];
            foreach ($localNames as $value) {
                $parts=preg_split('/\s+/u',trim((string)$value));
                if (count($parts)===2) $localNames[]=implode(' ',array_reverse($parts));
            }
            $variants=array_filter(array_map($normalize,$localNames));
        }
        if ($auto) {
            $old=libraryRows("SELECT tmdb_id,profiles FROM $links WHERE person_key='$key'")[0] ?? null;
            if ($old) {
                if (!array_intersect($profiles,json_decode($old['profiles'],true) ?: [])) photoError('review');
                $candidate=(int)$old['tmdb_id'];
                $remembered=true;
            } else {
                $found=photoApi('search/person',['query'=>$name,'language'=>$langCode,'include_adult'=>'false']);
                if (empty($found['results']) && $reverse!=='' && $reverse!==$name) {
                    $found=photoApi('search/person',['query'=>$reverse,'language'=>$langCode,'include_adult'=>'false']);
                }
                if ($deep && empty($found['results'])) {
                    $extra=array_unique(array_filter([$photoInput['hint'],...array_column($works,'creditedas'),photoLooseTitle($name)]));
                    foreach (array_slice(array_diff($extra,[$name,$reverse]),0,2) as $query) {
                        $found=photoApi('search/person',['query'=>$query,'language'=>$langCode,'include_adult'=>'false']);
                        if (!empty($found['results'])) break;
                    }
                }
                if (empty($found['results'])) photoError('none');
                $results=$found['results'];
                if (count($results)!==($found['total_results'] ?? 0)) photoError('multiple');
                // No download is possible. Do not fetch full filmographies or
                // mark an unconfirmed namesake as a verified missing portrait.
                if ($deep && !array_filter($results,static fn($hit)=>photoPath($hit['profile_path'] ?? null)))
                    photoError('noCandidatePhoto');
                foreach ($results as $hit) {
                    if (count($results)>3 && !in_array($normalize($hit['name'] ?? ''),$variants,true)) continue;
                    $candidates[]=(int)$hit['id'];
                }
                // Keep per-request work bounded on shared hosting.
                if (!$candidates || count($candidates)>3) photoError('multiple');
                if (!$deep && count($results)===1 && !photoPath($results[0]['profile_path'] ?? null)) photoError('none');
            }
        }
        $titleKey=$deep?'photoLooseTitle':'photoTitle';
        $params=['language'=>$langCode];
        $local=[];
        if ($op==='inspect' || ($auto && !$remembered)) {
            $params['append_to_response']='combined_credits';
            foreach ($works as $work) {
                foreach ([$work['title'],$work['originaltitle']] as $title) {
                    if ($titleKey($title)!=='') $local[$titleKey($title)][]=$work;
                }
            }
        }
        $selected=null;
        $reason='credits';
        foreach (array_unique($candidates ?: [$candidate]) as $cid) {
            if ($cid<1) catalogueReject(400);
            $info=photoApi('person/'.$cid,$params);
            if ((int)$info['id']!==$cid) photoError('changed');
            $birthday=substr($info['birthday'] ?? '',0,4);
            if (($auto || $op==='linkPerson' || $photoInput['op']==='roleSave') && $year && (int)$birthday && $year!==(int)$birthday) {
                $reason='birth';
                continue;
            }
            if ($auto && !$remembered) {
                $aliases=array_merge([$info['name']],$info['also_known_as'] ?? []);
                if (!array_intersect($variants,array_map($normalize,$aliases))) {
                    $reason='spelling';
                    continue;
                }
            }
            if ($local || $op==='inspect') {
                $matches=[];
                $creditsByRole=$info['combined_credits'] ?? [];
                $filmography=$auto ? ($creditsByRole[$kind] ?? []) : array_merge($creditsByRole['cast'] ?? [],$creditsByRole['crew'] ?? []);
                foreach ($filmography as $credit) {
                    $release=(int)substr($credit['release_date'] ?? $credit['first_air_date'] ?? '',0,4);
                    foreach (['title','original_title','name','original_name'] as $field) {
                        foreach ($local[$titleKey($credit[$field] ?? '')] ?? [] as $work) {
                            if (!$auto && (!$release || !$work['productionyear'] || $release===(int)$work['productionyear'])) {
                                $matches[$work['id']]=$work['title'];
                            } elseif ($auto && $release && $release===(int)$work['productionyear'] && !empty($credit['id'])) {
                                $matches[$work['id']]=$work['title'];
                                break 3;
                            }
                        }
                    }
                }
                if (!$auto) {
                    if (($info['profile_path'] ?? '')!==($photoInput['image'] ?? '')) photoError('changed');
                    $review=['year'=>$birthday,'matches'=>array_values($matches)];
                    if (empty($info['profile_path'])) $review['ticket']=photoTicket($ref,'linkPerson',$cid,'');
                    photoReply($review);
                }
                if (!$matches) continue;
            } elseif ($auto && !$remembered) photoError('credits');
            // Count compatible namesakes even if one of them has no portrait.
            if ($selected!==null) photoError('multiple');
            $selected=$cid;
            $image=$info['profile_path'] ?? null;
        }
        if ($selected===null) photoError(count($candidates)>1?'credits':$reason);
        $candidate=$selected;
        if ($auto && !photoPath($image)) photoError($deep?'missingImage':'none');
        if ($op==='linkPerson') {
            if ($image!==null || !hash_equals(photoTicket($ref,'linkPerson',$candidate,''),$photoInput['ticket'] ?? '')) photoError('changed');
            $escaped=$db->sql_escape($name);
            if (libraryRows("SELECT caid FROM $names WHERE fullname='$escaped' AND caid<>$id
                AND (birthyear=$year OR birthyear=0 OR birthyear IS NULL OR $year=0) LIMIT 1")) photoError('ambiguous');
            $encoded=bin2hex(json_encode(array_slice($profiles,0,50)));
            if (!$db->sql_query("INSERT INTO $links (person_key,tmdb_id,profiles) VALUES ('$key',$candidate,0x$encoded)
                ON DUPLICATE KEY UPDATE tmdb_id=$candidate,profiles=0x$encoded")) photoError('storage');
            if (defined('PHPDVD_TMDB_BULK') && PHPDVD_TMDB_BULK===true) photoQueueResolve($ref);
            return ['linked'=>true];
        }
        if (!photoPath($image) || (!$auto && $image!==($photoInput['image'] ?? ''))) photoError('changed');
    }
    if (preg_match('~[\x00-\x1f/\\\\:*?"<>|]~u',$filename) || str_starts_with($filename,'.') || strlen($filename)>250) photoError('filename');
    $isolated=false;
    if ($batchPeople!==null) {
        if ($person['ambiguous']) photoError('ambiguous');
    } else {
        $escaped=$db->sql_escape($name);
        $collision=portraitTimed('sql',fn()=>libraryRows("SELECT caid FROM $names WHERE fullname='$escaped' AND caid<>$id
            AND (birthyear=$year OR birthyear=0 OR birthyear IS NULL OR $year=0) LIMIT 1"));
        if ($collision && $auto) photoError('ambiguous');
        if (!$auto && ($collision || isset($photoInput['batch']))) {
            $matches=libraryRows("SELECT DISTINCT c.caid,c.fullname,c.birthyear,d.id,d.title,d.productionyear
                FROM $names c JOIN $table a ON a.caid=c.caid JOIN $DVD_TABLE d ON d.id=a.id
                WHERE c.fullname='$escaped' AND d.collectiontype='owned' ORDER BY c.caid,d.id");
            $options=[];
            foreach ($matches as $match) {
                $pid=(int)$match['caid'];
                $birth=(int)$match['birthyear'];
                $label=$match['fullname'];
                $profileFile=$label.($birth?' '.$birth:'').'.jpg';
                $options[$pid]??=['person'=>$pid,'name'=>$label,'year'=>$birth,
                    'ref'=>hash('sha256',$kind.'|'.$pid.'|'.$profileFile),'titles'=>[]];
                $options[$pid]['titles'][]=$match['title'].' ('.$match['productionyear'].') · '.$match['id'];
            }
            foreach ($options as &$option) $option['signature']=hash('sha256',json_encode($option));
            unset($option);
            if (!isset($photoInput['batch'])) return ['namesakes'=>array_values($options)];
            if (!isset($options[$id]) || !hash_equals($options[$id]['signature'],$photoInput['batch'])) photoError('changed');
            $anchor=portraitAnchor($person,$names);
            if (!$anchor) photoError('changed');
            $dir.=portraitIdentityFolder($person,$names);
            $filename=$anchor;
            $isolated=true;
        }
    }
    if (!is_dir($dir) && !@mkdir($dir,0755,true) && !is_dir($dir)) photoError('write');
    $real=realpath($dir);
    if (!$real || !str_starts_with($real,dirname(__DIR__).DIRECTORY_SEPARATOR) || !is_writable($dir)) photoError('write');
    if ($op==='upload') {
        $bytes=@file_get_contents($file['tmp_name']);
        if (!$bytes) photoError('image');
        photoWrite($dir.$filename,$bytes);
        if (defined('PHPDVD_TMDB_BULK') && PHPDVD_TMDB_BULK===true) photoQueueResolve($ref);
        return ['saved'=>$filename,'path'=>$dir.$filename];
    }
    $width=defined('PHPDVD_TMDB_SIZE') ? PHPDVD_TMDB_SIZE : 'w185';
    if (!in_array($width,['w45','w185','h632'],true)) photoError('size');
    $bytes=portraitTimed('image',fn()=>photoFetch($width.$image,[],true));
    portraitTimed('write',fn()=>photoWrite($dir.$filename,$bytes));
    if ($isolated) {
        // Never set the shared TMDB mapping for a single namesake.
        if (defined('PHPDVD_TMDB_BULK') && PHPDVD_TMDB_BULK===true) photoQueueResolve($ref);
        return ['saved'=>$filename,'path'=>$dir.$filename];
    }
    $encoded=bin2hex(json_encode(array_slice($profiles,0,50)));
    $stored=portraitTimed('sql',fn()=>$db->sql_query("INSERT INTO $links (person_key,tmdb_id,profiles) VALUES ('$key',$candidate,0x$encoded)
        ON DUPLICATE KEY UPDATE tmdb_id=$candidate,profiles=0x$encoded"));
    if (defined('PHPDVD_TMDB_BULK') && PHPDVD_TMDB_BULK===true) photoQueueResolve($ref);
    return ['saved'=>$filename,'path'=>$dir.$filename,'linked'=>(bool)$stored];
}

// Only replace the per-person override. Never overwrite shared or imported files.
function replacePortrait($person,$names,$dir,$current,$digest) {
    $file=$_FILES['portrait'] ?? [];
    if (($file['error'] ?? null)!==UPLOAD_ERR_OK || $file['size']>2097152
        || !is_uploaded_file($file['tmp_name'])) photoError('image');
    $anchor=portraitAnchor($person,$names);
    if (!$anchor) photoError('changed');
    $folder=$dir.portraitIdentityFolder($person,$names);
    if (!is_dir($folder) && !@mkdir($folder,0755,true) && !is_dir($folder)) photoError('write');
    $real=realpath($folder);
    if (!$real || !str_starts_with($real,dirname(__DIR__).DIRECTORY_SEPARATOR)) photoError('write');
    $target=$folder.$anchor;
    $temporary=$folder.bin2hex(random_bytes(16)).'.jpg';
    $bytes=@file_get_contents($file['tmp_name']);
    if (!$bytes) photoError('image');
    photoWrite($temporary,$bytes);
    $lock=@fopen($folder.'.portrait.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) { @unlink($temporary); photoError('write'); }
    clearstatcache();
    $stale=@hash_file('sha256',$current)!==$digest ||
        (file_exists($target) && realpath($target)!==realpath($current));
    $ok=!$stale && @rename($temporary,$target);
    fclose($lock);
    if (!$ok) { @unlink($temporary); photoError($stale?'changed':'write'); }
    return ['saved'=>$anchor,'path'=>$target];
}
