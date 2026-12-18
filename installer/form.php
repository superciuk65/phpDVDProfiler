<?php if (!defined('DVD_SETUP')) exit; ?>
<!doctype html>
<html lang="<?= $it?'it':'en' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>phpDVDProfiler · <?= tr('Installazione','Installation') ?></title>
<link rel="stylesheet" href="cineteca/stile.css">
<link rel="stylesheet" href="installer/setup.css">
<?php if (empty($authorize)): ?><script defer src="installer/setup.js"></script><?php endif; ?>
</head>
<body>
<main>
<header>
<strong><span aria-hidden="true">▶</span> phpDVDProfiler</strong>
<nav aria-label="Language"><a href="?<?= $remote ? 'remote=1&amp;' : '' ?>lang=it" lang="it" <?= $it?'aria-current="page"':'' ?>>Italiano</a>
<a href="?<?= $remote ? 'remote=1&amp;' : '' ?>lang=en" lang="en" <?= !$it?'aria-current="page"':'' ?>>English</a></nav>
</header>
<?php if (!empty($authorize)): ?>
<form method="get">
<h1><?= tr('Autorizza questo browser','Authorize this browser') ?></h1>
<p><?= tr('Dal pannello del tuo hosting crea questo file accanto a setup.php nella cartella installer.',
    'In your hosting file manager, create this file next to setup.php in the installer directory.') ?></p>
<p><code>installer/authorize.txt</code></p>
<label><?= tr('Incolla nel file solo il codice qui sotto e salva.', 'Paste only the code below into the file and save it.') ?>
<input readonly id="proof" value="<?= $proof['code'] ?>"></label>
<p><?= tr('Il codice vale 15 minuti in questo browser. Usa solo il codice mostrato qui.',
    'The code is valid for 15 minutes in this browser. Only use the code shown here.') ?></p>
<input type="hidden" name="remote" value="1">
<input type="hidden" name="lang" value="<?= $it?'it':'en' ?>">
<button type="submit" class="primary"><?= tr('Verifica file','Verify file') ?></button>
</form>
<?php else: ?>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf" value="<?= $ready ? $_SESSION['csrf'] : '' ?>">
<progress max="4" value="1" aria-label="<?= tr('Installazione','Installation') ?>"></progress>
<section>
<small>01 / 04</small>
<h1><?= tr('Nuova installazione','New installation') ?></h1>
<p><?= tr('Prepara un database vuoto e un utente dedicato. Le installazioni esistenti sono escluse.', 'Prepare an empty database and a dedicated user. Existing installations are excluded.') ?></p>
<?php foreach ($checks as $name=>$ok): ?>
<div class="check"><span><?= $name ?></span><b class="<?= $ok?'ok':'fail' ?>"><?= $ok?'✓':tr('Da verificare','Check') ?></b></div>
<?php endforeach; ?>
<?php if (!$ready): ?><p role="alert"><?= tr('Verifica i requisiti e le sessioni PHP, poi ricarica.', 'Check requirements and PHP sessions, then reload.') ?></p><?php endif; ?>
<noscript>JavaScript <?= tr('necessario','required') ?></noscript>
</section>
<section hidden>
<small>02 / 04</small>
<h1>Database</h1>
<p><?= tr('La verifica controlla la connessione e la disponibilità del database senza creare tabelle.', 'Check the connection and database availability without creating tables.') ?></p>
<div class="pair">
<label>Host<input name="dbhost" value="127.0.0.1" required></label>
<label><?= tr('Porta','Port') ?><input type="number" min="1" max="65535" name="dbport" value="3306" required></label>
</div>
<label><?= tr('Nome del database vuoto','Empty database name') ?><input name="dbname" placeholder="phpdvdprofiler_test" maxlength="64" required></label>
<label><?= tr('Utente database','Database user') ?><input name="dbuser" required></label>
<label>Password database<input name="dbpasswd" type="password" autocomplete="off"></label>
</section>
<section hidden>
<small>03 / 04</small>
<h1><?= tr('Amministratore','Administrator') ?></h1>
<p><?= tr('Usa credenziali distinte da quelle del database per aggiornare la collezione.', 'Choose separate credentials to update your collection.') ?></p>
<label><?= tr('Nome utente','Username') ?><input name="admin" required pattern="[a-zA-Z0-9._\-]{1,64}" autocomplete="username"></label>
<label>Password · <?= tr('da 12 a 72 byte','12 to 72 bytes') ?><input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
<label><?= tr('Conferma password','Confirm password') ?><input name="repeat" type="password" autocomplete="new-password" required></label>
</section>
<section hidden>
<small>04 / 04</small>
<h1><?= tr('La tua collezione','Your collection') ?></h1>
<label><?= tr('Titolo del sito','Site title') ?><input name="title" maxlength="100" value="<?= tr('La mia collezione','My collection') ?>" required></label>
<label><?= tr('Lingua del catalogo','Catalogue language') ?><select name="locale">
<?php foreach ($languages as $code=>$name): ?>
<option value="<?= $code ?>" <?= $code===($it?'it':'en')?'selected':'' ?>><?= $name ?></option>
<?php endforeach; ?>
</select></label>
<label><?= tr('Logo locale facoltativo','Optional local logo') ?><input name="logo" placeholder="images/logo.svg"></label>
<p><?= tr('Percorso di un file affidabile già presente nel sito. Formati PNG, JPG, WebP o SVG.', 'Path to a trusted PNG, JPG, WebP or SVG already on the site.') ?></p>
<label class="consent"><input type="checkbox" name="confirm" value="yes" required>
<span><?= tr('Confermo la creazione di 20 tabelle e di localsiteconfig.php per', 'Create 20 tables and localsiteconfig.php for') ?> <strong id="target"></strong></span></label>
</section>
<section hidden>
<small>phpDVDProfiler</small>
<h1><?= tr('Installazione completata','Installation complete') ?></h1>
<p><?= tr('Installer disattivato. Puoi importare il tuo XML ora o farlo in seguito dal menu Aggiorna.', 'Installer disabled. Import your XML now or use Update later.') ?></p>
<?php if ($remote): ?><p><?= tr('Se installer/authorize.txt è ancora presente, eliminalo dal pannello.',
    'If installer/authorize.txt is still present, remove it in the hosting panel.') ?></p><?php endif; ?>
<a class="primary" href="index.php?shelf=owned#import"><?= tr('Importa XML','Import XML') ?></a>
<a href="index.php"><?= tr('Apri il catalogo','Open catalogue') ?></a>
</section>
<p id="error" role="alert"></p>
<footer hidden>
<button type="button" id="prev" hidden><?= tr('Indietro','Back') ?></button>
<button type="submit" class="primary" id="next" <?= !$ready?'disabled':'' ?>
 data-next="<?= tr('Continua','Continue') ?>" data-check="<?= tr('Verifica connessione','Check connection') ?>" data-install="<?= tr('Installa','Install') ?>"><?= tr('Continua','Continue') ?></button>
</footer>
</form>
<?php endif; ?>
</main>
</body></html>
