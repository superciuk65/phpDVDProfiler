<?php
// Menu > Appearance: header name and logo. Included by catalogue-update.php only
// after CSRF and administrator credentials have been checked.
if (!defined('DVD_CATALOGUE_UPDATE') || !isset($catalogueSource, $brandInput)) exit;
if ($WeCannotContinue) catalogueReject(503);

const CATALOGUE_BRAND_MAX_BYTES = 1048576;
const CATALOGUE_BRAND_MAX_SIDE = 4096;
const CATALOGUE_BRAND_OUTPUT_SIDE = 256;

function brandReply(int $status, array $data): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    exit;
}

function brandFail(string $reason): never {
    brandReply(422, ['error'=>$reason]);
}

function brandProperty(string $property, ?string $value): void {
    global $db, $DVD_PROPERTIES_TABLE;
    $property = $db->sql_escape($property);
    $sql = $value === null
        ? "DELETE FROM $DVD_PROPERTIES_TABLE WHERE property='$property'"
        : "INSERT INTO $DVD_PROPERTIES_TABLE (property,value) VALUES ('$property','".$db->sql_escape($value)."')
           ON DUPLICATE KEY UPDATE value=VALUES(value)";
    if (!$db->sql_query($sql, 0, true)) catalogueReject(503);
}

// Only remove the previous upload recorded in the database.
// Decode only a bounded square PNG. Never render uploaded SVG on the server.
function brandAppIcons(string $logo, $data): void {
    if (!$logo || $data === '') return;
    if (!is_string($data) || strlen($data)>1600000 || !function_exists('imagecreatefromstring') ||
        !function_exists('imagepng')) brandFail('iconWrite');
    $bytes = base64_decode($data, true);
    $info = $bytes ? @getimagesizefromstring($bytes) : false;
    if (!$info || $info[0]!==512 || $info[1]!==512 || $info[2]!==IMAGETYPE_PNG ||
        !($src = @imagecreatefromstring($bytes))) brandFail('image');
    $prefix = dirname(__DIR__).'/'.catalogueIconPrefix($logo);
    foreach (CATALOGUE_APP_SIZES as $size) {
        $dest = $prefix.$size.'.png';
        $tmp = @tempnam(dirname($dest), '.pwa');
        $out = imagecreatetruecolor($size, $size);
        if (!$tmp || !imagecopyresampled($out,$src,0,0,0,0,$size,$size,512,512) ||
            !@imagepng($out,$tmp) || !@chmod($tmp,0644) || !@rename($tmp,$dest)) {
            if ($tmp) @unlink($tmp);
            brandFail('iconWrite');
        }
    }
}

function brandCleanup(): void {
    global $brandLogoSaved, $sitelogo;
    if (!preg_match('/^(png|jpg|webp|svg):([0-9]{12})$/D', (string)$brandLogoSaved, $match)) return;
    $path = CATALOGUE_BRAND_LOGO.'-'.$match[2].'.'.$match[1];
    $file = dirname(__DIR__).'/'.$path;
    $prefix = catalogueIconPrefix(catalogueLogoUrl($path).'?v='.$match[2]);
    foreach (CATALOGUE_APP_SIZES as $size) {
        $icon = dirname(__DIR__).'/'.$prefix.$size.'.png';
        if (is_file($icon) && realpath($icon) !== realpath(dirname(__DIR__).'/'.($sitelogo ?? ''))) @unlink($icon);
    }
    if (is_file($file) && realpath($file) !== realpath(dirname(__DIR__).'/'.($sitelogo ?? ''))) @unlink($file);
}

/** Write the logo through a temporary file in images/, then move it into place. */
function brandWriteLogo(string $uploadId, string $type, callable $write): void {
    $destination = dirname(__DIR__).'/'.CATALOGUE_BRAND_LOGO.'-'.$uploadId.'.'.$type;
    if (file_exists($destination) || is_link($destination)) brandFail('write');
    $dir = dirname(__DIR__).'/'.dirname(CATALOGUE_BRAND_LOGO);
    if (!is_dir($dir) || !is_writable($dir)) brandFail('write');
    $temporary = @tempnam($dir, '.logo');
    if ($temporary === false) brandFail('write');
    try {
        $result = $write($temporary);
        if ($result !== true) {
            @unlink($temporary);
            brandFail(is_string($result) ? $result : 'write');
        }
        @chmod($temporary, 0644);
        $moved = @rename($temporary, $destination);
        if (!$moved) @unlink($temporary);
        $temporary = null;
        if (!$moved) brandFail('write');
    } finally {
        if ($temporary !== null && is_file($temporary)) @unlink($temporary);
    }
}

