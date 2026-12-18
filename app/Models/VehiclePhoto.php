<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A validated, re-encoded vehicle photo stored on the private disk. */
class VehiclePhoto extends Model
{
    protected $fillable = ['user_id', 'side', 'path', 'mime_type', 'byte_size', 'width', 'height'];

    /** The captain the photo belongs to. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
