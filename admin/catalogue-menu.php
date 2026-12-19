<?php
if (!defined('IN_SCRIPT')) exit;
?>
<section>
<h3><i data-i="filter"></i><?= $t('ADMIN') ?></h3>
<button data-page="preferences"><?= $t('preferences') ?></button>
<?php if ($allowlocale): ?><button data-page="languages"><?= $t('LANGUAGES') ?></button><?php endif; ?>
<?php if (is_readable('upload.php')): ?><button data-page="upload"><?= $t('UPLOADM') ?></button><?php endif; ?>
<?php if ($inbrowser && webUpdatesEnabled()): ?>
<button data-page="privacy"><?= $t('privacy') ?></button>
<button data-page="brand"><?= $t('brand') ?></button>
<?php endif; ?>
<?php if (webUpdatesEnabled()): ?><button data-page="update"><?= $t('updateMenu') ?></button><?php endif; ?>
</section>
