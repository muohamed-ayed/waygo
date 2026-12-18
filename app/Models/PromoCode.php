<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = ['code', 'type', 'value', 'max_discount_egp', 'max_uses', 'used_count', 'expires_at', 'is_active'];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return [
            'value' => 'float',
            'max_discount_egp' => 'float',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** Find a code that can be used right now (case-insensitive), or null. */
    public static function usable(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return null;
        }

        $promo = static::where('code', $code)->where('is_active', true)->first();
        if (! $promo) {
            return null;
        }
        if ($promo->expires_at && $promo->expires_at->isPast()) {
            return null;
        }
        if ($promo->max_uses !== null && $promo->used_count >= $promo->max_uses) {
            return null;
        }

        return $promo;
    }

    /** Discount in EGP for a given fare. Never makes the fare lower than a small floor. */
    public function discountFor(float $fare): float
    {
        $discount = $this->type === 'fixed' ? $this->value : $fare * $this->value / 100;
        if ($this->max_discount_egp !== null) {
            $discount = min($discount, $this->max_discount_egp);
        }

        return round(max(0, min($discount, $fare - 5)), 2);
    }

    /** The discount as the user reads it. */
    public function label(): string
    {
        return $this->type === 'fixed' ? 'خصم ' . rtrim(rtrim(number_format($this->value, 2), '0'), '.') . ' ج.م' : 'خصم ' . rtrim(rtrim(number_format($this->value, 2), '0'), '.') . '%';
    }
}
