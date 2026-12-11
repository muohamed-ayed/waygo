<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('WAYGO_ADMIN_EMAIL');
        $password = env('WAYGO_ADMIN_PASSWORD');

        if (!$email || !$password || strlen($password) < 12) {
            $this->command?->warn('Admin seed skipped. Set WAYGO_ADMIN_EMAIL and a WAYGO_ADMIN_PASSWORD of at least 12 characters.');
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('WAYGO_ADMIN_NAME', 'Way Go Admin'),
                'password' => Hash::make($password),
                'role' => 'admin',
                'verification_status' => 'approved',
            ]
        );
    }
}
