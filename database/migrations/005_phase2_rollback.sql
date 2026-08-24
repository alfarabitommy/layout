-- ============================================================================
-- 005_phase2_rollback.sql — Disaster recovery / full reversal.
--
-- Reverses the migration in strict reverse order: 004 constraints -> 003 indexes
-- -> 002 cleanup. Run manually (phpMyAdmin or CLI) — the migration runner
-- intentionally skips this file.
--
-- IMPORTANT:
--   * R1 (deletion of placeholder videos 2-29) is NOT reversible by SQL alone.
--     Restore those rows (28 videos + 112 video_tags rows) from the backup
--     taken before execution if rollback is needed after 002 ran.
--   * Run rollback before re-running the forward migration, then re-apply
--     001 -> 002 -> 003 -> 004.
--
-- Reference: reports/audits/05_phase2_pre_migration_audit.md §5.4
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Reverse 004: drop foreign keys and the categories.slug UNIQUE
-- ----------------------------------------------------------------------------
ALTER TABLE `photos`           DROP FOREIGN KEY `fk_photos_album`;
ALTER TABLE `video_tags`       DROP FOREIGN KEY `fk_vt_video`, DROP FOREIGN KEY `fk_vt_tag`;
ALTER TABLE `video_categories` DROP FOREIGN KEY `fk_vc_video`,  DROP FOREIGN KEY `fk_vc_category`;
ALTER TABLE `categories`       DROP INDEX `slug`;

-- ----------------------------------------------------------------------------
-- Reverse 003: drop the new indexes
-- ----------------------------------------------------------------------------
ALTER TABLE `videos`           DROP INDEX `ft_videos_title_meta`;
ALTER TABLE `categories`       DROP INDEX `idx_categories_name`;
ALTER TABLE `video_tags`       DROP INDEX `idx_vt_tag_id`;
ALTER TABLE `video_categories` DROP INDEX `idx_vc_category_id`;

-- ----------------------------------------------------------------------------
-- Reverse 002: restore the dead column (data was 100% NULL -> lossless)
-- ----------------------------------------------------------------------------
ALTER TABLE `photos`
  ADD COLUMN `caption` varchar(255) DEFAULT NULL AFTER `image_url`;

-- ----------------------------------------------------------------------------
-- Runner metadata (optional cleanup — only if the runner's tracking table is
-- no longer wanted). NOTE: must be executed outside the runner, which skips
-- this file.
-- ----------------------------------------------------------------------------
-- DROP TABLE IF EXISTS `migration_log`;
