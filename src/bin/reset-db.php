<?php
// bin/reset-db.php - возвращает базу данных к исходному состоянию: выполняет sql/schema.sql и sql/seed.sql.
// Запуск:  php bin/reset-db.php
// Тесты и эксперименты меняют данные; после них базу удобно вернуть одной командой.
// Внимание: таблицы users, projects, tasks и auth_tokens удаляются и создаются заново.

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
require APP_PATH . '/autoload.php';
require APP_PATH . '/helpers.php';

$pdo = App\Core\Database::connection();
foreach (['schema', 'seed'] as $name) {
    $pdo->exec(file_get_contents(BASE_PATH . '/sql/' . $name . '.sql'));   // exec выполняет весь файл целиком
    echo 'выполнен sql/' . $name . '.sql' . PHP_EOL;
}

App\Core\Cache::flushApp();
echo "кеш приложения очищен\n";
App\Core\Queue::flush();
$redis = App\Core\Queue::redis();
$cursor = null;
$prefix = config('queue')['prefix'];
do {
    $keys = $redis->scan($cursor, $prefix . 'ai:rate:*', 100);
    foreach ($keys ?: [] as $key) {
        $redis->del(substr($key, strlen($prefix)));
    }
} while ($cursor);
echo "очередь приложения очищена\n";
foreach (glob(BASE_PATH . '/storage/reports/*.{csv,tmp}', GLOB_BRACE) ?: [] as $file) {
    unlink($file);
}
if (config('clickhouse')['enabled']) {
    try {
        App\Core\ClickHouse::execute('TRUNCATE TABLE IF EXISTS events');
        echo 'таблица events в ClickHouse очищена' . PHP_EOL;
    } catch (Throwable $e) {
        echo 'ClickHouse не очищен: ' . $e->getMessage() . PHP_EOL;
    }
    try {
        App\Core\Queue::redis()->del('export:scheduled', 'export:lock');
    } catch (Throwable $e) {
    }
}

// Поисковый индекс должен соответствовать базе: перестраиваем его (если OpenSearch недоступен или задания по поиску ещё не выполнены, просто сообщаем)
if (config('search')['enabled']) {
    try {
        $result = App\Core\Search::reindexAll();
        echo 'индекс поиска перестроен (заявок: ' . $result['count'] . ')' . PHP_EOL;
    } catch (Throwable $e) {
        echo 'индекс поиска не обновлён: ' . $e->getMessage() . PHP_EOL;
    }
}
