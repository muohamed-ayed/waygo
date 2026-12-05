<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulatedPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private function pax(): User
    {
        return User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'wallet_balance_egp' => 0]);
    }

    private function start(User $u, string $method, int $amount = 100): string
    {
        $this->actingAs($u)->post(route('pay.topup'), ['amount' => $amount, 'method' => $method])->assertRedirect();

        return PaymentTransaction::where('user_id', $u->id)->latest('id')->value('reference');
    }

    public function test_vodafone_cash_needs_valid_number_then_correct_otp(): void
    {
        $u = $this->pax();
        $ref = $this->start($u, 'vodafone');
        $this->actingAs($u)->post(route('pay.advance', $ref), ['wallet_number' => '12345'])->assertSessionHasErrors('wallet_number');
        $this->actingAs($u)->post(route('pay.advance', $ref), ['wallet_number' => '01012345678'])->assertRedirect(route('pay.show', $ref));
        $this->assertSame('awaiting_otp', PaymentTransaction::where('reference', $ref)->value('status'));
        $this->actingAs($u)->post(route('pay.advance', $ref), ['otp' => '000000'])->assertSessionHasErrors('otp');
        $this->assertEquals(0, $u->fresh()->wallet_balance_egp);
        $this->actingAs($u)->post(route('pay.advance', $ref), ['otp' => config('payments.demo_otp')])->assertRedirect(route('pay.receipt', $ref));
        $this->assertSame('paid', PaymentTransaction::where('reference', $ref)->value('status'));
        $this->assertEquals(100, $u->fresh()->wallet_balance_egp);
    }

    public function test_three_wrong_otps_fail_the_payment_without_crediting(): void
    {
        $u = $this->pax();
        $ref = $this->start($u, 'vodafone');
        $this->actingAs($u)->post(route('pay.advance', $ref), ['wallet_number' => '01112345678']);
        foreach ([1, 2, 3] as $i) {
            $this->actingAs($u)->post(route('pay.advance', $ref), ['otp' => '111111']);
        }
        $this->assertSame('failed', PaymentTransaction::where('reference', $ref)->value('status'));
        $this->assertEquals(0, $u->fresh()->wallet_balance_egp);
    }

    public function test_instapay_approve_and_decline(): void
    {
        $u = $this->pax();
        $ref = $this->start($u, "instapay", 100);
        $this->actingAs($u)->post(route('pay.advance', $ref), ['ipa' => 'ahmed@instapay']);
        $this->actingAs($u)->post(route('pay.advance', $ref), ['decision' => 'approve']);
        $this->assertEquals(100, $u->fresh()->wallet_balance_egp);
        $ref2 = $this->start($u, "instapay", 100);
        $this->actingAs($u)->post(route('pay.advance', $ref2), ['ipa' => 'ahmed@instapay']);
        $this->actingAs($u)->post(route('pay.advance', $ref2), ['decision' => 'decline']);
        $this->assertSame('failed', PaymentTransaction::where('reference', $ref2)->value('status'));
        $this->assertEquals(100, $u->fresh()->wallet_balance_egp);
    }

    public function test_apple_pay_confirm_and_cancel(): void
    {
        $u = $this->pax();
        $ref = $this->start($u, 'apple');
        $this->actingAs($u)->post(route('pay.advance', $ref), ['decision' => 'cancel']);
        $this->assertSame('failed', PaymentTransaction::where('reference', $ref)->value('status'));
        $this->assertEquals(0, $u->fresh()->wallet_balance_egp);
    }

    public function test_card_success_declined_and_no_double_credit(): void
    {
        $u = $this->pax();
        $ref = $this->start($u, 'card');
        $card = ['card_number' => '4242 4242 4242 4242', 'expiry' => '12/30', 'cvc' => '123'];
        $this->actingAs($u)->post(route('pay.advance', $ref), $card);
        $this->actingAs($u)->post(route('pay.advance', $ref), $card);
        $this->assertEquals(100, $u->fresh()->wallet_balance_egp);
        $this->assertStringNotContainsString('4242 4242', json_encode(PaymentTransaction::where('reference', $ref)->first()->toArray()));
        $ref2 = $this->start($u, 'card');
        $this->actingAs($u)->post(route('pay.advance', $ref2), ['card_number' => '4000 0000 0000 0002'] + $card);
        $this->assertSame('failed', PaymentTransaction::where('reference', $ref2)->value('status'));
        $this->assertEquals(100, $u->fresh()->wallet_balance_egp);
    }

    public function test_only_the_owner_can_open_a_payment_and_admin_sees_the_list(): void
    {
        $u = $this->pax();
        $other = $this->pax();
        $ref = $this->start($u, 'apple');
        $this->actingAs($other)->get(route('pay.show', $ref))->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin', 'verification_status' => 'approved']);
        $this->actingAs($admin)->get(route('admin.payments'))->assertOk()->assertSee($ref);
        $this->actingAs($u)->get(route('admin.payments'))->assertForbidden();
    }

    public function test_ride_paid_online_is_refunded_to_wallet_when_cancelled(): void
    {
        $u = $this->pax();
        $r = $this->actingAs($u)->postJson(route('rides.store'), [
            'city' => 'El Kharga', 'pickup_point' => 'A', 'dropoff_point' => 'B',
            'pickup_lat' => 25.4342, 'pickup_lng' => 30.5429, 'dropoff_lat' => 25.4400, 'dropoff_lng' => 30.5500,
            'payment_method' => 'apple', 'ride_type' => 'economy',
        ]);
        $r->assertCreated();
        $this->assertNotEmpty($r->json('pay_url'));
        $ride = Ride::find($r->json('ride.id'));
        $ref = PaymentTransaction::where('ride_id', $ride->id)->value('reference');
        $this->actingAs($u)->post(route('pay.advance', $ref), ['decision' => 'confirm']);
        $this->assertSame('paid', PaymentTransaction::where('reference', $ref)->value('status'));
        $this->actingAs($u)->patchJson(route('rides.status', $ride), ['status' => 'cancelled'])->assertOk();
        $this->assertSame('refunded', PaymentTransaction::where('reference', $ref)->value('status'));
        $this->assertGreaterThan(0, (float) $u->fresh()->wallet_balance_egp);
    }

    public function test_demo_marker_can_be_turned_off(): void
    {
        $u = $this->pax();
        $ref = $this->start($u, 'card');
        $this->actingAs($u)->get(route('pay.show', $ref))->assertSee('pay-demo', false);
        config(['payments.show_demo_marker' => false]);
        $this->actingAs($u)->get(route('pay.show', $ref))->assertDontSee('<span class="pay-demo"', false);
    }
}
