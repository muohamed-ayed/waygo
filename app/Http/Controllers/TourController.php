<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Records that a user has seen the guided tour for their role.
 *
 * Why: the tour must run exactly once. If it reopens on every visit the user
 * gets annoyed and closes the app (that is the whole point of the onboarding
 * pattern we are copying). The browser also keeps a localStorage flag so the
 * tour does not even flash while this request is in flight, but the database
 * is the source of truth so it follows the user to a new device.
 */
class TourController extends Controller
{
    /** Marks the guided tour as seen. */
    public function seen(Request $request)
    {
        $data = $request->validate([
            'tour' => ['required', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $seen = is_array($user->tour_seen) ? $user->tour_seen : [];
        $seen[$data['tour']] = now()->toIso8601String();

        $user->forceFill(['tour_seen' => $seen])->save();

        return response()->json(['ok' => true]);
    }
}
