# AGENTS.md — layout (BokepAja)

Plain PHP 8 (no framework, no Composer, no build step) video + photo-gallery website, UI text in Indonesian. MySQL/MariaDB via PDO. Frontend uses a front controller + `pages/` includes; admin is a separate `admin/` area with session auth.

## Project
- Stack: PHP 8, PDO/MySQL (`db_layout` DB, MariaDB dump in `db_layout.sql`), single stylesheet `assets/css/style.css`, Apache `.htaccess` rewrites.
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
- **Never commit `.env`** — credentials live only in `.env` (gitignored); `includes/config.php` / `includes/db.php` contain no secrets, only `env()` lookups with fallbacks.

## Architecture
- `includes/` — bootstrap: `env.php` (`.env` loader + `env()` helper), `config.php` (loads env, gates error reporting on `APP_ENV`, defines `BASE_URL`), `db.php` (PDO `$conn` from env, utf8mb4 charset in DSN, `ERRMODE_EXCEPTION` + `EMULATE_PREPARES=false` + `FETCH_ASSOC`), `functions.php` (`get_thumbnail_url()`), `pagination.php` (`generate_pagination()`).
- `pages/` — request handlers required by `index.php`'s switch; each sets SEO vars then requires `partials/header.php` … `partials/footer.php`.
- `pages/partials/` — `header.php` (nav + meta tags, consumes `$page_title`, `$meta_description`, `$meta_keywords`, optional `$schema_markup`), `footer.php`.
- `admin/` — CRUD area: `login.php`/`login_process.php` (bcrypt `password_verify`, session `admin_id`), `dashboard.php` (videos list w/ filter/sort/pagination), `manage_video.php`, `manage_gallery.php`, `manage_category.php`, `edit_album.php`, `delete_*.php`, `logout.php`.
- `uploads/` — static media: `gallery/` (photo uploads), `videos/` (video thumbnails). Protected by `uploads/.htaccess` (no directory listing, dotfiles denied, script extensions denied incl. multi-suffix bypass, script handlers removed) which applies recursively to both subdirs; `uploads/gallery/.gitkeep` and `uploads/videos/.gitkeep` keep the dirs tracked while media contents are gitignored.
- Root files: `index.php` (front controller), `.htaccess` (rewrites), `.gitignore` (ignore baseline), `.env.example` (env template), `db_layout.sql` (schema/data source of truth), `sitemap.php` (XML sitemap), `robots.txt`.
- `reports/audits/` — audit logs and execution/completion reports (e.g. `01_initial_system_discovery.md`, `02_database_audit_and_sync.md`, `03_phase1_pre_refactor_audit.md`, `04_phase1_execution_report.md`).
- No debug/scratch files remain in the web root (all legacy diagnostics and source-dump artifacts were deleted in Phase 1 — do not reintroduce such files).

## Core Development Guidelines & Invariants (for future phases)
- **Zero External Dependencies:** keep pure PHP 8 standard library only — no Composer packages, no build step, unless explicitly approved.
- **Strict Environment Separation:** never hardcode credentials, URLs, or secrets in PHP code; always fetch via `env()` and put overrides in the local `.env` (never committed). Keep `.env.example` current.
- **Public Interface Preservation:** retain the global `$conn` PDO instance and the `BASE_URL` constant — all existing consumers (14 files use `$conn`, 12 use `BASE_URL`) depend on these contracts; changes must stay backward-compatible.
- **Security Practices:** use PDO prepared statements for all queries; sanitize all output with `htmlspecialchars()`; keep media uploads protected by `uploads/.htaccess`; never serve or commit secrets, dumps, or debug artifacts.
- **Audit Trail:** maintain all audit logs and completion reports inside `./reports/audits/` with sequential numbering.

## Conventions
- All DB access via PDO prepared statements (positional `?` or named params) on the shared `$conn`; set `PDO::FETCH_ASSOC`.
- Page flow: fetch data → set SEO vars (`$page_title`, `$meta_description`, `$meta_keywords`, optionally `$schema_markup` JSON-LD) → `require 'partials/header.php';` → output → `require 'partials/footer.php';`.
- 404 pattern: `http_response_code(404); require '404.php'; exit();` (from inside a page, `require '404.php'` relative to `pages/`).
- Escape output with `htmlspecialchars()`; resolve thumbnails via `get_thumbnail_url()` (accepts absolute URL or BASE_URL-relative path).
- Admin guards: `session_start();` then `if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit(); }`.
- Visibility rule for content: public queries filter `publish_at <= NOW()`.
- UI copy and slugs are Indonesian; keep that when editing user-facing text.

## Project State & Milestones
- **Phase 1 — Sanitization, Environment & Security Setup: COMPLETED** ✅
  - Removed all stale debug/scratch files (password-hash diagnostics, source-dump artifact) and `.DS_Store` junk from the web root.
  - Added zero-dependency env loader (`includes/env.php`), `.env` / `.env.example`, env-driven `config.php` and `db.php`, hardened `uploads/.htaccess`, `.gitkeep` placeholders.
  - Git initialized with `.gitignore` baseline (`.env`, `.DS_Store`, media contents, IDE files ignored).
  - Full details: `reports/audits/03_phase1_pre_refactor_audit.md`, `reports/audits/04_phase1_execution_report.md`.
- **Next milestone — Phase 2: Database Schema Integrity, Indexes, Foreign Keys & Data Cleanup** (per `reports/audits/02_database_audit_and_sync.md`).

## Notes
- (empty)
