<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
require APP_PATH . '/autoload.php';
require APP_PATH . '/helpers.php';

use App\Core\ClickHouse;
use App\Core\Database;

try {
    $postgres = Database::connection()->query(
        "SELECT ((occurred_at AT TIME ZONE 'UTC')::date)::text AS day, count(*) AS total
         FROM events GROUP BY day"
    )->fetchAll();
    $clickhouse = ClickHouse::query('SELECT toDate(occurred_at) AS day, count() AS total FROM events GROUP BY day');
    $pgCounts = array_column($postgres, 'total', 'day');
    $chCounts = array_column($clickhouse, 'total', 'day');
    $days = array_unique(array_merge(array_keys($pgCounts), array_keys($chCounts)));
    sort($days);
    echo "День UTC      PostgreSQL  ClickHouse  Разница (CH - PG)\n";
    $mismatches = 0;
    foreach ($days as $day) {
        $pg = (int) ($pgCounts[$day] ?? 0);
        $ch = (int) ($chCounts[$day] ?? 0);
        $diff = $ch - $pg;
        $mismatches += (int) ($diff !== 0);
        printf("%s  %10d  %10d  %+d\n", $day, $pg, $ch, $diff);
    }
    printf("Дней с расхождениями: %d из %d\n", $mismatches, count($days));
    exit($mismatches === 0 ? 0 : 1);
} catch (Throwable $error) {
    fwrite(STDERR, 'Не удалось сверить журнал: ' . $error->getMessage() . "\n");
    exit(2);
}
