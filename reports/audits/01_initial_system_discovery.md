# Initial System Discovery & Audit — `layout` (BokepAja)

> Audit date: 2026-08-24 · Auditor: Reasonix · Scope: full codebase, read-only (no application code modified)
> Report path: `./reports/audits/01_initial_system_discovery.md`

---

## 1. Executive Summary

`layout` (branded **BokepAja**, inconsistently also **KingBokep**) is an Indonesian-language adult video and photo-gallery streaming website. It is a plain **PHP 8 / MySQL** application — no framework, no Composer, no build step — consisting of a public, SEO-heavy front end and a separate session-authenticated admin area.

The public site is **server-rendered** through a single front controller (`index.php` + `.htaccess` rewrite). It displays video thumbnails in paginated grids, plays videos via third-party embed codes, and shows photo albums with a JavaScript lightbox. Content visibility is scheduled via a `publish_at <= NOW()` filter. Revenue model is display advertising; ad slots are currently **static `placehold.co` placeholder images**.

The admin area provides full CRUD for videos (multi-category, tags, scheduled publish, thumbnail upload), photo albums (multi-photo upload), and categories, behind a bcrypt/session login.

The codebase is functional but immature: it contains dead/duplicate code, at least one broken query (`ajax_related.php`), an empty `404.php`, zero foreign-key constraints, no CSRF protection, no input validation on uploads, and hardcoded credentials documented in repository files. It is not under version control.

---

## 2. Tech Stack & Environment

| Layer | Technology | Version / Notes |
|---|---|---|
| Language | PHP | 8.2.4 (per `db_layout.sql` dump header) |
| Runtime server | Apache + `mod_rewrite` (`.htaccess`) | All requests rewritten to `index.php?path=…`; also runs under `php -S` for dev |
| Database | MariaDB (MySQL-compatible) | 10.4.28; database `db_layout`; managed via phpMyAdmin 5.2.1 |
| DB access | PDO (mysql) | Direct PDO prepared statements; **no ORM, no migrations**, schema kept in `db_layout.sql` dump |
| Caching / Queue | None | No cache layer, no job queue, no sessions table |
| Frontend | Vanilla HTML/CSS/JS | Single stylesheet `assets/css/style.css`; inline lightbox JS in `pages/album.php`; no JS framework, no bundler |
| Package managers | None | No `composer.json`, `package.json`, or `requirements.txt` |
| SEO | Manual meta tags + JSON-LD | `VideoObject` schema on watch pages, XML sitemap at `sitemap.php` |
| Version control | None | No `.git` repository detected |

### Environment configuration
- `includes/config.php` — defines `BASE_URL` (`http://layout.test`) and enables full error display (`display_errors=1`, `E_ALL`) — production-unsafe.
- `includes/db.php` — hardcoded DB credentials (`localhost` / `db_layout` / `root` / `root`). **No `.env` or `.env.example`.**

---

## 3. Directory & Module Blueprint

```
layout/
├── index.php                 # Front controller: routes ?path= to pages/, 404 fallback
├── .htaccess                 # Rewrites non-file/non-dir URLs to index.php?path=…
├── robots.txt                # Disallows /admin/ only
├── sitemap.php               # XML sitemap (home, videos, categories)
├── db_layout.sql             # Full schema + demo data dump (8 tables)
├── allcode.html              # STALE: 87KB concatenated dump of all PHP sources (throwaway)
├── cek_login.php             # DEBUG SCRIPT: admin login diagnostics, embeds credentials
├── cek_final.php             # DEBUG SCRIPT: password-hash comparison, embeds admin hash
├── AGENTS.md                 # Agent memory file (recently bootstrapped)
│
├── includes/                 # Bootstrap & shared helpers
│   ├── config.php            # BASE_URL constant, error reporting
│   ├── db.php                # PDO connection $conn (utf8mb4)
│   ├── functions.php         # get_thumbnail_url() (absolute URL or BASE_URL-relative)
│   └── pagination.php        # generate_pagination()
│
├── pages/                    # Public request handlers (required by index.php)
│   ├── home.php              # Latest videos — hardcoded filter to categories 'Bokep Indo','Bokep Jilbab'
│   ├── gallery.php           # /gambar-bokep — photo album grid
│   ├── album.php             # /album/{slug} — album photos + lightbox + download link
│   ├── watch.php             # /nonton/{slug} — video embed, meta, tags, related videos, JSON-LD
│   ├── category.php          # /kategori/{slug} — videos by category (paginated)
│   ├── tag.php               # /tag/{slug} — videos by tag (paginated)
│   ├── search.php            # /cari — title LIKE search (paginated)
│   ├── ajax_related.php      # JSON endpoint for related videos — BROKEN (queries non-existent column)
│   ├── 404.php               # EMPTY (0 bytes) — 404s render blank
│   └── partials/
│       ├── header.php        # Nav (categories), meta tags, stylesheet
│       └── footer.php        # Footer + closing tags
│
├── admin/                    # Admin area (session-guarded)
│   ├── login.php / login_process.php / logout.php   # bcrypt auth, $_SESSION['admin_id']
│   ├── dashboard.php         # Video list: filter (title/category/date), sort, pagination
│   ├── manage_video.php      # Video create/edit: embed, multi-category, tags, thumbnail upload, scheduling
│   ├── manage_category.php   # Category create/edit/delete
│   ├── manage_gallery.php    # Album create (cover upload, scheduling), list w/ filter
│   ├── edit_album.php        # Album info edit, multi-photo upload, photo delete
│   └── delete_video.php / delete_album.php / delete_category.php  # GET-based deletes
│
├── assets/css/style.css      # Single stylesheet (no JS assets)
├── uploads/gallery/          # 275 album/photo files (uniqid()-prefixed)
└── uploads/videos/           # 36 video thumbnail files
```

