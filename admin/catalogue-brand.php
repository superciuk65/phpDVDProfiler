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

/** Remove every uploaded logo except the one being kept. */
function brandCleanup(?string $keep = null): void {
    $root = dirname(__DIR__).'/';
    foreach (CATALOGUE_BRAND_TYPES as $type) {
        $file = $root.CATALOGUE_BRAND_LOGO.'.'.$type;
        if ($type !== $keep && is_file($file)) @unlink($file);
    }
}

/**
 * Validate an uploaded image and store it as images/site-logo.<type>.
 * With GD the picture is decoded and re-encoded (max 256 px), which drops metadata
 * and anything appended to the file; without GD only verified raster images are kept.
 */
function brandStoreLogo($upload): string {
    if (!is_array($upload) || !is_string($upload['tmp_name'] ?? null) || !is_int($upload['error'] ?? null))
        brandFail('image');
    if (in_array($upload['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) brandFail('size');
    if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) brandFail('image');
    $size = filesize($upload['tmp_name']);
    if ($size === false || $size === 0) brandFail('image');
    if ($size > CATALOGUE_BRAND_MAX_BYTES) brandFail('size');

    $types = [IMAGETYPE_PNG=>['png','image/png'], IMAGETYPE_JPEG=>['jpg','image/jpeg'], IMAGETYPE_WEBP=>['webp','image/webp']];
    $info = @getimagesize($upload['tmp_name']);
    if (!$info || !isset($types[$info[2]])) brandFail('image');
    [$width, $height, $kind] = $info;
    [$type, $mime] = $types[$kind];
    if ($width < 1 || $height < 1 || $width > CATALOGUE_BRAND_MAX_SIDE || $height > CATALOGUE_BRAND_MAX_SIDE) brandFail('image');
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detected = $finfo ? finfo_file($finfo, $upload['tmp_name']) : false;
        if ($detected !== false && $detected !== $mime) brandFail('image');
    }

    $dir = dirname(__DIR__).'/'.dirname(CATALOGUE_BRAND_LOGO);
    if (!is_dir($dir) || !is_writable($dir)) brandFail('write');
    $temporary = @tempnam($dir, '.logo');
    if ($temporary === false) brandFail('write');
    try {
        $decoders = ['png'=>'imagecreatefrompng', 'jpg'=>'imagecreatefromjpeg', 'webp'=>'imagecreatefromwebp'];
        if (extension_loaded('gd') && function_exists($decoders[$type])) {
            $source = @$decoders[$type]($upload['tmp_name']);
            if (!$source) brandFail('image');
            $scale = min(1, CATALOGUE_BRAND_OUTPUT_SIDE / max($width, $height));
            $outWidth = max(1, (int)round($width * $scale));
            $outHeight = max(1, (int)round($height * $scale));
            $image = imagecreatetruecolor($outWidth, $outHeight);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
            imagecopyresampled($image, $source, 0, 0, 0, 0, $outWidth, $outHeight, $width, $height);
            if ($type === 'webp' && !function_exists('imagewebp')) $type = 'png';
            $written = match ($type) {
                'png' => imagepng($image, $temporary, 9),
                'jpg' => imagejpeg($image, $temporary, 90),
                'webp' => imagewebp($image, $temporary, 90),
            };
            if (!$written) brandFail('write');
        } elseif (!move_uploaded_file($upload['tmp_name'], $temporary)) {
            brandFail('write');
        }
        @chmod($temporary, 0644);
        if (!@rename($temporary, dirname(__DIR__).'/'.CATALOGUE_BRAND_LOGO.'.'.$type)) brandFail('write');
        $temporary = null;
    } finally {
        if ($temporary !== null && is_file($temporary)) @unlink($temporary);
    }
    return $type;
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
        $type = brandStoreLogo($brandInput['file']);
        brandProperty('CatalogueBrandLogo', $type.':'.time());
        brandCleanup($type);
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
brandReply(200, ['name'=>$brand['name'], 'configName'=>$brand['configName'], 'logo'=>$brand['logo'],
    'mode'=>$brand['mode'], 'configLogo'=>catalogueLogoUrl($sitelogo ?? '') !== '', 'saved'=>$brand['saved'],
    'writable'=>is_dir($imagesDir) && is_writable($imagesDir), 'maxBytes'=>CATALOGUE_BRAND_MAX_BYTES,
    'maxName'=>CATALOGUE_BRAND_MAX_NAME]);
