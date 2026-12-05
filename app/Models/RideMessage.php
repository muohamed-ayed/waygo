<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RideMessage extends Model
{
    protected $fillable = ['ride_id', 'user_id', 'body'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
