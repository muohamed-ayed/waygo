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
        'lost' => 'نسيت حاجة في العربية',
        'app' => 'مشكلة في التطبيق',
        'other' => 'أخرى',
    ];

    protected $fillable = ['user_id', 'ride_id', 'category', 'subject', 'message', 'photo_path', 'reply_media_path', 'reply_media_kind', 'status', 'admin_reply', 'replied_at'];

    protected $casts = ['replied_at' => 'datetime'];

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
