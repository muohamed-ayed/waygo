@php
  $wlItems = json_decode(file_get_contents(resource_path('assistant/discover.json')), true) ?: [];
@endphp
<section class="wg-land-section wg-discover-section" aria-label="اكتشف الوادي الجديد">
  <link rel="stylesheet" href="{{ asset('css/showcase.css') }}?v={{ filemtime(public_path('css/showcase.css')) }}">
  <div id="wl-root" class="wl-root" dir="rtl" lang="ar"
       data-items="{{ json_encode($wlItems, JSON_UNESCAPED_UNICODE) }}"
       data-gsap="{{ asset('vendor/gsap/gsap.min.js') }}"
       data-photo-base="{{ asset('img/discover') }}/"
       data-rides-url="{{ route('rides.index') }}"
       data-lang="{{ app()->getLocale() }}"
       data-more-url="{{ ($wlNoMore ?? false) ? '' : route('landmarks') }}"></div>
  <noscript><p class="wg-sub">فعّل جافاسكربت لعرض معالم الوادي الجديد.</p></noscript>
  <script src="{{ asset('vendor/gsap/gsap.min.js') }}?v={{ filemtime(public_path('vendor/gsap/gsap.min.js')) }}"></script>
  <script src="{{ asset('js/showcase.js') }}?v={{ filemtime(public_path('js/showcase.js')) }}"></script>
</section>
