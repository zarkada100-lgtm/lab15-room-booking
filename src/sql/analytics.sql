-- @query Типы событий
SELECT type, count(*) AS total FROM events
WHERE details->>'synthetic'='true' GROUP BY type ORDER BY total DESC,type;

-- @query Активные пользователи
SELECT u.name,u.role,count(*) AS actions FROM events e JOIN users u ON u.id=e.user_id
WHERE e.details->>'synthetic'='true' GROUP BY u.id,u.name,u.role ORDER BY actions DESC,u.id LIMIT 5;

-- @query Последние 14 календарных дней
SELECT occurred_at::date AS day,count(*) AS total FROM events
WHERE details->>'synthetic'='true' AND occurred_at>=current_date-13 GROUP BY day ORDER BY day;

-- @query Категории событий
SELECT category,count(*) AS total,round(100.0*count(*)/sum(count(*)) OVER (),2) AS percent
FROM events WHERE details->>'synthetic'='true' GROUP BY category ORDER BY total DESC;

-- @query Ошибки по дням
SELECT occurred_at::date AS day,count(*) AS total,
 count(*) FILTER(WHERE type='server_error') AS errors,
 round(100.0*count(*) FILTER(WHERE type='server_error')/count(*),2) AS error_percent,
 count(*) FILTER(WHERE type='login_failed') AS failed_logins
FROM events WHERE details->>'synthetic'='true' GROUP BY day ORDER BY day;

-- @query Часы активности
SELECT extract(hour FROM occurred_at)::int AS hour,count(*) AS total FROM events
WHERE details->>'synthetic'='true' GROUP BY hour ORDER BY total DESC,hour;

-- @query Будни и выходные
SELECT CASE WHEN extract(isodow FROM occurred_at)<6 THEN 'weekday' ELSE 'weekend' END AS period,
 count(*) AS total,count(DISTINCT occurred_at::date) AS days,
 round(count(*)::numeric/count(DISTINCT occurred_at::date),2) AS average_per_day
FROM events WHERE details->>'synthetic'='true' AND occurred_at::date<current_date
GROUP BY period ORDER BY period;

