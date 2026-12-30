<?php
defined('IN_SCRIPT') || define('IN_SCRIPT', 1);
include_once __DIR__.'/includes/version.php';
include_once('global.php');
require_once __DIR__.'/includes/catalogue-portraits.php';

// Standalone bookmarks and old RSS entries. Never resolve a profile before
// applying the catalogue's visibility rules or reveal its actual shelf.
if (!defined('DVD_CATALOGUE_ALIAS') && empty($WeCannotContinue)
    && in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)
    && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $query = $_GET;
    unset($query['classic']);
    $bookmark = null;
    if (count($query) === 1) $bookmark = $_GET['lastmedia'] ?? null;
    if (count($query) === 2 && ($_GET['action'] ?? '') === 'show') $bookmark = $_GET['mediaid'] ?? null;
    if (is_string($bookmark) && preg_match('/^[a-zA-Z0-9._+-]{1,128}$/D', $bookmark)
        && !in_array($bookmark, ['Chooser','Statistics','WatchedStatistics','Gallery','GalleryB'], true)) {
        header('Cache-Control: private, no-store');
        header('Location: index.php?shelf=all&profile='.rawurlencode($bookmark), true, 302);
        exit;
    }
}

// Only explicit service requests can leave the catalogue.
if (!defined('DVD_CATALOGUE_ALIAS') && (
    !in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)
    || isset($_GET['action']) || isset($_GET['img']) || isset($_GET['collection'])
    || !empty($WeCannotContinue)
)) {
    if (isset($img)) $action = 'image';
    if (!isset($action)) $action = 'main';
    CheckOutOfDateSchema($action);
    $iconPath = dirname($_SERVER['SCRIPT_NAME']) . '/gfx';
    if (($collection ?? $DefaultCollection) === 'loaned') { http_response_code(410); exit; }
    if (in_array($action, ['update','smallupdate','CompleteUpdate','UpdateStats'], true)) {
        define('DVD_IMPORT_REQUEST', true);
        require __DIR__.'/import/entry.php';
        return;
    }
    if (in_array($action, ['HealthCheck','UpdateStatus','info'], true)) {
        define('DVD_IMPORT_STATUS', true);
        require __DIR__.'/import/status.php';
        return;
    }
    if (in_array($action, ['image','GimmeAFrontThumb'], true)) {
        define('DVD_COVER_REQUEST', true);
        require __DIR__.'/includes/cover-request.php';
        return;
    }
    if ($action === 'notes') {
        define('DVD_NOTES_REQUEST', true);
        require __DIR__.'/includes/notes-request.php';
        return;
    }
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }
}

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

$catalogueKeys = ['shelf','profile','catalogo','film','person','credits','rankings',
    'technical','costs','viewings','backs','company','manifest'];
[$lists, $commonScope] = catalogueVisibility();
$defaultShelf = isset($lists['owned']) ? 'owned' : 'all';
$shelf = is_string($_GET['shelf'] ?? null) ? $_GET['shelf'] : $defaultShelf;
$canWatch = in_array($handlewatched, [0, '0'], true)
    || ($directPrivate && in_array($handlewatched, [1, '1'], true));
$canFilterLocks = DisplayIfIsPrivateOrAlways($searchlocks);
$canFilterTags = $searchtags == 0 || ($searchtags == 1 && $directPrivate);
$canDisplayTags = $displaytags == 0 || ($displaytags == 1 && $directPrivate);
$customShelves = [];
// Only HTML and custom shelf requests need the imported names and counts.
if (!array_intersect(array_diff($catalogueKeys, ['shelf','profile']), array_keys($_GET))
    || preg_match('/^(custom|tab)-[a-f0-9]{64}$/D', $shelf)) {
    $customShelves = catalogueShelves($commonScope, $canFilterTags || $canDisplayTags);
}
$whereVisible = $customShelves[$shelf]['where'] ?? (($lists[$shelf] ?? '1=0').' AND '.$commonScope);
$canSeeCosts = $directPrivate && $privacySettings[1] === 1 && !$hideowned
    && in_array($shelf, ['owned','all'], true);
// Older settings inherit the price restriction. Only an explicit zero makes dates public.
$dateVisibility = $privacySettings[7] ?? $privacySettings[1];
$canSeeDate = !$hideowned && in_array($shelf, ['owned','all'], true)
    && ($dateVisibility === 0 || ($dateVisibility === 1 && $directPrivate));
$canSortReview = str_contains($reviewgraph,'F');
$canFilterPurchase = $displayplace == 0 || ($displayplace == 1 && $directPrivate);
$canGallery = $getimages > 0 && ($catalogueGallery ?? true);

// Classic labels contain HTML entities. Return plain text for JSON and DOM text nodes.
function catalogueText($value) {
    return trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}
