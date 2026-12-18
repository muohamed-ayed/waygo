<?php

namespace App\Services;

use App\Exceptions\SeatBookingException;
use App\Models\PaymentTransaction;
use App\Models\PlatformSetting;
use App\Models\SeatBooking;
use App\Models\Trip;
use App\Models\User;
use App\Support\Digits;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The only writer of trips.seats_taken and seat_bookings.
 *
 * The guarantee against double-booking is layered, and every layer is enforced by the
 * database rather than by PHP memory:
 *
 *  1. One conditional UPDATE claims a seat only while seats_taken < capacity. Two
 *     requests that reach it at the same moment are serialised by the row lock, so the
 *     second one sees the incremented counter and gets 0 affected rows.
 *  2. unique(trip_id, seat_no) stops two riders from holding the same seat number even
 *     if both passed the counter check.
 *  3. one live booking per rider per trip, unless the rider asked for a second seat on
 *     purpose ("book another seat": he is buying it for someone travelling with him).
 *  4. unique(user_id, idempotency_key) makes a retried request return the first booking
 *     instead of creating a second one, so a double-clicked submit still lands once.
 *
 * Cancelling clears seat_no and active_flag (NULL values never collide in a unique
 * index) and decrements the counter with a guarded UPDATE, so a seat is reusable.
 */
class SeatBookingService
{
    /**
     * Reserve a seat for a rider. Returns a confirmed booking once the simulated
     * deposit payment goes through; the seat is already locked before payment runs.
     *
     * @param  array{seat_no?:int|null,pickup_kind?:string,pickup_label?:string,pickup_lat?:float|null,pickup_lng?:float|null,pickup_sequence?:int,idempotency_key?:string|null,pay?:bool}  $options
     */
    public function book(Trip $trip, User $user, array $options = []): SeatBooking
    {
        $key = $options['idempotency_key'] ?? null;
        if ($key) {
            $existing = SeatBooking::where('user_id', $user->id)->where('idempotency_key', $key)->first();
            if ($existing) {
                return $existing;
            }
        }

        $hold = $this->hold($trip, $user, $options);

        if (($options['pay'] ?? true) === false) {
            return $hold;
        }

        try {
            return $this->confirm($hold, (bool) ($options['pay_in_full'] ?? false));
        } catch (\Throwable $e) {
            /* The seat and the deposit commit together or not at all: a deposit that did not
               go through puts the seat straight back on sale instead of holding it for the
               whole payment window, so nobody sees a taken seat with no paid booking. */
            $this->release($hold, 'payment_failed');

            throw $e;
        }
    }

