<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    public const CATEGORIES = [
        'fare' => 'مشكلة في الأجرة',
        'captain' => 'سلوك الكابتن / الراكب',
        'vehicle' => 'مشكلة في العربية',
        'lost' => 'نسيت حاجة في العربية',
        'app' => 'مشكلة في التطبيق',
        'other' => 'أخرى',
    ];

    /**
     * The list the person in front of the form actually needs.
     *
     * A rider complains about the captain and the fare; a captain is the one being complained
     * about, and what he needs to report is the rider's behaviour, his earnings and his car.
     */
    public static function categoriesFor(?User $user): array
    {
        if ($user?->role === 'driver') {
            return [
                'captain' => 'سلوك الراكب',
                'fare' => 'مشكلة في الأرباح أو التحصيل',
                'vehicle' => 'مشكلة في العربية',
                'lost' => 'الراكب نسي حاجة في العربية',
                'app' => 'مشكلة في التطبيق',
                'other' => 'أخرى',
            ];
        }

        if ($user?->role === 'passenger') {
            /* The rider's list is his own: the captain's behaviour (not "the captain or the rider"),
               something he left in the car, the app itself, and the fare. Nothing else, and no
               "other" catch-all sitting under them. */
            return [
                'captain' => 'سلوك الكابتن',
                'lost' => 'نسيت حاجة في العربية',
                'app' => 'مشكلة في التطبيق',
                'fare' => 'مشكلة في الأجرة',
            ];
        }

        return self::CATEGORIES;
    }

    /** One neutral label for a stored ticket, whoever is reading it. */
    public static function labelFor(?string $key): string
    {
        return self::CATEGORIES[$key] ?? self::CATEGORIES['other'];
    }

    protected $fillable = ['user_id', 'ride_id', 'category', 'subject', 'message', 'photo_path', 'reply_media_path', 'reply_media_kind', 'status', 'admin_reply', 'replied_at'];

    protected $casts = ['replied_at' => 'datetime'];

    /** The user who opened the ticket. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The whole back-and-forth, oldest first, each turn with its own words and media. */
    public function replies(): HasMany
    {
        return $this->hasMany(SupportReply::class)->orderBy('id');
    }
}