/** CSS is safe when it cannot load anything or run code. */
function brandSafeCss(string $css): bool {
    if (preg_match('/@import|@font-face|expression\s*\(|javascript:|behavior\s*:|-moz-binding|\\\\|<|&/i', $css)) return false;
    $total = preg_match_all('/url\s*\(/i', $css);
    $safe = preg_match_all('/url\s*\(\s*([\'"]?)#[\w.-]+\1\s*\)/i', $css);
    return $total === $safe;
}

/**
 * Rebuild an uploaded SVG from an allow-list: no DOCTYPE or entities, no scripts,
 * event handlers, foreignObject, images, animation, links or external references.
 * Returns the cleaned document, or null when the file is not a usable SVG.
 */
function brandCleanSvg(string $raw): ?string {
    if (!class_exists('DOMDocument') || $raw === '' || !preg_match('//u', $raw)
        || preg_match('/<!DOCTYPE|<!ENTITY/i', $raw)) return null;
    $svgNs = 'http://www.w3.org/2000/svg';
    $xlinkNs = 'http://www.w3.org/1999/xlink';
    $elements = array_flip(['svg','g','defs','title','desc','symbol','use','path','rect','circle','ellipse',
        'line','polyline','polygon','text','tspan','linearGradient','radialGradient','stop','clipPath','mask',
        'pattern','style','filter','feGaussianBlur','feOffset','feBlend','feColorMatrix','feFlood','feComposite',
        'feMerge','feMergeNode','feDropShadow','feMorphology']);
    $previous = libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $loaded = $doc->loadXML($raw, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $root = $doc->documentElement;
    if (!$loaded || $doc->doctype || !$root || $root->namespaceURI !== $svgNs || $root->localName !== 'svg') return null;
    if ($doc->getElementsByTagName('*')->length > 20000) return null;

    $cleanAttributes = static function (DOMElement $element) use ($xlinkNs): void {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->localName);
            $value = $attribute->value;
            $namespace = $attribute->namespaceURI;
            $keep = $namespace === null || $namespace === ''
                || ($namespace === $xlinkNs && $name === 'href')
                || ($namespace === 'http://www.w3.org/XML/1998/namespace' && $name === 'space');
            if (str_starts_with($name, 'on') || preg_match('/javascript:|data:|vbscript:/i', $value)) $keep = false;
            if ($name === 'href') $keep = $keep && preg_match('/^#[\w.-]+$/D', $value);
            if ($name === 'style' || stripos($value, 'url(') !== false) $keep = $keep && brandSafeCss($value);
            if (!$keep) $element->removeAttributeNode($attribute);
        }
    };
    $clean = static function (DOMElement $node) use (&$clean, $cleanAttributes, $elements, $svgNs): void {
        $cleanAttributes($node);
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMText) continue; // includes CDATA
            if (!$child instanceof DOMElement || $child->namespaceURI !== $svgNs || !isset($elements[$child->localName])) {
                $node->removeChild($child);
                continue;
            }
            if ($child->localName === 'style') {
                if (!brandSafeCss($child->textContent)) {
                    $node->removeChild($child);
                    continue;
                }
                $child->textContent = $child->textContent;
            }
            $clean($child);
            if ($child->localName === 'use' && !$child->hasAttribute('href') && !$child->hasAttributeNS('http://www.w3.org/1999/xlink', 'href'))
                $node->removeChild($child);
        }
    };
    $clean($root);
    foreach (iterator_to_array($doc->childNodes) as $child) if ($child !== $root) $doc->removeChild($child);

    // Scale with CSS: the drawing needs a viewBox and a plain intrinsic size.
    $number = '/^\s*(\d+(?:\.\d+)?)\s*(?:px)?\s*$/D';
    $width = preg_match($number, $root->getAttribute('width'), $w) ? (float)$w[1] : 0;
    $height = preg_match($number, $root->getAttribute('height'), $h) ? (float)$h[1] : 0;
    $box = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox')));
    if (count($box) === 4 && is_numeric($box[2]) && is_numeric($box[3]) && $box[2] > 0 && $box[3] > 0) {
        if ($width <= 0 || $height <= 0) [$width, $height] = [(float)$box[2], (float)$box[3]];
    } elseif ($width > 0 && $height > 0) {
        $root->setAttribute('viewBox', "0 0 $width $height");
    } else {
        return null;
    }
    $root->setAttribute('width', (string)$width);
    $root->setAttribute('height', (string)$height);
    $svg = $doc->saveXML($root);
    return is_string($svg) && $svg !== '' ? "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n".$svg."\n" : null;
}

