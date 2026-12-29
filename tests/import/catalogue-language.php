<?php
if (PHP_SAPI !== 'cli') {
    exit;
}

// Each locale runs in its own PHP process, as in separate page requests.
$_COOKIE['locale'] = $argv[1];
ob_start();
require 'cineteca.php';
$html = ob_get_clean();
$expectedLanguage = $argv[1] === 'dk' ? 'da' : $argv[1];
if (($labels['tmdbNotice'] ?? '') !== 'This product uses the TMDB API but is not endorsed or certified by TMDB.') {
    throw new RuntimeException('Unexpected TMDB attribution for '.$expectedLanguage);
}
$expectedTitle = $argv[1] === 'it' ? 'Film &amp; DVD' : 'Test &lt;DVD&gt;';
if (!str_contains($html, 'data-page="about"') ||
    !str_contains($html, PHPDVDPROFILER_RELEASE) ||
    !str_contains($html, 'https://github.com/julmud/phpDVDProfiler"') ||
    !str_contains($html, 'https://github.com/superciuk65/phpDVDProfiler/releases"') ||
    !str_contains($html, 'id="menu"') ||
    !str_contains($html, 'data-page="preferences"') ||
    str_contains($html, 'href="userpref.php"') ||
    str_contains($html, 'href="index.php?action=') ||
    !str_contains($html, '<html lang="'.$expectedLanguage.'">') ||
    !str_contains($html, '<h1>'.$expectedTitle.'</h1>') ||
    !str_contains($html, '<title>'.$expectedTitle.' · phpDVDProfiler</title>') ||
    !preg_match('~id="catalogueLabels">(.*?)</script>~s', $html, $matches)) {
    throw new RuntimeException('Unexpected catalogue header for '.$argv[1]);
}
if (!str_contains($html, 'href="https://www.invelos.com" target="_blank" rel="noopener noreferrer">Invelos Software') ||
    !str_contains($html, 'href="https://github.com/superciuk65/phpDVDProfiler" target="_blank" rel="noopener noreferrer">phpDVDProfiler') ||
    str_contains($html, 'joblo.com') ||
    ($argv[1] === 'it' && $allowupdate && (!str_contains($html, 'data-page="update">Aggiornamento collezione</button>') ||
        !str_contains($html, 'class="primary">Aggiorna</button>')))) {
    throw new RuntimeException('Unexpected catalogue menu for '.$argv[1]);
}
$messages = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
foreach ([0, 4, 13, 17] as $code) {
    $country = catalogueText($lang['LOCALE'.$code]);
    if (($messages['countryFlags'][$country] ?? '') !== "loc$code.gif")
        throw new RuntimeException('Unexpected country flag for '.$argv[1].' / '.$code);
}
$reference = (static function () {
    $TopX = 10;
    $xmlfile = $xmldir = $dbname = 'test';
    require __DIR__.'/../../languages/en.php';
    return $lang['CATALOGUE'];
})();
foreach ($reference as $key => $unused) {
    if (empty($messages[$key])) {
        throw new RuntimeException('Missing catalogue label '.$key.' for '.$argv[1]);
    }
}
if ($argv[1] === 'it' && ($messages['library'] !== 'Collezione' || $messages['languages']['Italian'] !== 'Italiano')) {
    throw new RuntimeException('Unexpected Italian catalogue labels');
}

if (str_contains($html, 'id="size"') ||
    !str_contains($html, 'id="titleOnly" placeholder="'.catalogueHtml($messages['TITLE']).'"') ||
    ($argv[1] === 'it' && ($messages['CREDITS'] !== 'Credits' || $messages['COVERS'] !== 'Copertine' || $messages['TITLE'] !== 'Titolo')) ||
    !str_contains($html, 'href="?shelf=owned" aria-current="page"') ||
    !str_contains($html, 'href="?shelf=all"') ||
    ($argv[1] === 'it' && ($messages['OWNED'] !== 'Posseduti' || $messages['TAGS'] !== 'Tag'))) {
    throw new RuntimeException('Unexpected catalogue filters for '.$argv[1]);
}

if ($argv[1] === 'en') {
    $prefix = 'test logo-' . bin2hex(random_bytes(8));
    foreach (['svg', 'png', 'jpg', 'jpeg', 'webp'] as $extension) {
        $path = "$prefix.$extension";
        if (!touch($path) || catalogueLogoUrl($path) !== str_replace(' ', '%20', $path)) {
            throw new RuntimeException("Unexpected logo path for $extension");
        }
        unlink($path);
    }
    foreach (['', '../image.svg', 'https://example.invalid/icon.png', 'gfx/00.gif', 'missing.svg'] as $path) {
        if (catalogueLogoUrl($path) !== '') {
            throw new RuntimeException("Unexpected logo accepted for $path");
        }
    }
}

$photoText = (static function ($pageLanguage) {
    return require __DIR__.'/../../includes/catalogue-photo-text.php';
})($expectedLanguage);
if (in_array($expectedLanguage, ['en','it'], true)) {
    if ($photoText !== []) throw new Exception('Unexpected photo translation override');
} else {
    $script = file_get_contents(__DIR__.'/../../cineteca/photos.js');
    preg_match_all("~tr\\('[^']*','([^']*)'\\)~", $script, $matches);
    if (!$matches[1]) throw new Exception('No photo labels found');
    foreach (array_unique(array_map('trim', $matches[1])) as $key) {
        if (empty($photoText[$key])) throw new Exception("Missing photo label: $expectedLanguage / $key");
    }
}
