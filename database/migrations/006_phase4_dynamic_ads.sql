-- ============================================================================
-- 006_phase4_dynamic_ads.sql — Dynamic Ad Manager infrastructure.
--
-- Creates the `ads` table (admin-managed ad slots) and seeds the 19 standard
-- slot keys used by the frontend templates (all inactive with NULL ad_code so
-- render_ad_slot() emits nothing until an admin activates a slot).
--
-- Reference: reports/audits/09_phase4_pre_refactor_audit.md §3.2
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Ads table: one row per slot; ad_code holds raw HTML/JS from ad networks
-- (JuicyAds, ExoClick, PopAds) or custom markup — echoed verbatim by
-- render_ad_slot() (trusted admin-only content, same trust model as
-- videos.embed_code).
-- ----------------------------------------------------------------------------
CREATE TABLE `ads` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `slot_key`   varchar(64)  NOT NULL COMMENT 'Identitas slot, mis. home_top_leaderboard',
  `title`      varchar(128) NOT NULL COMMENT 'Nama slot untuk admin',
  `ad_code`    text         DEFAULT NULL COMMENT 'HTML/JS dari jaringan iklan atau iklan kustom',
  `is_active`  tinyint(1)   NOT NULL DEFAULT 0 COMMENT '0 = nonaktif (helper tidak mengeluarkan apa pun)',
  `created_at` timestamp    NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp    NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ads_slot_key` (`slot_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- Seed: 19 standardized slot keys (all inactive by default)
-- ----------------------------------------------------------------------------
INSERT INTO `ads` (`slot_key`, `title`, `ad_code`, `is_active`) VALUES
('home_top_leaderboard',       'Home — Leaderboard Atas 320x100',     NULL, 0),
('home_infeed_mobile',         'Home — In-Feed Mobile 300x100',       NULL, 0),
('home_infeed_desktop',        'Home — In-Feed Desktop 300x100',      NULL, 0),
('home_bottom_rectangle',      'Home — Rectangle Bawah 300x250',      NULL, 0),
('category_top_leaderboard',   'Kategori — Leaderboard Atas 320x100', NULL, 0),
('category_infeed_mobile',     'Kategori — In-Feed Mobile 300x100',   NULL, 0),
('category_infeed_desktop',    'Kategori — In-Feed Desktop 300x100',  NULL, 0),
('category_bottom_rectangle',  'Kategori — Rectangle Bawah 300x250',  NULL, 0),
('watch_top_mobile_1',         'Nonton — Mobile Atas #1 300x100',     NULL, 0),
('watch_top_mobile_2',         'Nonton — Mobile Atas #2 300x100',     NULL, 0),
('watch_infeed_300x100',       'Nonton — In-Feed Terkait 300x100',    NULL, 0),
('watch_bottom_rectangle',     'Nonton — Rectangle Bawah 300x250',    NULL, 0),
('watch_sidebar',              'Nonton — Sidebar 300x100',            NULL, 0),
('gallery_top_leaderboard',    'Galeri — Leaderboard Atas 320x100',   NULL, 0),
('gallery_infeed_mobile',      'Galeri — In-Feed Mobile 300x100',     NULL, 0),
('gallery_infeed_desktop',     'Galeri — In-Feed Desktop 300x100',    NULL, 0),
('gallery_bottom_rectangle',   'Galeri — Rectangle Bawah 300x250',    NULL, 0),
('album_infeed_300x100',       'Album — In-Feed Foto 300x100',        NULL, 0),
('album_bottom_rectangle',     'Album — Rectangle Bawah 300x250',     NULL, 0);
