<?php
// Both entry points authenticate before handing off to the global-scope importer.
if (!defined('IN_SCRIPT') || !defined('DVD_IMPORT_READY')) exit;

if (isset($NoImage))
    $forumuser = '';
if ($action == 'CompleteUpdate') {
    $delete = 1;
    $UpdateLast = UpdateUpdateLast();
}
$remove_missing = true;     // default to not doing partial updates
if ($inbrowser) {
    if (!isset($remove_missing_fromui))
        $remove_missing = false;
// $db_fast_update is set from localsiteconfig. $db_fast_update_fromui is initially set by $db_fast_update
// If _fromui is the same as _update then this does nothing. If it is different, it is an override from
// SmartUpdater, and this overrides.
    if (isset($db_fast_update_fromui))
        $db_fast_update = true;
    else
        $db_fast_update = false;
}
if ($LeaveMissing)
    $remove_missing = false;

require_once __DIR__.'/incupdate.php';
HandleOutOfDateSchema($outputtext);
if ($action == 'UpdateStats') {
    $UpdateLast['Offset'] = -2;
}
ProcessXMLCollection($outputtext);
DebugSQL($db, "$action");
exit;
