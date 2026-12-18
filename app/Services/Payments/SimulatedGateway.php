<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Http\Request;

class SimulatedGateway implements PaymentGateway
{
    /** The name of the gateway. */
    public function name(): string
    {
        return 'simulated';
    }

    /** Advances a transaction for the method it was paid with. */
    public function advance(PaymentTransaction $tx, Request $request): array
    {
        return match ($tx->method) {
            'vodafone' => $this->vodafone($tx, $request),
            'instapay' => $this->instapay($tx, $request),
            'apple' => $this->apple($tx, $request),
            default => $this->card($tx, $request),
        };
    }

    /** The Vodafone Cash steps. */
    private function vodafone(PaymentTransaction $tx, Request $request): array
    {
        if ($tx->stage === 'start') {
            $request->merge(['wallet_number' => \App\Support\Phone::normalize($request->input('wallet_number'))]);
            $d = $request->validate(['wallet_number' => ['required', 'regex:/^01[0125][0-9]{8}$/']]);

            return ['status' => 'awaiting_otp', 'stage' => 'otp', 'payer_hint' => '*******' . substr($d['wallet_number'], -3)];
        }
        $d = $request->validate(['otp' => ['required', 'digits:6']]);
        if (hash_equals((string) config('payments.demo_otp'), $d['otp'])) {
            return ['status' => 'paid'];
        }
        if ($tx->attempts + 1 >= 3) {
            return ['status' => 'failed', 'failure_reason' => 'otp_attempts', 'attempts' => $tx->attempts + 1];
        }

        return ['error' => ['otp' => 'رمز التحقق غير صحيح، حاول مرة أخرى.'], 'attempts' => $tx->attempts + 1];
    }

    /** The InstaPay steps. */
    private function instapay(PaymentTransaction $tx, Request $request): array
    {
        if ($tx->stage === 'start') {
            if (! str_contains((string) $request->input('ipa'), '@')) {
                $request->merge(['ipa' => \App\Support\Phone::normalize($request->input('ipa'))]);
            }
            $d = $request->validate(['ipa' => ['required', 'string', 'min:5', 'max:40', 'regex:/^[A-Za-z0-9._-]+@[A-Za-z]+$|^01[0125][0-9]{8}$/']]);

            return ['status' => 'awaiting_approval', 'stage' => 'approve', 'payer_hint' => substr($d['ipa'], 0, 3) . '***'];
        }
        $d = $request->validate(['decision' => ['required', 'in:approve,decline']]);

        return $d['decision'] === 'approve' ? ['status' => 'paid'] : ['status' => 'failed', 'failure_reason' => 'declined_by_payer'];
    }

    /** The Apple Pay steps. */
    private function apple(PaymentTransaction $tx, Request $request): array
    {
        $d = $request->validate(['decision' => ['required', 'in:confirm,cancel']]);

        return $d['decision'] === 'confirm'
            ? ['status' => 'paid', 'payer_hint' => 'Apple Pay']
            : ['status' => 'failed', 'failure_reason' => 'cancelled_by_payer'];
    }

    /** The card steps, which this build never reaches with card data. */
    private function card(PaymentTransaction $tx, Request $request): array
    {
        /* This build takes no card data at all. A payment that reaches here without card fields
           is the rider's own wallet or a cash settlement, and the receipt has to say that:
           "card (no details)" was neither a method nor the truth. */
        if (! $request->filled('card_number') && ! $request->filled('expiry') && ! $request->filled('cvc')) {
            $label = match ($tx->method) {
                'wallet' => 'المحفظة',
                'cash' => 'كاش',
                default => (string) (config('payments.methods.' . $tx->method . '.ar') ?? ''),
            };

            return ['status' => 'paid', 'payer_hint' => $label];
        }
        $d = $request->validate([
            'card_number' => ['required', 'regex:/^[0-9 ]{13,23}$/'],
            'expiry' => ['required', 'regex:/^(0[1-9]|1[0-2])\/[0-9]{2}$/'],
            'cvc' => ['required', 'digits_between:3,4'],
        ]);
        $digits = preg_replace('/\D/', '', $d['card_number']);
        $hint = '**** ' . substr($digits, -4);
        if ($digits === config('payments.declined_card')) {
            return ['status' => 'failed', 'failure_reason' => 'card_declined', 'payer_hint' => $hint];
        }

        return ['status' => 'paid', 'payer_hint' => $hint];
    }
}