/**
 * Validate an uploaded image and store it as images/site-logo-<id>.<type>.
 * With GD the picture is decoded and re-encoded (max 256 px), which drops metadata
 * and anything appended to the file; without GD only verified raster images are kept.
 */
function brandStoreLogo($upload, string $uploadId): string {
    if (!is_array($upload) || !is_string($upload['tmp_name'] ?? null) || !is_int($upload['error'] ?? null))
        brandFail('image');
    if (in_array($upload['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) brandFail('size');
    if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) brandFail('image');
    $size = filesize($upload['tmp_name']);
    if ($size === false || $size === 0) brandFail('image');
    if ($size > CATALOGUE_BRAND_MAX_BYTES) brandFail('size');

    $types = [IMAGETYPE_PNG=>['png','image/png'], IMAGETYPE_JPEG=>['jpg','image/jpeg'], IMAGETYPE_WEBP=>['webp','image/webp']];
    $info = @getimagesize($upload['tmp_name']);
    if (!$info || (defined('IMAGETYPE_SVG') && $info[2] === IMAGETYPE_SVG)) {
        // Not a raster image: accept only an SVG rebuilt from a strict allow-list.
        $svg = brandCleanSvg((string)file_get_contents($upload['tmp_name']));
        if ($svg === null) brandFail('image');
        brandWriteLogo($uploadId, 'svg', static fn($target) => file_put_contents($target, $svg) === strlen($svg));
        return 'svg';
    }
    if (!isset($types[$info[2]])) brandFail('image');
    [$width, $height, $kind] = $info;
    [$type, $mime] = $types[$kind];
    if ($width < 1 || $height < 1 || $width > CATALOGUE_BRAND_MAX_SIDE || $height > CATALOGUE_BRAND_MAX_SIDE) brandFail('image');
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detected = $finfo ? finfo_file($finfo, $upload['tmp_name']) : false;
        if ($detected !== false && $detected !== $mime) brandFail('image');
    }

    if ($type === 'webp' && function_exists('imagecreatefromwebp') && !function_exists('imagewebp')) $type = 'png';
    $decoders = ['png'=>'imagecreatefrompng', 'jpg'=>'imagecreatefromjpeg', 'webp'=>'imagecreatefromwebp'];
    $decoder = $decoders[$kind === IMAGETYPE_WEBP ? 'webp' : $type];
    brandWriteLogo($uploadId, $type, static function ($target) use ($upload, $decoder, $type, $width, $height) {
        if (!extension_loaded('gd') || !function_exists($decoder))
            return move_uploaded_file($upload['tmp_name'], $target);
        $source = @$decoder($upload['tmp_name']);
        if (!$source) return 'image';
        $scale = min(1, CATALOGUE_BRAND_OUTPUT_SIDE / max($width, $height));
        $outWidth = max(1, (int)round($width * $scale));
        $outHeight = max(1, (int)round($height * $scale));
        $image = imagecreatetruecolor($outWidth, $outHeight);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $outWidth, $outHeight, $width, $height);
        return match ($type) {
            'png' => imagepng($image, $target, 9),
            'jpg' => imagejpeg($image, $target, 90),
            'webp' => imagewebp($image, $target, 90),
        };
    });
    return $type;
}

