<?php
require __DIR__.'/bootstrap.php';
$requestedTable = maintenanceOption('/^(?:table=(\$?[a-zA-Z0-9_]+))?$/D', '[table=NAME]');
require dirname(__DIR__).'/global.php';

function DisplayAResultSet(&$db, $sql) {
    $result = $db->sql_query($sql);
    if (!$result) exit(1);
    $firstrow = true;
    while ($row = $db->sql_fetchrow($result)) {
        if ($firstrow) {
            $firstrow = false;
            echo "<table border=1><tr>\n";
            foreach ($row as $key => $value) {
                echo "<th>$key</th>";
            }
            echo "</tr>\n";
        }
        echo "<tr>";
        foreach ($row as $key => $value) {
            echo "<td>".htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</td>\n";
        }
        echo "</tr>\n";
    }
    if (!$firstrow) echo "</table>\n";
    $db->sql_freeresult($result);
    unset($row);
}

$table = $DVD_STATS_TABLE;
if ($requestedTable !== null) {
    $table = null;
    foreach ($GLOBALS as $name => $value) {
        if (preg_match('/^DVD_(?:[A-Z_]+_)?TABLE$/D', $name) && is_string($value)
            && ($requestedTable === '$'.$name || $requestedTable === $value)) {
            $table = $value;
            break;
        }
    }
    if ($table === null) {
        fwrite(STDERR, "Unknown catalogue table.\n");
        exit(2);
    }
}
echo "<html><head><title>Dump of table $table</title></head><body>\n";
DisplayAResultSet($db, "SELECT * FROM `$table`");
echo "</body></html>\n";
