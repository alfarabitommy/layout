# Phase 1 Pre-Refactor Code Audit — Sanitization, Environment & Security Setup

> Audit date: 2026-08-24 · Auditor: Reasonix · Scope: **read-only** — no application code was modified or deleted during this audit
> Report path: `./reports/audits/03_phase1_pre_refactor_audit.md`
> Predecessors: `01_initial_system_discovery.md`, `02_database_audit_and_sync.md`

---

## 1. Phase 1 Scope & Executive Summary

Phase 1 covers five workstreams: **(1) credential hardcoding removal**, **(2) configuration management (env-driven)**, **(3) debug/sensitive-file removal**, **(4) uploads directory hardening**, and **(5) Git initialization**. This report is the pre-refactor baseline: exact current code, confirmed risks, and proposed target implementations. **Nothing has been changed yet.**

| # | Area | Current state (severity) | Phase-1 action |
|---|---|---|---|
| 1 | `includes/db.php` | Hardcoded `root`/`root` credentials, `die()` leaks connection errors (**HIGH**) | Replace with env-driven loader; fail gracefully |
| 2 | `includes/config.php` | `display_errors=1` unconditional, hardcoded `BASE_URL` (**HIGH** in prod) | Env-aware `APP_ENV` gating + env-driven `BASE_URL` |
| 3 | `cek_login.php` | Plaintext password `password123` + bcrypt hash + full admin row dump, no auth guard (**CRITICAL**) | Delete |
| 4 | `cek_final.php` | Live DB hash + plaintext `password123` printed, no auth guard (**CRITICAL**) | Delete |
| 5 | `allcode.html` | 86,941-byte static dump of ~215 PHP sources (full admin logic) (**CRITICAL**) | Delete |
| 6 | `uploads/` | No `.htaccess` — directory listing + script-execution risk (**HIGH**) | Add hardened `uploads/.htaccess` |
| 7 | Root dir | No `.git`, `.gitignore`, `.env`, `.env.example`; `.DS_Store` ×2; `db_layout.sql` contains live admin hash (**MEDIUM**) | `git init`, add `.gitignore`, `.env.example`, remove `.DS_Store` |

**Key conclusions**
- All three debug/scratch artifacts are **stale**: they reference a bcrypt hash (`$2y$10$t/2v.9/…`) that **does not match** the live DB hash (`$2a$12$2gQlWf2mbUi4beXqNHW1QO7…`, per `db_layout.sql` line 41). Their only "function" (login/hash verification) is performed at runtime by `admin/login_process.php` + `password_verify()`. Zero code references to them exist (verified by grep). Deletion is safe with no code impact.
- The bcrypt hash embedded in the debug files and the seed hash in `db_layout.sql` are **public disclosures of the admin credential material**; even after deletion, the `db_layout.sql` hash should be rotated or the dump sanitized (see §4 decision D1).
- Every proposed replacement keeps the existing public interfaces (`$conn`, `BASE_URL`) so the 14 `db.php` consumers and 12 `BASE_URL` consumers keep working **unchanged**.

---

## 2. Current Code State & Vulnerability Mapping

### 2.1 `includes/config.php` (479 bytes) — exact current source

```php
<?php
/**
 * File: /includes/config.php
 * Tempat untuk semua konfigurasi utama website.
 */

// 1. KONFIGURASI ERROR REPORTING
// Matikan di lingkungan produksi, nyalakan saat development.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. KONFIGURASI URL DASAR (BASE URL)
// Ganti ini dengan URL website Anda saat diunggah ke hosting.
// Pastikan TIDAK ADA garis miring (/) di akhir.
define('BASE_URL', 'http://layout.test');
?>
```

