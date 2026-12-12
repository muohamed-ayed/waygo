@extends('layouts.app')

@section('title', __('WAYGO | تنقّل أذكى في الوادي الجديد'))
@section('lazy-map')@endsection
{{-- Inlines the hero rules and defers the big sheets; see layouts/app.blade.php. --}}
@section('critical-css')@endsection
@section('motion')@endsection

@section('content')
<style>
/* The hero sits on a sand photograph, and the generic ghost button (transparent plate, muted ink)
   measured 1.16:1 there. On this one button the plate is solid and the ink is dark, so the
   ratio does not depend on what the photograph does behind it. */
.wg-land .wg-land-hero a.wg-btn-ghost,
.wg-land .wg-land-hero .wg-btn-ghost {
  background: #f7efdd !important;
  border-color: #cbb994 !important;
  color: #14231d !important;
  text-shadow: none !important;
}
.wg-land .wg-land-hero a.wg-btn-ghost:hover,
.wg-land .wg-land-hero .wg-btn-ghost:hover {
  background: #fffdf7 !important;
  border-color: #b8a37c !important;
  color: #0b1712 !important;
}
</style>
<div class="wg-land">

  <section class="wg-land-hero">
    <div>
      <h1>{{ __('تنقّل أذكى في') }}<br>{{ __('الوادي الجديد') }}</h1>
      <p class="lead">{{ __('WAYGO يجمع الركاب والكباتن في واحة واحدة: اطلب رحلتك في ثوانٍ، اعرف الأجرة قبل الطلب، ادفع كاش أو من المحفظة، وتابع الكابتن على الخريطة حتى يوصلك.') }}</p>

      <div class="wg-land-cta">
        <a class="wg-btn-primary" href="{{ route('register') }}">{{ __('ابدأ الآن') }}</a>
        <a class="wg-btn-ghost" href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a>
      </div>

      <div class="wg-land-trust">
        <div><b>{{ \App\Support\Digits::ar('3') }}</b>{{ __('واحات مغطاة') }}</div>
        <div><b>{{ \App\Support\Digits::ar('4') }}</b>{{ __('أنواع رحلات') }}</div>
        <div><b>{{ \App\Support\Digits::ar('24/7') }}</b>{{ __('مشاركة الرحلة مع أهلك') }}</div>
        <div><b>عربي وإنجليزي</b>{{ __('مساعد بيجاوبك بالعربي والإنجليزي') }}</div>
      </div>
    </div>

    <div class="wg-land-art" aria-hidden="true">
      <div class="wg-glow"></div>
      <svg class="wg-palm-deco l"><use href="#wg-palm"/></svg><svg class="wg-palm-deco r"><use href="#wg-palm"/></svg>
      <div class="wg-tilt"><div class="wg-phone">
        <div class="notch"></div>
        <div class="screen app">
          <div class="ph-bar"><span class="wg-brand"><img class="wg-logo-on-light" src="{{ asset('images/waygo-logo.svg') }}" alt=""><img class="wg-logo-on-dark" src="{{ asset('images/waygo-logo-dark.svg') }}" alt=""></span><span class="ph-av">م</span></div>
          <div class="map" id="heroMap" data-map="google"><img class="wg-hero-poster" src="{{ asset('images/hero-map-poster.webp') }}" alt="" width="300" height="592" fetchpriority="high" decoding="async"></div>
          <div class="sheet">
            <div class="ph-h">{{ __('إلى أين تريد الذهاب؟') }}</div>
            @php $hero = $heroLines ?? []; @endphp
            <div class="wg-route-dots ph-route"><div class="p fw-bold">{{ __('نقطة الانطلاق') }}</div><div class="p to mt-1 fw-bold">{{ __('نقطة الوصول') }}</div></div>
            {{-- Real published fares from the line table: no number on this page is made up. --}}
            <div class="wg-types ph-types">
              @foreach($hero as $i => $line)
                <span class="wg-type {{ $i === 0 ? 'on' : '' }}"><i class="fa-solid fa-van-shuttle"></i><b>{{ $line->from_label }} ← {{ $line->to_label }}</b><span class="price">{{ \App\Support\Digits::ar(number_format($line->fare, fmod($line->fare, 1) ? 2 : 0)) }} {{ __('ج.م') }}</span></span>
              @endforeach
            </div>
            <a class="wg-btn-primary ph-cta" href="{{ route('register') }}"><i class="fa-solid fa-car-side"></i> {{ __('اطلب رحلتك') }}</a>
          </div>
        </div>
      </div></div>
    </div>
  </section>

  <div class="wg-marquee" aria-hidden="true"><div class="track">
    @for($m = 0; $m < 2; $m++)
    <span>{{ __('الخارجة') }}</span><svg><use href="#wg-date"/></svg><span>{{ __('الداخلة') }}</span><svg><use href="#wg-palm"/></svg><span>{{ __('الفرافرة') }}</span><svg><use href="#wg-date"/></svg><span>{{ __('باريس') }}</span><svg><use href="#wg-palm"/></svg><span>{{ __('بلاط') }}</span><svg><use href="#wg-date"/></svg><span>WAYGO</span><svg><use href="#wg-palm"/></svg><span>{{ __('اطلب رحلتك') }}</span><svg><use href="#wg-date"/></svg>
    @endfor
  </div></div>

  <section class="wg-story" id="story" data-story>
    <div class="wg-story-pin">
      <div class="wg-story-copy">
        <div class="wg-story-step" data-i="0"><h3>{{ __('حدّد مكانك ووجهتك') }}</h3><p>{{ __('اضغط موقعي الحالي أو اختار من الخريطة، وشوف الأجرة قبل ما تطلب.') }}</p></div>
        <div class="wg-story-step" data-i="1"><h3>{{ __('أقرب كابتن يتحرك ناحيتك') }}</h3><p>{{ __('تشوف مكانه لحظة بلحظة على الخريطة وتكلمه لو احتجت.') }}</p></div>
        <div class="wg-story-step" data-i="2"><h3>{{ __('توصل وتقيّم') }}</h3><p>{{ __('ادفع كاش أو من المحفظة، وقيّم الرحلة، وسيب بقشيش لو حبيت.') }}</p></div>
        <div class="wg-story-dots"><i></i><i></i><i></i></div>
      </div>
      <div class="wg-story-stage" aria-hidden="true">
        <svg viewBox="0 0 400 520" preserveAspectRatio="xMidYMid meet">
          <defs><pattern id="stGrid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" fill="none" stroke="currentColor" stroke-opacity=".08"/></pattern></defs>
          <rect width="400" height="520" fill="url(#stGrid)"/>
          <path class="road" d="M60 470 C 60 380, 220 400, 200 300 S 120 190, 260 140 S 340 70, 330 40" fill="none"/>
          <path class="route" d="M60 470 C 60 380, 220 400, 200 300 S 120 190, 260 140 S 340 70, 330 40" fill="none"/>
          <circle class="pin a" cx="60" cy="470" r="9"/><circle class="pin b" cx="330" cy="40" r="9"/>
        </svg>
        <div class="st-car"></div>
      </div>
    </div>
  </section>

  <section class="wg-land-section">
    <h2>{{ __('كل اللي تحتاجه في مشوار واحد') }}</h2>
    <p class="sub">{{ __('مبني للوادي: مسافات طويلة، واحات متباعدة، وشبكة كباتن محليين يعرفون كل طريق.') }}</p>

    <div class="wg-features">
      <article class="wg-feature">
        <div class="ic"><i class="fa-solid fa-map-location-dot"></i></div>
        <h3>{{ __('خريطة حية للواحة') }}</h3>
        <p>{{ __('شوف الكباتن القريبين منك على الخريطة، واسأل المساعد عن أقرب صيدلية أو مستشفى أو محطة وقود وهو يجيبها بالمسافة.') }}</p>
      </article>
      <article class="wg-feature">
        <div class="ic"><i class="fa-solid fa-tag"></i></div>
        <h3>{{ __('أجرة واضحة قبل الطلب') }}</h3>
        <p>{{ __('السعر يظهر قبل ما تطلب، ويختلف حسب نوع الرحلة والمسافة الفعلية على الطريق. مفيش مفاجآت.') }}</p>
      </article>
      <article class="wg-feature">
        <div class="ic"><i class="fa-solid fa-wallet"></i></div>
        <h3>{{ __('كاش أو محفظة') }}</h3>
        <p>{{ __('ادفع للكابتن كاش، أو اشحن محفظة WAYGO واختر الدفع من المحفظة مع إيصال لكل رحلة.') }}</p>
      </article>
      <article class="wg-feature">
        <div class="ic"><i class="fa-solid fa-shield-heart"></i></div>
        <h3>{{ __('مشاركة الرحلة') }}</h3>
        <p>{{ __('رابط مشاركة واحد يخلي أهلك يتابعوا الرحلة لحظة بلحظة من غير ما يحتاجوا حساب.') }}</p>
      </article>
      <article class="wg-feature">
        <div class="ic"><i class="fa-solid fa-star"></i></div>
        <h3>{{ __('تقييم من الاتجاهين') }}</h3>
        <p>{{ __('الراكب يقيّم الكابتن والكابتن يقيّم الراكب، وكل كابتن معتمد بعد مراجعة صورته وبطاقته ورخصته.') }}</p>
      </article>
      <article class="wg-feature">
        <div class="ic"><i class="fa-solid fa-comment-dots"></i></div>
        <h3>{{ __('مساعد يعرف الوادي') }}</h3>
        <p>{{ __('اسأل عن أي مكان أو خدمة أو معلومة عن الخارجة والداخلة والفرافرة، ويجاوبك بالعربي أو الإنجليزي.') }}</p>
      </article>
    </div>
  </section>

  <section class="wg-land-section">
    <h2>{{ __('ثلاث خطوات وتكون في الطريق') }}</h2>
    <p class="sub">{{ __('من غير مكالمات ولا مفاوضات على السعر.') }}</p>
    <div class="wg-steps">
      <div class="wg-step">
        <h3>{{ __('سجّل برقم موبايلك') }}</h3>
        <p>{{ __('حساب في دقيقة، وتبدأ تحجز من أول رحلة.') }}</p>
      </div>
      <div class="wg-step">
        <h3>{{ __('حدّد مكانك ووجهتك') }}</h3>
        <p>{{ __('اضغط موقعي الحالي أو اختار من الخريطة، واختار نوع الرحلة وطريقة الدفع.') }}</p>
      </div>
      <div class="wg-step">
        <h3>{{ __('تابع الكابتن حتى بابك') }}</h3>
        <p>{{ __('تشوف مكانه على الخريطة، تكلمه أو تراسله، وتقيّمه بعد الرحلة.') }}</p>
      </div>
    </div>
  </section>

  <section class="wg-land-section">
    <div class="wg-strip">
      <div class="wg-strip-card">
        <div class="ic"><i class="fa-solid fa-user"></i></div>
        <h3>{{ __('للركاب') }}</h3>
        <p>{{ __('طلب رحلة، أكواد خصم، محفظة، سجل رحلات، وإيصال لكل مشوار. كل ده من الموبايل.') }}</p>
      </div>
      <div class="wg-strip-card">
        <div class="ic"><i class="fa-solid fa-id-card-clip"></i></div>
        <h3>{{ __('للكباتن') }}</h3>
        <p>{{ __('سجّل مستنداتك مرة واحدة، استقبل الطلبات القريبة بصوت تنبيه، واعرف صافي ربحك قبل القبول.') }}</p>
      </div>
    </div>
  </section>


  <section class="wg-land-final">
    <h2>{{ __('جاهز تبدأ؟') }}</h2>
    <p>{{ __('أنشئ حسابك الآن، واطلب أول رحلة في الخارجة أو الداخلة أو الفرافرة.') }}</p>
    <a class="wg-btn-primary" href="{{ route('register') }}">{{ __('إنشاء حساب') }}</a>
  </section>

