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
        $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"".(defined('PORTRAIT_TEST')?'portrait':'brand_file')."\"; filename=\"{$file[0]}\"\r\nContent-Type: {$file[1]}\r\n\r\n{$file[2]}\r\n";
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
if (defined('PORTRAIT_TEST')) return;
$request = ['source'=>'diagnostics'];
brandPost(403, $request, null, false);
brandPost(401, $request, null, true, 'wrong');
$report = brandPost(200, $request);
if (!isset($report['profiles'],$report['database'],$report['extensions']['mysqli'],$report['directories'])
    || str_contains(json_encode($report),$secret) || str_contains(json_encode($report),'TEST00000001'))
    throw new Exception('Unexpected administrative report');
echo "PASS diagnostics authentication, CSRF and aggregate report\n";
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

file_put_contents('images/site-logo.png', 'manual');
// SVG: rebuilt from an allow-list, never stored as uploaded.
$hostile = <<<'SVG'
<?xml version="1.0"?><?xml-stylesheet href="https://evil.invalid/x.css"?>
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:x="urn:x" viewBox="0 0 40 20" onload="alert(1)">
<!-- note --><script>alert(2)</script><style>@import url(https://evil.invalid/a.css);</style>
<style>.a{fill:url(#grad)}</style><defs><linearGradient id="grad"><stop offset="0" stop-color="red"/></linearGradient></defs>
<foreignObject><iframe xmlns="http://www.w3.org/1999/xhtml" src="https://evil.invalid"/></foreignObject>
<image href="https://evil.invalid/i.png"/><a href="javascript:alert(3)"><rect width="5" height="5"/></a>
<set attributeName="onclick" to="alert(4)"/><use xlink:href="https://evil.invalid/s.svg#x"/><use href="#grad"/>
<rect class="a" width="40" height="20" onclick="alert(5)" style="fill:url(https://evil.invalid/f)" x:bad="1"/>
<circle cx="10" cy="10" r="5" fill="url(#grad)" style="stroke:blue"/></svg>
SVG;
brandSave(200, 'Cinema', 'upload', ['logo.svg', 'image/svg+xml', $hostile]);
$svgPath = brandRead()['logo'];
$svgPath = explode('?', $svgPath)[0];
$stored = file_get_contents($svgPath);
foreach (['script', 'onload', 'onclick', 'foreignObject', 'iframe', 'image', 'javascript', 'evil', '<a', '<set', 'x:bad', '@import', '<!--', 'stylesheet'] as $needle)
    if (stripos($stored, $needle) !== false) throw new Exception("SVG kept $needle");
foreach (['viewBox="0 0 40 20"', 'width="40"', 'height="20"', '.a{fill:url(#grad)}', '<use href="#grad"/>', 'fill="url(#grad)"', 'style="stroke:blue"'] as $needle)
    if (!str_contains($stored, $needle)) throw new Exception("SVG lost $needle");
if (!preg_match('~src="images/site-logo-\d{12}\.svg\?v=\d+"~', brandPage())) throw new Exception('SVG logo not shown');
$entities = '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY a "aaaaaaaa">]><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1">&a;</svg>';
brandSave(422, 'Cinema', 'upload', ['logo.svg', 'image/svg+xml', $entities]);
brandSave(422, 'Cinema', 'upload', ['logo.svg', 'image/svg+xml', '<html xmlns="http://www.w3.org/1999/xhtml"><script>1</script></html>']);
brandSave(422, 'Cinema', 'upload', ['logo.svg', 'image/svg+xml', '<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>']);
brandSave(422, 'Cinema', 'upload', ['logo.svg', 'image/svg+xml', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><rect>']);
if (glob('images/site-logo-*.*') !== [$svgPath]) throw new Exception('Rejected SVG replaced the logo');
brandSave(200, 'Cinema', 'none');

// Raster images: re-encoded and scaled.
brandSave(422, 'Cinema', 'upload', ['logo.png', 'image/png', '<?php echo 1;']);
brandSave(422, 'Cinema', 'upload', ['logo.png', 'image/png', "GIF89a\x01\x00\x01\x00\x00\x00\x00;"]);
brandSave(422, 'Cinema', 'upload', ['logo.png', 'image/png', str_repeat('x', 1048577)]);
brandSave(422, 'Cinema', 'upload');
brandSave(400, 'Cinema', 'keep', ['logo.png', 'image/png', png(10, 10)]);
if (glob('images/site-logo-*.*') || glob('images/.logo*')) throw new Exception('Rejected logo left files behind');
// A valid header with a broken body fails in GD after the temporary file exists.
brandSave(422, 'Cinema', 'upload', ['broken.png', 'image/png', substr(png(300, 300), 0, 60)]);
if (glob('images/site-logo-*.*') || glob('images/.logo*')) throw new Exception('Broken image left files behind');
brandSave(200, 'Cinema', 'upload', ['big.png', 'image/png', png(800, 200).'<?php echo 1;']);
$stored = brandRead();
if ($stored['mode'] !== 'upload' || !preg_match('~^images/site-logo-\d{12}\.png\?v=\d+$~D', $stored['logo']))
    throw new Exception('Logo not stored');
$size = getimagesize(explode('?', $stored['logo'])[0]);
if ([$size[0], $size[1]] !== [256, 64] || str_contains(file_get_contents(explode('?', $stored['logo'])[0]), '<?php'))
    throw new Exception('Logo not re-encoded');
if (!str_contains(brandPage(), 'src="'.$stored['logo'].'"')) throw new Exception('Logo not shown');
brandSave(200, 'Cinema', 'upload', ['photo.jpg', 'image/jpeg', (function () {
    ob_start(); imagejpeg(imagecreatetruecolor(40, 40)); return ob_get_clean();
})()]);
if (glob('images/site-logo-*.*') !== [explode('?', brandRead()['logo'])[0]]) throw new Exception('Old logo not replaced');

brandPost(200, ['source'=>'brandSave','brand_name'=>'Cinema','brand_logo'=>'keep',
    'app_icon'=>base64_encode(file_get_contents('gfx/app-icon-512.png'))]);
foreach ([152,167,180,192,512] as $size) {
    $paths = glob("images/pwa-*-$size.png");
    if (count($paths)!==1 || getimagesize($paths[0])[0]!==$size) throw new Exception('Missing app icon');
}
if (!str_contains(brandPage(), 'href="images/pwa-')) throw new Exception('Missing touch icon');

// Standard icon, then restore the configuration files.
brandSave(200, 'Cinema', 'none');
if (glob('images/pwa-*.png') || brandRead()['mode'] !== 'none' || glob('images/site-logo-*.*') || str_contains(brandPage(), 'id="siteLogo"'))
    throw new Exception('Standard icon not restored');
brandPost(200, ['source'=>'brandRestore']);
if (brandRead() !== $initial || !str_contains(brandPage(), '<span>phpDVDProfiler</span></a>'))
    throw new Exception('Appearance restore failed');
if (file_get_contents('images/site-logo.png') !== 'manual') throw new Exception('Manual logo lost');
echo "PASS authenticated appearance: name escaping, image validation, re-encoding, SVG sanitizing and restore\n";

$icon = ['source'=>'brandIcon','format'=>'dvd'];
$art = ['custom.svg','image/svg+xml',$hostile];
brandPost(403, $icon, $art, false);
brandPost(401, $icon, $art, true, 'wrong');
brandPost(400, ['format'=>'other']+$icon, $art);
brandPost(422, $icon, ['bad.svg','image/svg+xml','not SVG']);
file_put_contents('gfx/formats/dvd.svg','manual');
foreach (['dvd','bluray','4k'] as $key) {
    $request = ['format'=>$key]+$icon;
    brandPost(200, $request, $art);
    $path = "gfx/formats/uploaded-$key.svg";
    if (!is_file($path) || str_contains(file_get_contents($path),'evil.invalid')
        || !str_contains(str_replace('\\/','/',brandPage()), $path.'?v=')) throw new Exception('Icon failed '.$key);
    brandPost(200, $request+['reset_icon'=>'1']);
    // The HTTP server deleted the file in another process. Refresh the CLI stat cache.
    clearstatcache(true, $path);
    if (is_file($path)) throw new Exception('Icon reset failed');
}
if (file_get_contents('gfx/formats/dvd.svg') !== 'manual') throw new Exception('Manual icon lost');
unlink('gfx/formats/dvd.svg');
brandPost(200, ['source'=>'privacySave','visibility'=>'12001110']);
if (brandPost(200, ['source'=>'privacyRead'])['values'][7] !== 0) throw new Exception('Date choice lost');
brandPost(200, ['source'=>'privacyRestore']);
echo "PASS icon uploads, reset and independent date setting\n";
