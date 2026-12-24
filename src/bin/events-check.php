<?php
define('BASE_PATH',dirname(__DIR__)); define('APP_PATH',BASE_PATH.'/app');
require APP_PATH.'/autoload.php'; require APP_PATH.'/helpers.php';
$db=App\Core\Database::connection();
$id=App\Core\Events::requestId();
App\Core\Events::log('login','Проверка журнала',['user_id'=>1,'details'=>['Password'=>'hidden','nested'=>['TOKEN'=>'hidden','ok'=>1]]]);
$q=$db->prepare('SELECT details FROM events WHERE request_id=? ORDER BY id DESC LIMIT 1');$q->execute([$id]);$details=$q->fetchColumn();
$ok=$details!==false && !str_contains($details,'hidden') && str_contains($details,'ok');
echo $ok?"PASS: событие записано, вложенные секреты удалены\n":"FAIL: журнал\n";
exit($ok?0:1);
