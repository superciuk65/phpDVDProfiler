<?php
if (!defined('DVD_CATALOGUE_UPDATE')) exit;
// The modern form accepts only explicit update options. global.php extracts request
// variables into the global namespace, so discard everything else before bootstrap.
header('Content-Type: text/plain; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
function catalogueReject($status) {
    http_response_code($status);
    exit;
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','POST'], true)) catalogueReject(405);
$catalogueRoute = $_SERVER['HTTP_X_CATALOGUE'] ?? '';
if (!in_array($catalogueRoute, ['update','upload'], true)) catalogueReject(403);
session_name('dvdCatalogueUpdate');
if (!session_start([
    'cookie_httponly'=>true, 'cookie_samesite'=>'Strict',
    'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_only_cookies'=>true, 'use_strict_mode'=>true
])) catalogueReject(503);
header('Cache-Control: no-store');
if ($catalogueRoute === 'upload' && !is_readable(dirname(__DIR__).'/upload.php')) catalogueReject(404);
if ($catalogueRoute === 'update' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    echo $_SESSION['csrf'];
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')))
    catalogueReject(403);
// Photo grants live in the CSRF session. Release the lock before TMDB I/O.
$settingsToken=$_POST['auth_session'] ?? '';
$remember=($_POST['rememberSettings'] ?? '')==='1';
if ($catalogueRoute!=='update' || (($_POST['source'] ?? '')!=='photos' && !$remember && $settingsToken==='')) session_write_close();
if (!$_POST && !$_FILES && !empty($_SERVER['CONTENT_LENGTH'])) catalogueReject(413);
// Optional plug-in owns its form and authentication. Never route its fields
// through the global request extractor or the built-in XML importer.
if ($catalogueRoute === 'upload') {
    $pluginFields = $_POST;
    $pluginAction = $_SERVER['REQUEST_METHOD'] === 'GET' ? 'upload' : ($pluginFields['action'] ?? '');
    if (!in_array($pluginAction, ['upload','uploadxml'], true)) catalogueReject(400);
    $_GET = $_POST = [];
    if ($_SERVER['REQUEST_METHOD'] === 'GET') $_GET['action'] = $pluginAction;
    else $_POST['action'] = $pluginAction;
    define('IN_SCRIPT', 1);
    require_once dirname(__DIR__).'/global.php';
    $action = $pluginAction;
    CheckOutOfDateSchema($action);
    if ($action !== $pluginAction) catalogueReject(503);
    $_POST = $pluginFields;
    require dirname(__DIR__).'/upload.php';
    exit;
}
$catalogueSource = $_POST['source'] ?? '';
if (!in_array($catalogueSource, ['settingsLogout','photos','device','server','privacyRead','privacySave','privacyRestore',
    'diagnostics','brandIcon','brandRead','brandSave','brandRestore'], true)) catalogueReject(400);
$photoInput = array_intersect_key($_POST, array_flip(['op','resume','batch','film','ticket','kind','bulk','after','min','q','person','ref','candidate','media','image']));
$privacyInput = $_POST['visibility'] ?? null;
// Appearance fields stay out of the global request extractor.
$brandInput = ['format'=>$_POST['format'] ?? null, 'reset'=>$_POST['reset_icon'] ?? null, 'name'=>$_POST['brand_name'] ?? null, 'logo'=>$_POST['brand_logo'] ?? null,
    'appIcon'=>$_POST['app_icon'] ?? '', 'file'=>$_FILES['brand_file'] ?? null];
if (!str_starts_with($catalogueSource, 'brand') && isset($_FILES['brand_file'])) catalogueReject(400);
$_GET = [];
$_POST = array_intersect_key($_POST, array_flip(['auth_login','auth_pass','complete','remove_missing_fromui']));
foreach ($_POST as $value) if (!is_string($value)) catalogueReject(400);
$_POST['action'] = 'update';
if ($catalogueSource==='photos') define('DVD_PHOTO_REQUEST',true);
define('IN_SCRIPT', 1);
require_once dirname(__DIR__).'/global.php';
if (!$inbrowser || !webUpdatesEnabled())
    catalogueReject(403);
$basic = !$force_formlogin && preg_match('/Apache/i', $_SERVER['SERVER_SOFTWARE'] ?? '');
$login = $basic ? ($_SERVER['PHP_AUTH_USER'] ?? '') : ($_POST['auth_login'] ?? '');
$password = $basic ? ($_SERVER['PHP_AUTH_PW'] ?? '') : ($_POST['auth_pass'] ?? '');
function photoGrantBinding(string $token): string {
    global $update_login,$update_pass,$basic;
    return hash_hmac('sha256',serialize([__DIR__,$update_login,$update_pass,
        defined('DVD_HASHED_UPDATE_PASSWORD'),$basic,$_SESSION['csrf']]),$token);
}

$settingsAllowed=!$basic && catalogueSettingsConnection();
$settingsAuthorized=false;
if ($settingsToken!=='') {
    if (!$settingsAllowed || !is_string($settingsToken) || !preg_match('/^[a-f0-9]{64}$/D',$settingsToken)
        || !(str_starts_with($catalogueSource,'privacy') || str_starts_with($catalogueSource,'brand')
          || $catalogueSource==='diagnostics' || $catalogueSource==='settingsLogout' || ($catalogueSource==='photos' && ($photoInput['op'] ?? '')==='open'))) catalogueReject(401);
    $grant=$_SESSION['settingsGrant'] ?? [];
    if (!hash_equals($grant['binding'] ?? '',photoGrantBinding($settingsToken))) catalogueReject(401);
    if ($catalogueSource==='settingsLogout') {
        unset($_SESSION['settingsGrant'],$_SESSION['photoGrants']);
        session_write_close();
        exit;
    }
    if ($grant['expires']<=time() || $grant['idle']<=time()) catalogueReject(401);
    $_SESSION['settingsGrant']['idle']=time()+1800;
    $settingsAuthorized=true;
}
if ($catalogueSource==='settingsLogout') catalogueReject(401);
$photoAuthStart=hrtime(true);
$photoAuthorized=false;
if ($catalogueSource==='photos') {
    if (!cataloguePhotosEnabled()) catalogueReject(403);
    if ($WeCannotContinue) catalogueReject(503);
    $now=time();
    $op=$photoInput['op'] ?? '';
    $grants=$_SESSION['photoGrants'] ?? [];
    foreach ($grants as $id=>$grant) {
        if ($grant['expires']<=$now || $grant['idle']<=$now) unset($grants[$id]);
    }
    $_SESSION['photoGrants']=$grants;
    if (isset($_SERVER['HTTP_X_PHOTO_TOKEN'])) {
        $token=$_SERVER['HTTP_X_PHOTO_TOKEN'];
        if (!preg_match('/^[a-f0-9]{64}$/D',$token) || $op==='open') catalogueReject(401);
        $id=hash('sha256',$token);
        if (!isset($grants[$id]) || !hash_equals($grants[$id]['binding'],photoGrantBinding($token))) {
            unset($_SESSION['photoGrants'][$id]);
            catalogueReject(401);
        }
        if ($op==='close') {
            unset($_SESSION['photoGrants'][$id]);
            session_write_close();
            http_response_code(204);
            exit;
        }
        $_SESSION['photoGrants'][$id]['idle']=$now+900;
        $photoAuthorized=true;
    }
}
if (!$settingsAuthorized && !$photoAuthorized && !updateCredentialsMatch($login,$password)) {
    if ($basic) header('WWW-Authenticate: Basic realm="phpDVDprofiler Update"');
    catalogueReject(401);
}
if ($catalogueSource==='photos') {
    if ($op==='open') {
        // Require an independent in-memory secret even when the cookie is shared.
        $token=bin2hex(random_bytes(32));
        $grants[hash('sha256',$token)]=['binding'=>photoGrantBinding($token),'expires'=>$now+7200,'idle'=>$now+900];
        $_SESSION['photoGrants']=array_slice($grants,-4,null,true);
        if (!session_write_close()) catalogueReject(503);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['token'=>$token]);
        exit;
    }
    session_write_close();
    $photoAuthMs=(hrtime(true)-$photoAuthStart)/1000000;
    try {
        require dirname(__DIR__).'/includes/catalogue-portraits.php';
        require __DIR__.'/catalogue-photos.php';
    } catch (Throwable $failure) {
        http_response_code(500);
        header('Content-Type: application/json');
        $reply=['error'=>'hosting'];
        if (defined('PHPDVD_PHOTO_DIAGNOSTICS') && PHPDVD_PHOTO_DIAGNOSTICS===true) {
            $ref=bin2hex(random_bytes(6));
            $operation=in_array($op,['coverage','film','films','inventory','deepFilm','deepFilms','portraits','deep'],true)?$op:'other';
            $type=$failure instanceof mysqli_sql_exception?'database':($failure instanceof Error?'runtime':'exception');
            $location=basename($failure->getFile()).':'.$failure->getLine();
            if ($failure instanceof mysqli_sql_exception) {
                $location.=' errno='.(int)$failure->getCode();
                foreach ($failure->getTrace() as $frame) {
                    $file=basename($frame['file'] ?? '');
                    if (preg_match('/^catalogue-photo[a-z-]*\.php$/D',$file)) {
                        $location.=' caller='.$file.':'.(int)($frame['line'] ?? 0);
                        break;
                    }
                }
            }
            error_log("phpDVDProfiler photos $ref $operation $type $location");
            $reply['reference']=$ref;
        }
        echo json_encode($reply);
        exit;
    }
    exit;
}
$sessionReply=[];
if ($catalogueSource==='privacyRead' && $remember && !$settingsAuthorized && $settingsAllowed && !$WeCannotContinue) {
    $secret=bin2hex(random_bytes(32));
    $_SESSION['settingsGrant']=['binding'=>photoGrantBinding($secret),'expires'=>time()+7200,'idle'=>time()+1800];
    $sessionReply=['session'=>$secret];
}
if (session_status()===PHP_SESSION_ACTIVE && !session_write_close()) catalogueReject(503);
if ($catalogueSource==='diagnostics') {
    if ($WeCannotContinue) catalogueReject(503);
    require __DIR__.'/catalogue-diagnostics.php';
    exit;
}
if (str_starts_with($catalogueSource, 'brand')) {
    require __DIR__.'/catalogue-brand.php';
    exit;
}
if (str_starts_with($catalogueSource, 'privacy')) {
    if ($WeCannotContinue) catalogueReject(503);
    if ($catalogueSource === 'privacySave') {
        // Fixed order: purchase place, price, tag search, tag display, notes, location, slot, optional purchase date.
        if (!is_string($privacyInput) || !preg_match('/^[012][12][012][012][12]{3}[012]?$/D', $privacyInput))
            catalogueReject(400);
        $sql = "INSERT INTO $DVD_PROPERTIES_TABLE (property,value) VALUES ('CataloguePrivacyV1','$privacyInput')
                ON DUPLICATE KEY UPDATE value='$privacyInput'";
        if (!$db->sql_query($sql, 0, true)) catalogueReject(503);
        $privacySettings = array_map('intval', str_split($privacyInput));
        $privacySaved = true;
    } elseif ($catalogueSource === 'privacyRestore') {
        if (!$db->sql_query("DELETE FROM $DVD_PROPERTIES_TABLE WHERE property='CataloguePrivacyV1'", 0, true))
            catalogueReject(503);
        $privacySettings = $privacyDefaults;
        $privacySaved = false;
    }
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['values'=>$privacySettings, 'saved'=>$privacySaved]+$sessionReply);
    exit;
}
$action = 'update';
CheckOutOfDateSchema($action);
if (!empty($_POST['complete'])) $action = 'CompleteUpdate';
$authorized = true;
if ($db_fast_update) $db_fast_update_fromui = 'on';

if ($catalogueSource === 'device') {
    require dirname(__DIR__).'/import/device.php';
} elseif ($_FILES) {
    catalogueReject(400);
}
define('DVD_CATALOGUE_REPORT', true);
define('DVD_IMPORT_READY', true);
require dirname(__DIR__).'/import/run.php';
