<?php
//  **** LOCALE Settings ****
//
// This code tries to set the appropriate locale for the chosen language. Sadly, this sort
// of thing is not well-specified. The code below tries to set the locale to a variety of
// different values depending on the chosen language. The existing list is based upon information
// received from users. The value 'en_US' should work according to the standard. The string
// UTF-8 locale names are preferred when available. According to the
// Microsoft web page, 'english' should work on Windows systems. If this code isn't working
// for you, you will get the default for your system (most likely the 'C' locale which is
// pretty much English). You should try to determine what strings your system wants, and then
// add those to the list. And send me an email, please, so I can update the master source.
// On many Unix derived systems, the command locale -a" will print out a list of supported
// locales, please consult your OS manual for details.
//
if ($allowlocale && is_string($_COOKIE['locale'] ?? null)) {
    $tmp = htmlentities($_COOKIE['locale']);
    if (($tmp == 'en') ||
        ($tmp == 'dk') ||
        ($tmp == 'de') ||
        ($tmp == 'no') ||
        ($tmp == 'fr') ||
        ($tmp == 'it') ||
        ($tmp == 'nl') ||
        ($tmp == 'sv') ||
        ($tmp == 'fi') ||
        ($tmp == 'ru')) {
            $locale = $tmp;
        }
}

if (!is_string($locale) || !preg_match('/^[a-z]{2}$/D', $locale) ||
    !is_readable(dirname(__DIR__)."/languages/$locale.php")) {
    $locale = 'en';
}
$localeset = 'C';
switch ($locale) {
case 'de':
    $localeset = array(
        'de_DE.UTF-8',
        'de_DE.utf8',
        'de_DE',
        'german',
        'deu_DE',
        'ger_DE',
        );
    break;
//case 'dk':            // There doesn't seem to be a locale defined for Danish
case 'en':
    $localeset = array(
        'en_US.UTF-8',
        'en_US.utf8',
        'en_US',
        'english',
        'eng_US',
        );
    break;
case 'fi':
    $localeset = array(
        'fi_FI.UTF-8',
        'fi_FI.utf8',
        'fi_FI',
        'finnish',
        'fin_FI',
        );
    break;
case 'it':
    $localeset = array(
        'it_IT.UTF-8',
        'it_IT.utf8',
        'it_IT',
        'italian',
        'ita_IT',
        );
    break;
case 'fr':
    $localeset = array(
        'fr_FR.UTF-8',
        'fr_FR.utf8',
        'fr_FR',
        'french',
        'fra_FR',
        );
    break;
case 'no':
    $localeset = array(
        'no_NO.UTF-8',
        'no_NO.utf8',
        'no_NO',
        'norwegian',
        'nor_NO',
        );
    break;
case 'nl':
    $localeset = array(
        'nl_NL.UTF-8',
        'nl_NL.utf8',
        'nl_NL',
        'dutch',
        'nla_NL',
        'dut_NL',
        );
    break;
case 'ru':
    $localeset = array(
        'ru_RU.UTF-8',
        'ru_RU.utf8',
        'ru_RU',
        'Russian_Russia.28595',
        'russian',
        'rus_RU',
        );
    break;
case 'sv':
    $localeset = array(
        'sv_SE.UTF-8',
        'sv_SE.utf8',
        'sv_SE',
        'swedish',
        'sve_SE',
        'swe_SE',
        );
    break;
}
// This requires that the system have the appropriate locale installed
// PHP pre-4.3.0 will throw a warning with the muliple strings in the array, hence the @
@setlocale(LC_ALL, $localeset);
require_once dirname(__DIR__)."/languages/$locale.php";
if ($language_override != '') {
    if (($x = strrpos($language_override, '.')) !== false) {
        if (substr($language_override, $x) == '.php') {
            $language_override = substr($language_override, 0, $x);
        }
    }
    if (is_readable($language_override . "_$locale")) {
        include_once($language_override . "_$locale");
    }
    else if (is_readable($language_override . "_$locale.php")) {
        include_once($language_override . "_$locale.php");
    }
    else if (is_readable($language_override)) {
        include_once($language_override);
    }
    else if (is_readable($language_override . ".php")) {
        include_once($language_override . ".php");
    }
}
require_once __DIR__.'/monetary.php';
