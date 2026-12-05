<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SafariBooking extends Model
{
    protected $guarded = [];

    protected $casts = ['trip_date' => 'date', 'is_demo' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function tour(): ?array
    {
        return config('safari.tours.'.$this->tour_slug);
    }
}
