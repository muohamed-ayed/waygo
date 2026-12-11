<?php
/* Puts back what apply.php changed:  php storage/pack-backups/restore.php <stamp>   (run from the project folder)
 *
 * Exit codes:
 *   0  files and database restored, cache cleared
 *   2  the restore itself failed (a file or the SQLite database could not be put back)
 *   3  files and database restored, but the cache clean failed
 *   4  files restored, but the DATABASE WAS NOT RESTORED (the backup holds a MySQL dump and the import is manual).
 *      After importing it yourself, run:  php restore.php <stamp> --db-imported
 */
$args = array_slice($argv, 1);
$stamp = null;
$dbImported = false;
foreach ($args as $a) {
    if ($a === '--db-imported') { $dbImported = true; continue; }
    if ($stamp === null && $a !== '' && $a[0] !== '-') { $stamp = $a; }
}
$project = getcwd();
if (! $stamp || ! is_file($project . '/artisan')) { fwrite(STDERR, "Run from the project folder: php storage/pack-backups/restore.php <stamp>\n"); exit(1); }
$b = $project . '/storage/pack-backups/' . $stamp;
if (! is_dir($b)) { fwrite(STDERR, "No backup $b\n"); exit(1); }

$failed = [];
$warn = [];
$copied = 0;

/* 1. files */
$filesRoot = $b . '/files';
if (is_dir($filesRoot)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($filesRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = substr($f->getPathname(), strlen($filesRoot) + 1);
        $target = $project . '/' . $rel;
        if (! is_dir(dirname($target)) && ! @mkdir(dirname($target), 0777, true) && ! is_dir(dirname($target))) {
            $failed[] = "could not create the folder for $rel";
            continue;
        }
        if (! @copy($f->getPathname(), $target)) { $failed[] = "could not restore $rel"; continue; }
        $copied++;
    }
} else {
    $warn[] = 'the backup has no files folder - only the database is restored';
}

/* 2. files the pack created (they did not exist before) */
$newList = $b . '/new-files.txt';
if (is_file($newList)) {
    foreach (array_filter(array_map('trim', file($newList))) as $new) {
        $target = $project . '/' . $new;
        if (is_file($target) && ! @unlink($target)) { $failed[] = "could not remove the pack file $new"; }
    }
}

/* 3. database */
$db = 'none';          // none | sqlite | mysql-manual
$dbLine = 'this backup holds no database';
if (is_file($b . '/database.sqlite')) {
    preg_match('/^DB_DATABASE=(.*)$/m', (string) @file_get_contents($project . '/.env'), $m);
    $path = trim($m[1] ?? 'database/database.sqlite', " \"'");
    if (! preg_match('#^([A-Za-z]:)?[\\\\/]#', $path)) { $path = $project . '/' . $path; }
    if (! is_dir(dirname($path))) { @mkdir(dirname($path), 0777, true); }
    if (@copy($b . '/database.sqlite', $path)) { $db = 'sqlite'; $dbLine = "database file restored to $path"; }
    else { $failed[] = "could not restore the database file to $path"; }
} elseif (is_file($b . '/database.sql')) {
    $db = 'mysql-manual';
    $dbLine = "MySQL dump at $b/database.sql";
}

if ($failed) {
    fwrite(STDERR, "RESTORE FAILED for $stamp - the project is only partly back:\n  - " . implode("\n  - ", $failed) . "\n");
    if ($copied) { fwrite(STDERR, "$copied file(s) were put back before the failure.\n"); }
    if ($db === 'mysql-manual') { fwrite(STDERR, "The MySQL database was NOT touched: import $b/database.sql yourself.\n"); }
    exit(2);
}

/* 4. cache */
$cmd = escapeshellarg(PHP_BINARY) . ' artisan optimize:clear 2>&1';
$out = [];
$rc = 0;
exec($cmd, $out, $rc);
$cacheOk = ($rc === 0);

$cacheBlock = '';
if (! $cacheOk) {
    $lines = array_values(array_filter($out, static fn ($l) => trim($l) !== ''));
    $cacheBlock = "CACHE NOT CLEARED (php artisan optimize:clear exited $rc):\n";
    foreach (array_slice($lines, 0, 10) as $line) { $cacheBlock .= '  ' . $line . "\n"; }
    if (count($lines) > 10) { $cacheBlock .= '  ... (' . (count($lines) - 10) . " more lines - run the command yourself for the full trace)\n"; }
    $cacheBlock .= "Cached views/config may still be stale. Run 'php artisan optimize:clear' again after the app boots.\n";
}

echo "Files restored from $stamp: $copied file(s), pack files removed.\n";
foreach ($warn as $w) { echo "Note: $w\n"; }

/* 5. the database decides whether this counts as restored */
if ($db === 'mysql-manual' && ! $dbImported) {
    echo "DATABASE NOT RESTORED. The files are back, but this backup holds a MySQL dump and the import is manual:\n";
    echo "  mysql -u USER -p DBNAME < " . $b . "/database.sql\n";
    echo "This restore is NOT complete. When the import is done, run:\n";
    echo "  php storage/pack-backups/restore.php $stamp --db-imported\n";
    if (! $cacheOk) { echo $cacheBlock; }
    exit(4);
}

if ($db === 'mysql-manual') {
    echo "MySQL database: you declared the dump imported (" . $b . "/database.sql).\n";
}
echo $dbLine . ".\n";

if (! $cacheOk) {
    echo $cacheBlock;
    echo "Restore finished, but it is NOT fully clean: the cache was not cleared.\n";
    exit(3);
}

echo "Cache cleared.\n";
echo "Restore complete.\n";
exit(0);
