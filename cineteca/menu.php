<?php
if (!defined('IN_SCRIPT')) exit;
$countFields = [];
foreach ($lists as $key=>$condition) {
    $countFields[] = "COUNT(CASE WHEN $condition THEN 1 END) AS `$key`";
}
$counts = libraryRows("SELECT ".implode(', ', $countFields)." FROM $DVD_TABLE WHERE $commonScope")[0];
$basicLogin = !$force_formlogin && preg_match('/Apache/i', $_SERVER['SERVER_SOFTWARE'] ?? '');
?>
<dialog id="menu" aria-labelledby="menuTitle" data-shelf="<?= catalogueHtml(isset($lists[$shelf]) || isset($customShelves[$shelf]) ? $shelf : 'invalid') ?>">
<div class="menuHead">
<button id="menuBack" hidden aria-label="<?= $t('MENU') ?>"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15.5 5 8.5 12l7 7"/></svg></button>
<h2 id="menuTitle"><?= $t('MENU') ?></h2>
<button id="menuClose" aria-label="<?= $t('CLOSE') ?>"><i data-i="close"></i></button>
</div>
<div id="menuHome">
<div>
<section>
<h3><i data-i="shelf"></i><?= $t('LISTS') ?></h3>
<?php foreach (['owned','ordered','wishlist','all'] as $key):
    if ($key !== 'all' && empty($counts[$key])) continue; ?>
<a href="?shelf=<?= $key ?>" <?= $shelf === $key ? 'aria-current="page"' : '' ?>><?= $t(strtoupper($key)) ?><small><?= (int)$counts[$key] ?></small></a>
<?php endforeach; ?>
<?php foreach ($customShelves as $key=>$item): ?>
<a href="?shelf=<?= $key ?>" <?= $shelf === $key ? 'aria-current="page"' : '' ?>><?= catalogueHtml($item['name']) ?><small><?= $item['count'] ?></small></a>
<?php endforeach; ?>
</section>
<?php require dirname(__DIR__).'/admin/catalogue-menu.php'; ?>
</div>
<div>
<section>
<h3><i data-i="grid"></i><?= $t('library') ?></h3>
<button data-page="stats"><?= $t('stats') ?></button>
<?php if ($canWatch): ?><button data-page="watched"><?= $t('WATCHED') ?></button><?php endif; ?>
<?php if ($canGallery): ?>
<button data-page="front"><?= $t('FRONTGALLERY') ?></button>
<?php if ($BackGallery): ?><button data-page="back"><?= $t('BACKGALLERY') ?></button><?php endif; ?>
<?php endif; ?>
<?php if ($AllowChooser): ?><button data-page="choose"><?= $t('CHOOSERSHORT') ?></button><?php endif; ?>
</section>
<section>
<h3><i data-i="out"></i><?= $t('MISCLINKS') ?></h3>
<button data-page="about"><?= $t('aboutApp') ?></button>
<a href="https://www.invelos.com" target="_blank" rel="noopener noreferrer">Invelos Software<i data-i="out"></i></a>
<a href="https://github.com/superciuk65/phpDVDProfiler" target="_blank" rel="noopener noreferrer">phpDVDProfiler · GitHub<i data-i="out"></i></a>
</section>
</div>
</div>
<div id="menuPage" hidden></div>
</dialog>
<template id="aboutApp">
<article class="aboutApp">
<header><i data-i="shelf"></i><strong>phpDVDProfiler</strong></header>
<code><?= catalogueHtml(PHPDVDPROFILER_RELEASE) ?></code>
<dl>
<dt><?= $t('originalApp') ?></dt><dd>Soenke J. Peters</dd>
<dt><?= $t('development') ?></dt><dd>Fred Whiteside · FredLooks</dd>
<dt><?= $t('FRONTGALLERY') ?></dt><dd>Thomas Fintzel</dd>
<dt>PHP 7.2</dt><dd>Julien Mudry</dd>
<dt>4K UHD</dt><dd>Gavin-John Noonan</dd>
</dl>
<p><?= $t('aiCredit') ?></p>
<?php if (defined('PHPDVD_TMDB') && PHPDVD_TMDB): ?>
<div class="tmdbCredit">
<a class="tmdbMark" href="https://www.themoviedb.org/" rel="noopener noreferrer" target="_blank"><img src="<?= is_file(__DIR__ . "/../gfx/tmdb.svg") ? "gfx/tmdb.svg" : "gfx/tmdb-logo.svg" ?>" width="136" alt="TMDB"></a>
<p lang="en" class="tmdbNotice"><?= preg_replace('/TMDB\.$/', '<a href="https://www.themoviedb.org/" rel="noopener noreferrer" target="_blank">TMDB</a>.', $t('tmdbNotice')) ?></p>
</div>
<?php endif; ?>
<a href="https://github.com/julmud/phpDVDProfiler" target="_blank" rel="noopener noreferrer"><?= $t('upstream') ?><i data-i="out"></i></a>
<a href="https://github.com/superciuk65/phpDVDProfiler" target="_blank" rel="noopener noreferrer">phpDVDProfiler · GitHub<i data-i="out"></i></a>
<a href="https://github.com/superciuk65/phpDVDProfiler/releases" target="_blank" rel="noopener noreferrer"><?= $t('downloads') ?><i data-i="out"></i></a>
</article>
</template>
<?php require dirname(__DIR__).'/admin/update-form.php'; ?>
