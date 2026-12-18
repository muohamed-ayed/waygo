<?php

namespace App\Support;

/** Cache-busting query value from the file CONTENT, so a copied-over tree can never serve a stale script or stylesheet. */
class AssetVersion
{
    private static array $memo = [];

    /** A version string for a static file, so browsers reload it when it changes. */
    public static function of(string $path): string
    {
        $full = public_path($path);
        if (! is_file($full)) {
            return '0';
        }
        $key = $full . '|' . filemtime($full) . '|' . filesize($full);

        return self::$memo[$key] ??= substr(md5_file($full) ?: '0', 0, 10);
    }
}
