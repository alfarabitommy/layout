# Phase 2 Pre-Migration Database & Schema Integrity Audit — `db_layout`

- **Report #:** 05 (audit trail: `reports/audits/05_phase2_pre_migration_audit.md`)
- **Status:** COMPLETED — analysis only. **No application files modified, no database alterations executed.**
- **Basis:** `db_layout.sql` (phpMyAdmin dump, MariaDB 10.4.28, InnoDB, `utf8mb4_general_ci`, generated 2026-05-31) + full query-pattern scan of `pages/`, `admin/`, `includes/`, `index.php`, `sitemap.php`.
- **Follows:** `reports/audits/02_database_audit_and_sync.md` (Phase 2 groundwork), `04_phase1_execution_report.md`.

---

## 1. Phase 2 Scope & Executive Summary

### 1.1 Scope

Phase 2 targets database-level integrity and performance hardening **before** any future content/platform migration:

1. Detect orphan rows and data anomalies in join/child tables; define cleanup rules.
2. Verify foreign-key (FK) feasibility and `ON DELETE CASCADE` compatibility with existing PHP delete scripts.
3. Plan B-tree + `FULLTEXT` indexes for the query profile.
4. Harden schema (drop dead column, add missing `UNIQUE` constraint).
5. Design a zero-downtime migration execution architecture (`database/migrations/` + ready-to-run SQL + optional CLI runner).

### 1.2 Method

- `db_layout.sql` was parsed programmatically (quote-aware SQL parser) — all 8 tables, 738 total rows, and every `ALTER TABLE` index statement were reconstructed and cross-checked.
- Every SQL statement in the codebase was mapped (16 PHP files; 40+ statements) to the tables/columns it touches.

### 1.3 Data snapshot (source of truth: `db_layout.sql`)

| Table | Rows | IDs present | Existing indexes | Existing FKs |
|---|---|---|---|---|
| `admins` | 1 | 1 | PK(`id`) | none |
| `categories` | 4 | 1–4 | PK(`id`) | none |
| `tags` | 62 | 1–62 | PK(`id`), **UNIQUE `slug`** | none |
| `videos` | 64 | 2–66 (id 50 absent) | PK(`id`), UNIQUE `slug`, KEY `publish_at` | none |
| `video_categories` | 39 | — | PK(`video_id`,`category_id`) | none |
| `video_tags` | 339 | — | PK(`video_id`,`tag_id`) | none |
| `photo_albums` | 26 | 2–27 | PK(`id`), UNIQUE `slug`, KEY `publish_at` | none |
| `photos` | 247 | 2–252 | PK(`id`), KEY `album_id` | none |

**Notable existing gaps:**
- **Zero foreign keys** across the entire schema (InnoDB tables, but no `FOREIGN KEY` clauses).
- **`categories.slug` has NO unique constraint** (unlike `tags`, `videos`, `photo_albums`).
- `photos.caption` is 100% `NULL` (dead column).

### 1.4 Headline findings

| # | Finding | Severity | Action |
|---|---|---|---|
| F1 | **No orphan rows** in `video_categories`, `video_tags`, `photos` (dump is referentially consistent) | Info | Guardrail cleanup = no-op; FK constraints can be added immediately |
| F2 | **No duplicate slugs** in `categories` / `tags` / `videos` / `photo_albums` | Info | `UNIQUE` constraints safe to add |
| F3 | **28 placeholder (non-adult) videos, IDs 2–29** — children's content (Masha & Bear, Upin Ipin, etc.), YouTube embeds, `placehold.co` thumbs, **zero category associations**, 4 generic tags each (112 `video_tags` rows), still exposed via **search, tag pages, and `sitemap.php`** | High (content/SEO) | Delete rule recommended (see §2.3, R1); decision point for execution phase |
| F4 | `photos.caption` — 247/247 NULL, **zero references in PHP** | Low | Safe to `DROP COLUMN` |
| F5 | Missing `video_categories(category_id)`, `video_tags(tag_id)`, `categories(name)` indexes | Medium | Add B-tree indexes |
| F6 | Search is `LIKE '%term%'` (full scan); no `FULLTEXT` index | Medium | Add `FULLTEXT (title, meta_description)` (app switch deferred) |
| F7 | `categories.slug` lacks `UNIQUE` | Medium | Add `UNIQUE KEY slug` |
| F8 | Stale comment in `admin/delete_category.php` claims "ON DELETE SET NULL di database kita" — **no such FK exists**; category deletion today silently leaves orphan join rows | Low (code comment) | Fix comment during execution phase |
| F9 | `pages/ajax_related.php` contains a **broken query** (`videos.category_id` column does not exist) → guaranteed PDOException/500 if called; not routed by front controller, appears unused | Low (dead code) | Document only; fix in a later phase |

