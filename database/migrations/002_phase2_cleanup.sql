-- ============================================================================
-- 002_phase2_cleanup.sql — Data sanitization & column pruning.
--
-- Order of operations (FKs do NOT exist yet, so child rows must be removed
-- explicitly; after migration the ON DELETE CASCADE constraints handle this):
--   1. Guardrail deletes for any dangling join/child rows (drift protection).
--   2. R1 (APPROVED): remove non-adult placeholder videos IDs 2-29 and their
--      tag/category relationships.
--   3. Drop the dead photos.caption column (100% NULL, zero PHP references).
--
-- Reference: reports/audits/05_phase2_pre_migration_audit.md §2.3, §3.3
-- ============================================================================

-- ----------------------------------------------------------------------------
-- R2a: orphan video_categories rows (expected 0 rows deleted)
-- ----------------------------------------------------------------------------
DELETE FROM video_categories WHERE video_id NOT IN (SELECT id FROM videos);
DELETE FROM video_categories WHERE category_id NOT IN (SELECT id FROM categories);

-- ----------------------------------------------------------------------------
-- R2b: orphan video_tags rows (expected 0 rows deleted)
-- ----------------------------------------------------------------------------
DELETE FROM video_tags WHERE video_id NOT IN (SELECT id FROM videos);
DELETE FROM video_tags WHERE tag_id NOT IN (SELECT id FROM tags);

-- ----------------------------------------------------------------------------
-- R2c: orphan photos rows (expected 0 rows deleted)
-- ----------------------------------------------------------------------------
DELETE FROM photos WHERE album_id NOT IN (SELECT id FROM photo_albums);

-- ----------------------------------------------------------------------------
-- R1 (APPROVED): remove non-adult placeholder videos 2-29 together with their
-- tag/category relationships (expected: 112 video_tags rows, 0 video_categories
-- rows, 28 videos).
-- ----------------------------------------------------------------------------
DELETE FROM video_tags      WHERE video_id BETWEEN 2 AND 29;
DELETE FROM video_categories WHERE video_id BETWEEN 2 AND 29;
DELETE FROM videos          WHERE id BETWEEN 2 AND 29;

-- ----------------------------------------------------------------------------
-- R3: drop dead column photos.caption (INPLACE, lock-free)
-- Note: ALGORITHM/LOCK must be comma-separated from the action (MariaDB).
-- ----------------------------------------------------------------------------
ALTER TABLE `photos`
  DROP COLUMN `caption`,
  ALGORITHM=INPLACE, LOCK=NONE;
