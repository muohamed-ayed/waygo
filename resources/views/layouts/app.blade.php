<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#06100c">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    @include('partials.favicon')
    <title>@yield('title', 'WAYGO | تنقّل أذكى')</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/cairo.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/' . (app()->getLocale() === 'en' ? 'bootstrap.min.css' : 'bootstrap.rtl.min.css')) }}">
    <link rel="stylesheet" href="{{ asset('vendor/fa/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}?v={{ \App\Support\AssetVersion::of('vendor/leaflet/leaflet.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/maplibre/maplibre-gl.css') }}?v={{ \App\Support\AssetVersion::of('vendor/maplibre/maplibre-gl.css') }}">
    <script>try{var d=document.documentElement,P=JSON.parse(localStorage.getItem('waygo-prefs')||'{}');d.dataset.theme=P.theme==='system'?(matchMedia('(prefers-color-scheme: light)').matches?'light':'dark'):(P.theme||localStorage.getItem('waygo-theme')||'dark');['motion','text','contrast','density'].forEach(function(k){if(P[k])d.dataset[k]=P[k]})}catch(e){}</script>
    <link rel="stylesheet" href="{{ asset('css/waygo.css') }}?v={{ \App\Support\AssetVersion::of('css/waygo.css') }}">
    @stack('styles')
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>
<symbol id="wg-palm" viewBox="0 0 120 200"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
<path d="M62 198C60 160 66 126 58 84" stroke-width="7"/><path d="M60 170h5M60 150h5M61 130h5M60 110h5" stroke-width="2.4" opacity=".55"/>
<path d="M58 84C44 70 24 66 6 74" stroke-width="4.5"/><path d="M58 84C48 62 30 50 14 50" stroke-width="4.5"/><path d="M58 84C56 60 52 40 40 26" stroke-width="4.5"/>
<path d="M58 84C66 58 78 40 94 30" stroke-width="4.5"/><path d="M58 84C72 66 92 56 112 62" stroke-width="4.5"/><path d="M58 84C74 78 96 80 114 94" stroke-width="4.5"/><path d="M58 84C42 80 22 84 8 98" stroke-width="4.5"/></g>
<g fill="#c9a227"><ellipse cx="52" cy="92" rx="4" ry="6"/><ellipse cx="60" cy="96" rx="4" ry="6"/><ellipse cx="67" cy="91" rx="4" ry="6"/><ellipse cx="57" cy="103" rx="3.6" ry="5.4"/></g></symbol>
<symbol id="wg-date" viewBox="0 0 40 40"><g fill="#c9a227"><ellipse cx="14" cy="22" rx="6" ry="10" transform="rotate(-18 14 22)"/><ellipse cx="27" cy="21" rx="6" ry="10" transform="rotate(16 27 21)"/></g><path d="M20 12c0-4 1-7 4-9" stroke="currentColor" stroke-width="2.4" fill="none" stroke-linecap="round"/></symbol>
</defs></svg>
@php
    $u = auth()->user();
    $roleLabel = $u ? (['admin' => 'مدير المنصة', 'driver' => $u->verification_status === 'approved' ? 'كابتن معتمد' : 'طلب كابتن قيد المراجعة', 'passenger' => 'راكب'][$u->role] ?? 'مستخدم') : '';