### 1.5 Readiness verdict

**READY for migration.** The dataset is small (738 rows) and internally consistent; every planned DDL/DML operation is non-destructive to existing content, index/FK additions are `ALGORITHM=INPLACE`, and no PHP query requires modification for the DB layer to apply cleanly. The only genuinely destructive step (deleting placeholder videos F3) is optional and gated on business sign-off.

---

## 2. Data Anomaly & Orphan Detection Matrix

All checks below were executed against the parsed dump (equivalent SQL provided in §3.1 for re-verification against a live DB).

### 2.1 Orphan detection (join/child referential integrity)

| Check | Result |
|---|---|
| `video_categories.video_id` not in `videos.id` | **0 orphans** |
| `video_categories.category_id` not in `categories.id` | **0 orphans** |
| `video_tags.video_id` not in `videos.id` | **0 orphans** |
| `video_tags.tag_id` not in `tags.id` | **0 orphans** |
| `photos.album_id` not in `photo_albums.id` | **0 orphans** |
| Duplicate `(video_id, category_id)` pairs | **0** |
| Duplicate `(video_id, tag_id)` pairs | **0** |

> Implication: FK creation will not be blocked by existing data. The cleanup statements in §3.2 are guardrails for production drift (e.g., rows created by `admin/delete_video.php` **before** this migration, which today leaves orphan join rows behind).

### 2.2 Duplicate slug detection

| Table | Duplicate slugs | Verdict |
|---|---|---|
| `categories` | 0 | `UNIQUE KEY slug` safe |
| `tags` | 0 | already unique |
| `videos` | 0 | already unique |
| `photo_albums` | 0 | already unique |

### 2.3 Video content anomalies

**Distribution (64 videos, ids 2–66; id 50 missing → benign gap from a prior delete; `AUTO_INCREMENT=67`):**

- **Placeholders (ids 2–29): 28 videos** — children's/family content: Masha & Bear, Monyet Bon Bon, Upin Ipin, Roblox gameplay, survival/fishing vlogs, etc.
  - `thumbnail_url` = `https://placehold.co/600x400` (28/28) — not real media.
  - `embed_code` = YouTube iframe (28/28); real content uses StreamTape.
  - `video_categories`: **0 rows** for all 28 (no category association).
  - `video_tags`: 4 rows each (tags 1–4: `bokep`, `indo`, `viral`, `terbaru`) → 112 rows total.
  - Visibility today: **excluded** from home/category pages (home filters `c.name IN ('Bokep Indo','Bokep Jilbab')`), but **included** in `sitemap.php` (`SELECT slug, publish_at FROM videos WHERE publish_at <= NOW()`), in `pages/search.php` (`title LIKE`), and on tag pages (`/tag/bokep`, `/tag/viral`, ...). On an adult-only site this is a content-policy + SEO noise problem.
- **Adult content (ids 30–49, 51–66): 36 videos** — StreamTape embeds, real thumbs in `uploads/videos/`, all have ≥1 category.
  - Category coverage: cat 1 (Bokep Indo) → 22 videos; cat 2 (Bokep Jilbab) → 3 videos (all also in cat 1: ids 41, 42, 43); cat 3 (Bokep Jepang) → 7; cat 4 (Bokep Barat) → 7. Total 39 rows = 33 single-category + 3 dual-category videos.
  - Tags: all 64 videos (including placeholders) have tags; all 62 tags are used. Tags 1–4 are used by every video (64/64) — generic taxonomy smell, noted for a future content phase, non-blocking.

**Recommended cleanup rules:**

| Rule | Target | Statement | Decision gate |
|---|---|---|---|
| **R1** | Placeholder videos 2–29 (28 rows, +112 `video_tags` rows) | `DELETE FROM videos WHERE id BETWEEN 2 AND 29` (with explicit child-row deletes pre-FK, see §3.2) | **Recommended** — removes non-adult content from search/sitemap/tags. Owner sign-off required before execution |
| R1-alt | Keep placeholders | Assign them to category 1 or mark unlisted | Not recommended (pollutes sitemap/search/tag pages) |
| **R2** | Orphan join/child rows (0 today) | Guardrail `DELETE` statements (§3.2) | Run unconditionally before FK creation; no-op on clean DB |
| **R3** | `photos.caption` (247/247 NULL) | `ALTER TABLE photos DROP COLUMN caption` | Safe; no PHP references |

