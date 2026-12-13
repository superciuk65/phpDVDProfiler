<?php
if (PHP_SAPI !== 'cli') exit;
function requestSetup($status, $data = null, $page = 'install.php', $headers = '') {
    static $cookie = '';
    $ctx = stream_context_create(['http'=>[
        'method'=>$data === null ? 'GET' : 'POST',
        'header'=>$cookie.$headers.($data === null ? '' : "Content-Type: application/x-www-form-urlencoded\r\n"),
        'content'=>$data === null ? '' : http_build_query($data), 'ignore_errors'=>true
    ]]);
    $result = file_get_contents('http://127.0.0.1:8125/'.$page,false,$ctx);
    $lines = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : $http_response_header;
    if (!str_contains($lines[0], " $status ")) throw new Exception("Expected $status from $page, got ".$lines[0]);
    if (preg_match('/Set-Cookie: (dvd(?:Setup|CatalogueUpdate)=[^;]+)/i',implode("\n",$lines),$match)) $cookie = "Cookie: ".$match[1]."\r\n";
    return $result;
}
$name = getenv('DVD_TEST_NAME');
$secret = getenv('DVD_TEST_SECRET');
$db = new mysqli('db',$name,$secret,$name.'setup');
requestSetup(403,null,'install.php',"X-Forwarded-For: 192.0.2.1\r\n");
requestSetup(403,null,'install.php',"Forwarded: for=192.0.2.1\r\n");
requestSetup(403,null,'install.php',"Host: example.invalid\r\n");
$html = requestSetup(200);
if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$html,$matches)) throw new Exception('Missing token');
$password = bin2hex(random_bytes(15));
$data = ['csrf'=>$matches[1], 'dbhost'=>'db','dbport'=>'3306','dbuser'=>$name,
    'dbname'=>$name.'setup','dbpasswd'=>$secret,'locale'=>'it','title'=>'Test DVD',
    'admin'=>'testuser','password'=>$password,'repeat'=>$password,'step'=>'install','confirm'=>'yes','logo'=>'gfx/it.png'];
requestSetup(403,['csrf'=>'']+$data);
requestSetup(409,['dbname'=>$name]+$data);
requestSetup(422,['confirm'=>'no']+$data);
requestSetup(422,['repeat'=>'different']+$data);
requestSetup(422,['password'=>'short','repeat'=>'short']+$data);
requestSetup(422,['locale'=>'unknown']+$data);
requestSetup(422,['logo'=>'../logo.svg']+$data);
if (requestSetup(200,['step'=>'check']+$data)!=='OK' || $db->query('SHOW TABLES')->num_rows || file_exists('localsiteconfig.php'))
    throw new Exception('Preflight changed state');
if (requestSetup(200,$data)!=='OK' || $db->query('SHOW TABLES')->num_rows!==20)
    throw new Exception('Creation failed');
$before = file_get_contents('localsiteconfig.php');
requestSetup(409,$data);
if (!is_file('.install.lock')) throw new Exception('Missing install lock');
requestSetup(409);
if (str_contains($before,$password) || $before!==file_get_contents('localsiteconfig.php'))
    throw new Exception('Config changed or contains raw admin password');
if (!str_contains(requestSetup(200,null,'cineteca.php'),'Test DVD')) throw new Exception('Missing title');
$update = ['auth_login'=>'testuser','auth_pass'=>$password,'action'=>'update'];
requestSetup(401,['auth_pass'=>'bad']+$update,'index.php');
$headers = "X-Catalogue: update\r\n";
$token = requestSetup(200,null,'catalogue-update.php',$headers);
$report = requestSetup(200,['source'=>'server']+$update,'catalogue-update.php',$headers."X-CSRF-Token: $token\r\n");
if (str_contains($report,'phpdvd_ErrorExit') || $db->query('SELECT id FROM DVDPROFILER_dvd')->num_rows!==3)
    throw new Exception('First import failed');
echo "PASS fresh install, nonempty database rejection, lock, hashed admin and first import\n";