function catalogueHtml($value) {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Stable URL keys keep imported labels out of URLs and SQL identifiers.
function catalogueShelves($scope, $allowTabs, $profileId = null) {
    global $DVD_TABLE, $db, $hideowned, $hideordered, $hidewishlist, $removetabbed, $handleadult;
    $visible = '1=1';
    foreach (['owned'=>$hideowned, 'ordered'=>$hideordered, 'wishlist'=>$hidewishlist] as $type=>$hidden) {
        if ($hidden) $visible .= " AND collectiontype<>'$type'";
    }
    if (!DisplayIfIsPrivateOrAlways($handleadult)) $visible .= ' AND isadulttitle=0';
    if ($profileId !== null) $visible .= " AND id='".$db->sql_escape($profileId)."'";
    $rows = libraryRows("SELECT realcollectiontype, auxcolltype, COUNT(*) AS total FROM $DVD_TABLE
        WHERE $visible AND (realcollectiontype<>'' OR auxcolltype<>'')
        GROUP BY realcollectiontype, auxcolltype ORDER BY realcollectiontype, auxcolltype");
    $items = [];
    foreach ($rows as $row) {
        $names = [];
        $name = $row['realcollectiontype'] ?? '';
        if ((!$removetabbed || $row['auxcolltype']==='') && trim($name)!==''
            && !in_array(strtolower(str_replace(' ', '', $name)), ['owned','ordered','wishlist'], true)) {
            $names['custom-'.hash('sha256', $name)] = $name;
        }
        if ($allowTabs) {
            foreach (explode('/', $row['auxcolltype'] ?? '') as $tab) {
                if (trim($tab)!=='') $names['tab-'.hash('sha256', $tab)] = $tab;
            }
        }
        foreach ($names as $key=>$label) {
            if (!isset($items[$key])) {
                $value = $db->sql_escape($label);
                $condition = str_starts_with($key, 'tab-')
                    ? "LOCATE('/$value/',auxcolltype)>0"
                    : "realcollectiontype='$value' AND $scope";
                $items[$key] = ['name'=>$label, 'count'=>0, 'where'=>"$visible AND $condition"];
            }
            $items[$key]['count'] += (int)$row['total'];
        }
    }
    return $items;
}
function catalogueRegions($region) {
    global $lang;
    $regions = [];
    foreach (str_split(trim($region ?? '')) as $code) {
        $regions[] = match ($code) {
            '0'=>catalogueText($lang['ALLREGIONSDVD']),
            '@'=>catalogueText($lang['ALLREGIONSBLURAY']),
            default=>$code
        };
    }
    return $regions;
}
function libraryJson($value) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    exit;
}
// Lets iPadOS and other systems install the catalogue as an app.
if (isset($_GET['manifest'])) {
    $appBrand = catalogueBrand();
    $brandName = $appBrand['name'];
    $prefix = catalogueIconPrefix($appBrand['logo']);
    header('Content-Type: application/manifest+json; charset=UTF-8');
    echo json_encode([
        'start_url'=>'index.php', 'scope'=>'./',
        'name'=>$brandName, 'short_name'=>$brandName,
        'display'=>'standalone', 'background_color'=>'#f8f7f4', 'theme_color'=>'#ffffff',
        'icons'=>array_map(static fn($size) => ['src'=>catalogueAppIcon($prefix, $size),
            'sizes'=>"{$size}x$size", 'type'=>'image/png'], CATALOGUE_APP_SIZES),
    ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if (isset($_GET['costs'])) {
    if (!$canSeeCosts) {
        http_response_code(403);
        libraryJson([]);
    }
    // Group exact DECIMAL amounts by currency. Never use CountAs as a multiplier.
    $costs = [];
    $measures = ['paid'=>['paid','purchasepricecurrencyid',' AND COALESCE(gift,0)=0']];
    if (DisplayIfIsPrivateOrAlways($displaySRP)) {
        $measures['list'] = ['srpdec','srpcurrencyid',''];
    }
    foreach ($measures as $key=>[$amount,$currency,$condition]) {
        $scope = "$whereVisible AND collectiontype='owned' AND $amount>0$condition";
        $code = "UPPER(TRIM(COALESCE($currency,'')))";
        $costs[$key] = libraryRows("SELECT $code AS currency, COUNT(*) AS profiles,
            SUM($amount) AS total, ROUND(AVG($amount),3) AS average
            FROM $DVD_TABLE WHERE $scope GROUP BY $code ORDER BY currency");
    }
    foreach ($costs['paid'] as &$row) {
        $code = $db->sql_escape($row['currency']);
        $row['top'] = libraryRows("SELECT id,paid FROM $DVD_TABLE WHERE $whereVisible
            AND collectiontype='owned' AND paid>0 AND COALESCE(gift,0)=0
            AND UPPER(TRIM(COALESCE(purchasepricecurrencyid,'')))='$code'
            ORDER BY paid DESC,title,id LIMIT 10");
    }
    unset($row);
    libraryJson($costs);
}
if (isset($_GET['viewings'])) {
    if (!$canWatch) {
        http_response_code(403);
        libraryJson([]);
    }
    $events = [$watched ?? 'Watched'];
    if (!empty($ws_borrowed_is_watched)) $events[] = $borrowed ?? 'Borrowed';
    $types = implode(',', array_map(fn($event) => "'".$db->sql_escape($event)."'", $events));
    $history = libraryRows("SELECT e.id, LEFT(e.timestamp,10) AS day, e.uid,
        u.firstname,u.lastname FROM $DVD_EVENTS_TABLE e JOIN $DVD_TABLE d ON d.id=e.id
        LEFT JOIN $DVD_USERS_TABLE u ON e.uid=u.uid
        WHERE $whereVisible AND e.eventtype IN ($types) ORDER BY e.timestamp DESC");
    $ignored = str_replace(' ', '', $ignore_list ?? []);
    libraryJson(array_values(array_filter($history, static function ($row) use ($ignored) {
        return !in_array(str_replace(' ', '', $row['firstname'].$row['lastname']), $ignored, true);
    })));
}
if (isset($_GET['backs'])) {
    if (!$canGallery || !$BackGallery) libraryJson([]);
    $backs = [];
    foreach (libraryRows("SELECT id FROM $DVD_TABLE WHERE $whereVisible") as $row) {
        $id = $row['id'];
        $back = catalogueCoverUrl($id, false);
        if ($back !== '') $backs[$id] = $back;
    }
    libraryJson($backs);
}
// Cast and crew have independent ID sequences, even for identical names.
// Keep role filters identical in rankings and their filmographies.
$rankingRoles = [
    'cast'=>'',
    'director'=>"AND a.creditsubtype='Director'",
    'writer'=>"AND a.creditsubtype IN ('Screenwriter','Writer')",
    'producer'=>"AND a.creditsubtype='Producer'",
    'composer'=>"AND a.creditsubtype='Composer'",
    'camera'=>"AND a.creditsubtype IN ('Cinematographer','Director of Photography')"
];
// Apply the same exclusions to rankings and the film list opened from a row.
if (isset($_GET['rankings']) || isset($_GET['person'])) {
    if (isset($_GET['noTV'])) {
        $whereVisible .= " AND COALESCE(d.primegenre,'')<>'Television'
            AND NOT EXISTS (SELECT 1 FROM $DVD_GENRES_TABLE tv WHERE tv.id=d.id AND tv.genre='Television')";
    }
    if (isset($_GET['noVoice'])) $rankingRoles['cast'] = 'AND COALESCE(a.voice,0)=0';
}
if (isset($_GET['rankings'])) {
    $rankings = [];
    $extended = $_GET['rankings'] === 'people';
    $limit = $extended ? 100 : 10;
    foreach ($rankingRoles as $kind=>$role) {
        if (!$extended && !in_array($kind, ['cast','director'], true)) continue;
        [$table,$names] = $kind === 'cast'
            ? [$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE]
            : [$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE];
        // Count distinct visible profiles before looking up names. Homonyms retain separate IDs.
        $rankings[$kind] = libraryRows("SELECT r.caid,c.fullname AS actorname,r.titles
            FROM (SELECT a.caid,COUNT(DISTINCT a.id) AS titles
                FROM $table a JOIN $DVD_TABLE d ON d.id=a.id
                WHERE $whereVisible AND a.caid>0 $role GROUP BY a.caid) r
            JOIN $names c ON c.caid=r.caid
            ORDER BY r.titles DESC,c.fullname,r.caid LIMIT $limit");
    }
    if ($extended) {
        $rankings['companies'] = libraryRows("SELECT DISTINCT a.id, TRIM(a.studio) AS name,
            COALESCE(a.ismediacompany,0) AS distributor FROM $DVD_STUDIO_TABLE a
            JOIN $DVD_TABLE d ON d.id=a.id WHERE $whereVisible AND TRIM(a.studio)<>''
            ORDER BY name,a.id");
    }
    libraryJson($rankings);
}
// Edition links combine production and distribution credits, as in the original popup.
if (isset($_GET['company'])) {
    $companyName = is_string($_GET['company']) ? trim($_GET['company']) : '';
    if ($companyName === '') libraryJson([]);
    $companyName = $db->sql_escape($companyName);
    libraryJson(array_column(libraryRows("SELECT d.id FROM $DVD_TABLE d
        WHERE $whereVisible AND EXISTS (SELECT 1 FROM $DVD_STUDIO_TABLE s
            WHERE s.id=d.id AND TRIM(s.studio)='$companyName')
        ORDER BY d.productionyear+0 DESC,d.sorttitle,d.id"), 'id'));
}
if (isset($_GET['person'])) {
    $id = filter_var($_GET['person'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $kind = $_GET['kind'] ?? '';
    if (!$id || !is_string($kind) || ($kind !== 'crew' && !isset($rankingRoles[$kind]))) {
        http_response_code(400);
        libraryJson(null);
    }
    if ($kind === 'cast') {
        $table = $DVD_ACTOR_TABLE;
        $fields = 'a.role,a.voice,a.uncredited';
    } else {
        $table = $DVD_CREDITS_TABLE;
        $fields = 'a.credittype,a.creditsubtype,a.customrole';
    }
    $role = $rankingRoles[$kind] ?? '';
    $works = libraryRows("SELECT a.id,a.creditedas,$fields FROM $table a
        JOIN $DVD_TABLE d ON d.id=a.id
        WHERE a.caid=$id AND $whereVisible $role
        ORDER BY d.productionyear+0 DESC,d.sorttitle,d.id,a.lineno");
    // Rankings carry no portrait. Only look up people with visible works.
    if ($works) {
        [$names,$dir,$dirs] = $kind === 'cast'
            ? [$DVD_COMMON_ACTOR_TABLE,$headcast,$castsubs]
            : [$DVD_COMMON_CREDITS_TABLE,$headcrew,$crewsubs];
        $person = libraryRows("SELECT caid,fullname,firstname,middlename,lastname,birthyear FROM $names WHERE caid=$id")[0] ?? null;
        if ($person) {
            foreach ($works as $work) {
                $person['creditedas'] = $work['creditedas'];
                $photo = cataloguePortrait($person, $names, $dir, $dirs, $work['id']);
                if ($photo !== null) {
                    $works[0]['photo'] = $photo;
                    break;
                }
            }
        }
    }
    foreach ($works as $key=>$work) unset($works[$key]['creditedas']);
    libraryJson($works);
}
if (isset($_GET['technical'])) {
    $specs = [];
    $colors = ['formatcolorcolor'=>'COLOR','formatcolorbw'=>'BLACK&WHITE',
        'formatcolorcolorized'=>'COLORIZED','formatcolormixed'=>'MIXED'];
    foreach (libraryRows("SELECT id,region,formatvideostandard,formataspectratio,
        formatcolorcolor,formatcolorbw,formatcolorcolorized,formatcolormixed
        FROM $DVD_TABLE WHERE $whereVisible") as $row) {
        $spec = ['video'=>$row['formatvideostandard'], 'aspect'=>$row['formataspectratio']];
        foreach ($colors as $field=>$label) {
            if ($row[$field]) $spec['colors'][] = catalogueText($lang[$label]);
        }
        $regions = catalogueRegions($row['region']);
        if ($regions) $spec['regions'] = $regions;
        $specs[$row['id']] = $spec;
    }
    foreach (libraryRows("SELECT DISTINCT a.id,a.audioformat,a.audiochannels FROM $DVD_AUDIO_TABLE a
        JOIN $DVD_TABLE d ON d.id=a.id WHERE $whereVisible") as $row) {
        $id = $row['id'];
        if (!isset($specs[$id])) continue;
        if ($row['audioformat']) $specs[$id]['codecs'][] = $row['audioformat'];
        if ($row['audiochannels']) $specs[$id]['channels'][] = $row['audiochannels'];
    }
    foreach (libraryRows("SELECT a.id,COUNT(*) AS discs FROM $DVD_DISCS_TABLE a
        JOIN $DVD_TABLE d ON d.id=a.id WHERE $whereVisible GROUP BY a.id") as $row) {
        if (isset($specs[$row['id']])) $specs[$row['id']]['discs'] = (int)$row['discs'];
    }
    libraryJson((object)$specs);
}
if (isset($_GET['film'])) {
    $filmId = is_string($_GET['film']) ? $_GET['film'] : '';
    $quoted = "'" . $db->sql_escape($filmId) . "'";
    $flags = [
        'dim2d'=>'DIM2D', 'dim3danaglyph'=>'DIM3DANAGLYPH', 'dim3dbluray'=>'DIM3DBLURAY',
        'drhdr10'=>'HDR10', 'drdolbyvision'=>'DOLBYVISION', 'formatcolorcolor'=>'COLOR',
        'formatcolorbw'=>'BLACK&WHITE', 'formatcolorcolorized'=>'COLORIZED', 'formatcolormixed'=>'MIXED',
        'formatletterbox'=>'Letterbox', 'formatpanandscan'=>'PANANDSCAN', 'formatfullframe'=>'FULLFRAME',
        'format16x9'=>'16∶9', 'formatdualsided'=>'DUALSIDED', 'formatduallayered'=>'DUALLAYERED'
    ];
    $features = [];
    foreach (['sceneaccess','playall','trailer','bonustrailers','makingof','commentary','deletedscenes',
              'interviews','outtakes','storyboardcomparisons','photogallery','productionnotes','dvdromcontent',
              'game','multiangle','musicvideos','thxcertified','closedcaptioned','digitalcopy','pip',
              'bdlive','dbox','cinechat','movieiq'] as $key) {
        $features['feature'.$key] = strtoupper($key);
    }
    $columns = implode(',',array_keys($flags+$features));
    if ($showPersonalNotes) $columns .= ',notes';
    if ($directPrivate && $privacySettings[1] === 1) {
        $columns .= ", CASE WHEN COALESCE(gift,0)=0 AND paid>0
            THEN TRIM(CONCAT_WS(' ',COALESCE(NULLIF(NULLIF(TRIM(purchaseprice),''),'0'),paid),purchasepricecurrencyid))
            END AS purchaseprice";
    }
    if ($canSeeDate) {
        $columns .= ", CASE WHEN collectiontype='owned' AND purchasedate>0 THEN purchasedate END AS bought";
    }
    if ($canSeeCosts) {
        if (DisplayIfIsPrivateOrAlways($displaySRP)) {
            $columns .= ", CASE WHEN collectiontype='owned' AND srpdec>0
                THEN TRIM(CONCAT_WS(' ',srpdec,srpcurrencyid)) END AS listprice";
        }
    }
    $details = libraryRows("SELECT overview,eastereggs,countryoforigin,rating,upc,released,region,formataspectratio,formatvideostandard,
        reviewfilm,reviewvideo,reviewaudio,reviewextras,featureother,$columns FROM $DVD_TABLE
        WHERE $whereVisible AND id=$quoted");
    if (!$details) {
        http_response_code(404);
        libraryJson(null);
    }
    $film = &$details[0];
    if (isset($film['notes'])) {
        $film['notes'] = trim(str_replace($AlwaysRemoveFromNotes, '', $film['notes']));
    }
    if ($canDisplayTags) {
        $film['tags'] = array_column(libraryRows("SELECT DISTINCT fullyqualifiedname FROM $DVD_TAGS_TABLE
            WHERE id=$quoted AND fullyqualifiedname<>'' ORDER BY fullyqualifiedname"), 'fullyqualifiedname');
    }
    if (empty($film['purchaseprice'])) unset($film['purchaseprice']);
    $film['regions'] = catalogueRegions($film['region']);
    unset($film['region']);
    if ($film['released'] !== null) {
        $film['released'] = catalogueText(fix88595(strftimeReplacement($lang['DATEFORMAT'], (int)$film['released'])));
    }
    if (!empty($film['bought'])) {
        $film['bought'] = catalogueText(fix88595(strftimeReplacement($lang['DATEFORMAT'], (int)$film['bought'])));
    }
    $film['links'] = [];
    foreach (libraryRows("SELECT url,description FROM $DVD_LINKS_TABLE WHERE id=$quoted ORDER BY dborder") as $link) {
        $url = trim($link['url'] ?? '');
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $url)
            || str_contains($url, chr(92)) || parse_url($url, PHP_URL_USER) !== null) continue;
        $film['links'][] = ['url'=>$url,'name'=>trim($link['description'] ?? '') ?: parse_url($url, PHP_URL_HOST)];
    }
    $film['studios'] = $film['distributors'] = [];
    foreach (libraryRows("SELECT studio,ismediacompany FROM $DVD_STUDIO_TABLE
        WHERE id=$quoted AND studio<>'' ORDER BY ismediacompany,dborder") as $company) {
        $film[$company['ismediacompany'] ? 'distributors' : 'studios'][] = $company['studio'];
    }
    $country = $CountryToLocality[$film['countryoforigin']] ?? null;
    if ($country !== null && isset($lang['LOCALE'.$country])) {
        $film['countryoforigin'] = catalogueText($lang['LOCALE'.$country]);
    }
    foreach (['video'=>$flags,'features'=>$features] as $section=>$map) {
        $film[$section]=[];
        foreach ($map as $field=>$label) {
            if ($film[$field]) $film[$section][]=catalogueText($lang[$label] ?? $label);
            unset($film[$field]);
        }
    }
    if ($film['featureother']) $film['features'][]=$film['featureother'];
    $film['reviews']=[];
    foreach (['F'=>'film','V'=>'video','A'=>'audio','E'=>'extras'] as $code=>$key) {
        $score=FixAReviewValue((int)$film['review'.$key]);
        if (str_contains($reviewgraph,$code) && ($score || $displayreviewsEQ0))
            $film['reviews'][$key]=$score;
        unset($film['review'.$key]);
    }
    foreach (['cast'=>[$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE,$headcast,$castsubs,'a.role,a.voice,a.uncredited'],
              'crew'=>[$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE,$headcrew,$crewsubs,'a.credittype,a.creditsubtype,a.customrole']]
             as $section=>[$table,$names,$dir,$dirs,$fields]) {
        $film[$section]=[];
        $people=libraryRows("SELECT a.caid,a.creditedas,c.fullname,c.firstname,c.middlename,c.lastname,c.birthyear,$fields
            FROM $table a JOIN $names c ON a.caid=c.caid WHERE a.id=$quoted AND a.caid>0 ORDER BY a.lineno");
        foreach ($people as $person) {
            $person['actorname']=$person['creditedas'] ?: $person['fullname'];
            $photo = cataloguePortrait($person, $names, $dir, $dirs, $filmId);
            if ($photo !== null) $person['photo'] = $photo;
            $film[$section][]=array_diff_key($person,array_flip(['creditedas','fullname','firstname','middlename','lastname','birthyear']));
        }
    }
    $storage = ($showDiscLocation ? ',location' : '').($showDiscSlot ? ',slot' : '');
    $film['discs']=libraryRows("SELECT discno,discdescsidea,discdescsideb,duallayeredsidea,duallayeredsideb,dualsided$storage
        FROM $DVD_DISCS_TABLE WHERE id=$quoted ORDER BY discno");
    foreach (['parents'=>['id','child'],'children'=>['child','id']] as $key=>[$target,$source])
        $film[$key]=array_column(libraryRows("SELECT id FROM $DVD_TABLE WHERE $whereVisible AND id<>$quoted
            AND id IN (SELECT $target FROM $DVD_BOXSET_TABLE WHERE $source=$quoted) ORDER BY sorttitle,id"),'id');
    $details[0]['audio'] = libraryRows("SELECT audiocontent,audioformat,audiochannels
        FROM $DVD_AUDIO_TABLE WHERE id=$quoted ORDER BY dborder");
    $details[0]['subtitles'] = array_column(libraryRows("SELECT subtitle FROM $DVD_SUBTITLE_TABLE
        WHERE id=$quoted ORDER BY subtitle"), 'subtitle');
    $full = catalogueCoverUrl($filmId, true);
    $back = catalogueCoverUrl($filmId, false);
    if ($back !== '') $film['back'] = $back;
    if ($full !== '') $film['cover'] = $full;
    libraryJson($details[0]);
}
// Search credits on demand so the catalogue never downloads the entire cast.
if (isset($_GET['credits'])) {
    $conditions = [$whereVisible];
    $actorJoin = '';
    foreach (['actor'=>[$DVD_ACTOR_TABLE,$DVD_COMMON_ACTOR_TABLE],
              'crewName'=>[$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE],
              'director'=>[$DVD_CREDITS_TABLE,$DVD_COMMON_CREDITS_TABLE]] as $key=>[$table,$names]) {
        $value = $_GET[$key] ?? '';
        if (!is_string($value) || mb_strlen($value) > 250) {
            http_response_code(400);
            libraryJson(null);
        }
        if (trim($value) === '') continue;
        // LIKE follows the column collation. Treat user-supplied wildcards literally.
        $patternFor = static function ($text) {
            $literal = strtr($text, ['!'=>'!!','%'=>'!%','_'=>'!_']);
            return "LIKE _utf8mb4 0x".bin2hex('%'.str_replace(' ', '%', $literal).'%')." ESCAPE '!'";
        };
        $terms = preg_split('/[\s\p{Z}]+/u', $value, -1, PREG_SPLIT_NO_EMPTY);
        if (!$terms) continue;
        $pattern = $patternFor(implode(' ', $terms));
        // Also accept a leading family name. Never reorder character names.
        $alternate = count($terms)>1 ? $patternFor(implode(' ', array_slice($terms,1)).' '.$terms[0]) : null;
        $nameMatch = static fn($column) => $alternate
            ? "($column $pattern OR $column $alternate)" : "$column $pattern";
        $full = $nameMatch('c.fullname');
        $alias = $nameMatch('a.creditedas');
        $primary = $nameMatch('d.primedirector');
        // On smaller shelves a correlated lookup avoids scanning the entire cast.
        if ($key === 'actor' && in_array($shelf, ['owned','all'], true)) {
            // Search names once per person and aliases once per credit. UNION removes repeated roles.
            $actorJoin = " JOIN (
                SELECT a.id AS film_id FROM $table a JOIN $names c ON c.caid=a.caid
                WHERE a.caid>0 AND $full
                UNION
                SELECT a.id FROM $table a STRAIGHT_JOIN $names c ON c.caid=a.caid
                WHERE a.caid>0 AND ($alias OR a.role $pattern)
            ) hits ON hits.film_id=d.id";
        } else {
            $role = $key === 'director' ? "AND (a.creditsubtype='Director' OR a.credittype='Direction')" : '';
            $character = $key === 'actor' ? " OR a.role $pattern" : '';
            $match = "EXISTS (SELECT 1 FROM $table a JOIN $names c ON c.caid=a.caid
                WHERE a.id=d.id AND a.caid>0 $role
                AND ($full OR $alias$character))";
            $conditions[] = $key === 'director' ? "($primary OR $match)" : $match;
        }
    }
    libraryJson(array_column(libraryRows("SELECT d.id FROM $DVD_TABLE d$actorJoin WHERE " .
        implode(' AND ', $conditions)), 'id'));
}
if (isset($_GET['catalogo'])) {
    $formats = ['','DVD','HD DVD','HD DVD + DVD','Blu-ray','Blu-ray + DVD','4K UHD','4K UHD + Blu-ray','4K UHD + Blu-ray + DVD'];
    $banners = [];
    if ($AddHDLogos) {
        foreach ($MediaTypes as $type=>$settings) {
            $path = $settings['Banner'] ?? '';
            if ($type === MEDIA_TYPE_DVD || $path === '' || !is_file(__DIR__.'/'.$path)) continue;
            $banners[$type] = $path;
        }
    }
    $supplier = $canFilterPurchase
        ? ", (SELECT s.suppliername FROM $DVD_SUPPLIER_TABLE s WHERE s.sid=d.purchaseplace) AS supplier"
        : '';
    $sortColumns = $canSeeDate ? ",CASE WHEN collectiontype='owned' AND purchasedate>0 THEN purchasedate END AS purchasedate" : '';
    if ($canSortReview) $sortColumns .= ',reviewfilm';
    if ($shelf === 'wishlist') $sortColumns .= ',wishpriority';
    $films = libraryRows("SELECT released $sortColumns,(d.collectiontype='owned') AS ownedProfile,id,title,LEFT(TRIM(d.sorttitle),1) AS sortInitial,originaltitle,description,rating,ratingsystem,productionyear,primegenre,primedirector,countryoforigin,countryoforigin2,countryoforigin3,
        builtinmediatype,custommediatype,mediabannerfront,mediabannerback,runningtime,collectionnumber,COALESCE(countas,1) AS countas $supplier FROM $DVD_TABLE d
        WHERE $whereVisible ORDER BY sorttitle,title,id");
    foreach ($films as &$film) {
        // Use the server calendar so midnight dates do not shift on remote devices.
        foreach (['released','purchasedate'] as $dateField) {
            if (isset($film[$dateField])) $film[$dateField] = date('Ymd',(int)$film[$dateField]);
        }
        if ($canSortReview) {
            $score = FixAReviewValue((int)$film['reviewfilm']);
            $film['reviewfilm'] = $score || $displayreviewsEQ0 ? $score : null;
        }
        $film['format'] = $film['custommediatype'] ?: ($formats[$film['builtinmediatype']] ?? '');
        foreach (['front','back'] as $side) {
            $type = (int)$film['mediabanner'.$side];
            unset($film['mediabanner'.$side]);
            if (!$type) continue;
            $key = $type < 0 ? $film['custommediatype'] : $type;
            if (isset($banners[$key])) $film[$side.'Banner'] = $banners[$key];
        }
        $locality = (int)(explode('.', $film['id'], 2)[1] ?? 0);
        $film['edition'] = catalogueText($lang['LOCALE'.$locality] ?? (string)$locality);
        if (trim($film['rating'] ?? '') !== '') {
            $film['classification'] = implode(' · ', array_filter(
                [$film['edition'], $film['ratingsystem'], $film['rating']], static fn($part) => (string)$part !== ''
            ));
        }
        unset($film['rating'], $film['ratingsystem']);
        $countries = [];
        foreach (['countryoforigin','countryoforigin2','countryoforigin3'] as $field) {
            $name = trim($film[$field] ?? '');
            unset($film[$field]);
            if ($name === '') continue;
            $code = $CountryToLocality[$name] ?? null;
            $countries[] = $code === null ? $name : catalogueText($lang['LOCALE'.$code] ?? $name);
        }
        $film['countries'] = array_values(array_unique($countries));
        $thumb = catalogueCoverUrl($film['id'], true, true);
        $full = catalogueCoverUrl($film['id'], true);
        $film['cover'] = $thumb !== '' ? $thumb : $full;
        if ($thumb !== '' && $full !== '') $film['fullCover'] = $full;
    }
    unset($film);
    $positions = array_flip(array_column($films, 'id'));
    // Skip a box's aggregate runtime only when a child is also in this catalogue.
    foreach (libraryRows("SELECT DISTINCT b.id, d.id AS child FROM $DVD_BOXSET_TABLE b
        JOIN $DVD_TABLE d ON d.id=b.child WHERE $whereVisible AND b.child<>b.id") as $box) {
        if (!isset($positions[$box['id']], $positions[$box['child']])) continue;
        $films[$positions[$box['id']]]['hasVisibleChildren'] = true;
        $films[$positions[$box['child']]]['parentIds'][] = $box['id'];
    }
    if ($canFilterLocks) {
        foreach (libraryRows("SELECT l.* FROM $DVD_LOCKS_TABLE l JOIN $DVD_TABLE d ON d.id=l.id WHERE $whereVisible") as $row) {
            if (!isset($positions[$row['id']])) continue;
            foreach ($lock_translation as $column=>$label) {
                if (!empty($row[strtolower($column)])) {
                    $films[$positions[$row['id']]]['locks'][] = catalogueText($label);
                }
            }
        }
    }
    $facets = ['genres'=>[$DVD_GENRES_TABLE,'genre'], 'audio'=>[$DVD_AUDIO_TABLE,'audiocontent'],
              'subtitles'=>[$DVD_SUBTITLE_TABLE,'subtitle']];
    if ($canFilterTags) $facets['tags'] = [$DVD_TAGS_TABLE,'fullyqualifiedname'];
    foreach ($facets as $key=>[$table,$field]) {
        $rows = libraryRows("SELECT DISTINCT a.id,a.$field AS item FROM $table a
            JOIN $DVD_TABLE d ON d.id=a.id WHERE $whereVisible AND a.$field<>''");
        foreach ($rows as $row) {
            if (isset($positions[$row['id']]))
                $films[$positions[$row['id']]][$key][] = $row['item'];
        }
    }
    // Share field names only after applying visibility and optional facets.
    // Preserve missing keys, explicit nulls and the original catalogue order.
    if ($_GET['catalogo'] === 'compact1') {
        $fields = $layouts = [];
        foreach ($films as &$film) {
            $keys = array_keys($film);
            $signature = implode(',', $keys);
            if (!isset($layouts[$signature])) {
                $layouts[$signature] = count($fields);
                $fields[] = $keys;
            }
            $film = [$layouts[$signature], array_values($film)];
        }
        unset($film);
        libraryJson(['fields'=>$fields, 'rows'=>$films]);
    }
    libraryJson($films);
}
header('Content-Type: text/html; charset=UTF-8');
$pageLanguage = $locale === 'dk' ? 'da' : $locale;
// Keep custom artwork in an image context, including SVG.
$brand = catalogueBrand();
$logoUrl = $brand['logo'];
$appPrefix = catalogueIconPrefix($logoUrl);
$siteBrand = catalogueHtml($brand['name']);
$siteHeading = catalogueHtml(html_entity_decode($CurrentSiteTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$labels = $lang['CATALOGUE'];
$labels['iconHelp'] ??= 'Upload one SVG at a time (max 1 MiB). Enable Format in Preferences > Table.';
$labels['iconWrite'] ??= 'Check write access to gfx/formats/.';
$labels['canSeeCosts'] = $canSeeCosts;
$labels['preferences'] = catalogueText($lang['PREFS']['USERPREFS']);
foreach (['TOTAL','UNIQUEW','TOTRUN','VIEWER','MONTH','LAST','MOST','BEST','WORST'] as $key) $labels[$key] = catalogueText($lang['WS'][$key]);
foreach (['SRP','MYLINKS','CONTRIBUTORS','PROFILELINKS','STUDIOS','MEDIACOMPANIES','RELEASEDATE','ORIGINALTITLE','CLEAR','ROLES','CREDITS','LOCALE','RATINGS','MEDIATYPE','PURCHASEPLACE','PURCHASEPRICE','PURCHASEDATE','REVIEWFILM','PRIORITY','NOTES','LOCATION','SLOT','LOCK','TAGS','MENU','LANGUAGES','LISTS','OWNED','ORDERED','WISHLIST','WATCHED','FRONTGALLERY',
          'BACKGALLERY','MISCLINKS','CHOOSERSHORT','CHOOSERPICK','LOGIN','PASSWORD','REMOVE',
          'COMPLETE','UPDATECOMPLETE','UPDATEINCOMPLETE','IMPORTTITLE','BOXSET','ADMIN','UPDATE','UPLOADM','TITLE','TITLES','NUMBER','GENRE','FORMAT','YEAR','COVERS','ACTOR','DIRECTOR','MEDIALANGUAGES','AUDIOFORMAT','REGIONSONDVD','ASPECTRATIO',
          'SUBTITLES','DVDCOVER','RUNTIME','CLOSE','ALL','LOADING','UNKNOWN','EASTEREGGS','OVERVIEW','CREDITHEAD','CAST','GENRES','COUNTRYOFORIGIN','LONGEST','SHORTEST',
          'DUALLAYERED','EXTRAS','DISCS','VOICE','UNCREDITED','DIRECTION','TOTRUNTIME','FORMATS','ACTORS',
          'DIRECTORS','SCREENWRITER','WRITER','PRODUCER','COMPOSER','CINEMATOGRAPHER','DIRECTOROFPHOTOGRAPHY','FILMEDITOR'] as $key) {
    $labels[$key] = catalogueText($lang[$key]);
}
$labels['updateMenu'] ??= $labels['UPDATE'];
$labels['OWNED'] = $labels['ownedLabel'] ?? $labels['OWNED'];
$labels['TAGS'] = $labels['tagLabel'] ?? $labels['TAGS'];
$labels['CREDITS'] = $labels['creditsLabel'] ?? $labels['CREDITS'];
$labels['COVERS'] = $labels['coversLabel'] ?? $labels['COVERS'];
$labels['placeHidden'] = $labels['placeHidden'] ?? catalogueText($lang['HIDDEN'] ?? 'Hidden');
$labels['reset'] = catalogueText($lang['WS']['CLEAR']);
$labels['noImage'] = catalogueText($lang['WS']['NOIMAGE']);
$labels['reviews'] = array_map('catalogueText', $lang['REVIEWNAMES']);
// Reuse local language icons without exposing the classic HTML to the browser.
$labels['countryFlags'] = [];
foreach ($CountryToLocality as $name=>$code) {
    $file = "loc$code.gif";
    if (is_file(__DIR__."/gfx/$file")) {
        $labels['countryFlags'][catalogueText($lang['LOCALE'.$code] ?? $name)] = $file;
    }
}
$labels['languageFlags'] = [];
foreach ($alang_translation as $name=>$html) {
    if ($name === 'Georgian' || !preg_match('~src="gfx/([a-z]{2})[.]png"~', $html, $match)) continue;
    $code = $name === 'Bulgarian' ? 'bg' : $match[1];
    if (is_file("gfx/$code.png")) $labels['languageFlags'][$name] = $code;
}
$sortFields = ['title'=>'TITLE','productionyear'=>'productionYear','runningtime'=>'RUNTIME',
    'collectionnumber'=>'NUMBER','released'=>'RELEASEDATE','primedirector'=>'DIRECTOR',
    'primegenre'=>'GENRE','classification'=>'RATINGS'];
if ($canSortReview) $sortFields['reviewfilm']='REVIEWFILM';
if ($canSeeDate) $sortFields['purchasedate']='PURCHASEDATE';
if ($shelf === 'wishlist') $sortFields['wishpriority']='PRIORITY';
$labels['listFields'] = array_diff_key($sortFields, ['title'=>true]);
$labels['table'] ??= ['it'=>'Tabella', 'en'=>'Table'][$pageLanguage] ?? 'Table';
// The table can show the classic format icons (DVD, HD DVD, Blu-ray, 4K UHD).
$labels['tableFields'] = ['format'=>'FORMAT'] + $labels['listFields'];
// Optional local SVG icons in gfx/formats/ (not in the repository) replace the classic ones.
$vectorFormats = [MEDIA_TYPE_DVD=>'dvd', MEDIA_TYPE_BLURAY=>'bluray', MEDIA_TYPE_BLURAY_DVD=>'bluray',
    MEDIA_TYPE_ULTRAHD=>'4k', MEDIA_TYPE_ULTRAHD_BLURAY=>'4k', MEDIA_TYPE_ULTRAHD_BLURAY_DVD=>'4k'];
$labels['detailFormats'] = [
    MEDIA_TYPE_BLURAY_DVD => [[MEDIA_TYPE_BLURAY,'Blu-ray'], [MEDIA_TYPE_DVD,'DVD']],
    MEDIA_TYPE_ULTRAHD_BLURAY => [[MEDIA_TYPE_ULTRAHD,'4K UHD'], [MEDIA_TYPE_BLURAY,'Blu-ray']],
    MEDIA_TYPE_ULTRAHD_BLURAY_DVD => [[MEDIA_TYPE_ULTRAHD,'4K UHD'], [MEDIA_TYPE_BLURAY,'Blu-ray']],
];
$labels['formatIcons'] = [];
foreach ($MediaTypes as $type=>$settings) {
    $vector = isset($vectorFormats[$type]) ? 'gfx/formats/'.$vectorFormats[$type].'.svg' : '';
    $managed = $vector ? 'gfx/formats/uploaded-'.$vectorFormats[$type].'.svg' : '';
    if ($managed && is_file(__DIR__.'/'.$managed) && is_readable(__DIR__.'/'.$managed)) $vector = $managed;
    $path = $vector !== '' && is_file(__DIR__.'/'.$vector) && is_readable(__DIR__.'/'.$vector) ? $vector : ($settings['FormatIcon'] ?? '');
    if ($type && $path !== '' && is_file(__DIR__.'/'.$path)) $labels['formatIcons'][$type] = $path === $vector
        ? $path.'?v='.substr(hash_file('sha256', __DIR__.'/'.$path), 0, 12) : $path;
}
$labels['shownFields'] ??= ['it'=>'Campi da mostrare', 'en'=>'Fields to show'][$pageLanguage] ?? 'Fields to show';
$labels['thenSort'] = ['it'=>'A parità, ordina per', 'en'=>'Then sort by'][$pageLanguage] ?? ($labels['sort'].' (2)');
$labels['languages'] = array_map('catalogueText', $alang_translation);
$labels['genreNames'] = array_map('catalogueText', $genre_translation);
$labels['tmdbNotice'] = 'This product uses the TMDB API but is not endorsed or certified by TMDB.';
$photosEnabled = cataloguePhotosEnabled();
if ($photosEnabled && !in_array($pageLanguage, ['en','it'], true)) {
    $labels['photoText'] = require __DIR__.'/includes/catalogue-photo-text.php';
}
$t = static fn($key) => catalogueHtml($labels[$key]);
?>
<!doctype html>
<html lang="<?= catalogueHtml($pageLanguage) ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $siteHeading === $siteBrand ? $siteHeading : $siteHeading.' · '.$siteBrand ?></title>
<link rel="manifest" href="index.php?manifest=1&amp;v=3<?= basename(catalogueAppIcon($appPrefix, 192)) ?>" crossorigin="use-credentials">
<link rel="icon" type="image/png" sizes="192x192" href="<?= catalogueAppIcon($appPrefix, 192) ?>">
<link rel="apple-touch-icon" href="<?= catalogueAppIcon($appPrefix, 180) ?>">
<link rel="apple-touch-icon" sizes="152x152" href="<?= catalogueAppIcon($appPrefix, 152) ?>">
<link rel="apple-touch-icon" sizes="167x167" href="<?= catalogueAppIcon($appPrefix, 167) ?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?= catalogueAppIcon($appPrefix, 180) ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?= $siteBrand ?>">
<meta name="theme-color" content="#ffffff">
<link rel="stylesheet" href="cineteca/stile.css?v=143">
<script type="application/json" id="catalogueLabels"><?= json_encode($labels, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?></script>
<script defer src="cineteca/app.js?v=143"></script>
<?php if ($photosEnabled): ?>
<script defer id="photoScript" data-bulk="<?= defined('PHPDVD_TMDB_BULK') && PHPDVD_TMDB_BULK===true ? 1 : 0 ?>" src="cineteca/photos.js?v=140palette1"></script>
<?php endif; ?>
<script defer id="catalogueMenuScript" data-settings="<?= catalogueSettingsConnection() ? 1 : 0 ?>" src="cineteca/menu.js?v=143"></script>
</head><body>
<header><div class="wrap bar">
<a class="brand" href="index.php?shelf=<?= $defaultShelf ?>">
<?php if ($logoUrl !== ''): ?>
<img id="siteLogo" hidden alt="" src="<?= catalogueHtml($logoUrl) ?>">
<?php endif; ?>
<svg width="37" height="37" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="11" fill="var(--accent)"/><g fill="#fff"><path d="M10 17h20v11q0 3-3 3H13q-3 0-3-3z"/><path d="M9 10l20-4 1 6-20 4z"/></g><path stroke="var(--accent)" stroke-width="2.6" d="M13 8l5 8m2-10 5 8"/><path fill="var(--accent)" d="M18 20l6 4-6 4z"/></svg><span><?= $siteBrand ?></span></a>
<nav><button id="library" aria-current="page"><i data-i="shelf"></i><?= $t('library') ?></button><button id="stats"><i data-i="stats"></i><?= $t('stats') ?></button></nav>
<div class="tools">
<button id="refresh" aria-label="<?= $t('reloadCatalogue') ?>" title="<?= $t('reloadCatalogue') ?>"><i data-i="refresh"></i></button>
<button id="admin" aria-haspopup="dialog" aria-label="<?= $t('MENU') ?>"><i data-i="menu"></i><span><?= $t('MENU') ?></span></button>
<button id="theme" aria-label="<?= $t('dark') ?>"><i data-i="moon"></i></button></div>
</div></header>
<main class="wrap">
<section id="catalog">
<div class="heading"><h1><?= $siteHeading ?><?php if ($shelf !== 'owned' && (isset($lists[$shelf]) || isset($customShelves[$shelf]))): ?> · <?= isset($customShelves[$shelf]) ? catalogueHtml($customShelves[$shelf]['name']) : $t(strtoupper($shelf)) ?><?php endif; ?></h1><span id="count" aria-live="polite"></span>
<?php if (isset($lists['owned'])): ?>
<div class="shelves" role="group" aria-label="<?= $t('LISTS') ?>">
<?php foreach (['owned','all'] as $key): ?>
<a href="?shelf=<?= $key ?>"<?= $shelf === $key ? ' aria-current="page"' : '' ?>><?= $t(strtoupper($key)) ?></a>
<?php endforeach ?>
</div>
<?php endif ?>
</div>
<div class="toolbar">
<div class="search"><i data-i="search"></i><input id="query" type="search" placeholder="<?= $t('search') ?>" aria-label="<?= $t('search') ?>">
<button type="button" id="clearQuery" hidden aria-label="<?= $t('CLEAR') ?> · <?= $t('search') ?>" aria-controls="query"><i data-i="close"></i></button></div>
<button id="filters" aria-expanded="false" aria-controls="panel"><i data-i="filter"></i><?= $t('filters') ?><span id="badge"></span></button>
<label class="order"><i data-i="sort"></i><select aria-label="<?= $t('sort') ?>" id="sort">
<?php
foreach ($sortFields as $field=>$label):
    $textSort = in_array($field, ['title','primedirector','primegenre','classification'], true);
    foreach ($textSort ? ['asc'=>'A–Z','desc'=>'Z–A'] : ['desc'=>'↓','asc'=>'↑'] as $direction=>$suffix):
?>
<option value="<?= $field ?>-<?= $direction ?>"><?= $suffix ?> <?= $t($label) ?></option>
<?php endforeach; endforeach; ?>
</select></label>
<div class="switch"><button id="grid" aria-label="<?= $t('grid') ?>" aria-pressed="true"><i data-i="grid"></i></button><button id="list" aria-label="<?= $t('list') ?>" aria-pressed="false"><i data-i="list"></i></button><button id="table" aria-label="<?= $t('table') ?>" aria-pressed="false"><i data-i="table"></i></button></div>
</div>
<div id="panel" hidden>
<label><?= $t('GENRE') ?><select id="genre"></select></label><label><?= $t('FORMAT') ?><select id="format"></select></label><label><?= $t('productionYear') ?><select id="year"></select></label>
<label><?= $t('releaseYear') ?><select id="releaseYear"></select></label>
<?php if ($canSeeDate): ?><label><?= $t('purchaseYear') ?><select id="purchaseYear"></select></label><?php endif ?>
<label><?= $t('ACTOR') ?> / <?= $t('ROLES') ?><input type="search" maxlength="250" id="actor" placeholder="<?= $t('name') ?>"></label>
<label><?= $t('DIRECTOR') ?><input type="search" maxlength="250" id="director" placeholder="<?= $t('name') ?>"></label>
<label><?= $t('MEDIALANGUAGES') ?><select id="audio"></select></label>
<label><?= $t('SUBTITLES') ?><select id="subtitles"></select></label>
<label><?= $t('TITLES') ?><input type="search" id="titleOnly" placeholder="<?= $t('TITLE') ?>"></label>
<label><?= $t('edition') ?><input type="search" id="editionText" placeholder="<?= $t('edition') ?>"></label>
<label><?= $t('CREDITS') ?><input type="search" maxlength="250" id="crewName" placeholder="<?= $t('name') ?>"></label>
<label><?= $t('COUNTRYOFORIGIN') ?><select id="origin"></select></label>
<label><?= $t('LOCALE') ?><select id="edition"></select></label>
<label><?= $t('RATINGS') ?><select id="classification"></select></label>
<label><?= $t('MEDIATYPE') ?><select id="medium"></select></label>
<label hidden id="editionCountLabel"><?= $t('editionCount') ?><select id="editionCount"></select></label>
<label><?= $t('PURCHASEPLACE') ?>
<?php if ($canFilterPurchase): ?>
<select id="supplier"></select>
<?php else: ?>
<select disabled><option><?= $t('placeHidden') ?></option></select>
<?php endif ?>
</label>
<?php if ($canFilterTags): ?><label><?= $t('TAGS') ?><select id="tags"></select></label><?php endif ?>
<?php if ($canFilterLocks): ?><label><?= $t('LOCK') ?><select id="locks"></select></label><?php endif ?>
<p id="searchStatus" role="status"></p>
<button id="reset"><?= $t('reset') ?></button></div>
<div id="films"></div>
<div id="empty" hidden><h2><?= $t('empty') ?></h2><button id="clear"><?= $t('clear') ?></button></div>
<button id="more" hidden><?= $t('more') ?></button>
</section>
<section id="summary" hidden></section>
<p id="error" role="alert"></p>
<noscript><?= $t('javascript') ?></noscript>
</main>
<?php require __DIR__.'/cineteca/menu.php'; ?>
<dialog id="detail" aria-labelledby="name"><button id="close" aria-label="<?= $t('CLOSE') ?>"><i data-i="close"></i></button><div id="info"></div></dialog>
<dialog id="person" aria-labelledby="personName">
<button id="returnFilm">‹ <?= $t('backFilm') ?></button>
<div id="personHeader"></div><div id="works" aria-live="polite"></div>
</dialog>
<dialog id="zoom" aria-label="<?= $t('DVDCOVER') ?>"><button id="shrink"><?= $t('CLOSE') ?></button><div id="large"></div></dialog>
</body></html>
