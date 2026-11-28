<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_ride_splits_fare_between_platform_and_driver(): void
    {
        PlatformSetting::create(['id' => 1, 'base_fare_egp' => 20, 'per_km_egp' => 18, 'minimum_fare_egp' => 30, 'commission_rate' => 15]);
        $driver = User::factory()->create(['role' => 'driver', 'city' => 'El Kharga', 'verification_status' => 'approved', 'is_online' => true, 'current_lat' => 25.4, 'current_lng' => 30.5, 'location_updated_at' => now()]);
        $ride = Ride::create(['user_id' => User::factory()->create(['role' => 'passenger'])->id, 'city' => 'El Kharga', 'pickup_point' => 'A', 'dropoff_point' => 'B', 'pickup_lat' => 25.4, 'pickup_lng' => 30.5, 'dropoff_lat' => 25.41, 'dropoff_lng' => 30.51, 'distance_km' => 5, 'fare_egp' => 200, 'payment_method' => 'cash', 'status' => 'pending']);

        $this->actingAs($driver)->patch(route('rides.status', $ride), ['status' => 'accepted'])->assertRedirect();
        $this->actingAs($driver)->patch(route('rides.status', $ride), ['status' => 'completed'])->assertRedirect();

        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'status' => 'completed', 'platform_fee_egp' => 30, 'driver_earnings_egp' => 170, 'commission_rate' => 15]);
    }

    public function test_driver_location_is_available_only_to_trip_participants(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver', 'verification_status' => 'approved']);
        $other = User::factory()->create(['role' => 'passenger']);
        $ride = Ride::create(['user_id' => $passenger->id, 'driver_id' => $driver->id, 'city' => 'El Kharga', 'pickup_point' => 'A', 'dropoff_point' => 'B', 'pickup_lat' => 25.4, 'pickup_lng' => 30.5, 'dropoff_lat' => 25.41, 'dropoff_lng' => 30.51, 'distance_km' => 5, 'fare_egp' => 100, 'payment_method' => 'cash', 'status' => 'accepted']);

        $this->actingAs($other)->getJson(route('rides.tracking', $ride))->assertForbidden();
        $this->actingAs($passenger)->getJson(route('rides.tracking', $ride))->assertOk();
    }
}
