<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One rider's price offer on one trip, with the single counter round it may receive.
 * Status moves pending -> countered -> accepted|declined, or pending -> accepted when
 * the demo auto-accept switch is on. accepted is the only status that changes a price.
 */
class FareOffer extends Model
{
    protected $fillable = [
        'trip_id', 'user_id', 'route_id', 'offered_egp', 'counter_egp', 'final_egp',
        'status', 'counter_used', 'note', 'responded_at',
    ];

    protected $casts = [
        'offered_egp' => 'decimal:2',
        'counter_egp' => 'decimal:2',
        'final_egp' => 'decimal:2',
        'counter_used' => 'boolean',
        'responded_at' => 'datetime',
    ];

    /** The trip the offer was made on. */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** The rider who made the offer. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The price this offer is asking for right now: the counter once one exists. */
    public function askingEgp(): float
    {
        return (float) ($this->counter_egp ?? $this->offered_egp);
    }

    /** Whether the offer is still waiting for an answer. */
    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'countered'], true);
    }
}