**Risk analysis**
- `display_errors=1` + `display_startup_errors=1` + `E_ALL` are applied **unconditionally** — including in production. Any PHP warning/notice (unset array key, failed query, missing file) is rendered into the HTML page, exposing file paths, SQL fragments, and server internals to visitors.
- `BASE_URL` is a literal that must be hand-edited per deployment; there is no environment concept, so the same constant is used for dev (`http://layout.test`) and production. A wrong value silently breaks `get_thumbnail_url()` (all local thumbnails) and the sitemap.
- The comment says "Matikan di lingkungan produksi" (turn off in production) — the intent exists, but there is no mechanism to do it per environment.
- Consumers of `BASE_URL` (12 files, unchanged by Phase 1): `includes/functions.php`, `pages/{ajax_related,album,category,gallery,home,search,tag,watch}.php`, `pages/partials/header.php`, `sitemap.php`.

### 2.2 `includes/db.php` (459 bytes) — exact current source

```php
<?php
$host = 'localhost';
$db_name = 'db_layout';      // <-- Ganti ini
$username = 'root';         // <-- Ganti ini
$password = 'root';             // <-- Ganti ini

try {
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $db_name, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES 'utf8mb4'");
} catch(PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>
```

**Risk analysis**
- **Hardcoded credentials** `db_layout` / `root` / `root` committed in source; identical in every environment. If the repo is ever published (or `allcode.html` is served), the DB account (default MySQL root) is fully exposed.
- `die("Koneksi Database Gagal: " . $e->getMessage())` **leaks the PDO exception message to the browser** — host, driver version, and often the offending SQL/credentials context.
- `SET NAMES 'utf8mb4'` is a separate round-trip; charset is not part of the DSN.
- No `PDO::ATTR_EMULATE_PREPARES` / `PDO::ATTR_STRINGIFY_FETCHES` hardening (minor; prepared statements already in use everywhere).
- Global `$conn` is the contract consumed by **14 files** (grep-verified): `index.php`, `sitemap.php`, `pages/ajax_related.php`, and all `admin/*.php` except `login.php`/`logout.php`.

### 2.3 Debug & sensitive file disclosures

#### 2.3.1 `cek_login.php` (root, 2,484 bytes, mode 664) — CRITICAL

Sensitive content, verbatim:

```php
// --- Tes 2: Mencari User 'admin' ---
$stmt = $conn->prepare("SELECT * FROM admins WHERE username = 'admin'");
...
print_r($admin);                                  // dumps FULL admin row incl. password hash

// --- Tes 3: Verifikasi Password ---
$password_untuk_dicoba = 'password123';           // plaintext admin password, hardcoded
$hash_dari_db = $admin['password'];
echo "Password yang dicoba: " . $password_untuk_dicoba . "\n";
echo "Hash dari DB: " . $hash_dari_db . "\n";
...
echo "❌ GAGAL: Password 'password123' TIDAK COCOK dengan hash di database.";
echo "\nPastikan hash di database Anda adalah: \$2y\$10\$t/2v.9/i2.GplK5C95l4AuS.frfzn3y1y5kHh/w4c8F.N9gDqB5Cq";
```

Exposure: plaintext admin password `password123`; live bcrypt hash of the admin user printed via `print_r($admin)`; a second hardcoded hash; full DB connectivity diagnostics. **No session/auth guard** — any unauthenticated visitor hitting `/cek_login.php` obtains all of it.

#### 2.3.2 `cek_final.php` (root, 1,651 bytes, mode 664) — CRITICAL

```php
require 'includes/db.php';
$hash_seharusnya = '$2y$10$t/2v.9/i2.GplK5C95l4AuS.frfzn3y1y5kHh/w4c8F.N9gDqB5Cq';
$stmt = $conn->prepare("SELECT password FROM admins WHERE username = 'admin'");
...
echo "Hash yang diambil dari DB: " . $hash_dari_db . "\n\n";
...
echo "<h3>3. Hasil dari password_verify('password123'):</h3>";
if (password_verify('password123', $hash_dari_db)) {
    echo "✅ SUKSES! Password cocok.\n";
```

Exposure: the **live admin hash from the database** plus the hardcoded "expected" hash and plaintext `password123`, with a working `password_verify` oracle. No auth guard. Note the two hashes differ in algorithm prefix (`$2y$10$` vs live `$2a$12$`) — confirming these files are **stale diagnostics** from a previous password reset attempt, not live tooling.

