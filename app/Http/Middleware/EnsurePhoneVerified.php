<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends a user with a pending phone verification code to the code screen. Accounts without a pending code pass. */
class EnsurePhoneVerified
{
    /** Sends a user with an unverified phone to the verification page. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->phone_verified_at === null && $user->phone_otp_hash !== null) {
            return $request->expectsJson()
                ? response()->json(['message' => 'phone_unverified'], 403)
                : redirect()->route('phone.verify');
        }

        return $next($request);
    }
}
