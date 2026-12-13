<?php
if (!defined('IN_SCRIPT')) exit;
$counts = [];
foreach ($lists as $key=>$condition) {
    $counts[$key] = libraryRows("SELECT COUNT(*) AS n FROM $DVD_TABLE WHERE $condition AND $commonScope")[0]['n'];
}
$basicLogin = !$force_formlogin && preg_match('/Apache/i', $_SERVER['SERVER_SOFTWARE'] ?? '');
?>
<dialog id="menu" aria-labelledby="menuTitle" data-shelf="<?= catalogueHtml(isset($lists[$shelf]) ? $shelf : 'owned') ?>">
<div class="menuHead">
<button id="menuBack" hidden aria-label="<?= $t('MENU') ?>">‹</button>
<h2 id="menuTitle"><?= $t('MENU') ?></h2>
<button id="menuClose" aria-label="<?= $t('CLOSE') ?>"><i data-i="close"></i></button>
</div>
<div id="menuHome">
<div>
<section>
<h3><i data-i="shelf"></i><?= $t('LISTS') ?></h3>
<?php foreach (['owned','ordered','wishlist','loaned','all'] as $key):
    if ($key !== 'all' && empty($counts[$key])) continue; ?>
<a href="?shelf=<?= $key ?>" <?= $shelf === $key ? 'aria-current="page"' : '' ?>><?= $t(strtoupper($key)) ?><small><?= (int)$counts[$key] ?></small></a>
<?php endforeach; ?>
</section>
<section>
<h3><i data-i="filter"></i><?= $t('ADMIN') ?></h3>
<button data-page="preferences"><?= $t('preferences') ?></button>
<?php if ($allowlocale): ?><button data-page="languages"><?= $t('LANGUAGES') ?></button><?php endif; ?>
<?php if (is_readable('upload.php')): ?><button data-page="upload"><?= $t('UPLOADM') ?></button><?php endif; ?>
<?php if ($allowupdate): ?><button data-page="update"><?= $t('UPDATE') ?></button><?php endif; ?>
</section>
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
<a href="https://www.invelos.com" target="_blank" rel="noopener noreferrer">DVD Profiler V3.x<i data-i="out"></i></a>
<a href="https://www.joblo.com/blu-rays-dvds/release-dates/" target="_blank" rel="noopener noreferrer"><?= $t('NEWRELEASES') ?><i data-i="out"></i></a>
</section>
</div>
</div>
<div id="menuPage" hidden></div>
</dialog>
<template id="updateForm">
<form method="post" action="catalogue-update.php" enctype="multipart/form-data" class="menuForm">
<div class="xmlSources">
<label><input type="radio" name="source" value="device" checked> <?= $t('fromDevice') ?></label>
<label><input type="radio" name="source" value="server"> <?= $t('serverFile') ?></label>
</div>
<label class="xmlDrop"><?= $t('dropXml') ?>
<input type="file" name="collectionXml" accept=".xml,application/xml,text/xml" required>
<b><?= $t('browseXml') ?></b>
<span aria-live="polite"></span>
</label>
<?php if (!$basicLogin): ?>
<label><?= $t('LOGIN') ?><input required name="auth_login" autocomplete="username"></label>
<label><?= $t('PASSWORD') ?><input required name="auth_pass" type="password" autocomplete="current-password"></label>
<?php endif; ?>

<label><input type="checkbox" name="complete"> <?= $t('COMPLETE') ?></label>
<?php if (!$LeaveMissing): ?><label><input type="checkbox" name="remove_missing_fromui"> <?= $t('REMOVE') ?></label><?php endif; ?>
<button class="primary"><?= $t('UPDATE') ?></button>
</form>
</template>
