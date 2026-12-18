<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One microbus departure. The seats_taken counter is only ever changed by the
 * conditional UPDATE inside SeatBookingService, never by a plain save().
 */
class Trip extends Model
{
    public const STATUSES = ['scheduled', 'boarding', 'departed', 'arrived', 'cancelled'];

    /** Statuses where a rider may still book a seat. */
    public const BOOKABLE = ['scheduled', 'boarding'];

    protected $fillable = [
        'route_id', 'station_id', 'captain_id', 'vehicle_type', 'capacity', 'seats_taken',
        'seat_price_egp', 'booking_fee_egp', 'status', 'departs_at', 'departed_at',
        'arrived_at', 'cancelled_at', 'current_lat', 'current_lng', 'location_updated_at',
        'location_sequence', 'eta_computed_at', 'eta_minutes', 'is_demo',
    ];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'seats_taken' => 'integer',
            'is_demo' => 'boolean',
            'seat_price_egp' => 'decimal:2',
            'booking_fee_egp' => 'decimal:2',
            'departs_at' => 'datetime',
            'departed_at' => 'datetime',
            'arrived_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'location_updated_at' => 'datetime',
            'eta_computed_at' => 'datetime',
            'current_lat' => 'float',
            'current_lng' => 'float',
        ];
    }

    /** The line this trip runs. */
    public function route()
    {
        return $this->belongsTo(IntercityRoute::class, 'route_id');
    }

    /** The stand the car loads at. */
    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    /** The captain driving the car. */
    public function captain()
    {
        return $this->belongsTo(User::class, 'captain_id');
    }

    /** The seat bookings on this trip. */
    public function bookings()
    {
        return $this->hasMany(SeatBooking::class);
    }

    /** The bookings that still hold a seat. */
    public function activeBookings()
    {
        return $this->hasMany(SeatBooking::class)->whereIn('status', ['held', 'confirmed', 'boarded']);
    }

    /** Only the trips that may still be sold. */
    public function scopeBookable(Builder $query): Builder
    {
        // A paused line keeps its departures in the table, but nothing may be sold on them:
        // the board, the station counters and the trip page all read this scope.
        /* A car that is still loading has no clock: it leaves when it fills, so its depart time is
           a guess and must not expire it. A scheduled car does keep its clock. */
        return $query->whereIn('status', self::BOOKABLE)
            ->where(fn (Builder $q) => $q
                ->where('status', 'boarding')
                ->orWhereNull('departs_at')
                ->orWhere('departs_at', '>', now()->subMinutes(5)))
            ->whereHas('route', fn (Builder $q) => $q->where('is_active', true));
    }

    /**
     * A car a captain opened himself. A departure the demo data put on the board carries is_demo,
     * so his console never shows it as the trip he is driving: he chooses his line and opens his
     * own car, and the card on his screen is that car.
     */
    public function scopeNotDemo(Builder $query): Builder
    {
        return $query->where('is_demo', false);
    }

    /** Departures on a line that stays inside the governorate. */
    public function scopeInGovernorate(Builder $query): Builder
    {
        return $query->whereHas('route', fn (Builder $q) => $q->inGovernorate());
    }

    /** How many seats are still free. */
    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->seats_taken);
    }

    /** Whether the trip can still be booked. */
    public function isBookable(): bool
    {
        return in_array($this->status, self::BOOKABLE, true)
            && $this->seatsLeft() > 0
            && ($this->route?->is_active ?? true);
    }

    /** Seats the rider can pick: taken numbers are filtered out by the caller. */
    public function seatNumbers(): array
    {
        return range(1, max(1, $this->capacity));
    }
}