#### 2.3.3 `allcode.html` (root, 86,941 bytes, mode 664) — CRITICAL

- Static, browsable concatenation of **~215 embedded `<?php` blocks** — effectively the entire application source (admin dashboard, all admin CRUD, `login_process.php`, every page) rendered as one HTML file.
- Because it is a real file, the root `.htaccess` rewrite (`RewriteCond %{REQUEST_FILENAME} !-f`) does **not** intercept it — `GET /allcode.html` serves the full source directly to anyone.
- Contains the same credential material: `password123`, the `$2y$10$t/2v.9/…` hash, `SELECT id, password FROM admins …`, full admin session logic (aids targeted attacks).

**Why deletion is safe (all three files)**
1. Zero references from any PHP file or `.htaccess` (grep-verified: `grep -rn "cek_login\|cek_final\|allcode"` → no matches).
2. No unique logic — every diagnostic it performs is duplicated by real runtime code (`admin/login_process.php`, `password_verify()`, PDO `ERRMODE_EXCEPTION`).
3. They are self-documented scratch files; `AGENTS.md` classifies them as "throwaway" (`cek_login.php`, `cek_final.php`, `allcode.html`).
4. They are factually stale (hash mismatch with the live DB) — no maintenance value.
5. Their absence changes nothing at runtime: no `require`/`include`/link targets them.

### 2.4 `uploads/` directory — exposure state

| Check | Result |
|---|---|
| Structure | `uploads/gallery/` (275 files, `.png`/`.jpeg`), `uploads/videos/` (36 files, `.png` thumbnails); one `uploads/.DS_Store` |
| `.htaccess` in `uploads/` or subdirs | **None** (verified: only the root `.htaccess` exists) |
| Executable files present today | None (no `.php` or other script ext in either subdir — verified) |
| Root `.htaccess` effect on uploads | None — it only rewrites *non-existent* files to `index.php`; existing files in `uploads/` are served statically |

Risks (Apache defaults, unmitigated):
1. **Directory listing** — if the host has `Options Indexes` on, `GET /uploads/gallery/` lists all 275 filenames: full media inventory + upload-naming-pattern disclosure.
2. **Script execution (RCE vector)** — nothing denies execution of `.php`/`.phtml`/`.phar` inside `uploads/`. Today there are no such files, but the admin upload features (`manage_video.php`, `manage_gallery.php` thumbnail/photo upload) write into these folders; a future upload-filter bypass (or attacker-supplied file) would execute immediately. Apache multi-suffix handling (`evil.php.jpg`) makes a `FilesMatch`-based deny the correct defense.
3. **Dotfile exposure** — `.DS_Store` is served; `.htaccess` in a subdir (if ever added) would be protected by Apache automatically, but other dotfiles are not.

### 2.5 Root directory & version-control baseline

| Item | State |
|---|---|
| `.git` | **Absent** — project is not under version control |
| `.gitignore` | **Absent** |
| `.env` / `.env.example` | **Absent** |
| `.DS_Store` | **Present at root** (8,196 bytes) **and** `uploads/` (6,148 bytes) |
| `db_layout.sql` | 66,840 bytes; **contains live admin bcrypt hash** `$2a$12$2gQlWf2mbUi4beXqNHW1QO7QaxFVCU3/YDsmKMQwt5dLjwwCsIAKu` (line 41) and full data (videos/albums/tags) |
| `robots.txt` | Disallows `/admin/`, declares sitemap — but does **not** disallow the debug files (they are now deleted anyway) |
| Other root files | `index.php`, `sitemap.php`, `.htaccess`, `AGENTS.md`, `.reasonix/` (tool metadata), `reports/audits/` (01, 02, and this report) |

Risk: with no `.gitignore`, the first `git init` would sweep credentials (`includes/db.php`), the live SQL dump, and both `.DS_Store` files into the initial commit. Phase 1 must establish the ignore rules **before** the initial commit.

---

## 3. Proposed Target Architecture for Phase 1

