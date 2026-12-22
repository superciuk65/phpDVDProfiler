<?php
if (PHP_SAPI !== 'cli') exit;
define('PORTRAIT_TEST',true);
require __DIR__.'/brand.php';
function verifyPortrait($ok,$label) {
    if (!$ok) throw new Exception($label);
}
$a=['source'=>'photos'];
$grant=brandPost(200,$a+['op'=>'open']);
$header.="X-Photo-Token: ".$grant['token']."\r\n";
$filter=$a+['op'=>'review','bulk'=>'1','kind'=>'priority'];
$queue=brandPost(200,$filter+['batch'=>'snapshot'])['queue'];
verifyPortrait($queue===['crew:84','cast:83','cast:81'],'owned distinct profiles in descending order');
brandPost(400,$filter+['batch'=>'["film:1"]']);
$page=$filter+['batch'=>json_encode([...$queue,'cast:82','cast:81'])];
$items=brandPost(200,$page)['items'];
verifyPortrait(array_column($items,'name')===['Test Writer','Test Actor'],'priority, threshold, duplicates and retry deadline');
file_put_contents('headshots/cast/Test Actor.jpg','fixture');
verifyPortrait(array_column(brandPost(200,$page)['items'],'name')===['Test Writer'],'local portraits rechecked');
echo "PASS priority portrait queue, distinct credits, local files and negative cache\n";
