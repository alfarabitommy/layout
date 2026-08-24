# AGENTS.md — layout (BokepAja)

Plain PHP 8 (no framework, no Composer, no build step) video + photo-gallery website, UI text in Indonesian. MySQL/MariaDB via PDO. Frontend uses a front controller + `pages/` includes; admin is a separate `admin/` area with session auth.

## Project
- Stack: PHP 8, PDO/MariaDB (`db_layout` DB, InnoDB, `utf8mb4_general_ci`; schema/data blueprint in `db_layout.sql`), single stylesheet `assets/css/style.css`, Apache `.htaccess` rewrites.
- Entry point: `index.php` — front controller routing on `?path=` (`nonton/{slug}`, `kategori/{slug}`, `tag/{slug}`, `album/{slug}`, `gambar-bokep`, `cari`); `.htaccess` rewrites every non-file request to it.
- Content model: `videos` (+ `video_categories`, `video_tags`), `photo_albums`/`photos`, `categories`, `tags`, `admins`. Videos are embedded via `embed_code`; media files in `uploads/gallery`, `uploads/videos`.

## Environment & Configuration
- `includes/env.php` — lightweight, **zero-dependency** `.env` loader (pure PHP 8, no Composer). Provides `env_load(string $dir): void` (reads `KEY=VALUE` pairs; skips `#` comments and blank lines; strips surrounding single/double quotes; **never overrides existing system env vars**) and `env(string $key, string $default = ''): string` helper.
- All configuration is loaded via `env()` from environment or `.env`: `APP_ENV`, `BASE_URL`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET`.
- `.env` is **ignored by Git** (see `.gitignore`) and holds local-only secrets/overrides. `.env.example` is the committed public schema/template — keep it in sync whenever a new env var is introduced.
- `APP_ENV=development` enables `display_errors`/`display_startup_errors`; any other value (default `production`) disables display, enables `log_errors`, and surfaces generic error messages to visitors.

## Commands
- No build/test/lint tooling exists (no composer.json, package.json, or test suite).
- Syntax check: `php -l <file>` (all files currently pass).
- Run locally: `cp .env.example .env` and set `APP_ENV`, `BASE_URL`, and DB credentials there (dev default `localhost` / `db_layout` / `root` / `root`); import `db_layout.sql` into MySQL db `db_layout`; serve root with Apache (rewrites required) or `php -S`.
- Run migrations: `php database/migrations/run_migration.php` (flags: `--status`, `--dry-run`, `--only=00X`, `--force`; applies `001`–`004` in order, skips `005` rollback, tracks applied files in `migration_log` — see `database/migrations/README.md`).
- **Never commit `.env`** — credentials live only in `.env` (gitignored); `includes/config.php` / `includes/db.php` contain no secrets, only `env()` lookups with fallbacks.

## Architecture
- `includes/` — bootstrap: `env.php` (`.env` loader + `env()` helper), `config.php` (loads env, gates error reporting on `APP_ENV`, defines `BASE_URL`), `db.php` (PDO `$conn` from env, utf8mb4 charset in DSN, `ERRMODE_EXCEPTION` + `EMULATE_PREPARES=false` + `FETCH_ASSOC`), `functions.php` (`get_thumbnail_url()`, `create_slug()`, `validate_and_upload_image()`, `delete_uploaded_file()`, `is_duplicate_key_error()`), `security.php` (`secure_session_start()`, `csrf_token()`, `csrf_field()`, `csrf_verify()`, `csrf_require()`), `pagination.php` (`generate_pagination()`).
- `pages/` — request handlers required by `index.php`'s switch; each sets SEO vars then requires `partials/header.php` … `partials/footer.php`.
- `pages/partials/` — `header.php` (nav + meta tags, consumes `$page_title`, `$meta_description`, `$meta_keywords`, optional `$schema_markup`), `footer.php`.
- `admin/` — CRUD area: `_bootstrap.php` (shared session hardening + auth guard + includes), `login.php`/`login_process.php` (bcrypt `password_verify`, CSRF, `session_regenerate_id`, session `admin_id`), `dashboard.php` (videos list w/ filter/sort/pagination), `manage_video.php`, `manage_gallery.php`, `manage_category.php`, `edit_album.php`, `delete_*.php` (POST + CSRF only), `logout.php` (POST + CSRF).
- `uploads/` — static media: `gallery/` (photo uploads), `videos/` (video thumbnails). Protected by `uploads/.htaccess` (no directory listing, dotfiles denied, script extensions denied incl. multi-suffix bypass, script handlers removed) which applies recursively to both subdirs; `uploads/gallery/.gitkeep` and `uploads/videos/.gitkeep` keep the dirs tracked while media contents are gitignored.
- `database/migrations/` — structured SQL migrations + CLI runner: `001_phase2_preflight.sql` (read-only checks), `002_phase2_cleanup.sql` (guardrail deletes, R1 placeholder cleanup, `DROP COLUMN photos.caption`), `003_phase2_indexes.sql` (B-tree + FULLTEXT), `004_phase2_constraints.sql` (UNIQUE `categories.slug` + 5 CASCADE FKs), `005_phase2_rollback.sql` (manual reversal), `run_migration.php` (PDO-based runner, tracks applied files in `migration_log`, flags `--only`/`--dry-run`/`--status`/`--force`), `README.md`.
- Root files: `index.php` (front controller), `.htaccess` (rewrites), `.gitignore` (ignore baseline), `.env.example` (env template), `db_layout.sql` (schema/data source of truth — post-Phase 2 target state), `sitemap.php` (XML sitemap), `robots.txt`.
- `reports/audits/` — audit logs and execution/completion reports (e.g. `01_initial_system_discovery.md`, `02_database_audit_and_sync.md`, `03_phase1_pre_refactor_audit.md`, `04_phase1_execution_report.md`, `05_phase2_pre_migration_audit.md`, `06_phase2_execution_report.md`).
- No debug/scratch files remain in the web root (all legacy diagnostics and source-dump artifacts were deleted in Phase 1 — do not reintroduce such files).

## Database Schema & Relational Invariants (post-Phase 2)
- **Engine & Charset:** MariaDB / InnoDB, `utf8mb4_general_ci`. `db_layout.sql` is the committed source-of-truth blueprint and reflects the post-Phase 2 target state.
- **Foreign Keys (strict, all `ON DELETE CASCADE`):**
  - `video_categories`: `video_id` -> `videos.id` (`fk_vc_video`), `category_id` -> `categories.id` (`fk_vc_category`)
  - `video_tags`: `video_id` -> `videos.id` (`fk_vt_video`), `tag_id` -> `tags.id` (`fk_vt_tag`)
  - `photos`: `album_id` -> `photo_albums.id` (`fk_photos_album`)
  - Deleting a parent row cascades to its join/child rows; deleting a category/tag/album never deletes videos.
- **Indexes & Search:**
  - B-Tree: `video_categories(category_id)` (`idx_vc_category_id`), `video_tags(tag_id)` (`idx_vt_tag_id`), `categories(name)` (`idx_categories_name`).
  - FULLTEXT: `videos(title, meta_description)` (`ft_videos_title_meta`) — usable via `MATCH ... AGAINST`; the app still searches with `title LIKE` (FULLTEXT adoption deferred to Phase 3).
  - UNIQUE: `categories.slug` (added in Phase 2), plus pre-existing UNIQUE `slug` on `tags`/`videos`/`photo_albums`; PKs on all tables; `publish_at` on `videos`/`photo_albums`; `photos(album_id)`.
- **Dropped Columns:** `photos.caption` removed (was 100% NULL and unused in PHP).
- **Data Status:** sanitized baseline of **36 curated adult videos** (IDs 2–29 non-adult placeholders removed, R1); `video_tags` holds 227 rows; all slugs unique.

## Core Development Guidelines & Invariants (for future phases)
- **Zero External Dependencies:** keep pure PHP 8 standard library only — no Composer packages, no build step, unless explicitly approved.
- **Strict Environment Separation:** never hardcode credentials, URLs, or secrets in PHP code; always fetch via `env()` and put overrides in the local `.env` (never committed). Keep `.env.example` current.
- **Public Interface Preservation:** retain the global `$conn` PDO instance and the `BASE_URL` constant — all existing consumers (14 files use `$conn`, 12 use `BASE_URL`) depend on these contracts; changes must stay backward-compatible.
- **Security Practices:** use PDO prepared statements for all queries; sanitize all output with `htmlspecialchars()`; keep media uploads protected by `uploads/.htaccess`; never serve or commit secrets, dumps, or debug artifacts.
- **Audit Trail:** maintain all audit logs and completion reports inside `./reports/audits/` with sequential numbering.
- **Schema Changes via Migrations:** all DB schema/data changes must be authored as numbered SQL scripts under `database/migrations/` and applied via `php database/migrations/run_migration.php` (or phpMyAdmin, in order); never alter the live schema ad hoc, and keep the `db_layout.sql` blueprint in sync.

## Conventions
- All DB access via PDO prepared statements (positional `?` or named params) on the shared `$conn`; set `PDO::FETCH_ASSOC`.
- Page flow: fetch data → set SEO vars (`$page_title`, `$meta_description`, `$meta_keywords`, optionally `$schema_markup` JSON-LD) → `require 'partials/header.php';` → output → `require 'partials/footer.php';`.
- 404 pattern: `http_response_code(404); require '404.php'; exit();` (from inside a page, `require '404.php'` relative to `pages/`).
- Escape output with `htmlspecialchars()`; resolve thumbnails via `get_thumbnail_url()` (accepts absolute URL or BASE_URL-relative path).
- Admin guards: `require __DIR__ . '/_bootstrap.php';` (loads config/db/functions/security, `secure_session_start()`, redirects to `login.php` when `!isset($_SESSION['admin_id'])`). All state-changing admin endpoints (delete, logout, login, CRUD saves, photo ops) require `POST` + a valid CSRF token via `csrf_verify()`; every POST form embeds `<?php echo csrf_field(); ?>`. Uploads go through `validate_and_upload_image()` (finfo MIME whitelist, 5 MB cap, random filenames); file deletions use `delete_uploaded_file()` (uploads/-rooted, realpath-contained).
- Visibility rule for content: public queries filter `publish_at <= NOW()`.
- UI copy and slugs are Indonesian; keep that when editing user-facing text.

## Project State & Milestones
- **Phase 1 — Sanitization, Environment & Security Setup: COMPLETED** ✅
  - Removed all stale debug/scratch files (password-hash diagnostics, source-dump artifact) and `.DS_Store` junk from the web root.
  - Added zero-dependency env loader (`includes/env.php`), `.env` / `.env.example`, env-driven `config.php` and `db.php`, hardened `uploads/.htaccess`, `.gitkeep` placeholders.
  - Git initialized with `.gitignore` baseline (`.env`, `.DS_Store`, media contents, IDE files ignored).
  - Full details: `reports/audits/03_phase1_pre_refactor_audit.md`, `reports/audits/04_phase1_execution_report.md`.
- **Phase 2 — Database Schema Integrity, Indexes, Foreign Keys & Data Cleanup: COMPLETED** ✅
  - Established `database/migrations/` (5 numbered SQL scripts + `run_migration.php` CLI runner + `README.md`); applied `001` → `004` against the live DB (idempotent, tracked via `migration_log`).
  - R1 cleanup executed: removed 28 non-adult placeholder videos (IDs 2–29) and 112 `video_tags` rows; dropped the dead `photos.caption` column.
  - Added B-Tree indexes (`idx_vc_category_id`, `idx_vt_tag_id`, `idx_categories_name`), FULLTEXT `ft_videos_title_meta`, UNIQUE `categories.slug`, and 5 `ON DELETE CASCADE` foreign keys.
  - Regenerated the `db_layout.sql` blueprint to the post-migration target state; verified live (20/20 structural checks, 11/11 cascade/app-query tests).
  - Full details: `reports/audits/05_phase2_pre_migration_audit.md`, `reports/audits/06_phase2_execution_report.md`.
- **Phase 3 — Backend Refactoring, Bug Fixes & Security Hardening: COMPLETED** ✅
  - Added zero-dependency CSRF + session hardening (`includes/security.php`: `secure_session_start`, `csrf_token`/`csrf_field`/`csrf_verify`/`csrf_require`) and a shared admin bootstrap (`admin/_bootstrap.php`).
  - Converted all admin deletes + logout to POST with CSRF verification; login now regenerates the session ID and is CSRF-protected; hardened session cookies (HttpOnly, SameSite=Lax, conditional Secure).
  - Hardened uploads via `validate_and_upload_image()` (finfo MIME whitelist jpeg/png/webp, 5 MB cap, `random_bytes` filenames, extension from detected MIME) and safe `delete_uploaded_file()` (uploads/-rooted + realpath containment).
  - Fixed `pages/ajax_related.php` (JOIN `video_categories`), implemented the previously-empty `pages/404.php`, removed the duplicate category query in `pages/partials/header.php`, switched `pages/search.php` to `MATCH ... AGAINST ... IN BOOLEAN MODE` (FULLTEXT `ft_videos_title_meta`) with a `LIKE` fallback for short queries.
  - Deduplicated `createSlug()` into shared `create_slug()`; unified `manage_gallery.php`'s duplicate `add_album` handler (preserving `meta_description`); added `is_duplicate_key_error()` (23000/1062) try/catch with user-friendly `?status=duplicate|error` flash banners; fixed the stale `ON DELETE SET NULL` comment in `delete_category.php`.
  - Full details: `reports/audits/07_phase3_pre_refactor_audit.md`, `reports/audits/08_phase3_execution_report.md`.
- **Next milestone** — none defined (Phase 1–3 complete); future work should follow the Phase-3 security conventions above (POST + CSRF for state changes, validated uploads, `_bootstrap.php` for admin pages).

## Notes
- (empty)
