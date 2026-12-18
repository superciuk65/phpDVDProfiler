<?php
if (!defined('DVD_SETUP')) exit;

function setupInput(string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) && !str_contains($value, "\0") ? $value : '';
}

function setupProofMatches(string $marker, string $code): bool {
    return !is_link($marker) && is_file($marker) && is_readable($marker)
        && filesize($marker) <= 128
        && hash_equals($code, trim((string)@file_get_contents($marker, false, null, 0, 128)));
}

function setupLocked(): bool {
    foreach (['localsiteconfig.php','multisite.php','.install.lock'] as $name) {
        if (file_exists($name) || is_link($name)) return true;
    }
    return (bool)getenv('localsiteconfig');
}

// Parse the shipped schema before any DDL. Never execute a drop, an overwrite
// or an insert into an object that this installation did not just create.
function setupSchema(string $file): array {
    $sql = preg_replace('/^\s*#[^\n]*/m', '', file_get_contents($file));
    $tables = $seeds = [];
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement === '' || preg_match('/^DROP TABLE IF EXISTS DVDPROFILER_dvd\w*$/D', $statement)) continue;
        if (preg_match('/^CREATE TABLE (DVDPROFILER_dvd\w*) \(/', $statement, $match)) {
            if (isset($tables[$match[1]])) throw new RuntimeException();
            $tables[$match[1]] = $statement;
        } elseif (preg_match('/^INSERT INTO (DVDPROFILER_dvd\w*) VALUES \(/', $statement, $match)
                  && isset($tables[$match[1]])) {
            $seeds[] = str_replace('"', "'", $statement);
        } else {
            throw new RuntimeException();
        }
    }
    if (count($tables) !== 20 || count($seeds) !== 7) throw new RuntimeException();
    return array_merge(array_values($tables), $seeds);
}

function setupDatabase(array $config): mysqli {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = mysqli_init();
    $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    $db->real_connect($config['dbhost'], $config['dbuser'], $config['dbpasswd'], $config['dbname'], $config['dbport']);
    $db->set_charset('utf8mb4');
    $db->query("SELECT _utf8mb4'test' COLLATE utf8mb4_unicode_520_ci");
    if ($db->query("SELECT 1 FROM information_schema.ENGINES WHERE ENGINE='InnoDB' AND SUPPORT IN ('YES','DEFAULT')")->num_rows !== 1)
        throw new RuntimeException();
    if ($db->query('SHOW FULL TABLES')->num_rows) throw new DomainException();
    return $db;
}

function setupInstall(mysqli $db, array $config, string $version): void {
    $statements = setupSchema('schema.sql');
    $content = "<?php\nif (!defined('IN_SCRIPT')) exit;\n";
    foreach ($config as $key=>$value) $content .= '$'.$key.' = '.var_export($value, true).";\n";
    $content .= "define('DVD_HASHED_UPDATE_PASSWORD', true);\n";

    // DDL commits implicitly. Keep this marker even after partial failure.
    if (setupLocked() || !($lock = @fopen('.install.lock', 'x'))) throw new RuntimeException();
    fclose($lock);
    if ($db->query('SHOW FULL TABLES')->num_rows) throw new DomainException();
    foreach ($statements as $statement) $db->query($statement);
    $row = $db->query("SELECT value FROM DVDPROFILER_dvd_properties WHERE property='db_schema_version'")->fetch_row();
    if (($row[0] ?? null) !== $version || $db->query("SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB' AND TABLE_COLLATION='utf8mb4_unicode_520_ci'")->num_rows !== 20)
        throw new RuntimeException();

    $mask = umask(0077);
    $file = @fopen('localsiteconfig.php', 'xb');
    umask($mask);
    if (!$file || fwrite($file, $content) !== strlen($content) || !fflush($file)) throw new RuntimeException();
    fclose($file);
}