@endphp
<nav class="navbar navbar-expand-xxl wg-navbar sticky-top">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand wg-brand m-0" href="{{ $u ? route('dashboard') : route('login') }}">
            <img class="wg-logo-on-light" src="{{ asset('images/waygo-logo.svg') }}" alt="Way Go"><img class="wg-logo-on-dark" src="{{ asset('images/waygo-logo-dark.svg') }}" alt="" aria-hidden="true">
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#wgNav" aria-controls="wgNav" aria-expanded="false" aria-label="فتح القائمة"><i class="fa-solid fa-bars"></i></button>

        <div class="collapse navbar-collapse" id="wgNav">
            @auth
                <ul class="navbar-nav mx-auto my-3 my-xxl-0 gap-1">
                    @if($u->role === 'admin')
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-gauge-high ms-1"></i> مركز العمليات</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}"><i class="fa-solid fa-chart-column ms-1"></i> التقارير</a></li>
                    @elseif($u->role === 'driver')
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-car-side ms-1"></i> لوحة الكابتن</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('wallet') ? 'active' : '' }}" href="{{ route('wallet') }}"><i class="fa-solid fa-wallet ms-1"></i> الأرباح</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('driver.earnings') ? 'active' : '' }}" href="{{ route('driver.earnings') }}"><i class="fa-solid fa-chart-line ms-1"></i> ملخص الأرباح</a></li>
                    @else
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-location-dot ms-1"></i> اطلب رحلة</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('wallet') ? 'active' : '' }}" href="{{ route('wallet') }}"><i class="fa-solid fa-wallet ms-1"></i> المدفوعات</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('safari.*') ? 'active' : '' }}" href="{{ route('safari.index') }}"><i class="fa-solid fa-sun ms-1"></i> السفاري</a></li>
                    <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('guard.*') ? 'active' : '' }}" href="{{ route('guard.index') }}"><i class="fa-solid fa-route ms-1"></i> حارس الطريق</a></li>
                    <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('landmarks') ? 'active' : '' }}" href="{{ route('landmarks') }}"><i class="fa-solid fa-landmark ms-1"></i> {{ __('المعالم') }}</a></li>
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2 pb-3 pb-xxl-0">
                    <div class="wg-tools"><div class="position-relative">
                        <button class="wg-icon-btn" type="button" id="wgBell" aria-label="الإشعارات"><svg class="mo-bell" viewBox="0 0 24 24" aria-hidden="true"><g class="mo-bell-body"><path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 2h-15l1.5-2Z"/><path d="M12 3v2"/></g><path class="mo-bell-clapper" d="M10 20.5a2 2 0 0 0 4 0"/></svg><span class="wg-dot" id="wgBellDot">0</span></button>
                        <div class="wg-notif-panel" id="wgNotifPanel">
                            <div class="p-3 fw-bold border-bottom" style="border-color:var(--line)!important">الإشعارات</div>
                            <div id="wgNotifList" style="max-height:360px;overflow:auto"><div class="p-3"><div class="wg-skel mb-2" style="height:38px"></div><div class="wg-skel" style="height:38px"></div></div></div>
                        </div>
                    </div>
                    <a class="wg-lang" data-lang="{{ app()->getLocale() }}" href="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}" aria-label="Switch language" title="Switch language"><span class="wg-lang-fill"></span><span class="wg-lang-knob"></span><b>ع</b><b>EN</b></a>
                    <button class="wg-rocker" type="button" id="themeToggle" role="switch" aria-checked="true" aria-label="تغيير المظهر"><span class="wg-rocker-face" aria-hidden="true"><svg class="off" viewBox="0 0 16 16"><circle cx="8" cy="8" r="3"/><path d="M8 1.5v2M8 12.5v2M1.5 8h2M12.5 8h2M3.4 3.4l1.4 1.4M11.2 11.2l1.4 1.4M3.4 12.6l1.4-1.4M11.2 4.8l1.4-1.4"/></svg><svg class="on" viewBox="0 0 16 16"><path d="M13 9.6A5.6 5.6 0 0 1 6.4 3 5.6 5.6 0 1 0 13 9.6Z"/></svg></span></button></div>
                    <div class="dropdown wg-userdd">
                        <button class="wg-user-chip" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
                        @if ($u->avatar_path)
                            <img class="wg-avatar wg-avatar-img" src="{{ $u->avatarUrl() }}" alt="{{ $u->name }}">
                        @else
                            <div class="wg-avatar">{{ mb_substr($u->name, 0, 1) }}</div>
                        @endif
                        <div class="lh-sm"><div class="fw-bold small">{{ $u->name }}</div><small class="wg-muted">{{ $roleLabel }}</small></div>
                    <i class="fa-solid fa-chevron-down wg-chev"></i></button>
                        <ul class="dropdown-menu wg-dd-menu">
                            <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="fa-regular fa-user"></i> حسابي</a></li>
                            <li><a class="dropdown-item" href="{{ route('settings') }}"><i class="fa-solid fa-sliders"></i> الإعدادات</a></li>
                            <li><a class="dropdown-item" href="{{ route('support.index') }}"><i class="fa-regular fa-life-ring"></i> الدعم</a></li>
                            <li><a class="dropdown-item" href="{{ route('landmarks') }}"><i class="fa-solid fa-landmark"></i> {{ __('المعالم') }}</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><form action="{{ route('logout') }}" method="POST">@csrf<button class="dropdown-item wg-dd-out" type="submit"><i class="fa-solid fa-arrow-right-from-bracket"></i> خروج</button></form></li>
                        </ul>
                    </div>
                </div>
            @else
                <div class="me-auto d-flex align-items-center flex-wrap gap-2 py-3 py-xxl-0">
                    <a class="wg-lang" data-lang="{{ app()->getLocale() }}" href="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}" aria-label="Switch language" title="Switch language"><span class="wg-lang-fill"></span><span class="wg-lang-knob"></span><b>ع</b><b>EN</b></a>
                    <button class="wg-rocker" type="button" id="themeToggle" role="switch" aria-checked="true" aria-label="تغيير المظهر"><span class="wg-rocker-face" aria-hidden="true"><svg class="off" viewBox="0 0 16 16"><circle cx="8" cy="8" r="3"/><path d="M8 1.5v2M8 12.5v2M1.5 8h2M12.5 8h2M3.4 3.4l1.4 1.4M11.2 11.2l1.4 1.4M3.4 12.6l1.4-1.4M11.2 4.8l1.4-1.4"/></svg><svg class="on" viewBox="0 0 16 16"><path d="M13 9.6A5.6 5.6 0 0 1 6.4 3 5.6 5.6 0 1 0 13 9.6Z"/></svg></span></button>
                    <a class="wg-btn-ghost" href="{{ route('login') }}">دخول</a>
                    <a class="wg-btn-primary" href="{{ route('register') }}">ابدأ الآن</a>
                </div>
            @endauth
        </div>
    </div>
