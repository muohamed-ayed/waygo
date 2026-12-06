<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A captain picks a kind at sign-up; the kind decides the station, the vehicle and the console. */
class CaptainKindRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Station $center;
    private Station $village;
    private Station $balat;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->center = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.48, 'lng' => 28.97, 'is_active' => true, 'sort_order' => 1]);
        $this->village = Station::create(['slug' => 'rashda', 'name_ar' => 'موقف راشدة', 'name_en' => 'Rashda', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.5, 'lng' => 29.0, 'is_active' => true, 'sort_order' => 2]);
        $this->balat = Station::create(['slug' => 'balat-station', 'name_ar' => 'بلاط', 'name_en' => 'Balat', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.56, 'lng' => 29.26, 'is_active' => true, 'sort_order' => 3]);
    }

    private function payload(array $extra = []): array
    {
        static $n = 0;
        $n++;
        return array_merge([
            'name' => 'كابتن اختبار', 'email' => "cap{$n}@example.test", 'password' => 'Str0ng-Pass!2026', 'password_confirmation' => 'Str0ng-Pass!2026',
            'role' => 'driver', 'accepted_terms' => '1', 'date_of_birth' => '1990-01-01', 'city' => 'Dakhla',
            'phone' => '01012345' . str_pad((string) $n, 3, '0', STR_PAD_LEFT), 'national_id' => '2900101' . str_pad((string) $n, 7, '0', STR_PAD_LEFT),
            'driving_license' => 'L-123', 'vehicle_details' => 'لادا بيضاء',
            'id_front' => UploadedFile::fake()->image('a.jpg'), 'id_back' => UploadedFile::fake()->image('b.jpg'), 'license_document' => UploadedFile::fake()->image('c.jpg'),
        ], $extra);
    }

    public function test_the_form_offers_the_kinds_and_only_real_stations(): void
    {
        $this->get('/register')->assertOk()
            ->assertSee('كابتن مدينة')->assertSee('كابتن موقف المراكز')->assertSee('كابتن موقف القرى')
            ->assertSee('موقف موط')->assertSee('موقف راشدة')->assertSee('بلاط');
    }

    public function test_a_city_captain_registers_with_a_vehicle_type_and_no_station(): void
    {
        $this->post('/register', $this->payload(['captain_kind' => 'city', 'vehicle_type' => 'scooter', 'home_station_id' => $this->center->id]))->assertSessionHasNoErrors();
        $u = User::where('role', 'driver')->latest('id')->first();
        $this->assertSame('city', $u->captain_kind);
        $this->assertSame('scooter', $u->vehicle_type);
        $this->assertNull($u->home_station_id);
        $this->assertSame('pending', $u->verification_status);
    }

    public function test_a_city_captain_needs_a_valid_vehicle_type(): void
    {
        $this->post('/register', $this->payload(['captain_kind' => 'city', 'vehicle_type' => 'microbus']))->assertSessionHasErrors('vehicle_type');
    }

    public function test_a_centers_station_captain_gets_a_microbus_and_his_station(): void
    {
        $this->post('/register', $this->payload(['captain_kind' => 'centers_station', 'home_station_id' => $this->center->id, 'vehicle_type' => 'car']))->assertSessionHasNoErrors();
        $u = User::where('role', 'driver')->latest('id')->first();
        $this->assertSame('centers_station', $u->captain_kind);
        $this->assertSame('microbus', $u->vehicle_type);
        $this->assertSame($this->center->id, $u->home_station_id);
    }

    public function test_a_villages_station_captain_gets_a_microbus_and_his_station(): void
    {
        $this->post('/register', $this->payload(['captain_kind' => 'villages_station', 'home_station_id' => $this->village->id]))->assertSessionHasNoErrors();
        $u = User::where('role', 'driver')->latest('id')->first();
        $this->assertSame('villages_station', $u->captain_kind);
        $this->assertSame('microbus', $u->vehicle_type);
        $this->assertSame($this->village->id, $u->home_station_id);
    }

    public function test_balat_is_a_village_station_and_a_villages_captain_can_pick_it(): void
    {
        $this->assertSame('village', $this->balat->kind);
        $this->post('/register', $this->payload(['captain_kind' => 'villages_station', 'home_station_id' => $this->balat->id]))->assertSessionHasNoErrors();
        $this->assertSame($this->balat->id, User::where('role', 'driver')->latest('id')->first()->home_station_id);
        $this->post('/logout');
        $this->post('/register', $this->payload(['captain_kind' => 'centers_station', 'home_station_id' => $this->balat->id]))->assertSessionHasErrors('home_station_id');
    }

    public function test_a_station_captain_without_a_station_is_rejected(): void
    {
        $this->post('/register', $this->payload(['captain_kind' => 'centers_station']))->assertSessionHasErrors('home_station_id');
        $this->post('/register', $this->payload(['captain_kind' => 'villages_station']))->assertSessionHasErrors('home_station_id');
        $this->assertSame(0, User::where('role', 'driver')->count());
    }

    public function test_a_station_of_the_wrong_kind_is_rejected(): void
    {
        $this->post('/register', $this->payload(['captain_kind' => 'centers_station', 'home_station_id' => $this->village->id]))->assertSessionHasErrors('home_station_id');
        $this->post('/register', $this->payload(['captain_kind' => 'villages_station', 'home_station_id' => $this->center->id]))->assertSessionHasErrors('home_station_id');
    }

    public function test_a_driver_must_choose_a_kind_and_a_rider_is_unaffected(): void
    {
        $this->post('/register', $this->payload())->assertSessionHasErrors('captain_kind');
        $this->post('/register', ['name' => 'راكب', 'email' => 'rider@example.test', 'password' => 'Str0ng-Pass!2026', 'password_confirmation' => 'Str0ng-Pass!2026',
            'role' => 'passenger', 'accepted_terms' => '1', 'date_of_birth' => '1995-01-01', 'city' => 'Dakhla', 'phone' => '01099999999'])->assertSessionHasNoErrors();
        $this->assertNull(User::where('email', 'rider@example.test')->first()->captain_kind);
    }

    public function test_each_approved_kind_lands_on_its_own_console(): void
    {
        $city = User::factory()->create(['role' => 'driver', 'verification_status' => 'approved', 'captain_kind' => 'city', 'vehicle_type' => 'car']);
        $centers = User::factory()->create(['role' => 'driver', 'verification_status' => 'approved', 'captain_kind' => 'centers_station', 'vehicle_type' => 'microbus', 'home_station_id' => $this->center->id]);
        $villages = User::factory()->create(['role' => 'driver', 'verification_status' => 'approved', 'captain_kind' => 'villages_station', 'vehicle_type' => 'microbus', 'home_station_id' => $this->village->id]);

        $this->actingAs($city)->get('/dashboard')->assertRedirect(route('rides.index'));
        $this->actingAs($centers)->get('/dashboard')->assertRedirect(route('captain.trips'));
        $this->actingAs($villages)->get('/dashboard')->assertRedirect(route('captain.trips'));
    }

    public function test_login_sends_each_kind_to_its_console(): void
    {
        $pw = bcrypt('secret-pass');
        $city = User::factory()->create(['role' => 'driver', 'captain_kind' => 'city', 'phone' => '01000000091', 'password' => $pw]);
        $st = User::factory()->create(['role' => 'driver', 'captain_kind' => 'centers_station', 'home_station_id' => $this->center->id, 'phone' => '01000000092', 'password' => $pw]);

        $this->post('/login', ['login' => $city->phone, 'password' => 'secret-pass'])->assertRedirect(route('rides.index', absolute: false));
        $this->post('/logout');
        $this->post('/login', ['login' => $st->phone, 'password' => 'secret-pass'])->assertRedirect(route('captain.trips', absolute: false));
    }

    public function test_a_station_captain_sees_and_queues_only_at_his_own_station(): void
    {
        $other = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.43, 'lng' => 30.55, 'is_active' => true, 'sort_order' => 4]);
        $cap = User::factory()->create(['role' => 'driver', 'verification_status' => 'approved', 'captain_kind' => 'centers_station', 'vehicle_type' => 'microbus', 'home_station_id' => $this->center->id]);

        $this->actingAs($cap)->get(route('captain.trips'))->assertOk()->assertSee('موقف موط')->assertDontSee('موقف الخارجة');
        $this->actingAs($cap)->post(route('captain.queue.join', $other->slug))->assertForbidden();
        $this->actingAs($cap)->post(route('captain.queue.join', $this->center->slug))->assertRedirect();
    }
}