### 2.4 Photo-gallery anomalies

- `photos` (247 rows) map to albums 2–27; every album has ≥5 photos (min 5, max 10); **no orphan `album_id`**.
- **Album cover images:** for all 26 albums the `cover_image_url` file is **not** one of the album's own `photos` rows (covers are uploaded separately in `manage_gallery.php`, photos are added later via `edit_album.php`). This is **by design** (denormalized cover), not an integrity violation — no action.
- `photo_albums.meta_description`: only album 27 has a value; 25/26 NULL. Not an integrity issue.

### 2.5 Other observations

- `videos.meta_description`: 63/64 NULL (only id 66 populated). A `FULLTEXT` index on `(title, meta_description)` is therefore effectively title-only today; fine for the planned search upgrade.
- `videos.duration`: populated for all 64 rows (no NULLs).
- `publish_at`: all values ≤ dump generation time (no future-dated rows in the dump).
- `admins`: 1 bcrypt-hashed account; no action.

---

## 3. Target DDL / DML Migration Blueprint

### 3.1 Migration folder structure (to be created at execution time)

```
database/
└── migrations/
    ├── 001_phase2_preflight.sql      -- read-only verification (safe to re-run)
    ├── 002_phase2_cleanup.sql        -- guardrail deletes + DROP COLUMN caption (+ R1 placeholder delete, commented out)
    ├── 003_phase2_indexes.sql        -- 3 B-tree indexes + 1 FULLTEXT index
    ├── 004_phase2_constraints.sql    -- UNIQUE categories.slug + 5 FOREIGN KEY constraints
    ├── 005_phase2_rollback.sql       -- full rollback (reverse of 004 → 002)
    ├── run_migration.php             -- optional CLI runner (uses includes/db.php)
    └── README.md                     -- execution order & zero-downtime notes
```

**Zero-downtime principles applied:**
- All DDL uses `ALGORITHM=INPLACE`; B-tree/UNIQUE/FK/drop-column use `LOCK=NONE` (concurrent reads+writes allowed). The `FULLTEXT` index uses `LOCK=SHARED` (concurrent reads, brief write block — permitted lock level for FULLTEXT on InnoDB).
- Dataset is tiny (largest table 339 rows), so every statement is sub-second regardless; `LOCK=NONE`/`SHARED` is belt-and-braces for production parity with larger future datasets.
- Cleanup DML runs **before** constraint creation so FK additions cannot be blocked.
- Strict alternative for very large tables (documented, not needed here): shadow-table + `RENAME TABLE` swap or `pt-online-schema-change`.

### 3.2 Script `001_phase2_preflight.sql` (read-only)

```sql
-- ============================================================
-- 001_phase2_preflight.sql — READ-ONLY verification.
-- Safe to run any time; must show "0" for all orphan/duplicate checks.
-- ============================================================
SELECT 'vc_orphan_video' AS check_name, COUNT(*) AS count
  FROM video_categories vc LEFT JOIN videos v ON v.id = vc.video_id WHERE v.id IS NULL
UNION ALL SELECT 'vc_orphan_category', COUNT(*) FROM video_categories vc
  LEFT JOIN categories c ON c.id = vc.category_id WHERE c.id IS NULL
UNION ALL SELECT 'vt_orphan_video', COUNT(*) FROM video_tags vt
  LEFT JOIN videos v ON v.id = vt.video_id WHERE v.id IS NULL
UNION ALL SELECT 'vt_orphan_tag', COUNT(*) FROM video_tags vt
  LEFT JOIN tags t ON t.id = vt.tag_id WHERE t.id IS NULL
UNION ALL SELECT 'photos_orphan_album', COUNT(*) FROM photos p
  LEFT JOIN photo_albums a ON a.id = p.album_id WHERE a.id IS NULL
UNION ALL SELECT 'dup_categories_slug', COUNT(*) FROM (
  SELECT slug FROM categories GROUP BY slug HAVING COUNT(*) > 1) d
UNION ALL SELECT 'dup_videos_slug', COUNT(*) FROM (
  SELECT slug FROM videos GROUP BY slug HAVING COUNT(*) > 1) d
UNION ALL SELECT 'dup_albums_slug', COUNT(*) FROM (
  SELECT slug FROM photo_albums GROUP BY slug HAVING COUNT(*) > 1) d
UNION ALL SELECT 'photos_non_null_caption', COUNT(*) FROM photos WHERE caption IS NOT NULL
UNION ALL SELECT 'placeholder_videos_2_29', COUNT(*) FROM videos WHERE id BETWEEN 2 AND 29;

-- Baseline row counts (record these for post-migration comparison)
SELECT 'videos' AS tbl, COUNT(*) FROM videos
UNION ALL SELECT 'video_categories', COUNT(*) FROM video_categories
UNION ALL SELECT 'video_tags', COUNT(*) FROM video_tags
UNION ALL SELECT 'photos', COUNT(*) FROM photos;
```

