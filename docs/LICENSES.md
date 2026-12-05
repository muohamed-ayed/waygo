# Third-party licenses

Everything the app needs is served from this folder tree, so the demo works on a LAN with no
internet. No CDN links anywhere.

| File | Version | License | Source |
| --- | --- | --- | --- |
| `public/vendor/gsap/gsap.min.js` | 3.15.1 | GSAP standard "no charge" license | https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/gsap.min.js |
| `public/vendor/gsap/ScrollTrigger.min.js` | 3.15.1 | GSAP standard "no charge" license | https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/ScrollTrigger.min.js |
| `public/vendor/lenis/lenis.min.js` | 1.3.30 | MIT (Copyright 2024, darkroom.engineering) | https://cdn.jsdelivr.net/npm/lenis@1.3.30/dist/lenis.min.js |

GSAP and ScrollTrigger are free to use under the standard license:
https://gsap.com/standard-license. The license text ships inside each file's header comment.

Lenis ships its MIT license text at `public/vendor/lenis/LICENSE.txt`.

Bootstrap, Leaflet, MapLibre, Font Awesome and Cairo live in `public/assets` and `public/vendor`;
their licenses are in the same folders as the files.

## Where the motion libraries load

`resources/views/layouts/app.blade.php` fetches them after the `load` event, and only for a page
that declares `@section('motion')`. Today that is the public landing page alone, so `/intercity`,
the booking pages and every signed-in screen never download them.
