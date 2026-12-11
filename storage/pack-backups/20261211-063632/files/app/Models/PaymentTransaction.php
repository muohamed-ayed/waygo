<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    public const STATES = ['pending', 'awaiting_otp', 'awaiting_approval', 'paid', 'failed', 'refunded'];

    protected $fillable = ['reference', 'user_id', 'purpose', 'ride_id', 'method', 'driver', 'amount_egp', 'status', 'stage', 'attempts', 'payer_hint', 'failure_reason', 'paid_at', 'refunded_at'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'refunded_at' => 'datetime', 'amount_egp' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ride(): BelongsTo
    {
        return $this->belongsTo(Ride::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'awaiting_otp', 'awaiting_approval'], true);
    }
}
