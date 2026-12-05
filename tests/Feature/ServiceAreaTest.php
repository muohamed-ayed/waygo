<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ServiceAreaTest extends TestCase
{
    use RefreshDatabase;

    private function passenger(): User
    {
        $this->seed(ZoneSeeder::class);
        Http::fake(['*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 5000, 'duration' => 400, 'geometry' => ['type' => 'LineString', 'coordinates' => [[30.55, 25.44], [30.57, 25.46]]]]]], 200)]);

        return User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
    }

    public function test_estimate_rejects_points_outside_the_new_valley(): void
    {
        $p = $this->passenger();

        $this->actingAs($p)->postJson(route('rides.route'), [
            'pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 30.04, 'dropoff_lng' => 31.23,
        ])->assertStatus(422)->assertJsonValidationErrors('dropoff_lat');

        $this->actingAs($p)->postJson(route('rides.route'), [
            'pickup_lat' => 30.04, 'pickup_lng' => 31.23, 'dropoff_lat' => 25.46, 'dropoff_lng' => 30.57,
        ])->assertStatus(422)->assertJsonValidationErrors('pickup_lat');
    }

    public function test_estimate_flags_a_trip_to_another_markaz_as_not_same_markaz(): void
    {
        $p = $this->passenger();

        $this->actingAs($p)->postJson(route('rides.route'), [
            'pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 25.7, 'dropoff_lng' => 28.87,
        ])->assertOk()->assertJsonPath('markaz.same', false);
    }

    public function test_regular_ride_to_qasr_from_kharga_is_rejected(): void
    {
        $p = $this->passenger();

        $this->actingAs($p)->postJson(route('rides.store'), [
            'city' => 'El Kharga', 'pickup_point' => 'أ', 'dropoff_point' => 'القصر',
            'pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 25.7, 'dropoff_lng' => 28.87, 'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonValidationErrors('dropoff_lat');

        $this->assertDatabaseCount('rides', 0);
    }

    public function test_regular_ride_to_cairo_is_rejected(): void
    {
        $p = $this->passenger();

        $this->actingAs($p)->postJson(route('rides.store'), [
            'city' => 'El Kharga', 'pickup_point' => 'أ', 'dropoff_point' => 'القاهرة',
            'pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 30.04, 'dropoff_lng' => 31.23, 'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonValidationErrors('dropoff_lat');

        $this->assertDatabaseCount('rides', 0);
    }

    public function test_intercity_request_outside_the_governorate_is_rejected(): void
    {
        $p = $this->passenger();

        $this->actingAs($p)->postJson(route('rides.intercity'), [
            'pickup_point' => 'أ', 'dropoff_point' => 'القاهرة',
            'pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 30.04, 'dropoff_lng' => 31.23, 'confirmed' => 'accepted',
        ])->assertStatus(422)->assertJsonValidationErrors('dropoff_lat');

        $this->assertDatabaseCount('rides', 0);
    }
}
