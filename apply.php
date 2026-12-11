<?php
/*
 * Way Go pack installer. Run from inside the pack folder:  php apply.php  (or double-click apply.bat)
 * It finds the project (the folder with artisan), backs up everything it is about to change,
 * copies the files, deletes the listed ones, migrates and clears the caches.
 * .env is never read into the backup, never copied over and never printed.
 * Pass --project=PATH to name the project folder, or --dry-run to only print what it would do.
 */
$pack = __DIR__;
$opts = ['project' => null, 'dry' => false, 'force' => false];
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--dry-run') $opts['dry'] = true;
    elseif ($a === '--overwrite-local') $opts['force'] = true;
    elseif (str_starts_with($a, '--project=')) $opts['project'] = substr($a, 10);
}
function say(string $m): void { echo $m . PHP_EOL; }
function stop(string $m): never { fwrite(STDERR, 'STOP: ' . $m . PHP_EOL); exit(1); }

$project = $opts['project'] ?? (getenv('WAYGO_PROJECT') ?: null);
if (! $project) {
    foreach ([getcwd(), dirname($pack), dirname($pack, 2)] as $c) {
        if ($c && is_file($c . DIRECTORY_SEPARATOR . 'artisan')) { $project = $c; break; }
    }
}
if (! $project || ! is_file($project . DIRECTORY_SEPARATOR . 'artisan')) stop('could not find the project (no artisan file). Run this from the project folder or pass --project=PATH.');
$project = rtrim(realpath($project), '/\\');
say("Project: $project");

$files = array_values(array_filter(array_map('trim', file($pack . '/files.txt'))));
$deleted = array_values(array_filter(array_map('trim', file($pack . '/deleted.txt'))));
foreach (array_merge($files, $deleted) as $f) {
    if ($f === '' || str_contains($f, '..') || preg_match('#(^|/)\.env#', $f) || str_ends_with($f, '.sqlite')) stop("refusing unsafe path in the pack: $f");
}

$stamp = date('Ymd-His');
$backup = $project . '/storage/pack-backups/' . $stamp;
say("Backup folder: $backup");
if ($opts['dry']) {
    say('DRY RUN: ' . count($files) . ' files to copy, ' . count($deleted) . ' to delete. Nothing changed.');
    exit(0);
}

/* 1. Backup: the files about to change, and the database. If any part fails, stop before changing anything. */
if (! @mkdir($backup . '/files', 0777, true) && ! is_dir($backup . '/files')) stop('cannot create the backup folder');
$restoreList = [];
foreach (array_merge($files, $deleted) as $f) {
    $src = $project . '/' . $f;
    if (is_file($src)) {
        $dst = $backup . '/files/' . $f;
        @mkdir(dirname($dst), 0777, true);
        if (! copy($src, $dst)) stop("could not back up $f");
    } else {
        $restoreList[] = $f; // new file: restore = delete it
    }
}
file_put_contents($backup . '/new-files.txt', implode("\n", $restoreList) . "\n");