**Pass criteria:** every `*_orphan_*`, `dup_*` and `photos_non_null_caption` check returns **0**. If any returns >0, fix per §2.3 before proceeding.

### 3.3 Script `002_phase2_cleanup.sql`

```sql
-- ============================================================
-- 002_phase2_cleanup.sql — Guardrails + dead column removal.
-- Run BEFORE 003/004 (FKs not yet present, so child rows must be
-- removed explicitly; after migration the cascades do this).
-- ============================================================

-- R2a: orphan video_categories (0 rows expected)
DELETE FROM video_categories WHERE video_id NOT IN (SELECT id FROM videos);
DELETE FROM video_categories WHERE category_id NOT IN (SELECT id FROM categories);

-- R2b: orphan video_tags (0 rows expected)
DELETE FROM video_tags WHERE video_id NOT IN (SELECT id FROM videos);
DELETE FROM video_tags WHERE tag_id NOT IN (SELECT id FROM tags);

-- R2c: orphan photos (0 rows expected)
DELETE FROM photos WHERE album_id NOT IN (SELECT id FROM photo_albums);

-- R3: drop dead column (all NULL, zero PHP references)
ALTER TABLE `photos`
  DROP COLUMN `caption`
  ALGORITHM=INPLACE, LOCK=NONE;

-- ------------------------------------------------------------------
-- R1 (OPTIONAL — requires business sign-off; uncomment to apply)
-- Remove non-adult placeholder videos 2-29. Explicit child-row deletes
-- are needed here because FKs do not exist yet.
-- ------------------------------------------------------------------
-- DELETE FROM video_tags      WHERE video_id BETWEEN 2 AND 29;
-- DELETE FROM video_categories WHERE video_id BETWEEN 2 AND 29; -- 0 rows
-- DELETE FROM videos          WHERE id BETWEEN 2 AND 29;
```

### 3.4 Script `003_phase2_indexes.sql`

```sql
-- ============================================================
-- 003_phase2_indexes.sql — Performance indexes (INPLACE, lock-free).
-- ============================================================

-- B-tree: reverse-lookup for category pages/joins (category.php,
-- watch.php related, home.php, dashboard.php category filter)
ALTER TABLE `video_categories`
  ADD INDEX `idx_vc_category_id` (`category_id`)
  ALGORITHM=INPLACE, LOCK=NONE;

-- B-tree: reverse-lookup for tag pages (tag.php)
ALTER TABLE `video_tags`
  ADD INDEX `idx_vt_tag_id` (`tag_id`)
  ALGORITHM=INPLACE, LOCK=NONE;

-- B-tree: name-based routing/joins (home.php c.name IN (...),
-- header.php custom ORDER BY CASE name)
ALTER TABLE `categories`
  ADD INDEX `idx_categories_name` (`name`)
  ALGORITHM=INPLACE, LOCK=NONE;

-- FULLTEXT: search support (search.php currently LIKE '%q%' — see §4.4)
-- LOCK=SHARED is the permitted level for FULLTEXT on InnoDB.
ALTER TABLE `videos`
  ADD FULLTEXT INDEX `ft_videos_title_meta` (`title`, `meta_description`)
  ALGORITHM=INPLACE, LOCK=SHARED;
```

> Note: `video_categories(video_id)` and `video_tags(video_id)` need **no** new index — they are the leading column of the existing composite PK. `photos(album_id)` and all `publish_at` columns are already indexed.

