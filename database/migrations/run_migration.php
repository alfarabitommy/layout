<?php
/**
 * database/migrations/run_migration.php
 *
 * Phase 2 CLI migration runner. Non-interactive; reuses includes/db.php
 * (env-driven PDO connection) so credentials never live in this file.
 *
 * Usage (run from the project root):
 *   php database/migrations/run_migration.php                # apply all pending migrations (001-004)
 *   php database/migrations/run_migration.php --only=002     # apply only 002
 *   php database/migrations/run_migration.php --dry-run      # preview statements without executing
 *   php database/migrations/run_migration.php --status       # show applied/pending state
 *   php database/migrations/run_migration.php --force        # re-run files even if already applied
 *
 * Behaviour:
 *   - Executes database/migrations/*.sql in alphabetical order (001, 002, ...),
 *     always skipping 005_phase2_rollback.sql (rollback is a manual action).
 *   - Splits each file into statements (quote-aware) and runs them via $conn->exec().
 *   - Records successfully applied files in the `migration_log` table so re-runs
 *     are idempotent. Files are logged only AFTER every statement succeeded.
 *   - A failed file leaves partial state and is NOT logged — resolve the error,
 *     then re-run with --only=<NNN> --force (see README.md).
 */

require __DIR__ . '/../../includes/db.php';

const LOG_TABLE = 'migration_log';

/* ------------------------------------------------------------------ helpers */

function out(string $msg): void
{
    echo $msg . PHP_EOL;
}

function err(string $msg): void
{
    fwrite(STDERR, $msg . PHP_EOL);
}

/**
 * Split a SQL script into individual statements on top-level ';' terminators,
 * quote-aware (handles ';' and ',' inside single-quoted literals). Full-line
 * '--' comments and blank lines are stripped from the statements.
 */
function split_sql(string $sql): array
{
    $statements = [];
    $buf        = '';
    $len        = strlen($sql);
    $inString   = false;
    $escaped    = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];

        // Skip '--' line comments (outside strings) so that ';' or quotes
        // inside comments never break statement splitting.
        if (!$inString && $ch === '-' && ($i + 1) < $len && $sql[$i + 1] === '-') {
            while ($i < $len && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }

        $buf .= $ch;

        if ($escaped) { $escaped = false; continue; }
        if ($ch === '\\') { $escaped = true; continue; }
        if ($ch === "'") { $inString = !$inString; continue; }
        if ($ch === ';' && !$inString) {
            $stmt = normalize_statement($buf);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
            $buf = '';
        }
    }

    $tail = normalize_statement($buf);
    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
}

/** Strip full-line comments / blanks; trim trailing ';'. */
function normalize_statement(string $raw): string
{
    $lines = [];
    foreach (explode("\n", $raw) as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $lines[] = $line;
    }
    $stmt = trim(implode("\n", $lines));
    $stmt = rtrim($stmt, ';');
    return trim($stmt);
}

/* ------------------------------------------------------------------ args   */

$only   = null;
$dryRun = false;
$status = false;
$force  = false;

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--only=')) {
        $only = substr($arg, 7);
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    } elseif ($arg === '--status') {
        $status = true;
    } elseif ($arg === '--force') {
        $force = true;
    } else {
        err("[ERROR] Unknown flag: {$arg}");
        err("Usage: php database/migrations/run_migration.php [--only=00X] [--dry-run] [--status] [--force]");
        exit(1);
    }
}

/* ------------------------------------------------------------------ files  */

$migrationFiles = glob(__DIR__ . '/*.sql');
sort($migrationFiles);

$candidates = [];
foreach ($migrationFiles as $file) {
    $base = basename($file);
    if (str_contains($base, 'rollback')) {
        continue; // 005 is manual-only
    }
    if ($only !== null && !str_starts_with($base, $only)) {
        continue;
    }
    $candidates[$base] = $file;
}

/* ------------------------------------------------------------------ status */

