BEGIN;
DELETE FROM bookings WHERE title LIKE 'Замер №%';
INSERT INTO bookings (room_id,user_id,title,starts_at,ends_at,status)
SELECT 1 + i % 3, 1 + i % 2, 'Замер №' || i ||
       CASE WHEN i % 5000 = 0 THEN ' Открытый семинар' ELSE ' Совещание' END,
       timestamp '2028-01-01' + i * interval '1 hour',
       timestamp '2028-01-01' + i * interval '1 hour' + interval '30 minutes',
       CASE WHEN i % 97 = 0 THEN 'cancelled' WHEN i % 5 = 0 THEN 'new' ELSE 'confirmed' END
FROM generate_series(1,100000) AS i;
COMMIT;
ANALYZE bookings;
