# Phase 3 Pre-Refactor Code Audit — Backend Refactoring, Bug Fixes & Security Hardening

> Audit date: 2026-08-24 · Auditor: Reasonix · Scope: **read-only** — no application code was modified or deleted during this audit
> Report path: `./reports/audits/07_phase3_pre_refactor_audit.md`
> Predecessors: `05_phase2_pre_migration_audit.md`, `06_phase2_execution_report.md` (Phase 2 target state), `04_phase1_execution_report.md`
> Verification note: syntax baseline is "all files pass `php -l`" (Phase 1/2 reports); lint re-checks are scheduled for Phase 3 execution (this sandbox forbade running `php -l` during the read-only audit).

---

## 1. Phase 3 Scope & Executive Summary

Phase 3 covers **backend refactoring, bug fixes, and security hardening** of the admin area plus two broken front-end artifacts: **(1)** the broken SQL endpoint `pages/ajax_related.php`, **(2)** the empty `pages/404.php` template, **(3)** CSRF protection + GET-to-POST deletion refactor, **(4)** media upload validation, **(5)** code deduplication and duplicate-key (slug collision) exception handling, and **(6)** session hardening in `admin/login_process.php`. This report is the pre-refactor baseline: exact current code, confirmed risks, and draft target implementations. **Nothing has been changed yet.**

### 1.1 Files inspected (all 13 target scripts + supporting files)

| Category | Files |
|---|---|
| Front-end / broken endpoints | `pages/ajax_related.php`, `pages/404.php`, `index.php` (404 routing), `pages/watch.php`, `pages/category.php`, `pages/tag.php`, `pages/album.php` (404 + related-video consumers) |
| Admin auth | `admin/login.php`, `admin/login_process.php`, `admin/logout.php` |
| Admin deletes | `admin/delete_video.php`, `admin/delete_category.php`, `admin/delete_album.php` |
| Admin CRUD | `admin/dashboard.php`, `admin/manage_video.php`, `admin/manage_category.php`, `admin/manage_gallery.php`, `admin/edit_album.php` |
| Shared helpers | `includes/functions.php`, `includes/pagination.php`, `includes/config.php`, `includes/db.php`, `includes/env.php`, `pages/partials/header.php`, `pages/partials/footer.php`, `uploads/.htaccess`, `db_layout.sql` (schema source of truth) |

### 1.2 Findings summary

| # | Finding | Location | Severity | Phase-3 action |
|---|---|---|---|---|
| F1 | SQL references nonexistent `videos.category_id` → endpoint 500s; file is **dead code** (zero references repo-wide, no JS anywhere) | `pages/ajax_related.php:19-27` | HIGH (broken endpoint) / LOW (impact) | Fix query with `JOIN video_categories`, or delete (see D1) |
| F2 | `pages/404.php` is **empty** → visitors get a blank page with 404 status | `pages/404.php` (0 bytes), consumed by `index.php:22`, `watch.php:6`, `category.php:12`, `tag.php:8`, `album.php:6` | MEDIUM | Implement full 404 template (§2.2) |
| F3 | **GET-based state-changing deletes** — CSRF trivially forgeable via `<img>`/link; no `REQUEST_METHOD` check | `delete_video.php`, `delete_category.php`, `delete_album.php`; triggers at `dashboard.php:171`, `manage_category.php:101`, `manage_gallery.php:185`; also `logout.php` (GET `session_destroy`) | HIGH | POST + CSRF refactor (§3.3, §3.4) |
| F4 | **Session fixation** — no `session_regenerate_id()` after credential verification; no session cookie hardening (`httponly`/`samesite`); login has no CSRF and no attempt throttling | `admin/login_process.php:12-16` | HIGH | Regenerate ID + `secure_session_start()` bootstrap (§3.2) |
| F5 | **Insecure uploads** — no MIME/extension/size validation, original filenames kept, predictable `uniqid()` names, `unlink` driven by client-supplied hidden field (path-traversal deletion vector) | `manage_video.php:52-63`, `manage_gallery.php:27-35/53-61`, `edit_album.php:34-44/51-64` | HIGH | `validate_and_upload_image()` + safe delete (§4) |
| F6 | **Duplicate `add_album` handler** — two identical POST blocks; the second (unreachable) one **drops `meta_description`** in its INSERT | `manage_gallery.php:20-44` vs `47-70` | MEDIUM | Single unified handler (§5.1) |
| F7 | **Unhandled duplicate-key `PDOException`** on UNIQUE `slug` (`categories`, `videos`, `tags`, `photo_albums`) → `die()` with raw SQL message in dev, generic 500 in prod; transaction not rolled back cleanly | `manage_category.php:34-49`, `manage_video.php:40-107`, `manage_gallery.php:20-44`, `edit_album.php:21-80` | MEDIUM | try/catch + `is_duplicate_key_error()` → user-friendly flash (§5.2) |
| F8 | **Code duplication** — `createSlug()` redefined in 4 admin files; `partials/header.php` runs the identical category query **twice** on every page load | `manage_video.php:8-14`, `manage_category.php:10-16`, `manage_gallery.php:12-18`, `edit_album.php:9-15`; `header.php:2-17` + `18-20` | LOW | Shared `create_slug()`; single query in header (§5.1) |
| F9 | Stale/incorrect comment: "ON DELETE SET NULL" — schema is `ON DELETE CASCADE` via `video_categories` (videos keep *other* categories; no NULLing happens) | `delete_category.php:22-23` | LOW | Fix comment |
| F10 | `$_POST`/`$_GET` accessed without `isset` guards (PHP 8 warnings); `dashboard.php` and management pages pass `?status=` but **never render** the status banner | `login_process.php:5-6`, `manage_video.php:43-49`, `dashboard.php` (no banner), `manage_category.php` (no banner) | LOW | Guards + flash banner rendering (§5.2) |
| F11 | Admin auth guard + includes boilerplate duplicated across 11 files; no shared bootstrap | all `admin/*.php` | LOW | `admin/_bootstrap.php` (§3.2) |
| F12 | `delete_album.php` unlinks media files **before** DB commit — on failure, files are gone but DB rows remain (broken images) | `delete_album.php:20-51` | LOW | Unlink after commit (§3.4) |

