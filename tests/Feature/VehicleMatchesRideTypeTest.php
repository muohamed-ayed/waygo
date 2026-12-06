<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A car captain can never be given a scooter trip, and a scooter captain can never be given a car trip.
 * The rule lives in the model, so matching, assignment and seeding all read the same answer.
 */
class VehicleMatchesRideTypeTest extends TestCase
{
    use RefreshDatabase;

    private function captain(string $vehicle): User
    {
        return User::factory()->create([
            'role' => 'driver', 'city' => 'El Kharga', 'vehicle_type' => $vehicle,
            'verification_status' => 'approved', 'is_online' => true,
            'current_lat' => 25.4420, 'current_lng' => 30.5480, 'location_updated_at' => now(),
        ]);
    }

    private function rider(): User
    {
        return User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'phone' => '01000000222']);
    }

    private function ride(string $type): Ride
    {
        return Ride::create([
            'user_id' => $this->rider()->id, 'city' => 'El Kharga', 'status' => 'pending',
            'ride_type' => $type, 'pickup_point' => 'أ', 'dropoff_point' => 'ب',
            'pickup_lat' => 25.4420, 'pickup_lng' => 30.5480, 'dropoff_lat' => 25.4500, 'dropoff_lng' => 30.5600,
            'distance_km' => 1.3, 'fare_egp' => 20, 'is_demo' => false,
        ]);
    }

    public function test_the_rule_itself(): void
    {
        $this->assertTrue(Ride::servedBy('economy', 'car'));
        $this->assertTrue(Ride::servedBy('comfort', 'car'));
        $this->assertTrue(Ride::servedBy('xl', 'car'));
        $this->assertTrue(Ride::servedBy('motorcycle', 'scooter'));
        $this->assertFalse(Ride::servedBy('motorcycle', 'car'));
        $this->assertFalse(Ride::servedBy('economy', 'scooter'));
    }

    public function test_a_car_captain_cannot_accept_a_scooter_trip(): void
    {
        $car = $this->captain('car');
        $ride = $this->ride('motorcycle');

        $this->actingAs($car)->patchJson('/rides/' . $ride->id . '/status', ['status' => 'accepted'])->assertStatus(403);

        $this->assertNull($ride->fresh()->driver_id, 'a car captain must never be assigned a scooter trip');
    }

    public function test_a_scooter_captain_cannot_accept_a_car_trip(): void
    {
        $scooter = $this->captain('scooter');
        $ride = $this->ride('economy');

        $this->actingAs($scooter)->patchJson('/rides/' . $ride->id . '/status', ['status' => 'accepted'])->assertStatus(403);

        $this->assertNull($ride->fresh()->driver_id);
    }

    public function test_the_matching_lists_only_the_types_his_vehicle_serves(): void
    {
        $this->assertSame(['economy', 'comfort', 'xl'], Ride::typesForVehicle('car'));
        $this->assertSame(['motorcycle'], Ride::typesForVehicle('scooter'));

        $this->ride('motorcycle');
        $carRide = $this->ride('economy');

        // The captain feed narrows to these types in SQL, so a scooter trip can never be offered to a car captain.
        $visible = Ride::whereIn('ride_type', Ride::typesForVehicle('car'))->pluck('id')->all();
        $this->assertContains($carRide->id, $visible);
        $this->assertCount(1, $visible, 'only the car trip is visible to a car captain');
    }
}
