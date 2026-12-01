-- SHAI loader catalog: optional integrity metadata (safe to run again).
-- Run against the production panel database after making a backup.
SET @has_hash := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'loader_catalog' AND COLUMN_NAME = 'sha256'
);
SET @query_hash := IF(@has_hash = 0,
  'ALTER TABLE loader_catalog ADD COLUMN sha256 VARCHAR(64) NOT NULL DEFAULT ''''',
  'SELECT 1');
PREPARE shai_hash_stmt FROM @query_hash;
EXECUTE shai_hash_stmt;
DEALLOCATE PREPARE shai_hash_stmt;

SET @has_size := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'loader_catalog' AND COLUMN_NAME = 'size_bytes'
);
SET @query_size := IF(@has_size = 0,
  'ALTER TABLE loader_catalog ADD COLUMN size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0',
  'SELECT 1');
PREPARE shai_size_stmt FROM @query_size;
EXECUTE shai_size_stmt;
DEALLOCATE PREPARE shai_size_stmt;
