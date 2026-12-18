<?php
if (PHP_SAPI !== 'cli') {
    exit;
}

function compareMessages($english, $italian, $path = '') {
    foreach ($english as $key => $source) {
        $name = $path . '/' . $key;
        if (!isset($italian[$key])) {
            throw new RuntimeException("Missing Italian translation $name");
        }
        $target = $italian[$key];
        if (is_array($source)) {
            compareMessages($source, $target, $name);
            continue;
        }
        preg_match_all('/%[sd]/', $source, $expected);
        preg_match_all('/%[sd]/', $target, $actual);
        if ($expected !== $actual || ($source !== '' && $target === '')) {
            throw new RuntimeException("Invalid Italian translation $name");
        }
    }
}

$TopX = 10;
$xmlfile = 'demo.xml';
$xmldir = 'demo';
$dbname = 'test';
$language_override = '';
$allowlocale = true;
$locale = 'en';
$_COOKIE['locale'] = 'it';
require __DIR__.'/../../languages/en.php';
$english = $lang;
$lang = [];
require __DIR__.'/../../includes/locale.php';
compareMessages($english, $lang);
require __DIR__.'/../../includes/php-8.1-strftime.php';
$date = PHP81_BC\strftime($lang['DATEFORMAT'], strtotime('2024-03-15 12:00'), $lang['__strftime_locale']);
if ($locale !== 'it' || $lang['PREFS']['LOCALE']['it'] !== 'Italiano' || $date !== '15 marzo 2024') {
    throw new RuntimeException('Italian locale selection or date formatting failed');
}
