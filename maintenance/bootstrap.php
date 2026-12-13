<?php
// Reject web requests before loading configuration or opening the database.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
if (!chdir(dirname(__DIR__))) exit(1);
define('IN_SCRIPT', 1);

// global.php otherwise expands the first CLI argument into arbitrary variables.
function maintenanceOption($pattern, $usage) {
    $args = array_slice($_SERVER['argv'] ?? [], 1);
    unset($_SERVER['argv'][1]);
    if (count($args) > 1 || !preg_match($pattern, $args[0] ?? '', $match)) {
        fwrite(STDERR, "Usage: php ".$_SERVER['SCRIPT_NAME']." $usage\n");
        exit(2);
    }
    return $match[1] ?? null;
}
