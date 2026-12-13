<?php
if (!defined('IN_SCRIPT')) exit;

// Keep exact matches first, including newly generated thumbnails. Only scan
// after a miss, once per directory per request. Never persist catalogue data.
function findfilecase($dir, $name) {
    static $indexes = [];
    if ($dir === '') return '';
    $dir = rtrim($dir, '/').'/';
    if (file_exists($dir.$name)) return $name;
    if (!isset($indexes[$dir])) {
        if (!is_dir($dir) || !($handle = @opendir($dir))) return '';
        $indexes[$dir] = [];
        while (($file = readdir($handle)) !== false) {
            if ($file !== '.' && $file !== '..')
                $indexes[$dir][strtolower($file)] ??= $file;
        }
        closedir($handle);
    }
    $key = strtolower($name);
    if (!isset($indexes[$dir][$key])) return '';
    // Preserve the original preference when multiple case variants exist.
    foreach ([$key, strtoupper($name), $indexes[$dir][$key]] as $candidate) {
        if (file_exists($dir.$candidate)) return $candidate;
    }
    return '';
}

// This finds an existing file in the images/thumbnails directory, in a case-insensitive way
// If it can't, it tries to create one, using the original name. It returns the actual name
// that is either created, or found. If no file is created or found, then it returns an empty string.

function real_find_a_file($id, $isfront, $checkthumb=true, $acquire=true) {
global $img_physpath, $thumbnails;

    $name = $id . (($isfront)? 'f': 'b') . '.jpg';
    $dir = $img_physpath;
    if ($checkthumb)
        $dir .= $thumbnails.'/';
    if (is_readable($dir.$name)) return $name;
    $match = findfilecase($dir, $name);
    if ($match !== '') return is_readable($dir.$match) ? $match : '';
    if ($checkthumb && $acquire) {
        AcquireAThumbnail($name);
        if (is_readable($dir.$name)) return $name;
    }
    return '';
}

function find_a_file($id, $isfront, $checkthumb=true, $acquire=true) {
global $try_prev3_images;

    $ret = real_find_a_file($id, $isfront, $checkthumb, $acquire);
    if ($ret == '' && $try_prev3_images && $id[0] != 'I' && $id[0] != 'M') {
        $locale = '';
        $EANUPC = $id;
        if (strpos($id, '.') !== false)
            list($EANUPC, $locale) = explode('.', $id);
        if ($locale != '') $locale = ".$locale";
        if (strlen($EANUPC) == 13)
            $ret = real_find_a_file(substr($EANUPC, 1, 12).$locale, $isfront, $checkthumb, $acquire);
        else if (strlen($EANUPC) == 12)
            $ret = real_find_a_file(substr($EANUPC, 1, 10).$locale, $isfront, $checkthumb, $acquire);
    }
    return($ret);
}

// Catalogue requests only look up existing files. They never generate thumbnails.
function catalogueCoverUrl($id, $front, $thumbnail=false) {
    global $getimages, $img_webpathf, $img_webpathb, $thumbnails;
    if ($getimages <= 0 || !preg_match('/^[a-zA-Z0-9._-]+$/D', $id)) return '';
    $base = $front ? $img_webpathf : $img_webpathb;
    if ($getimages == 3) return $thumbnail ? '' : $base.$id.($front ? 'f.jpg' : 'b.jpg');
    $name = find_a_file($id, $front, $thumbnail, false);
    return $name === '' ? '' : $base.($thumbnail ? $thumbnails.'/' : '').$name;
}