</nav>

@if(session('success'))<div class="container-fluid px-3 px-lg-4 mt-3" style="max-width:1600px"><div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check ms-2"></i>{{ session('success') }}</div></div>@endif
@if($errors->any())<div class="container-fluid px-3 px-lg-4 mt-3" style="max-width:1600px"><div class="alert alert-danger mb-0"><strong>راجع البيانات التالية:</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif

<main class="container-fluid px-3 px-lg-4 wg-main">@yield('content')</main>

<footer class="container-fluid px-3 px-lg-4 wg-footer" style="max-width:1600px">
    <div class="d-flex flex-wrap justify-content-between gap-2"><span>© {{ date('Y') }} WAYGO · تنقّل أذكى في الوادي الجديد</span><span><a href="{{ route('privacy') }}">الخصوصية</a> · <a href="{{ route('terms') }}">الشروط والاستخدام</a></span></div>
</footer>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/leaflet/leaflet.js') }}?v={{ \App\Support\AssetVersion::of('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('vendor/maplibre/maplibre-gl.js') }}?v={{ \App\Support\AssetVersion::of('vendor/maplibre/maplibre-gl.js') }}"></script>
<script src="{{ asset('vendor/maplibre/leaflet-maplibre-gl.js') }}?v={{ \App\Support\AssetVersion::of('vendor/maplibre/leaflet-maplibre-gl.js') }}"></script>
<script>try { maplibregl.setRTLTextPlugin(@json(asset('vendor/maplibre/mapbox-gl-rtl-text.min.js')), null, true); } catch (e) { /* labels still show, Arabic joins only with the plugin */ }</script>
<script src="{{ asset('vendor/leaflet/Leaflet.GoogleMutant.js') }}?v={{ \App\Support\AssetVersion::of('vendor/leaflet/Leaflet.GoogleMutant.js') }}"></script>
<script>
/* Google Maps (satellite + hybrid) is the primary map when the key is set; Leaflet + Esri is the fallback. */
window.WG_GOOGLE_MAPS_READY = (function () {
  if (!document.querySelector('[data-map="google"]')) return Promise.resolve(false);
  var key = @json(config('services.google_maps.key'));
  if (!key) return Promise.resolve(false);
  /* Google is tried first on every page. If it failed in the last 3 minutes the Esri satellite map is used,
     and the page tries Google again by itself once that window has passed. */
  var want = true, RETRY = 180000;
  function retryLater(ms) {
    setTimeout(function () {
      var a = document.activeElement, typing = a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName);
      if (!typing && !document.querySelector('.modal.show')) location.reload();
    }, ms);
  }
  try {
    var bad = Number(localStorage.getItem('wg-gfail') || 0);
    if (bad && Date.now() - bad < RETRY) {
      want = false;
      var code = localStorage.getItem('wg-gerr') || 'unknown';
      window.WG_GOOGLE_DIAG = { code: code, hint: '' };
      retryLater(RETRY - (Date.now() - bad) + 2000);
    }
  } catch (e) {}
  if (!want) return Promise.resolve(false);
  window.WG_GOOGLE_ON = true;
  /* Google reports the exact reason only in the console. Keep it so the fallback can say why. */
  var origErr = console.error;
  console.error = function () {
    try {
      var m = String(arguments[0] || '').match(/Google Maps JavaScript API (?:error|warning): ([A-Za-z]+)|Maps Demo Key limit/);
      if (m) localStorage.setItem('wg-gerr', m[1] || 'OverQuotaMapError');
    } catch (e) {}
    return origErr.apply(console, arguments);
  };
  window.gm_authFailure = function () {
    try { localStorage.setItem('wg-gfail', String(Date.now())); if (!localStorage.getItem('wg-gerr')) localStorage.setItem('wg-gerr', 'AuthFailure'); } catch (e) {}
    location.reload();
  };
  return new Promise(function (resolve) {
    var done = false;
    var finish = function (ok) { if (!done) { done = true; resolve(ok); } };
    window.__wgMapsReady = function () { finish(true); };
    var s = document.createElement('script');
    s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) + '&libraries=places&v=weekly&language=' + (window.WG_LOCALE === 'en' ? 'en' : 'ar') + '&region=EG&loading=async&callback=__wgMapsReady';
    s.async = true; s.defer = true;
    s.onerror = function () { try { localStorage.setItem('wg-gfail', String(Date.now())); localStorage.setItem('wg-gerr', 'Offline'); } catch (e) {} retryLater(RETRY + 2000); finish(false); };
    document.head.appendChild(s);
    setTimeout(function () { if (!done) { try { localStorage.setItem('wg-gfail', String(Date.now())); localStorage.setItem('wg-gerr', 'Timeout'); } catch (e) {} retryLater(RETRY + 2000); } finish(false); }, 7000);
  });
})();
window.WG_LOCALE = @json(app()->getLocale());
window.WG_I18N = @json(app()->getLocale() === 'en' ? \App\Support\Translator::forScript(public_path('js/waygo.js')) : new \stdClass);
window.WG_ZONES_URL = @json(asset('geo/zones.json'));
window.WG_ROADS_URL = @json(asset('geo/roads.json'));
window.WG_MAP_STYLE = @json(url('/map-style'));
window.WG_GEO_URL = @json(asset('geo/localities.json'));
</script>
<script>
/* Bootstrap modals nested inside a hidden tab pane can never open: move them to body once. */
document.addEventListener('DOMContentLoaded', () => {
  /* Visible, calm note when Google Maps is unavailable and the backup map is in use. */
  if (window.WG_GOOGLE_DIAG) {
    document.querySelectorAll('[data-map="google"]:not(#heroMap)').forEach((el) => {
      const host = el.parentElement; if (!host) return;
      if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
      const n = document.createElement('div'); n.className = 'wg-map-diag';
      n.title = window.WG_GOOGLE_DIAG.hint || '';
      n.textContent = (window.WG_I18N && window.WG_I18N['خريطة احتياطية']) || 'خريطة احتياطية';
      host.appendChild(n);
    });
  }
  document.querySelectorAll('.modal').forEach((m) => { if (m.parentElement !== document.body) document.body.appendChild(m); });
});
</script>
<script>
window.WG_ROUTES = {
    @auth
    notifications: @json(route('notifications.index')),
    notificationsRead: @json(route('notifications.read')),
    estimate: @json(route('rides.route')),
    @endauth
};
</script>
<script src="{{ asset('js/waygo.js') }}?v={{ \App\Support\AssetVersion::of('js/waygo.js') }}"></script>
<script>
/* Guard: a half-copied or cached tree can leave waygo.js older than the page. Never let that kill the page. */
(function () {
  var need = ['placePicker', 'zones', 'map', 'googleMap', 'route', 'api', 'toast', 'geo'];
  var WG = window.WG || {};
  var missing = need.filter(function (k) { return !WG[k]; });
  if (!missing.length) return;
  window.WG = WG;
  if (!WG.placePicker) WG.placePicker = function () {};
  try { console.error('[WAYGO] public/js/waygo.js is older than this page. Missing: ' + missing.join(', ')); } catch (e) {}
  var tried = false; try { tried = sessionStorage.getItem('wg-asset-retry') === '1'; } catch (e) {}
  if (!tried) {
    try { sessionStorage.setItem('wg-asset-retry', '1'); } catch (e) {}
    fetch(@json(asset('js/waygo.js')), { cache: 'reload' }).finally(function () { location.reload(); });
    return;
  }
})();
</script>
<link rel="stylesheet" href="{{ asset('css/luxe.css') }}?v={{ \App\Support\AssetVersion::of('css/luxe.css') }}">
<link rel="stylesheet" href="{{ asset('css/wow.css') }}?v={{ \App\Support\AssetVersion::of('css/wow.css') }}">
<script defer src="{{ asset('js/wow.js') }}?v={{ \App\Support\AssetVersion::of('js/wow.js') }}"></script>
<link rel="stylesheet" href="{{ asset('css/motion.css') }}?v={{ \App\Support\AssetVersion::of('css/motion.css') }}">
<link rel="stylesheet" href="{{ asset('css/nav.css') }}?v={{ \App\Support\AssetVersion::of('css/nav.css') }}">
<script>if ('serviceWorker' in navigator) window.addEventListener('load', function () { navigator.serviceWorker.register(@json(asset('sw.js'))).catch(function () {}); });</script>
<script defer src="{{ asset('vendor/gsap/gsap.min.js') }}"></script>
<script defer src="{{ asset('vendor/gsap/ScrollTrigger.min.js') }}"></script>
<script defer src="{{ asset('vendor/lenis/lenis.min.js') }}"></script>
<script defer src="{{ asset('js/flow.js') }}?v={{ \App\Support\AssetVersion::of('js/flow.js') }}"></script>
<script defer src="{{ asset('js/motion.js') }}?v={{ \App\Support\AssetVersion::of('js/motion.js') }}"></script>
<script defer src="{{ asset('vendor/fluent/wg-fluent.js') }}?v={{ \App\Support\AssetVersion::of('vendor/fluent/wg-fluent.js') }}"></script>
<script defer src="{{ asset('js/nav.js') }}?v={{ \App\Support\AssetVersion::of('js/nav.js') }}"></script>
@yield('scripts')
</body>
</html>