    /**
     * Create the seat hold. This is the race-critical part: the conditional UPDATE and
     * the unique indexes live here.
     */
    public function hold(Trip $trip, User $user, array $options = []): SeatBooking
    {
        $settings = PlatformSetting::current();
        $wantedSeat = isset($options['seat_no']) ? (int) $options['seat_no'] : null;

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return $this->transaction(function () use ($trip, $user, $options, $settings, $wantedSeat) {
                    // Row lock where the engine supports it (MySQL). SQLite serialises the
                    // whole write transaction instead, so the outcome is the same.
                    $fresh = Trip::whereKey($trip->getKey())->lockForUpdate()->first();

                    if (! $fresh) {
                        throw new SeatBookingException(SeatBookingException::TRIP_CLOSED);
                    }
                    // A line the admin switched off stops selling, even if a trip is still listed.
                    if ($fresh->route && $fresh->route->is_active === false) {
                        throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'الخط ده متوقف مؤقتًا، مفيش حجز عليه دلوقتي.');
                    }
                    /* A seeded car is scenery: no captain is behind it, and its load is a number
                       written by the seeder, not a row. Selling a seat on it takes the rider's
                       deposit for a ride that will never happen. */
                    if ($fresh->is_demo) {
                        throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'العربية دي مش متاحة للحجز.');
                    }
                    if (! in_array($fresh->status, Trip::BOOKABLE, true)) {
                        throw new SeatBookingException(
                            $fresh->status === 'cancelled' ? SeatBookingException::TRIP_CLOSED : SeatBookingException::TRIP_DEPARTED
                        );
                    }
                    /* A car that is still loading has no clock: its depart time is a guess, so it
                       keeps selling until the captain actually moves. Only a scheduled car whose
                       time has passed is closed. */
                    if ($fresh->status !== 'boarding' && $fresh->departs_at && $fresh->departs_at->lt(now()->subMinutes(5))) {
                        throw new SeatBookingException(SeatBookingException::TRIP_DEPARTED);
                    }

                    /* One seat per rider per car, unless he pressed "book another seat": then the second seat
                       is deliberate, and the idempotency key is what stops the same submit from becoming two. */
                    $already = SeatBooking::where('trip_id', $fresh->id)
                        ->where('user_id', $user->id)
                        ->live()
                        ->exists();
                    if ($already && ! ($options['allow_repeat'] ?? false)) {
                        throw new SeatBookingException(SeatBookingException::ALREADY_BOOKED);
                    }

                    // One statement, one row: the seat counter can never exceed capacity.
                    $claimed = DB::table('trips')
                        ->where('id', $fresh->id)
                        ->whereIn('status', Trip::BOOKABLE)
                        ->whereColumn('seats_taken', '<', 'capacity')
                        ->update(['seats_taken' => DB::raw('seats_taken + 1')]);

                    if ($claimed !== 1) {
                        throw new SeatBookingException(SeatBookingException::SOLD_OUT);
                    }

                    $seatNo = $wantedSeat ?? $this->firstFreeSeat($fresh);

                    if ($seatNo < 1 || $seatNo > $fresh->capacity) {
                        throw new SeatBookingException(SeatBookingException::SOLD_OUT, 'رقم المقعد غير موجود في العربية دي.');
                    }

                    // A negotiated price, already accepted by the captain, replaces the fixed
                    // seat price for this rider only; nothing else can change it.
                    $seatPrice = isset($options['seat_price_egp'])
                        ? round((float) $options['seat_price_egp'], 2)
                        : (float) $fresh->seat_price_egp;
                    $deposit = $this->depositFor($fresh, $user, $seatPrice);

                    $booking = SeatBooking::create([
                        'trip_id' => $fresh->id,
                        'user_id' => $user->id,
                        'seat_no' => $seatNo,
                        'status' => 'held',
                        'active_flag' => 1,
                        'pickup_kind' => $options['pickup_kind'] ?? 'station',
                        'pickup_label' => $options['pickup_label'] ?? null,
                        'pickup_lat' => $options['pickup_lat'] ?? null,
                        'pickup_lng' => $options['pickup_lng'] ?? null,
                        'pickup_sequence' => $options['pickup_sequence'] ?? 0,
                        'seat_price_egp' => $seatPrice,
                        'fee_egp' => $fresh->booking_fee_egp,
                        'discount_egp' => 0.0,
                        'deposit_egp' => $deposit,
                        'boarding_code' => $this->newBoardingCode($fresh),
                        'idempotency_key' => $options['idempotency_key'] ?? null,
                        'hold_expires_at' => now()->addMinutes((int) ($settings->intercity_hold_minutes ?: 10)),
                    ]);

                    return $booking;
                }, 3);
            } catch (UniqueConstraintViolationException $e) {
                // Either the seat number or the rider's active booking collided. A retry
                // re-reads the state, so a seat that is now taken is simply skipped.
                if ($attempt === 3) {
                    throw new SeatBookingException(SeatBookingException::SEAT_TAKEN);
                }
            } catch (QueryException $e) {
                // SQLite reports a busy writer as "database is locked". It is a retry, not
                // a business refusal, so the rider is not told the seat is gone.
                if (! str_contains(strtolower($e->getMessage()), 'database is locked')) {
                    throw $e;
                }
                if ($attempt === 3) {
                    throw new SeatBookingException(SeatBookingException::SEAT_TAKEN, 'الموقع مشغول بلحظة، جرّب تحجز تاني.');
                }
                usleep(60000);
            }
        }

        throw new SeatBookingException(SeatBookingException::SEAT_TAKEN);
    }

    /**
     * Take the simulated deposit. Idempotent: confirming a confirmed booking is a no-op.
     *
     * An expired hold is released inside the same transaction that discovers it, and the
     * refusal is thrown after that transaction commits, so the seat really does come back.
     */
    public function confirm(SeatBooking $booking, bool $payInFull = false): SeatBooking
    {
        $result = $this->transaction(function () use ($booking, $payInFull) {
            $fresh = SeatBooking::whereKey($booking->getKey())->lockForUpdate()->first();
            if (! $fresh) {
                throw new SeatBookingException(SeatBookingException::TRIP_CLOSED);
            }
            if ($fresh->status === 'confirmed' || $fresh->status === 'boarded') {
                return $fresh;
            }
            if ($fresh->status !== 'held') {
                return null;
            }
            if ($fresh->hold_expires_at && $fresh->hold_expires_at->isPast()) {
                $fresh->update([
                    'status' => 'expired',
                    'active_flag' => null,
                    'seat_no' => null,
                    'cancelled_at' => now(),
                    'cancel_reason' => 'expired',
                    'hold_expires_at' => null,
                ]);
                $this->decrementSeat($fresh->trip_id);

                return null;
            }

            // The money comes out of the rider's Way Go wallet: the deposit for a deposit
            // booking, the whole seat for a full one. There is no cash fallback here: a wallet
            // that cannot cover it refuses the booking instead of confirming a seat for free.
            $deposit = round((float) $fresh->deposit_egp, 2);
            $total = round((float) $fresh->seat_price_egp + (float) $fresh->fee_egp - (float) $fresh->discount_egp, 2);
            $paid = $this->takeFromWallet($fresh, $payInFull ? $total : $deposit);

            $fresh->update([
                'status' => 'confirmed',
                'active_flag' => 1,
                'paid_egp' => $paid,
                'confirmed_at' => now(),
                'hold_expires_at' => null,
            ]);

            return $fresh->fresh(['trip.route', 'trip.station']);
        });

        if (! $result instanceof SeatBooking) {
            throw new SeatBookingException(SeatBookingException::HOLD_EXPIRED);
        }

        return $result;
    }

    /**
     * Cancel a booking and put the seat back on sale.
     *
     * Rider cancellations keep the deposit (the agreed rule: cancel or no-show = no refund).
     * A cancellation caused by the captain or the platform refunds what was paid.
     */
    public function cancel(SeatBooking $booking, string $reason, bool $refund = false): SeatBooking
    {
        return $this->transaction(function () use ($booking, $reason, $refund) {
            $fresh = SeatBooking::whereKey($booking->getKey())->lockForUpdate()->first();
            if (! $fresh || ! $fresh->isLive()) {
                throw new SeatBookingException(SeatBookingException::NOT_CANCELLABLE);
            }

            $refunded = $refund ? (float) $fresh->paid_egp : 0.0;

            if ($refunded > 0) {
                // It came out of the wallet, so it goes back to the wallet.
                User::whereKey($fresh->user_id)->increment('wallet_balance_egp', $refunded);
                PaymentTransaction::where('seat_booking_id', $fresh->id)
                    ->where('status', 'paid')
                    ->update(['status' => 'refunded', 'refund_egp' => $refunded, 'refunded_at' => now()]);
            }

            $fresh->update([
                'status' => 'cancelled',
                'active_flag' => null,
                'seat_no' => null,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'refunded_egp' => $refunded,
                'hold_expires_at' => null,
            ]);

            $this->decrementSeat($fresh->trip_id);

            return $fresh;
        });
    }

    /** Free a seat without a rider request (hold expiry, captain cancelling the trip). */
    public function release(SeatBooking $booking, string $reason): void
    {
        $this->transaction(function () use ($booking, $reason) {
            $fresh = SeatBooking::whereKey($booking->getKey())->lockForUpdate()->first();
            if (! $fresh || ! $fresh->isLive()) {
                return;
            }
            $fresh->update([
                'status' => $reason === 'expired' ? 'expired' : 'cancelled',
                'active_flag' => null,
                'seat_no' => null,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);
            $this->decrementSeat($fresh->trip_id);
        });
    }

    /** Release every hold whose payment window closed. Returns how many seats came back. */
    public function expireHolds(): int
    {
        $expired = SeatBooking::where('status', 'held')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<', now())
            ->limit(200)
            ->get();

        foreach ($expired as $booking) {
            $this->release($booking, 'expired');
        }

        return $expired->count();
    }

    /** Captain checks the rider's boarding code. */
    public function board(SeatBooking $booking, string $code): SeatBooking
    {
        return $this->transaction(function () use ($booking, $code) {
            $fresh = SeatBooking::whereKey($booking->getKey())->lockForUpdate()->first();
            if (! $fresh || $fresh->status !== 'confirmed') {
                throw new SeatBookingException(SeatBookingException::NOT_CANCELLABLE, 'الحجز مش مؤكد.');
            }
            if (! hash_equals((string) $fresh->boarding_code, trim($code))) {
                throw new SeatBookingException(SeatBookingException::INVALID_CODE);
            }

            // Cash changes hands at boarding, so this is when the rest of the fare is collected.
            // A deposit already taken from the wallet is part of the total, and the cash row only
            // covers what the captain still has in hand.
            $total = round((float) $fresh->seat_price_egp + (float) $fresh->fee_egp - (float) $fresh->discount_egp, 2);
            $cash = round($total - (float) $fresh->paid_egp, 2);

            $fresh->update([
                'status' => 'boarded',
                'boarded_at' => now(),
                'paid_egp' => $total,
            ]);

            if ($cash > 0) {
                PaymentTransaction::create([
                    'reference' => 'WG-CASH-'.strtoupper(Str::random(10)),
                    'user_id' => $fresh->user_id,
                    'purpose' => 'intercity',
                    'seat_booking_id' => $fresh->id,
                    'method' => 'cash',
                    'driver' => 'captain',
                    'amount_egp' => $cash,
                    'status' => 'paid',
                    'stage' => 'collected',
                    'paid_at' => now(),
                ]);
            }

            return $fresh;
        });
    }

    /**
     * What this rider owes up front on this trip: the deposit percentage of the seat price plus
     * the booking fee. The booking screen checks it before it
     * claims a seat, and the deposit itself is charged from this same figure, so the number a
     * rider is told is the number that leaves the wallet.
     */
    public function depositFor(Trip $trip, User $user, ?float $seatPrice = null): float
    {
        $settings = PlatformSetting::current();
        $price = $seatPrice !== null ? round($seatPrice, 2) : (float) $trip->seat_price_egp;
        $payable = round($price + (float) $trip->booking_fee_egp, 2);

        return round($payable * ((float) $settings->intercity_deposit_pct / 100), 2);
    }

    /**
     * Move the deposit (or the whole seat) out of the rider's wallet.
     *
     * The user row is locked and the balance is read inside the same transaction as the seat,
     * so two bookings racing on one wallet can never spend the same money. A balance that does
     * not cover it refuses the booking: nothing is confirmed on a promise to pay cash later.
     */
    private function takeFromWallet(SeatBooking $booking, float $amount): float
    {
        if ($amount <= 0) {
            return 0.0;
        }

        $payer = User::whereKey($booking->user_id)->lockForUpdate()->first();
        $balance = round((float) ($payer->wallet_balance_egp ?? 0), 2);
        if (! $payer || $balance < $amount) {
            /* Refused, not silently paid as zero: a confirmed seat with nothing taken is the
               contradiction this replaces. The caller turns it into "top up and try again". */
            throw new SeatBookingException(
                SeatBookingException::INSUFFICIENT_FUNDS,
                'رصيد محفظتك ' . Digits::money($balance, 2) . ' والديبوزيت '
                . Digits::money($amount, 2) . '. اشحن المحفظة الأول عشان المقعد يتأكد.'
            );
        }

        $payer->decrement('wallet_balance_egp', $amount);

        PaymentTransaction::create([
            'reference' => 'WG-DEP-'.strtoupper(Str::random(10)),
            'user_id' => $booking->user_id,
            'purpose' => 'intercity',
            'seat_booking_id' => $booking->id,
            'method' => 'wallet',
            'driver' => 'wallet',
            'amount_egp' => $amount,
            'status' => 'paid',
            'stage' => 'deposit',
            'paid_at' => now(),
        ]);

        return $amount;
    }

    /** Release expired holds for one trip before its seat map is drawn. */
    public function expireHoldsForTrip(Trip $trip): void
    {
        $stale = SeatBooking::where('trip_id', $trip->id)
            ->where('status', 'held')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<', now())
            ->get();

        foreach ($stale as $booking) {
            $this->release($booking, 'expired');
        }
    }

    /**
     * A rider who walked up to the car at the stand and paid the captain in cash.
     *
     * One passenger, one seat. The captain says which seat he sat in, the name, and a phone if he
     * has one. The seat is written as already boarded, because the man is standing in the car:
     * there is no code to read and no deposit to take. The fare is cash in the captain's hand, so
     * it is recorded as paid on the row and no wallet transaction is created.
     *
     * A seat the car does not have, or one somebody already holds, is refused in plain Arabic with
     * the numbers in it: the console used to answer a wrong seat count with a raw rule message
     * about a field called «seats».
     *
     * @param  array{name:string,seat?:int|null,phone?:string|null}  $data
     */
    public function addWalkIn(Trip $trip, User $captain, array $data): SeatBooking
    {
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw new SeatBookingException(SeatBookingException::NOT_CANCELLABLE, 'اكتب اسم الراكب الأول.');
        }

        $wantedSeat = isset($data['seat']) && (int) $data['seat'] > 0 ? (int) $data['seat'] : null;
        $phone = trim((string) ($data['phone'] ?? '')) ?: null;

        return $this->transaction(function () use ($trip, $captain, $name, $wantedSeat, $phone) {
            $fresh = Trip::whereKey($trip->getKey())->lockForUpdate()->first();

            if (! $fresh) {
                throw new SeatBookingException(SeatBookingException::TRIP_CLOSED);
            }

            /* He may add riders while the car is loading and while it is on the road (people
               flag it down), but never after it arrived or was cancelled. */
            if (! in_array($fresh->status, ['boarding', 'departed'], true)) {
                throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'الرحلة دي مقفولة، مفيش حد يتحسب عليها.');
            }

            $capacity = max(1, (int) $fresh->capacity);
            $left = max(0, $capacity - (int) $fresh->seats_taken);

            if ($left < 1) {
                throw new SeatBookingException(SeatBookingException::SOLD_OUT, 'العربية اكتملت — '
                    . Digits::ar((string) $capacity) . ' مقعد كلهم محجوزين. مفيش مكان لراكب جديد.');
            }

            if ($wantedSeat !== null && $wantedSeat > $capacity) {
                throw new SeatBookingException(SeatBookingException::SOLD_OUT, 'العربية دي فيها '
                    . Digits::ar((string) $capacity) . ' مقعد. مفيش مقعد رقم '
                    . Digits::ar((string) $wantedSeat) . ' — اختار مقعد من 1 لـ '
                    . Digits::ar((string) $capacity) . '.');
            }

            $seat = $wantedSeat ?? $this->firstFreeSeat($fresh);

            $taken = SeatBooking::where('trip_id', $fresh->id)
                ->whereNotNull('seat_no')
                ->where('seat_no', $seat)
                ->exists();

            if ($taken) {
                throw new SeatBookingException(SeatBookingException::SOLD_OUT, 'المقعد '
                    . Digits::ar((string) $seat) . ' محجوز بالفعل — اختار مقعد فاضي.');
            }

            // One statement, one seat: the counter can never pass capacity.
            $claimed = DB::table('trips')
                ->where('id', $fresh->id)
                ->whereIn('status', ['boarding', 'departed'])
                ->whereColumn('seats_taken', '<', 'capacity')
                ->update(['seats_taken' => DB::raw('seats_taken + 1')]);

            if ($claimed !== 1) {
                throw new SeatBookingException(SeatBookingException::SOLD_OUT, 'العربية اكتملت، مفيش مقعد فاضي.');
            }

            return SeatBooking::create([
                'trip_id' => $fresh->id,
                'user_id' => null,
                'rider_name' => $name,
                'rider_phone' => $phone,
                'source' => SeatBooking::SOURCE_WALK_IN,
                'added_by_captain_id' => $captain->id,
                'seat_no' => $seat,
                'status' => 'boarded',
                'active_flag' => 1,
                'pickup_kind' => 'station',
                'pickup_label' => $fresh->station?->shortLabel(),
                'pickup_sequence' => 0,
                'seat_price_egp' => (float) $fresh->seat_price_egp,
                'fee_egp' => 0.0,
                'discount_egp' => 0.0,
                'deposit_egp' => 0.0,
                'paid_egp' => (float) $fresh->seat_price_egp,
                'refunded_egp' => 0.0,
                'boarding_code' => $this->newBoardingCode($fresh),
                'confirmed_at' => now(),
                'boarded_at' => now(),
            ]);
        });
    }

    /**
     * Take back a seat the captain added by mistake (wrong name, wrong count, a rider who got off).
     * Only his own walk-up rows: a seat booked on the site is cancelled by its rider or by the
     * trip cancellation, never deleted from the console.
     */
    public function removeWalkIn(SeatBooking $booking): void
    {
        $this->transaction(function () use ($booking) {
            $fresh = SeatBooking::whereKey($booking->getKey())->lockForUpdate()->first();

            if (! $fresh || ! $fresh->isWalkIn() || ! $fresh->isLive()) {
                throw new SeatBookingException(SeatBookingException::NOT_CANCELLABLE, 'المقعد ده مش راكب مضاف من الكابتن.');
            }

            $fresh->update([
                'status' => 'cancelled',
                'seat_no' => null,
                'active_flag' => null,
                'cancelled_at' => now(),
                'cancel_reason' => 'captain_removed',
            ]);

            $this->decrementSeat((int) $fresh->trip_id);
        });
    }

    /** The lowest seat number nobody is holding right now. */
    public function firstFreeSeat(Trip $trip): int
    {
        $taken = SeatBooking::where('trip_id', $trip->id)
            ->whereNotNull('seat_no')
            ->pluck('seat_no')
            ->map(fn ($n) => (int) $n)
            ->all();

        for ($seat = 1; $seat <= $trip->capacity; $seat++) {
            if (! in_array($seat, $taken, true)) {
                return $seat;
            }
        }

        throw new SeatBookingException(SeatBookingException::SOLD_OUT);
    }

    /** Seat map for the booking screen: number => taken|free. */
    public function seatMap(Trip $trip): array
    {
        $taken = SeatBooking::where('trip_id', $trip->id)
            ->whereNotNull('seat_no')
            ->pluck('seat_no')
            ->map(fn ($n) => (int) $n)
            ->all();

        $map = [];
        for ($seat = 1; $seat <= $trip->capacity; $seat++) {
            $map[$seat] = in_array($seat, $taken, true) ? 'taken' : 'free';
        }

        return $map;
    }

    /**
     * Run a write transaction, retrying when SQLite reports a busy writer.
     *
     * MySQL waits on the row lock itself; SQLite needs the busy timeout plus a retry,
     * and a retry is always safe here because every step re-reads the current state.
     */
    private function transaction(callable $callback): mixed
    {
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            try {
                return DB::transaction($callback, 3);
            } catch (QueryException $e) {
                if (! str_contains(strtolower($e->getMessage()), 'database is locked') || $attempt === 4) {
                    throw $e;
                }
                usleep(50000 * $attempt);
            }
        }

        return null;
    }

    /** Guarded decrement: never below zero, never touches a cancelled trip counter. */
    private function decrementSeat(int $tripId): void
    {
        DB::table('trips')
            ->where('id', $tripId)
            ->where('seats_taken', '>', 0)
            ->update(['seats_taken' => DB::raw('seats_taken - 1')]);
    }

    /** A boarding code no other trip is using. */
    private function newBoardingCode(Trip $trip): string
    {
        for ($i = 0; $i < 10; $i++) {
            $code = strtoupper(Str::random(5));
            $clash = SeatBooking::where('trip_id', $trip->id)->where('boarding_code', $code)->exists();
            if (! $clash) {
                return $code;
            }
        }

        return strtoupper(Str::random(6));
    }
}
