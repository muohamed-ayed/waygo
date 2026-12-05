<?php

namespace Tests\Feature;

use App\Models\FareOffer;
use App\Models\IntercityRoute;
use App\Models\PlatformSetting;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * An Arabic keyboard types ٠١٢٣٤٥٦٧٨٩. A price or a phone number typed that way is the
 * same number to the person, so the app must read it as one instead of refusing it.
 */
class ArabicDigitsTest extends TestCase
{
    use RefreshDatabase;

    private function trip(): Trip
    {
        $from = Station::create([
            'slug' => 'digits-mut', 'name_ar' => 'موط', 'name_en' => 'Mut', 'city' => 'Dakhla',
            'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1,
        ]);
        $to = Station::create([
            'slug' => 'digits-kharga', 'name_ar' => 'الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga',
            'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2,
        ]);

        $route = IntercityRoute::create([
            'from_station_id' => $from->id,
            'to_station_id' => $to->id,
            'official_fare_egp' => 114,
            'seat_price_egp' => 114,
            'min_fare_egp' => 97,
            'max_fare_egp' => 114,
            'distance_km' => 185,
            'duration_minutes' => 180,
            'is_active' => true,
        ]);

        return Trip::create([
            'route_id' => $route->id,
            'station_id' => $from->id,
            'vehicle_type' => 'regular',
            'capacity' => 14,
            'seats_taken' => 0,
            'seat_price_egp' => 114,
            'booking_fee_egp' => 15,
            'status' => 'boarding',
            'departs_at' => now()->addHour(),
        ]);
    }

    private function rider(): User
    {
        return User::factory()->create([
            'role' => 'passenger',
            'email' => 'digits' . uniqid() . '@test.local',
            'phone' => '01000009999',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
    }

    public function test_an_offer_typed_in_arabic_digits_is_read_as_a_number(): void
    {
        PlatformSetting::current()->update(['negotiation_enabled' => true, 'negotiation_auto_accept' => true]);
        $trip = $this->trip();
        $rider = $this->rider();

        $response = $this->actingAs($rider)->post(route('intercity.offer', $trip), ['offered_egp' => '٩٨']);

        $response->assertRedirect();
        $this->assertDatabaseHas('fare_offers', [
            'trip_id' => $trip->id,
            'user_id' => $rider->id,
            'status' => 'accepted',
        ]);
        $this->assertEquals(98, (float) FareOffer::where('trip_id', $trip->id)->first()->offered_egp);
    }

    public function test_an_offer_typed_in_persian_digits_is_read_as_a_number(): void
    {
        PlatformSetting::current()->update(['negotiation_enabled' => true, 'negotiation_auto_accept' => true]);
        $trip = $this->trip();
        $rider = $this->rider();

        $this->actingAs($rider)->post(route('intercity.offer', $trip), ['offered_egp' => '۱۰۰'])->assertRedirect();

        $this->assertEquals(100, (float) FareOffer::where('trip_id', $trip->id)->first()->offered_egp);
    }

    public function test_a_phone_typed_in_arabic_digits_is_stored_as_ascii(): void
    {
        $user = $this->rider();

        $this->actingAs($user)->put(route('profile.update'), [
            'form_type' => 'profile',
            'name' => 'اسم تجريبي',
            'phone' => '٠١٠٠٠٠٠٩٩٩٨',
            'city' => 'El Kharga',
        ])->assertRedirect();

        $this->assertSame('01000009998', $user->fresh()->phone);
    }

    public function test_arabic_words_are_left_untouched(): void
    {
        $user = $this->rider();

        $this->actingAs($user)->put(route('profile.update'), [
            'form_type' => 'profile',
            'name' => 'محمد ٢',
            'phone' => '01000009999',
            'city' => 'El Kharga',
        ])->assertRedirect();

        // The name is text the person wrote; only the number is a number.
        $this->assertSame('محمد ٢', $user->fresh()->name);
    }
}
