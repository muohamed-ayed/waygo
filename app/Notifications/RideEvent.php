<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Lightweight in-app notification (database channel only).
 */
class RideEvent extends Notification
{
    /**
     * Both languages are stored at write time, because the notification is read later in
     * whatever language the reader has picked. English falls back to the Arabic text.
     */
    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public ?int $rideId = null,
        public ?string $titleEn = null,
        public ?string $bodyEn = null,
    ) {
    }

    /** The channels this notification uses. */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** The notification as it is stored. */
    public function toArray(object $notifiable): array
    {
        // Both languages are stored; the reader's language is picked when the notification is read,
        // because the same row can be opened after the reader has switched language.
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'title_en' => $this->titleEn,
            'body_en' => $this->bodyEn,
            'ride_id' => $this->rideId,
        ];
    }
}
