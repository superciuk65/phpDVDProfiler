<?php
require __DIR__.'/bootstrap.php';
maintenanceOption('/^--apply$/D', '--apply');
require dirname(__DIR__).'/global.php';
if (!$db->sql_query("UPDATE $DVD_PROPERTIES_TABLE SET value='0.0' WHERE property='db_schema_version'")) exit(1);

echo "Your database schema has been invalidated - you need to run an update now\n";
