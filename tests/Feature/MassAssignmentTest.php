<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A role or a wallet balance that arrives in a request payload must never reach the model.
 * These four attributes are set by the app itself, through forceFill, and nowhere else.
 */
class MassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_role_in_the_payload_is_ignored(): void
    {
        $user = User::create([
            'name' => 'مستخدم', 'email' => 'mass@waygo.test', 'password' => 'secret-pass',
            'role' => 'admin', 'verification_status' => 'approved', 'is_demo' => true,
            'wallet_balance_egp' => 5000,
        ]);

        $fresh = $user->fresh();
        $this->assertNotSame('admin', $fresh->role);
        $this->assertNotSame('approved', $fresh->verification_status);
        $this->assertFalse((bool) $fresh->is_demo);
        $this->assertEquals(0, (float) $fresh->wallet_balance_egp);
    }

    public function test_the_app_can_still_set_them_on_purpose(): void
    {
        $user = User::createPrivileged([
            'name' => 'كابتن', 'email' => 'priv@waygo.test', 'password' => 'secret-pass',
            'role' => 'driver', 'verification_status' => 'approved',
        ]);

        $this->assertSame('driver', $user->fresh()->role);
        $this->assertSame('approved', $user->fresh()->verification_status);
    }
}
