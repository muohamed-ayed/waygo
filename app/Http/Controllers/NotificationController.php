<?php
/** The notifications list and the mark-as-read action. */

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** The user's notifications. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $en = app()->getLocale() === 'en';

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->latest()->limit(12)->get()->map(fn ($n) => [
                'id' => $n->id,
                'kind' => $n->data['kind'] ?? 'info',
                'title' => ($en ? ($n->data['title_en'] ?? null) : null) ?? $n->data['title'] ?? '',
                'body' => ($en ? ($n->data['body_en'] ?? null) : null) ?? $n->data['body'] ?? '',
                'ride_id' => $n->data['ride_id'] ?? null,
                'read' => $n->read_at !== null,
                'age' => \App\Support\Digits::ago($n->created_at),
            ])->values(),
        ]);
    }

    /** Marks the user's notifications as read. */
    public function markRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['ok' => true, 'unread' => 0]);
    }
}
