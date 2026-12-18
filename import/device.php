<?php
if (!defined('IN_SCRIPT')) exit;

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
