<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = ['base_fare_egp', 'per_km_egp', 'minimum_fare_egp', 'commission_rate', 'cancellation_fee_egp', 'intercity_base_egp', 'intercity_per_km_egp'];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], [
            'base_fare_egp' => 20,
            'per_km_egp' => 18,
            'minimum_fare_egp' => 30,
            'commission_rate' => 15,
            'cancellation_fee_egp' => 10,
            'intercity_base_egp' => 150,
            'intercity_per_km_egp' => 4.50,
        ]);
    }
}
