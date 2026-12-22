<?php
if (!defined('DVD_CATALOGUE_UPDATE') || !isset($photoInput)) exit;

// Prefix role hints with the candidate ID. Legacy plain hints remain searchable.
function photoSuggestion(string $hint): array {
    if (preg_match('~^tmdb:([1-9][0-9]{0,8}):(.*)$~suD',$hint,$parts))
        return ['suggestion'=>(int)$parts[1],'hint'=>$parts[2]];
    return ['hint'=>$hint];
}

// Never persist the signed download tickets, authentication or remote images.
function photoQueue() {
    global $table_prefix,$db;
    static $table;
    if (!isset($table)) {
        $table=$table_prefix.'dvd_tmdb_review';
        if (!$db->sql_query("CREATE TABLE IF NOT EXISTS $table (
            seq BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ref CHAR(64) NOT NULL UNIQUE,
            profile VARCHAR(32) NOT NULL, kind VARCHAR(8) NOT NULL, person INT NOT NULL,
            reason VARCHAR(24) NOT NULL, hint VARCHAR(255) NOT NULL, retry_at BIGINT UNSIGNED NOT NULL,
            INDEX (reason,seq), INDEX (profile)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) photoReply(['error'=>'storage'],422);
    }
    return $table;
}

function photoQueueSave($profile,$items,$movie=false) {
    global $db;
    $table=photoQueue();
    $fid=$db->sql_escape($profile);
    $rows=[];
    foreach ($items as $item) {
        if (isset($item['ticket'])) continue;
        $ref=$item['ref'];
        $kind=$item['kind'];
        if (!preg_match('/^[a-f0-9]{64}$/D',$ref) || !in_array($kind,['crew','cast'],true)) catalogueReject(400);
        $pid=(int)$item['person'];
        $reason=$movie?'movie':($item['reason'] ?? $item['state'] ?? 'review');
        $reason=$db->sql_escape($reason);
        $hint=$item['hint'] ?? '';
        if ($reason==='role' && !empty($item['suggestion'])) $hint='tmdb:'.(int)$item['suggestion'].':'.$hint;
        $hint=$db->sql_escape(mb_substr($hint,0,255));
        $retry=$reason==='noPhoto'?time()+90*86400:0;
        $rows[]="('$ref','$fid','$kind',$pid,'$reason','$hint',$retry)";
    }
    if ($movie) {
        $ref=hash('sha256','movie|'.$profile);
        $rows[]="('$ref','$fid','film',0,'movie','',0)";
    } elseif (!$db->sql_query("DELETE FROM $table WHERE profile='$fid' AND kind='film'")) photoReply(['error'=>'storage'],422);
    // The first field is the unique ref. Concurrent films can share credits
    // in different billing orders. Acquire their locks in the same order.
    sort($rows,SORT_STRING);
    foreach (array_chunk($rows,100) as $chunk) {
        $values=implode(',',$chunk);
        // Keep a useful suggestion if the next film has no matching credit.
        $statement="INSERT INTO $table (ref,profile,kind,person,reason,hint,retry_at) VALUES $values
            ON DUPLICATE KEY UPDATE profile=IF(VALUES(hint)='' AND hint<>'',profile,VALUES(profile)),
            hint=IF(VALUES(hint)='',hint,VALUES(hint)),
            reason=IF(retry_at>UNIX_TIMESTAMP(),reason,VALUES(reason)),
            retry_at=IF(retry_at>UNIX_TIMESTAMP(),retry_at,VALUES(retry_at))";
        // Retry only this standalone upsert after InnoDB rolled it back.
        for ($attempt=0;;$attempt++) {
            try {
                if (!$db->sql_query($statement)) photoReply(['error'=>'storage'],422);
                break;
            } catch (mysqli_sql_exception $error) {
                if ($error->getCode()!==1213 || $attempt>=2) throw $error;
                usleep(random_int(10000,30000)*($attempt+1));
            }
        }
    }
}

function photoQueueResolve($ref,$reason='') {
    global $db;
    $table=photoQueue();
    if (!preg_match('/^[a-f0-9]{64}$/D',$ref)) catalogueReject(400);
    $retry=time()+($reason==='noPhoto'?90:1)*86400;
    $sql=$reason===''?"DELETE FROM $table WHERE ref='$ref'":
        "UPDATE $table SET reason='".$db->sql_escape($reason)."',retry_at=$retry WHERE ref='$ref'";
    if (!$db->sql_query($sql)) photoReply(['error'=>'storage'],422);
}

function photoQueuePage($input) {
    global $DVD_TABLE,$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE,
        $headcast,$headcrew,$castsubs,$crewsubs,$db;
    $table=photoQueue();
    $after=max(0,(int)($input['after'] ?? 0));
    $filter="kind<>'film' AND seq>$after";
    if (($input['bulk'] ?? '')==='1') $filter.=" AND retry_at<=UNIX_TIMESTAMP() AND reason NOT IN ('ambiguous','filename','birth')";
    if (($input['kind'] ?? '')==='leads') {
        $filter.=" AND (kind='cast' OR EXISTS (SELECT 1 FROM $DVD_CREDITS_TABLE a
            JOIN $DVD_TABLE d ON d.id=a.id WHERE a.caid=$table.person AND d.collectiontype='owned'
            AND (a.creditsubtype='Director' OR a.credittype='Direction')))";
    }
    if (!empty($input['q'])) $filter.=" AND reason='".$db->sql_escape($input['q'])."'";
    $priority=($input['kind'] ?? '')==='priority' && ($input['bulk'] ?? '')==='1';
    if ($priority) {
        // Include people who never entered the film review queue. Only send IDs
        // until each small page has been checked against the local files.
        if (($input['batch'] ?? '')==='snapshot') {
            $parts=[];
            foreach (['cast'=>$DVD_ACTOR_TABLE,'crew'=>$DVD_CREDITS_TABLE] as $kind=>$credits) {
                $parts[]="SELECT CONCAT('$kind:',a.caid) AS token,COUNT(DISTINCT a.id) AS appearances
                    FROM $credits a JOIN $DVD_TABLE d ON d.id=a.id
                    WHERE d.collectiontype='owned' AND a.caid>0 GROUP BY a.caid HAVING COUNT(DISTINCT a.id)>=5";
            }
            $rows=libraryRows(implode(' UNION ALL ',$parts).' ORDER BY appearances DESC,token');
            photoReply(['queue'=>array_column($rows,'token')]);
        }
        $tokens=json_decode($input['batch'] ?? '',true,3);
        if (!is_array($tokens) || !array_is_list($tokens) || !$tokens || count($tokens)>60) catalogueReject(400);
        $page=[];
        foreach ($tokens as $token) {
            if (!is_string($token) || !preg_match('/^(cast|crew):([1-9][0-9]{0,9})$/D',$token,$m)) catalogueReject(400);
            $page[$token]=['kind'=>$m[1],'person'=>(int)$m[2]];
        }
    } else {
        // Freeze the eligible set for this run. Revalidate each page before sending names.
        if (($input['bulk'] ?? '')==='1' && isset($input['batch'])) {
            if ($input['batch']==='snapshot') {
                $minimum=max(1,(int)($input['min'] ?? 1));
                if ($minimum>1) {
                    $eligible=[];
                    foreach (['cast'=>$DVD_ACTOR_TABLE,'crew'=>$DVD_CREDITS_TABLE] as $kind=>$credits) {
                        $eligible[]="(kind='$kind' AND person IN (SELECT a.caid FROM $credits a
                            JOIN $DVD_TABLE d ON d.id=a.id WHERE d.collectiontype='owned'
                            GROUP BY a.caid HAVING COUNT(DISTINCT a.id)>=$minimum))";
                    }
                    $filter.=" AND (".implode(' OR ',$eligible).")";
                }
                $ids=libraryRows("SELECT seq FROM $table WHERE $filter ORDER BY seq");
                photoReply(['queue'=>array_column($ids,'seq')]);
            }
            $ids=json_decode($input['batch'],true,3);
            if (!is_array($ids) || !array_is_list($ids) || !$ids || count($ids)>60) catalogueReject(400);
            foreach ($ids as $seq) if ((!is_string($seq) && !is_int($seq)) || !preg_match('/^[1-9][0-9]{0,19}$/D',(string)$seq)) catalogueReject(400);
            $filter.=" AND seq IN (".implode(',',$ids).")";
        }
        $page=libraryRows("SELECT * FROM $table WHERE $filter ORDER BY seq LIMIT 60");
    }
    $items=$pending=[];
    foreach (['cast'=>[$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,$headcast,$castsubs],
              'crew'=>[$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE,$headcrew,$crewsubs]] as $kind=>$config) {
        [$credits,$names,$directory,$subs]=$config;
        $ids=[];
        foreach ($page as $r) if ($r['kind']===$kind) $ids[]=(int)$r['person'];
        if (!$ids) continue;
        $in=implode(',',$ids);
        $people=[];
        foreach (libraryRows("SELECT c.caid,c.fullname,c.firstname,c.middlename,c.lastname,c.birthyear,a.id,a.creditedas,d.title
            FROM $names c JOIN $credits a ON a.caid=c.caid JOIN $DVD_TABLE d ON d.id=a.id
            WHERE c.caid IN ($in) AND d.collectiontype='owned' ORDER BY a.id") as $row) $people[$row['caid']][]=$row;
        foreach ($page as $r) {
            if ($r['kind']!==$kind) continue;
            $pid=(int)$r['person'];
            $works=$people[$pid] ?? [];
            if (!$works || (!$priority && !in_array($r['profile'],array_column($works,'id'),true))) continue;
            $person=$works[0];
            $year=(int)$person['birthyear'];
            $filename=$person['fullname'].($year?' '.$year:'').'.jpg';
            $ref=hash('sha256',$kind.'|'.$pid.'|'.$filename);
            if ($priority) {
                if ($person['fullname']==='' || count(array_unique(array_column($works,'id')))<5) continue;
            } elseif (!hash_equals($r['ref'],$ref)) continue;
            if (photoHasPortrait($person,$works,$names,rtrim(str_replace('\\','/',$directory),'/').'/', $subs)) continue;
            if ($priority) {
                $fid=$db->sql_escape($works[0]['id']);
                $pending[$ref]="('$ref','$fid','$kind',$pid,'review','',0)";
                $items[$kind.':'.$pid]=['ref'=>$ref,'name'=>$person['fullname']];
                continue;
            }
            // Put the title that supplied the role first, even for prolific actors.
            $titles=array_column($works,'title');
            if ($r['reason']==='role') array_unshift($titles,$works[array_search($r['profile'],array_column($works,'id'),true)]['title']);
            $items[]=['kind'=>$kind,'ref'=>$ref,'person'=>$pid,'name'=>$person['fullname'],'year'=>$year,
                'filename'=>$filename,'titles'=>array_slice(array_unique($titles),0,4),
                'reason'=>$r['reason']]+photoSuggestion($r['hint']);
        }
    }
    if ($priority) {
        if (!$pending) photoReply(['items'=>[]]);
        // Never reset a previous review, manual suggestion or retry deadline.
        ksort($pending);
        if (!$db->sql_query("INSERT IGNORE INTO $table (ref,profile,kind,person,reason,hint,retry_at) VALUES ".implode(',',$pending)))
            photoReply(['error'=>'storage'],422);
        $refs=implode("','",array_keys($pending));
        $due=array_flip(array_column(libraryRows("SELECT ref FROM $table WHERE $filter AND ref IN ('$refs')"),'ref'));
        $ordered=[];
        foreach ($page as $token=>$row) {
            if (isset($items[$token],$due[$items[$token]['ref']])) $ordered[]=$items[$token];
        }
        photoReply(['items'=>$ordered]);
    }
    photoReply(['items'=>$items,'after'=>count($page)===60?(int)end($page)['seq']:null]);
}

function photoLooseTitle($s) {
    return trim(preg_replace('/[^\pL\pN]+/u',' ',photoTitle((string)$s)));
}
