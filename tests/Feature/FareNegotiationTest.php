<?php

namespace Tests\Feature;

use App\Exceptions\FareOfferException;
use App\Models\IntercityRoute;
use App\Models\PlatformSetting;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Services\FareNegotiationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Negotiation: band rules, one counter round, auto-accept for the demo, and a frozen price. */
class FareNegotiationTest extends TestCase
{
    use RefreshDatabase;

    private function rider(): User
    {
        return User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
    }

    private function trip(float $price = 114, ?float $min = 90, ?float $max = 114): Trip
    {
        $from = Station::create(['name_ar' => 'الخارجة', 'name_en' => 'Kharga', 'slug' => 'kharga-t-' . uniqid(), 'kind' => 'station', 'city' => 'El Kharga', 'lat' => 25.45, 'lng' => 30.55, 'is_active' => true]);
        $to = Station::create(['name_ar' => 'الداخلة', 'name_en' => 'Dakhla', 'slug' => 'dakhla-t-' . uniqid(), 'kind' => 'station', 'city' => 'Dakhla', 'lat' => 25.5, 'lng' => 28.98, 'is_active' => true]);
        $route = IntercityRoute::create([
            'from_station_id' => $from->id, 'to_station_id' => $to->id,
            'official_fare_egp' => 114, 'seat_price_egp' => $price,
            'min_fare_egp' => $min, 'max_fare_egp' => $max,
            'distance_km' => 190, 'duration_minutes' => 180, 'is_active' => true,
        ]);
        $captain = User::factory()->create(['role' => 'driver', 'captain_kind' => 'city', 'vehicle_type' => 'microbus']);

        return Trip::create([
            'route_id' => $route->id, 'station_id' => $from->id, 'captain_id' => $captain->id,
            'vehicle_type' => 'microbus', 'capacity' => 14, 'seats_taken' => 0,
            'seat_price_egp' => $price, 'booking_fee_egp' => 15,
            'status' => 'scheduled', 'departs_at' => now()->addHours(2),
        ]);
    }

    public function test_an_offer_outside_the_band_is_refused(): void
    {
        $this->expectException(FareOfferException::class);
        app(FareNegotiationService::class)->offer($this->trip(), $this->rider(), 50);
    }

    public function test_a_line_without_a_band_does_not_negotiate(): void
    {
        $this->expectException(FareOfferException::class);
        app(FareNegotiationService::class)->offer($this->trip(114, null, null), $this->rider(), 100);
    }

    public function test_auto_accept_settles_an_offer_inside_the_band_at_once(): void
    {
        PlatformSetting::current()->update(['negotiation_enabled' => true, 'negotiation_auto_accept' => true]);
        $trip = $this->trip();
        $rider = $this->rider();

        $offer = app(FareNegotiationService::class)->offer($trip, $rider, 100);

        $this->assertSame('accepted', $offer->status);
        $this->assertSame(100.0, (float) $offer->final_egp);
        $this->assertSame(100.0, app(FareNegotiationService::class)->agreedPrice($trip, $rider));
    }

    public function test_manual_mode_allows_exactly_one_counter_round(): void
    {
        PlatformSetting::current()->update(['negotiation_enabled' => true, 'negotiation_auto_accept' => false]);
        $fares = app(FareNegotiationService::class);
        $trip = $this->trip();
        $rider = $this->rider();

        $offer = $fares->offer($trip, $rider, 95);
        $this->assertSame('pending', $offer->status);

        $countered = $fares->counter($offer, 105);
        $this->assertSame('countered', $countered->status);
        $this->assertSame(105.0, $countered->askingEgp());

        $this->expectException(FareOfferException::class);
        $fares->counter($countered, 110);
    }

    public function test_a_countered_offer_cannot_be_replaced_by_a_new_offer(): void
    {
        PlatformSetting::current()->update(['negotiation_enabled' => true, 'negotiation_auto_accept' => false]);
        $fares = app(FareNegotiationService::class);
        $trip = $this->trip();
        $rider = $this->rider();

        $offer = $fares->offer($trip, $rider, 95);
        $fares->counter($offer, 105);

        $this->expectException(FareOfferException::class);
        $fares->offer($trip, $rider, 96);
    }

    public function test_the_agreed_price_is_what_the_booking_keeps(): void
    {
        PlatformSetting::current()->update(['negotiation_enabled' => true, 'negotiation_auto_accept' => true]);
        $trip = $this->trip();
        $rider = $this->rider();

        app(FareNegotiationService::class)->offer($trip, $rider, 100);

        $this->actingAs($rider)->post(route('intercity.book', $trip), ['pickup_kind' => 'station'])
            ->assertRedirect(route('intercity.bookings'));

        $booking = $trip->bookings()->where('user_id', $rider->id)->first();
        $this->assertNotNull($booking);
        $this->assertSame(100.0, (float) $booking->seat_price_egp);
        $this->assertSame(115.0, (float) $booking->seat_price_egp + (float) $booking->fee_egp);
        $this->assertSame(57.5, (float) $booking->deposit_egp);
    }

    public function test_a_rider_only_sees_their_own_offer_state_on_the_trip_page(): void
    {
        PlatformSetting::current()->update(['negotiation_enabled' => true, 'negotiation_auto_accept' => false]);
        $trip = $this->trip();
        $mine = $this->rider();
        $other = $this->rider();

        app(FareNegotiationService::class)->offer($trip, $other, 95);

        $this->actingAs($mine)->get(route('intercity.trip', $trip))
            ->assertOk()
            ->assertSee('السوم على السعر')
            ->assertDontSee('مستني رد الكابتن');
    }
}
