<?php
if (!defined('DVD_NOTES_REQUEST')) {
    http_response_code(404);
    exit;
}

header('Cache-Control: private, no-store');
if (!$showPersonalNotes) {
    http_response_code(403);
    exit;
}
if (!is_string($mediaid ?? null) || $mediaid === '') {
    http_response_code(404);
    exit;
}

// Old iframe URLs carry no shelf. Check All first, then visible custom lists.
[$lists, $scope] = catalogueVisibility();
$id = $db->sql_escape($mediaid);
$query = "SELECT notes FROM $DVD_TABLE WHERE id='$id'";
$row = libraryRows("$query AND ".$lists['all']." AND $scope")[0] ?? null;
if (!$row) {
    $allowTabs = in_array($searchtags, [0,1,'0','1'], true)
        || in_array($displaytags, [0,1,'0','1'], true);
    $shelves = catalogueShelves($scope, $allowTabs, $mediaid);
    if ($shelves) {
        $condition = reset($shelves)['where'];
        $row = libraryRows("$query AND $condition")[0] ?? null;
    }
}
if (!$row) {
    http_response_code(404);
    exit;
}

header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'self'");
header('Content-Type: '.($DisplayNotesAsHTML ? 'text/html' : 'text/plain').'; charset=UTF-8');
echo str_replace($AlwaysRemoveFromNotes, '', $row['notes'] ?? '');
