<?php
// config/app.php - настройки приложения. Файл возвращает массив.

return [
    'name'         => 'Бронирование помещений',   // название системы
    'debug'        => getenv('APP_DEBUG') === '1',               // true - в ответе 500 показывается текст ошибки (только при разработке!)
    'token_ttl'    => 7200,               // срок жизни токена входа, секунд (2 часа)
    'cors_origins' => [],                 // адреса клиентов с ДРУГОГО origin, которым разрешён доступ к API
                                          // (пример: ['http://localhost:5500']); для клиента с того же адреса не нужно

    // Подключение к PostgreSQL. Значения можно переопределить переменными окружения, например:
    //   DB_PORT=5433 php -S localhost:8000 -t public
    // (в рабочей системе пароль хранится не в коде, а в переменных окружения или в файле .env вне репозитория)
    'db' => [
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => (int) (getenv('DB_PORT') ?: 5432),
        'name'     => getenv('DB_NAME') ?: 'room_booking_lab15',
        'user'     => getenv('DB_USER') ?: 'postgres',
        'password' => getenv('DB_PASSWORD') ?: 'secret',
    ],
    'queue' => [
        'mode' => getenv('QUEUE_MODE') ?: 'async',
        'host' => getenv('REDIS_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('REDIS_PORT') ?: 6379),
        'prefix' => 'rooms19queue15:',
        'timeout' => 0.5,
        'read_timeout' => 10,
        'max_attempts' => 3,
        'backoff' => (int) (getenv('QUEUE_BACKOFF') !== false ? getenv('QUEUE_BACKOFF') : 2),
        'notify_seconds' => (float) (getenv('NOTIFY_SECONDS') !== false ? getenv('NOTIFY_SECONDS') : 2),
        'report_seconds' => (float) (getenv('REPORT_SECONDS') !== false ? getenv('REPORT_SECONDS') : 2),
    ],
    'cache' => [
        'enabled' => getenv('CACHE_ENABLED') !== '0',
        'host' => getenv('REDIS_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('REDIS_PORT') ?: 6379),
        'prefix' => 'rooms19lab15:',
        'timeout' => 0.3,
    ],
    'search'=>[
        'enabled'=>getenv('SEARCH_ENABLED')==='1',
        'url'=>rtrim(getenv('OPENSEARCH_URL')?:'http://127.0.0.1:'.(getenv('OPENSEARCH_PORT')?:9200),'/'),
        'index'=>'room_bookings_19_lab15', 'connect_timeout'=>1, 'timeout'=>20,
    ],
    'clickhouse' => [
        'enabled'         => getenv('CLICKHOUSE_ENABLED') === '1',
        'url'             => rtrim(getenv('CLICKHOUSE_URL') ?: 'http://127.0.0.1:' . (getenv('CLICKHOUSE_PORT') ?: '8123'), '/'),
        'database'        => 'analytics',
        'user'            => getenv('CLICKHOUSE_USER') ?: 'app',
        'password'        => getenv('CLICKHOUSE_PASSWORD') ?: 'secret',
        'connect_timeout' => 1,           // секунд на подключение: недоступный ClickHouse не должен «вешать» запрос
        'timeout'         => 60,          // секунд на выполнение запроса (аналитические запросы бывают долгими)
        'export_batch'    => 5000,        // сколько событий переносится за один раз (одна вставка в ClickHouse)
    ],
    'ai' => [
        'mode'            => getenv('AI_MODE') ?: 'mock',
        'timeout'         => (int) (getenv('AI_TIMEOUT') ?: 20),           // секунд на ответ модели
        'connect_timeout' => 3,                                            // секунд на подключение
        'max_attempts'    => (int) (getenv('AI_MAX_ATTEMPTS') ?: 3),       // сколько раз пробовать, если сервис отвечает ошибкой, которую имеет смысл повторить
        'backoff_ms'      => (int) (getenv('AI_BACKOFF_MS') ?: 500),       // пауза перед повтором: 500 мс, 1000 мс, 2000 мс...
        'max_tokens'      => 400,                                          // верхняя граница длины ответа (токен - примерно 3-4 буквы)
        'max_text_chars'  => 2000,                                         // сколько символов текста пользователя отправляем модели (остальное отбрасывается)
        'cache_ttl'       => (int) (getenv('AI_CACHE_TTL') ?: 3600),       // сколько секунд хранить готовый ответ в Redis
        'rate_limit'      => (int) (getenv('AI_RATE_LIMIT') ?: 20),        // сколько AI-запросов в минуту разрешено одному участнику
        'rate_window'     => 60,                                           // длина «окна» подсчёта, секунд
        'anthropic' => [
            'url'     => rtrim(getenv('ANTHROPIC_URL') ?: 'https://api.anthropic.com', '/'),
            'key'     => getenv('ANTHROPIC_API_KEY') ?: '',
            'model'   => getenv('ANTHROPIC_MODEL') ?: 'claude-haiku-5-5',  // модель можно сменить без правки кода
            'version' => '2023-06-01',                                     // версия API: обязательный заголовок anthropic-version
        ],
        'openai' => [
            'url'   => rtrim(getenv('OPENAI_BASE_URL') ?: 'https://api.openai.com/v1', '/'),   // для Ollama: http://localhost:11434/v1
            'key'   => getenv('OPENAI_API_KEY') ?: '',
            'model' => getenv('OPENAI_MODEL') ?: 'gpt-4o-mini',
        ],
    ],
];
