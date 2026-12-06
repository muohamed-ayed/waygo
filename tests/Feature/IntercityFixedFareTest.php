<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Bargaining is for in-city rides. Between centers and villages the fare is fixed. */
class IntercityFixedFareTest extends TestCase
{
    use RefreshDatabase;

    public function test_there_is_no_offer_route_on_the_intercity_booking_path(): void
    {
        foreach (['intercity.offer', 'intercity.offer.accept', 'intercity.offer.decline', 'admin.intercity.offer.respond'] as $name) {
            $this->assertFalse(Route::has($name), $name . ' must not exist');
        }
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'intercity') || str_starts_with($route->uri(), 'captain/trips')) {
                $this->assertStringNotContainsString('offer', $route->uri());
            }
        }
    }

    public function test_the_trip_page_has_no_offer_control_and_shows_the_fixed_price(): void
    {
        $a = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.48, 'lng' => 28.97, 'is_active' => true, 'sort_order' => 1]);
        $b = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.43, 'lng' => 30.55, 'is_active' => true, 'sort_order' => 2]);
        $route = IntercityRoute::create(['from_station_id' => $a->id, 'to_station_id' => $b->id, 'official_fare_egp' => 114, 'seat_price_egp' => 114, 'duration_minutes' => 180, 'is_active' => true, 'waypoints' => []]);
        $trip = Trip::create(['route_id' => $route->id, 'station_id' => $a->id, 'vehicle_type' => 'regular', 'capacity' => 14, 'seats_taken' => 0, 'seat_price_egp' => 114, 'booking_fee_egp' => 15, 'status' => 'boarding', 'departs_at' => now()->addHour()]);
        $rider = User::factory()->create(['role' => 'passenger', 'phone_verified_at' => now()]);

        $this->actingAs($rider)->get(route('intercity.trip', $trip))->assertOk()
            ->assertDontSee('عرضك بالسعر')->assertDontSee('wg-offer')->assertDontSee('السوم')
            ->assertSee('114');
    }
}
