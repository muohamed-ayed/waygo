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

            return $en === null ? $m[0] : '>' . str_replace($trim, $en, $raw) . '<';
        }, $html);

        $out = preg_replace_callback('/(placeholder|title|aria-label|alt)="([^"]*)"/u', function (array $m) {
            $en = self::exact(html_entity_decode($m[2], ENT_QUOTES));

            return $en === null ? $m[0] : $m[1] . '="' . htmlspecialchars($en, ENT_QUOTES) . '"';
        }, (string) $out);

        return (string) $out;
    }

    /** Recursively translate every string in a decoded JSON payload. */
    public static function translateData(mixed $data): mixed
    {
        if (is_string($data)) {
            return self::translate($data);
        }
        if (is_array($data)) {
            foreach ($data as $k => $v) {
                $data[$k] = self::translateData($v);
            }
        }

        return $data;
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
