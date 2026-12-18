<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One turn of the WAYGO assistant conversation. */
class AssistantMessage extends Model
{
    public const KEEP_DAYS = 30;
    public const KEEP_MESSAGES = 200;

    protected $fillable = ['user_id', 'role', 'text', 'media_url', 'media_kind', 'places', 'source'];

    protected $casts = ['places' => 'array'];

    /** The user the message belongs to. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Write one turn and keep the record inside the agreed window and cap. */
    public static function record(int $userId, string $role, string $text, ?array $places = null, ?string $source = null, ?string $mediaUrl = null, ?string $mediaKind = null): void
    {
        self::create([
            'user_id' => $userId,
            'role' => $role,
            'text' => mb_substr($text, 0, 2000),
            'media_url' => $mediaUrl,
            'media_kind' => $mediaKind,
            'places' => $places ?: null,
            'source' => $source,
        ]);

        self::where('user_id', $userId)->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

        $old = self::where('user_id', $userId)->orderByDesc('id')->skip(self::KEEP_MESSAGES)->take(1000)->pluck('id');
        if ($old->isNotEmpty()) {
            self::whereIn('id', $old)->delete();
        }
    }
}
