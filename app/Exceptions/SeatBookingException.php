<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A booking was refused for a business reason (sold out, already booked, trip closed).
 * The code is stable so the controller and the tests can react to it without parsing text.
 */
class SeatBookingException extends RuntimeException
{
    public const SOLD_OUT = 'sold_out';
    public const ALREADY_BOOKED = 'already_booked';
    public const TRIP_CLOSED = 'trip_closed';
    public const TRIP_DEPARTED = 'trip_departed';
    public const SEAT_TAKEN = 'seat_taken';
    public const HOLD_EXPIRED = 'hold_expired';
    public const NOT_CANCELLABLE = 'not_cancellable';
    public const INVALID_CODE = 'invalid_code';
    public const INSUFFICIENT_FUNDS = 'insufficient_funds';

    /** Builds the exception from a reason code and an optional message. */
    public function __construct(public readonly string $reason, string $message = '')
    {
        parent::__construct($message ?: self::messageFor($reason));
    }

    /** The message that belongs to a reason code. */
    public static function messageFor(string $reason): string
    {
        return [
            self::SOLD_OUT => 'العربية اكتملت، مفيش مقاعد فاضية.',
            self::ALREADY_BOOKED => 'عندك حجز قائم على نفس العربية.',
            self::TRIP_CLOSED => 'الحجز على الرحلة دي اتقفل.',
            self::TRIP_DEPARTED => 'العربية تحركت بالفعل.',
            self::SEAT_TAKEN => 'المقعد ده اتحجز قبلك بلحظة، اختار مقعد تاني.',
            self::HOLD_EXPIRED => 'انتهت مدة حجز المقعد قبل الدفع.',
            self::NOT_CANCELLABLE => 'مش ممكن إلغاء الحجز في الحالة دي.',
            self::INVALID_CODE => 'كود الركوب غلط.',
            self::INSUFFICIENT_FUNDS => 'رصيد محفظتك مش كافي للديبوزيت. اشحن المحفظة الأول.',
        ][$reason] ?? 'مقدرناش نكمّل الحجز. جرّب تاني.';
    }
}
