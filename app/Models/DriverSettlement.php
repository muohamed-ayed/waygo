<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One end-of-day handover: the cash the captain collected, the commission he owes, and the net. */
class DriverSettlement extends Model
{
    protected $fillable = ['user_id', 'rides_count', 'cash_egp', 'commission_egp', 'net_egp', 'from_at', 'to_at'];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return [
            'cash_egp' => 'decimal:2',
            'commission_egp' => 'decimal:2',
            'net_egp' => 'decimal:2',
            'from_at' => 'datetime',
            'to_at' => 'datetime',
        ];
    }

    /** The captain the settlement belongs to. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
