<?php
/** One chat message inside a ride. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RideMessage extends Model
{
    protected $fillable = ['ride_id', 'user_id', 'body'];

    /** The user who wrote the message. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