$env = [];
foreach (@file($project . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (preg_match('/^\s*(DB_[A-Z_]+)\s*=\s*(.*)$/', $line, $m)) $env[$m[1]] = trim($m[2], " \"'");
}
$conn = $env['DB_CONNECTION'] ?? 'sqlite';
if ($conn === 'sqlite') {
    $db = $env['DB_DATABASE'] ?? 'database/database.sqlite';
    if (! preg_match('#^([A-Za-z]:)?[\\\\/]#', $db)) $db = $project . '/' . $db;
    if (is_file($db)) {
        if (! copy($db, $backup . '/database.sqlite')) stop('database backup failed: nothing was changed');
        if (filesize($backup . '/database.sqlite') !== filesize($db)) stop('database backup is incomplete: nothing was changed');
        say('Database backed up (sqlite).');
    } else {
        say('No database file yet: nothing to back up.');
    }
} elseif (in_array($conn, ['mysql', 'mariadb'], true)) {
    $cmd = 'mysqldump --single-transaction -h ' . escapeshellarg($env['DB_HOST'] ?? '127.0.0.1') . ' -P ' . escapeshellarg($env['DB_PORT'] ?? '3306')
        . ' -u ' . escapeshellarg($env['DB_USERNAME'] ?? 'root') . ' ' . escapeshellarg($env['DB_DATABASE'] ?? '') . ' > ' . escapeshellarg($backup . '/database.sql');
    putenv('MYSQL_PWD=' . ($env['DB_PASSWORD'] ?? ''));
    exec($cmd, $o, $code);
    if ($code !== 0 || ! is_file($backup . '/database.sql') || filesize($backup . '/database.sql') < 100) stop('database backup (mysqldump) failed: nothing was changed. Back up the database yourself, then run again.');
    say('Database backed up (mysqldump).');
    say('MySQL: restore.php cannot import this dump by itself. Keep ' . $backup . '/database.sql and import it with:  mysql -u USER -p DBNAME < database.sql');
} else {
    stop("database type '$conn' has no automatic backup here: back it up yourself, then run again.");
}

/* 2. Preflight: every file must match the base this pack was built on (8bb51c6), and every
   file the pack deletes must match it too. Anything else is work of yours, and the run stops
   before a single file or the database is touched. --overwrite-local replaces it instead. */
$conflicts = [];
foreach ($files as $f) {
    $dst = $project . '/' . $f;
    $base = $pack . '/base/' . $f;
    if (! is_file($dst)) continue;                        // new file: nothing to lose
    if (is_file($base) && md5_file($dst) === md5_file($base)) continue;  // untouched base file
    if (md5_file($dst) === md5_file($pack . '/files/' . $f)) continue;   // already has the pack version
    $conflicts[] = $f;
}
foreach ($deleted as $f) {
    $dst = $project . '/' . $f;
    $base = $pack . '/base/' . $f;
    if (is_file($dst) && is_file($base) && md5_file($dst) !== md5_file($base)) $conflicts[] = $f . '  (would be deleted, but your copy differs from the base)';
}
if ($conflicts && ! $opts['force']) {
    say('STOPPED before changing anything: ' . count($conflicts) . ' local file(s) do not match the base this pack was built on (8bb51c6):');
    foreach ($conflicts as $c) say('  - ' . $c);
    say('Nothing was copied, deleted or migrated. Move those files aside, or run again with --overwrite-local to replace them (a backup is taken first).');
    exit(3);
}

/* 3. Copy and delete. */
$n = 0;
foreach ($files as $f) {
    $dst = $project . '/' . $f;
    @mkdir(dirname($dst), 0777, true);
    if (! copy($pack . '/files/' . $f, $dst)) stop("could not copy $f (backup is in $backup)");
    $n++;
}
$d = 0;
foreach ($deleted as $f) {
    if (is_file($project . '/' . $f) && unlink($project . '/' . $f)) {
        $d++;
        $dir = dirname($project . '/' . $f);
        while ($dir !== $project && is_dir($dir) && count(scandir($dir)) === 2 && @rmdir($dir)) $dir = dirname($dir);
    }
}
say("Copied $n files, deleted $d.");

/* 4. Migrate and clear caches. */
function artisan(string $project, string $args): int {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($project . '/artisan') . ' ' . $args;
    passthru($cmd, $code);
    return $code;
}
if (artisan($project, 'migrate --force') !== 0) {
    fwrite(STDERR, "MIGRATE FAILED. Your files and database backup are in $backup\nRun:  php restore.php $stamp   to put everything back.\n");
    exit(2);
}
artisan($project, 'optimize:clear');
copy($pack . '/restore.php', $project . '/storage/pack-backups/restore.php');
say("\nDone. If anything looks wrong:  php storage/pack-backups/restore.php $stamp");
exit(0);
