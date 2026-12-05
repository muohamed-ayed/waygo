# Browser and device support

The app is mobile first: most riders open it from a phone, often a low-end
Android device on a weak connection.

## Tested engines

| Engine | How | Result |
| --- | --- | --- |
| WebKit (Safari engine) | Playwright WebKit build 2388, iPhone viewport 390x844, touch enabled, real page loads with a logged-in session | 7 pages, no horizontal overflow, no console errors, bottom bar flush with the viewport bottom, no input under 16px |
| Chromium (Android Chrome) | Headless Chrome via CDP at 360, 412 and 1280 wide | 17 pages per role, no overflow, 44px tap targets, 12px minimum labels |
| Chromium with 3G throttling | CDP network emulation, Fast 3G and Slow 3G | First contentful paint 3.6s on Fast 3G through gzip |

A physical iPhone and a physical old Android phone have not been run. The
static fallbacks below cover the features those engines lack.

## Compatibility layer

`public/css/waygo.css` (and the bundle) end with a block that gives every
modern CSS feature an older equivalent:

- `color-mix()` in the bottom bar: opaque colour fallback, otherwise the bar is
  transparent on Chrome below 111 and Safari below 16.2.
- `min()` / `clamp()` widths: fixed sizes with `max-width` caps.
- `inset-inline` on the bottom bar: `left` / `right` fallback.
- `aspect-ratio` on decorative shapes: fixed heights.
- `:has()` in a selector list with a plain hover rule: the plain rule is
  repeated, because the whole list is dropped where `:has()` is unknown.
- `100vh` on `body`: `100svh` under `@supports`, so iOS does not scroll by the
  height of the browser chrome.
- `viewport-fit=cover` on the viewport meta tag in both layouts, without it
  every `env(safe-area-inset-*)` resolves to 0 on iPhone.
- Inputs are 16px or larger under 480px, which stops iOS Safari from zooming
  into a field when it gets focus.

## Reproducing the WebKit run

```
pip install playwright
python -m playwright install webkit
```

On a minimal Linux image the WebKit build needs system libraries that are not
present. They can be fetched without root and unpacked into a local directory
(`libgtk-4-1`, `libevent-2.1-7`, `libavif13`, `libgstreamer-plugins-bad1.0-0`,
`libgraphene-1.0-0`, `libsoup-3.0-0`, `libmanette-0.2-0`,
`libcairo-script-interpreter2`, `libyuv0`, `libgav1-0`), then copied into
`~/.cache/ms-playwright/webkit-*/minibrowser-wpe/lib/`. `playwright install-deps`
does the same thing where root is available.

## Known limits

- The Content Security Policy is delivered in report-only mode, so nothing is
  blocked today. `connect-src` lists the Overpass hosts used for the road
  overlay so the policy can be enforced later without breaking the map.
- The date inputs fall back to the native picker of each platform; no custom
  picker is shipped.
