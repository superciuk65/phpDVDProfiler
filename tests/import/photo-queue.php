<?php
if (PHP_SAPI !== 'cli') exit;
define('DVD_CATALOGUE_UPDATE',true);
$photoInput=[];
$table_prefix='fixture_';
require __DIR__.'/../../admin/catalogue-photo-review.php';
$db=new class {
    public $errors=[];
    public $statements=[];
    function sql_escape($value) { return $value; }
    function sql_query($sql) {
        if (str_starts_with($sql,'CREATE TABLE')) return true;
        $this->statements[]=$sql;
        if ($this->errors) throw new mysqli_sql_exception('simulated',array_shift($this->errors));
        return true;
    }
};
$items=[];
foreach (['b','a'] as $letter) $items[]=['kind'=>'cast','ref'=>str_repeat($letter,64),'person'=>1];
$db->errors=[1213,1213];
photoQueueSave('TEST',$items,true);
photoQueueSave('TEST',array_reverse($items),true);
if (count($db->statements)!==4 || count(array_unique($db->statements))!==1) throw new Exception('Inconsistent lock order or retry');
foreach ([1213=>3,1205=>1,1062=>1] as $code=>$expected) {
    $db->statements=[];
    $db->errors=array_fill(0,4,$code);
    try {
        photoQueueSave('TEST',$items,true);
        throw new Exception('Expected database failure');
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode()!==$code || count($db->statements)!==$expected) throw $e;
    }
}
echo "PASS review queue lock ordering and bounded deadlock retries\n";