if ($catalogueSource === 'brandIcon') {
    $format = $brandInput['format'];
    if (!in_array($format, ['dvd','bluray','4k'], true)) catalogueReject(400);
    $dir = dirname(__DIR__).'/gfx/formats';
    $target = $dir.'/uploaded-'.$format.'.svg';
    if (!is_dir($dir) || !is_writable($dir) || is_link($target)) brandFail('iconWrite');
    if ($brandInput['reset'] === '1') {
        if (is_file($target) && !@unlink($target)) brandFail('iconWrite');
        brandReply(200, ['ok'=>true]);
    }
    $file = $brandInput['file'];
    if (!is_array($file) || !is_string($file['tmp_name'] ?? null)) brandFail('image');
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) brandFail('size');
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) brandFail('image');
    if (filesize($file['tmp_name']) > CATALOGUE_BRAND_MAX_BYTES) brandFail('size');
    $svg = brandCleanSvg((string)file_get_contents($file['tmp_name']));
    if ($svg === null) brandFail('image');
    $temp = @tempnam($dir, '.icon');
    if (!$temp) brandFail('iconWrite');
    if (@file_put_contents($temp, $svg) !== strlen($svg) || !@chmod($temp, 0644) || !@rename($temp, $target)) {
        @unlink($temp);
        brandFail('iconWrite');
    }
    brandReply(200, ['ok'=>true]);
}

if ($catalogueSource === 'brandSave') {
    // Validate everything before touching files or the database.
    $name = $brandInput['name'];
    $logoMode = $brandInput['logo'];
    if (!is_string($name) || !is_string($logoMode) || !in_array($logoMode, ['keep','upload','none','config'], true))
        catalogueReject(400);
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    if (!preg_match('//u', $name) || preg_match('/\p{C}/u', $name) || mb_strlen($name) > CATALOGUE_BRAND_MAX_NAME)
        brandFail('name');
    if ($logoMode !== 'upload' && $brandInput['file'] !== null && ($brandInput['file']['error'] ?? null) !== UPLOAD_ERR_NO_FILE)
        catalogueReject(400);

    if ($logoMode === 'upload') {
        $uploadId = sprintf('%06d%06d', random_int(0, 999999), random_int(0, 999999));
        $type = brandStoreLogo($brandInput['file'], $uploadId);
        brandAppIcons(CATALOGUE_BRAND_LOGO.'-'.$uploadId.'.'.$type.'?v='.$uploadId, $brandInput['appIcon']);
        brandProperty('CatalogueBrandLogo', $type.':'.$uploadId);
        brandCleanup();
    } elseif ($logoMode === 'keep') {
        brandAppIcons(catalogueBrand()['logo'], $brandInput['appIcon']);
    } elseif ($logoMode === 'none') {
        brandProperty('CatalogueBrandLogo', 'none');
        brandCleanup();
    } elseif ($logoMode === 'config') {
        brandProperty('CatalogueBrandLogo', null);
        brandCleanup();
    }
    brandProperty('CatalogueBrandName', $name === '' || $name === catalogueBrand()['configName'] ? null : $name);
    brandReply(200, ['ok'=>true]);
}
if ($catalogueSource === 'brandRestore') {
    brandProperty('CatalogueBrandName', null);
    brandProperty('CatalogueBrandLogo', null);
    brandCleanup();
    brandReply(200, ['ok'=>true]);
}
// brandRead
$brand = catalogueBrand();
$imagesDir = dirname(__DIR__).'/'.dirname(CATALOGUE_BRAND_LOGO);
$icons = array_values(array_filter(['dvd','bluray','4k'],
    static fn($key) => is_file(dirname(__DIR__).'/gfx/formats/uploaded-'.$key.'.svg')));
brandReply(200, ['canRenderIcon'=>function_exists('imagepng') && function_exists('imagecreatefromstring'), 'icons'=>$icons, 'name'=>$brand['name'], 'configName'=>$brand['configName'], 'logo'=>$brand['logo'],
    'mode'=>$brand['mode'], 'configLogo'=>catalogueLogoUrl($sitelogo ?? '') !== '', 'saved'=>$brand['saved'],
    'writable'=>is_dir($imagesDir) && is_writable($imagesDir), 'maxBytes'=>CATALOGUE_BRAND_MAX_BYTES,
    'maxName'=>CATALOGUE_BRAND_MAX_NAME]);
