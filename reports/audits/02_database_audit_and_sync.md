# Database Schema Audit & Codebase Synchronization — `db_layout`

> Audit date: 2026-08-24 · Auditor: Reasonix · Scope: read-only cross-verification of the SQL dump vs application source
> Reference dump: `.reasonix/attachments/clipboard-20260824-224618.168936-000001.sql` (phpMyAdmin 5.2.3, MariaDB 12.3.2, PHP 8.3.6) — verified **byte-identical** to the repo's `db_layout.sql` (modulo dump-header lines), i.e. the repo artifact is the current live schema.
> Report path: `./reports/audits/02_database_audit_and_sync.md`

---

## 1. Database Architecture Overview

| Attribute | Value |
|---|---|
| Database name | `db_layout` |
| Engine | InnoDB (all 8 tables) |
| Charset / Collation | `utf8mb4` / `utf8mb4_general_ci` (all tables) |
| Total tables | 8: `admins`, `categories`, `photos`, `photo_albums`, `tags`, `videos`, `video_categories`, `video_tags` |
| Foreign keys | **0** (no `FOREIGN KEY` / `CONSTRAINT` anywhere) |
| Indexes | PK on all tables; `UNIQUE slug` on `videos`, `photo_albums`, `tags` (NOT on `categories`); `KEY publish_at` on `videos` + `photo_albums`; `KEY album_id` on `photos`; composite PKs on join tables |
| AUTO_INCREMENT | `admins`=2, `categories`=5, `photos`=253, `photo_albums`=28, `tags`=63, `videos`=67 |
| Data volume | 1 admin, 4 categories, 62 tags, 65 videos (ids 2–66 minus 50), 26 albums (2–27), 247 photos (6–252) |
| Migrations / ORM | **None.** Schema source of truth is the SQL dump; all code access is raw PDO prepared statements (no models/entities) |
| Naming conventions | Lowercase snake_case columns; join tables `{parent}_{child}` with composite PK; `id` int(11) PK + `AUTO_INCREMENT` on every table |

### Data-anomaly notes (observed in dump)
- `videos` id 50 deleted (gap); `photo_albums` id 1 deleted; `photos` ids 1–5 deleted — normal auto-increment reuse, but see §5 for integrity implications.
- **28 rows of non-adult YouTube children's content** (`videos` ids 2–29: "Masha dan Beruang", "Upin & Ipin", etc., `thumbnail_url = https://placehold.co/600x400`) exist alongside the adult library (ids 30–66, StreamTape embeds). Videos 2–29 have `video_tags` rows (tags 1–4) but **zero `video_categories` rows** — they surface only via `/tag/`, `/cari`, and `sitemap.php`, never via home or `/kategori/` (which filter on `video_categories`).

---

## 2. Schema Drift & Discrepancy Matrix

Status legend: **OK** = column exists and is used as expected · **MISSING** = code references a column/table not in the dump · **DEAD** = column exists but no code reference · **MISMATCH** = definition conflicts with code expectations · **GAP** = structural weakness (no FK/index).

