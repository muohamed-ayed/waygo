<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function gateway(): PaymentGateway
    {
        return match (config('payments.driver')) {
            default => new SimulatedGateway(),
        };
    }

    public function create(User $user, string $purpose, string $method, float $amount, ?Ride $ride = null): PaymentTransaction
    {
        return PaymentTransaction::create([
            'reference' => 'WG' . strtoupper(Str::random(10)),
            'user_id' => $user->id,
            'purpose' => $purpose,
            'ride_id' => $ride?->id,
            'method' => $method,
            'driver' => $this->gateway()->name(),
            'amount_egp' => round($amount, 2),
            'status' => $method === 'apple' ? 'awaiting_approval' : 'pending',
            'stage' => $method === 'apple' ? 'sheet' : 'start',
        ]);
    }

    public function advance(PaymentTransaction $tx, Request $request): PaymentTransaction
    {
        $error = null;
        $out = DB::transaction(function () use ($tx, $request, &$error) {
            $locked = PaymentTransaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isOpen()) {
                return $locked;
            }
            $result = $this->gateway()->advance($locked, $request);
            if (isset($result['error'])) {
                $locked->update(['attempts' => $result['attempts'] ?? $locked->attempts]);
                $error = $result['error'];

                return $locked;
            }
            $status = $result['status'] ?? $locked->status;
            $locked->fill(array_intersect_key($result, array_flip(['stage', 'payer_hint', 'failure_reason', 'attempts'])));
            $locked->status = $status;
            if ($status === 'paid') {
                $locked->paid_at = now();
                $locked->stage = 'done';
                $this->settle($locked);
            } elseif ($status === 'failed') {
                $locked->stage = 'done';
            }
            $locked->save();

            return $locked;
        });
        if ($error) {
            throw \Illuminate\Validation\ValidationException::withMessages($error);
        }

        return $out;
    }

    private function settle(PaymentTransaction $tx): void
    {
        if ($tx->purpose === 'membership') {
            $user = User::whereKey($tx->user_id)->lockForUpdate()->first();
            if ($user) {
                app(\App\Services\MembershipService::class)->issue($user, (float) $tx->amount_egp);
            }

            return;
        }

        if ($tx->purpose === 'wallet_topup') {
            $user = User::whereKey($tx->user_id)->lockForUpdate()->first();
            // The balance is not mass-assignable on User, so it is set through forceFill like everywhere else.
            $user->forceFill(['wallet_balance_egp' => round((float) $user->wallet_balance_egp + (float) $tx->amount_egp, 2)])->save();
        }
    }

    public function refundRide(Ride $ride): void
    {
        DB::transaction(function () use ($ride) {
            $tx = PaymentTransaction::where('ride_id', $ride->id)->where('purpose', 'ride')->where('status', 'paid')->lockForUpdate()->first();
            if (! $tx || $ride->status !== 'cancelled') {
                return;
            }
            $user = User::whereKey($tx->user_id)->lockForUpdate()->first();
            $back = max(0, (float) $tx->amount_egp - (float) ($ride->cancel_fee_egp ?? 0));
            $user->forceFill(['wallet_balance_egp' => round((float) $user->wallet_balance_egp + $back, 2)])->save();
            $tx->update(['status' => 'refunded', 'refunded_at' => now()]);
        });
    }
}
