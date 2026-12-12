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
  /* The road geometry is baked in, so the hero line and the car follow the streets on a
     laptop with no internet, behind a strict CSP, or on the projector. It is the same
     route OSRM returns for these two points, thinned to about one point every 25 m. */
  const route = [[25.444, 30.53993], [25.44447, 30.53993], [25.44483, 30.53995], [25.44606, 30.53999], [25.44775, 30.53998], [25.44774, 30.54068], [25.44773, 30.5423], [25.44773, 30.54261], [25.44768, 30.54284], [25.44779, 30.543], [25.44818, 30.54295], [25.4487, 30.54296], [25.44897, 30.54297], [25.44925, 30.54301], [25.44947, 30.54304], [25.44984, 30.54312], [25.45059, 30.54326], [25.4514, 30.54342], [25.45224, 30.54359], [25.45246, 30.54364], [25.45265, 30.5437], [25.45286, 30.54378], [25.45312, 30.5439], [25.45331, 30.544], [25.45348, 30.54409], [25.45368, 30.54423], [25.45398, 30.54445], [25.4542, 30.54461], [25.45461, 30.54493], [25.45485, 30.54511], [25.455, 30.54522], [25.45542, 30.54555], [25.45579, 30.54583], [25.45605, 30.54603], [25.45639, 30.54629], [25.45662, 30.54646], [25.45698, 30.54674], [25.45729, 30.54698], [25.45748, 30.54717], [25.4577, 30.5474], [25.45784, 30.54758], [25.45803, 30.54784], [25.45824, 30.54815], [25.45837, 30.54832], [25.45865, 30.5487], [25.45879, 30.54889], [25.45888, 30.54905], [25.45915, 30.54919], [25.45942, 30.54937], [25.45969, 30.54956], [25.45995, 30.54976], [25.45968, 30.55018], [25.45945, 30.55057], [25.45935, 30.55078], [25.45925, 30.55096], [25.45919, 30.55125], [25.45881, 30.55122], [25.45867, 30.55144], [25.45866, 30.55171], [25.45866, 30.55203], [25.45868, 30.55226], [25.4587, 30.55266], [25.45893, 30.55271], [25.45906, 30.55277]];
  const mid = [(A[0] + B[0]) / 2 + 0.0035, (A[1] + B[1]) / 2];
  const still = false;
  const at = (t) => {
    const n = route.length - 1, f = Math.min(n - 1e-6, t * n), i = Math.floor(f), k = f - i;
    const p = [route[i][0] + (route[i + 1][0] - route[i][0]) * k, route[i][1] + (route[i + 1][1] - route[i][1]) * k];
    const ang = Math.atan2(route[i + 1][1] - route[i][1], route[i + 1][0] - route[i][0]) * 180 / Math.PI;
    /* CSS rotates clockwise from the nose-up icon, which is the bearing itself:
       atan2(dLon, dLat) is already degrees clockwise from north. */
    return [p, ang];
  };
  const drive = (set) => { if (still) return; const t0 = performance.now(); const tick = (now) => { const r = at(Math.max(0, (now - t0) / 9000) % 1); set(r[0], r[1]); requestAnimationFrame(tick); }; requestAnimationFrame(tick); };
  /* The hero carries the same top-down car the rest of the app draws (waygo.js builds it),
     not a second flat icon made only for this page. */
  const heroCarSvg = '<svg viewBox="0 0 40 40" width="34" height="34" style="display:block">'
    + '<defs><radialGradient id="wgHeroSh" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#000" stop-opacity=".42"/>'
    + '<stop offset=".6" stop-color="#000" stop-opacity=".16"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient></defs>'
    + '<ellipse cx="20" cy="22.5" rx="15" ry="19" fill="url(#wgHeroSh)"/>'
    + '<rect x="7.6" y="11.5" width="3" height="5.2" rx="1.2" fill="#10161b"/><rect x="29.4" y="11.5" width="3" height="5.2" rx="1.2" fill="#10161b"/>'
    + '<rect x="7.6" y="25" width="3" height="5.2" rx="1.2" fill="#10161b"/><rect x="29.4" y="25" width="3" height="5.2" rx="1.2" fill="#10161b"/>'
    + '<path d="M11.2 10Q11.2 3.4 20 3.4T28.8 10L29.6 29.5Q29.6 36.6 20 36.6T10.4 29.5Z" fill="#19b394" stroke="rgba(0,0,0,.28)" stroke-width=".7"/>'
    + '<path d="M13.3 12.6Q20 9.6 26.7 12.6L25.6 18Q20 16.4 14.4 18Z" fill="#14202a"/>'
    + '<rect x="14" y="18.6" width="12" height="7.6" rx="1.8" fill="rgba(255,255,255,.28)"/>'
    + '<path d="M14.3 26.8Q20 28.4 25.7 26.8L26.4 30Q20 32 13.6 30Z" fill="#14202a"/>'
    + '<rect x="12.6" y="4.6" width="4.2" height="1.5" rx=".75" fill="#fff8c9"/><rect x="23.2" y="4.6" width="4.2" height="1.5" rx=".75" fill="#fff8c9"/>'
    + '<rect x="12.8" y="34" width="4" height="1.3" rx=".65" fill="#ff4a3d"/><rect x="23.2" y="34" width="4" height="1.3" rx=".65" fill="#ff4a3d"/>'
    + '</svg>';
  const heroCarHtml = () => '<div class="wg-car-rot" style="width:34px;height:34px">' + heroCarSvg + '</div>';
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
    /* The car is a plain element placed on the map's own pixel projection each frame: no
       marker icon to keep in sync, and it is the same vector the fleet map draws. */
    const carDiv = document.createElement('div');
    carDiv.className = 'wg-hero-car-ov';
    carDiv.innerHTML = heroCarHtml();
    el.appendChild(carDiv);
    /* Projection math done by hand: the vector map's projection has no container-pixel helper,
       and this is the same world-point-to-pixel mapping both map types agree on. */
    const placeCar = (p, ang) => {
      const proj = map.getProjection();
      if (!proj || !proj.fromLatLngToPoint) return;
      const box = el.getBoundingClientRect();
      const scale = Math.pow(2, map.getZoom());
      const w = proj.fromLatLngToPoint(g(p));
      const c = proj.fromLatLngToPoint(map.getCenter());
      if (!w || !c) return;
      carDiv.style.left = (box.width / 2 + (w.x - c.x) * scale) + 'px';
      carDiv.style.top = (box.height / 2 + (w.y - c.y) * scale) + 'px';
      const r = carDiv.querySelector('.wg-car-rot');
      if (r) r.style.transform = 'rotate(' + ang + 'deg)';
    };
    drive(placeCar);
    const bb = new google.maps.LatLngBounds(); route.forEach((q) => bb.extend(g(q)));
    map.fitBounds(bb, { top: 56, left: 10, right: 10, bottom: 140 });
    if (map.getZoom() < 15) map.setZoom(15);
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
  const car = L.marker(A, { interactive: false, zIndexOffset: 500, icon: L.divIcon({ className: 'wg-hero-car', iconSize: [34, 34], iconAnchor: [17, 17], html: heroCarHtml() }) }).addTo(map);
  drive((p, ang) => { car.setLatLng(p); const gEl = car.getElement() && car.getElement().querySelector('.wg-car-rot'); if (gEl) gEl.style.transform = 'rotate(' + ang + 'deg)'; });
  map.fitBounds(L.latLngBounds(route), { paddingTopLeft: [14, 64], paddingBottomRight: [14, 148] });
  }
});
</script>
@endsection