---

## 4. Core Feature Matrix & Business Flows

### Roles & personas
| Role | Access | Capabilities |
|---|---|---|
| Anonymous visitor | All public routes | Browse/stream videos, view photo albums, search, tags, categories, sitemap |
| Admin | `/admin/*` after login | Full CRUD: videos, albums/photos, categories; schedule publishing |

### Public workflows
| Route | Feature | Flow |
|---|---|---|
| `/` (home) | Latest videos | Videos from **hardcoded** category set (`Bokep Indo`, `Bokep Jilbab`), 24/page, `publish_at <= NOW()` |
| `/kategori/{slug}` | Category listing | Videos via `video_categories` M2M join, paginated |
| `/tag/{slug}` | Tag listing | Videos via `video_tags` M2M join, paginated |
| `/nonton/{slug}` | Watch page | Fetch video + categories + tags → render raw `embed_code` → related videos (same first category, 8) → JSON-LD `VideoObject` schema; 404 if not found or unpublished |
| `/gambar-bokep` | Album gallery | All published albums, 24/page |
| `/album/{slug}` | Album viewer | Photos + inline lightbox + download link; ad injected after photo #5 |
| `/cari?q=` | Search | `LIKE '%q%'` on title, paginated |
| `sitemap.php` | SEO | XML sitemap of home, videos, categories |

### Admin workflows
1. **Login** → `login_process.php` verifies bcrypt hash via `password_verify`, sets `$_SESSION['admin_id']`.
2. **Dashboard** → video list with filters (title, category, date) + sort + pagination; edit/delete links.
3. **Video create/edit** (`manage_video.php`) → single transaction: upsert `videos`, replace `video_categories` links, upsert `tags` (comma-separated input) and relink `video_tags`; optional thumbnail upload (deletes old local file); scheduled `publish_at`.
4. **Category create/edit** (`manage_category.php`) → upsert `categories`.
5. **Album create** (`manage_gallery.php`) → insert `photo_albums` with uploaded cover; **duplicate dead `add_album` block exists in source** (second block overrides first, meta_description dropped).
6. **Album edit** (`edit_album.php`) → update album info, bulk photo upload, per-photo delete.
7. **Deletes** → GET endpoints with `confirm()` JS only; album delete also unlinks photo/cover files.

### Advertising (monetization)
Ad slots are embedded throughout (leaderboard 320x100, in-feed mobile 300x100 after every 8th item, desktop 300x100 at item 12, bottom rectangle 300x250, sidebar on watch). **All are static `placehold.co` placeholder images** — no ad network or real ad-serving integration exists yet.

---

## 5. Data Architecture & Entity Relationships

Database `db_layout` — 8 tables, **no foreign-key constraints anywhere** (only PRIMARY keys + a few indexes). Schema exists solely as `db_layout.sql`; no migrations.

```
admins (id PK, username, password[bcrypt])
categories (id PK, name, slug UNIQUE)
videos (id PK, title, slug UNIQUE, embed_code, thumbnail_url, duration, meta_description, created_at, publish_at [indexed])
video_categories (video_id, category_id)  — composite PK, M2M videos↔categories
video_tags (video_id, tag_id)             — composite PK, M2M videos↔tags
tags (id PK, name, slug UNIQUE)
photo_albums (id PK, title, slug UNIQUE, cover_image_url, meta_description, created_at, publish_at [indexed])
photos (id PK, album_id [indexed], image_url, caption NULL)
```

- **Relationships**: `videos N:M categories` via `video_categories`; `videos N:M tags` via `video_tags`; `photo_albums 1:N photos` (via `album_id`, no FK).
- **Indexes**: unique on all slugs; `publish_at` on `videos`/`photo_albums`; `album_id` on `photos`. No indexes on join-table columns beyond the composite PKs.
- **Integrity gaps**: comments in `delete_category.php` claim "ON DELETE SET NULL", but **no FK rules exist** — deleting a category leaves orphaned `video_categories` rows. Deleting a video leaves orphaned `video_tags`/`video_categories` rows. No `UNIQUE` on video title.
- **Demo data**: dump contains seeded categories (4), admin user, tags, videos, photo albums/photos.

---

## 6. Integrations & External Dependencies

