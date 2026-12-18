<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side role gate. Every captain/admin screen sits behind this, so hiding a link
 * is never the only thing protecting it.
 *
 * Usage: ->middleware('role:admin') or ->middleware('role:captain,admin').
 */
class EnsureRole
{
    /** Refuses a user whose role is not one of the allowed ones. */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        foreach ($roles as $role) {
            $allowed = match ($role) {
                'rider' => $user->isRider(),
                'captain' => $user->isCaptain(),
                'admin' => $user->isAdmin(),
                'station_captain' => $user->isStationCaptain(),
                'city_captain' => $user->isCityCaptain(),
                'approved_captain' => $user->isApprovedCaptain(),
                default => false,
            };

            if ($allowed) {
                return $next($request);
            }
        }

        abort(403, __('الصفحة دي مش متاحة لنوع الحساب ده.'));
    }
}
