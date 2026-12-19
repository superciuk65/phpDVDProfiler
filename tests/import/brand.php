<?php
// Menu > Appearance: authenticated header name and logo upload.
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/http.php';
$base = 'http://127.0.0.1:8124/';
$url = $base.'catalogue-update.php';
$header = "X-Catalogue: update\r\n";
$login = getenv('DVD_TEST_LOGIN') ?: getenv('DVD_TEST_NAME');
$secret = getenv('DVD_TEST_SECRET');
[$token, $lines] = testHttpResponse($url, stream_context_create(['http'=>['header'=>$header]]));
if (!preg_match('/^[a-f0-9]{64}$/D', $token) || !preg_match('/Set-Cookie: ([^;]+)/i', implode("\n", $lines), $cookie))
    throw new Exception('Missing CSRF session');
$header .= "Cookie: ".$cookie[1]."\r\n";

function brandPost($status, array $fields, ?array $file=null, bool $csrf=true, ?string $pass=null) {
    global $url, $header, $token, $login, $secret;
    $boundary = bin2hex(random_bytes(16));
    $body = '';
    foreach ($fields + ['auth_login'=>$login, 'auth_pass'=>$pass ?? $secret] as $key=>$value)
        $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n";
    if ($file)
        $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"brand_file\"; filename=\"{$file[0]}\"\r\nContent-Type: {$file[1]}\r\n\r\n{$file[2]}\r\n";
    $body .= "--$boundary--\r\n";
    $headers = $header."Content-Type: multipart/form-data; boundary=$boundary\r\n";
    if ($csrf) $headers .= "X-CSRF-Token: $token\r\n";
    [$result, $lines] = testHttpResponse($url, stream_context_create(['http'=>[
        'method'=>'POST', 'header'=>$headers, 'content'=>$body, 'ignore_errors'=>true]]));
    $code = (int)explode(' ', $lines[0])[1];
    if ($code !== $status || str_contains($result, 'Fatal error') || str_contains($result, 'Warning'))
        throw new Exception("Unexpected response $code for ".($fields['source'] ?? '?').": $result");
    return $result === '' ? null : json_decode($result, true, 512, JSON_THROW_ON_ERROR);
}
function brandRead() { return brandPost(200, ['source'=>'brandRead']); }
function brandSave($status, $name, $logo, $file=null) {
    return brandPost($status, ['source'=>'brandSave', 'brand_name'=>$name, 'brand_logo'=>$logo], $file);
}
function brandPage() {
    global $base;
    return file_get_contents($base.'index.php');
}
function png($width, $height) {
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
    ob_start();
    imagepng($image);
    return ob_get_clean();
}

$initial = brandRead();
if ($initial['saved'] || $initial['name'] !== 'phpDVDProfiler' || $initial['mode'] !== 'config' || !$initial['writable'])
    throw new Exception('Unexpected appearance defaults');
if (!str_contains(brandPage(), '<span>phpDVDProfiler</span></a>')) throw new Exception('Missing default brand');

// Credentials and CSRF guard every change.
brandPost(403, ['source'=>'brandSave', 'brand_name'=>'X', 'brand_logo'=>'keep'], null, false);
brandPost(401, ['source'=>'brandSave', 'brand_name'=>'X', 'brand_logo'=>'keep'], null, true, 'wrong');
brandPost(401, ['source'=>'brandRead'], null, true, '');
brandSave(400, 'X', 'remote');
if (brandRead() !== $initial) throw new Exception('Unauthorized appearance change');

// Name validation and escaping.
brandSave(422, str_repeat('n', 41), 'keep');
brandSave(422, "Bad\x07name", 'keep');
brandSave(200, '  Cinema <Tank> & co  ', 'keep');
$page = brandPage();
if (!str_contains($page, '<span>Cinema &lt;Tank&gt; &amp; co</span></a>') || !str_contains($page, '· Cinema &lt;Tank&gt; &amp; co</title>'))
    throw new Exception('Brand name not escaped or not applied');

// Only real raster images, re-encoded and scaled.
$svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
brandSave(422, 'Cinema', 'upload', ['logo.svg', 'image/svg+xml', $svg]);
brandSave(422, 'Cinema', 'upload', ['logo.png', 'image/png', '<?php echo 1;']);
brandSave(422, 'Cinema', 'upload', ['logo.png', 'image/png', "GIF89a\x01\x00\x01\x00\x00\x00\x00;"]);
brandSave(422, 'Cinema', 'upload', ['logo.png', 'image/png', str_repeat('x', 1048577)]);
brandSave(422, 'Cinema', 'upload');
brandSave(400, 'Cinema', 'keep', ['logo.png', 'image/png', png(10, 10)]);
if (glob('images/site-logo.*') || glob('images/.logo*')) throw new Exception('Rejected logo left files behind');
brandSave(200, 'Cinema', 'upload', ['big.png', 'image/png', png(800, 200).'<?php echo 1;']);
$stored = brandRead();
if ($stored['mode'] !== 'upload' || !preg_match('~^images/site-logo\.png\?v=\d+$~D', $stored['logo']))
    throw new Exception('Logo not stored');
$size = getimagesize('images/site-logo.png');
if ([$size[0], $size[1]] !== [256, 64] || str_contains(file_get_contents('images/site-logo.png'), '<?php'))
    throw new Exception('Logo not re-encoded');
if (!str_contains(brandPage(), 'src="'.$stored['logo'].'"')) throw new Exception('Logo not shown');
brandSave(200, 'Cinema', 'upload', ['photo.jpg', 'image/jpeg', (function () {
    ob_start(); imagejpeg(imagecreatetruecolor(40, 40)); return ob_get_clean();
})()]);
if (glob('images/site-logo.*') !== ['images/site-logo.jpg']) throw new Exception('Old logo not replaced');

// Standard icon, then restore the configuration files.
brandSave(200, 'Cinema', 'none');
if (brandRead()['mode'] !== 'none' || glob('images/site-logo.*') || str_contains(brandPage(), 'id="siteLogo"'))
    throw new Exception('Standard icon not restored');
brandPost(200, ['source'=>'brandRestore']);
if (brandRead() !== $initial || !str_contains(brandPage(), '<span>phpDVDProfiler</span></a>'))
    throw new Exception('Appearance restore failed');
echo "PASS authenticated appearance: name escaping, image validation, re-encoding and restore\n";