| Table.Column | Code Expectation | DB Reality | Status |
|---|---|---|---|
| `admins.id` | int PK, session stores it | `int(11)` PK AI | OK |
| `admins.username` | login lookup by username | `varchar(50) NOT NULL` | OK |
| `admins.password` | bcrypt hash, `password_verify()` | `varchar(255) NOT NULL` — stores 60-char `$2a$12$…` hash | OK |
| `categories.id` | FK target of `video_categories.category_id` | `int(11)` PK | OK |
| `categories.name` | rendered in nav; home.php filters `c.name IN ('Bokep Indo','Bokep Jilbab')`; header.php `ORDER BY CASE name …` | `varchar(100) NOT NULL`; **no index** on `name` | MISMATCH (perf, see §4) |
| `categories.slug` | URL key `kategori/{slug}`, `createSlug()` generated | `varchar(100) NOT NULL`, **NO UNIQUE constraint** (unlike all other slug columns) | MISMATCH (duplicate slug risk → ambiguous routes) |
| `photos.id` | photo delete/ref | `int(11)` PK | OK |
| `photos.album_id` | join to `photo_albums.id`; filtered in `album.php`, `delete_album.php` | `int(11) NOT NULL`, `KEY album_id`, **no FK** | GAP (orphan risk, §5) |
| `photos.image_url` | rendered on album page, unlinked on delete | `varchar(255) NOT NULL` | OK |
| `photos.caption` | **never referenced** in any PHP file | `varchar(255) NULL`; all rows `NULL` | DEAD |
| `photo_albums.id` | join target | `int(11)` PK | OK |
| `photo_albums.title` | rendered | `varchar(255) NOT NULL` | OK |
| `photo_albums.slug` | URL key `album/{slug}` | `varchar(255) NOT NULL UNIQUE` | OK |
| `photo_albums.cover_image_url` | `get_thumbnail_url()` / `BASE_URL . '/' . …` | `varchar(255) NOT NULL` | OK |
| `photo_albums.meta_description` | SEO meta | `text NULL` | OK |
| `photo_albums.created_at` | **never referenced** in any PHP file | `timestamp DEFAULT current_timestamp()` | DEAD (harmless) |
| `photo_albums.publish_at` | visibility gate `publish_at <= NOW()`; scheduling in admin | `datetime NOT NULL DEFAULT current_timestamp()`, indexed | OK |
| `tags.id` | FK target | `int(11)` PK | OK |
| `tags.name` / `tags.slug` | tag pages + `video_tags` links | `varchar(100) NOT NULL`, `UNIQUE slug` | OK |
| `videos.id` | everywhere | `int(11)` PK | OK |
| `videos.title` | cards, search `LIKE`, admin form (`required` attr only) | `varchar(255) NOT NULL` | OK |
| `videos.slug` | URL key `nonton/{slug}` | `varchar(255) NOT NULL UNIQUE` | OK |
| `videos.embed_code` | echoed raw on watch page | `text NOT NULL` (iframe HTML) | OK |
| `videos.thumbnail_url` | `get_thumbnail_url()` | `varchar(255) NOT NULL` | OK (see §2 mismatch note) |
| `videos.duration` | displayed + JSON-LD `PT…S` | `varchar(10) NULL`; data uses `MM:SS` **and** `H:MM:SS` (video 62 = `1:25:41`) | MISMATCH (see below) |
| `videos.meta_description` | SEO meta | `text NULL` | OK |
| `videos.created_at` | **never referenced** in any PHP file | `timestamp DEFAULT current_timestamp()` | DEAD (harmless) |
| `videos.publish_at` | visibility gate + scheduling + sitemap | `datetime NOT NULL DEFAULT current_timestamp()`, indexed | OK |
| **`videos.category_id`** | `pages/ajax_related.php`: `SELECT … FROM videos WHERE category_id = :category_id` | **Column does not exist** (M2M is via `video_categories`) | **MISSING — runtime SQL error** |
| `video_categories.video_id` | M2M links; PK prefix | `int(11) NOT NULL`, composite PK `(video_id, category_id)` | GAP (no FK) |
| `video_categories.category_id` | filtered in `category.php`, `watch.php`, `dashboard.php`; joined in `home.php` | `int(11) NOT NULL`, **no index on `category_id` alone** | GAP (perf, §4) |
| `video_tags.video_id` | M2M links | `int(11) NOT NULL`, composite PK `(video_id, tag_id)` | GAP (no FK) |
| `video_tags.tag_id` | filtered in `tag.php` | `int(11) NOT NULL`, **no index on `tag_id` alone** | GAP (perf, §4) |

### Secondary mismatches (semantic, not fatal)
1. **`duration` free text vs JSON-LD**: `watch.php` builds `"duration": "PT" . str_replace(':', 'M', $duration) . "S"`. For `02:00` → `PT02M00S` (valid); for `1:25:41` → `PT1M25M41S` (**invalid ISO-8601** — "25M41S" is malformed). The `varchar(10)` type also allows arbitrary strings; there is no input validation in admin.
2. **`slug` length ceiling**: `createSlug()` (in `manage_video.php`, `manage_gallery.php`, `manage_category.php`, `edit_album.php`) performs **no truncation**; a title > 255 chars (videos/albums) or > 100 chars (categories) produces an uncaught PDO exception. Duplicate slugs raise an unhandled `Integrity constraint violation` in `manage_video.php`/`manage_category.php` (raw error page).
3. **`thumbnail_url` varchar(255)**: admin stores `uploads/videos/{uniqid()}-{basename}` — safe today, but long external URLs or long original filenames can exceed 255.
4. **`meta_description` guidance vs type**: admin UI advises "max 155 characters", but column is `TEXT` and nothing enforces the limit (harmless; SEO hint only).
5. **`categories.slug` non-unique** is the only slug column without `UNIQUE`, yet it is the public route key — inconsistent with `videos`/`tags`/`photo_albums`.

---

## 3. Dead Code / Unused Schema Entities

