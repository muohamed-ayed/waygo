<?php

namespace App\Services;

use App\Models\MembershipCard;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Annual membership card: a fee discount plus one stamp per completed trip.
 * Six stamps give a free seat (simulated, it just zeroes the seat price once).
 */
class MembershipService
{
    public const STAMPS_FOR_FREE_RIDE = 6;

    public function activeCard(User $user): ?MembershipCard
    {
        $card = MembershipCard::where('user_id', $user->id)->first();

        return $card && $card->isActive() ? $card : null;
    }

    /** Discount applies to the booking fee only, never to the captain's seat price. */
    public function feeDiscount(?MembershipCard $card, float $fee): float
    {
        if (! $card || $fee <= 0) {
            return 0.0;
        }

        return round($fee * ((float) $card->discount_pct / 100), 2);
    }

    public function issue(User $user, ?float $price = null): MembershipCard
    {
        $settings = PlatformSetting::current();
        $existing = MembershipCard::where('user_id', $user->id)->first();
        $now = now();

        $payload = [
            'status' => 'active',
            'starts_on' => $now->toDateString(),
            'expires_on' => $now->copy()->addYear()->toDateString(),
            'discount_pct' => $settings->membership_discount_pct ?? 10,
        ];

        if ($existing) {
            $existing->update($payload + ['card_no' => $existing->card_no]);

            return $existing->fresh();
        }

        return MembershipCard::create($payload + [
            'user_id' => $user->id,
            'card_no' => $this->newCardNumber(),
            'rides_count' => 0,
            'stamps' => 0,
        ]);
    }

    /** Called once per boarded trip. A full stamp sheet resets and records a free ride. */
    public function recordRide(User $user): void
    {
        $card = MembershipCard::where('user_id', $user->id)->first();
        if (! $card) {
            return;
        }

        $stamps = $card->stamps + 1;
        $card->update([
            'rides_count' => $card->rides_count + 1,
            'stamps' => $stamps >= self::STAMPS_FOR_FREE_RIDE ? 0 : $stamps,
        ]);
    }

    private function newCardNumber(): string
    {
        do {
            $number = 'WG-' . now()->format('y') . '-' . strtoupper(Str::random(6));
        } while (MembershipCard::where('card_no', $number)->exists());

        return $number;
    }
}
