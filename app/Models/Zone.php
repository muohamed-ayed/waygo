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

    /** The types of the stored values. */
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

    /** The zone's bounding box. */
    public function getBoundsAttribute(): array
    {
        return [
            [$this->bbox_south, $this->bbox_west],
            [$this->bbox_north, $this->bbox_east],
        ];
    }

    /**
     * Point-in-polygon check (ray casting) against the stored GeoJSON polygon.
     * Falls back to the bounding box when the zone has no usable polygon.
     */
    public function contains(float $lat, float $lng): bool
    {
        $inBox = $lat <= (float) $this->bbox_north && $lat >= (float) $this->bbox_south
            && $lng <= (float) $this->bbox_east && $lng >= (float) $this->bbox_west;
        if (! $inBox) {
            return false;
        }

        $geometry = $this->geojson['geometry'] ?? null;
        $polygons = match ($geometry['type'] ?? null) {
            'Polygon' => [$geometry['coordinates']],
            'MultiPolygon' => $geometry['coordinates'],
            default => null,
        };
        if (! $polygons) {
            return true;
        }

        foreach ($polygons as $rings) {
            if (! self::ringContains($rings[0] ?? [], $lat, $lng)) {
                continue;
            }
            foreach (array_slice($rings, 1) as $hole) {
                if (self::ringContains($hole, $lat, $lng)) {
                    continue 2;
                }
            }

            return true;
        }

        return false;
    }

    /** Whether a point is inside a ring of points. */
    private static function ringContains(array $ring, float $lat, float $lng): bool
    {
        $inside = false;
        $n = count($ring);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];
            if ((($yi > $lat) !== ($yj > $lat)) && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /** Only the zones that are in use. */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
