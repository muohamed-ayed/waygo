<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicket extends Model
{
    public const CATEGORIES = [
        'fare' => 'مشكلة في الأجرة',
        'captain' => 'سلوك الكابتن / الراكب',
        'lost' => 'نسيت حاجة في العربية',
        'app' => 'مشكلة في التطبيق',
        'other' => 'أخرى',
    ];

    protected $fillable = ['user_id', 'ride_id', 'category', 'subject', 'message', 'status', 'admin_reply', 'replied_at'];

    protected $casts = ['replied_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
