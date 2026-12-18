<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One turn of a support conversation: the rider's or support's, with its own media. */
class SupportReply extends Model
{
    protected $fillable = ['support_ticket_id', 'author_id', 'role', 'body', 'media_path', 'media_kind'];

    /** The ticket this reply belongs to. */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    /** The person who wrote the reply. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
