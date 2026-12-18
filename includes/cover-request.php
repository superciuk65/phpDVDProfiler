<?php
if (!defined('DVD_COVER_REQUEST') || !is_string($mediaid ?? null)
    || !preg_match('/^[a-zA-Z0-9._+-]+$/D', $mediaid)) {
    http_response_code(404);
    exit;
}

if ($action === 'GimmeAFrontThumb') {
    $side = ($side ?? '') === 'b' ? 'b' : 'f';
    GimmeAThumb($mediaid, $side, is_scalar($bannertype ?? null) ? $bannertype : '');
    DebugSQL($db, $action);
    exit;
}

if ($action == 'image') {
    DiscourageAbuse($RefuseBots);
    $TheTitle = $lang['DVDCOVER'];
    $res = $db->sql_query("SELECT title, originaltitle, description, custommediatype FROM $DVD_TABLE WHERE id='".$db->sql_escape($mediaid)."'") or die($db->sql_error());
    $dat = $db->sql_fetchrow($res);
    $db->sql_freeresult($res);
    if (!$dat || !is_string($img ?? null) || $img === '' || $getimages <= 0) {
        http_response_code(404);
        exit;
    }
    // Accept only local or configured remote covers belonging to this profile.
    $filename = '';
    foreach (['f'=>$img_webpathf, 'b'=>$img_webpathb] as $suffix=>$base) {
        $candidate = $getimages == 3 ? $mediaid.$suffix.'.jpg'
            : find_a_file($mediaid, $suffix === 'f', false, false);
        if ($candidate !== '' && $img === $base.$candidate) {
            $filename = $candidate;
            break;
        }
    }
    if ($filename === '') {
        http_response_code(404);
        exit;
    }
    $img = catalogueHtml($img);
    if ($dat['title'] != '') {
        FormatTheTitle($dat);
        $TheTitle = fix1252(htmlspecialchars($dat['title'], ENT_COMPAT, 'UTF-8'));
    }

    $hdlogo = '';
    if ($AddHDLogos && $getimages != 3) {
        $type = is_numeric($mtype ?? 0) ? (int)($mtype ?? 0) : 0;
        $ban = $MediaTypes[$type < 0 ? $dat['custommediatype'] : $type]['Banner'] ?? '';
        if ($ban !== '') {
            $width = @getimagesize($img_physpath.$filename)[0] ?? 0;
            $ban = catalogueHtml($ban);
            if ($width) $hdlogo = "<img width=\"$width\" src=\"$ban\" border=0 alt=\"$TheTitle\" title=\"$TheTitle\"/><br>";
        }
    }

    $whattodo = catalogueHtml($mobilepage).'?classic=1&amp;action=show&amp;mediaid='.rawurlencode($mediaid);
    if ($popupimages)
        $whattodo = "javascript:window.close()";
    header('Content-Type: text/html; charset="UTF-8";');
    echo <<<EOT
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
<META HTTP-EQUIV="Content-Type" CONTENT="text/html; CHARSET=UTF-8">
<title>CoverScan</title>
<link rel=stylesheet type="text/css" href="format.css.php">
<link rel="SHORTCUT ICON" href="$iconPath/favicon.ico">
<link rel="icon" type="image/png" href="$iconPath/favicon-192x192.png" sizes="192x192">
<link rel="apple-touch-icon" sizes="180x180" href="$iconPath/apple-touch-icon-180x180.png">
</head>
<body onLoad="self.focus();">
<table width="95%" style="vertical-align:middle; height:100%;" cellpadding=0 cellspacing=0>
<tr><td class=bgd>
    <div align=center>
    <a href="$whattodo">$hdlogo<img src="$img" title="$TheTitle" alt="$TheTitle" border=0></a>
    </div>
</td>
</tr>
</table>
$endbody
</html>

EOT;
    DebugSQL($db, "$action");
    exit;
}
