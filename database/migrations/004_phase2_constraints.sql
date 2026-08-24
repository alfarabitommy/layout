-- ============================================================================
-- 004_phase2_constraints.sql — Schema hardening & foreign keys.
--
-- Pre-requisites: 001 preflight clean, 002 cleanup applied, 003 indexes applied
-- (FK columns must be indexed; idx_vc_category_id / idx_vt_tag_id / KEY album_id
--  provide this).
--
-- Reference: reports/audits/05_phase2_pre_migration_audit.md §3.5
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Harden categories.slug (preflight verifies no duplicates exist)
-- ----------------------------------------------------------------------------
ALTER TABLE `categories`
  ADD UNIQUE INDEX `slug` (`slug`),
  ALGORITHM=INPLACE, LOCK=NONE;

-- ----------------------------------------------------------------------------
-- video_categories: deleting a video or a category removes its join rows
-- (the other parent row is never affected)
-- ----------------------------------------------------------------------------
ALTER TABLE `video_categories`
  ADD CONSTRAINT `fk_vc_video`    FOREIGN KEY (`video_id`)    REFERENCES `videos`    (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_vc_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

-- ----------------------------------------------------------------------------
-- video_tags: same cascade semantics
-- ----------------------------------------------------------------------------
ALTER TABLE `video_tags`
  ADD CONSTRAINT `fk_vt_video` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_vt_tag`   FOREIGN KEY (`tag_id`)   REFERENCES `tags`   (`id`) ON DELETE CASCADE;

-- ----------------------------------------------------------------------------
-- photos: deleting an album removes its photo rows (delete_album.php already
-- unlinks the physical files before the DB delete, so the cascade is safe)
-- ----------------------------------------------------------------------------
ALTER TABLE `photos`
  ADD CONSTRAINT `fk_photos_album` FOREIGN KEY (`album_id`) REFERENCES `photo_albums` (`id`) ON DELETE CASCADE;
