<?php
// Compatibility entry for index.php imports. Keep browser authentication here.
if (!defined('DVD_IMPORT_REQUEST')) {
    http_response_code(404);
    exit;
}

if ($action == 'smallupdate') {
    $LeaveMissing = true;
    $action = 'update';
}

if ($action == 'update') {
    if (isset($complete) && $complete) {
        $action = "CompleteUpdate";
    }
}

if ($action == 'update' || $action == 'CompleteUpdate' || $action == 'UpdateStats') {
// This allows this to be used from the command-line if desired
    if ($inbrowser) {
        $authorized = false;
        if ($force_formlogin==0 &&
            isset($_SERVER["SERVER_SOFTWARE"]) &&
            preg_match('/Apache/i', $_SERVER['SERVER_SOFTWARE'])) {
// Do Basic HTTP authentification on Apache servers
            if (!isset($PHP_AUTH_USER) ||
                (($PHP_AUTH_USER != $update_login) ||
                 !updatePasswordMatches($PHP_AUTH_PW ?? null))) {
// If empty or incorrect, send header causing dialog box to appear
                header('WWW-Authenticate: Basic realm="phpDVDprofiler Update"');
                header('HTTP/1.0 401 Unauthorized');
                echo 'Authorization Required.';
                exit;
            }
            else {
                $authorized = true;
            }
        }
        else {
// Do form based authentification on all other servers
            $badlogin = !isset($_POST['auth_login']) ||
                     (($_POST['auth_login'] != $update_login) ||
                      !updatePasswordMatches($_POST['auth_pass'] ?? null));
            $showdb = ($db_fast_update)? 'checked': '';
            $showcheck = ($RemoveChecked)? 'checked': '';
            $allowremove = '';
            if ($LeaveMissing) {
                $allowremove = 'disabled';
                $showcheck = '';
            }
            if ($badlogin) {
// If empty or incorrect, send login form
                if ($_SERVER['REQUEST_METHOD'] == 'GET') {
                    $OnloadStyle = 'UpdateLoaded();';
                    $JavascriptOnerr = '<script type="text/javascript" src="JavascriptOnerr.js"></script>'."\n";
                    $Javascript = '<script type="text/javascript" src="SmartUpdater.js.php"></script>'."\n";
                    $SubmitButton = '<input type="button" id="SubmitLogin" name="SubmitLogin" value="' . $lang['UPDATE'] . '" onClick="SubmitClicked()">';
                    if ($UpdateDebug)
                        $SubmitButton = '<input type="button" value="Force Halt" onClick="ForceHalt();"><input type="button" id="DebugButton" name="DebugButton" value="Debug" onClick="DebugEntry();">'.$SubmitButton;
                    $Action = 'phpaction';
                    $OutputAreas = '<div id="statushere"></div>'."\n"
                        .'<div style="display:none"><iframe id="writehere" src="#"></iframe></div>'."\n"
                        .'<div id="outputhere" style="border:1px solid black; overflow:auto; width:99%; height:75%"></div>'."\n";
                    if ($SubmitOldStyle) {
                        $OnloadStyle = 'document.LoginForm.auth_login.focus();';
                        $JavascriptOnerr = '';
                        $Javascript = '';
                        $SubmitButton = '<input type="submit" id="SubmitLogin" name="SubmitLogin" value="' . $lang['UPDATE'] . '">';
                        $Action = 'action';
                        $OutputAreas = '';
                    }
                    @header('Content-Type: text/html; charset="UTF-8";');
                    echo <<<EOT
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
<META HTTP-EQUIV="Content-Type" CONTENT="text/html; CHARSET=UTF-8">
<title>$lang[IMPORTTITLE]</title>
<link rel="stylesheet" type="text/css" href="format.css.php">
<link rel="SHORTCUT ICON" href="$iconPath/favicon.ico">
<link rel="icon" type="image/png" href="$iconPath/favicon-192x192.png" sizes="192x192">
<link rel="apple-touch-icon" sizes="180x180" href="$iconPath/apple-touch-icon-180x180.png">
$JavascriptOnerr$Javascript</head>
<body class=f6 onLoad="$OnloadStyle">
<form class=f1 name="LoginForm" id="LoginForm" action="$PHP_SELF" method="POST">
<input type=hidden name="$Action" value="$action">
$lang[LOGIN]<input type=text id=auth_login name=auth_login size=10>
$lang[PASSWORD]<input type=password id=auth_pass name=auth_pass size=10>
$lang[COMPLETE]<input type=checkbox id=complete name=complete><br>
<smallest>$lang[REMOVE]<input type=checkbox $allowremove $showcheck id=remove_missing_fromui name=remove_missing_fromui></smallest><br>
<input style="display:none" type="checkbox" id="db_fast_update_fromui" name="db_fast_update_fromui" $showdb>
$SubmitButton
</form>
$OutputAreas$endbody
EOT;
                }
                else {
                    header("HTTP/1.0 401 Bad Username/Password", true, 401);
                    $str = '<div id="phpdvd_notice" style="display:none">401</div>';
                    $str .= 'Bad Username/Password.';
                    echo "$str$eoln";
                }
                exit;
            }
            else {
                $authorized = true;
            }
        }
    }
    define('DVD_IMPORT_READY', true);
    require __DIR__.'/run.php';
}
