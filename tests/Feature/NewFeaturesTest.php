<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function users(): array
    {
        return [
            User::factory()->create(['role' => 'admin', 'verification_status' => 'approved']),
            User::factory()->create(['role' => 'driver', 'city' => 'El Kharga', 'verification_status' => 'approved']),
            User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']),
        ];
    }

    private function ride(User $pax, ?User $driver, array $x = []): Ride
    {
        return Ride::create(array_merge([
            'user_id' => $pax->id, 'driver_id' => $driver?->id, 'city' => 'El Kharga', 'pickup_point' => 'A', 'dropoff_point' => 'B',
            'pickup_lat' => 25.4342, 'pickup_lng' => 30.5429, 'dropoff_lat' => 25.44, 'dropoff_lng' => 30.55,
            'status' => 'completed', 'fare_egp' => 50, 'driver_earnings_egp' => 42.5, 'completed_at' => now(), 'payment_method' => 'cash',
        ], $x));
    }

    public function test_saved_places_crud_and_ownership(): void
    {
        [, $drv, $pax] = $this->users();
        $other = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
        $r = $this->actingAs($pax)->postJson(route('places.saved.store'), ['label' => 'البيت', 'lat' => 25.44, 'lng' => 30.55, 'icon' => 'fa-house'])->assertCreated();
        $id = $r->json('place.id');
        $this->actingAs($pax)->getJson(route('places.saved'))->assertOk()->assertJsonCount(1, 'places');
        $this->actingAs($other)->deleteJson(route('places.saved.destroy', $id))->assertForbidden();
        $this->actingAs($drv)->getJson(route('places.saved'))->assertForbidden();
        $this->actingAs($pax)->postJson(route('places.saved.store'), ['label' => 'x', 'lat' => 90, 'lng' => 30])->assertUnprocessable();
        $this->actingAs($pax)->deleteJson(route('places.saved.destroy', $id))->assertOk();
        $this->assertDatabaseCount('saved_places', 0);
    }

    public function test_cancel_reason_is_stored(): void
    {
        [, , $pax] = $this->users();
        $ride = $this->ride($pax, null, ['status' => 'pending', 'completed_at' => null]);
        $this->actingAs($pax)->patchJson(route('rides.status', $ride), ['status' => 'cancelled', 'cancel_reason' => 'too_long'])->assertSuccessful();
        $this->assertSame('too_long', $ride->fresh()->cancel_reason);
        $r2 = $this->ride($pax, null, ['status' => 'pending', 'completed_at' => null]);
        $this->actingAs($pax)->patchJson(route('rides.status', $r2), ['status' => 'cancelled', 'cancel_reason' => 'nonsense'])->assertUnprocessable();
    }

    public function test_tip_cash_is_recorded_and_wallet_tip_moves_money(): void
    {
        [, $drv, $pax] = $this->users();
        $cash = $this->ride($pax, $drv);
        $this->actingAs($pax)->post(route('rides.rating', $cash), ['rating' => 5, 'tip_egp' => 10])->assertRedirect();
        $this->assertEquals(10, (float) $cash->fresh()->tip_egp);

        $pax->forceFill(['wallet_balance_egp' => 100])->save();
        $wallet = $this->ride($pax, $drv, ['payment_method' => 'wallet']);
        $this->actingAs($pax)->post(route('rides.rating', $wallet), ['rating' => 4, 'tip_egp' => 20])->assertRedirect();
        $this->assertEquals(80, (float) $pax->fresh()->wallet_balance_egp);
        $this->assertEquals(20, (float) $drv->fresh()->wallet_balance_egp);

        $poor = $this->ride($pax, $drv, ['payment_method' => 'wallet']);
        $pax->forceFill(['wallet_balance_egp' => 1])->save();
        $this->actingAs($pax)->post(route('rides.rating', $poor), ['rating' => 5, 'tip_egp' => 20])->assertRedirect();
        $this->assertEquals(0, (float) $poor->fresh()->tip_egp);
        $this->assertEquals(1, (float) $pax->fresh()->wallet_balance_egp);
    }

    public function test_support_ticket_flow(): void
    {
        [$admin, $drv, $pax] = $this->users();
        $ride = $this->ride($pax, $drv);
        $this->actingAs($pax)->get(route('support.index'))->assertOk();
        $this->actingAs($pax)->post(route('support.store'), ['category' => 'fare', 'subject' => 'الأجرة', 'message' => 'الأجرة غلط يا جماعة', 'ride_id' => $ride->id])->assertRedirect();
        $other = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
        $this->actingAs($other)->post(route('support.store'), ['category' => 'fare', 'subject' => 'x', 'message' => 'مش رحلتي أصلاً', 'ride_id' => $ride->id])->assertForbidden();
        $t = SupportTicket::first();
        $this->actingAs($admin)->get(route('support.index'))->assertOk()->assertSee('الأجرة');
        $this->actingAs($pax)->post(route('support.reply', $t), ['admin_reply' => 'x', 'status' => 'resolved'])->assertForbidden();
        $this->actingAs($admin)->post(route('support.reply', $t), ['admin_reply' => 'تم تعديل الأجرة', 'status' => 'resolved'])->assertRedirect();
        $this->assertSame('resolved', $t->fresh()->status);
        $this->assertSame(1, $pax->notifications()->count());
        $this->actingAs($pax)->get(route('support.index'))->assertSee('تم تعديل الأجرة');
    }

    public function test_captain_earnings_and_demand_zones(): void
    {
        [, $drv, $pax] = $this->users();
        $this->ride($pax, $drv, ['tip_egp' => 5]);
        $this->ride($pax, null, ['status' => 'pending', 'completed_at' => null]);
        $this->actingAs($drv)->get(route('driver.earnings'))->assertOk()->assertSee('47.50');
        $this->actingAs($drv)->getJson(route('driver.demand'))->assertOk()->assertJsonPath('zones.0.count', 2);
        $this->actingAs($pax)->get(route('driver.earnings'))->assertForbidden();
        $this->actingAs($pax)->getJson(route('driver.demand'))->assertForbidden();
    }

    public function test_admin_reports_and_csv(): void
    {
        [$admin, $drv, $pax] = $this->users();
        $this->ride($pax, $drv, ['pickup_point' => '=HYPERLINK("x")']);
        $this->actingAs($admin)->get(route('admin.reports'))->assertOk();
        $csv = $this->actingAs($admin)->get(route('admin.reports', ['format' => 'csv']));
        $csv->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $body);
        $this->actingAs($pax)->get(route('admin.reports'))->assertForbidden();
    }

    public function test_go_there_destination_survives_login(): void
    {
        $pax = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'password' => bcrypt('secret-pass-1')]);
        $dest = route('rides.index', ['dest' => '25.44,30.56,ميدان الساعة']);
        $this->get($dest)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $pax->email, 'password' => 'secret-pass-1'])->assertRedirect($dest);
    }

    public function test_passenger_page_prefills_destination(): void
    {
        [, , $pax] = $this->users();
        $this->actingAs($pax)->get(route('rides.index', ['dest' => '25.44,30.56,ميدان الساعة']))->assertOk()->assertSee('const PREFILL =', false)->assertSee('25.44', false)->assertSee('savePlaceBtn', false);
    }
}
