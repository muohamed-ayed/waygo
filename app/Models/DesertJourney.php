<?php
/** A shared desert-road journey: its checkpoints, its driver and its live position. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DesertJourney extends Model
{
    protected $fillable = ['user_id', 'driver_id', 'corridor', 'token', 'status', 'depart_at', 'distance_m', 'duration_s', 'route_ok', 'geometry', 'stalled', 'is_demo', 'started_at', 'completed_at', 'last_lat', 'last_lng', 'last_pos_at'];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return ['depart_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'route_ok' => 'boolean', 'stalled' => 'boolean', 'is_demo' => 'boolean', 'last_pos_at' => 'datetime'];
    }

    /** The rider who started the journey. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The captain driving the journey. */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /** The checkpoints in the order they are reached. */
    public function checkpoints(): HasMany
    {
        return $this->hasMany(DesertCheckpoint::class, 'journey_id')->orderBy('seq');
    }

    /** The first checkpoint that is late, if there is one. */
    public function overdue(): ?DesertCheckpoint
    {
        if ($this->status !== 'active') {
            return null;
        }
        $limit = now()->subMinutes((int) config('oasis_guard.late_minutes'));

        return $this->checkpoints->first(fn ($c) => $c->reached_at === null && $c->eta_at->lt($limit));
    }
}
