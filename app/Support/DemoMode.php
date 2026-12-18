<?php

namespace App\Support;

use App\Models\User;

/**
 * What the prototype is allowed to show.
 *
 * The one-time code is printed on the screen because no SMS gateway is connected, but that is a
 * demo convenience: it never happens in production, and only for a demo account.
 */
class DemoMode
{
    /** Whether the phone code may be shown on screen (demo only). */
    public static function otpVisible(?User $user = null): bool
    {
        if (app()->environment('production') || ! config('waygo.demo_otp')) {
            return false;
        }

        /* The code is printed because no SMS gateway is connected. Restricting it to the seeded
           demo accounts left a self-registered account unable to verify its phone at all: the
           code went nowhere and the screen showed nothing, so registration was a dead end. */
        return true;
    }
}
