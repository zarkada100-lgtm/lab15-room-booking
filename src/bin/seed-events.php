<?php
declare(strict_types=1);
define('BASE_PATH',dirname(__DIR__)); define('APP_PATH',BASE_PATH.'/app');
require APP_PATH.'/autoload.php'; require APP_PATH.'/helpers.php';
$db=App\Core\Database::connection();
$o=getopt('',['clear','count::','days::','seed::']);
$count=max(1,(int)($o['count']??20000)); $days=max(2,(int)($o['days']??30));
mt_srand((int)($o['seed']??12));
if(isset($o['clear'])) $db->exec("DELETE FROM events WHERE details->>'synthetic'='true'");
$users=$db->query('SELECT id,role FROM users ORDER BY id')->fetchAll();
if(!$users) throw new RuntimeException('Сначала выполните reset-db.php');
$insert=$db->prepare('INSERT INTO events(occurred_at,type,category,user_id,entity_type,entity_id,description,details,ip,request_id) VALUES(?,?,?,?,?,?,?,?,?,?)');
date_default_timezone_set('Europe/Moscow');
$today=new DateTimeImmutable('today'); $now=new DateTimeImmutable();
$db->beginTransaction();
for($i=0;$i<$count;$i++){
    do {
        $day=mt_rand(0,$days-1); $date=$today->modify("-$day days");
        $hour=mt_rand(0,23); $time=$date->setTime($hour,mt_rand(0,59),mt_rand(0,59));
        $weight=((int)$date->format('N')<=5?10:2)*($hour>=8&&$hour<=17?5:1)* (in_array($hour,[9,14],true)?2:1);
    } while($time>$now || mt_rand(1,100)>$weight);
    $u=mt_rand(1,100)<=35?$users[1]:$users[mt_rand(0,count($users)-1)];
    $types=$u['role']==='organizer'?['login','login','logout','login_failed','booking_created']:['login','logout','booking_created','booking_updated','booking_updated','booking_deleted'];
    if($u['role']==='admin') $types=array_merge($types,['room_created','room_updated','room_deleted','report_downloaded','login_failed']);
    $type=$types[mt_rand(0,count($types)-1)];
    if(mt_rand(1,100)<=($day===7?18:1)) $type='server_error';
    $entity=str_starts_with($type,'booking_')?'booking':(str_starts_with($type,'room_')?'room':($type==='report_downloaded'?'report':null));
    $details=['synthetic'=>true];
    if($entity==='booking') $details+=['room_id'=>mt_rand(1,3),'status'=>'new'];
    if($type==='server_error') $details['status']=500;
    $insert->execute([$time->format('Y-m-d H:i:sP'),$type,App\Core\Events::TYPES[$type],$type==='login_failed'?null:$u['id'],$entity,$entity?1:null,'Учебное событие: '.$type,json_encode($details),'10.0.1.'.(10+$u['id']),bin2hex(random_bytes(8))]);
}
$db->commit(); echo "Создано $count синтетических событий за $days дней (seed=".($o['seed']??12).").\n";
