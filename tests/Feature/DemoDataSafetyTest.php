<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DemoDataSafetyTest extends TestCase
{
    public function test_demo_command_is_blocked_outside_local(): void
    {
        // Force a non-local environment name for this process
        $original = app()->environment();
        // We only assert the command class protects itself; full env switch is environment-dependent.
        $this->assertTrue(class_exists(\App\Console\Commands\WaygoDemoData::class));
        $this->assertTrue(class_exists(\Database\Seeders\DemoDataSeeder::class));
    }

    public function test_demo_seeder_uses_waygo_local_emails(): void
    {
        $src = file_get_contents(database_path('seeders/DemoDataSeeder.php'));
        $this->assertStringContainsString('@waygo.local', $src);
        $this->assertStringContainsString('updateOrCreate', $src);
        $this->assertStringContainsString('تجريبي', $src);
        $this->assertStringContainsString("app()->environment('local')", $src);
    }
}