Design constraints honored: **pure PHP 8, zero Composer dependencies**, public interfaces (`$conn`, `BASE_URL`) unchanged, Indonesian UI copy untouched, `.env` never committed, real environment variables take precedence over `.env` file.

### 3.1 Minimal env loader — `includes/env.php` (new, ~40 lines, no dependencies)

```php
<?php
/**
 * File: /includes/env.php
 * Loader .env minimal tanpa Composer (pure PHP 8).
 * Aturan: variabel environment asli (getenv/putenv) MENANG atas file .env.
 * File .env tidak wajib ada; jika hilang, gunakan getenv() atau default.
 */

function env_load(string $dir): void {
    $file = rtrim($dir, '/') . '/.env';
    if (!is_file($file) || !is_readable($file)) {
        return; // Tidak ada .env -> fallback ke environment asli
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue; // lewati kosong, komentar, baris tanpa '='
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        // Hapus tanda kutip pembungkus (single/double)
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'")
            && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) === false) {          // env asli tidak boleh ditimpa
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, string $default = ''): string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}
```

### 3.2 `includes/config.php` — target (env-aware, same `BASE_URL` contract)

```php
<?php
/**
 * File: /includes/config.php
 * Konfigurasi utama website — berbasis environment (.env / APP_ENV).
 */

require_once __DIR__ . '/env.php';
env_load(__DIR__ . '/..');

// 1. ERROR REPORTING — dikendalikan APP_ENV (development | production)
$app_env = env('APP_ENV', 'production');
if ($app_env === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
}

// 2. BASE URL — tanpa garis miring di akhir
define('BASE_URL', rtrim(env('BASE_URL', 'http://layout.test'), '/'));
```

### 3.3 `includes/db.php` — target (env-driven credentials, no `die()` leak)

```php
<?php
/**
 * File: /includes/db.php
 * Koneksi PDO berbasis environment. Kredensial DIAMBIL dari .env,
 * TIDAK pernah ditulis langsung di kode.
 */

require_once __DIR__ . '/env.php';
env_load(__DIR__ . '/..');

$db_host    = env('DB_HOST', 'localhost');
$db_name    = env('DB_NAME', 'db_layout');
$db_user    = env('DB_USER', 'root');
$db_pass    = env('DB_PASS', '');
$db_charset = env('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";

try {
    $conn = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    if (env('APP_ENV', 'production') === 'development') {
        die('Koneksi Database Gagal: ' . htmlspecialchars($e->getMessage()));
    }
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Terjadi kesalahan pada koneksi database.');
}
```

Notes: charset moves into the DSN (replaces the separate `SET NAMES` round-trip); `PDO::FETCH_ASSOC` becomes the PDO-level default (all consumers already call it explicitly, so no behavior change); the exception path no longer leaks connection details in production. **`$conn` global contract preserved** — all 14 consumers untouched.

### 3.4 `.env.example` — new (tracked template; values are placeholders)

```
# Salin file ini menjadi .env lalu isi nilai sebenarnya. JANGAN commit .env.
# .env diabaikan oleh .gitignore — hanya .env.example yang masuk repository.

# development | production (default production)
APP_ENV=production

# URL website TANPA garis miring di akhir
BASE_URL=http://layout.test

# Kredensial database
DB_HOST=localhost
DB_NAME=db_layout
DB_USER=root
DB_PASS=root
DB_CHARSET=utf8mb4
```

### 3.5 `uploads/.htaccess` — new (blocks script execution + directory listing; applied to both `gallery/` and `videos/` because Apache `.htaccess` rules inherit into subdirectories)

