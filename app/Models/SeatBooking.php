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

    protected $fillable = [
        'trip_id', 'user_id', 'seat_no', 'status', 'active_flag', 'pickup_kind', 'pickup_label',
        'pickup_lat', 'pickup_lng', 'pickup_sequence', 'seat_price_egp', 'fee_egp', 'discount_egp',
        'deposit_egp', 'paid_egp', 'refunded_egp', 'boarding_code', 'idempotency_key',
        'hold_expires_at', 'confirmed_at', 'boarded_at', 'cancelled_at', 'cancel_reason',
    ];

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

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', self::LIVE);
    }

    public function isLive(): bool
    {
        return in_array($this->status, self::LIVE, true);
    }
}
