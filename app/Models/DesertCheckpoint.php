<?php
/** One checkpoint on a desert journey, with the time it should be reached. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DesertCheckpoint extends Model
{
    public $timestamps = false;

    protected $fillable = ['journey_id', 'seq', 'name_ar', 'name_en', 'kind', 'lat', 'lng', 'km', 'eta_at', 'reached_at'];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return ['eta_at' => 'datetime', 'reached_at' => 'datetime', 'lat' => 'float', 'lng' => 'float', 'km' => 'float'];
    }
}