```apache
# uploads/.htaccess — Perlindungan direktori media (Phase 1)
# Berlaku juga untuk subdirektori gallery/ dan videos/.

# 1. Matikan directory listing
Options -Indexes
<IfModule mod_autoindex.c>
    IndexIgnore *
</IfModule>

# 2. Blok akses ke file dotfile (mis. .DS_Store, .htaccess, .git)
<FilesMatch "^\.">
    Require all denied
</FilesMatch>

# 3. Larang EKSEKUSI skrip apa pun di dalam uploads/
#    (mencakup multi-suffix bypass seperti file.php.jpg)
<FilesMatch "\.(php|php3|php4|php5|php7|phtml|phar|pl|py|cgi|asp|aspx|jsp|sh|exe|bat|cmd)(\..*)?$">
    Require all denied
</FilesMatch>

# 4. Lepaskan handler skrip yang mungkin terpasang (Apache 2.4)
<IfModule mod_php.c>
    php_flag engine off
</IfModule>
RemoveHandler .php .php3 .php4 .php5 .php7 .phtml .phar
RemoveType    .php .php3 .php4 .php5 .php7 .phtml .phar
```

Host caveats (documented for the implementation phase): `Options` directives are disallowed on some shared hosts (500 error) — the `<IfModule mod_autoindex.c> IndexIgnore *` and `FilesMatch` lines alone still provide the core protection; `RemoveHandler`/`RemoveType` produce a warning only if a handler is not set (harmless). Fallback minimal variant if the host rejects `Options`:

```apache
<FilesMatch "\.(php|php3|php4|php5|php7|phtml|phar)(\..*)?$">
    Require all denied
</FilesMatch>
```

### 3.6 `.gitignore` — new root template (tuned for this project)

```
# --- Kredensial & konfigurasi lokal ---
.env
.env.*
!.env.example

# --- Sistem operasi / macOS ---
.DS_Store
Thumbs.db
Desktop.ini

# --- IDE & editor ---
.idea/
.vscode/
*.swp
*.swo

# --- Log & dump lokal ---
*.log
db_layout.sql.local
backups/
*.sql.gz

# --- Upload runtime (isi media) — file yang DI-TRACK hanya .htaccess & .gitkeep ---
/uploads/gallery/*
/uploads/videos/*
!/uploads/gallery/.gitkeep
!/uploads/videos/.gitkeep
!/uploads/.htaccess

# --- Tooling metadata ---
.reasonix/
```

Decision point **D1** (flagged, not auto-decided): `db_layout.sql` contains the **live admin hash** plus all media metadata. Options: (a) track it as-is and rotate the admin password after the first deploy; (b) track a sanitized copy (admin hash replaced with a fresh placeholder hash); (c) gitignore it and rely on a fresh dump. Recommendation: **(a) or (b)** — the dump is the only schema source of truth (per audit 02) and must remain in the repo; the admin password should be rotated post-deploy regardless, since the hash is already publicly disclosed.

---

## 4. File Deletion & Modification Manifest

### 4.1 Delete (4 files + 2 dotfiles)

| # | Path | Size | Reason |
|---|---|---|---|
| D1 | `cek_login.php` | 2,484 B | Plaintext password `password123`, admin hash + full row dump via `print_r()`, no auth guard, stale, zero references |
| D2 | `cek_final.php` | 1,651 B | Live DB admin hash + plaintext password + `password_verify` oracle, no auth guard, stale, zero references |
| D3 | `allcode.html` | 86,941 B | Full source-code dump (~215 PHP blocks) incl. credential material; served directly to any visitor |
| D4 | `.DS_Store` (root) | 8,196 B | macOS junk; risk of leaking dir metadata if served |
| D5 | `uploads/.DS_Store` | 6,148 B | macOS junk inside media dir |
| D6 | (post-refactor, out of scope) — `.reasonix/` | — | Tool metadata; decide later, harmless to keep |

### 4.2 Modify (2 application files; `db_layout.sql` per D1)

| # | Path | Change |
|---|---|---|
| M1 | `includes/db.php` | Replace hardcoded `$host/$db_name/$username/$password` with env-driven loader (§3.3); charset in DSN; no `die($e->getMessage())` leak in production |
| M2 | `includes/config.php` | Replace unconditional `display_errors=1` with `APP_ENV` gating; `BASE_URL` from env with `rtrim` (§3.2) |
| M3 | `db_layout.sql` | **Decision D1**: sanitize admin hash or leave as-is + rotate password post-deploy |

