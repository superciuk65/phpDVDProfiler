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
if (($_SERVER['HTTP_X_CATALOGUE'] ?? '') !== 'update') catalogueReject(403);
session_name('dvdCatalogueUpdate');
if (!session_start([
    'cookie_httponly'=>true, 'cookie_samesite'=>'Strict',
    'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_only_cookies'=>true, 'use_strict_mode'=>true
])) catalogueReject(503);
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    echo $_SESSION['csrf'];
    exit;
}
if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))
    catalogueReject(403);
session_write_close();
if (!$_POST && !$_FILES && !empty($_SERVER['CONTENT_LENGTH'])) catalogueReject(413);
$catalogueSource = $_POST['source'] ?? '';
if (!in_array($catalogueSource, ['device','server','privacyRead','privacySave','privacyRestore'], true)) catalogueReject(400);
$privacyInput = $_POST['visibility'] ?? null;
$_GET = [];
$_POST = array_intersect_key($_POST, array_flip(['auth_login','auth_pass','complete','remove_missing_fromui']));
foreach ($_POST as $value) if (!is_string($value)) catalogueReject(400);
$_POST['action'] = 'update';
define('IN_SCRIPT', 1);
require_once dirname(__DIR__).'/global.php';
if (!$allowupdate || !$inbrowser || (string)$update_login === '' || (string)$update_pass === '')
    catalogueReject(403);
$basic = !$force_formlogin && preg_match('/Apache/i', $_SERVER['SERVER_SOFTWARE'] ?? '');
$login = $basic ? ($_SERVER['PHP_AUTH_USER'] ?? '') : ($_POST['auth_login'] ?? '');
$password = $basic ? ($_SERVER['PHP_AUTH_PW'] ?? '') : ($_POST['auth_pass'] ?? '');
if (!hash_equals((string)$update_login, $login) || !updatePasswordMatches($password)) {
    if ($basic) header('WWW-Authenticate: Basic realm="phpDVDprofiler Update"');
    catalogueReject(401);
}
if (str_starts_with($catalogueSource, 'privacy')) {
    if ($WeCannotContinue) catalogueReject(503);
    if ($catalogueSource === 'privacySave') {
        // Fixed order: purchase place, price, tag search, tag display, notes, location, slot.
        if (!is_string($privacyInput) || !preg_match('/^[012][12][012][012][12]{3}$/D', $privacyInput))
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
    echo json_encode(['values'=>$privacySettings, 'saved'=>$privacySaved]);
    exit;
}
if ($basic) {
    $PHP_AUTH_USER = $login;
    $PHP_AUTH_PW = $password;
}
if ($db_fast_update) $db_fast_update_fromui = 'on';

if ($catalogueSource === 'device') {
    require dirname(__DIR__).'/import/device.php';
} elseif ($_FILES) {
    catalogueReject(400);
}
define('DVD_CATALOGUE_REPORT', true);
require dirname(__DIR__).'/index.php';
