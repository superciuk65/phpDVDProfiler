<?php
if (!defined('IN_SCRIPT')) exit;
?>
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
