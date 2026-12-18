<?php

namespace App\Support;

/**
 * Arabic -> English phrase translator used when the site language is English.
 *
 * The dictionary lives in lang/en.json (Arabic phrase => English text). Matching is done on whole
 * Arabic words only (never inside a longer Arabic word) and the longest phrases are applied first.
 */
class Translator
{
    private static ?array $map = null;

    /** @var string[] regex chunks, longest phrases first */
    private static array $chunks = [];

    /** The translation dictionary. */
    public static function map(): array
    {
        if (self::$map === null) {
            $path = lang_path('en.json');
            $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
            $map = is_array($decoded) ? $decoded : [];
            uksort($map, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            self::$map = $map;

            $letters = '\x{0600}-\x{06FF}';
            foreach (array_chunk(array_keys($map), 60) as $keys) {
                $alts = implode('|', array_map(fn ($k) => preg_quote($k, '/'), $keys));
                self::$chunks[] = '/(?<![' . $letters . '])(?:' . $alts . ')(?![' . $letters . '])/u';
            }
        }

        return self::$map;
    }

    /** True when lang/en.json shipped with entries; the language switch only shows when it is true. */
    public static function hasDictionary(): bool
    {
        return self::map() !== [];
    }

    /** Translates one text into English, or returns it unchanged. */
    public static function translate(string $text): string
    {
        if ($text === '' || ! preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
            return $text;
        }

        $map = self::map();

        foreach (self::$chunks as $regex) {
            $out = preg_replace_callback($regex, fn (array $m) => $map[$m[0]] ?? $m[0], $text);
            if ($out !== null) {
                $text = $out;
            }
        }

        return $text;
    }

    /** The dictionary entry for a whole string, or null when the string is not a key. */
    public static function exact(string $text): ?string
    {
        $map = self::map();

        return array_key_exists($text, $map) ? $map[$text] : null;
    }

    /**
     * Translate a rendered page by whole text nodes and whole attribute values only.
     *
     * Replacing phrases inside a longer sentence leaves one sentence half Arabic and half English,
     * which is worse than leaving the sentence in one language. A node that is not a dictionary key
     * stays as it is, and that untranslated string is what the i18n audit lists for translation.
     */
    public static function translateHtml(string $html): string
    {
        $out = preg_replace_callback('/>([^<>]+)</u', function (array $m) {
            $raw = $m[1];
            $trim = trim($raw);
            if ($trim === '') {
                return $m[0];
            }
            $en = self::exact($trim);

            if ($en === null) {
                // "65.00 EGP" and "4.2 km": a value followed by a unit or a currency that is a key.
                // The number stays as it is and only the tail is replaced, so the line never reads
                // half in one language and half in the other.
                $en = self::valueThenKey($trim);
            }

            if ($en === null) {
                /* A message the server built around a value ("Trip cancelled. You owe 15 EGP ...")
                   is several dictionary phrases in one text node. It is replaced only when the
                   whole node comes out with no Arabic left, so a half-covered sentence stays as it
                   was instead of reading half in each language. */
                $mixed = self::translate($trim);
                if (! preg_match('/[\x{0600}-\x{06FF}]/u', $mixed)) {
                    $en = $mixed;
                }
            }

            return $en === null ? $m[0] : '>' . str_replace($trim, $en, $raw) . '<';
        }, $html);

        $out = preg_replace_callback('/(placeholder|title|aria-label|alt|data-label|data-confirm|data-confirm-ok|data-confirm-cancel|data-name)="([^"]*)"/u', function (array $m) {
            $en = self::exact(html_entity_decode($m[2], ENT_QUOTES));

            return $en === null ? $m[0] : $m[1] . '="' . htmlspecialchars($en, ENT_QUOTES) . '"';
        }, (string) $out);

        return (string) self::translateScripts((string) $out);
    }

    /** "65.00 EGP" is a value plus a whole unit key at the end, so it translates as one. */
    private static function valueThenKey(string $text): ?string
    {
        if (! preg_match('/^(.*[0-9\x{0660}-\x{0669}][0-9.,\x{0660}-\x{0669}]*)(\s*)(.+)$/u', $text, $m)) {
            return null;
        }

        $en = self::exact($m[3]);
        if ($en === null) {
            return null;
        }

        $out = $m[1] . ' ' . $en;

        /* "1 minute . 80 metres" would come out as "1 minute . 80 m": the tail matched, the head
           did not. Only a result with no Arabic left is worth returning. */
        return preg_match('/[\x{0600}-\x{06FF}]/u', $out) ? null : $out;
    }

    /**
     * Translate whole string literals inside inline scripts.
     *
     * A page script writes its own labels ("Looking for a captain"), and those never pass through
     * a text node, so the pass above cannot see them. Only a literal that is exactly a dictionary
     * key is replaced, and only inside quotes, so identifiers, regexes and comparisons stay as they
     * are; a literal that is not a key is left alone rather than half translated.
     */
    public static function translateScripts(string $html): string
    {
        if (! preg_match('/[\x{0600}-\x{06FF}]/u', $html)) {
            return $html;
        }

        $map = self::map();

        return (string) preg_replace_callback('/(<script\b[^>]*>)(.*?)(<\/script>)/is', function (array $m) use ($map) {
            $body = $m[2];
            if (! preg_match('/[\x{0600}-\x{06FF}]/u', $body)) {
                return $m[0];
            }

            $body = preg_replace_callback('/"((?:[^"\\\\]|\\\\.)*)"(?!\s*:)|\'((?:[^\'\\\\]|\\\\.)*)\'(?!\s*:)/u', function (array $q) use ($map) {
                $raw = $q[1] !== '' ? $q[1] : $q[2];
                if ($raw === '' || ! array_key_exists($raw, $map)) {
                    return $q[0];
                }

                return json_encode($map[$raw], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }, $body);

            return $m[1] . (string) $body . $m[3];
        }, $html);
    }

    /**
     * Recursively translate every string in a decoded JSON payload.
     *
     * Same rule as a text node: a whole value that is a key, or a value plus a unit key, or a
     * sentence whose every phrase is covered. A place name inside a payload is left alone, which
     * is what kept "Kharga General Hospital" from being half translated into "Hospital Kharga".
     */
    public static function translateData(mixed $data): mixed
    {
        if (is_string($data)) {
            $exact = self::exact($data);
            if ($exact !== null) {
                return $exact;
            }
            $tail = self::valueThenKey($data);
            if ($tail !== null) {
                return $tail;
            }
            $mixed = self::translate($data);

            return preg_match('/[\x{0600}-\x{06FF}]/u', $mixed) ? $data : $mixed;
        }
        if (is_array($data)) {
            foreach ($data as $k => $v) {
                $data[$k] = self::translateData($v);
            }
        }

        return $data;
    }

    /**
     * Dictionary entries a page script may look up.
     *
     * forScript() only knew the keys inside one js file, so an inline script that called
     * WG.tr('last update') found nothing in the dictionary and printed the Arabic. Every phrase the
     * views and the js files contain is offered instead, in one cached pass.
     */
    public static function forPage(): array
    {
        static $out = null;

        if ($out !== null) {
            return $out;
        }

        $sources = '';
        foreach (glob(resource_path('views/**/*.blade.php')) ?: [] as $file) {
            $sources .= (string) file_get_contents($file);
        }
        foreach (glob(public_path('js/*.js')) ?: [] as $file) {
            $sources .= (string) file_get_contents($file);
        }

        $out = [];
        foreach (self::map() as $ar => $en) {
            if (str_contains($sources, $ar)) {
                $out[$ar] = $en;
            }
        }

        return $out;
    }

    /** Dictionary entries whose Arabic phrase appears in the given script file (for client-side use). */
    public static function forScript(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }
        $source = (string) file_get_contents($path);
        $out = [];
        foreach (self::map() as $ar => $en) {
            if (str_contains($source, $ar)) {
                $out[$ar] = $en;
            }
        }

        return $out;
    }
}
