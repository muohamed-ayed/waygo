<?php
/** A place a rider saved to book from or to quickly. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavedPlace extends Model
{
    protected $fillable = ['user_id', 'label', 'icon', 'address', 'lat', 'lng'];

    protected $casts = ['lat' => 'float', 'lng' => 'float'];
}
