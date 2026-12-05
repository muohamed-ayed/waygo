<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FullJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function body(array $x = []): array
    {
        return array_merge([
            'city' => 'El Kharga', 'pickup_point' => 'A', 'dropoff_point' => 'B',
            'pickup_lat' => 25.4342, 'pickup_lng' => 30.5429, 'dropoff_lat' => 25.44, 'dropoff_lng' => 30.55,
        ], $x);
    }

    public function test_full_journey_every_ride_type_promo_wallet_chat_rating_share(): void
    {
        Http::fake(['*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 5000, 'duration' => 600,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[30.55, 25.44], [30.56, 25.45]]]]]], 200)]);
        $this->seed(ZoneSeeder::class);

        $admin = User::factory()->create(['role' => 'admin', 'verification_status' => 'approved']);
        $driver = User::factory()->create(['role' => 'driver', 'city' => 'El Kharga', 'verification_status' => 'pending',
            'date_of_birth' => '1990-01-01', 'id_front_path' => 'a.jpg', 'id_back_path' => 'b.jpg',
            'license_document_path' => 'c.jpg', 'avatar_path' => 'd.jpg']);
        $pax = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);

        // admin reviews documents then approves
        foreach (['front', 'back', 'license', 'avatar'] as $side) {
            $r = $this->actingAs($admin)->get(route('admin.drivers.documents', [$driver, $side]));
            $this->assertContains($r->status(), [200, 404], "doc $side status " . $r->status());
        }
        $this->actingAs($admin)->get(route('rides.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.drivers.approve', $driver->id))->assertRedirect();
        $this->assertSame('approved', $driver->fresh()->verification_status);

        // promo creation
        $this->actingAs($admin)->post(route('admin.promos.store'), ['code' => 'test20', 'type' => 'percent', 'value' => 20])->assertRedirect();
        $this->actingAs($admin)->put(route('admin.pricing.update'), ['base_fare_egp' => 10, 'per_km_egp' => 5, 'minimum_fare_egp' => 20, 'commission_rate' => 15, 'cancellation_fee_egp' => 10])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.demo.toggle'))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.demo.toggle'))->assertRedirect();
        $this->actingAs($admin)->getJson(route('admin.snapshot'))->assertOk();
        $this->actingAs($admin)->getJson(route('admin.fleet'))->assertOk();
        $this->actingAs($admin)->getJson(route('admin.zones'))->assertOk();

        $driver->refresh();
        $this->actingAs($driver)->postJson(route('driver.location'), ['lat' => 25.44, 'lng' => 30.55, 'online' => true])->assertOk();
        $this->actingAs($driver)->patchJson(route('driver.online'), ['online' => true])->assertOk();

        // passenger pages, wallet, nearby
        $this->actingAs($pax)->get(route('rides.index'))->assertOk();
        $this->actingAs($pax)->get(route('wallet'))->assertOk();
        $this->actingAs($pax)->post(route('wallet.topup'), ['amount' => 200])->assertRedirect();
        $this->assertEquals(200, (float) $pax->fresh()->wallet_balance_egp);
        $this->actingAs($pax)->postJson(route('passenger.location'), ['lat' => 25.4342, 'lng' => 30.5429])->assertSuccessful();
        $this->actingAs($pax)->getJson(route('passenger.captains'))->assertOk();
        $this->actingAs($pax)->postJson(route('rides.route'), ['pickup_lat' => 25.4342, 'pickup_lng' => 30.5429, 'dropoff_lat' => 25.44, 'dropoff_lng' => 30.55, 'promo_code' => 'TEST20'])->assertOk()->assertJsonStructure(['fare_egp']);

        $fares = [];
        foreach (array_keys(config('waygo.ride_types')) as $type) {
            $res = $this->actingAs($pax)->postJson(route('rides.store'), $this->body(['ride_type' => $type]));
            $res->assertCreated();
            $ride = Ride::find($res->json('ride.id'));
            $fares[$type] = (float) $ride->fare_egp;
            $this->actingAs($pax)->patchJson(route('rides.status', $ride), ['status' => 'cancelled'])->assertSuccessful();
        }
        fwrite(STDERR, "\nFARES: " . json_encode($fares) . "\n");

        // promo + wallet ride
        $res = $this->actingAs($pax)->postJson(route('rides.store'), $this->body(['ride_type' => 'comfort', 'promo_code' => 'TEST20', 'payment_method' => 'wallet']));
        $res->assertCreated();
        $ride = Ride::find($res->json('ride.id'));
        $this->assertGreaterThan(0, (float) $ride->discount_egp);

        // driver feed, accept
        $this->actingAs($driver)->getJson(route('driver.feed'))->assertOk()->assertJsonFragment(['id' => $ride->id]);
        $this->actingAs($driver)->patchJson(route('rides.status', $ride), ['status' => 'accepted'])->assertSuccessful();
        $this->assertSame($driver->id, $ride->fresh()->driver_id);

        // pages with active ride
        $this->actingAs($pax)->get(route('rides.index'))->assertOk();
        $this->actingAs($driver)->get(route('rides.index'))->assertOk();
        $this->actingAs($pax)->getJson(route('rides.tracking', $ride))->assertOk();
        $this->actingAs($driver)->getJson(route('rides.leg', $ride))->assertOk();

        // chat
        $this->actingAs($pax)->postJson(route('rides.messages.store', $ride), ['body' => 'hello'])->assertOk();
        $this->actingAs($driver)->postJson(route('rides.messages.store', $ride), ['body' => 'on my way'])->assertOk();
        $this->actingAs($pax)->getJson(route('rides.messages', $ride))->assertOk()->assertJsonCount(2, 'messages');

        // share
        // Removed from the product at the user's request.
        $this->actingAs($admin)->getJson(route('admin.snapshot'))->assertOk();
        $this->get(route('share.view', $ride->fresh()->share_token))->assertOk();
        $this->getJson(route('share.data', $ride->fresh()->share_token))->assertOk()->assertJsonPath('status', 'accepted');

        // stages, complete
        $this->actingAs($driver)->patchJson(route('rides.stage', $ride), ['action' => 'arrived'])->assertSuccessful();
        $this->actingAs($driver)->patchJson(route('rides.stage', $ride), ['action' => 'started'])->assertSuccessful();
        $this->actingAs($driver)->patchJson(route('rides.status', $ride), ['status' => 'completed'])->assertSuccessful();
        $pax->refresh();
        fwrite(STDERR, "WALLET after: {$pax->wallet_balance_egp} fare {$ride->fresh()->fare_egp} driver_wallet/earn: " . json_encode($ride->fresh()->only(['commission_egp', 'driver_earning_egp', 'platform_fee_egp'])) . "\n");

        // rating both ways, receipt, history
        $this->actingAs($pax)->post(route('rides.rating', $ride), ['rating' => 5, 'comment' => 'ok'])->assertRedirect();
        $this->actingAs($driver)->post(route('rides.rating', $ride), ['rating' => 4])->assertRedirect();
        $this->actingAs($pax)->get(route('rides.receipt', $ride))->assertOk();
        $this->actingAs($driver)->get(route('rides.receipt', $ride))->assertOk();
        $this->actingAs($pax)->get(route('rides.index'))->assertOk();
        $this->actingAs($driver)->get(route('rides.index'))->assertOk();
        $this->actingAs($admin)->get(route('rides.index'))->assertOk();
        $this->actingAs($admin)->get(route('rides.receipt', $ride))->assertOk();

        // cancel fee after accept
        $r2 = Ride::find($this->actingAs($pax)->postJson(route('rides.store'), $this->body())->json('ride.id'));
        $this->actingAs($driver)->patchJson(route('rides.status', $r2), ['status' => 'accepted'])->assertSuccessful();
        $before = (float) $pax->fresh()->wallet_balance_egp;
        $this->actingAs($pax)->patchJson(route('rides.status', $r2), ['status' => 'cancelled'])->assertSuccessful();
        fwrite(STDERR, "cancel fee fields: " . json_encode($r2->fresh()->only(['status', 'cancel_fee_egp'])) . "\n");
        $this->actingAs($pax)->get(route('rides.index'))->assertOk();

        // locale + assistant
        $this->get(route('locale.switch', 'en'))->assertRedirect();
        $this->actingAs($pax)->withSession(['locale' => 'en'])->get(route('rides.index'))->assertOk();
        $this->actingAs($admin)->withSession(['locale' => 'en'])->get(route('rides.index'))->assertOk();
        $this->actingAs($driver)->withSession(['locale' => 'en'])->get(route('rides.index'))->assertOk();
        $this->actingAs($pax)->get(route('profile.show'))->assertOk();
        $this->actingAs($pax)->get(route('settings'))->assertOk();
        $this->actingAs($pax)->postJson(route('assistant.ask'), ['message' => 'كم سعر الرحلة؟'])->assertOk();
    }
}
