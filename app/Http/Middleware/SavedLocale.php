<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

/**
 * The language for responses that never reach a route. An unmatched URL is answered by the error
 * views, and the web group (which reads the visitor's saved choice) does not run for it, so an
 * English visitor used to get an Arabic 404. This reads the same saved choice the site uses
 * everywhere else: the session when it is already open, otherwise the locale cookie. Nothing is
 * guessed from the browser: with no saved choice the site stays Arabic, as it does everywhere.
 */
class SavedLocale
{
    /** Applies the language the user chose. */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->saved($request);

        app()->setLocale(in_array($locale, SetLocale::LOCALES, true) ? $locale : (string) config('app.locale'));

        return $next($request);
    }

    /** The language saved for this user. */
    private function saved(Request $request): ?string
    {
        if ($request->hasSession() && $request->session()->isStarted()) {
            $locale = $request->session()->get('locale');
            if (is_string($locale) && $locale !== '') {
                return $locale;
            }
        }

        $cookie = $request->cookie('locale');
        if (! is_string($cookie) || $cookie === '') {
            return null;
        }

        // EncryptCookies has not run yet on this path, so the cookie is still the raw payload.
        // A browser sends the serialized form; a test client sends the plain form; a request that
        // did pass through EncryptCookies sends the value already decrypted. Accept all three.
        foreach ([true, false] as $serialized) {
            try {
                $plain = Crypt::decrypt($cookie, $serialized);
                if (is_string($plain)) {
                    // EncryptCookies prefixes the value with an HMAC of the cookie name.
                    return CookieValuePrefix::remove($plain);
                }
            } catch (\Throwable) {
                // Try the next form.
            }
        }

        return $cookie;
    }
}
