<?php
/** One intercity departure: its seats, its price and the bookings on it. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntercityDeparture extends Model
{
    protected $fillable = ['corridor', 'depart_at', 'kind', 'status', 'seats_total', 'driver_id', 'requested_by', 'journey_id', 'station', 'is_demo', 'offer_price', 'offer_state', 'early_price'];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return ['depart_at' => 'datetime', 'is_demo' => 'boolean'];
    }

    /** The bookings on this departure. */
    public function bookings(): HasMany
    {
        return $this->hasMany(IntercityBooking::class, 'departure_id');
    }

    /** The captain driving this departure. */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /** The desert journey this departure is part of, if any. */
    public function journey(): BelongsTo
    {
        return $this->belongsTo(DesertJourney::class, 'journey_id');
    }

    /** How many seats are booked. */
    public function seatsBooked(): int
    {
        return (int) $this->bookings()->where('status', 'booked')->sum('seats');
    }

    /** How many seats are still free. */
    public function seatsLeft(): int
    {
        return max(0, $this->seats_total - $this->seatsBooked());
    }

    /** The price of one seat on this departure. */
    public function pricePerSeat(): float
    {
        $cfg = config('oasis_guard.shared');
        if ($this->early_price !== null) {
            return (float) $this->early_price;
        }
        if ($this->kind === 'scheduled') {
            return (float) $cfg['base_price'];
        }

        return (float) max($cfg['floor_price'], $cfg['extra_price'] - $cfg['step_price'] * intdiv($this->seatsBooked(), $cfg['step_seats']));
    }

    /** Whether the departure can still be booked. */
    public function bookable(): bool
    {
        $cfg = config('oasis_guard.shared');
        $timeOk = $this->kind === 'extra'
            ? $this->depart_at->gt(now()->addMinutes((int) $cfg['cutoff_minutes']))
            : $this->depart_at->gt(now()->subMinutes((int) $cfg['grace_minutes']));

        return in_array($this->status, ['open', 'confirmed'], true) && $this->offer_state !== 'accepted' && $timeOk && $this->seatsLeft() > 0;
    }
}