</div>
@endsection

@push('styles')
<style>
/* Poster for the hero map: shown until the map library arrives, so the phone mockup is
   never an empty box on a slow connection. */
/* A local poster, not a gradient: the largest paint on the first screen has to be a file we
   ship, not a tile that arrives seconds after the stylesheet. It is an <img> with a high fetch
   priority so the browser finds it while parsing the HTML, and it is the map as it looks with
   tiles on, so nothing jumps when the real map takes over. */
/* No position here: .wg-phone .map already positions this box, and an id rule would win over it. */
/* The poster is cropped to the map itself: its own top bar carried a second WAY GO badge that
   sat under the live header in .ph-bar, so the mockup showed the logo twice. */
#heroMap{background:#0d2a24}
.wg-hero-poster{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block}
#heroMap::after{content:'الخارجة، الدوّار';position:absolute;z-index:2;inset-inline-start:10px;bottom:8px;
  font-size:11px;color:rgba(233,223,204,.55)}
</style>
@endpush
@section('scripts')
<script>
/* Pinned scroll story: enhancement only. Without this block (no JS, small screen, reduced
   motion) the CSS shows the three steps stacked and readable. */
(function () {
  var story = document.querySelector('[data-story]');
  if (!story || !window.matchMedia('(min-width: 821px)').matches
      || window.matchMedia('(prefers-reduced-motion: reduce)').matches
      || document.documentElement.getAttribute('data-motion') === 'reduced') return;
  var route = story.querySelector('.route'), car = story.querySelector('.st-car'), svg = story.querySelector('.wg-story-stage svg');
  if (!route || !car || !svg || !route.getTotalLength) return;
  var steps = story.querySelectorAll('.wg-story-step'), dots = story.querySelectorAll('.wg-story-dots i');
  var L = route.getTotalLength(), busy = false;
  var update = function () {
    busy = false;
    var r = story.getBoundingClientRect(), total = r.height - innerHeight * .9;
    var p = Math.max(0, Math.min(1, -r.top / Math.max(1, total)));
    route.style.strokeDashoffset = L * (1 - p);
    var pt = route.getPointAtLength(L * p), pt2 = route.getPointAtLength(Math.min(L, L * p + 2));
    var vb = svg.viewBox.baseVal, box = svg.getBoundingClientRect();
    var sc = Math.min(box.width / vb.width, box.height / vb.height);
    var ox = (box.width - vb.width * sc) / 2, oy = (box.height - vb.height * sc) / 2;
    var ang = Math.atan2(pt2.y - pt.y, pt2.x - pt.x) * 180 / Math.PI + 90;
    car.style.transform = 'translate(' + (ox + pt.x * sc).toFixed(1) + 'px,' + (oy + pt.y * sc).toFixed(1) + 'px) rotate(' + ang.toFixed(1) + 'deg) scale(' + (sc * 1.1).toFixed(2) + ')';
    var idx = Math.min(2, Math.floor(p * 3 * .999));
    steps.forEach(function (s, i) { s.classList.toggle('on', i === idx); });
    dots.forEach(function (d, i) { d.classList.toggle('on', i === idx); });
  };
  if (window.WG && WG.carSvg) car.innerHTML = WG.carSvg;
  route.style.strokeDasharray = L; route.style.strokeDashoffset = L;
  story.classList.add('wg-story-live');
  addEventListener('scroll', function () { if (!busy) { busy = true; requestAnimationFrame(update); } }, { passive: true });
  addEventListener('resize', update);
  update();
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('heroMap');
  if (!el) return;
  // The mockup sits on the first screen on a phone, so waiting for a scroll would never fire.
  // The map library is fetched once the page has loaded and the browser is idle: until then the
  // poster shows, and the library never competes with the stylesheet for the first paint.
  // Data saver and very small screens keep the poster: it is the same picture, it costs one
  // local file, and it is what the largest paint is measured against.
  // Phones keep the poster: it is the same picture for a fraction of the bytes, and the tiles
  // were the largest paint that arrived last. Desktops get the live map.
  if (matchMedia('(max-width: 767.98px)').matches) return;
  const conn = navigator.connection || {};
  const keepPoster = conn.saveData === true || /(^|\W)2g($|\W)/.test(String(conn.effectiveType || ''));
  if (keepPoster) return;
  const start = () => window.WG_loadLeaflet(build);
  const whenIdle = () => {
    if (window.requestIdleCallback) requestIdleCallback(start, { timeout: 1500 });
    else setTimeout(start, 900);
  };
  if (document.readyState === 'complete') whenIdle();
  else addEventListener('load', whenIdle);

  async function build() {
  // Non-interactive map of Kharga with a sample trip. Google when the key is configured, otherwise crisp free tiles.
  const A = [25.4440, 30.5400], B = [25.4590, 30.5530];
  let route = [A, [25.4470, 30.5425], [25.4505, 30.5450], [25.4540, 30.5480], [25.4565, 30.5505], B];
  if (navigator.onLine !== false && window.fetch && window.AbortController) {
    try {
      const ac = new AbortController();
      const timer = setTimeout(() => ac.abort(), 1800);
      const url = 'https://router.project-osrm.org/route/v1/driving/' + A[1] + ',' + A[0] + ';' + B[1] + ',' + B[0] + '?overview=full&geometries=geojson';
      const res = await fetch(url, { signal: ac.signal });
      clearTimeout(timer);
      const data = await res.json();
      const line = data && data.routes && data.routes[0] && data.routes[0].geometry && data.routes[0].geometry.coordinates;
      if (line && line.length > 2) route = line.map((c) => [c[1], c[0]]);
    } catch (e) { /* keep the drawn route */ }
  }
  const mid = [(A[0] + B[0]) / 2 + 0.0035, (A[1] + B[1]) / 2];
  const still = false;
  const at = (t) => {
    const n = route.length - 1, f = Math.min(n - 1e-6, t * n), i = Math.floor(f), k = f - i;
    const p = [route[i][0] + (route[i + 1][0] - route[i][0]) * k, route[i][1] + (route[i + 1][1] - route[i][1]) * k];
    const ang = Math.atan2(route[i + 1][1] - route[i][1], route[i + 1][0] - route[i][0]) * 180 / Math.PI;
    return [p, 90 - ang];
  };
  const drive = (set) => { if (still) return; const t0 = performance.now(); const tick = (now) => { const r = at(Math.max(0, (now - t0) / 9000) % 1); set(r[0], r[1]); requestAnimationFrame(tick); }; requestAnimationFrame(tick); };
  const ok = window.WG_GOOGLE_MAPS_READY ? await window.WG_GOOGLE_MAPS_READY : false;
  /* The poster is the hero's fallback art. If the key is rejected after Google has taken the box
     over, put the poster back: no grey map, no message, no reload. */
  const poster = el.innerHTML;
  document.addEventListener('wg-google-failed', function () { if (!el.querySelector('.wg-hero-poster')) el.innerHTML = poster; });
  if (ok && window.google && google.maps) {
    const g = (p) => ({ lat: p[0], lng: p[1] });
    const map = new google.maps.Map(el, { center: g(mid), zoom: 15, mapTypeId: google.maps.MapTypeId.HYBRID,
      disableDefaultUI: true, gestureHandling: 'none', keyboardShortcuts: false, clickableIcons: false });
    new google.maps.Polyline({ map, path: route.map(g), strokeColor: '#0b1f1a', strokeOpacity: .55, strokeWeight: 9 });
    new google.maps.Polyline({ map, path: route.map(g), strokeColor: '#3ecfb2', strokeOpacity: 1, strokeWeight: 5 });
    const dot = (c) => ({ path: google.maps.SymbolPath.CIRCLE, scale: 8, fillColor: c, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 });
    new google.maps.Marker({ map, position: g(A), icon: dot('#16a34a'), clickable: false });
    new google.maps.Marker({ map, position: g(B), icon: dot('#dc2626'), clickable: false });
    const carBody = 'M -7,-10 Q -7,-12 -5,-12 L 5,-12 Q 7,-12 7,-10 L 7,10 Q 7,12 5,12 L -5,12 Q -7,12 -7,10 Z';
    const carGlass = 'M -5,-8 L 5,-8 L 5,-4 Q 5,-3 4,-3 L -4,-3 Q -5,-3 -5,-4 Z M -4.6,3 L 4.6,3 L 4.6,6 Q 4.6,7 3.6,7 L -3.6,7 Q -4.6,7 -4.6,6 Z';
    const carLights = 'M -6.4,9.4 L -3.9,9.4 L -3.9,11.4 L -6.4,11.4 Z M 3.9,9.4 L 6.4,9.4 L 6.4,11.4 L 3.9,11.4 Z';
    const sym = (path, fill, sw, rot) => ({ path: path, fillColor: fill, fillOpacity: 1,
      strokeColor: sw ? '#0b1f1a' : fill, strokeWeight: sw, anchor: new google.maps.Point(0, 0), rotation: rot, scale: 1.35 });
    const carBodyM = new google.maps.Marker({ map, position: g(A), clickable: false, zIndex: 50, icon: sym(carBody, '#3ecfb2', 1.4, 0) });
    const carGlassM = new google.maps.Marker({ map, position: g(A), clickable: false, zIndex: 51, icon: sym(carGlass, '#0e2333', 0, 0) });
    const carLightsM = new google.maps.Marker({ map, position: g(A), clickable: false, zIndex: 52, icon: sym(carLights, '#ff9f43', 0, 0) });
    drive((p, ang) => {
      const pos = g(p);
      carBodyM.setPosition(pos); carGlassM.setPosition(pos); carLightsM.setPosition(pos);
      carBodyM.setIcon(sym(carBody, '#3ecfb2', 1.4, ang));
      carGlassM.setIcon(sym(carGlass, '#0e2333', 0, ang));
      carLightsM.setIcon(sym(carLights, '#ff9f43', 0, ang));
    });
    const bb = new google.maps.LatLngBounds(); route.forEach((q) => bb.extend(g(q)));
    map.fitBounds(bb, { top: 64, left: 16, right: 16, bottom: 146 });
    return;
  }
  if (!window.L) return;
  const map = L.map(el, { zoomControl: false, attributionControl: false, dragging: false, scrollWheelZoom: false,
    doubleClickZoom: false, boxZoom: false, keyboard: false, touchZoom: false, tap: false, zoomSnap: 1, fadeAnimation: false });
  /* The hero map is the demo's first screen, so it draws from the tiles shipped with the app:
     no network, no empty box on the projector. */
  L.tileLayer((window.WG_TILES_URL || '/tiles') + '/{z}/{x}/{y}.jpg', { minZoom: 10, maxZoom: 17, maxNativeZoom: 14, keepBuffer: 2 }).addTo(map);
  const t = 'https://server.arcgisonline.com/ArcGIS/rest/services/';
  if (navigator.onLine !== false) {
    L.tileLayer(t + 'Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, maxNativeZoom: 18, detectRetina: true, opacity: 0.9 }).addTo(map);
  }
  L.polyline(route, { color: '#0b1f1a', weight: 9, opacity: .55 }).addTo(map);
  L.polyline(route, { color: '#3ecfb2', weight: 5, opacity: 1, lineCap: 'round' }).addTo(map);
  const dot = (c) => L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11],
    html: '<span style="display:block;width:22px;height:22px;border-radius:50%;background:' + c + ';border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.5)"></span>' });
  L.marker(A, { icon: dot('#16a34a'), interactive: false }).addTo(map);
  L.marker(B, { icon: dot('#dc2626'), interactive: false }).addTo(map);
  const carSvg = '<svg width="28" height="28" viewBox="-14 -14 28 28"><g class="wg-car-rot">'
    + '<path d="M -7,-10 Q -7,-12 -5,-12 L 5,-12 Q 7,-12 7,-10 L 7,10 Q 7,12 5,12 L -5,12 Q -7,12 -7,10 Z" fill="#3ecfb2" stroke="#0b1f1a" stroke-width="1.4"/>'
    + '<path d="M -5,-8 L 5,-8 L 5,-4 Q 5,-3 4,-3 L -4,-3 Q -5,-3 -5,-4 Z M -4.6,3 L 4.6,3 L 4.6,6 Q 4.6,7 3.6,7 L -3.6,7 Q -4.6,7 -4.6,6 Z" fill="#0e2333"/>'
    + '<path d="M -6.4,9.4 L -3.9,9.4 L -3.9,11.4 L -6.4,11.4 Z M 3.9,9.4 L 6.4,9.4 L 6.4,11.4 L 3.9,11.4 Z" fill="#ff9f43"/>'
    + '</g></svg>';
  const car = L.marker(A, { interactive: false, zIndexOffset: 500, icon: L.divIcon({ className: '', iconSize: [28, 28], iconAnchor: [14, 14], html: carSvg }) }).addTo(map);
  drive((p, ang) => { car.setLatLng(p); const gEl = car.getElement() && car.getElement().querySelector('.wg-car-rot'); if (gEl) gEl.setAttribute('transform', 'rotate(' + ang + ')'); });
  map.fitBounds(L.latLngBounds(route), { paddingTopLeft: [14, 64], paddingBottomRight: [14, 148] });
  }
});
</script>
@endsection
