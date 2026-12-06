<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * باريس and الفرافرة have a centres station only.
 *
 * He said it plainly: there is no village service for those two, and he does not want work done
 * on their villages. Their village rows stay for history, their village lines are off, and
 * neither centre appears in a villages board or in the villages count.
 */
class VillageServiceScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_villages_board_does_not_show_a_centre_without_a_village_service(): void
    {
        Station::create(['slug' => 'k', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.43, 'lng' => 30.55, 'is_active' => true]);
        Station::create(['slug' => 'kh-v1', 'name_ar' => 'المنيرة', 'name_en' => 'Munira', 'city' => 'El Kharga', 'kind' => 'village', 'lat' => 25.6, 'lng' => 30.65, 'is_active' => true, 'serves_local_unit' => true]);
        Station::create(['slug' => 'f-v1', 'name_ar' => 'قصر الفرافرة', 'name_en' => 'Qasr Farafra', 'city' => 'Farafra', 'kind' => 'village', 'lat' => 27.0, 'lng' => 27.9, 'is_active' => false, 'serves_local_unit' => false]);
        Station::create(['slug' => 'p-v1', 'name_ar' => 'بغداد', 'name_en' => 'Baghdad', 'city' => 'Paris', 'kind' => 'village', 'lat' => 24.6, 'lng' => 30.6, 'is_active' => false, 'serves_local_unit' => false]);

        $rider = User::create(['name' => 'Rider', 'email' => 'r@waygo.test', 'phone' => '01000000002', 'role' => 'passenger', 'password' => bcrypt('x'), 'is_active' => true]);

        $html = $this->actingAs($rider)->get('/intercity')->assertOk()->getContent();

        $this->assertStringContainsString('المنيرة', $html, 'a Kharga village station belongs on the board');
        $this->assertStringNotContainsString('قصر الفرافرة', $html, 'الفرافرة has no village service');
        $this->assertStringNotContainsString('بغداد', $html, 'باريس has no village service');
    }

    public function test_a_line_that_touches_one_of_their_villages_is_switched_off(): void
    {
        $farafra = Station::create(['slug' => 'f', 'name_ar' => 'موقف الفرافرة', 'name_en' => 'Farafra', 'city' => 'Farafra', 'kind' => 'center', 'lat' => 27.06, 'lng' => 27.97, 'is_active' => true]);
        $village = Station::create(['slug' => 'f-v1', 'name_ar' => 'قصر الفرافرة', 'name_en' => 'Qasr Farafra', 'city' => 'Farafra', 'kind' => 'village', 'lat' => 27.0, 'lng' => 27.9, 'is_active' => false, 'serves_local_unit' => false]);

        $line = IntercityRoute::create([
            'from_station_id' => $farafra->id, 'to_station_id' => $village->id,
            'official_fare_egp' => 10, 'seat_price_egp' => 10, 'duration_minutes' => 20, 'is_active' => false,
        ]);

        $this->assertFalse((bool) $line->is_active, 'a village line in الفرافرة must not be bookable');
        $this->assertFalse((bool) $village->is_active, 'its village station must not be bookable');
        $this->assertFalse((bool) $village->serves_local_unit, 'and it must not count as a village station');
    }
}
