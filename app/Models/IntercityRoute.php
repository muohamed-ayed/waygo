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
        'min_fare_egp', 'max_fare_egp',
        'distance_km', 'duration_minutes', 'waypoints', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'official_fare_egp' => 'decimal:2',
            'seat_price_egp' => 'decimal:2',
            'distance_km' => 'decimal:1',
            'duration_minutes' => 'integer',
            'waypoints' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function fromStation()
    {
        return $this->belongsTo(Station::class, 'from_station_id');
    }

    public function toStation()
    {
        return $this->belongsTo(Station::class, 'to_station_id');
    }

    public function trips()
    {
        return $this->hasMany(Trip::class, 'route_id');
    }

    /** Ordered stops including both ends, ready for the map and the ETA interpolation. */
    public function stops(): array
    {
        $points = $this->waypoints ?: [];
        $from = $this->fromStation;
        $to = $this->toStation;

        $all = [];
        if ($from) {
            $all[] = ['name' => $from->name_ar, 'lat' => (float) $from->lat, 'lng' => (float) $from->lng, 'minutes' => 0];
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
            ];
        }

        return $all;
    }
}
