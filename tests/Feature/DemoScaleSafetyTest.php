<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoScaleSafetyTest extends TestCase
{
    public function test_demo_scale_command_is_flagged_and_local_only(): void
    {
        $src = file_get_contents(app_path('Console/Commands/WaygoDemoScale.php'));
        $this->assertStringContainsString('@waygo.local', $src);
        $this->assertStringContainsString("'is_demo' => true", $src);
        $this->assertStringContainsString("app()->environment('local')", $src);
        $this->assertStringContainsString('updateOrCreate', $src);
        $this->assertStringContainsString('تجريبي', $src);
    }
}
