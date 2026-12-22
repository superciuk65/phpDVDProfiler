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
$case=$argv[1];
$labels=[
    'ordinal'=>'Fixture: The Complete Second Series: Disc 6',
    'cardinal'=>'Fixture: Season Two: Stagione Due',
    'italian'=>'Fixture: la seconda stagione completa',
    'episode'=>'Fixture - Stagione 2 - Ep. 13-24',
    'final'=>'Fixture: The Complete Second Season: The Final Season: Disc Four',
    'part'=>'Fixture: la seconda stagione - Prima parte',
    'disc'=>'Fixture: Disco 3',
    'complete'=>'Fixture: La serie completa',
    'conflict'=>'Fixture: Prima stagione',
];
$photoInput['bulk']='1';
$season=in_array($case,['season','wrongSeason','manual','ordinal','cardinal','italian','episode','final','part','conflict'],true);
function libraryRows($sql) {
    global $case,$season,$labels;
    if (str_contains($sql,'FROM titles')) return [['title'=>$labels[$case] ?? ($season?'Fixture - Stagione 2':'Fixture'),
        'originaltitle'=>$case==='conflict'?'Fixture S02':'Fixture','productionyear'=>2000]];
    if (str_contains($sql,'dvd_tmdb_movies')) return $case==='manual'?[['tmdb_id'=>77,'media'=>'movie']]:[];
    if (!str_contains($sql,'FROM actors')) return [];
    $rows=[];
    foreach ([1,2] as $i) $rows[]=['caid'=>$i,'fullname'=>"Actor $i",'firstname'=>'Actor','lastname'=>"$i",
        'middlename'=>'','creditedas'=>'','part'=>"Role$i",'birthyear'=>0];
    return $rows;
}
function photoApi($path,$params) {
    global $case,$season;
    if ($case==='manual' && $path!=='movie/77/credits') throw new Exception('Manual link ignored');
    if ($path==='search/movie' && !$season && $case!=='complete') return ['results'=>[]];
    if ($path==='search/tv') {
        if ($params['query']!=='Fixture' || isset($params['first_air_date_year'])===$season) throw new Exception('Wrong TV query');
        $hit=['id'=>88,'name'=>'Fixture','first_air_date'=>$season||$case==='wrongYear'?'1999-01-01':'2000-01-01'];
        return ['results'=>$case==='ambiguous'?[$hit,['id'=>89]+$hit]:[$hit]];
    }
    if ($path==='tv/88' && $season) return ['id'=>88,'seasons'=>[['season_number'=>2,'air_date'=>$case==='wrongSeason'?'2001-01-01':'2000-02-01']]];
    $expected=$case==='manual'?'movie/77/credits':($season?'tv/88/season/2/aggregate_credits':'tv/88/aggregate_credits');
    if ($path!==$expected) throw new Exception("Unexpected $path");
    $cast=[];
    foreach ([1,2] as $i) $cast[]=['id'=>$case==='duplicate'?1:$i,'name'=>"Actor $i",'roles'=>[['character'=>"Role$i"]],'profile_path'=>'/test.jpg'];
    return ['id'=>$case==='manual'?77:($season?12:88),'cast'=>$cast,'crew'=>[]];
}
function photoReply($data){
    global $case;
    $ok=!in_array($case,['wrongYear','wrongSeason','duplicate','ambiguous','conflict'],true);
    foreach (['Concert Live: Disc One','Short Films: Disc 1','Show: Season 01-02','Show: Bonus Disc','Show: Season Two: Stagione Tre'] as $label)
        if (filmTvTitle($label)!==[$label,null,false]) throw new Exception('Unsafe normalization');
    if ($data['unmatched']===$ok || ($ok && array_column($data['items'],'candidate')!==[1,2])) throw new Exception($case);
    echo "PASS TV $case\n";
    exit;
}
function photoTitle($s){return strtolower($s);}
function photoHasPortrait(...$args){return false;}
function photoPath($s){return true;}
function photoLinkTable(){return 'links';}
function photoTicket(...$args){return 'test';}
function photoQueueSave(...$args){}
require __DIR__.'/../../admin/catalogue-photo-films.php';