if ($status) {
    out('Migration status — database: ' . $conn->query('SELECT DATABASE()')->fetchColumn());
    out('Server: ' . $conn->query('SELECT VERSION()')->fetchColumn());
    out(str_repeat('-', 72));

    $applied = [];
    try {
        $applied = $conn->query('SELECT filename FROM `' . LOG_TABLE . '`')->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        // log table not created yet — everything is pending
    }

    $rollbackExists = false;
    foreach ($migrationFiles as $file) {
        $base = basename($file);
        $size = number_format(filesize($file));
        if (str_contains($base, 'rollback')) {
            out(sprintf('%-40s %8s B   [MANUAL]  rollback script — never auto-run', $base, $size));
            $rollbackExists = true;
            continue;
        }
        if (in_array($base, $applied, true)) {
            $when = $conn->query("SELECT applied_at FROM `" . LOG_TABLE . "` WHERE filename = " . $conn->quote($base))->fetchColumn();
            out(sprintf('%-40s %8s B   [APPLIED] %s', $base, $size, $when));
        } else {
            out(sprintf('%-40s %8s B   [PENDING]', $base, $size));
        }
    }

    out(str_repeat('-', 72));
    out(sprintf('%d migration(s) applied, %d pending.', count(array_intersect($applied, array_keys($candidates))), count($candidates) - count(array_intersect($applied, array_keys($candidates)))));
    exit(0);
}

/* ------------------------------------------------------------------ plan   */

if (empty($candidates)) {
    err('[WARN] No migration files match the current selection.');
    exit(1);
}

// Applied state is only consulted when actually running (dry-run must stay read-only).
if ($dryRun) {
    $applied = [];
    try {
        $applied = $conn->query('SELECT filename FROM `' . LOG_TABLE . '`')->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        // no log table yet
    }
} else {
    $conn->exec('CREATE TABLE IF NOT EXISTS `' . LOG_TABLE . '` (
        `filename` varchar(64) NOT NULL,
        `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`filename`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $applied = $conn->query('SELECT filename FROM `' . LOG_TABLE . '`')->fetchAll(PDO::FETCH_COLUMN);
}

/* ------------------------------------------------------------------ run    */

$planned   = 0;
$appliedNo = 0;

foreach ($candidates as $base => $file) {
    $isApplied = in_array($base, $applied, true);

    if ($isApplied && !$force) {
        out("[SKIP] {$base} — already applied (use --force to re-run).");
        continue;
    }
    if ($isApplied && $force) {
        err("[WARN] {$base} — forcing re-run (--force).");
    }

    $sql         = (string) file_get_contents($file);
    $statements  = split_sql($sql);
    $planned++;

    out("[RUN ] {$base} — " . count($statements) . " statement(s)");

    if ($dryRun) {
        foreach ($statements as $i => $stmt) {
            $first = strtok($stmt, "\n");
            out(sprintf('       %2d. %s', $i + 1, $first));
        }
        continue;
    }

    try {
        foreach ($statements as $stmt) {
            // Preflight (001) contains read-only SELECTs — PDO::exec() cannot
            // run them with unbuffered queries, so drain them via query().
            if (stripos($stmt, 'SELECT') === 0) {
                $conn->query($stmt)->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $conn->exec($stmt);
            }
        }
        $conn->prepare('INSERT INTO `' . LOG_TABLE . '` (filename) VALUES (?) ON DUPLICATE KEY UPDATE applied_at = current_timestamp()')
             ->execute([$base]);
        out('[OK  ] ' . $base);
        $appliedNo++;
    } catch (PDOException $e) {
        err('[ERROR] ' . $base . ' failed: ' . $e->getMessage());
        err('        File is NOT logged as applied. Resolve the error, then re-run with --only=' . substr($base, 0, 3) . ' --force.');
        err('        If partial application occurred, run 005_phase2_rollback.sql manually first (see README.md).');
        exit(1);
    }
}

if ($dryRun) {
    out(sprintf('[DRY-RUN] %d file(s) would be executed. Nothing was changed.', $planned));
    exit(0);
}

out(sprintf('[DONE] %d migration file(s) applied successfully.', $appliedNo));
exit(0);
