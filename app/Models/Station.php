<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A boarding station or village stop. Coordinates are real coordinates from the
 * governorate research file, never a guess placed in the middle of the desert.
 */
class Station extends Model
{
    protected $fillable = [
        'slug', 'name_ar', 'name_en', 'city', 'kind', 'lat', 'lng',
        'is_active', 'sort_order', 'notes', 'is_unconfirmed', 'source_note',
        'pop_2017', 'local_unit', 'coord_source', 'coord_confidence',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'is_active' => 'boolean',
            'is_unconfirmed' => 'boolean',
            'pop_2017' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCenters(Builder $query): Builder
    {
        return $query->where('kind', 'center');
    }

    public function routesFrom()
    {
        return $this->hasMany(IntercityRoute::class, 'from_station_id');
    }

    public function routesTo()
    {
        return $this->hasMany(IntercityRoute::class, 'to_station_id');
    }

    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    public function label(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_ar;
    }
}
