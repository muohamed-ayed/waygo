<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\Ride;
use App\Models\User;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A normal ride stays inside one markaz; crossing markazs needs the explicit intercity flow. */
class IntercityRideTest extends TestCase
{
    use RefreshDatabase;

    private function passenger(): User
    {
        return User::factory()->create([
            'role' => 'passenger',
            'city' => 'El Kharga',
            'phone_verified_at' => now(),
            'email_verified_at' => now(),
            'verification_status' => 'approved',
        ]);
    }

    public function test_normal_ride_to_another_markaz_is_refused_with_a_clear_message(): void
    {
        $this->seed(ZoneSeeder::class);
        $user = $this->passenger();

        $res = $this->actingAs($user)->postJson(route('rides.store'), [
            'city' => 'El Kharga',
            'pickup_point' => 'ميدان الشعلة',
            'dropoff_point' => 'موط',
            'pickup_lat' => 25.4410,
            'pickup_lng' => 30.5480,
            'dropoff_lat' => 25.4900,
            'dropoff_lng' => 28.9800,
            'payment_method' => 'cash',
        ]);

        $res->assertStatus(422);
        $this->assertStringContainsString('بين المراكز', (string) $res->json('errors.dropoff_lat.0'));
        $this->assertSame(0, Ride::count());
    }

    public function test_intercity_ride_is_created_with_its_own_fare(): void
    {
        $this->seed(ZoneSeeder::class);
        $user = $this->passenger();
        $settings = PlatformSetting::current();
        $settings->update(['intercity_base_egp' => 150, 'intercity_per_km_egp' => 4.5]);

        $res = $this->actingAs($user)->postJson(route('rides.intercity'), [
            'pickup_point' => 'الخارجة',
            'dropoff_point' => 'موط',
            'pickup_lat' => 25.4410,
            'pickup_lng' => 30.5480,
            'dropoff_lat' => 25.4900,
            'dropoff_lng' => 28.9800,
            'payment_method' => 'cash',
            'confirmed' => 'accepted',
        ]);

        $res->assertStatus(201);
        $ride = Ride::firstOrFail();
        $this->assertTrue((bool) $ride->is_intercity);
        $this->assertSame('intercity', $ride->ride_type);
        $this->assertSame('pending', $ride->status);
        $this->assertGreaterThan(150, (float) $ride->fare_egp);
        $expected = round(150 + (float) $ride->distance_km * 4.5, 2);
        $this->assertEqualsWithDelta($expected, (float) $ride->fare_egp, 0.05);
    }

    public function test_intercity_requires_explicit_confirmation(): void
    {
        $this->seed(ZoneSeeder::class);
        $user = $this->passenger();

        $this->actingAs($user)->postJson(route('rides.intercity'), [
            'pickup_point' => 'الخارجة',
            'dropoff_point' => 'موط',
            'pickup_lat' => 25.4410,
            'pickup_lng' => 30.5480,
            'dropoff_lat' => 25.4900,
            'dropoff_lng' => 28.9800,
        ])->assertStatus(422);

        $this->assertSame(0, Ride::count());
    }

    public function test_intercity_refuses_two_points_in_the_same_markaz(): void
    {
        $this->seed(ZoneSeeder::class);
        $user = $this->passenger();

        $this->actingAs($user)->postJson(route('rides.intercity'), [
            'pickup_point' => 'الشعلة',
            'dropoff_point' => 'البساتين',
            'pickup_lat' => 25.4410,
            'pickup_lng' => 30.5480,
            'dropoff_lat' => 25.4390,
            'dropoff_lng' => 30.5520,
            'confirmed' => 'accepted',
        ])->assertStatus(422);

        $this->assertSame(0, Ride::count());
    }
}
