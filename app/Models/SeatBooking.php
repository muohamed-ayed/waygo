<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One rider's seat on one trip. Rows are never deleted: cancelling clears seat_no and
 * active_flag so the unique indexes stop protecting a seat that is free again.
 */
class SeatBooking extends Model
{
    public const LIVE = ['held', 'confirmed', 'boarded'];

    /** A seat the captain added himself: the rider paid cash at the stand and has no account. */
    public const SOURCE_WALK_IN = 'walk_in';

    protected $fillable = [
        'trip_id', 'user_id', 'seat_no', 'status', 'active_flag', 'pickup_kind', 'pickup_label',
        'pickup_lat', 'pickup_lng', 'pickup_sequence', 'seat_price_egp', 'fee_egp', 'discount_egp',
        'deposit_egp', 'paid_egp', 'refunded_egp', 'boarding_code', 'idempotency_key',
        'hold_expires_at', 'confirmed_at', 'boarded_at', 'cancelled_at', 'cancel_reason',
        'rider_name', 'rider_phone', 'source', 'added_by_captain_id',
    ];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return [
            'seat_no' => 'integer',
            'pickup_sequence' => 'integer',
            'seat_price_egp' => 'decimal:2',
            'fee_egp' => 'decimal:2',
            'discount_egp' => 'decimal:2',
            'deposit_egp' => 'decimal:2',
            'paid_egp' => 'decimal:2',
            'refunded_egp' => 'decimal:2',
            'hold_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'boarded_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** The trip this seat is on. */
    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    /** The rider who holds the seat. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Only the bookings that still hold a seat. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', self::LIVE);
    }

    /** Whether the booking still holds its seat. */
    public function isLive(): bool
    {
        return in_array($this->status, self::LIVE, true);
    }

    /** A seat the captain added at the stand, not a booking that came through the site. */
    public function isWalkIn(): bool
    {
        return $this->source === self::SOURCE_WALK_IN;
    }

    /**
     * The name on the seat, whoever put it there: the account name for a rider who booked
     * online, the typed name for one the captain added at the stand.
     */
    public function riderName(): string
    {
        $name = $this->rider_name ?: $this->user?->name;

        return $name !== null && $name !== '' ? (string) $name : 'راكب';
    }

    /** The phone the captain can call for this rider. */
    public function riderPhone(): ?string
    {
        $phone = $this->rider_phone ?: $this->user?->phone;

        return $phone !== null && $phone !== '' ? (string) $phone : null;
    }
}
