<?php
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
if (!in_array($catalogueSource, ['device','server'], true)) catalogueReject(400);
$_GET = [];
$_POST = array_intersect_key($_POST, array_flip(['auth_login','auth_pass','complete','remove_missing_fromui']));
foreach ($_POST as $value) if (!is_string($value)) catalogueReject(400);
$_POST['action'] = 'update';
define('IN_SCRIPT', 1);
require_once 'global.php';
if (!$allowupdate || !$inbrowser || (string)$update_login === '' || (string)$update_pass === '')
    catalogueReject(403);
$basic = !$force_formlogin && preg_match('/Apache/i', $_SERVER['SERVER_SOFTWARE'] ?? '');
$login = $basic ? ($_SERVER['PHP_AUTH_USER'] ?? '') : ($_POST['auth_login'] ?? '');
$password = $basic ? ($_SERVER['PHP_AUTH_PW'] ?? '') : ($_POST['auth_pass'] ?? '');
if (!hash_equals((string)$update_login, $login) || !updatePasswordMatches($password)) {
    if ($basic) header('WWW-Authenticate: Basic realm="phpDVDprofiler Update"');
    catalogueReject(401);
}
if ($basic) {
    $PHP_AUTH_USER = $login;
    $PHP_AUTH_PW = $password;
}
if ($db_fast_update) $db_fast_update_fromui = 'on';

function validCatalogueXml($path) {
    $previous = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $reader = new XMLReader();
    $profiles = 0;
    try {
        if (!$reader->open($path, null, LIBXML_NONET)) return false;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::DOC_TYPE) return false;
            if ($reader->nodeType !== XMLReader::ELEMENT) continue;
            if ($reader->depth === 0 && $reader->name !== 'Collection') return false;
            if ($reader->depth === 1) {
                if ($reader->name !== 'DVD') return false;
                $profiles++;
            }
        }
        return $profiles > 0 && !libxml_get_last_error();
    } finally {
        $reader->close();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}

if ($catalogueSource === 'device') {
    if (!empty($UpdateLast['Offset']) || !empty($UpdateLast['Total'])) catalogueReject(409);
    $file = $_FILES['collectionXml'] ?? [];
    if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true))
        catalogueReject(413);
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) ||
        !preg_match('/\.xml$/iD', $file['name']) || !$file['size']) catalogueReject(422);
    if ($file['size'] > 256 * 1024 * 1024) catalogueReject(413);
    $path = realpath($file['tmp_name']);
    $public = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if (!$path || !$public || str_starts_with(strtolower($path), strtolower(rtrim($public, '/\\').DIRECTORY_SEPARATOR)) ||
        !class_exists('XMLReader')) catalogueReject(503);
    if (!validCatalogueXml($path)) catalogueReject(422);
    // Keep PHP's private request file. PHP removes it even on exit or rollback.
    $xmldir = '';
    $UpdateLast = UpdateUpdateLast();
    $xmlfile = $path;
    ob_start(static fn($text) => str_replace($path, 'collection.xml', $text));
} elseif ($_FILES) {
    catalogueReject(400);
}
define('DVD_CATALOGUE_REPORT', true);
require 'index.php';
