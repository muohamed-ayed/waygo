<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * gzip the text responses this app sends, when the browser accepts it.
 *
 * Apache is covered by public/.htaccess (mod_deflate), but `php artisan serve` is not: the PHP
 * built-in server hands every CSS, JS and JSON file over as it sits on disk, and every page it
 * renders uncompressed. On a phone that is the difference between a 125 KB rider screen and a
 * 28 KB one. A response that already carries Content-Encoding is left alone, so an Apache or
 * nginx install that gzips first is not compressed twice.
 */
class CompressResponse
{
    /** Types worth compressing, and the level that pays without spending CPU. */
    private const TYPES = [
        'text/html',
        'text/plain',
        'text/css',
        'text/xml',
        'text/javascript',
        'application/javascript',
        'application/x-javascript',
        'application/json',
        'application/xml',
        'application/rss+xml',
        'application/manifest+json',
        'image/svg+xml',
    ];

    /** Below this, the gzip header costs more than it saves. */
    private const MIN_BYTES = 1024;

    /** Compresses the response when it is worth it. */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldCompress($request, $response)) {
            return $response;
        }

        $compressed = gzencode($response->getContent(), 6);

        // gzencode returns false only when zlib is missing; send the plain body then.
        if ($compressed === false) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));
        // The same URL answers differently by Accept-Encoding, so caches must key on it.
        $response->headers->set('Vary', 'Accept-Encoding', false);

        return $response;
    }

    /** Whether this response is worth compressing. */
    private function shouldCompress(Request $request, Response $response): bool
    {
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return false;
        }

        if (! $response->isSuccessful() && ! $response->isRedirection()) {
            return false;
        }

        // Already encoded by the web server or by PHP itself.
        if ($response->headers->has('Content-Encoding')) {
            return false;
        }

        if (! $response->headers->has('Content-Type')) {
            return false;
        }

        if (! str_contains(strtolower((string) $request->headers->get('Accept-Encoding')), 'gzip')) {
            return false;
        }

        $type = strtolower($response->headers->get('Content-Type'));
        $type = trim(explode(';', $type)[0]);

        if (! in_array($type, self::TYPES, true)) {
            return false;
        }

        return strlen((string) $response->getContent()) >= self::MIN_BYTES;
    }
}
