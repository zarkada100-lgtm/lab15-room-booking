-- Средняя активность за полный день (UTC), отдельно по будням и выходным.
SELECT toDayOfWeek(day) >= 6 AS weekend, count() AS days, round(avg(total), 1) AS events_per_day
FROM (
    SELECT toDate(occurred_at) AS day, count() AS total
    FROM events WHERE toDate(occurred_at) < today() GROUP BY day
)
GROUP BY weekend ORDER BY weekend;

-- Дни с наибольшей долей ошибок и неудачные входы в эти дни.
SELECT toDate(occurred_at) AS day, count() AS total,
       countIf(type = 'server_error') AS errors, round(100 * errors / total, 2) AS error_percent,
       countIf(type = 'login_failed') AS login_failures
FROM events WHERE toDate(occurred_at) < today()
GROUP BY day ORDER BY error_percent DESC, day LIMIT 5;

-- Описание ошибок в день с наибольшей долей сбоев.
SELECT description, count() AS total
FROM events
WHERE type = 'server_error' AND toDate(occurred_at) = (
    SELECT toDate(occurred_at) AS day
    FROM events WHERE toDate(occurred_at) < today()
    GROUP BY day ORDER BY countIf(type = 'server_error') / count() DESC, day LIMIT 1
)
GROUP BY description ORDER BY total DESC, description;

-- Доля каждого участника среди событий с известным автором.
SELECT user_name, count() AS total, round(100 * total / sum(total) OVER (), 2) AS share
FROM events WHERE user_id != 0
GROUP BY user_id, user_name ORDER BY total DESC, user_id;

-- Поисковые фразы с пустой выдачей (по числу таких запросов).
SELECT JSONExtractString(details, 'q') AS query, count() AS total
FROM events WHERE type = 'search' AND JSONExtractUInt(details, 'found') = 0
GROUP BY query ORDER BY total DESC, query LIMIT 10;