### 3.5 Script `004_phase2_constraints.sql`

```sql
-- ============================================================
-- 004_phase2_constraints.sql — UNIQUE + FOREIGN KEY (ON DELETE CASCADE).
-- Pre-requisites: 001 preflight clean, 002 ran, 003 ran (FK columns indexed).
-- ============================================================

-- F7: harden categories.slug (no duplicates verified in 001)
ALTER TABLE `categories`
  ADD UNIQUE INDEX `slug` (`slug`)
  ALGORITHM=INPLACE, LOCK=NONE;

-- FKs — video_categories (both legs CASCADE: deleting a video or a
-- category removes its join rows; the row in the other parent table
-- is never affected)
ALTER TABLE `video_categories`
  ADD CONSTRAINT `fk_vc_video`    FOREIGN KEY (`video_id`)    REFERENCES `videos`    (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_vc_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

-- FKs — video_tags
ALTER TABLE `video_tags`
  ADD CONSTRAINT `fk_vt_video` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_vt_tag`   FOREIGN KEY (`tag_id`)   REFERENCES `tags`   (`id`) ON DELETE CASCADE;

-- FK — photos → photo_albums (deleting an album removes its photos rows;
-- the delete_album.php flow already unlinks the files first, see §4.3)
ALTER TABLE `photos`
  ADD CONSTRAINT `fk_photos_album` FOREIGN KEY (`album_id`) REFERENCES `photo_albums` (`id`) ON DELETE CASCADE;
```

### 3.6 Consolidated phpMyAdmin-ready script

For manual execution, paste scripts **001 → 002 → 003 → 004 in that order** into phpMyAdmin's SQL tab (separate tabs/runs recommended so each step's result is inspectable). Each block is safe to re-run except `004` (FK/index names must not pre-exist; on failure, use `005_phase2_rollback.sql` and re-run).

### 3.7 Optional CLI migration runner (`database/migrations/run_migration.php`)

Leverages `includes/db.php` (env-driven PDO). Sketch for the execution phase — **not created during this audit**:

```php
<?php
/**
 * Optional CLI runner: php database/migrations/run_migration.php [--only=001]
 * Executes migrations/*.sql in filename order using includes/db.php.
 * DDL is auto-commit in MariaDB; files without DDL run inside a transaction.
 */
require __DIR__ . '/../../includes/db.php';

$only = null;
if (in_array('--only', $argv, true)) {
    $only = $argv[array_search('--only', $argv, true) + 1] ?? null;
}

$files = glob(__DIR__ . '/*.sql');
sort($files);

