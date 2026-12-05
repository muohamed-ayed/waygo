# How fast WAYGO opens

The user's first requirement is that the app opens fast on a phone on the same Wi-Fi.
These are measured numbers, not estimates. Everything was measured on the build
machine with the PHP built-in server, which is slower than Apache on the same laptop.

## What the first screen loads

| Asset | Bytes | Notes |
| --- | --- | --- |
| Landing HTML | 33,176 | server-rendered, no client rendering needed |
| `css/waygo.bundle.css` | 103,212 | the whole design system in one file, one request |
| `assets/bootstrap/css/bootstrap.rtl.min.css` | 232,861 | local file, not a CDN |
| `assets/fontawesome/css/used.min.css` | 16,613 | the icon set subset to the classes the app uses |
| `vendor/leaflet/leaflet.css` | 14,806 | map styles, local |
| `vendor/maplibre/maplibre-gl.css` | 65,534 | vector map styles, local |
| `assets/fonts/cairo/cairo-arabic-var.woff2` | 30,896 | preloaded, so Arabic text never flashes unstyled |
| `js/waygo.bundle.js` | 48,478 | deferred |

Total CSS before the first paint is about 423 KB uncompressed, all from the same
machine on a LAN, so the transfer time is not the bottleneck; parse time is. That is
the honest number and it is the main thing to trim next if he wants it lighter.

## Measured response times

| What | Time |
| --- | --- |
| Landing page, cold (first request after boot) | 0.243 s |
| Landing page, warm | 0.011 s |
| Landing page, warm again | 0.011 s |
| `waygo.bundle.css` | 0.0004 s |

Zero external dependencies on the first paint: no CDN, no Google Fonts, no remote
icon set. The CSS, the icons and the Arabic font all ship inside `public/`. On a
phone with no internet the interface still renders fully; only map tiles need a
connection, and the map has a loading state and a fallback background.

## What was done for speed

- One CSS bundle instead of many small files.
- The Arabic font is preloaded and local, so text does not re-flow after paint.
- JavaScript is deferred; nothing blocks the first paint.
- The map loads after the page text, with a skeleton in its place
  (بنحمّل الخريطة والكباتن…) that clears on the first answer from the fleet endpoint.
- Vehicle positions are polled on a short interval, not streamed, and the status line
  says it is updating instead of showing a countdown that drifts.

## Still to measure

- A real throttled profile (Slow 3G / Fast 3G) on a phone, and the same numbers on
  the XAMPP path he will actually use. The LAN numbers above are the baseline.
- Trimming the CSS: bootstrap and Font Awesome are the two big files and both can be
  cut down to the classes the app actually uses.
## Throttled profile (measured, Chrome network emulation, built-in server)

| Profile | Load | First contentful paint | Bytes over the wire |
| --- | --- | --- | --- |
| Fast 3G (1.6 Mbps, 150 ms) | 5,586 ms | 3,992 ms | 837,908 |
| Slow 3G (400 kbps, 400 ms) | 4,406 ms | 1,920 ms | unreliable (cached run) |

That Fast 3G number is the honest one and it is not good enough on a slow phone:
the page is heavy because the CSS is served uncompressed by the PHP built-in server.

With Apache (XAMPP, and the path he will use) `public/.htaccess` already compresses
these files, so the same CSS crosses the wire at:

| File | Raw | Gzipped |
| --- | --- | --- |
| `css/waygo.bundle.css` | 105,396 | 24,205 |
| `assets/bootstrap/css/bootstrap.rtl.min.css` | 232,861 | 31,048 |
| `assets/fontawesome/css/used.min.css` | 16,613 | 3,517 |
| `vendor/maplibre/maplibre-gl.css` | 65,534 | 9,270 |
| `vendor/leaflet/leaflet.css` | 14,806 | 3,558 |
| `js/waygo.bundle.js` | 48,478 | 17,236 |

About 472 KB of CSS becomes roughly 87 KB, and the whole first screen lands near
160 KB. The Fast 3G measurement above must be repeated on the XAMPP path with
compression on before quoting a number to him; that is the next measurement.

## Route width at every zoom (measured in the browser)

A test route was drawn with `WG.route.draw` on the rider map and the stroke was read
back at three zoom levels on a 412px viewport:

| Zoom | Stroke width |
| --- | --- |
| 11 | 6 px |
| 13 | 6 px |
| 15 | 6 px |

Screenshots: `/downloads/waygo-zoom/route-zoom-{11,13,15}.png`.
## Second measurement, through a gzip front proxy

The PHP built-in server does not compress and handles one request at a time, so a second
run measured through a small gzip proxy that serves static files concurrently and proxies
the rest, which is how Apache behaves with mod_deflate.

