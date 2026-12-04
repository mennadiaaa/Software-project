-- OPTIONAL: demo orders so the charts have something to show (run in phpMyAdmin on savoure_db)
-- Creates ~120 random orders spread over the last 30 days across all restaurants.
INSERT INTO orders (restaurant_id, type, status, total, created_at)
SELECT r.id,
       IF(RAND() > 0.4, 'dine-in', 'pickup'),
       'served',
       ROUND(150 + RAND() * 850, 2),
       NOW() - INTERVAL FLOOR(RAND() * 30) DAY - INTERVAL FLOOR(RAND() * 600) MINUTE
FROM restaurants r
JOIN (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6
      UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11 UNION SELECT 12
      UNION SELECT 13 UNION SELECT 14 UNION SELECT 15 UNION SELECT 16 UNION SELECT 17 UNION SELECT 18
      UNION SELECT 19 UNION SELECT 20) x;