| Entity | Evidence | Recommendation |
|---|---|---|
| `photos.caption` | 0 references across all PHP (`grep caption` → 0 files); admin never writes it; all 247 rows `NULL` | **Safe to drop** (`ALTER TABLE photos DROP COLUMN caption;`) |
| `videos.created_at` | 0 references; only `publish_at` is used for ordering/visibility | Keep (free metadata with default) or drop — no functional impact |
| `photo_albums.created_at` | 0 references | Same as above |
| `pages/ajax_related.php` endpoint | Broken query (§2) and **not wired into any frontend** — `watch.php` renders related videos server-side; no JS fetches this endpoint | **Delete the file** or rewrite with a `video_categories` JOIN (see §6) |
| `videos` ids 2–29 (28 rows) | Non-adult YouTube content with `video_tags` but no `video_categories`; inconsistent with the site's domain; reachable only via `/tag/`, `/cari`, sitemap | Curate: either assign categories or delete (data decision) |
| Comment in `admin/delete_category.php` | Claims "aturan ON DELETE SET NULL di database kita" — no such rule or column exists | Remove/rewrite comment (misleading) |

---

## 4. Performance & Indexing Analysis

### Query profile (from code)
| Query location | Filter / sort | Index coverage |
|---|---|---|
| `home.php` | `JOIN video_categories … WHERE c.name IN (…) AND v.publish_at <= NOW() ORDER BY v.publish_at DESC` | `videos.publish_at` ✓; `video_categories.category_id` ✗; `categories.name` ✗ |
| `category.php`, `watch.php` (related), `dashboard.php` (subquery) | `video_categories.category_id = ?` | ✗ **no index on `category_id`** |
| `tag.php` | `video_tags.tag_id = ?` | ✗ **no index on `tag_id`** |
| `search.php` | `title LIKE '%q%'` | ✗ leading-wildcard LIKE → full scan; no FULLTEXT |
| `dashboard.php`, `manage_gallery.php` | `title LIKE '%…%'`, `DATE(publish_at)` | ✗ same LIKE issue; `DATE()` on indexed column defeats index (minor, admin-only) |
| `album.php` / `delete_album.php` | `photos.album_id = ?` | ✓ `KEY album_id` |
| `sitemap.php` | `videos WHERE publish_at <= NOW() ORDER BY publish_at DESC` | ✓ `KEY publish_at` |

### Findings
- **Missing index `video_categories.category_id`** — the composite PK `(video_id, category_id)` cannot serve `category_id`-only lookups (leftmost-prefix rule); every category page, the watch-page related-videos query, and the dashboard filter scan the join table. **Top priority.**
- **Missing index `video_tags.tag_id`** — same situation for tag pages.
- **Missing index `categories.name`** — `home.php` filters by `c.name IN (...)`; trivial at 4 rows today, add for correctness.
- **No FULLTEXT support** — public search (`LIKE '%…%'`) full-scans `videos` on every keystroke-submit; a `FULLTEXT` index + `MATCH … AGAINST` would scale. (Code change required in `search.php`, not just DDL.)
- **No redundant/overlapping indexes** — current index set is otherwise clean; the additions below are complementary.
- `DATE(publish_at)` in admin filters prevents index use; negligible at admin scale — note only.

---

## 5. Relational Integrity & Security Vulnerabilities

### Integrity (no foreign keys anywhere)
1. **Deleting a category** (`delete_category.php`) leaves **orphaned `video_categories` rows** (the "ON DELETE SET NULL" comment is fiction — there is no such column or rule). Public category pages JOIN from `video_categories`, so orphaned links with a valid `video_id` would still surface the video under a non-existent category slug → 404 page at best, dead links at worst.
2. **Deleting a video** (`delete_video.php`) deletes only the `videos` row → orphaned `video_categories` and `video_tags` rows (invisible to public queries since they JOIN from `videos`, but accumulate).
3. **Album deletion** (`delete_album.php`) manually deletes photo rows + files inside a transaction — correct by hand, but a failed `unlink()` leaves a row without a file or a file without a row; `photos.album_id` has no FK to catch mistakes.
4. **Proof of drift in data**: `videos` 2–29 exist with `video_tags` but no `video_categories` — exactly the class of inconsistency FKs prevent (partial orphan).

### Security
- **Passwords**: stored as bcrypt (`$2a$12$…`, 60 chars) — **no plaintext**, good. ⚠️ The hash documented in `cek_final.php` (`$2y$10$…` = `password123`) **does not match** the DB hash → the real admin password is unknown/different from the documented default. **Rotate and verify.**
- **No tokens, API keys, or PII** in the dump — only content metadata and one credential hash.
- **Charset/collation**: uniformly `utf8mb4_general_ci`; `db.php` issues `SET NAMES 'utf8mb4'` — consistent, no mojibake risk.
- **Normalization nitpicks**: `duration` stored as display string instead of seconds (semantic validation lives nowhere); `meta_description` as `TEXT` where `VARCHAR(255)` matches the stated limit. No correctness impact.
- Code-side (cross-ref audit 01, unchanged): no CSRF on admin forms, GET-based deletes, `display_errors=1` in `includes/config.php`, no upload validation. DB layer cannot fix these — noted as dependency for §6.

