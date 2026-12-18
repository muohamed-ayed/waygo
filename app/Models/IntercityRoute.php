<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A priced line between two stations, with ordered waypoints used for the pickup
 * point picker, the ETA maths and the route line drawn on the map.
 */
class IntercityRoute extends Model
{
    protected $fillable = [
        'from_station_id', 'to_station_id', 'official_fare_egp', 'seat_price_egp',
        'distance_km', 'duration_minutes', 'waypoints', 'geometry', 'is_active',
        'fare_source', 'fare_date', 'fare_source_url', 'is_estimate', 'line_type', 'fare_note',
    ];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return [
            'official_fare_egp' => 'decimal:2',
            'seat_price_egp' => 'decimal:2',
            'distance_km' => 'decimal:1',
            'duration_minutes' => 'integer',
            'waypoints' => 'array',
            'is_active' => 'boolean',
            'is_estimate' => 'boolean',
            'fare_date' => 'date',
        ];
    }

    /** Only the lines that are on sale. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * The lines this product runs: both ends inside the governorate. A line that reaches a place
     * outside the New Valley (Alexandria, Cairo, Sohag and the like) is not a line here, so it never
     * reaches a captain's console, a rider's board or a fare list.
     */
    public function scopeInGovernorate(Builder $query): Builder
    {
        return $query->whereHas('fromStation', fn (Builder $q) => $q->where('kind', '!=', Station::KIND_EXTERNAL))
            ->whereHas('toStation', fn (Builder $q) => $q->where('kind', '!=', Station::KIND_EXTERNAL));
    }

    /** Whether both ends of the line are inside the governorate. */
    public function isInsideGovernorate(): bool
    {
        return $this->fromStation?->isInsideGovernorate() === true
            && $this->toStation?->isInsideGovernorate() === true;
    }

    /** The station the line leaves from. */
    public function fromStation()
    {
        return $this->belongsTo(Station::class, 'from_station_id');
    }

    /** The station the line arrives at. */
    public function toStation()
    {
        return $this->belongsTo(Station::class, 'to_station_id');
    }

    /** The trips run on this line. */
    public function trips()
    {
        return $this->hasMany(Trip::class, 'route_id');
    }

    /** Ordered stops including both ends, ready for the map and the ETA interpolation. */
    /**
     * Two separate services run out of a station: centres lines and village lines.
     * A line that touches a village belongs to the villages service, never to centres.
     */
    public function isVillageLine(): bool
    {
        return $this->fromStation?->kind === 'village' || $this->toStation?->kind === 'village';
    }

    /** Which service this line belongs to: centres or villages. */
    public function service(): string
    {
        return $this->isVillageLine() ? 'villages' : 'centres';
    }

    /** Lines with no village on either end. */
    public function scopeCentresLines($query)
    {
        return $query->whereHas('fromStation', fn ($q) => $q->where('kind', '!=', 'village'))
            ->whereHas('toStation', fn ($q) => $q->where('kind', '!=', 'village'));
    }

    /** Lines with a village on either end. */
    public function scopeVillageLines($query)
    {
        return $query->where(function ($q) {
            $q->whereHas('fromStation', fn ($x) => $x->where('kind', 'village'))
                ->orWhereHas('toStation', fn ($x) => $x->where('kind', 'village'));
        });
    }

    /** Only the lines of one service. */
    public function scopeForService($query, ?string $service)
    {
        return $service === 'villages' ? $query->villageLines() : $query->centresLines();
    }

    /** The points the line passes through, in order. */
    public function stops(): array
    {
        $points = $this->waypoints ?: [];
        $from = $this->fromStation;
        $to = $this->toStation;

        $all = [];
        if ($from) {
            $all[] = ['name' => $from->name_ar, 'lat' => (float) $from->lat, 'lng' => (float) $from->lng, 'minutes' => 0, 'short' => 'من ' . \App\Support\Cities::label($from->city)];
        }
        foreach ($points as $p) {
            $all[] = [
                'name' => (string) ($p['name'] ?? ''),
                'lat' => (float) ($p['lat'] ?? 0),
                'lng' => (float) ($p['lng'] ?? 0),
                'minutes' => (int) ($p['minutes'] ?? 0),
            ];
        }
        if ($to) {
            $all[] = [
                'name' => $to->name_ar,
                'lat' => (float) $to->lat,
                'lng' => (float) $to->lng,
                'minutes' => (int) ($this->duration_minutes ?: 0),
                'short' => 'إلى ' . \App\Support\Cities::label($to->city),
            ];
        }

        return $all;
    }
}
