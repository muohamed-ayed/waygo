<?php

namespace App\Http\Middleware;

use App\Support\Translator;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the site language (Arabic by default, English on request) and, for English,
 * translates the rendered HTML / JSON through lang/en.json.
 */
class SetLocale
{
    public const LOCALES = ['ar', 'en'];

    /** Applies the request's language. */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale') ?: $request->cookie('locale');
        if (! in_array($locale, self::LOCALES, true)) {
            $locale = 'ar';
        }
        app()->setLocale($locale);

        $response = $next($request);

        if ($locale !== 'en') {
            return $response;
        }

        // User-written or AI-written text must never be run through the dictionary.
        if ($request->routeIs('assistant.ask', 'rides.messages', 'rides.messages.store')) {
            return $response;
        }

        if ($response instanceof JsonResponse) {
            $response->setData(Translator::translateData($response->getData(true)));

            return $response;
        }

        $type = (string) $response->headers->get('Content-Type', '');
        if (str_contains($type, 'text/html') && ! $response->isRedirection()) {
            $content = $response->getContent();
            if (is_string($content) && $content !== '') {
                $response->setContent(Translator::translateHtml($content));
            }
        }

        return $response;
    }
}
