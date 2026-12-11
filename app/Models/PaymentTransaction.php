<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    public const STATES = ['pending', 'awaiting_otp', 'awaiting_approval', 'paid', 'failed', 'refunded'];

    protected $fillable = ['reference', 'user_id', 'purpose', 'ride_id', 'seat_booking_id', 'method', 'driver', 'amount_egp', 'refund_egp', 'status', 'stage', 'attempts', 'payer_hint', 'failure_reason', 'paid_at', 'refunded_at'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'refunded_at' => 'datetime', 'amount_egp' => 'decimal:2', 'refund_egp' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ride(): BelongsTo
    {
        return $this->belongsTo(Ride::class);
    }

    public function seatBooking(): BelongsTo
    {
        return $this->belongsTo(SeatBooking::class);
    }

    /**
     * The label for this transaction's method. A ride paid from the wallet is recorded with
     * method "wallet", which is not a checkout method in config/payments.php, so a missing key
     * must read as the wallet, never blow up the receipt.
     */
    public function methodLabel(string $locale = 'ar'): string
    {
        $label = config('payments.methods.' . $this->method . '.' . $locale);

        if (is_string($label) && $label !== '') {
            return $label;
        }

        return match ($this->method) {
            'vodafone_cash', 'vodafone' => $locale === 'en' ? 'Vodafone Cash' : 'فودافون كاش',
            'wallet' => $locale === 'en' ? 'Wallet' : 'المحفظة',
            'cash' => $locale === 'en' ? 'Cash' : 'كاش',
            default => ucfirst((string) $this->method),
        };
    }

    public function methodIcon(): string
    {
        return (string) (config('payments.methods.' . $this->method . '.icon') ?: 'fa-wallet');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'awaiting_otp', 'awaiting_approval'], true);
    }
}
