<?php

namespace App\Models;

use App\Support\Cities;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Ride extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'accepted', 'completed', 'cancelled'];

    public const STATUS_LABELS = [
        'pending' => 'وارد',
        'accepted' => 'مقبولة',
        'completed' => 'مكتملة',
        'cancelled' => 'ملغاة',
    ];

    /** Fine-grained label derived from status + lifecycle timestamps. */
    public const STAGE_LABELS = [
        'searching' => 'جارٍ البحث عن كابتن',
        'en_route' => 'الكابتن في الطريق إليك',
        'arrived' => 'الكابتن وصل نقطة الالتقاط',
        'start_pending' => 'في انتظار تأكيد الراكب',
        'on_trip' => 'الرحلة جارية',
        'completed' => 'اكتملت الرحلة',
        'cancelled' => 'أُلغيت الرحلة',
    ];

    public const CANCEL_REASONS = [
        'changed_mind' => 'غيرت رأيي',
        'wrong_pickup' => 'حددت نقطة الانطلاق غلط',
        'too_long' => 'الانتظار طول',
        'found_other' => 'لقيت وسيلة تانية',
        'price' => 'السعر مش مناسب',
        'other' => 'سبب تاني',
    ];

    protected $fillable = [
        'tip_egp',
        'cancel_reason',
        'user_id',
        'driver_id',
        'payment_method',
        'offered_fare_egp',
        'offer_outcome',
        'quoted_fare_egp',
        'wait_fee_egp',
        'wait_minutes',
        'pickup_lat',
        'pickup_lng',
        'dropoff_lat',
        'dropoff_lng',
        'city',
        'pickup_point',
        'dropoff_point',
        'distance_km',
        'fare_egp',
        'status',
        'commission_rate',
        'platform_fee_egp',
        'driver_earnings_egp',
        'completed_at',
        'accepted_at',
        'arrived_at',
        'started_at',
        'start_requested_at',
        'cancel_fee_unpaid_egp',
        'cancelled_at',
        'route_provider',
        'is_demo',
        'ride_type',
        'is_intercity',
        'wallet_paid',
        'promo_code',
        'discount_egp',
        'share_token',
        'cancel_fee_egp',
        'driver_rating',
        'rider_rating',
        'rating_comment',
    ];

    /** The rider who asked for the ride. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** The captain driving the ride. */
    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * A ride belongs to the same world as the rider who ordered it: a demo rider's request is a demo
     * ride, and a real rider's request is real. The captain feed only offers rides that match the
     * captain's own world, so without this a demo captain never sees a ride ordered from a demo
     * account during a rehearsal.
     */
    protected static function booted(): void
    {
        static::creating(function (Ride $ride) {
            if (! isset($ride->is_demo) && $ride->user_id) {
                $ride->is_demo = (bool) User::whereKey($ride->user_id)->value('is_demo');
            }
        });
    }

    /** The types of the stored values. */
    protected function casts(): array
    {
        return [
            'fare_egp' => 'decimal:2',
            'offered_fare_egp' => 'decimal:2',
            'quoted_fare_egp' => 'decimal:2',
            'wait_fee_egp' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'platform_fee_egp' => 'decimal:2',
            'driver_earnings_egp' => 'decimal:2',
            'completed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'arrived_at' => 'datetime',
            'started_at' => 'datetime',
            'start_requested_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_demo' => 'boolean',
            'is_intercity' => 'boolean',
            'wallet_paid' => 'boolean',
        ];
    }

    /** The step of the ride the rider sees. */
    public function getStageAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'searching',
            /* The captain says he is ready, the rider confirms from his phone, and only then
               does the trip run. Until the rider answers the stage sits between arrived and on_trip. */
            'accepted' => $this->started_at
                ? 'on_trip'
                : ($this->start_requested_at ? 'start_pending' : ($this->arrived_at ? 'arrived' : 'en_route')),
            'completed' => 'completed',
            default => 'cancelled',
        };
    }

    /** The label of that step. */
    public function getStageLabelAttribute(): string
    {
        return self::STAGE_LABELS[$this->stage] ?? $this->status;
    }

    /** The label of the ride's status. */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** The city label of the ride. */
    public function getCityLabelAttribute(): string
    {
        return Cities::label($this->city);
    }

    /**
     * How this ride was paid, in the words the rider used: cash goes to the captain, the wallet
     * is his balance, and an online method is its own name. A receipt that says "cash" after a
     * wallet payment is a lie about his own money.
     */
    public function paymentLabel(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $key = (string) ($this->payment_method ?: 'cash');

        if ($key === 'cash') {
            return $locale === 'en' ? 'Cash to the captain' : 'كاش للكابتن';
        }
        if ($key === 'wallet') {
            return $locale === 'en' ? 'Wallet' : 'المحفظة';
        }

        $methods = (array) config('payments.methods', []);
        if (isset($methods[$key])) {
            return (string) ($methods[$key][$locale] ?? $methods[$key]['ar'] ?? $key);
        }

        return $key;
    }

    /**
     * What a cancelled ride did to the rider's money, as facts rather than a sentence: the fee,
     * what came back, what was taken from the wallet and what is still owed. The card on the
     * rider's screen and the printed receipt both read this, so they cannot tell two stories.
     */
    public function cancellationFacts(): array
    {
        $fee = round((float) ($this->cancel_fee_egp ?? 0), 2);
        $unpaid = round((float) ($this->cancel_fee_unpaid_egp ?? 0), 2);
        $tx = \App\Models\PaymentTransaction::where('ride_id', $this->id)
            ->where('purpose', 'ride')
            ->latest('id')
            ->first();

        $paidOnline = $tx && in_array($tx->status, ['paid', 'refunded'], true) ? round((float) $tx->amount_egp, 2) : 0.0;
        $refunded = $tx && $tx->status === 'refunded' ? round((float) $tx->refund_egp, 2) : 0.0;
        /* A wallet ride is charged when it completes, so a cancellation before that takes
           nothing out of the balance. Only the fee can touch the wallet here. */
        $walletTaken = ($tx === null && $fee > 0) ? round(max(0, $fee - $unpaid), 2) : 0.0;

        return [
            'fee' => $fee,
            'unpaid' => $unpaid,
            'paid_online' => $paidOnline,
            'refunded' => $refunded,
            'wallet_taken' => $walletTaken,
            'method' => (string) ($this->payment_method ?: 'cash'),
            'reason' => $this->cancel_reason ? (self::CANCEL_REASONS[$this->cancel_reason] ?? null) : null,
        ];
    }

    /** The same facts as one line per thing that happened to the money. */
    public function cancellationLines(): array
    {
        $f = $this->cancellationFacts();
        $d = fn ($v) => \App\Support\Digits::ar(number_format((float) $v, 2));
        $lines = [];

        if ($f['refunded'] > 0) {
            $lines[] = 'رجع لك ' . $d($f['refunded']) . ' ج.م على نفس وسيلة الدفع.';
            if ($f['fee'] > 0) {
                $lines[] = 'اتخصم ' . $d($f['fee']) . ' ج.م رسوم إلغاء، لأن الكابتن كان قبل الرحلة.';
            }
        } elseif ($f['wallet_taken'] > 0) {
            $lines[] = 'اتخصم ' . $d($f['wallet_taken']) . ' ج.م رسوم إلغاء من محفظتك.';
        } elseif ($f['fee'] > 0 && $f['unpaid'] > 0) {
            $lines[] = 'رسوم الإلغاء ' . $d($f['fee']) . ' ج.م، ومقدرناش نخصمها من محفظتك.';
        } elseif ($f['fee'] > 0) {
            $lines[] = 'اتخصم ' . $d($f['fee']) . ' ج.م رسوم إلغاء.';
        } else {
            $lines[] = 'مفيش أي مبلغ اتخصم — الإلغاء كان مجاني.';
        }

        if ($f['unpaid'] > 0) {
            $lines[] = 'عليك ' . $d($f['unpaid']) . ' ج.م رسوم إلغاء مش مدفوعة، بتتسدد قبل طلب رحلة جديدة.';
        }

        return $lines;
    }

    /** Applies the admin's filters to the rides list. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(($filters['status'] ?? null) && in_array($filters['status'], self::STATUSES, true),
                fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(($filters['city'] ?? null) && in_array($filters['city'], Cities::keys(), true),
                fn (Builder $q) => $q->where('city', $filters['city']))
            ->when(trim((string) ($filters['q'] ?? '')) !== '', function (Builder $q) use ($filters) {
                $term = trim((string) $filters['q']);
                $id = (int) preg_replace('/\D+/', '', $term);
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';

                $q->where(function (Builder $w) use ($id, $like, $term) {
                    if ($id > 0 && preg_match('/^(#?\s*WG-?)?\s*\d+$/i', $term)) {
                        $w->orWhere('id', $id);
                    }
                    $w->orWhere('pickup_point', 'like', $like)
                        ->orWhere('dropoff_point', 'like', $like)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $like))
                        ->orWhereHas('driver', fn (Builder $d) => $d->where('name', 'like', $like));
                });
            });
    }

    /** The vehicle a service type needs, from config: economy, comfort and xl are cars, motorcycle is a scooter. */
    public static function vehicleForType(?string $rideType): string
    {
        $vehicle = (string) config('waygo.ride_types.' . $rideType . '.vehicle', 'car');

        return $vehicle === 'motorcycle' ? 'scooter' : $vehicle;
    }

    /**
     * A trip may only be served by a captain whose registered vehicle matches its service type.
     * A car captain cannot take a scooter trip, and a scooter captain cannot take a car trip.
     */
    public static function servedBy(?string $rideType, ?string $vehicleType): bool
    {
        $have = $vehicleType === 'motorcycle' ? 'scooter' : ($vehicleType ?: 'car');

        return self::vehicleForType($rideType) === $have;
    }

    /** Service types a given vehicle can serve, for filtering the captain feed in SQL. */
    public static function typesForVehicle(?string $vehicleType): array
    {
        $have = $vehicleType === 'motorcycle' ? 'scooter' : ($vehicleType ?: 'car');

        return array_keys(array_filter((array) config('waygo.ride_types', []), fn ($t) => ((($t['vehicle'] ?? 'car') === 'motorcycle') ? 'scooter' : ($t['vehicle'] ?? 'car')) === $have));
    }
}
