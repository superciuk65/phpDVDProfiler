<?php
if (PHP_SAPI !== 'cli') exit;
define('IN_SCRIPT', true);
require __DIR__.'/../../includes/functions.php';

$lan = ['127.0.0.1', '192.168.1.', '::1', ''];
foreach (['127.0.0.1'=>true, '127.0.0.10'=>false, '192.168.1.9'=>true,
          '192.168.10.9'=>false, '::1'=>true, ''=>false, '203.0.113.1'=>false] as $ip=>$expected) {
    $server = ['REMOTE_ADDR'=>$ip];
    if (isDirectCatalogueClient($server, $lan) !== $expected) throw new Exception('Incorrect LAN decision');
    foreach (['HTTP_FORWARDED','HTTP_X_FORWARDED_FOR','HTTP_CLIENT_IP','HTTP_X_REAL_IP'] as $header) {
        if (isDirectCatalogueClient($server + [$header=>'127.0.0.1'], $lan))
            throw new Exception('Forwarded request considered local');
    }
}
echo "PASS direct peer and forwarded client privacy\n";
