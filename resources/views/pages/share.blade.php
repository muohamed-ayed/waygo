<!doctype html>
{{-- The public share page of a trip. --}}
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#0a0a0b" id="wgThemeColor">
  @include('partials.favicon')
  <title>WAYGO | {{ __('تتبع الرحلة') }} #{{ $track['ride']['code'] }}</title>
  <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
  <link rel="stylesheet" href="{{ asset('css/live-track.css') }}?v={{ \App\Support\AssetVersion::of('css/live-track.css') }}">
  <script>
    /* The share page is its own shell, so it has to hand the dictionary to its scripts the same
       way the app layout does: without it WG.tr() finds nothing and the ETA line stays Arabic. */
    window.WG_LOCALE = @json(app()->getLocale());
    window.WG_I18N = @json(app()->getLocale() === 'en' ? \App\Support\Translator::forPage() : new \stdClass);
  </script>
  <script>
    /* Same theme the app remembers, dark unless the person picked light. */
    try {
      var P = JSON.parse(localStorage.getItem('waygo-prefs') || '{}');
      var t = P.theme || localStorage.getItem('waygo-theme') || 'dark';
      document.documentElement.dataset.theme = (t === 'light') ? 'light' : 'dark';
      var m = document.getElementById('wgThemeColor');
      if (m) m.setAttribute('content', t === 'light' ? '#f4ecd9' : '#0a0a0b');
    } catch (e) {}
  </script>
</head>
<body style="margin:0;background:var(--lt-bg,#080d16)">
{{-- The link a rider hands to his family: the same map, chip and sheet as his own tracking
     screen, without a single thing he can press that changes the ride. --}}
<div class="lt-page lt-page--public" id="ltPage">
  <header class="lt-top">
    <span class="lt-top__brand">WAYGO</span>
    <span class="lt-top__code">{{ __('رحلة') }} <bdi>#{{ $track['ride']['code'] }}</bdi></span>
    <button type="button" class="lt-top__theme" id="ltTheme" aria-label="{{ __('تغيير المظهر') }}">
      <span aria-hidden="true" style="font-size:15px">◐</span>
    </button>
  </header>

  <div class="lt-stage">
    <div id="liveMap" class="lt-map"></div>
    <div class="lt-chip" id="ltChip" data-state="{{ $ride->stage }}" aria-live="polite">
      <span class="lt-chip__dot" aria-hidden="true"></span>
      <span class="lt-chip__state" id="ltChipState">{{ $ride->stage_label }}</span>
      <span class="lt-chip__meta" id="ltChipMeta"></span>
    </div>
    <div class="lt-map-credit" id="ltCredit" data-prefix="{{ __('صور:') }}">{{ __('صور:') }} Esri</div>
  </div>

  <section class="lt-sheet" id="ltStageWrap" data-state="{{ $ride->stage }}">
    <div class="lt-grip" aria-hidden="true"></div>

    <div class="lt-head">
      <span class="lt-head__code">{{ __('متابعة مباشرة') }}</span>
      <span class="lt-pill" id="ltStage" data-s="{{ $ride->stage }}">{{ $ride->stage_label }}</span>
    </div>

    <div class="lt-driver">
      <div class="lt-avatar" id="ltDriverInitial" aria-hidden="true">{{ $ride->driver ? mb_substr($ride->driver->name, 0, 1) : '؟' }}</div>
      <div class="lt-driver__body">
        <div class="lt-driver__name"><span id="ltDriverName">{{ $ride->driver->name ?? __('بندوّر على كابتن') }}</span></div>
        <div class="lt-driver__meta" id="ltDriverMeta">{{ $ride->driver?->vehicle_details ?: __('لسه مفيش كابتن قبل الرحلة') }}</div>
      </div>
    </div>

    <div class="lt-block">
      <p class="lt-note" id="ltNote">{{ $track['stage_note'] }}</p>
    </div>

    <div class="lt-block">
      <h2 class="lt-block__title">{{ __('الرحلة') }}</h2>
      <div class="lt-route">
        <span class="lt-route__dot" aria-hidden="true"></span>
        <span class="lt-route__line" aria-hidden="true"></span>
        <div>
          <div class="lt-route__name" id="ltPickupName">{{ $ride->pickup_point }}</div>
          <div class="lt-route__sub" id="ltCity">{{ $ride->city_label }}</div>
        </div>
        <div>
          <div class="lt-route__name" id="ltDropoffName">{{ $ride->dropoff_point }}</div>
        </div>
        <span class="lt-route__dot lt-route__dot--to" aria-hidden="true"></span>
      </div>

      <div class="lt-facts mt-3">
        <div class="lt-fact"><span class="lt-fact__k">{{ __('المسافة') }}</span><span class="lt-fact__v" id="ltDistance">{{ \App\Support\Digits::ar($ride->distance_km) }} {{ __('كم') }}</span></div>
        <div class="lt-fact"><span class="lt-fact__k">{{ __('العربية') }}</span><span class="lt-fact__v" id="ltType">{{ $track['ride']['type_label'] }}</span></div>
      </div>
    </div>

    <div class="lt-block">
      <h2 class="lt-block__title">{{ __('مسار الرحلة') }}</h2>
      <ol class="lt-steps" id="ltSteps">
        @foreach($track['steps'] as $step)
        <li class="lt-step" data-state="{{ $step['state'] }}">
          <span class="lt-step__dot" aria-hidden="true"></span>
          <span class="lt-step__label">{{ $step['label'] }}</span>
          <span class="lt-step__time">{{ $step['time'] ?? '' }}</span>
        </li>
        @endforeach
      </ol>
    </div>
  </section>

  <p class="lt-foot">{{ __('الصفحة بتتحدّث لوحدها كل ثواني. الرابط ده للمتابعة بس — مفيش فيه أي بيانات حساب.') }}</p>
</div>

<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('vendor/leaflet/Leaflet.GoogleMutant.js') }}"></script>
<script src="{{ asset('js/google-layer.js') }}?v={{ \App\Support\AssetVersion::of('js/google-layer.js') }}"></script>
<script src="{{ asset('js/share-map.js') }}"></script>
<script src="{{ asset('js/live-track.js') }}?v={{ \App\Support\AssetVersion::of('js/live-track.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  LiveTrack.init({
    mode: 'public',
    mapId: 'liveMap',
    dataUrl: @json(route('share.data', $token)),
    googleKey: @json((string) config('services.google_maps.key')),
    center: @json([(float) $track['ride']['pickup']['lat'] ?: 25.4411, (float) $track['ride']['pickup']['lng'] ?: 30.5428]),
    zoom: 14,
    pollMs: 6000,
    done: @json($done),
    initial: @json($track),
  });

  var toggle = document.getElementById('ltTheme');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var next = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
      document.documentElement.dataset.theme = next;
      var m = document.getElementById('wgThemeColor');
      if (m) m.setAttribute('content', next === 'light' ? '#f4ecd9' : '#0a0a0b');
      try {
        var P = JSON.parse(localStorage.getItem('waygo-prefs') || '{}');
        P.theme = next;
        localStorage.setItem('waygo-prefs', JSON.stringify(P));
      } catch (e) {}
    });
  }
});
</script>
</body>
</html>
