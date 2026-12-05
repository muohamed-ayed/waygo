<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntercityBooking extends Model
{
    protected $fillable = ['departure_id', 'user_id', 'seats', 'price_per_seat', 'status', 'offer_response'];

    public function departure(): BelongsTo
    {
        return $this->belongsTo(IntercityDeparture::class, 'departure_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