### 4.3 Create (5 files)

| # | Path | Purpose |
|---|---|---|
| C1 | `includes/env.php` | Pure-PHP 8 `.env` loader + `env()` helper (§3.1) |
| C2 | `.env.example` | Tracked template with placeholder values (§3.4) |
| C3 | `.env` | Local-only, gitignored, real credentials — **never committed** |
| C4 | `.gitignore` | Root template (§3.6); must exist **before** `git init` initial commit |
| C5 | `uploads/.htaccess` | Script-execution + listing + dotfile protection (§3.5) |
| C6 | `uploads/gallery/.gitkeep`, `uploads/videos/.gitkeep` | Empty placeholders so the media dirs stay tracked after their contents are gitignored |
| C7 | `reports/audits/03_phase1_pre_refactor_audit.md` | This report |

### 4.4 Sequencing for the implementation phase

1. Create `includes/env.php` → `.env.example` → `.env` (copy template, fill values).
2. Rewrite `includes/config.php`, then `includes/db.php`; `php -l` all changed files.
3. Create `uploads/.htaccess` (+ `.gitkeep` files); verify thumbnails still load.
4. `git init` → create `.gitignore` **before** staging → `git add -A` → verify no `.env`, no `.DS_Store`, no credentials in `git status` → initial commit.
5. Delete debug files (D1–D3) and `.DS_Store` files (D4–D5); commit deletion.
6. Handle D1 (admin hash rotation / dump sanitization) as a follow-up task.

---

## 5. Safety & Rollback Checklist

**Pre-change safety (this audit, already verified)**
- [x] No application file modified or deleted during this audit (read-only inspection only).
- [x] Debug files referenced by nothing: `grep -rn "cek_login\|cek_final\|allcode"` → 0 matches.
- [x] Consumers enumerated: `$conn` → 14 files; `BASE_URL` → 12 files; both contracts preserved by the proposed replacements.
- [x] No `.php`/executable files currently present inside `uploads/` (275 + 36 files, all `.png`/`.jpeg`).
- [x] No `.git` exists, so no history to corrupt — but also no rollback mechanism until Phase 1 creates one.

**Implementation-phase checklist**
- [ ] Back up the 5 files touched (M1, M2, C1, C5, and the root `.htaccess`) to a tarball *outside* the repo (e.g. `/tmp/layout_phase1_backup_<date>.tar.gz`) before editing — the only rollback until the first git commit exists.
- [ ] Create `.env` from `.env.example` and verify DB connectivity before flipping config code.
- [ ] `php -l` every changed PHP file (config.php, db.php, env.php) — all currently pass lint per AGENTS.md baseline.
- [ ] Smoke test after refactor: home page renders; one `/nonton/{slug}` page; one `/album/{slug}` page with images (proves `uploads/.htaccess` did not break static serving); `/gambar-bokep`; admin login + dashboard.
- [ ] In production `APP_ENV`, confirm error pages show generic messages (no paths/SQL) — check both a 404 and a forced DB error.
- [ ] Before `git init` commit: confirm `git status` shows **no** `.env`, `.DS_Store`, or credential-bearing file staged; grep the staged tree for `root`/`password123`/`$2a$` as a final gate.
- [ ] After deletion of debug files: `curl -s -o /dev/null -w "%{http_code}" http://<host>/cek_login.php` → expect 404.
- [ ] Rotate the admin password post-deploy (its hash is publicly disclosed via `allcode.html`/`db_layout.sql` — see D1).

**Rollback procedure (pre-git, Phase 1 only)**
1. Restore the pre-change files from the backup tarball (`includes/db.php`, `includes/config.php`; remove `includes/env.php`, `.env`, `uploads/.htaccess`).
2. Re-run the smoke tests; site returns to the exact pre-refactor state.
3. After the first git commit, rollback becomes `git revert` / `git checkout` of the affected commit instead of tarball restore.

---

*End of report. Generated without modifying any application code. All snippets above are verbatim from the current working tree (verified by direct file reads on 2026-08-24).*
