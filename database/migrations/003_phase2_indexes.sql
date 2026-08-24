-- ============================================================================
-- 003_phase2_indexes.sql — Performance & search indexes.
--
-- All statements are ALGORITHM=INPLACE. B-tree indexes use LOCK=NONE
-- (concurrent reads+writes). The FULLTEXT index uses LOCK=SHARED, which is
-- the permitted lock level for FULLTEXT on InnoDB (concurrent reads).
--
-- Reference: reports/audits/05_phase2_pre_migration_audit.md §3.4
-- ============================================================================

-- B-tree: reverse lookup for category pages/joins
-- (pages/category.php, pages/watch.php related, pages/home.php,
--  admin/dashboard.php category filter)
ALTER TABLE `video_categories`
  ADD INDEX `idx_vc_category_id` (`category_id`),
  ALGORITHM=INPLACE, LOCK=NONE;

-- B-tree: reverse lookup for tag pages (pages/tag.php)
ALTER TABLE `video_tags`
  ADD INDEX `idx_vt_tag_id` (`tag_id`),
  ALGORITHM=INPLACE, LOCK=NONE;

-- B-tree: name-based routing/joins (pages/home.php c.name IN (...),
-- pages/partials/header.php ORDER BY CASE name)
ALTER TABLE `categories`
  ADD INDEX `idx_categories_name` (`name`),
  ALGORITHM=INPLACE, LOCK=NONE;

-- FULLTEXT: search support. Additive-only — the app (pages/search.php) may
-- switch from title LIKE to MATCH ... AGAINST at a later phase.
ALTER TABLE `videos`
  ADD FULLTEXT INDEX `ft_videos_title_meta` (`title`, `meta_description`),
  ALGORITHM=INPLACE, LOCK=SHARED;
