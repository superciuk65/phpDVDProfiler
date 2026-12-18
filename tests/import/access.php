<?php
// Only run in the disposable test installation created by run.sh.
if (PHP_SAPI !== 'cli' || !getenv('DVD_TEST_NAME')) exit(1);
require __DIR__.'/http.php';
$config = file_get_contents('localsiteconfig.php');
function checkAccess(string $route, int $status, ?array $form = null): string {
    $options = ['ignore_errors'=>true, 'follow_location'=>0];
    if ($form !== null) {
        $options += ['method'=>'POST', 'header'=>'Content-Type: application/x-www-form-urlencoded',
            'content'=>http_build_query($form)];
    }
    [$body,$headers] = testHttpResponse('http://127.0.0.1:8124/index.php?action='.$route,
        stream_context_create(['http'=>$options]));
    if (!str_contains($headers[0], " $status ")) throw new Exception("Unexpected $route response: ".$headers[0]);
    if ($status === 500 && ($body !== 'Database error.' || !in_array('Cache-Control: no-store',$headers,true)))
        throw new Exception('Unexpected database error response');
    return $body;
}
try {
    $credentials = ['auth_login'=>getenv('DVD_TEST_NAME'), 'auth_pass'=>getenv('DVD_TEST_SECRET')];
    foreach (['$allowupdate=false;', '$update_pass="";', '$update_login="";'] as $setting) {
        file_put_contents('localsiteconfig.php', $config."\n".$setting);
        foreach (['update','smallupdate','CompleteUpdate','UpdateStats','HealthCheck'] as $action)
            checkAccess($action,403,$credentials);
    }
    file_put_contents('localsiteconfig.php', $config);
    foreach (['update','HealthCheck'] as $action)
        checkAccess($action,401,['auth_login'=>[]]+$credentials);
    echo "PASS disabled web updates, unconfigured credentials and malformed login rejection\n";

    file_put_contents('localsiteconfig.php', $config.' $debugSQL=true; $DebugFilename="queries-test.log";');
    checkAccess('info',200);
    if (!preg_match('/^info: [0-9]+$/D',trim(file_get_contents('queries-test.log'))))
        throw new Exception('Unexpected SQL debug output');

    file_put_contents('localsiteconfig.php', $config.' $dbname="private_fixture_missing";');
    checkAccess('main',500);
    file_put_contents('localsiteconfig.php', $config.' $table_prefix="private_fixture_";');
    checkAccess('main',500);
    $log = file_get_contents('db-test.log');
    if (str_contains($log,'private_fixture') || str_contains($log,getenv('DVD_TEST_SECRET')) ||
        substr_count($log,'phpDVDProfiler: database error ') < 2 || file_exists('ERROR_LOG'))
        throw new Exception('Database diagnostics were not isolated');
    echo "PASS database failure responses and redacted PHP logs\n";
} finally {
    file_put_contents('localsiteconfig.php', $config);
}
