<?php
define('DVD_SETUP', true);
chdir(__DIR__);
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
require 'installer/setup.php';
require __DIR__.'/includes/version.php';
$it = ($_GET['lang'] ?? 'it') !== 'en';
function tr($itText, $enText) {
    global $it;
    return $it ? $itText : $enText;
}
function stopSetup($status, $message) {
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
    && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]+)?$/iD', $_SERVER['HTTP_HOST'] ?? '')
    && !isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !isset($_SERVER['HTTP_FORWARDED'])
    && !isset($_SERVER['HTTP_CLIENT_IP']) && !isset($_SERVER['HTTP_X_REAL_IP']);
$remote = !$local;
if ($remote && (($_GET['remote'] ?? '') !== '1' || !in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on','1'], true)))
    stopSetup(403, tr('Installazione remota riservata. Usa HTTPS e la guida di installazione.',
        'Remote installation is restricted. Use HTTPS and the installation guide.'));
if (setupLocked()) stopSetup(409, tr('Installazione bloccata. Configurazione o blocco già presente.', 'Installation locked. Existing configuration or lock.'));
$checks = [
    'PHP 8.2+' => PHP_VERSION_ID >= 80200,
    'PHP · mysqli, mbstring, intl, GD, XML, XMLReader, session' =>
        !array_diff(['mysqli','mbstring','intl','gd','xml','xmlreader','session'], get_loaded_extensions()),
    'schema.sql' => is_readable('schema.sql'),
    tr('Scrittura nella cartella del sito','Writable site directory') => is_writable(__DIR__),
    tr('Caricamento file','File uploads') => (bool)ini_get('file_uploads')
];
$ready = !in_array(false, $checks, true);
if ($ready || $remote) {
    session_name($remote ? '__Host-dvdRemoteSetup' : 'dvdSetup');
    $started = session_start(['use_strict_mode'=>true,'use_only_cookies'=>true,'cookie_httponly'=>true,
        'cookie_samesite'=>'Strict','cookie_secure'=>$remote,'cookie_path'=>'/','cookie_domain'=>'']);
    if ($remote) {
        if (!$started) stopSetup(503, tr('Verifica le sessioni PHP.', 'Check PHP sessions.'));
        // Bind the file proof to this site and browser. A public copy of the file cannot unlock another session.
        $scope = hash('sha256', __DIR__);
        $proof = $_SESSION['proof'][$scope] ?? null;
        if (!$proof || $proof['expires'] <= time()) {
            $proof = ['code'=>bin2hex(random_bytes(32)), 'expires'=>time()+900];
            $_SESSION['proof'][$scope] = $proof;
            unset($_SESSION['csrf']);
        }
        $marker = __DIR__.'/installer/authorize.txt';
        if (!setupProofMatches($marker, $proof['code'])) {
            if ($_SERVER['REQUEST_METHOD'] !== 'GET')
                stopSetup(403, tr('Autorizzazione assente o scaduta. Ricarica la pagina.',
                    'Authorization missing or expired. Reload the page.'));
            $authorize = true;
            require 'installer/form.php';
            exit;
        }
    }
    $ready = $ready && $started;
    if ($ready) $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
$languages = ['it'=>'Italiano','en'=>'English','fr'=>'Français','de'=>'Deutsch',
    'nl'=>'Nederlands','dk'=>'Dansk','no'=>'Norsk','sv'=>'Svenska','fi'=>'Suomi','ru'=>'Русский'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$ready || !hash_equals($_SESSION['csrf'], setupInput('csrf'))) stopSetup(403, tr('Ricarica la pagina.', 'Reload the page.'));
    $config = [];
    foreach (['dbhost','dbuser','dbname','dbpasswd'] as $key) $config[$key] = setupInput($key);
    $config['dbport'] = filter_var(setupInput('dbport'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>65535]]);
    $invalid = tr('Verifica i campi inseriti.', 'Check the form fields.');
    if (!preg_match('/^[a-zA-Z0-9._-]+$/D', $config['dbhost']) || !$config['dbport']
        || !$config['dbuser'] || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $config['dbname'])
        || in_array(strtolower($config['dbname']), ['mysql','information_schema','sys','performance_schema'], true))
        stopSetup(422, $invalid);
    $installing = false;
    try {
        $db = setupDatabase($config);
        if (setupInput('step') === 'check') exit('OK');
        $password = setupInput('password');
        $title = trim(setupInput('title'));
        $locale = setupInput('locale');
        $logo = trim(setupInput('logo'));
        if (setupInput('step') !== 'install' || setupInput('confirm') !== 'yes' ||
            !isset($languages[$locale]) || !preg_match('/^[a-zA-Z0-9_.-]{1,64}$/D', setupInput('admin')) ||
            strlen($password) < 12 || strlen($password) > 72 || $password !== setupInput('repeat') ||
            $title === '' || mb_strlen($title)>100 || strpbrk($title, '<>') !== false)
            stopSetup(422, $invalid);
        if ($logo !== '' && (!preg_match('~^(?:[\w -]+/)*[\w -][\w .-]*\.(?:png|jpe?g|webp|svg)$~iuD', $logo)
            || !is_file($logo) || !is_readable($logo) || !str_starts_with(realpath($logo),__DIR__.DIRECTORY_SEPARATOR)))
            stopSetup(422, tr('Logo locale non valido o assente.', 'Invalid or missing local logo.'));
        $config += ['table_prefix'=>'DVDPROFILER_', 'locale'=>$locale,'sitetitle'=>$title,'sitelogo'=>$logo,
            'allowlocale'=>true,'force_formlogin'=>1,'allowupdate'=>true,'update_login'=>setupInput('admin'),
            'update_pass'=>password_hash($password,PASSWORD_DEFAULT)];
        $installing = true;
        setupInstall($db, $config, $code_schema_version);
        if ($remote) {
            unset($_SESSION['proof'][$scope]);
            if (setupProofMatches($marker, $proof['code'])) @unlink($marker);
        }
        unset($_SESSION['csrf']);
        setcookie('locale',$locale,['samesite'=>'Lax']);
        exit('OK');
    } catch (DomainException $e) {
        stopSetup(409, tr('Il database contiene già tabelle o viste. Scegline uno vuoto.', 'This database contains tables or views. Choose an empty one.'));
    } catch (Throwable $e) {
        stopSetup(500, $installing
            ? tr('Installazione interrotta. Verifica blocco, permessi e tabelle prima di riprovare.', 'Installation interrupted. Check lock, permissions and tables before retrying.')
            : tr('Verifica connessione, permessi e supporto InnoDB e utf8mb4_unicode_520_ci.', 'Check connection, privileges and support for InnoDB and utf8mb4_unicode_520_ci.'));
    }
}
require 'installer/form.php';