### 1.3 Key conclusions

- **`ajax_related.php` is unreferenced dead code.** Verified: `grep -rn "ajax_related"` across the repo returns zero hits; there are no `.js` files and no `fetch()`/`XMLHttpRequest` anywhere. `watch.php:32-47` already renders related videos server-side with a correct `JOIN video_categories`. The `.load-more-btn` CSS class exists but no markup/JS uses it. Recommended: **delete** (D1); the corrected JOIN query is provided below in case a "load more" AJAX feature is later wired in.
- **Deletion is the highest-risk vector.** All three delete endpoints accept any `GET` and perform no CSRF validation, so a single `<img src="https://site/admin/delete_video.php?id=5">` visited by an authenticated admin deletes a row. Combined with F5's unlink vector, an attacker with a stolen/CSRF'd session could also delete arbitrary web-server-writable files via the hidden `existing_thumbnail`/`cover_image` fields.
- **All proposed replacements preserve the public contracts** (`$conn`, `BASE_URL`, `get_thumbnail_url()`) and require **no schema change** — Phase 3 is purely PHP-side; the `migration_log` stays untouched.
- **Upload hardening is layered**: `uploads/.htaccess` (Phase 1) already blocks script execution recursively, so the residual upload risk is polyglot payloads, disk fill, and filename abuse — addressed by strict MIME/extension/size validation and server-generated names.

---

## 2. Endpoint & Template Audit (`ajax_related.php` & `404.php`)

### 2.1 `pages/ajax_related.php` — broken query (F1)

**Current source (full file, 45 lines):**

```php
<?php
// File ini tidak memerlukan header atau footer, hanya logika PHP.
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Ambil parameter dari request
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$video_id = isset($_GET['video_id']) ? (int)$_GET['video_id'] : 0;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = 20; // Jumlah video yang akan dimuat

if (!$category_id || !$video_id) {
    echo json_encode(['success' => false, 'data' => []]);
    exit;
}

// Ambil video terkait dari database
$stmt = $conn->prepare("
    SELECT title, slug, thumbnail_url
    FROM videos
    WHERE category_id = :category_id        // <-- KOLOM INI TIDAK ADA
      AND id != :video_id
      AND publish_at <= NOW()
    ORDER BY publish_at DESC
    LIMIT :limit OFFSET :offset
");
...
```

**Root cause — schema mismatch.** `videos` (per `db_layout.sql:465-475`) has **no `category_id` column**:

```sql
CREATE TABLE `videos` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `embed_code` text NOT NULL,
  `thumbnail_url` varchar(255) NOT NULL,
  `duration` varchar(10) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `publish_at` datetime NOT NULL DEFAULT current_timestamp()
)
```

The video↔category relation is many-to-many via `video_categories` (`video_id`, `category_id`; FKs `fk_vc_video`, `fk_vc_category`). With `PDO::ERRMODE_EXCEPTION`, executing this statement throws `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'videos.category_id'` → unhandled exception → HTTP 500 (or JSON error in dev). Additionally, even if the column existed, the response double-escapes (`htmlspecialchars` inside `json_encode`) and no `Content-Type` charset/`nosniff` is set.

**Frontend reference check (grep evidence):** zero references to `ajax_related` in any PHP/HTML/JS file; `pages/watch.php` renders the first 8 related videos server-side using the correct pattern:

```php
// watch.php:32-47 (working reference implementation)
$related_stmt = $conn->prepare("SELECT v.title, v.slug, v.thumbnail_url, v.duration
    FROM videos v JOIN video_categories vc ON v.id = vc.video_id
    WHERE vc.category_id = ? AND v.id != ? AND v.publish_at <= NOW()
    ORDER BY v.publish_at DESC LIMIT ?");
```

**Decision D1 — fix vs. deprecate** (evidence-based recommendation: **deprecate & delete**). The file has no consumer; deleting it removes a latent 500 without any behavioral change. If a "load more" AJAX feature is planned, the corrected target implementation is:

```php
<?php
// pages/ajax_related.php — corrected query (only if the endpoint is revived)
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$video_id    = isset($_GET['video_id'])    ? (int)$_GET['video_id']    : 0;
$offset      = isset($_GET['offset'])      ? (int)$_GET['offset']      : 0;
$limit       = 20;

if (!$category_id || !$video_id) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'data' => []]);
    exit;
}

$stmt = $conn->prepare("
    SELECT v.title, v.slug, v.thumbnail_url
    FROM videos v
    JOIN video_categories vc ON v.id = vc.video_id
    WHERE vc.category_id = :category_id
      AND v.id != :video_id
      AND v.publish_at <= NOW()
    GROUP BY v.id
    ORDER BY v.publish_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
$stmt->bindValue(':video_id',    $video_id,    PDO::PARAM_INT);
$stmt->bindValue(':limit',       $limit,       PDO::PARAM_INT);
$stmt->bindValue(':offset',      $offset,      PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($videos as &$video) {
    $video['thumbnail_url'] = get_thumbnail_url($video['thumbnail_url']);
    $video['url']           = BASE_URL . '/nonton/' . $video['slug'];
}
unset($video); // lepaskan referensi

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
echo json_encode(['success' => true, 'data' => $videos]);
```