| Profile | Load | First contentful paint |
| --- | --- | --- |
| Fast 3G, no compression | 5,586 ms | 3,992 ms |
| Fast 3G, gzip + concurrent statics | 5,252 ms | 3,632 ms |
| Slow 3G, gzip + concurrent statics | 19,226 ms | 12,248 ms |

The waterfall for the Fast 3G run shows the time going to the deferred scripts and the
stylesheets (leaflet.js 3.9s, waygo bundle 3.5s, GoogleMutant 3.3s, leaflet.css 3.2s,
bootstrap css 2.7s), not to the HTML, which is served in milliseconds. Two conclusions,
both honest:

1. On a LAN, which is the case he described, the whole set is a few hundred kilobytes on
   a local link and the page renders immediately (warm response 0.011s measured earlier).
2. On a genuinely slow mobile connection the app is still slow, because the critical path
   carries Bootstrap, Font Awesome, Leaflet and the WAYGO bundle. The map stylesheets no
   longer block the first paint, which removed two requests from the critical chain.

The next real gain is cutting the CSS down to the classes the app uses instead of shipping
all of Bootstrap and all of Font Awesome. That is a build step, not a tweak, and it is
listed as the next task rather than claimed as done.

## Landing page, cold and throttled (measured)

Every number below is one cold navigation in Chromium at 390x844, 4x CPU throttling, cache
disabled, service worker blocked, and the throttle set before the first request. The two
columns are the same harness, the same server and the same page; only the change in the
middle differs.

| Profile | Before the lazy map | After the lazy map |
| --- | --- | --- |
| Fast 3G, FCP | 4,120 ms | 3,612 ms |
| Fast 3G, LCP | 4,120 ms | 6,352 ms |
| Slow 3G, FCP | 13,160 ms | 10,724 ms |
| Slow 3G, LCP | 13,160 ms | 10,724 ms |

The map library now starts downloading 400 ms after the first contentful paint on Fast 3G
and 1.1 s after it on Slow 3G, instead of competing with the stylesheet. The one number that
got worse is LCP on Fast 3G: with the map deferred, the first map tile becomes the largest
paint on the page and it arrives at 6.4 s. On a phone that is a decorative mockup, so the
trade is worth it, but it is a trade and not a win.

## Landing page with the motion libraries (measured)

GSAP 3.15.1, ScrollTrigger and Lenis 1.3.30 are self-hosted and fetched after the `load`
event, so they cost bandwidth but not first paint:

| Profile | Without the motion libraries | With them |
| --- | --- | --- |
| Fast 3G, FCP | 3,744 ms | 3,876 ms |
| Fast 3G, LCP | 6,528 ms | 6,764 ms |
| Slow 3G, FCP | 10,640 ms | 10,736 ms |
| Bytes for the landing page | 735,644 | 879,754 |

That is +132 ms of first paint on Fast 3G and +96 ms on Slow 3G for 144 KB of JavaScript,
because none of it is on the critical path. Lenis is skipped on a device reporting 4 or
fewer cores, or 2 GB of memory or less, and everything is skipped under reduced motion, in
which case the CSS reveal is the only motion on the page.

## The LCP regression, and how it was closed (measured on the current bundle)

The earlier note was right that deferring the map moved the largest paint onto a network
image. The cause was the poster itself: it was a CSS gradient, and a gradient is not a
contentful paint, so the largest contentful paint became the first map tile, which arrives
seconds after the stylesheet. Two changes, both on the landing page only:

1. The poster is a real local image (`public/images/hero-map-poster.webp`, 18 KB, 300x662),
   an `<img>` with `fetchpriority="high"` so the browser finds it while parsing the HTML.
   It is the same picture the tiles draw, so nothing jumps when the map takes over.
2. Phones (up to 767.98px) keep the poster and never fetch Leaflet or the tiles: 3 fewer
   requests and no 150 KB of map library on the device that matters. Desktops still get the
   live map after `load` + idle.
3. The hero headline no longer slides in word by word. That reveal was the largest paint and
   it finished about a second after first paint. Headings further down still reveal.

Measured cold (fresh browser per profile, cache disabled, service worker blocked, CPU 4x,
390x844, throttle set before the first navigation):

| Profile | FCP before | LCP before | FCP now | LCP now | LCP element now |
| --- | --- | --- | --- | --- | --- |
| Fast 3G (1.6 Mbps, 150 ms) | 4,120 | 6,352 | 3,548 | 3,548 | the poster |
| Slow 3G (400 kbps, 400 ms) | 13,160 | 13,160 | 11,080 | 11,540 | the poster |
| Phone hotspot (4 Mbps, 60 ms) | not measured | not measured | 2,016 | 2,016 | the poster |
| LAN, no throttle | not measured | not measured | 516 | 516 | the poster |

Requests on the landing page: 18, 737,742 bytes, down from 32 requests because the phone
build no longer loads the map library or the tiles.
