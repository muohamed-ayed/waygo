<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers for every HTML response.
 *
 * The enforcing headers below are safe with the current markup and stop the common
 * clickjacking, MIME-sniffing and referrer leaks. A Content-Security-Policy is sent in
 * report-only mode: the pages use inline scripts and load map tiles and the Google Maps SDK,
 * so enforcing it before the browser reports are reviewed would silently break the maps.
 */
class SecurityHeaders
{
    /** Adds the security headers to the response. */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof Response) {
            return $response;
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), microphone=(self), payment=(), geolocation=(self)',
            'X-Permitted-Cross-Domain-Policies' => 'none',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        foreach ($headers as $key => $value) {
            if (! $response->headers->has($key)) {
                $response->headers->set($key, $value);
            }
        }

        // Report-only: the browser records violations in the console and sends nothing to a
        // collector, so a wrong directive costs a console line, never a broken page.
        if ($response->headers->get('Content-Type') && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Content-Security-Policy-Report-Only', implode('; ', [
                "default-src 'self'",
                "img-src 'self' data: blob: https://*.googleapis.com https://*.gstatic.com https://*.tile.openstreetmap.org https://*.basemaps.cartocdn.com https://*.openfreemap.org https://server.arcgisonline.com",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://maps.googleapis.com https://maps.gstatic.com",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://maps.googleapis.com",
                "font-src 'self' data: https://fonts.gstatic.com",
                "connect-src 'self' blob: https://maps.googleapis.com https://*.tile.openstreetmap.org https://*.basemaps.cartocdn.com https://*.openfreemap.org https://overpass-api.de https://overpass.kumi.systems https://router.project-osrm.org",
                "frame-src 'self' https://www.google.com",
                "worker-src 'self' blob:; object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ]));
        }

        // Only over HTTPS, so a plain-HTTP LAN demo is not locked out of its own assets.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
