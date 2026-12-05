<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Services\EtaService;
use App\Services\SeatBookingService;
use App\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** ETA maths and the adaptive location write. */
class TripEtaTest extends TestCase
{
    use RefreshDatabase;

    private function scenario(): array
    {
        $mut = Station::create(['slug' => 'mut', 'name_ar' => 'موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1]);
        $kharga = Station::create(['slug' => 'kharga', 'name_ar' => 'الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2]);

        $route = IntercityRoute::create([
            'from_station_id' => $mut->id, 'to_station_id' => $kharga->id,
            'official_fare_egp' => 114, 'seat_price_egp' => 114, 'duration_minutes' => 180, 'is_active' => true,
            'waypoints' => [
                ['name' => 'الشيخ والي', 'lat' => 25.50, 'lng' => 29.03, 'minutes' => 20],
                ['name' => 'الشيخ مفتاح', 'lat' => 25.505, 'lng' => 29.08, 'minutes' => 35],
                ['name' => 'تنيدة', 'lat' => 25.52, 'lng' => 29.13, 'minutes' => 50],
                ['name' => 'بلاط', 'lat' => 25.56, 'lng' => 29.26, 'minutes' => 90],
            ],
        ]);

        $trip = Trip::create([
            'route_id' => $route->id, 'station_id' => $mut->id, 'vehicle_type' => 'regular',
            'capacity' => 14, 'seats_taken' => 0, 'seat_price_egp' => 114, 'booking_fee_egp' => 15,
            'status' => 'boarding', 'departs_at' => now()->addHour(),
        ]);

        return [$trip, $route];
    }

    private function rider(): User
    {
        return User::factory()->create(['role' => 'passenger', 'email_verified_at' => now(), 'phone_verified_at' => now()]);
    }

    public function test_eta_is_null_before_the_car_moves(): void
    {
        [$trip] = $this->scenario();
        $booking = app(SeatBookingService::class)->book($trip, $this->rider());

        $this->assertNull(app(EtaService::class)->forBooking($trip, $booking));
    }

    public function test_eta_counts_the_remaining_line_plus_one_stop_per_earlier_rider(): void
    {
        [$trip] = $this->scenario();
        $service = app(SeatBookingService::class);

        $early = $service->book($trip, $this->rider(), ['pickup_kind' => 'route_point', 'pickup_label' => 'تنيدة', 'pickup_lat' => 25.52, 'pickup_lng' => 29.13, 'pickup_sequence' => 3]);
        $late = $service->book($trip, $this->rider(), ['pickup_kind' => 'route_point', 'pickup_label' => 'بلاط', 'pickup_lat' => 25.56, 'pickup_lng' => 29.26, 'pickup_sequence' => 4]);

        $trip->update(['status' => 'departed', 'departed_at' => now(), 'current_lat' => 25.4897, 'current_lng' => 28.9795]);

        $eta = app(EtaService::class);

        $this->assertSame(50, $eta->forBooking($trip->fresh(), $early), 'Teneida is 50 minutes from the start');
        $this->assertSame(93, $eta->forBooking($trip->fresh(), $late), '90 minutes + one earlier route stop x 3');
        $this->assertSame(180, $eta->toDestination($trip->fresh()));
    }

    public function test_arrival_is_reported_when_the_car_is_within_the_radius(): void
    {
        [$trip] = $this->scenario();
        $booking = app(SeatBookingService::class)->book($trip, $this->rider(), [
            'pickup_kind' => 'route_point', 'pickup_label' => 'بلاط', 'pickup_lat' => 25.56, 'pickup_lng' => 29.26, 'pickup_sequence' => 4,
        ]);

        $trip->update(['status' => 'departed', 'current_lat' => 25.5601, 'current_lng' => 29.2601]);

        $eta = app(EtaService::class);
        $this->assertTrue($eta->isAtPoint($trip->fresh(), $booking));
        $this->assertSame(0, $eta->forBooking($trip->fresh(), $booking));
    }

    public function test_location_writes_are_skipped_when_nothing_changed(): void
    {
        [$trip] = $this->scenario();
        $trips = app(TripService::class);

        $first = $trips->updateLocation($trip, 25.4897, 28.9795, true);
        $this->assertTrue($first['saved']);
        $this->assertSame(45, $first['interval'], 'boarding cars are asked every 45 seconds');

        $same = $trips->updateLocation($trip->fresh(), 25.4897, 28.9795, false);
        $this->assertFalse($same['saved'], 'a parked car does not rewrite the row');
        $this->assertSame(1, $trip->fresh()->location_sequence);

        // Same place again, now 40 seconds later: still nothing new to store.
        $this->travel(40)->seconds();
        $still = $trips->updateLocation($trip->fresh(), 25.4898, 28.9796, false);
        $this->assertFalse($still['saved'], 'a few metres is below the write threshold');

        $moved = $trips->updateLocation($trip->fresh(), 25.5100, 29.1000, false);
        $this->assertTrue($moved['saved']);
        $this->assertSame(2, $trip->fresh()->location_sequence);
    }

    public function test_location_updates_stop_after_the_trip_ends(): void
    {
        [$trip] = $this->scenario();
        $trip->update(['status' => 'arrived', 'arrived_at' => now()]);

        $result = app(TripService::class)->updateLocation($trip->fresh(), 25.44, 30.55);

        $this->assertFalse($result['saved']);
        $this->assertSame(0, $result['interval'], 'a zero interval tells the browser to stop pinging');
    }

    public function test_departure_notifies_the_state_and_is_idempotent(): void
    {
        [$trip] = $this->scenario();
        $trips = app(TripService::class);

        $trips->depart($trip);
        $this->assertSame('departed', $trip->fresh()->status);

        $this->expectException(\App\Exceptions\SeatBookingException::class);
        $trips->depart($trip->fresh());
    }
}
