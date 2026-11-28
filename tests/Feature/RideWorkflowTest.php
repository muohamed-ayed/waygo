<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RideWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_passenger_can_create_a_ride_with_server_calculated_fare(): void
    {
        Http::fake(['*' => Http::response(['code' => 'NoRoute'], 200)]); // OSRM down -> honest estimate

        $passenger = User::factory()->create([
            'role' => 'passenger',
            'city' => 'El Kharga',
        ]);

        $response = $this->actingAs($passenger)->postJson(route('rides.store'), [
            'city' => 'El Kharga',
            'pickup_point' => 'نقطة الانطلاق',
            'dropoff_point' => 'الوجهة',
            'pickup_lat' => 25.4342,
            'pickup_lng' => 30.5429,
            'dropoff_lat' => 25.4400,
            'dropoff_lng' => 30.5500,
            'payment_method' => 'cash',
        ]);

        $response->assertCreated()
            ->assertJsonPath('ride.status', 'pending');

        $this->assertDatabaseHas('rides', [
            'user_id' => $passenger->id,
            'city' => 'El Kharga',
            'status' => 'pending',
            'payment_method' => 'cash',
        ]);

        $ride = Ride::firstOrFail();
        $this->assertGreaterThan(0, (float) $ride->distance_km);
        $this->assertGreaterThanOrEqual(20, (float) $ride->fare_egp);
    }

    public function test_unapproved_driver_cannot_accept_a_ride(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'city' => 'El Kharga',
            'verification_status' => 'pending',
        ]);
        $ride = $this->makeRide();

        $this->actingAs($driver)
            ->patch(route('rides.status', $ride), ['status' => 'accepted'])
            ->assertForbidden();

        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'status' => 'pending', 'driver_id' => null]);
    }

    public function test_approved_driver_can_accept_only_a_ride_in_their_city(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'city' => 'El Kharga',
            'verification_status' => 'approved',
            'is_online' => true,
            'current_lat' => 25.44,
            'current_lng' => 30.54,
            'location_updated_at' => now(),
        ]);
        $ride = $this->makeRide();

        $this->actingAs($driver)
            ->patch(route('rides.status', $ride), ['status' => 'accepted'])
            ->assertRedirect();

        $this->assertDatabaseHas('rides', [
            'id' => $ride->id,
            'status' => 'accepted',
            'driver_id' => $driver->id,
        ]);
    }

    public function test_driver_cannot_accept_a_ride_from_another_city(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'city' => 'Dakhla',
            'verification_status' => 'approved',
            'is_online' => true,
            'current_lat' => 25.44,
            'current_lng' => 30.54,
            'location_updated_at' => now(),
        ]);
        $ride = $this->makeRide();

        $this->actingAs($driver)
            ->patch(route('rides.status', $ride), ['status' => 'accepted'])
            ->assertForbidden();

        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'status' => 'pending']);
    }

    public function test_passenger_can_cancel_only_their_own_pending_ride(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $otherPassenger = User::factory()->create(['role' => 'passenger']);
        $ride = $this->makeRide($passenger);
        $otherRide = $this->makeRide($otherPassenger);

        $this->actingAs($passenger)
            ->patch(route('rides.status', $ride), ['status' => 'cancelled'])
            ->assertRedirect();

        $this->patch(route('rides.status', $otherRide), ['status' => 'cancelled'])
            ->assertForbidden();

        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('rides', ['id' => $otherRide->id, 'status' => 'pending']);
    }

    private function makeRide(?User $passenger = null): Ride
    {
        $passenger ??= User::factory()->create([
            'role' => 'passenger',
            'city' => 'El Kharga',
        ]);

        return Ride::create([
            'user_id' => $passenger->id,
            'city' => 'El Kharga',
            'pickup_point' => 'نقطة الانطلاق',
            'dropoff_point' => 'الوجهة',
            'pickup_lat' => 25.4342,
            'pickup_lng' => 30.5429,
            'dropoff_lat' => 25.4400,
            'dropoff_lng' => 30.5500,
            'distance_km' => 1.2,
            'fare_egp' => 33,
            'payment_method' => 'cash',
            'status' => 'pending',
        ]);
    }
}
