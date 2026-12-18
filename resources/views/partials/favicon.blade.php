{{-- The site's icons: the palm the app already draws, in one drawing per size. The tab, the
     bookmark and a home-screen shortcut all show the brand instead of the browser's blank page.
     The 16px and 32px drawings are their own simplified palm, not the detailed mark shrunk until
     its fronds smudge; the sources live in public/images/icons. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/svg+xml" href="{{ asset('images/icons/waygo-mark.svg') }}">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('icons/icon-32.png') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('icons/icon-16.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
