<?php

namespace App\Http\Controllers;

use App\Models\Ride;
use App\Models\RideMessage;
use App\Notifications\RideEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Short text chat between the passenger and the captain of an active ride. */
class RideChatController extends Controller
{
    /** Refuses a chat the user is not part of. */
    private function authorizeChat(Request $request, Ride $ride): void
    {
        $user = $request->user();
        abort_unless($ride->user_id === $user->id || $ride->driver_id === $user->id, 403);
        abort_unless($ride->status === 'accepted', 409, 'المحادثة متاحة أثناء الرحلة فقط.');
    }

    /** The ride's messages. */
    public function index(Request $request, Ride $ride): JsonResponse
    {
        $user = $request->user();
        abort_unless($ride->user_id === $user->id || $ride->driver_id === $user->id, 403);
        $after = (int) $request->query('after', 0);

        $messages = RideMessage::where('ride_id', $ride->id)->where('id', '>', $after)
            ->orderBy('id')->limit(100)->get()
            ->map(fn (RideMessage $m) => [
                'id' => $m->id,
                'mine' => $m->user_id === $user->id,
                'body' => $m->body,
                'at' => \App\Support\Dates::time($m->created_at),
            ]);

        return response()->json(['messages' => $messages, 'open' => $ride->status === 'accepted']);
    }

    /** Sends a message in the ride's chat. */
    public function store(Request $request, Ride $ride): JsonResponse
    {
        $this->authorizeChat($request, $ride);
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);
        $user = $request->user();

        $m = RideMessage::create(['ride_id' => $ride->id, 'user_id' => $user->id, 'body' => trim($data['body'])]);

        $other = $ride->user_id === $user->id ? $ride->driver : $ride->user;
        $other?->notify(new RideEvent('chat', 'رسالة جديدة', $user->name . ': ' . mb_strimwidth($m->body, 0, 80, '...'), $ride->id, 'New message', $user->name . ': ' . mb_strimwidth($m->body, 0, 80, '...')));

        return response()->json(['ok' => true, 'id' => $m->id]);
    }
}
