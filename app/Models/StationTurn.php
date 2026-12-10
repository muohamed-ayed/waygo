<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A rider's place in the line for one departure at one station. */
class StationTurn extends Model
{
    protected $fillable = ['station_id', 'to_station_id', 'trip_id', 'user_id', 'status', 'joined_at', 'served_at'];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'served_at' => 'datetime',
        ];
    }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    public function destination()
    {
        return $this->belongsTo(Station::class, 'to_station_id');
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** How many people are ahead of this turn, and how many are waiting for the same car. */
    public function position(): array
    {
        $queue = self::where('trip_id', $this->trip_id)
            ->where('status', 'waiting')
            ->orderBy('joined_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $ahead = array_search($this->id, $queue, true);

        return [
            'position' => $ahead === false ? null : $ahead + 1,
            'total' => count($queue),
        ];
    }
}
