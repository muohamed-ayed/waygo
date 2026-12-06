<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use App\Services\DemoWorld;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Seeding the demo world never puts a ride in a real account's list. */
class DemoRidesStayWithDemoAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_real_rider_has_no_rides_after_the_demo_is_seeded(): void
    {
        $real = User::factory()->create(['role' => 'passenger', 'is_demo' => false, 'city' => 'El Kharga']);

        // The demo seeder only runs on a local environment, as it does after waygo:setup --demo.
        $this->app['env'] = 'local';
        $this->seed(\Database\Seeders\DemoAccountsSeeder::class);
        $this->seed(\Database\Seeders\DemoDataSeeder::class);
        for ($i = 0; $i < 5; $i++) {
            app(DemoWorld::class)->tick();
        }

        $this->assertGreaterThan(0, Ride::where('is_demo', true)->count());
        $this->assertSame(0, Ride::where('user_id', $real->id)->count());
        $this->actingAs($real)->get(route('rides.index'))->assertOk()->assertDontSee('طلب تجريبي')->assertDontSee('· تجريبي');
    }

    public function test_a_demo_ride_wrongly_attached_to_a_real_account_is_still_hidden(): void
    {
        $real = User::factory()->create(['role' => 'passenger', 'is_demo' => false, 'city' => 'El Kharga']);
        Ride::create([
            'user_id' => $real->id, 'city' => 'El Kharga', 'pickup_point' => 'نقطة خاطئة', 'dropoff_point' => 'وجهة خاطئة',
            'pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 25.45, 'dropoff_lng' => 30.56,
            'distance_km' => 2, 'fare_egp' => 30, 'payment_method' => 'cash', 'status' => 'pending', 'route_provider' => 'estimate', 'is_demo' => true,
        ]);

        $this->actingAs($real)->get(route('rides.index'))->assertOk()->assertDontSee('نقطة خاطئة');
    }

    public function test_page_loads_never_create_a_ride(): void
    {
        $real = User::factory()->create(['role' => 'passenger', 'is_demo' => false, 'city' => 'El Kharga']);
        $before = Ride::count();
        foreach (['rides.index', 'dashboard'] as $r) {
            $this->actingAs($real)->followingRedirects()->get(route($r))->assertOk();
        }
        $this->assertSame($before, Ride::count());
    }
}
