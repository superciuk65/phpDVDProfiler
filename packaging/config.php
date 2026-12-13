<?php
$dbhost='db';
$dbuser=$dbname='dvdtest';
$dbpasswd=getenv('DVD_SECRET') ?: throw new RuntimeException('DVD_SECRET mancante');
$table_prefix='DVDPROFILER_';
$xmlfile='collection.xml';
$update_login=$dbuser;
$update_pass=$dbpasswd;
