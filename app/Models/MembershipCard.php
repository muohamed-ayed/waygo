<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Annual membership card: discount on the booking fee, one stamp per completed trip. */
class MembershipCard extends Model
{
    protected $fillable = [
        'user_id', 'card_no', 'status', 'starts_on', 'expires_on',
        'discount_pct', 'rides_count', 'stamps',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'expires_on' => 'date',
            'discount_pct' => 'decimal:2',
            'rides_count' => 'integer',
            'stamps' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->expires_on && $this->expires_on->isFuture();
    }
}
