-- ============================================================================
-- 001_phase2_preflight.sql
-- Phase 2 — Read-only preflight verification. Safe to re-run at any time.
--
-- Verifies referential health and records baseline counts BEFORE any
-- modification is applied. PASS criteria: every *_orphan_* / dup_* /
-- photos_non_null_caption check must return 0, and placeholder_videos_2_29
-- must return 28.
--
-- Reference: reports/audits/05_phase2_pre_migration_audit.md §2, §3.2
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1) Orphaned join / child rows (expected: all 0)
-- ----------------------------------------------------------------------------
SELECT 'vc_orphan_video' AS check_name, COUNT(*) AS count
  FROM video_categories vc LEFT JOIN videos v ON v.id = vc.video_id WHERE v.id IS NULL
UNION ALL SELECT 'vc_orphan_category', COUNT(*)
  FROM video_categories vc LEFT JOIN categories c ON c.id = vc.category_id WHERE c.id IS NULL
UNION ALL SELECT 'vt_orphan_video', COUNT(*)
  FROM video_tags vt LEFT JOIN videos v ON v.id = vt.video_id WHERE v.id IS NULL
UNION ALL SELECT 'vt_orphan_tag', COUNT(*)
  FROM video_tags vt LEFT JOIN tags t ON t.id = vt.tag_id WHERE t.id IS NULL
UNION ALL SELECT 'photos_orphan_album', COUNT(*)
  FROM photos p LEFT JOIN photo_albums a ON a.id = p.album_id WHERE a.id IS NULL;

-- ----------------------------------------------------------------------------
-- 2) Duplicate slugs across all slug-bearing tables (expected: all 0)
-- ----------------------------------------------------------------------------
SELECT 'dup_categories_slug' AS check_name, COUNT(*) AS count
  FROM (SELECT slug FROM categories GROUP BY slug HAVING COUNT(*) > 1) d
UNION ALL SELECT 'dup_tags_slug', COUNT(*)
  FROM (SELECT slug FROM tags GROUP BY slug HAVING COUNT(*) > 1) d
UNION ALL SELECT 'dup_videos_slug', COUNT(*)
  FROM (SELECT slug FROM videos GROUP BY slug HAVING COUNT(*) > 1) d
UNION ALL SELECT 'dup_photo_albums_slug', COUNT(*)
  FROM (SELECT slug FROM photo_albums GROUP BY slug HAVING COUNT(*) > 1) d;

-- ----------------------------------------------------------------------------
-- 3) Dead column scope + R1 placeholder scope (expected: 0 and 28)
-- ----------------------------------------------------------------------------
SELECT 'photos_non_null_caption' AS check_name, COUNT(*) AS count
  FROM photos WHERE caption IS NOT NULL
UNION ALL SELECT 'placeholder_videos_2_29', COUNT(*)
  FROM videos WHERE id BETWEEN 2 AND 29;

-- ----------------------------------------------------------------------------
-- 4) Baseline entity counts (record these; after 002 the expected values are
--    videos 36 and video_tags 227; all other tables unchanged)
-- ----------------------------------------------------------------------------
SELECT 'admins' AS entity, COUNT(*) AS count FROM admins
UNION ALL SELECT 'categories', COUNT(*) FROM categories
UNION ALL SELECT 'tags', COUNT(*) FROM tags
UNION ALL SELECT 'videos', COUNT(*) FROM videos
UNION ALL SELECT 'video_categories', COUNT(*) FROM video_categories
UNION ALL SELECT 'video_tags', COUNT(*) FROM video_tags
UNION ALL SELECT 'photo_albums', COUNT(*) FROM photo_albums
UNION ALL SELECT 'photos', COUNT(*) FROM photos;

-- ----------------------------------------------------------------------------
-- 5) Pre-existing schema state (expected: 0 foreign keys; only PK/UNIQUE/publish
--    indexes). Used to confirm the migration is the first to add FKs.
-- ----------------------------------------------------------------------------
SELECT table_name, index_name, index_type, non_unique
  FROM information_schema.statistics
 WHERE table_schema = DATABASE()
 ORDER BY table_name, index_name;