foreach ($files as $file) {
    $base = basename($file);
    if ($only !== null && !str_starts_with($base, $only)) continue;
    if (str_contains($base, 'rollback')) {
        fwrite(STDERR, "[SKIP] {$base} — rollback scripts run manually.\n");
        continue;
    }
    echo "[RUN] {$base}\n";

    $sql = file_get_contents($file);
    $has_ddl = (bool) preg_match('/^\s*(ALTER|CREATE|DROP|RENAME)\b/im', $sql);
    $started = false;
    if (!$has_ddl) { $conn->beginTransaction(); $started = true; }

    // Split on top-level ';' (these scripts contain no ';' inside literals)
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '' || str_starts_with($stmt, '--')) continue;
        $conn->exec($stmt);
    }

    if ($started) $conn->commit();
    echo "[OK]  {$base}\n";
}
echo "Migration complete.\n";
```

Usage: `php database/migrations/run_migration.php` — run from project root (`.env` is picked up by `includes/env.php`). Non-interactive; each file is one logical step so a failure is attributable and recoverable via `005_phase2_rollback.sql`.

---

## 4. Application Impact Analysis

### 4.1 Query inventory → index/constraint coverage

| File | Query pattern | Served by (new) index/FK |
|---|---|---|
| `pages/partials/header.php` | `SELECT slug, name FROM categories ORDER BY CASE name ...` | `idx_categories_name` (name sort) |
| `pages/home.php` | `videos ⋈ video_categories ⋈ categories WHERE c.name IN (...)` + count | `idx_categories_name`, `idx_vc_category_id`; FK guarantees no dangling joins |
| `pages/category.php` | `categories WHERE slug=?`; `videos ⋈ video_categories WHERE vc.category_id=?` (count + page) | `UNIQUE categories.slug`, `idx_vc_category_id` |
| `pages/tag.php` | `tags WHERE slug=?`; `videos ⋈ video_tags WHERE vt.tag_id=?` | `idx_vt_tag_id` |
| `pages/watch.php` | `videos WHERE slug=?`; cats/tags by `video_id`; related `video_categories WHERE category_id=? ... LIMIT ?` | `idx_vc_category_id`; PK-prefix covers `video_id` lookups |
| `pages/search.php` | `videos WHERE title LIKE :q ...` (count + page) | `ft_videos_title_meta` (after app switch, §4.4) |
| `pages/gallery.php` | `photo_albums WHERE publish_at <= NOW() ORDER BY publish_at` | existing `publish_at` |
| `pages/album.php` | `photo_albums WHERE slug=?`; `photos WHERE album_id=?` | existing `UNIQUE slug`, `KEY album_id`; FK `fk_photos_album` |
| `pages/ajax_related.php` | `videos WHERE category_id=?` — **column does not exist** (pre-existing bug, F9) | no impact; flagged separately |
| `sitemap.php` | `videos WHERE publish_at <= NOW()`; `categories` full scan | unaffected; placeholder cleanup (R1) removes non-adult URLs |
| `admin/dashboard.php` | `videos LEFT JOIN video_categories LEFT JOIN categories`, `GROUP_CONCAT`, subquery `video_categories WHERE category_id=?`, `title LIKE`, `DATE(publish_at)` | `idx_vc_category_id` speeds filter + join; `LEFT JOIN` semantics preserved under CASCADE (orphan-free) |
| `admin/manage_video.php` | `videos` CRUD; `DELETE/INSERT` `video_categories`/`video_tags` by `video_id`; tags upsert by slug | child-side ops unaffected by parent FKs |
| `admin/manage_category.php` | `categories` CRUD | `UNIQUE categories.slug` — INSERT/UPDATE of a duplicate slug now raises a catchable `PDOException` (see §4.2) |
| `admin/manage_gallery.php` | `photo_albums` CRUD, `title LIKE` filter, `ORDER BY publish_at` | unaffected |
| `admin/edit_album.php` | album by id; `INSERT photos`; `DELETE photos WHERE id=? AND album_id=?` | FK `fk_photos_album` compatible (child delete, parent intact) |
| `admin/delete_video.php` | `DELETE FROM videos WHERE id=?` | **CASCADE now removes join rows** (fixes today's orphan leak) |
| `admin/delete_category.php` | `DELETE FROM categories WHERE id=?` | **CASCADE removes `video_categories` rows, keeps videos** — matches admin UI promise ("Video ... tidak akan terhapus, tetapi kategorinya akan dikosongkan") |
| `admin/delete_album.php` | txn: fetch+unlink files → `DELETE photos` → `DELETE photo_albums` | explicit `DELETE photos` becomes redundant but harmless (runs before cascade); file-unlink logic untouched |

### 4.2 Behavior changes to be aware of

1. **`categories.slug` UNIQUE (F7):** inserting/updating a category with an existing slug now throws `PDOException` → `manage_category.php` already routes PDO errors to `?status=error`; no code change required.
2. **`delete_video.php` improvement:** today it leaves orphan `video_categories`/`video_tags` rows (silent data rot). Post-migration these are removed automatically by cascade. No PHP change needed — strictly a fix.
3. **`delete_category.php` comment:** the inline comment "karena aturan ON DELETE SET NULL di database kita" is factually wrong (no FK exists; behavior will now be CASCADE on the join table, which produces the same visible outcome — videos kept, category emptied). **Update this comment in the execution phase** (out of scope for this audit, which must not modify app files).
4. **FK error surface:** any future attempt to insert a join row with a dangling id now fails fast (good). All current inserts originate from valid lookups (`manage_video.php`), so no regression.

### 4.3 Delete-script cascade audit (explicit confirmation)

| Script | FK cascade (new) | Conflict? |
|---|---|---|
| `delete_video.php` | `fk_vc_video`, `fk_vt_video` CASCADE remove join rows | **No conflict** — improves current orphan leak |
| `delete_category.php` | `fk_vc_category` CASCADE removes `video_categories` rows; `videos` untouched | **No conflict** — matches UI wording; stale comment only |
| `delete_album.php` | `fk_photos_album` CASCADE removes `photos` rows after file unlink | **No conflict** — explicit `DELETE FROM photos` runs first and cascade finds nothing left |
| `edit_album.php` (delete photo) | child-side `DELETE photos` | **No conflict** |
| `manage_video.php` (re-save) | `DELETE video_categories/video_tags WHERE video_id=?` then re-insert | **No conflict** — child-side, parent rows untouched |

### 4.4 Search / FULLTEXT adoption note

- Adding `ft_videos_title_meta` is **additive and invisible** until the app changes.
- To benefit, `pages/search.php` should switch `WHERE title LIKE :q` to `WHERE MATCH(title, meta_description) AGAINST(:q IN NATURAL LANGUAGE MODE)` (count query likewise), keeping a `LIKE` fallback for empty/short terms if desired. This is a **Phase 2+ code change**, deliberately out of scope here (audit must not modify app files).
- Caveat: 63/64 `meta_description` are NULL today, so the index is effectively title-only until metadata is populated via the admin.

---

## 5. Step-by-Step Execution, Verification & Rollback Procedures

### 5.1 Pre-execution checklist

1. [ ] **Backup:** dump the live DB — `mysqldump -u root -p db_layout > db_layout_backup_$(date +%Y%m%d).sql` (or phpMyAdmin Export). Keep the existing `db_layout.sql` as the committed source of truth.
2. [ ] **Staging:** apply the full plan on a scratch copy (`CREATE DATABASE db_layout_stage;` → import dump → run migrations) before touching production.
3. [ ] **Sign-off on R1** (delete placeholder videos 2–29) — the only destructive step. Default recommendation: approve; alternative: leave the uncommented block off.
4. [ ] Confirm `APP_ENV`, `BASE_URL`, DB credentials in `.env` (local-only; never commit).
5. [ ] Ensure no admin is mid-edit during the DDL window (advisory; the `LOCK=NONE`/`SHARED` statements do not require a maintenance window on this dataset).

### 5.2 Execution order (zero-downtime)

| Step | Script | Duration estimate (this dataset) | Notes |
|---|---|---|---|
| 1 | `001_phase2_preflight.sql` | < 1 s | Verify all checks = 0; record baseline counts |
| 2 | `002_phase2_cleanup.sql` (+ optional R1 block) | < 1 s | Guardrails no-op if clean; drop `photos.caption` |
| 3 | `003_phase2_indexes.sql` | < 1 s | 3× B-tree `LOCK=NONE`; FULLTEXT `LOCK=SHARED` |
| 4 | `004_phase2_constraints.sql` | < 1 s | UNIQUE `categories.slug`; 5 FK constraints |
| 5 | Post-checks (§5.3) | < 1 s | Verify via `information_schema` + smoke tests |

Deploy order for the app itself: **DB first, app unchanged** (no app edits required by this migration; the only optional follow-ups are the `delete_category.php` comment fix and the search FULLTEXT switch, which can ship separately).

### 5.3 Verification queries (run after step 4)

```sql
-- 1. FK constraints present (expect 5)
SELECT table_name, constraint_name, delete_rule
FROM information_schema.referential_constraints
WHERE constraint_schema = DATABASE()
  AND table_name IN ('video_categories','video_tags','photos')
