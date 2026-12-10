<?php
// Way Go login fix + diagnostic. Run from the project root:  php fix-login.php
$host = '127.0.0.1'; $db = 'waygo'; $user = 'root'; $pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
    echo "CONNECT FAILED: " . $e->getMessage() . "\n";
    exit(1);
}

echo "=== users ===\n";
foreach ($pdo->query("SELECT id, phone, email, role FROM users ORDER BY id") as $r) {
    printf("%-4s %-14s %-34s %s\n", $r['id'], $r['phone'] ?? 'NULL', $r['email'] ?? 'NULL', $r['role'] ?? 'NULL');
}

echo "\n=== sessions ===\n";
try { echo "rows: " . $pdo->query("SELECT COUNT(1) FROM sessions")->fetchColumn() . "\n"; }
catch (Throwable $e) { echo "sessions table problem: " . $e->getMessage() . "\n"; }

$hash = password_hash('Waygo123456', PASSWORD_BCRYPT, ['cost' => 12]);
$st = $pdo->prepare("UPDATE users SET password = ? WHERE phone = ?");
foreach (['01000000011', '01000000002', '01000000001'] as $phone) {
    $st->execute([$hash, $phone]);
    echo "reset $phone -> rows: " . $st->rowCount() . "\n";
}

echo "\nDONE. Password for those phones is now: Waygo123456\n";
