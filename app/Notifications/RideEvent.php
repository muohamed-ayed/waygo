<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Lightweight in-app notification (database channel only).
 */
class RideEvent extends Notification
{
    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public ?int $rideId = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'ride_id' => $this->rideId,
        ];
    }
}
