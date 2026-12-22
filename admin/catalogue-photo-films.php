<?php
if (!defined('DVD_CATALOGUE_UPDATE') || !isset($photoInput)) exit;
if (!defined('PHPDVD_TMDB_BULK') || PHPDVD_TMDB_BULK!==true) catalogueReject(403);

// Parse only edition suffixes. The original strings still identify saved links.
function filmTvTitle(string $title): array {
    static $numbers=[];
    if (!$numbers) {
        foreach ([
            'one two three four five six seven eight nine ten eleven twelve thirteen fourteen fifteen sixteen seventeen eighteen nineteen twenty',
            'first second third fourth fifth sixth seventh eighth ninth tenth eleventh twelfth thirteenth fourteenth fifteenth sixteenth seventeenth eighteenth nineteenth twentieth',
            'uno due tre quattro cinque sei sette otto nove dieci undici dodici tredici quattordici quindici sedici diciassette diciotto diciannove venti',
            'prima seconda terza quarta quinta sesta settima ottava nona decima undicesima dodicesima tredicesima quattordicesima quindicesima sedicesima diciassettesima diciottesima diciannovesima ventesima'
        ] as $words) {
            foreach (explode(' ',$words) as $index=>$word) $numbers[$word]=$index+1;
        }
    }
    $number=static fn($word)=>preg_match('/^0*[1-9][0-9]{0,2}$/D',$word)?(int)$word:($numbers[strtolower($word)] ?? null);
    $sep='[\s:–—-]+';
    $base=$title;
    if (preg_match('/^(.+?)'.$sep.'disc[o]?\s+([a-z0-9]+)$/iuD',$base,$m) && $number($m[2])) {
        if (preg_match('/\b(?:shorts?|short films|bonus|concert|concerto|live|tour|collection|raccolta|comiche)\b/iu',$m[1]))
            return [$title,null,false];
        $base=trim($m[1]);
    }
    if (preg_match('/^(.+?)'.$sep.'(?:la serie completa|the complete series)$/iuD',$base,$m))
        return [trim($m[1]),null,true];

    // These labels are removable only after a numbered season is confirmed.
    $stem=preg_replace('/'.$sep.'(?:the final season|(?:prima|seconda) parte|ep\.\s*\d+\s*-\s*\d+)$/iuD','',$base);
    $season=null;
    $label='(?:stagione|season|series|serie)';
    while (preg_match('/^(.+?)'.$sep.'(?:(?:the |la )?(?:complete )?(?:'.$label.'\s*([a-z0-9]+)|([a-z0-9]+)\s+'.$label.')(?: completa)?|s\s*(\d+))$/iuD',$stem,$m)) {
        $n=$number(end($m));
        if (!$n) break;
        if ($season!==null && $season!==$n) return [$title,null,false];
        $season=$n;
        $stem=trim($m[1]);
    }
    return $season===null?[$base,null,false]:[$stem,$season,true];
}
function filmHasTwoCredits($evidence,$credits) {
    $matched=$seenNames=[];
    foreach ($evidence as $group=>$locals) foreach ($credits[$group] as $r) {
        if (empty($r['id']) || isset($matched[$r['id']])) continue;
        $names=array_filter([filmName($r['name']),filmName($r['original_name'] ?? '')]);
        if (array_intersect($names,$seenNames)) continue;
        foreach ($locals as $variants) {
            if (!array_intersect($variants,$names) || array_intersect($variants,$seenNames)) continue;
            $matched[$r['id']]=true;
            $seenNames=array_merge($seenNames,$variants,$names);
            break;
        }
    }
    return count($matched)>=2;
}
function filmName($value) {
    $value=photoTitle((string)$value);
    if (class_exists('Normalizer')) $value=Normalizer::normalize($value);
    return preg_replace('/[\s\p{Pd}·.]+/u','',$value);
}
function filmNames($person) {
    $names=[$person['fullname'],...$person['aliases']];
    if ($person['firstname'] && $person['lastname']) {
        $names[]=$person['lastname'].$person['firstname'].$person['middlename'];
        $names[]=$person['firstname'].$person['middlename'].$person['lastname'];
    }
    foreach ($names as $value) {
        $parts=preg_split('/[\s\p{Z}]+/u',trim((string)$value));
        if (count($parts)===2) $names[]=$parts[1].$parts[0];
    }
    return array_filter(array_map('filmName',$names));
}
// Cache only fields needed by matching. Never cache HTTP failures, images or credentials.
function filmLookup($path,$params) {
    global $table_prefix,$db,$photoInput,$cacheHits,$remoteCalls;
    static $ready=null;
    $table=$table_prefix.'dvd_tmdb_cache';
    if ($ready===null) {
        $ready=(bool)$db->sql_query("CREATE TABLE IF NOT EXISTS $table (
            lookup_key CHAR(64) PRIMARY KEY, expires BIGINT UNSIGNED NOT NULL,
            payload MEDIUMBLOB NOT NULL, INDEX (expires)) ENGINE=InnoDB");
    }
    // Old person cache entries omitted the localized primary name.
    $key=hash('sha256',json_encode([$path,$params]).(str_starts_with($path,'person/')?'|names3':''));
    $now=time();
    if ($ready && ($photoInput['bulk'] ?? '')==='1') {
        $row=libraryRows("SELECT payload FROM $table WHERE lookup_key='$key' AND expires>$now")[0] ?? null;
        if ($row && is_array($value=json_decode($row['payload'],true))) {
            ++$cacheHits;
            return $value;
        }
    }
    ++$remoteCalls;
    $value=photoApi($path,$params);
    if ($path==='search/movie' || $path==='search/tv') {
        if (!isset($value['results'])) photoError('service');
        $value=array_intersect_key($value,array_flip(['results','total_pages']));
        $lists=['results'];
    } elseif (preg_match('~^tv/[1-9][0-9]*$~D',$path)) {
        if ($path!=='tv/'.($value['id'] ?? '') || !isset($value['seasons'])) photoError('service');
        $value=['seasons'=>$value['seasons']];
        $lists=['seasons'];
    } elseif (str_starts_with($path,'tv/')) {
        if (!isset($value['cast'],$value['crew']) || !preg_match('~^tv/[1-9][0-9]*(?:/season/[0-9]+)?/aggregate_credits$~D',$path)) photoError('service');
        // Season responses identify the season, not its parent series.
        $lists=['cast','crew'];
        foreach ($lists as $list) {
            $rows=[];
            $field=$list==='cast'?'character':'job';
            foreach ($value[$list] as $entry) {
                $parts=$entry[$list==='cast'?'roles':'jobs'] ?? [];
                foreach ($parts ?: [[]] as $part) $rows[]=[$field=>$part[$field] ?? '']+$entry;
            }
            $value[$list]=$rows;
        }
    } elseif (str_starts_with($path,'movie/')) {
        if (!isset($value['cast'],$value['crew']) || $path!=='movie/'.($value['id'] ?? '').'/credits') photoError('service');
        $lists=['cast','crew'];
    } else {
        if ($path!=='person/'.($value['id'] ?? '')) photoError('service');
        $value=array_intersect_key($value,array_flip(['id','name','also_known_as','birthday','profile_path']));
        $lists=[];
    }
    $keep=array_flip(['id','title','original_title','release_date','first_air_date','season_number','air_date','name','original_name','profile_path','character','job']);
    foreach ($lists as $list) {
        foreach ($value[$list] as $i=>$entry) $value[$list][$i]=array_intersect_key($entry,$keep);
    }
    $bytes=json_encode($value,JSON_UNESCAPED_UNICODE);
    if ($ready && $bytes && strlen($bytes)<400000) {
        $expires=$now+86400;
        $hex=bin2hex($bytes);
        $db->sql_query("REPLACE INTO $table (lookup_key,expires,payload) VALUES ('$key',$expires,0x$hex)");
        if (random_int(1,32)===1) $db->sql_query("DELETE FROM $table WHERE expires<=$now LIMIT 128");
    }
    return $value;
}
function filmResult($people,$unmatched=false) {
    global $cacheHits,$remoteCalls,$profile;
    photoQueueSave($profile,$people,$unmatched);
    foreach ($people as &$entry) unset($entry['parts'],$entry['variants']);
    photoReply(['items'=>$people,'unmatched'=>$unmatched,'hits'=>$cacheHits,'requests'=>$remoteCalls]);
}
$cacheHits=$remoteCalls=0;
$fields="id,title,originaltitle,productionyear";
$where="collectiontype='owned'";
function photoExclusions() {
    global $db,$table_prefix;
    $table=$table_prefix.'dvd_tmdb_ignored';
    if (!$db->sql_query("CREATE TABLE IF NOT EXISTS $table (profile_key CHAR(64) PRIMARY KEY) ENGINE=InnoDB"))
        photoError('storage');
    return $table;
}
if (in_array($op,['films','deepFilms','ignoredMovies'],true)) {
    $excluded=photoExclusions();
    $ignored=array_fill_keys(array_column(libraryRows("SELECT profile_key FROM $excluded"),'profile_key'),true);
    $boxes=array_fill_keys(array_column(libraryRows("SELECT DISTINCT b.id FROM $DVD_BOXSET_TABLE b
        JOIN $DVD_TABLE d ON d.id=b.child WHERE d.collectiontype='owned' AND b.child<>b.id"),'id'),true);
    $search=$op==='films'?trim($photoInput['q'] ?? ''):'';
    if ($search!=='') {
        $needle='_utf8mb4 0x'.bin2hex($search);
        $where.=" AND (LOCATE($needle,title)>0 OR LOCATE($needle,originaltitle)>0)";
    }
    // Prefetch may remove identified films before downloads finish. On resume
    // the browser intersects the saved pending keys with current owned profiles.
    if ($op==='deepFilms' && ($photoInput['resume'] ?? '')!=='1') {
        $queue=photoQueue();
        $where.=" AND BINARY id IN (SELECT BINARY profile FROM $queue WHERE kind='film')";
    }
    // Compare imported values, not person IDs which may change on reimport.
    // Order-independent sums preserve duplicate credits without GROUP_CONCAT limits.
    $snapshot=$op==='films' && $search==='' && ($photoInput['bulk'] ?? '')==='1';
    $credits=[];
    if ($snapshot) {
        $fields.=',lastedited';
        foreach ([[$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,'role'],
                  [$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE,'creditsubtype']] as $i=>[$table,$names,$part]) {
            $sql="SELECT a.id,COUNT(*) AS total,SUM(CRC32(JSON_ARRAY(c.fullname,c.firstname,
                c.middlename,c.lastname,c.birthyear,a.creditedas,a.$part))) AS digest
                FROM $table a JOIN $names c ON c.caid=a.caid
                JOIN $DVD_TABLE d ON d.id=a.id WHERE d.collectiontype='owned' GROUP BY a.id";
            foreach (libraryRows($sql) as $row)
                $credits[$row['id']][$i]=[$row['total'],$row['digest']];
        }
    }
    $items=$skipped=[];
    foreach (libraryRows("SELECT $fields FROM $DVD_TABLE WHERE $where ORDER BY id") as $item) {
        $key=hash('sha256',$item['id']);
        $item['ignored']=isset($ignored[$key]);
        $item['container']=isset($boxes[$item['id']]);
        if ($op==='ignoredMovies') {
            if (!$item['ignored']) continue;
        } elseif ($search==='' && ($item['ignored'] || $item['container'])) {
            $skipped[$key]=$item['ignored']?'manual':'box';
            continue;
        }
        if ($snapshot) {
            $item['stamp']=hash('sha256',serialize([$item['id'],$item['title'],$item['originaltitle'],
                $item['productionyear'],$item['lastedited'],$credits[$item['id']] ?? []]));
            unset($item['lastedited']);
        }
        if ($op==='deepFilms') $item['resumeKey']=$key;
        $items[]=$item;
    }
    photoReply(['items'=>$items,'excluded'=>$skipped,'version'=>hash('sha256',json_encode($items))]);
}
// Fast positive check for files written by this manager. Uncertain cases
// always fall through to the complete alias and profile-specific lookup.
if ($op==='inventory') {
    $ids=json_decode($photoInput['batch'] ?? '',true,3);
    if (!is_array($ids) || !array_is_list($ids) || !$ids || count($ids)>32) catalogueReject(400);
    $quoted=$missing=[];
    foreach ($ids as $id) {
        if (!is_string($id) || !preg_match('/^[a-zA-Z0-9._-]+$/D',$id)) catalogueReject(400);
        $quoted[]="'".$db->sql_escape($id)."'";
        $missing[$id]=[];
    }
    $in=implode(',',$quoted);
    foreach (['cast'=>[$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,$headcast],
              'crew'=>[$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE,$headcrew]] as $group=>$config) {
        [$table,$names,$directory]=$config;
        $dir=rtrim(str_replace('\\','/',$directory),'/').'/';
        $seen=[];
        $rows=libraryRows("SELECT DISTINCT a.id,c.caid,c.fullname,c.birthyear FROM $table a
            JOIN $names c ON c.caid=a.caid JOIN $DVD_TABLE d ON d.id=a.id
            WHERE a.id IN ($in) AND d.collectiontype='owned' AND c.caid>0 AND c.fullname<>''");
        foreach ($rows as $row) {
            $pid=(int)$row['caid'];
            if (!isset($seen[$pid])) {
                $year=(int)$row['birthyear'];
                $file=$row['fullname'].($year>0?' '.$year:'').'.jpg';
                $valid=strpbrk($file,"/\\:\0")===false && !str_starts_with($file,'.');
                $seen[$pid]=$valid && is_file($dir.$file) && is_readable($dir.$file)
                    ? '' : hash('sha256',$group.'|'.$pid.'|'.$file);
            }
            if ($seen[$pid]!=='') $missing[$row['id']][]=$seen[$pid];
        }
    }
    $items=[];
    // A different film may resolve an uncertain identity, so scope misses to this profile.
    $queue=photoQueue();
    $skip=[];
    foreach (libraryRows("SELECT profile,ref FROM $queue WHERE profile IN ($in)
        AND reason='noPhoto' AND retry_at>UNIX_TIMESTAMP()") as $row)
        $skip[$row['profile']][]=$row['ref'];
    foreach ($ids as $id) $items[]=array_values(array_diff($missing[$id],$skip[$id] ?? []));
    photoReply(['items'=>$items]);
}
$profile=$photoInput['film'] ?? '';
if (!preg_match('/^[a-zA-Z0-9._-]+$/D',$profile) || str_contains($profile,'..')) catalogueReject(400);
$fid=$db->sql_escape($profile);
$film=libraryRows("SELECT $fields FROM $DVD_TABLE WHERE $where AND id='$fid'")[0] ?? null;
if (!$film) photoError('changed');
if ($op==='ignoreMovie' || $op==='restoreMovie') {
    $excluded=photoExclusions();
    $key=hash('sha256',$film['id']);
    $sql=$op==='ignoreMovie'?"INSERT IGNORE INTO $excluded (profile_key) VALUES ('$key')"
        :"DELETE FROM $excluded WHERE profile_key='$key'";
    if (!$db->sql_query($sql)) photoError('storage');
    photoReply(['ignored'=>$op==='ignoreMovie']);
}
$year=(int)$film['productionyear'];
$language=$locale==='it'?'it-IT':'en-US';
$movies=$table_prefix.'dvd_tmdb_movies';
if (!$db->sql_query("CREATE TABLE IF NOT EXISTS $movies (film_key CHAR(64) PRIMARY KEY, tmdb_id BIGINT UNSIGNED NOT NULL, media VARCHAR(16) NOT NULL DEFAULT 'movie') ENGINE=InnoDB")) photoError('storage');
$titles=array_unique(array_filter([trim((string)$film['originaltitle']),trim($film['title'])],'strlen'));
$key=hash('sha256',json_encode([$profile,$titles,$year]));
$readMatch=static fn()=>libraryRows("SELECT * FROM $movies WHERE film_key='$key'")[0] ?? [];
$match=$readMatch();
$movie=(int)($match['tmdb_id'] ?? 0);
$currentMedia=$match['media'] ?? 'movie';
if (!preg_match('~^(?:movie|tv(?:/[0-9]{1,4})?)$~D',$currentMedia)) photoError('storage');
if ($op==='previewMovie' || $op==='linkMovie') {
    $candidate=$photoInput['candidate'] ?? '';
    $media=$photoInput['media'] ?? 'movie';
    if (!preg_match('/^[1-9][0-9]{0,8}$/D',$candidate)
        || !preg_match('~^(?:movie|tv(?:/(?:0|[1-9][0-9]{0,3}))?)$~D',$media)) catalogueReject(400);
    $tv=$media!=='movie';
    $path=($tv?'tv/':'movie/').$candidate;
    $remoteFilm=photoApi($path,['language'=>$language]);
    $title=$remoteFilm[$tv?'name':'title'] ?? '';
    if ((string)($remoteFilm['id'] ?? '')!==$candidate || !$title) photoError('changed');
    $date=$remoteFilm[$tv?'first_air_date':'release_date'] ?? '';
    if (str_starts_with($media,'tv/')) {
        $number=substr($media,3);
        $season=photoApi("$path/season/$number",['language'=>$language]);
        if ((string)($season['season_number'] ?? '')!==$number) photoError('changed');
        $title.=' · '.($season['name'] ?? $number);
        $date=$season['air_date'] ?? '';
    }
    $preview=['id'=>$candidate,'media'=>$media,'title'=>$title,'original'=>$remoteFilm[$tv?'original_name':'original_title'] ?? '',
        'date'=>$date,'current'=>$movie,'currentMedia'=>$currentMedia];
    $ticket=hash_hmac('sha256',json_encode([$key,$preview]),PHPDVD_TMDB);
    if ($op==='previewMovie') photoReply($preview+['ticket'=>$ticket]);
    if (!hash_equals($ticket,$photoInput['ticket'] ?? '')) photoError('changed');
    // Upgrade legacy associations only on the first confirmed TV link.
    $typed=isset($match['media']) || $tv;
    if ($tv && !isset($match['media']) && !libraryRows("SHOW COLUMNS FROM $movies LIKE 'media'")) {
        if (!$db->sql_query("ALTER TABLE $movies ADD media VARCHAR(16) NOT NULL DEFAULT 'movie'")) photoError('storage');
    }
    $sql=$movie ? "UPDATE $movies SET tmdb_id=$candidate".($typed?",media='$media'":'')
        ." WHERE film_key='$key' AND tmdb_id=$movie".($typed?" AND media='$currentMedia'":'')
        : ($typed ? "INSERT IGNORE INTO $movies (film_key,tmdb_id,media) VALUES ('$key',$candidate,'$media')"
                  : "INSERT IGNORE INTO $movies (film_key,tmdb_id) VALUES ('$key',$candidate)");
    if (!$db->sql_query($sql)) photoError('storage');
    $saved=$readMatch();
    if ((int)($saved['tmdb_id'] ?? 0)!==(int)$candidate || ($saved['media'] ?? 'movie')!==$media) photoError('changed');
    photoQueueSave($profile,[]);
    photoReply(['linked'=>true]);
}
$pending=null;
if (isset($photoInput['batch'])) {
    $refs=json_decode($photoInput['batch'],true,3);
    if (!is_array($refs) || !array_is_list($refs) || !$refs || count($refs)>60) catalogueReject(400);
    foreach ($refs as $ref) if (!is_string($ref) || !preg_match('/^[a-f0-9]{64}$/D',$ref)) catalogueReject(400);
    $pending=array_fill_keys($refs,true);
}
$people=$evidence=[];
foreach (['cast'=>[$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,$headcast,$castsubs,'role'],
          'crew'=>[$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE,$headcrew,$crewsubs,'creditsubtype']] as $group=>$config) {
    [$table,$names,$directory,$subs,$part]=$config;
    $dir=rtrim(str_replace('\\','/',$directory),'/').'/';
    $rows=libraryRows("SELECT c.caid,c.fullname,c.firstname,c.middlename,c.lastname,c.birthyear,a.id,a.creditedas,a.$part AS part
        FROM $table a JOIN $names c ON c.caid=a.caid WHERE a.id='$fid' AND c.caid>0 AND c.fullname<>''");
    $byId=[];
    foreach ($rows as $row) $byId[$row['caid']][]=$row;
    foreach ($byId as $pid=>$works) {
        $p=$works[0];
        if (!$movie && $year) $evidence[$group][filmName($p['fullname'])]=filmNames($p+['aliases'=>array_column($works,'creditedas')]);
        $birth=(int)$p['birthyear'];
        $filename=$p['fullname'].($birth?' '.$birth:'').'.jpg';
        $ref=hash('sha256',$group.'|'.$pid.'|'.$filename);
        if ($pending!==null && !isset($pending[$ref])) continue;
        if (photoHasPortrait($p,$works,$names,$dir,$subs)) continue;
        $p['aliases']=array_column($works,'creditedas');
        $people[]=['kind'=>$group,'person'=>(int)$pid,'name'=>$p['fullname'],'year'=>$birth,'filename'=>$filename,
            'titles'=>[$film['title']],'ref'=>$ref,
            'variants'=>filmNames($p),'parts'=>array_filter(array_map('filmName',array_column($works,'part')))];
    }
}
if (!$people) filmResult([]);
// A season label on either title also disambiguates a bare original title.
$season=null;
$tvOnly=false;
$tvTitles=[];
foreach ($titles as $title) {
    [$base,$number,$explicit]=filmTvTitle($title);
    if (!$movie && $number!==null && $season!==null && $season!==$number) filmResult($people,true);
    $season=$number ?? $season;
    $tvOnly=$tvOnly || $explicit;
    $tvTitles[]=$base;
}
$ambiguous=false;
if (!$movie && $year && !$tvOnly) {
    foreach ($titles as $query) {
        $found=filmLookup('search/movie',['query'=>$query,'year'=>$year,'language'=>$language,'include_adult'=>'false']);
        if (($found['total_pages'] ?? 1)>1) { $ambiguous=true; break; }
        $hits=[];
        foreach ($found['results'] ?? [] as $hit) {
            if ((int)substr($hit['release_date'] ?? '',0,4)!==$year) continue;
            if (in_array(photoTitle($query),[photoTitle($hit['title'] ?? ''),photoTitle($hit['original_title'] ?? '')],true)) $hits[]=(int)$hit['id'];
        }
        if (count($hits)>1) { $ambiguous=true; break; }
        if ($hits) {
            $movie=$hits[0];
            if (!$db->sql_query("INSERT IGNORE INTO $movies (film_key,tmdb_id) VALUES ('$key',$movie)")) photoError('storage');
            break;
        }
    }
}
// Re-evaluate inferred TV matches against current credits. Only explicit TV
// links persist in the association table, including on legacy installations.
$tvCredits=null;
if (!$movie && !$ambiguous && $year>=1900 && count($evidence['cast'] ?? [])+count($evidence['crew'] ?? [])>=2) {
    $series=[];
    foreach (array_unique($tvTitles) as $query) {
        $params=['query'=>$query,'language'=>$language,'include_adult'=>'false'];
        if ($season===null) $params['first_air_date_year']=$year;
        $found=filmLookup('search/tv',$params);
        if (($found['total_pages'] ?? 1)>1) { $series=[]; break; }
        foreach ($found['results'] as $hit) {
            $id=(int)($hit['id'] ?? 0);
            if ($id<=0 || !in_array(photoTitle($query),[photoTitle($hit['name'] ?? ''),photoTitle($hit['original_name'] ?? '')],true)) continue;
            $start=(int)substr($hit['first_air_date'] ?? '',0,4);
            if ($season===null ? $start===$year : ($start>0 && $start<=$year)) $series[$id]=true;
        }
    }
    if (count($series)===1) {
        $id=array_key_first($series);
        $path="tv/$id";
        if ($season!==null) {
            $show=filmLookup($path,['language'=>$language]);
            $dates=array_column($show['seasons'],'air_date','season_number');
            if ((int)substr($dates[$season] ?? '',0,4)!==$year) filmResult($people,true);
            $path.="/season/$season";
        }
        $candidateCredits=filmLookup("$path/aggregate_credits",['language'=>$language]);
        if (($season!==null || (int)($candidateCredits['id'] ?? 0)===$id) && filmHasTwoCredits($evidence,$candidateCredits)) {
            $movie=$id;
            $currentMedia=$season===null?'tv':"tv/$season";
            $tvCredits=$candidateCredits;
        }
    }
}
if (!$movie && $tvOnly) filmResult($people,true);
// A nearby year or a punctuation-only match needs two independent credits.
if (!$movie && $year && $op==='deepFilm') {
    $keys=array_filter(array_map('photoLooseTitle',$titles),'strlen');
    $possible=$confirmed=[];
    foreach (array_unique(array_merge($titles,$keys)) as $query) {
        $found=filmLookup('search/movie',['query'=>$query,'language'=>'it-IT','include_adult'=>'false']);
        if (($found['total_pages'] ?? 1)>1) filmResult($people,true);
        foreach ($found['results'] as $hit) {
            if (abs((int)substr($hit['release_date'] ?? '',0,4)-$year)>1) continue;
            if (array_intersect($keys,[photoLooseTitle($hit['title'] ?? ''),photoLooseTitle($hit['original_title'] ?? '')]))
                $possible[(int)$hit['id']]=true;
        }
    }
    if (count($possible)>3) filmResult($people,true);
    foreach (array_keys($possible) as $candidate) {
        $credits=filmLookup("movie/$candidate/credits",['language'=>$language]);
        if (filmHasTwoCredits($evidence,$credits)) $confirmed[]=$candidate;
    }
    if (count($confirmed)===1) {
        $movie=$confirmed[0];
        if (!$db->sql_query("INSERT IGNORE INTO $movies (film_key,tmdb_id) VALUES ('$key',$movie)")) photoError('storage');
    }
}
if (!$movie) filmResult($people,true);
$creditPath=$currentMedia==='movie'?"movie/$movie/credits":"tv/$movie".(str_starts_with($currentMedia,'tv/')?'/season/'.substr($currentMedia,3):'').'/aggregate_credits';
$credits=$tvCredits ?? filmLookup($creditPath,['language'=>$language]);
if (!str_starts_with($currentMedia,'tv/') && (int)($credits['id'] ?? 0)!==$movie) photoError('changed');
$remote=[];
foreach (['cast','crew'] as $group) {
    foreach ($credits[$group] ?? [] as $r) {
        $id=(int)$r['id'];
        $remote[$group][$id]['data']=$r;
        $remote[$group][$id]['names']=array_filter([filmName($r['name']),filmName($r['original_name'] ?? '')]);
        $remote[$group][$id]['parts'][]=filmName($r[$group==='cast'?'character':'job'] ?? '');
    }
}
// Keep unattended requests short. An explicit single-title scan can check more aliases.
$aliasLimit=($photoInput['bulk'] ?? '')==='0'?20:3;
$aliasDeadline=microtime(true)+8;
$details=[];
$used=[];
// Read existing choices in one query and never substitute a namesake from the credits.
$links=photoLinkTable();
$keys=array_map(static fn($p)=>hash('sha256',json_encode([$p['kind'],$p['name'],$p['year']])),$people);
$in=implode("','",$keys);
$linked=array_column(libraryRows("SELECT person_key,tmdb_id,profiles FROM $links WHERE person_key IN ('$in')"),null,'person_key');
foreach ($people as $i=>$p) {
    if (isset($linked[$keys[$i]])) {
        $choice=$linked[$keys[$i]];
        if (!in_array($profile,json_decode($choice['profiles'],true) ?: [],true)) {
            $people[$i]['reason']='review';
            continue;
        }
        $id=(int)$choice['tmdb_id'];
        $info=filmLookup("person/$id",['language'=>'en-US']);
        $born=(int)substr($info['birthday'] ?? '',0,4);
        if ($born && $p['year'] && $born!==$p['year']) { $people[$i]['reason']='birth'; continue; }
        $image=$info['profile_path'] ?? null;
        if (!photoPath($image)) { $people[$i]['state']='noPhoto'; continue; }
        $people[$i]+=['candidate'=>$id,'image'=>$image,'ticket'=>photoTicket($p['ref'],$profile,$id,$image)];
        continue;
    }
    $group=$p['kind'];
    $exact=$roles=[];
    foreach ($remote[$group] ?? [] as $id=>$r) {
        if (array_intersect($p['variants'],$r['names'])) $exact[]=$id;
        if (array_intersect($p['parts'],$r['parts'])) $roles[]=$id;
    }
    if (count($exact)>1) { $people[$i]['reason']='multiple'; continue; }
    $id=$exact[0] ?? (count($roles)===1?$roles[0]:0);
    if (!$id) {
        $people[$i]['state']=count($roles)>1?'review':'unlisted';
        continue;
    }
    $r=$remote[$group][$id]['data'];
    if (!$exact) $people[$i]+=['hint'=>$r['name'],'reason'=>'role'];
    if (!photoPath($r['profile_path'] ?? null)) {
        if ($exact) $people[$i]['state']='noPhoto';
        continue;
    }
    if (!$exact) {
        $people[$i]['suggestion']=$id;
        if (!isset($details[$id])) {
            if (count($details)>=$aliasLimit || microtime(true)>=$aliasDeadline) continue;
            // English person details can supply a Latin spelling absent from localized credits.
            $details[$id]=filmLookup("person/$id",['language'=>'en-US']);
        }
        $info=$details[$id];
        if ((int)$info['id']!==$id) continue;
        $born=(int)substr($info['birthday'] ?? '',0,4);
        if ($born && $p['year'] && $born!==$p['year']) { $people[$i]['reason']='birth'; continue; }
        $aliases=[$info['name'] ?? '',...($info['also_known_as'] ?? [])];
        if (!array_intersect($p['variants'],array_map('filmName',$aliases))) continue;
    }
    $used[$group][$id][]=$i;
}
foreach ($used as $group=>$ids) foreach ($ids as $id=>$indices) {
    if (count($indices)!==1) continue;
    $i=$indices[0];
    $image=$remote[$group][$id]['data']['profile_path'];
    $people[$i]+=['candidate'=>$id,'image'=>$image,'ticket'=>photoTicket($people[$i]['ref'],$profile,$id,$image)];
}
filmResult($people);
