<?php
if (PHP_SAPI !== 'cli') exit;
define('DVD_CATALOGUE_UPDATE',true);
define('PHPDVD_TMDB_BULK',true);
$photoInput=['film'=>'TEST','bulk'=>$argv[1] ?? '0'];
$op='film';
$locale='it';
$table_prefix=$headcast=$headcrew='';
$castsubs=$crewsubs=[];
$DVD_TABLE='titles';
$DVD_ACTOR_TABLE='actors';
$DVD_CREDITS_TABLE='crew';
$DVD_COMMON_ACTOR_TABLE=$DVD_COMMON_CREDITS_TABLE='names';
$db=new class {
    function sql_escape($s){return $s;}
    function sql_query($s){return !str_contains($s,'dvd_tmdb_cache');}
};
function libraryRows($sql) {
    if (str_contains($sql,'FROM titles')) return [['title'=>'Fixture','originaltitle'=>'','productionyear'=>2000]];
    if (str_contains($sql,'dvd_tmdb_movies')) return [['tmdb_id'=>88]];
    if (!str_contains($sql,'FROM actors')) return [];
    $rows=[];
    foreach (range(1,6) as $i) $rows[]=['caid'=>$i,'fullname'=>"Ji-tae Yoo$i",'firstname'=>'Ji-tae','lastname'=>"Yoo$i",
        'middlename'=>'','creditedas'=>'','part'=>"Role$i",'birthyear'=>1980];
    return $rows;
}
function photoApi($path,$params) {
    if ($path==='movie/88/credits') {
        $cast=[];
        foreach (range(1,6) as $i) $cast[]=['id'=>$i,'name'=>"유지태$i",'character'=>"Role$i",'profile_path'=>'/test.jpg'];
        return ['id'=>88,'cast'=>$cast,'crew'=>[]];
    }
    if ($params['language']!=='en-US') throw new Exception('Missing English lookup');
    $i=(int)substr($path,7);
    return ['id'=>$i,'name'=>$i===4?'Yoo4 Ji Tae':'Other','birthday'=>$i===6?'1981-01-01':'1980-01-01',
        'also_known_as'=>$i===5?[]:["Yoo$i Ji-tae"]];
}
function photoTitle($s){return strtolower($s);}
function photoHasPortrait(...$args){return false;}
function photoPath($s){return true;}
function photoLinkTable(){return 'links';}
function photoTicket(...$args){return 'test';}
function photoQueueSave(...$args){}
function photoReply($data){
    global $photoInput;
    $single=$photoInput['bulk']==='0';
    if (array_column($data['items'],'candidate')!==($single?[1,2,3,4]:[1,2,3])
        || $data['items'][4]['suggestion']!==5 || isset($data['items'][4]['ticket'])
        || $data['items'][4]['reason']!=='role' || ($single && $data['items'][5]['reason']!=='birth'))
        throw new Exception('Incorrect portrait match');
    echo "PASS primary name, reversed aliases, role and birth safeguards, bulk=".$photoInput['bulk']."\n";
    exit;
}
require __DIR__.'/../../admin/catalogue-photo-films.php';
