<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/http.php';
$url = 'http://127.0.0.1:8124/catalogue-update.php';
$header = "X-Catalogue: update\r\n";
if ($argc === 1) {
    $base = dirname($url).'/';
    $catalogue = file_get_contents($base.'cineteca.php');
    if (!str_contains($catalogue, 'data-page="update"') ||
        !str_contains($catalogue, 'action="catalogue-update.php"') ||
        !str_contains(file_get_contents($base.'index.php?action=menu'), '?action=update') ||
        !str_contains(file_get_contents($base.'index.php?action=update'), 'name=auth_login'))
        throw new Exception('Missing administration links or login form');
    foreach (['catalogue-menu','catalogue-update','classic-menu','update-form'] as $module) {
        $direct = dirname($url)."/admin/$module.php";
        if (file_get_contents($direct, false, stream_context_create(['http'=>['header'=>$header]])) !== '')
            throw new Exception("Unexpected direct output from $module");
    }
}
[$token, $lines] = testHttpResponse($url, stream_context_create(['http'=>['header'=>$header]]));
if (!preg_match('/^[a-f0-9]{64}$/D', $token) ||
    !preg_match('/Set-Cookie: ([^;]+)/i', implode("\n", $lines), $cookie))
    throw new Exception('Missing CSRF session');
$header .= "Cookie: ".$cookie[1]."\r\n";

function postXml($status, $xml, $options=[], $name='test.xml', $csrf=true) {
    global $url, $header, $token;
    $boundary = bin2hex(random_bytes(16));
    $body = '';
    foreach ($options + ['source'=>'device','auth_login'=>getenv('DVD_TEST_NAME'),'auth_pass'=>getenv('DVD_TEST_SECRET')] as $key=>$value)
        $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n";
    if ($xml !== null)
        $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"collectionXml\"; filename=\"$name\"\r\nContent-Type: application/xml\r\n\r\n$xml\r\n";
    $body .= "--$boundary--\r\n";
    $headers = $header."Content-Type: multipart/form-data; boundary=$boundary\r\n";
    if ($csrf) $headers .= "X-CSRF-Token: $token\r\n";
    [$result, $lines] = testHttpResponse($url, stream_context_create(['http'=>[
        'method'=>'POST','header'=>$headers,'content'=>$body,'ignore_errors'=>true
    ]]));
    if (!in_array((int)explode(' ', $lines[0])[1], (array)$status, true) || str_contains($result, 'Fatal error'))
        throw new Exception("Unexpected response ".$lines[0]);
    return $result;
}
if (($argv[1] ?? '') === 'plugin') {
    $header = str_replace('X-Catalogue: update', 'X-Catalogue: upload', $header);
    $ctx = stream_context_create(['http'=>['header'=>$header,'ignore_errors'=>true]]);
    [, $lines] = testHttpResponse($url, $ctx);
    if (!str_contains($lines[0], ' 404 ') || file_exists('upload.php')) throw new Exception('Expected absent plugin');
    // Synthetic plug-in only in the disposable test installation.
    file_put_contents('upload.php', <<<'PLUGIN'
<?php
if (!defined('IN_SCRIPT')) exit;
if ($action === 'upload') echo '<form><input type="file" name="collectionXml"></form>';
elseif ($action === 'uploadxml' && !isset($customField) && $_POST['customField'] === 'test'
    && is_uploaded_file($_FILES['collectionXml']['tmp_name'])) echo 'plugin-ok';
PLUGIN);
    try {
        [$form] = testHttpResponse($url, $ctx);
        if (!str_contains($form, 'name="collectionXml"')) throw new Exception('Missing plug-in form');
        $fields = ['action'=>'uploadxml','customField'=>'test'];
        postXml(403,'test',$fields,'test.xml',false);
        postXml(400,'test',['action'=>'update']);
        if (postXml(200,'test',$fields) !== 'plugin-ok') throw new Exception('Plug-in upload failed');
    } finally {
        unlink('upload.php');
    }
    echo "PASS optional upload plug-in without classic controller\n";
    exit;
}
if (($argv[1] ?? '') === 'rollback') {
    $duplicate = str_replace(['2020','TEST00000003'], ['1988','TEST00000002'], file_get_contents('tests/import/valid.xml'));
    // The browser importer may already have flushed headers when it rolls back.
    $report = postXml([200,500],$duplicate);
    if (str_contains($report, 'id="importCounts"') || !str_contains($report, 'phpdvd_ErrorExit')) throw new Exception('Expected import failure');
    exit;
}
if (($argv[1] ?? '') === 'server') {
    postXml(200,null,["source"=>"server"]);
    exit;
}
function privacyRequest($source, $value='') {
    return json_decode(postXml(200,null,['source'=>$source,'visibility'=>$value]),true,512,JSON_THROW_ON_ERROR);
}
$initial = privacyRequest('privacyRead');
if ($initial['saved'] || $initial['values'] !== [1,1,0,0,1,1,1]) throw new Exception('Unexpected privacy defaults');
$save = ['source'=>'privacySave','visibility'=>'2222222'];
postXml(403,null,$save,'test.xml',false);
postXml(401,null,$save+['auth_pass'=>'']);
postXml(400,null,['source'=>'privacySave','visibility'=>'0000111']);
if (privacyRequest('privacyRead') !== $initial) throw new Exception('Unauthorized privacy change');
postXml(400,null,['source'=>'privacySave','visibility'=>'1111000']);
privacyRequest('privacySave','2222222');
if (str_contains(file_get_contents($base.'cineteca.php'),'id="supplier"')) throw new Exception('Hidden supplier');
$original = file_get_contents('collection.xml');
$xml = str_replace(['2020','20245'],['1998','20246'],file_get_contents('tests/import/invalid.xml'));
postXml(403,$xml,[],'test.xml',false);
postXml(401,$xml,['auth_pass'=>'']);
postXml(422,null);
postXml(422,$xml,[],'test.txt');
postXml(422,'<Collection/>');
postXml(422,'<!DOCTYPE Collection><Collection><DVD/></Collection>');
postXml(422,substr($xml,0,-20),['complete'=>'on']);
postXml(413,str_repeat('x',1100000));
$report = postXml(200,$xml);
if (!str_contains($report,'data-total="3" data-added="0" data-changed="2" data-removed="0" data-years="1" data-missing="1"') ||
    !str_contains($report,'id="theend"') || !str_contains($report,'20246') || str_contains($report,'phpdvd_ErrorExit') || file_get_contents('collection.xml') !== $original)
    throw new Exception('Device update failed');
echo "PASS multipart upload, CSRF, authentication, validation and unchanged server XML\n";
if (privacyRequest('privacyRead') !== ['values'=>[2,2,2,2,2,2,2],'saved'=>true]) throw new Exception('Lost privacy settings');
privacyRequest('privacySave','0111121');
if (privacyRequest('privacyRead')['values'] !== [0,1,1,1,1,2,1]) throw new Exception('Privacy change failed');
privacyRequest('privacyRestore');
if (privacyRequest('privacyRead') !== $initial) throw new Exception('Privacy restore failed');
echo "PASS authenticated privacy settings, persistence through import and restore\n";
