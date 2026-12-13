<?php
if (!defined('IN_SCRIPT')) exit;
    if (is_readable('upload.php') || $allowupdate || (is_readable(dirname(__DIR__).'/import/imagedata.php') && $forumuser && $collectionurl)) echo<<<EOT
    momItems[num++]=["$lang[ADMIN]"]

EOT;

    if (!isset($ii_ignorelocked))
        $ii_ignorelocked = false;
    if (!isset($locale))
        $locale = "en";
//  if (is_readable(dirname(__DIR__).'/import/imagedata.php') && $forumuser && $collectionurl) echo <<<EOT
//  momItems[num++]=["$lang[IMAGE]", "http://dvdaholic.me.uk/ii/index.php?user=$forumuser&locked=$ii_ignorelocked&lang=$locale", "_new"]
//  momItems[num++]=["$lang[IMAGEUSERS]", "$ImageUserURL", "entry"]
//
//EOT;
    if (is_readable('upload.php')) {
        echo <<<EOT
    momItems[num++]=["$lang[UPLOADM]", "$PHP_SELF?action=upload", "_top", 1, "no"]
    momItems[num++]=["$lang[UPDATE]", "$PHP_SELF?action=update", "_top", 1]

EOT;
    }
    else {
        if ($allowupdate) echo <<<EOT
    momItems[num++]=["$lang[UPDATE]", "$PHP_SELF?action=update", "_top"]

EOT;
    }
