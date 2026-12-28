-- Only used for the disposable demo database. Prefixes are unique per run.
START TRANSACTION;
DELETE FROM sales WHERE sku REGEXP '^[A-F0-9]{24}-(SW-24|AP-6)$'
  AND recorded_at < CURRENT_TIMESTAMP - INTERVAL 2 DAY;
DELETE FROM inventory WHERE sku REGEXP '^[A-F0-9]{24}-(SW-24|AP-6)$'
  AND created_at < CURRENT_TIMESTAMP - INTERVAL 2 DAY;
COMMIT;
