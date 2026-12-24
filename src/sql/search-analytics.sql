-- Домашняя доработка: частые запросы и запросы без результата.
SELECT details->>'q' AS query,COUNT(*) AS searches,
 COUNT(*) FILTER(WHERE (details->>'found')::integer=0) AS empty_results
FROM events WHERE type='search'
GROUP BY details->>'q' ORDER BY searches DESC,query;

SELECT details->>'q' AS query,COUNT(*) AS empty_results
FROM events WHERE type='search' AND (details->>'found')::integer=0
GROUP BY details->>'q' ORDER BY empty_results DESC,query;
