<?php
if (!defined('IN_SCRIPT')) exit;
?>
<section>
<h3><i data-i="filter"></i><?= $t('ADMIN') ?></h3>
<button data-page="preferences"><?= $t('preferences') ?></button>
<?php if ($allowlocale): ?><button data-page="languages"><?= $t('LANGUAGES') ?></button><?php endif; ?>
<?php if (is_readable('upload.php')): ?><button data-page="upload"><?= $t('UPLOADM') ?></button><?php endif; ?>
<?php if ($allowupdate && $inbrowser && (string)$update_login !== '' && (string)$update_pass !== ''): ?>
<button data-page="privacy"><?= $t('privacy') ?></button>
<?php endif; ?>
<?php if ($allowupdate): ?><button data-page="update"><?= $t('updateMenu') ?></button><?php endif; ?>
</section>
