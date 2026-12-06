<?php
/**
 * Rebuilds public/css/waygo.bundle.css from the three source stylesheets.
 *
 * The app loads one stylesheet (the bundle), so the bundle has to be the concatenation of the
 * sources in this exact order, minified: comments and the whitespace a browser does not need are
 * removed, string contents and calc() spacing are left alone. Run after editing any source:
 *   php tools/build-css.php
 */

function waygo_minify_css(string $css): string
{
    $out = '';
    $len = strlen($css);
    $i = 0;
    $quote = null;
    while ($i < $len) {
        $c = $css[$i];
        if ($quote !== null) {
            $out .= $c;
            if ($c === '\\' && $i + 1 < $len) {
                $out .= $css[$i + 1];
                $i += 2;
                continue;
            }
            if ($c === $quote) {
                $quote = null;
            }
            $i++;
            continue;
        }
        if ($c === '"' || $c === "'") {
            $quote = $c;
            $out .= $c;
            $i++;
            continue;
        }
        if ($c === '/' && $i + 1 < $len && $css[$i + 1] === '*') {
            $end = strpos($css, '*/', $i + 2);
            $i = $end === false ? $len : $end + 2;
            continue;
        }
        if (preg_match('/\s/', $c)) {
            $j = $i;
            while ($j < $len && preg_match('/\s/', $css[$j])) {
                $j++;
            }
            $prev = $out === '' ? '' : substr($out, -1);
            $next = $j < $len ? $css[$j] : '';
            // A space after ")" is kept: ":not(.a) .b" is a descendant selector, and without the
            // space it silently becomes ":not(.a).b", a different rule.
            if ($prev !== '' && ! in_array($prev, ['{', '}', ';', ':', ',', '>', '('], true)
                && $next !== '' && ! in_array($next, ['{', '}', ';', ':', ',', '>', ')'], true)) {
                $out .= ' ';
            }
            $i = $j;
            continue;
        }
        $out .= $c;
        $i++;
    }
    return trim($out);
}

function waygo_build_css(string $root): string
{
    $out = '';
    foreach (['waygo.css', 'luxe.css', 'wow.css'] as $part) {
        $path = $root . '/public/css/' . $part;
        if (! is_file($path)) {
            throw new RuntimeException("missing stylesheet: public/css/{$part}");
        }
        $out .= waygo_minify_css((string) file_get_contents($path));
    }
    return $out;
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $root = dirname(__DIR__);
    $out = waygo_build_css($root);
    file_put_contents($root . '/public/css/waygo.bundle.css', $out);
    echo 'bundle rebuilt: ' . strlen($out) . " bytes from 3 stylesheets\n";
}
