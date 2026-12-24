<?php
define('BASE_PATH',dirname(__DIR__));define('APP_PATH',BASE_PATH.'/app');
require APP_PATH.'/autoload.php';require APP_PATH.'/helpers.php';
use App\Core\Search;
use App\Controllers\Api\SearchApiController;
printf("%-28s %8s %10s %8s %10s\n",'query','ILIKE','PG ms','Search','OS ms');
foreach(['Семинар','Встреча команды','семинара','семинра','проектор','несуществующее слово'] as $q){
 $pg=[];$os=[];
 for($i=0;$i<5;$i++){
  $start=microtime(true);$p=SearchApiController::postgres($q);$pg[]=(microtime(true)-$start)*1000;
  $start=microtime(true);$s=Search::search($q);$os[]=(microtime(true)-$start)*1000;
 }
 sort($pg);sort($os);echo $q.' | '.$p['total'].' | '.round($pg[2],2).' | '.$s['total'].' | '.round($os[2],2)."\n";
}
echo "Время - медиана 5 локальных вызовов, включая получение результатов.\n";
