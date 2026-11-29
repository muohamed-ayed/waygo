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