ORDER BY table_name;

-- 2. Indexes present (expect idx_vc_category_id, idx_vt_tag_id,
--    idx_categories_name, ft_videos_title_meta, UNIQUE categories.slug)
SELECT table_name, index_name, index_type, non_unique
FROM information_schema.statistics
WHERE table_schema = DATABASE()
  AND index_name IN ('idx_vc_category_id','idx_vt_tag_id',
                     'idx_categories_name','ft_videos_title_meta','slug')
GROUP BY table_name, index_name, index_type, non_unique
ORDER BY table_name;

-- 3. Column dropped
SELECT COUNT(*) AS caption_cols_left
FROM information_schema.columns
WHERE table_schema = DATABASE() AND table_name='photos' AND column_name='caption';

-- 4. Row counts unchanged vs. baseline (minus any R1 deletes: videos 64→36,
--    video_tags 339→227 if placeholders removed)
SELECT 'videos' t, COUNT(*) FROM videos
UNION ALL SELECT 'video_categories', COUNT(*) FROM video_categories
UNION ALL SELECT 'video_tags', COUNT(*) FROM video_tags
UNION ALL SELECT 'photos', COUNT(*) FROM photos;

-- 5. Smoke: EXPLAIN the hottest joins use the new indexes
EXPLAIN SELECT v.slug, v.title FROM videos v
  JOIN video_categories vc ON v.id = vc.video_id
  WHERE vc.category_id = 1 AND v.publish_at <= NOW()
  ORDER BY v.publish_at DESC LIMIT 24;

