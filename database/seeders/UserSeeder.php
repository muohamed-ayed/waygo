<?php
/** Seeds the admin account from WAYGO_ADMIN_EMAIL and WAYGO_ADMIN_PASSWORD. */

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /** Creates the admin account from the environment. */
    public function run(): void
    {
        $email = config('waygo.admin_email');
        $password = config('waygo.admin_password');

        if (!$email || !$password || strlen($password) < 12) {
            $this->command?->warn('Admin seed skipped. Set WAYGO_ADMIN_EMAIL and a WAYGO_ADMIN_PASSWORD of at least 12 characters.');
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('waygo.admin_name', 'Way Go Admin'),
                'password' => Hash::make($password),
                'role' => 'admin',
                'verification_status' => 'approved',
            ]
        );
    }
}
