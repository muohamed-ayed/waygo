<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns Arabic-Indic and Persian digits into the ASCII ones the app stores.
 *
 * An Arabic keyboard types the Arabic-Indic digits (U+0660 to U+0669) or the Persian ones
 * (U+06F0 to U+06F9), and a phone or a price written that way is the same number to the person
 * typing it. Without this, a rider offering ninety-eight in those digits would be told the
 * value is not a number.
 */
class NormalizeDigits
{
    /** Fields that are numbers or codes. Arabic text the person wrote is never touched. */
    private const FIELDS = [
        'phone', 'national_id', 'code', 'otp', 'offered_egp', 'counter_egp', 'amount',
        'seat_no', 'seats', 'quantity', 'price', 'total',
        /* Counters, rates and durations: a captain's seat count and the admin's intercity
           settings are typed on a phone too, and they are not prices. */
        'capacity', 'vehicle_capacity', 'intercity_capacity_default', 'intercity_hold_minutes',
        'intercity_deposit_pct', 'membership_discount_pct',
    ];

    private const FROM = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٫', '٬'];
    private const TO   = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', ''];

    /** Rewrites the digits of the request before the rules run. */
    public function handle(Request $request, Closure $next): Response
    {
        $clean = $this->walk($request->all());
        if ($clean !== $request->all()) {
            $request->merge($clean);
        }

        return $next($request);
    }

    /** @param array<mixed> $input */
    private function walk(array $input): array
    {
        foreach ($input as $key => $value) {
            if (is_array($value)) {
                $input[$key] = $this->walk($value);
            } elseif (is_string($value) && $this->isNumericField((string) $key)) {
                $input[$key] = $this->digits($value);
            }
        }

        return $input;
    }

    /** Whether this field holds a number, so its digits can be rewritten. */
    private function isNumericField(string $key): bool
    {
        return in_array($key, self::FIELDS, true) || str_ends_with($key, '_egp');
    }

    /** Rewrites Arabic-Indic digits into ASCII. */
    public function digits(string $value): string
    {
        // Only touch strings that actually carry such digits, so Arabic copy is left alone.
        if (! preg_match('/[\x{0660}-\x{0669}\x{06F0}-\x{06F9}\x{066B}\x{066C}]/u', $value)) {
            return $value;
        }

        return str_replace(self::FROM, self::TO, $value);
    }
}
