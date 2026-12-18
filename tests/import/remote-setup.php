<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/http.php';

function remoteRequest(int $expected, string &$cookie, ?array $post=null, string $query='remote=1'): string {
    $ctx = stream_context_create(['http'=>[
        'method'=>$post === null ? 'GET' : 'POST',
        'header'=>$cookie."Host: example.invalid\r\nX-Forwarded-Proto: https\r\n".
            ($post === null ? '' : "Content-Type: application/x-www-form-urlencoded\r\n"),
        'content'=>$post === null ? '' : http_build_query($post), 'ignore_errors'=>true
    ]]);
    [$body,$headers] = testHttpResponse('http://127.0.0.1:8126/install.php?'.$query,$ctx);
    if (!str_contains($headers[0], " $expected ")) throw new Exception("Expected $expected, got ".$headers[0]);
    foreach ($headers as $header) {
        if (preg_match('/^Set-Cookie: (__Host-dvdRemoteSetup=[^;]+)/i',$header,$m)) {
            if (!str_contains(strtolower($header),'; secure')) throw new Exception('Missing secure cookie');
            $cookie = 'Cookie: '.$m[1]."\r\n";
        }
    }
    return $body;
}

$first = $second = '';
remoteRequest(403,$first,null,'remote=1&plain=1');
remoteRequest(403,$first,null,'');
$page = remoteRequest(200,$first);
if (!preg_match('/id="proof" value="([a-f0-9]{64})"/',$page,$proof) || str_contains($page,'name="dbhost"'))
    throw new Exception('Missing file challenge');
$path = 'installer/authorize.txt';
// Expire this isolated PHP session without changing the server clock.
if (!preg_match('/__Host-dvdRemoteSetup=([^;]+)/',$first,$sid)) throw new Exception('Missing session');
session_name('__Host-dvdRemoteSetup');
session_id(trim($sid[1]));
session_start(['use_cookies'=>false]);
foreach (array_keys($_SESSION['proof']) as $key) $_SESSION['proof'][$key]['expires'] = time()-1;
session_write_close();
file_put_contents($path,$proof[1]);
remoteRequest(403,$first,['step'=>'check']);
if (!preg_match('/id="proof" value="([a-f0-9]{64})"/',remoteRequest(200,$first),$fresh) || $fresh[1]===$proof[1])
    throw new Exception('Expired proof was reused');
$proof = $fresh;
file_put_contents($path,$proof[1]);
remoteRequest(403,$second,['step'=>'check']);
if (str_contains(remoteRequest(200,$second),'name="dbhost"')) throw new Exception('Browser isolation failed');
$page = remoteRequest(200,$first,null,'remote=1&lang=en');
if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$page,$csrf)) throw new Exception('Verification failed');
$name = getenv('DVD_TEST_NAME');
$data = ['step'=>'install','confirm'=>'yes','csrf'=>$csrf[1],'dbhost'=>'db','dbport'=>'3306',
    'dbname'=>$name.'remote','dbuser'=>$name,'dbpasswd'=>getenv('DVD_TEST_SECRET'),
    'admin'=>'testadmin','password'=>bin2hex(random_bytes(16)),'title'=>'Test','locale'=>'it'];
$data['repeat'] = $data['password'];
unlink($path);
remoteRequest(403,$first,$data);
file_put_contents($path,$proof[1]);
remoteRequest(403,$first,['csrf'=>'']+$data);
if (remoteRequest(200,$first,['step'=>'check']+$data)!=='OK' || remoteRequest(200,$first,$data)!=='OK')
    throw new Exception('Remote installation failed');
clearstatcache();
if (file_exists($path) || !is_file('.install.lock') || !is_file('localsiteconfig.php')) throw new Exception('Incomplete setup');
remoteRequest(409,$first,$data);
echo "PASS remote setup, HTTPS requirement, file proof, browser isolation, revocation and lock\n";
