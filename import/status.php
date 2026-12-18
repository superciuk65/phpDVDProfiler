<?php
if (!defined('DVD_IMPORT_STATUS')) {
    http_response_code(404);
    exit;
}

SendNoCacheHeaders();
if ($action == 'HealthCheck') {
    // Older SmartUpdater clients used GET. Never mix credential sources.
    $credentials = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? $_POST : $_GET;
    $badlogin = !is_string($credentials['auth_login'] ?? null)
        || $credentials['auth_login'] !== (string)$update_login
        || !updatePasswordMatches($credentials['auth_pass'] ?? null);
    if ($inbrowser && $badlogin) {
        header("HTTP/1.0 401 Bad Username/Password", true, 401);
        $str = '<div id="phpdvd_notice" style="display:none">401</div>Bad Username/Password.';
        echo "$str$eoln";
        exit;
    }
    $res = $db->sql_query("SELECT CONNECTION_ID() AS Id") or die($db->sql_error());
    $row = $db->sql_fetchrow($res);
    $db->sql_freeresult($res);
    $db->sql_query("UPDATE $DVD_PROPERTIES_TABLE SET value='0||0|0|0|0|$row[Id]' WHERE property='CurrentPosition'") or die($db->sql_error());
    unset($row);
    ModifyTables('ENABLE');
    DebugSQL($db, "$action");
    $action = 'UpdateStatus';   // while this looks hackish, it prevents having to duplicate code
}

if ($action == 'UpdateStatus') {
    if (!is_scalar($QueryNumber ?? null))
        $QueryNumber = 'NoQueryNumber';
    // Only the progress query may read an uncommitted checkpoint.
    $db->sql_query("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED") or die($db->sql_error());
    $result = $db->sql_query("SELECT value FROM $DVD_PROPERTIES_TABLE WHERE property='CurrentPosition'", 0, true);
    $row = $db->sql_fetchrow($result);
    $db->sql_freeresult($result);
    $UpdateStatus = $row !== false ? '*' . str_replace('|', '*', $row['value']) . '*' : '';
    $found = 'false';
    if (preg_match('/\*([^\*]*)\*$/', $UpdateStatus, $matches) == 1) {
        $RunningID = $matches[1];
        if ($RunningID < 0)
            $RunningID *= -1;
        $result = $db->sql_query("SHOW PROCESSLIST", 0, true);
        while ($row = $db->sql_fetchrow($result)) {
            if ($row['Id'] == $RunningID) {
                $found = 'true';
                break;
            }
        }
        $db->sql_freeresult($result);
    }
    echo "$QueryNumber-UpdateStatus:Status=$UpdateStatus:$found\n\n";
    DebugSQL($db, "$action");
    exit;
}

if ($action == 'info') {
    $thedatetime = date('Y-m-d-H:i:s', GetLastUpdateTime('LastUpdate'));
    echo "phpDVDProfiler:Version=$VersionNum|XML:Version=$thedatetime|MySQL:Version=".MySQLVersion()."|PHP:Version=".phpversion()."\n\n";
    DebugSQL($db, "$action");
    exit;
}
