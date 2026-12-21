<?php
if (!defined('IN_SCRIPT')) exit;

function libraryRows($query) {
    global $db;
    $result = $db->sql_query($query);
    $rows = [];
    while ($row = $db->sql_fetchrow($result)) $rows[] = $row;
    $db->sql_freeresult($result);
    return $rows;
}
// A private namespace for manually distinguished namesakes. The first owned
// credit guards against reassigned numeric IDs after an XML reimport.
function portraitIdentityFolder($person,$names) {
    global $DVD_COMMON_ACTOR_TABLE;
    $kind=$names===$DVD_COMMON_ACTOR_TABLE?'cast':'crew';
    return 'assigned/'.$kind.'-'.(int)$person['caid'].'-'.hash('sha256',json_encode([
        $person['fullname'],(int)$person['birthyear']])).'/';
}
function portraitAnchor($person,$names) {
    global $DVD_COMMON_ACTOR_TABLE,$DVD_ACTOR_TABLE,$DVD_CREDITS_TABLE,$DVD_TABLE;
    $credits=$names===$DVD_COMMON_ACTOR_TABLE?$DVD_ACTOR_TABLE:$DVD_CREDITS_TABLE;
    $id=(int)$person['caid'];
    $anchor=libraryRows("SELECT a.id FROM $credits a JOIN $DVD_TABLE d ON d.id=a.id
        WHERE a.caid=$id AND d.collectiontype='owned' ORDER BY a.id LIMIT 1")[0]['id'] ?? '';
    return $anchor===''?null:hash('sha256',$anchor).'.jpg';
}
// Use the classic naming rules, including profile-specific portraits.
function cataloguePortrait($person, $names, $dir, $dirs, $filmId) {
    if (!preg_match('/^[a-zA-Z0-9._-]+$/D', $filmId) || str_contains($filmId, '..')) return null;
    foreach (['fullname','firstname','middlename','lastname','birthyear'] as $key) {
        if (strpbrk($person[$key] ?? '', "/\\\0") !== false) return null;
    }
    $dir = rtrim(str_replace('\\', '/', $dir), '/').'/';
    $assigned=$dir.portraitIdentityFolder($person,$names);
    $photo='';
    if (is_dir($assigned) && ($anchor=portraitAnchor($person,$names))
        && is_file($assigned.$anchor) && is_readable($assigned.$anchor)) $photo=$assigned.$anchor;
    if (!$photo) $photo = HeadImage($person, $dir, $dirs, $filename, $filmId);
    // Only try family-first filenames when the export explicitly separates both names.
    if (!$photo && !empty($person['fullname']) && trim((string)$person['firstname']) !== '' && trim((string)$person['lastname']) !== '') {
        $familyFirst = trim($person['lastname']).' '.trim($person['firstname'].' '.$person['middlename']);
        $alternate = ['fullname'=>$familyFirst, 'birthyear'=>$person['birthyear'],
            'firstname'=>'', 'middlename'=>'', 'lastname'=>''];
        $photo = HeadImage($alternate, $dir, $dirs, $filename, $filmId);
        if ($photo) {
            // Do not borrow a file matching another person's primary name.
            $original = bin2hex($person['fullname']);
            $reversed = bin2hex($familyFirst);
            $id = (int)$person['caid'];
            if (libraryRows("SELECT caid FROM $names WHERE caid<>$id
                AND fullname IN (_utf8mb4 0x$original, _utf8mb4 0x$reversed) LIMIT 1")) return null;
        }
    }
    if (!$photo || !is_file($photo)) return null;
    $path = str_replace('\\', '/', $photo);
    if (str_starts_with($path, './')) $path = substr($path, 2);
    if (str_starts_with($path, '/') || str_contains($path, ':') || in_array('..', explode('/', $path), true)) return null;
    return implode('/', array_map('rawurlencode', explode('/', $path)));
}