EXPLAIN SELECT v.slug FROM videos v JOIN video_tags vt ON v.id = vt.video_id
  WHERE vt.tag_id = 1 LIMIT 24;
```

**Functional smoke tests (manual, against staging then production):**
- `/` home loads; `/kategori/bokep-indo` paginates; `/tag/bokep` loads; `/nonton/<slug>` shows related videos (category-based `LIMIT ?` path).
- Admin: create/edit/delete a **test** video → join rows cleaned by cascade (verify `video_categories`/`video_tags` emptied for that id); delete a **test** category → its join rows gone, videos intact; delete a **test** album → photos rows gone, files unlinked (as before).
- `/cari?q=...` still works (LIKE path unchanged).
- `sitemap.php` returns valid XML.

### 5.4 Rollback procedures (`005_phase2_rollback.sql`)

```sql
-- ============================================================
-- 005_phase2_rollback.sql — reverse of 004 → 003 → 002.
-- Run ONLY after restoring the backup if R1 was applied (R1 is
-- destructive and not reversible by SQL alone).
-- ============================================================

-- Reverse 004: drop FKs and the categories.slug UNIQUE
ALTER TABLE `photos`           DROP FOREIGN KEY `fk_photos_album`;
ALTER TABLE `video_tags`       DROP FOREIGN KEY `fk_vt_video`, DROP FOREIGN KEY `fk_vt_tag`;
ALTER TABLE `video_categories` DROP FOREIGN KEY `fk_vc_video`,  DROP FOREIGN KEY `fk_vc_category`;
ALTER TABLE `categories`       DROP INDEX `slug`;

-- Reverse 003: drop new indexes
ALTER TABLE `videos`          DROP INDEX `ft_videos_title_meta`;
ALTER TABLE `categories`      DROP INDEX `idx_categories_name`;
ALTER TABLE `video_tags`      DROP INDEX `idx_vt_tag_id`;
ALTER TABLE `video_categories` DROP INDEX `idx_vc_category_id`;

-- Reverse 002: restore caption column (data was 100% NULL → lossless)
ALTER TABLE `photos`
  ADD COLUMN `caption` varchar(255) DEFAULT NULL AFTER `image_url`;

-- R1 is NOT SQL-reversible: restore videos 2-29 (and their 112 video_tags
-- rows) from the backup taken in §5.1 if placeholders were deleted.
```

Rollback verification: re-run `001` preflight + `information_schema` checks inverted (expect 0 new constraints/indexes, `caption` column present).

### 5.5 Post-migration follow-ups (deferred, non-blocking)

1. **Refresh `db_layout.sql`** (source of truth) with the migrated schema once the change is validated — keep it in sync with production.
2. Update the stale "ON DELETE SET NULL" comment in `admin/delete_category.php`.
3. Switch `pages/search.php` to `MATCH ... AGAINST` (FULLTEXT adoption).
4. Repair or remove the dead `pages/ajax_related.php` (broken `videos.category_id` query).
5. Content housekeeping (future phase): generic tag taxonomy (tags 1–4 on all videos), `meta_description` population, missing id-50 gap (cosmetic).

---

## Appendix A — Discovered app-side issues (no DB migration impact)

| Location | Issue | Impact |
|---|---|---|
| `pages/ajax_related.php:20-22` | `SELECT ... FROM videos WHERE category_id = :category_id` — column `videos.category_id` does not exist (category relation lives in `video_categories`); guaranteed PDOException/500 if invoked. Not routed by `index.php`; no caller found in `pages/watch.php` (no AJAX wiring present). | Dead code; fix/remove later |
| `admin/delete_category.php:22-23` | Comment claims "aturan ON DELETE SET NULL di database kita" — no FK exists today; behavior will become CASCADE on join rows after migration (same visible outcome). | Cosmetic; update comment during execution |

## Appendix B — Data provenance & tooling

- Analysis performed with a custom quote-aware SQL-dump parser (Python 3) + direct file reads; no database server was contacted and no SQL was executed against any live DB.
- All counts in §1.3/§2 are derived from `db_layout.sql` as committed (working tree clean at audit time).
