<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A captain's place in one station queue. */
class StationQueueEntry extends Model
{
    protected $fillable = ['station_id', 'route_id', 'captain_id', 'status', 'active_flag', 'joined_at', 'called_at', 'finished_at'];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'called_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** The station the queue is at. */
    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    /** The captain waiting in the queue. */
    public function captain()
    {
        return $this->belongsTo(User::class, 'captain_id');
    }

    /** The line this turn is for: one queue per destination at the same stand. */
    public function route()
    {
        return $this->belongsTo(IntercityRoute::class, 'route_id');
    }
}
