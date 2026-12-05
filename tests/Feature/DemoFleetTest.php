<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The rider map is the first screen of the demo, so an empty map is a demo-night failure.
 * Demo captains get their position from the seeder, never from a phone, so they must not
 * fall out of the live window while the app sits open.
 */
class DemoFleetTest extends TestCase
{
    use RefreshDatabase;

    private function captain(array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'driver', 'city' => 'El Kharga', 'verification_status' => 'approved',
            'is_online' => true, 'current_lat' => 25.44, 'current_lng' => 30.55,
            'location_updated_at' => now(),
        ], $extra));
    }

    public function test_a_demo_captain_stays_live_after_the_ping_window_has_passed(): void
    {
        $demo = $this->captain(['is_demo' => true, 'location_updated_at' => now()->subMinutes(45)]);

        $this->assertTrue($demo->isLive());
        $this->assertTrue(User::liveDrivers()->pluck('id')->contains($demo->id));
    }

    public function test_a_real_captain_with_a_stale_ping_is_not_live(): void
    {
        $real = $this->captain(['is_demo' => false, 'location_updated_at' => now()->subMinutes(45)]);

        $this->assertFalse($real->isLive());
        $this->assertFalse(User::liveDrivers()->pluck('id')->contains($real->id));
    }

    public function test_a_demo_captain_with_no_position_is_not_live(): void
    {
        $demo = $this->captain([
            'is_demo' => true, 'current_lat' => null, 'current_lng' => null,
            'location_updated_at' => now()->subMinutes(45),
        ]);

        $this->assertFalse($demo->isLive());
    }

    public function test_the_rider_map_lists_a_demo_captain_long_after_the_reset(): void
    {
        // A demo rider is the account that sees the seeded fleet; a real rider never does.
        $rider = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'is_demo' => true]);
        $demo = $this->captain(['is_demo' => true, 'location_updated_at' => now()->subHours(3)]);

        $this->actingAs($rider)
            ->getJson(route('passenger.captains'))
            ->assertOk()
            ->assertJsonFragment(['id' => $demo->id]);
    }

    public function test_seeding_the_demo_accounts_turns_demo_mode_on(): void
    {
        // Seeding those accounts is a deliberate act: the machine is a demo machine. Without demo
        // mode the seeded captains drop off the map two minutes after the page opens.
        $world = app(\App\Services\DemoWorld::class);
        $world->set(false);
        $this->assertFalse($world->on());

        $this->seed(\Database\Seeders\DemoAccountsSeeder::class);

        $this->assertTrue($world->on(), 'demo mode should be on after seeding the demo accounts');
        $this->assertGreaterThanOrEqual(3, User::query()->liveDrivers()->count(), 'no demo captain is live after seeding');
    }
}