| Dependency | Purpose | Status |
|---|---|---|
| `placehold.co` | Placeholder ad + no-image images | External, runtime |
| External thumbnail URLs | `get_thumbnail_url()` passes through absolute `http(s)` URLs | Supported |
| Third-party video embeds | `embed_code` (raw HTML iframe) pasted into admin forms | Intended; renders unescaped on `watch.php` |
| Google JSON-LD `VideoObject` | SEO schema on watch pages | Inline, hardcoded |
| `googleapis`/font services | None found | — |

**No** payment gateway, SMS/email/WhatsApp notifications, webhooks, cloud storage, or external API clients exist.

---

## 7. Security & Auth Architecture

### Authentication
- **Mechanism**: PHP native sessions; admin only. `login_process.php` does prepared-statement lookup + `password_verify` against bcrypt hash; sets `$_SESSION['admin_id']`. Generic error message on failure.
- **Guards**: every admin page (except login/logout) checks `if (!isset($_SESSION['admin_id']))` → redirect to `login.php`.
- **Weaknesses**: no CSRF tokens on any form; no login rate limiting / lockout; no session regeneration on login; deletes are **GET requests** (linkable/CSRF-able); no HTTPS enforcement; default admin credentials (`admin` / `password123`) are **explicitly documented in repo files** (`cek_login.php`, `cek_final.php`, which also expose the expected hash).

### Data-access safety
- **SQL injection**: consistently mitigated — all queries use PDO prepared statements with bound params (positional and named). Dynamic `WHERE`/`ORDER BY` clauses are built only from whitelisted filter keys/options.
- **XSS**: user/DB output is generally escaped with `htmlspecialchars()`. **Exceptions**: `watch.php` echoes `embed_code` raw (by design — iframe embeds; becomes XSS if an admin account is compromised); `ajax_related.php` JSON output is escaped (OK).

### File uploads (admin-only)
- No validation of MIME type, extension, or size; filenames are `uniqid()`-prefixed so original names are neutralized, but arbitrary content can be uploaded into `uploads/`. Threat is limited to authenticated admins today.

### Other exposures
- `includes/config.php` has `display_errors=1` (leaks paths/DB errors in production).
- Hardcoded DB credentials in `includes/db.php`; no `.env`.
- Publicly reachable debug scripts `cek_login.php` / `cek_final.php` disclose DB connectivity details and the admin password hash.
- `uploads/` has no directory-listing protection (`Indexes` not disabled); `.DS_Store` files present.

---

## 8. Technical Observations & Recommendations

### Critical / high
1. **Remove debug & dump files from the docroot** — `cek_login.php`, `cek_final.php` (expose admin hash + credentials), `allcode.html` (87KB stale source dump). Delete or move out of web root.
2. **`ajax_related.php` is broken** — queries `videos.category_id`, a column that does not exist (M2M is via `video_categories`). Fix the JOIN or remove the endpoint; it is not wired into `watch.php` anyway.
3. **`pages/404.php` is empty (0 bytes)** — every 404 renders a blank page. Provide a real 404 template.
4. **No CSRF protection + GET-based deletes** — add CSRF tokens to all admin POST forms and convert `delete_*.php` to POST.

### Medium
5. **Harden configuration** — turn off `display_errors` in production; move credentials to environment variables/`.env`; force HTTPS; enforce session cookie flags.
6. **Add upload validation** — MIME/extension/size checks; disable directory listing for `uploads/` (`.htaccess` with `Options -Indexes`).
7. **Add integrity constraints** — introduce foreign keys with `ON DELETE CASCADE` (or clean-up logic) for `photos.album_id`, `video_categories`, `video_tags`; note in `delete_category.php` that the "ON DELETE SET NULL" comment is false.
8. **Remove dead/duplicate code** — duplicated `add_album` block in `manage_gallery.php` (second block silently drops `meta_description`); commented-out ad-slot placeholders in `tag.php`/`search.php`; stale `// PERUBAHAN …` comments throughout.

### Low / hygiene
9. **Branding inconsistency** — header/footer say "BokepAja", home page `<h2>` says "KingBokep". Pick one.
10. **Home page hardcodes category filter** (`Bokep Indo`, `Bokep Jilbab`) in SQL — derive from config/DB instead.
11. **Initialize version control** (no `.git`), add `.gitignore` (`.DS_Store`, `uploads/` if desired), and a real README with setup steps.
12. **`gallery.php` cover URL handling** — uses `BASE_URL . '/' . htmlspecialchars(...)` instead of `get_thumbnail_url()`, so absolute-URL covers would render broken; unify.
13. **Admin UX/security polish** — pagination `generate_pagination()` uses `page=1` links that return `#` for the active page (minor); add login lockout; rotate the seeded admin password away from the documented default.
14. **Minor bug** — `dashboard.php` binds filter params by reference in a `foreach` (`&$val`); works but is fragile.

### Suggested next steps
- Add missing real ad-network integration (slots are currently placeholders) if monetization is the goal.
- Introduce a lightweight migration workflow (SQL files) since `db_layout.sql` is the only schema source of truth.
- Track this audit in `./reports/` and re-run periodically as the codebase evolves.