---

## 6. Remediation & Action Plan

### 6.1 — Data cleanup (run BEFORE adding constraints; orphan rows would block FK creation)

```sql
-- Remove orphaned M2M links (videos 2-29 category-less rows are NOT orphans and are kept)
DELETE vc FROM video_categories vc
  LEFT JOIN videos v      ON vc.video_id    = v.id WHERE v.id IS NULL;
DELETE vc FROM video_categories vc
  LEFT JOIN categories c  ON vc.category_id = c.id WHERE c.id IS NULL;
DELETE vt FROM video_tags vt
  LEFT JOIN videos v      ON vt.video_id    = v.id WHERE v.id IS NULL;
DELETE vt FROM video_tags vt
  LEFT JOIN tags t        ON vt.tag_id      = t.id WHERE t.id IS NULL;
DELETE p FROM photos p
  LEFT JOIN photo_albums a ON p.album_id    = a.id WHERE a.id IS NULL;
```

### 6.2 — Missing indexes (fixes §4)

```sql
ALTER TABLE video_categories
  ADD KEY idx_vc_category (category_id);          -- category pages, related videos, dashboard filter
ALTER TABLE video_tags
  ADD KEY idx_vt_tag (tag_id);                    -- tag pages
ALTER TABLE categories
  ADD KEY idx_categories_name (name);             -- home page IN (...) filter
ALTER TABLE videos
  ADD FULLTEXT KEY ft_videos_title_meta (title, meta_description);  -- paired with search.php MATCH AGAINST rewrite
```

### 6.3 — Foreign key constraints (fixes §5; run after 6.1)

```sql
ALTER TABLE video_categories
  ADD CONSTRAINT fk_vc_video    FOREIGN KEY (video_id)    REFERENCES videos (id)         ON DELETE CASCADE,
  ADD CONSTRAINT fk_vc_category FOREIGN KEY (category_id) REFERENCES categories (id)     ON DELETE CASCADE;
ALTER TABLE video_tags
  ADD CONSTRAINT fk_vt_video    FOREIGN KEY (video_id)    REFERENCES videos (id)         ON DELETE CASCADE,
  ADD CONSTRAINT fk_vt_tag      FOREIGN KEY (tag_id)      REFERENCES tags (id)           ON DELETE CASCADE;
ALTER TABLE photos
  ADD CONSTRAINT fk_photos_album FOREIGN KEY (album_id)   REFERENCES photo_albums (id)   ON DELETE CASCADE;
```

> `ON DELETE CASCADE` keeps app code unchanged (`manage_video.php` already deletes then re-inserts links; `delete_video.php`/`delete_category.php` then clean up automatically). The album file-cleanup logic in `delete_album.php`/`edit_album.php` stays as-is (filesystem is outside DB scope).

### 6.4 — Schema hardening (optional but recommended)

```sql
-- categories.slug must be unique like every other route slug (verify no duplicates first:
--   SELECT slug, COUNT(*) FROM categories GROUP BY slug HAVING COUNT(*) > 1;)
ALTER TABLE categories ADD UNIQUE KEY uk_categories_slug (slug);

-- Drop the unused photos.caption column
ALTER TABLE photos DROP COLUMN caption;
```

### 6.5 — Code-side fixes required (not SQL; listed for completeness)

| # | Fix | File(s) |
|---|---|---|
| 1 | Rewrite the related-videos query to JOIN `video_categories` (or delete the endpoint) | `pages/ajax_related.php` |
| 2 | Truncate slugs to column length and surface duplicate-slug errors gracefully (try/catch around upserts) | `manage_video.php`, `manage_gallery.php`, `manage_category.php`, `edit_album.php` |
| 3 | Emit valid ISO-8601 durations (parse `H:MM:SS`/`MM:SS` into seconds) for JSON-LD | `pages/watch.php` |
| 4 | Switch public search to `MATCH(title, meta_description) AGAINST (? IN NATURAL LANGUAGE MODE)` once the FULLTEXT index exists (fallback to LIKE while indexing) | `pages/search.php` |
| 5 | Remove the false "ON DELETE SET NULL" comment and the debug scripts; fix `delete_*.php` to POST + CSRF | `admin/delete_category.php`, root debug files (see audit 01) |

### Execution order
1. Backup: `mysqldump db_layout > db_layout_backup_YYYYMMDD.sql`
2. Run §6.1 cleanup → verify row counts.
3. Run §6.2 indexes (FULLTEXT optional until code change #4 lands).
4. Run §6.3 FK constraints.
5. Run §6.4 optional hardening.
6. Apply code-side fixes §6.5 in a follow-up change; re-export `db_layout.sql`.

---

*No database or source code was modified during this audit. All statements above are ready-to-run DDL/DML for a maintenance window.*
