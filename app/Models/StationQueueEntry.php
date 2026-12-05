<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A captain's place in one station queue. */
class StationQueueEntry extends Model
{
    protected $fillable = ['station_id', 'captain_id', 'status', 'active_flag', 'joined_at', 'called_at', 'finished_at'];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'called_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    public function captain()
    {
        return $this->belongsTo(User::class, 'captain_id');
    }
}
