<?php
// bin/load-bigdata.php - добавляет в базу 100 000 заявок для измерений (sql/bigdata.sql) и очищает кеш.
// Запуск:  php bin/load-bigdata.php
// Вернуть небольшую базу:  php bin/reset-db.php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
require APP_PATH . '/autoload.php';
require APP_PATH . '/helpers.php';

$pdo = App\Core\Database::connection();
$start = microtime(true);
$count = max(1,min(1000000,(int)($argv[1] ?? 100000)));
$pdo->exec(str_replace('generate_series(1,100000)','generate_series(1,'.$count.')',file_get_contents(BASE_PATH . '/sql/bigdata.sql')));
$total = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
printf("загружено за %.1f с, заявок в базе: %d\n", microtime(true) - $start, $total);

App\Core\Cache::flushApp();
echo "кеш очищен\n";
