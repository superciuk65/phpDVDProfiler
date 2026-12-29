<?php
// Called only after the update controller has verified the administrator.
if (!defined('DVD_CATALOGUE_UPDATE') || ($catalogueSource ?? '') !== 'diagnostics') exit;

function catalogueDiagnostics(): array {
    global $db, $DVD_TABLE, $DVD_BOXSET_TABLE, $img_physpath, $thumbnails, $getimages, $headcast, $headcrew;
    $query = static function(string $sql) use ($db) {
        $result = $db->sql_query($sql, 0, true);
        if (!$result) throw new RuntimeException();
        return $result;
    };
    $version = $db->sql_fetchrow($query('SELECT VERSION() AS v'))['v'];
    preg_match('/^(?:5\.5\.5-)?([0-9.]+)/', $version, $parts);
    $server = (stripos($version,'MariaDB') !== false ? 'MariaDB ' : 'MySQL ') . ($parts[1] ?? '');
    $size = null;
    try {
        $row = $db->sql_fetchrow($query('SELECT SUM(DATA_LENGTH+INDEX_LENGTH) AS bytes
            FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()'));
        if (isset($row['bytes'])) $size = round($row['bytes']/1048576, 2);
    } catch (Throwable) {
        // Some managed hosts restrict metadata.
    }
    $extensions = [];
    foreach (['mysqli','mbstring','intl','gd','xml','xmlreader','session'] as $name)
        $extensions[$name] = extension_loaded($name);
    $directories = [];
    foreach (['images'=>'images','covers'=>$img_physpath,'thumbnails'=>$img_physpath.$thumbnails,
        'cast'=>$headcast,'crew'=>$headcrew,'gfx/formats'=>'gfx/formats'] as $name=>$dir) {
        $directories[$name] = is_dir($dir) ? is_writable($dir) : null;
    }
    $local = $getimages > 0 && $getimages != 3 && is_dir($img_physpath) && is_readable($img_physpath);
    $profiles = $negative = $front = $back = $thumb = 0;
    $rows = $query("SELECT id,countas FROM $DVD_TABLE");
    while ($row = $db->sql_fetchrow($rows)) {
        ++$profiles;
        if ((int)$row['countas'] < 0) ++$negative;
        if (!$local) continue;
        $id = $row['id'];
        if (!catalogueCoverUrl($id,true)) ++$front;
        elseif (!catalogueCoverUrl($id,true,true)) ++$thumb;
        if (!catalogueCoverUrl($id,false)) ++$back;
    }
    $links = $db->sql_fetchrow($query("SELECT COUNT(*) AS n FROM $DVD_BOXSET_TABLE b
        LEFT JOIN $DVD_TABLE p ON p.id=b.id LEFT JOIN $DVD_TABLE c ON c.id=b.child
        WHERE b.id=b.child OR p.id IS NULL OR c.id IS NULL"));
    return ['version'=>PHPDVDPROFILER_RELEASE, 'php'=>PHP_VERSION, 'database'=>$server,
        'size'=>$size, 'extensions'=>$extensions, 'directories'=>$directories,
        'profiles'=>$profiles, 'negative'=>$negative, 'links'=>(int)$links['n'],
        'artwork'=>$local ? ['front'=>$front,'back'=>$back,'thumb'=>$thumb] : null];
}

header('Content-Type: application/json; charset=UTF-8');
try {
    echo json_encode(catalogueDiagnostics(), JSON_THROW_ON_ERROR);
} catch (Throwable) {
    catalogueReject(503);
}
