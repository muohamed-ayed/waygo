<?php
/* WAYGO - one-shot repair. Run by FIX-WAYGO.bat. Safe to run many times. */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

$password = 'WayGo!2026';

$count = DB::table('users')
    ->where('is_demo', 1)
    ->orWhere('role', 'admin')
    ->update([
        'password'       => Hash::make($password),
        'remember_token' => null,
    ]);

echo "PASSWORDS: {$count} accounts set to {$password}\n";

$emails = DB::table('users')
    ->where('is_demo', 1)
    ->orWhere('role', 'admin')
    ->orderBy('id')
    ->pluck('email');

foreach ($emails as $e) {
    echo "  {$e}\n";
}