Notes: raw data is JSON-encoded (escaping is the client's job), `GROUP BY v.id` prevents duplicate rows when a video has multiple categories, and `unset($video)` avoids a subtle by-reference bug in the loop.

### 2.2 `pages/404.php` — empty template (F2)

**Current state:** `pages/404.php` is a **0-byte file**. It is required from 5 places, each of which emits `http_response_code(404)` first:

| Caller | Line | Status emission |
|---|---|---|
| `index.php` (router default) | 22 | `http_response_code(404); require 'pages/404.php';` |
| `pages/watch.php` (video not found) | 6 | `http_response_code(404); require '404.php'; exit();` |
| `pages/category.php` (category not found) | 12 | `http_response_code(404); require '404.php'; exit();` |
| `pages/tag.php` (tag not found) | 8 | `http_response_code(404); require '404.php'; exit();` |
| `pages/album.php` (album not found) | 6 | `http_response_code(404); require '404.php'; exit();` |

Every one of these renders **an empty body** (HTTP 404 with zero content) — bad UX, no navigation, and poor SEO signal (no canonical recovery path).

**Target implementation** — a complete, responsive 404 page that reuses the site shell (`partials/header.php` + `partials/footer.php`), sets the required SEO vars *before* requiring the header (the header consumes `$page_title`, `$meta_description`, `$meta_keywords`), and defensively re-emits the 404 status (callers already do, but a direct hit on `/404.php` must also be correct):

```php
<?php
// pages/404.php — Halaman tidak ditemukan
// Defensif: pastikan status HTTP 404 meskipun dipanggil langsung.
http_response_code(404);

$page_title      = 'Halaman Tidak Ditemukan';
$meta_description = 'Halaman yang Anda cari tidak ditemukan atau telah dipindahkan.';
$meta_keywords    = '404, halaman tidak ditemukan, bokep, video';

require 'partials/header.php';
?>

<div class="content-box">
    <div class="page-description">
        <h1>404 — Halaman Tidak Ditemukan</h1>
        <p>Maaf, halaman yang Anda cari tidak ditemukan atau telah dipindahkan.</p>
        <p><a href="<?php echo BASE_URL; ?>/">&larr; Kembali ke Beranda</a></p>
    </div>

    <div class="content-box" style="margin-top:20px;">
        <form action="<?php echo BASE_URL; ?>/cari" method="get" class="search-form">
            <input type="search" name="q" placeholder="Cari video..." required>
            <button type="submit">Cari</button>
        </form>
    </div>
</div>

<?php require 'partials/footer.php'; ?>
```

Notes: the `require 'partials/header.php'` relative path resolves to `pages/partials/header.php` (PHP falls back to the calling script's directory), consistent with every other `pages/*.php` file. The template uses existing CSS classes (`.container`, `.content-box`, `.page-description`, `.search-form`) so no stylesheet change is needed. If desired, a link to `<?php echo BASE_URL; ?>/gambar-bokep` can be added for recovery options.

---

## 3. Admin Security & CSRF Architecture Plan

### 3.1 CSRF mechanism — new `includes/security.php` (zero-dependency)

Design: a **per-session token** stored in `$_SESSION['csrf_token']`, compared with `hash_equals()` (timing-safe). A single session token is sufficient for a small admin area (tokens are not secret per-form; the session is). Helpers:

```php
<?php
/**
 * includes/security.php — helper keamanan ringan (pure PHP 8, zero-dependency).
 * Dipakai oleh area admin; boleh juga dipakai halaman publik.
 */

/**
 * Mulai sesi dengan parameter cookie yang diperkeras.
 * Panggil SEKALI di awal request (bootstrap admin / login / logout).
 */
function secure_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Mengambil (atau membuat) token CSRF untuk sesi saat ini.
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan hidden input CSRF siap-pakai di dalam form.
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

/**
 * Verifikasi token CSRF secara timing-safe (hash_equals).
 */
function csrf_verify(?string $token): bool {
    return is_string($token) && $token !== ''
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verifikasi CSRF pada request POST; hentikan eksekusi jika gagal.
 */
function csrf_require(): void {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        exit('Sesi tidak valid. Muat ulang halaman dan coba lagi.');
    }
}
```

**API mapping (as requested):** `csrf_token()` (get-or-create) and `csrf_verify()` (timing-safe check) are the two core primitives; `csrf_field()` and `csrf_require()` are ergonomic wrappers, and `secure_session_start()` carries the session-hardening portion. All are plain PHP 8 stdlib — no Composer.

### 3.2 Session hardening & shared admin bootstrap (F4, F11)

**Current `admin/login_process.php` (full source):**

```php
<?php
session_start();
require '../includes/db.php';

$username = $_POST['username'];
$password = $_POST['password'];

$stmt = $conn->prepare("SELECT id, password FROM admins WHERE username = ?");
$stmt->execute([$username]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin && password_verify($password, $admin['password'])) {
    $_SESSION['admin_id'] = $admin['id'];
    header("Location: dashboard.php");
    exit();
}
header("Location: login.php?error=1");
```

**Vulnerability mapping:**

| Issue | Evidence | Risk |
|---|---|---|
| **Session fixation** — session ID is not regenerated after successful authentication | `login_process.php:12-16` | Attacker who plants a known session ID before login inherits the admin session |
| Cookie flags unset — no `httponly`, no `samesite`, `secure` left to server default | `session_start()` at line 2 | Cookie theft via any XSS; CSRF via cross-site cookie sending (mitigated by CSRF tokens below) |
| No `REQUEST_METHOD` check; `$_POST` read unguarded (PHP 8 "undefined array key" warnings on direct GET) | lines 5-6 | Log noise / dev error disclosure; trivial GET abuse |
| No login CSRF token | `login.php:6-9` | Login CSRF (attacker logs victim into attacker's account) — lower severity but cheap to fix |
| No rate limiting / attempt throttling | n/a | Brute-force on `admins` (mitigated only by bcrypt cost) — noted as follow-up, out of core scope |

**Target `admin/login_process.php`:**

```php
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();

// Hanya terima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

// (Opsional, disarankan) cek CSRF login
// if (!csrf_verify($_POST['csrf_token'] ?? null)) { header('Location: login.php?error=1'); exit(); }

$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');

$stmt = $conn->prepare("SELECT id, password FROM admins WHERE username = ?");
$stmt->execute([$username]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin && password_verify($password, $admin['password'])) {
    // ANTI SESSION FIXATION: buang ID sesi lama, buat ID baru
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $admin['id'];
    header("Location: dashboard.php");
    exit();
}
header("Location: login.php?error=1");
```

`session_regenerate_id(true)` is placed **after** credential verification and **before** writing `admin_id`, so the regenerated session never carries the attacker-controlled ID. `login.php` gains `<?php echo csrf_field(); ?>` inside its form (with `secure_session_start()` at the top) if the optional login-CSRF line is enabled.

**Shared admin bootstrap — new `admin/_bootstrap.php`** (removes the 11 duplicated guard blocks, F11):

```php
<?php
// admin/_bootstrap.php — bootstrap bersama untuk halaman admin yang WAJIB login.
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}
```

Every guarded admin page (`dashboard.php`, `manage_video.php`, `manage_category.php`, `manage_gallery.php`, `edit_album.php`, `delete_video.php`, `delete_category.php`, `delete_album.php`) replaces its current header:

```php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit(); }
require '../includes/config.php';
require '../includes/db.php';
require '../includes/functions.php';
```

with one line: `require __DIR__ . '/_bootstrap.php';`.

**Target `admin/logout.php`** (state-changing GET → POST + CSRF, cookie cleanup):

```php
<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
header('Location: login.php');
exit();
```

The dashboard's `Logout` link becomes a small POST form using `csrf_field()`.

### 3.3 GET-to-POST delete trigger map

| Trigger | Current markup (file:line) | Target |
|---|---|---|
| Delete video | `dashboard.php:171` — `<a href="delete_video.php?id=…" onclick="return confirm(...)">Hapus</a>` | Inline POST form with hidden `id` + `csrf_field()` |
| Delete category | `manage_category.php:101` — `<a href="delete_category.php?id=…" onclick="return confirm(...)">Hapus</a>` | Inline POST form with hidden `id` + `csrf_field()` |
| Delete album | `manage_gallery.php:185` — `<a href="delete_album.php?id=…" onclick="return confirm(...)">Hapus</a>` | Inline POST form with hidden `id` + `csrf_field()` |
| Delete photo | `edit_album.php:145-148` — **already a POST form** (`name="delete_photo"`), but **no CSRF token** | Add `csrf_field()` to the form |
| Logout | `dashboard.php:97` — `<a href="logout.php">Logout</a>` (GET) | POST form + `csrf_field()` |

**Inline form pattern** (replaces each delete `<a>`; keeps the `confirm()` UX):

```html
<form method="post" action="delete_video.php" style="display:inline;"
      onsubmit="return confirm('Anda yakin?');">
    <input type="hidden" name="id" value="<?php echo $v['id']; ?>">
    <?php echo csrf_field(); ?>
    <button type="submit" style="color:red; background:none; border:none; cursor:pointer; text-decoration:underline;">Hapus</button>
</form>
```

### 3.4 Refactored `admin/delete_*.php` scripts

All three follow the same skeleton: **POST-only + CSRF + integer ID**, then the existing DB logic. Cascade audit per endpoint below.

**`delete_video.php` (target):**

```php
<?php
require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    header('Location: dashboard.php?status=error');
    exit();
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { header('Location: dashboard.php'); exit(); }

try {
    $stmt = $conn->prepare("DELETE FROM videos WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: dashboard.php?status=deleted");
} catch (PDOException $e) {
    header("Location: dashboard.php?status=error");
}
exit();
```

- **Cascade audit (safe):** `DELETE FROM videos` triggers `fk_vc_video` (→ `video_categories`) and `fk_vt_video` (→ `video_tags`), both `ON DELETE CASCADE`. No orphan join rows. **Orphan file note:** the thumbnail file on disk is left behind; recommended cleanup (optional, out of core scope) is to fetch `thumbnail_url` before deleting and call the safe `delete_uploaded_file()` (§4) after the DELETE succeeds.

**`delete_category.php` (target):**

```php
<?php
require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    header('Location: manage_category.php?status=error');
    exit();
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { header('Location: manage_category.php'); exit(); }

try {
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: manage_category.php?status=deleted");
} catch (PDOException $e) {
    header("Location: manage_category.php?status=error");
}
exit();
```

- **Cascade audit (safe) + F9 comment fix:** `fk_vc_category` cascades the `video_categories` join rows; videos themselves are **never** deleted and keep their other categories. The current comment "Video yang menggunakan kategori ini akan memiliki category_id = NULL / aturan ON DELETE SET NULL" is **wrong** — replace with: `// video_categories dihapus otomatis (fk_vc_category CASCADE); video tidak ikut terhapus`.

**`delete_album.php` (target)** — same POST+CSRF guard, plus **F12 fix** (unlink files *after* commit):

```php
<?php
require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    header('Location: manage_gallery.php?status=error');
    exit();
}

$album_id = (int)($_POST['id'] ?? 0);
if ($album_id <= 0) { header('Location: manage_gallery.php'); exit(); }

try {
    $conn->beginTransaction();

    $photos_stmt = $conn->prepare("SELECT image_url FROM photos WHERE album_id = ?");
    $photos_stmt->execute([$album_id]);
    $photos_to_delete = $photos_stmt->fetchAll(PDO::FETCH_COLUMN);

    $album_stmt = $conn->prepare("SELECT cover_image_url FROM photo_albums WHERE id = ?");
    $album_stmt->execute([$album_id]);
    $album_cover = $album_stmt->fetchColumn();

    // Hapus data; fk_photos_album CASCADE mencakup baris photos (explicit DELETE tetap aman)
    $conn->prepare("DELETE FROM photos WHERE album_id = ?")->execute([$album_id]);
    $conn->prepare("DELETE FROM photo_albums WHERE id = ?")->execute([$album_id]);

    $conn->commit();

    // F12: hapus FILE HANYA setelah commit sukses (jangan hapus dulu sebelum DB)
    foreach ($photos_to_delete as $image_path) {
        delete_uploaded_file($image_path);
    }
    delete_uploaded_file($album_cover);

    header("Location: manage_gallery.php?status=deleted");
} catch (PDOException $e) {
    $conn->rollBack();
    header("Location: manage_gallery.php?status=error");
}
exit();
```

---

## 4. Upload Hardening & File Validation Strategy

### 4.1 Current upload sites and defects (F5)

| Site | Field(s) | Current code | Defects |
|---|---|---|---|
| `manage_video.php:52-63` | `thumbnail_file` (single) | `uniqid() . '-' . basename($_FILES["thumbnail_file"]["name"])`, `move_uploaded_file` into `../uploads/videos/` | No MIME check (only `error === UPLOAD_ERR_OK`), no extension whitelist, no size limit, original filename retained, `uniqid()` predictable |
| `manage_gallery.php:27-35` (×2, duplicate blocks) | `cover_image` (single) | same pattern into `../uploads/gallery/` | same |
| `edit_album.php:34-44` | `cover_image` (single) | same + unlink of old cover based on hidden `$_POST` value | same |
| `edit_album.php:51-64` | `photos[]` (multi) | loop over `$_FILES['photos']['name']`, same pattern | same, per-file |
| — | `existing_thumbnail` (hidden) / old cover path | `manage_video.php:53-55`, `edit_album.php:35-37`: `if ($thumbnail_path && strpos($thumbnail_path, 'http') !== 0 && file_exists("../" . $thumbnail_path)) unlink(...)` | **Path-traversal deletion**: a crafted hidden field (`../../<any-writable-file>`) makes the server `unlink()` an arbitrary file the web user can delete — admin-only today, but a serious defense-in-depth hole |

**Residual risk assessment:** `uploads/.htaccess` (Phase 1) blocks script execution recursively (multi-suffix regex, `RemoveHandler`/`RemoveType`, `php_flag engine off`), so direct RCE via uploaded PHP is already mitigated. The remaining exposure: (a) non-image payloads stored & served (polyglot/abuse), (b) disk exhaustion (unbounded size), (c) filename weirdness (spaces, unicode, double extensions) in stored paths, (d) the unlink vector above.

### 4.2 Target: reusable `validate_and_upload_image()` in `includes/functions.php`

```php
/**
 * Validasi + simpan file gambar secara aman.
 *
 * @param array  $file            Entri $_FILES[...] (bisa [] jika field tidak diisi).
 * @param string $target_subdir   Subdirektori relatif, mis. 'uploads/gallery' (tanpa trailing slash).
 * @param int    $max_bytes       Batas ukuran (default 5 MB).
 * @return array{success:bool, path?:string, error?:string}
 */
function validate_and_upload_image(array $file, string $target_subdir, int $max_bytes = 5242880): array {
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'Tidak ada file yang diunggah.'];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Gagal mengunggah file (kode error ' . (int)$file['error'] . ').'];
    }
    if ((int)$file['size'] > $max_bytes) {
        return ['success' => false, 'error' => 'Ukuran file maksimal ' . (int)round($max_bytes / 1048576) . ' MB.'];
    }

    // 1) Validasi MIME berdasarkan ISI file (bukan ekstensi dari user).
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        return ['success' => false, 'error' => 'Tipe file tidak diizinkan. Hanya JPG, PNG, atau WEBP.'];
    }
    $ext = $allowed[$mime];

    // 2) Opsional: pastikan benar-benar gambar yang dapat diproses.
    if (function_exists('getimagesize')) {
        $img = @getimagesize($file['tmp_name']);
        if ($img === false) {
            return ['success' => false, 'error' => 'File bukan gambar yang valid.'];
        }
    }

    // 3) Nama file acak aman; ekstensi diambil dari MIME terdeteksi, BUKAN dari nama asli.
    $target_dir = __DIR__ . '/../' . ltrim($target_subdir, '/');
    if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
    $new_name    = bin2hex(random_bytes(16)) . '.' . $ext;
    $target_path = rtrim($target_subdir, '/') . '/' . $new_name;

    if (!move_uploaded_file($file['tmp_name'], $target_dir . '/' . $new_name)) {
        return ['success' => false, 'error' => 'Gagal menyimpan file di server.'];
    }

    return ['success' => true, 'path' => $target_path];
}

/**
 * Hapus file media dengan aman — hanya menerima path relatif di dalam uploads/.
 */
function delete_uploaded_file(?string $path): void {
    if (!$path || strpos($path, 'http') === 0) { return; }
    $clean = ltrim($path, '/');
    if (strpos($clean, 'uploads/') !== 0) { return; } // cegah path traversal
    $abs = __DIR__ . '/../' . $clean;
    if (is_file($abs)) { unlink($abs); }
}
```

**Design decisions:**
- **MIME from content** (`finfo_file`), never from `$_FILES['name']` — kills double-extension / null-byte / fake-extension tricks.
- **Extension derived from the detected MIME** (`jpg|jpeg|png|webp`) — stored filenames can only ever end in a whitelisted image extension.
- **`bin2hex(random_bytes(16))`** — unpredictable, collision-resistant, ASCII-only (no spaces/unicode), no original-name leakage.
- **5 MB default limit**; configurable per call.
- **Graceful Indonesian error strings** — returned as structured array; callers flash them to the UI instead of dying.
- **`delete_uploaded_file()`** centralizes safe unlink: only relative paths rooted at `uploads/` are ever deleted — closing the F5 hidden-field unlink vector (this also requires dropping the client-supplied `existing_thumbnail`/`cover_image` hidden fields in favor of reading the current path from the DB, or validating the prefix; both are in the manifest).

**Caller refactor pattern** (used in `manage_video.php`, `manage_gallery.php`, `edit_album.php`):

```php
// Sebelumnya: blok move_uploaded_file tanpa validasi
$thumbnail_path = $_POST['existing_thumbnail'] ?? ''; // ← ganti: ambil dari DB saat mode edit
if (isset($_FILES['thumbnail_file']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
    $upload = validate_and_upload_image($_FILES['thumbnail_file'], 'uploads/videos');
    if ($upload['success']) {
        delete_uploaded_file($thumbnail_path); // hapus file lama yang aman
        $thumbnail_path = $upload['path'];
    } else {
        $upload_error = $upload['error'];     // tampilkan ke admin via flash
    }
}
```

---

## 5. Code Deduplication & Slug Collision Exception Mapping

### 5.1 Duplicate code blocks (F6, F8)

**(a) `createSlug()` defined 4×** — `manage_video.php:8-14`, `manage_category.php:10-16`, `manage_gallery.php:12-18`, `edit_album.php:9-15` (identical logic; fallback prefixes differ: `n-a-` / `kategori-` / `album-`). Target: single shared helper in `includes/functions.php`:

```php
/**
 * Membuat slug URL yang aman dari teks bebas.
 * @param string $text            Teks sumber (biasanya judul/nama).
 * @param string $fallback_prefix Awalan saat slug kosong, mis. 'album', 'kategori'.
 */
function create_slug(string $text, string $fallback_prefix = 'item'): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    if ($text === '') {
        return $fallback_prefix . '-' . time();
    }
    return $text;
}
```

Each admin page replaces its local function definition with `create_slug($title, 'album')` / `create_slug($name, 'kategori')` / `create_slug($title)` (video). (Do **not** make the fallback time-only — `time()` collisions within the same second are still possible; the UNIQUE-key catch in §5.2 is the real safety net.)

**(b) `pages/partials/header.php` runs the identical category query twice** on every page render — lines 2-17 and lines 18-20 both execute `SELECT slug, name FROM categories ORDER BY CASE name ...`. The first result is immediately overwritten. Target: keep exactly one block (lines 2-17) and delete lines 18-20.

**(c) `manage_gallery.php` duplicate `add_album` handler** — lines 20-44 and 47-70 are two near-identical `if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_album']))` blocks. The first executes, `header()` + `exit()`s, so the second is **unreachable dead code**. Critical difference — the second block's INSERT **drops `meta_description`**:

```php
// Block 1 (lines 37-39): INSERT dengan meta_description
INSERT INTO photo_albums (title, slug, cover_image_url, meta_description, publish_at) VALUES (?, ?, ?, ?, ?)

// Block 2 (lines 63-65): INSERT TANPA meta_description  ← kolom dihilangkan
INSERT INTO photo_albums (title, slug, cover_image_url, publish_at) VALUES (?, ?, ?, ?)
```

The form (`manage_gallery.php:142-150`) **does** submit `meta_description`, so if block 1 were ever removed while block 2 survived, album meta descriptions would silently be lost (inserted as `DEFAULT NULL`). Target — single unified handler (also wired to §4 upload validator and §5.2 slug handling):

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_album'])) {
    $title           = trim($_POST['title'] ?? '');
    $slug            = create_slug($title, 'album');
    $meta_description = trim($_POST['meta_description'] ?? '');
    $publish_at      = !empty($_POST['publish_at']) ? $_POST['publish_at'] . ':00' : date('Y-m-d H:i:s');

    $cover_image_path = '';
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $upload = validate_and_upload_image($_FILES['cover_image'], 'uploads/gallery');
        if ($upload['success']) {
            $cover_image_path = $upload['path'];
        } else {
            $flash_error = $upload['error'];
        }
    }

    if ($cover_image_path === '') {
        // Sampul wajib — jangan simpan album tanpa cover
        header("Location: manage_gallery.php?status=" . urlencode($flash_error ?? 'no-cover'));
        exit();
    }

    try {
        $stmt = $conn->prepare("INSERT INTO photo_albums (title, slug, cover_image_url, meta_description, publish_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $slug, $cover_image_path, $meta_description, $publish_at]);
        header("Location: manage_gallery.php?status=added");
    } catch (PDOException $e) {
        delete_uploaded_file($cover_image_path); // bersihkan file yang gagal tersimpan
        $status = is_duplicate_key_error($e) ? 'duplicate' : 'error';
        header("Location: manage_gallery.php?status=$status");
    }
    exit();
}
```

### 5.2 Slug collision & integrity exception mapping (F7, F10)

**Schema context (Phase 2):** UNIQUE `slug` on `categories` (`db_layout.sql:836`), `photo_albums` (`:851`), `tags` (`:859`), `videos` (`:866`). MariaDB raises duplicate-entry `SQLSTATE 23000` / driver error **1062** on INSERT/UPDATE violating any of these. Current handlers:

- `manage_category.php:34-49` — no try/catch at all; on duplicate slug: dev `display_errors` shows a PDO exception page, prod shows generic 500.
- `manage_video.php:40-107` — wraps everything in try/catch but the catch is `catch (Exception $e) { $conn->rollBack(); die("Error: " . $e->getMessage()); }` (line 106) — **leaks SQL internals** (dev) and dumps raw messages; the tags INSERT (`:96`) can also hit UNIQUE `tags.slug` when two tags slugify identically (e.g. "Cewek" vs "cewek!").
- `manage_gallery.php` / `edit_album.php` — no catch; duplicate album slug → 500.

**Target helper** (in `includes/functions.php`):

```php
/**
 * Deteksi error duplicate-entry MariaDB/MySQL (SQLSTATE 23000, kode 1062).
 */
function is_duplicate_key_error(PDOException $e): bool {
    return $e->getCode() === '23000'
        || (is_array($e->errorInfo) && (int)($e->errorInfo[1] ?? 0) === 1062);
}
```

**Target `manage_category.php` POST handler:**

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $slug = create_slug($name, 'kategori');

    try {
        if ($id) {
            $stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $id]);
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
        }
        header("Location: manage_category.php?status=success");
    } catch (PDOException $e) {
        $status = is_duplicate_key_error($e) ? 'duplicate' : 'error';
        header("Location: manage_category.php?status=$status");
    }
    exit();
}
```

**Flash banner rendering** (add to `manage_category.php`, `manage_gallery.php`, `edit_album.php`, `dashboard.php` — none currently render their `?status=` params, F10):

```php
<?php
$flash = $_GET['status'] ?? '';
if ($flash === 'deleted')     : ?><p style="color:green;">Data berhasil dihapus.</p><?php
elseif ($flash === 'success') : ?><p style="color:green;">Data berhasil disimpan.</p><?php
elseif ($flash === 'duplicate'): ?><p style="color:red;">Slug sudah digunakan. Gunakan nama yang berbeda.</p><?php
elseif ($flash === 'error')   : ?><p style="color:red;">Terjadi kesalahan. Silakan coba lagi.</p><?php
endif; ?>
```

**Target `manage_video.php` catch block** (replace the `die()`):

```php
} catch (PDOException $e) {
    $conn->rollBack();
    if (isset($new_thumbnail_path) && $new_thumbnail_path) {
        delete_uploaded_file($new_thumbnail_path); // jangan tinggalkan file yatim
    }
    $status = is_duplicate_key_error($e) ? 'duplicate' : 'error';
    header("Location: dashboard.php?status=$status");
    exit();
}
```

Apply the same pattern to `edit_album.php` (album info UPDATE + photo INSERT are inside one POST handler — wrap them, or at minimum the album-slug UPDATE) and to the `tags` INSERT in `manage_video.php` (catch 1062 → treat the tag as already existing and re-select its id, or surface a flash).

---

## 6. File Modification Manifest (Files to Create, Modify, or Delete)

> Read-only audit: **no file was touched**. This manifest is the Phase 3 execution plan.

### Files to CREATE

| File | Purpose | Draft ref |
|---|---|---|
| `includes/security.php` | `secure_session_start()`, `csrf_token()`, `csrf_field()`, `csrf_verify()`, `csrf_require()` | §3.1 |
| `admin/_bootstrap.php` | Shared session-hardening + auth guard + includes for guarded admin pages | §3.2 |

### Files to MODIFY

| File | Changes | Draft ref |
|---|---|---|
| `pages/404.php` | Full 404 template (SEO vars + header/footer + search recovery) | §2.2 |
| `pages/ajax_related.php` | **If D1=delete → delete instead; if D1=fix →** corrected JOIN query + JSON hygiene | §2.1 |
| `admin/login_process.php` | `secure_session_start()`, POST-only, `?? ''` guards, `session_regenerate_id(true)` before `$_SESSION['admin_id']`, optional login CSRF | §3.2 |
| `admin/login.php` | `secure_session_start()` + `csrf_field()` in form (if login CSRF enabled) | §3.2 |
| `admin/logout.php` | POST + CSRF, session cookie cleanup | §3.2 |
| `admin/delete_video.php` | POST-only + CSRF + `(int)` ID; optional thumbnail file cleanup | §3.4 |
| `admin/delete_category.php` | POST-only + CSRF + `(int)` ID; **fix stale SET NULL comment** (F9) | §3.4 |
| `admin/delete_album.php` | POST-only + CSRF + `(int)` ID; **unlink files after commit** (F12); use `delete_uploaded_file()` | §3.4 |
| `admin/dashboard.php` | Replace header boilerplate with `_bootstrap.php`; delete link → POST form + `csrf_field()`; logout link → POST form; render `?status=` flash banner | §3.2-3.4, §5.2 |
| `admin/manage_video.php` | `_bootstrap.php`; `create_slug()` shared; upload via `validate_and_upload_image('uploads/videos')`; DB-read current thumbnail instead of hidden field + `delete_uploaded_file()`; slug-collision try/catch (video + tags) replacing `die()` | §4, §5 |
| `admin/manage_category.php` | `_bootstrap.php`; `create_slug()`; POST try/catch w/ duplicate-slug flash; delete link → POST form + CSRF; flash banner | §3.4, §5 |
| `admin/manage_gallery.php` | `_bootstrap.php`; **remove duplicate `add_album` block, keep single handler incl. `meta_description`**; upload validator; slug try/catch; delete link → POST form + CSRF; flash banner | §5.1, §5.2 |
| `admin/edit_album.php` | `_bootstrap.php`; `create_slug()`; upload validator for cover + `photos[]`; `delete_uploaded_file()`; CSRF on all 3 forms (incl. existing `delete_photo` POST); slug try/catch; flash banner | §3.3-3.4, §4, §5 |
| `includes/functions.php` | Add `create_slug()`, `validate_and_upload_image()`, `delete_uploaded_file()`, `is_duplicate_key_error()` | §4.2, §5 |
| `pages/partials/header.php` | Remove the duplicate category query (lines 18-20) | §5.1 |

### Files to DELETE

| File | Reason | Draft ref |
|---|---|---|
| `pages/ajax_related.php` | **Recommended (D1):** unreferenced dead code with a broken query; related videos are served by `watch.php` | §2.1 |

### Related Phase-3 item (out of this audit's core scope, listed for completeness)

`pages/search.php` currently uses `title LIKE :q` with `%…%` wildcards (`search.php:18,23`) — the FULLTEXT index `ft_videos_title_meta` (`db_layout.sql:868`) is therefore unused. AGENTS.md's Phase-3 milestone also lists switching to `MATCH ... AGAINST` (BOOLEAN MODE with a `LIKE` fallback for short/empty queries). No code was changed; recommended as an optional 4th workstream during execution.

---

## 7. Implementation Safety & Regression Checklist

### 7.1 Constraints honored (do not regress)

- **Zero external dependencies** — all drafts are pure PHP 8 stdlib (`finfo`, `random_bytes`, `hash_equals` are core/bundled). No Composer, no build step.
- **Public contracts preserved** — `$conn`, `BASE_URL`, `get_thumbnail_url()` unchanged; all 14 `$conn` / 12 `BASE_URL` consumers keep working.
- **No schema change** — `migration_log` untouched; `db_layout.sql` unchanged; all UNIQUE/FK/CASCADE behavior from Phase 2 is relied upon, not altered.
- **`uploads/.htaccess` untouched** — script-execution protection stays as-is (Phase 1).
- **`.env` / secrets untouched** — never committed; credentials remain env-driven only.
- **UI copy stays Indonesian** — all new user-facing strings above are Indonesian.

### 7.2 Pre-commit checks

1. `php -l` on every modified file (`pages/404.php`, `admin/*.php`, `includes/functions.php`, `includes/security.php`, `pages/partials/header.php`, `pages/ajax_related.php` if kept).
2. `grep -rn "delete_.*\.php?id=" admin/` → must return **no hits** (all deletes migrated to POST forms).
3. `grep -rn "session_start();" admin/` → only `includes/security.php` (`secure_session_start`) and legacy-free files should remain; verify no double `session_start()` warnings.
4. `grep -rn "createSlug" admin/ pages/` → only the shared `create_slug` in `includes/functions.php` should exist.
5. `grep -rn "die(\|var_dump(\|print_r(" admin/ includes/ pages/` → no debug remnants.

### 7.3 Manual regression matrix (execute after refactor)

| # | Test | Expected |
|---|---|---|
| 1 | Admin login (wrong + right password) | Fail → `login.php?error=1`; success → `dashboard.php`, **new session ID** (verify via session cookie change, fixation gone) |
| 2 | Direct `GET /admin/delete_video.php?id=1` | Redirect to listing with `status=error`; **row not deleted** |
| 3 | Delete video via POST form without/with wrong CSRF | Rejected; row intact |
| 4 | Delete video/category/album with valid CSRF | Row + join rows cascade-deleted; album media files removed only after commit; redirect with `status=deleted` banner |
| 5 | Delete category → verify `video_categories` rows gone, videos intact with remaining categories | Cascade works; comment accurate |
| 6 | Category add with duplicate slug (e.g. existing "Bokep Indo") | Friendly `duplicate` flash, no 500, no `die()` |
| 7 | Video add/edit with duplicate slug; tags that slugify to an existing tag | Friendly flash / tag reused; transaction rolled back; no orphan thumbnail |
| 8 | Upload thumbnail/cover/photos: valid JPG/PNG/WEBP ≤5MB | Stored under `uploads/videos|gallery/` with random name + whitelisted extension |
| 9 | Upload: PHP file renamed `.jpg`, oversized file, non-image | Rejected with Indonesian error message; nothing stored |
| 10 | Crafted `existing_thumbnail=../../.env` POST on manage_video | No file deleted (safe-path guard) |
| 11 | Add album → `meta_description` present in DB (regression for F6) | Column populated |
| 12 | Visit `/nonexistent`, `/nonton/unknown`, `/kategori/unknown`, `/album/unknown`, `/tag/unknown` | HTTP 404 + styled 404 page with nav/footer |
| 13 | `/watch` page related videos, search, category/tag/album pages, sitemap, robots | Unchanged behavior (regression) |
| 14 | Two consecutive page loads | Header category query runs **once** per page (F8b) |
| 15 | Logout via POST form; stale GET `/admin/logout.php` | Session destroyed; GET does not destroy session |
| 16 | Browser back/refresh after deletes | No duplicate submits (POST + PRG redirect pattern maintained) |

### 7.4 Rollback notes

Phase 3 touches only PHP files; rollback = `git checkout` of the modified paths. The only destructive-capable code paths are the delete endpoints (media file deletion) — the POST/CSRF gate plus the after-commit file ordering reduce blast radius, and `uploads/` media contents are gitignored (no VCS recovery for files, only for code).
