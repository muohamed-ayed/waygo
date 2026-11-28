<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    protected $fillable = [
        'slug',
        'name_ar',
        'name_en',
        'description',
        'center_lat',
        'center_lng',
        'default_zoom',
        'bbox_north',
        'bbox_south',
        'bbox_east',
        'bbox_west',
        'geojson',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'center_lat' => 'decimal:7',
            'center_lng' => 'decimal:7',
            'default_zoom' => 'integer',
            'bbox_north' => 'decimal:7',
            'bbox_south' => 'decimal:7',
            'bbox_east' => 'decimal:7',
            'bbox_west' => 'decimal:7',
            'geojson' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getBoundsAttribute(): array
    {
        return [
            [$this->bbox_south, $this->bbox_west],
            [$this->bbox_north, $this->bbox_east],
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
