@extends('layouts.app')

@section('title', __('WAYGO | تنقّل أذكى في الوادي الجديد'))
@section('lazy-map')@endsection
{{-- Inlines the hero rules and defers the big sheets; see layouts/app.blade.php. --}}
@section('critical-css')@endsection
@section('motion')@endsection
{{-- The landing keeps its own first paint: the loading screen is for the app, not the poster. --}}
@section('no-loader')@endsection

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
        <div><b>{{ __('في أي وقت') }}</b>{{ __('مشاركة الرحلة مع أهلك') }}</div>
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
          <div class="map wg-hero-map" id="heroMap">
            {{-- The three centres and the road between them, with a microbus running the line.
                 Drawn here in plain SVG so the mockup never pulls the map API on a phone. --}}
            <svg class="wg-hero-route" viewBox="0 0 300 592" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
              <defs>
                <linearGradient id="wgRouteGrad" x1="0" y1="1" x2="0" y2="0">
                  <stop offset="0" stop-color="#2FBFA0"/>
                  <stop offset="1" stop-color="#E7BD72"/>
                </linearGradient>
                <radialGradient id="wgOasisGlow" cx="50%" cy="50%" r="50%">
                  <stop offset="0" stop-color="#2FBFA0" stop-opacity=".30"/>
                  <stop offset="1" stop-color="#2FBFA0" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="wgMapBase" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#12251e"/>
                  <stop offset=".55" stop-color="#0e1e19"/>
                  <stop offset="1" stop-color="#0a1512"/>
                </linearGradient>
                <radialGradient id="wgSandGlow" cx="50%" cy="50%" r="50%">
                  <stop offset="0" stop-color="#C9A227" stop-opacity=".10"/>
                  <stop offset="1" stop-color="#C9A227" stop-opacity="0"/>
                </radialGradient>
              </defs>
              <rect width="300" height="592" fill="url(#wgMapBase)"/>
              <ellipse cx="168" cy="250" rx="170" ry="210" fill="url(#wgSandGlow)"/>
              <g class="wg-hero-blocks">
                <rect x="196" y="282" width="30" height="19" rx="3"/><rect x="232" y="292" width="22" height="15" rx="3"/>
                <rect x="204" y="308" width="24" height="16" rx="3"/><rect x="238" y="312" width="28" height="18" rx="3"/>
                <rect x="186" y="330" width="20" height="14" rx="3"/><rect x="222" y="336" width="26" height="17" rx="3"/>
                <rect x="120" y="196" width="28" height="18" rx="3"/><rect x="154" y="206" width="22" height="15" rx="3"/>
                <rect x="128" y="222" width="24" height="16" rx="3"/><rect x="162" y="228" width="20" height="14" rx="3"/>
                <rect x="30" y="86" width="26" height="17" rx="3"/><rect x="62" y="96" width="20" height="14" rx="3"/>
                <rect x="36" y="112" width="22" height="15" rx="3"/><rect x="68" y="118" width="24" height="16" rx="3"/>
              </g>
              <g class="wg-hero-dunes">
                <path d="M-10 92C60 66 118 96 176 74S268 44 310 62"/>
                <path d="M-10 168C54 148 112 176 168 152S262 126 310 144"/>
                <path d="M-10 258C58 240 116 268 174 246S266 220 310 240"/>
                <path d="M-10 356C60 336 120 366 178 342S268 318 310 336"/>
                <path d="M-10 458C62 440 122 468 180 446S270 422 310 440"/>
              </g>
              <g class="wg-hero-roads">
                <path d="M-8 210C58 196 108 150 168 120S262 86 308 74"/>
                <path d="M40 -8C62 70 96 138 150 206S250 330 286 372"/>
                <path d="M-8 300C70 292 140 306 206 340S280 396 308 414"/>
                <path d="M210 -8C196 70 214 140 252 210"/>
              </g>
              <circle cx="252" cy="322" r="54" fill="url(#wgOasisGlow)"/>
              <circle cx="158" cy="226" r="54" fill="url(#wgOasisGlow)"/>
              <circle cx="56" cy="112" r="54" fill="url(#wgOasisGlow)"/>
              <path class="wg-hero-road" d="M252 322C214 306 200 250 158 226C116 202 96 150 56 112"/>
              <path class="wg-hero-line" d="M252 322C214 306 200 250 158 226C116 202 96 150 56 112"/>
              <g class="wg-hero-stop" transform="translate(252 322)"><circle class="halo" r="14"/><circle class="dot" r="6"/></g>
              <g class="wg-hero-stop" transform="translate(158 226)"><circle class="halo" r="14"/><circle class="dot" r="6"/></g>
              <g class="wg-hero-stop" transform="translate(56 112)"><circle class="halo" r="14"/><circle class="dot" r="6"/></g>
              <g class="wg-hero-bus">
                <rect class="body" x="-11" y="-7" width="22" height="13" rx="4"/>
                <rect class="glass" x="-7.5" y="-4.4" width="8" height="5" rx="1.4"/>
                <circle class="wheel" cx="-5.5" cy="6.6" r="2.1"/>
                <circle class="wheel" cx="5.5" cy="6.6" r="2.1"/>
              </g>
              <g class="wg-hero-lbl" transform="translate(252 344)"><text>الخارجة</text></g>
              <g class="wg-hero-lbl" transform="translate(158 248)"><text>الداخلة</text></g>
              <g class="wg-hero-lbl" transform="translate(56 92)"><text>الفرافرة</text></g>
            </svg>
          </div>
          <div class="sheet wg-hero-sheet">
            <div class="ph-h">{{ __('إلى أين تريد الذهاب؟') }}</div>
            <a class="wg-btn-primary ph-cta" href="{{ route('register') }}"><i class="fa-solid fa-van-shuttle"></i> {{ __('اطلب رحلتك') }}</a>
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
        <div class="wg-story-step" data-i="2"><h3>{{ __('توصل وتقيّم') }}</h3><p>{{ __('ادفع كاش أو من المحفظة، وقيّم الرحلة.') }}</p></div>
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
    <p class="sub">{{ __('مبني للوادي: مسافات طويلة، والواحات بعيدة عن بعض، وكباتن من البلد عارفين كل طريق.') }}</p>

    <div class="wg-features">
      <article class="wg-feature">
        <div class="ic"><i class="fa-solid fa-map-location-dot"></i></div>
        <h3>{{ __('خريطة حية للواحة') }}</h3>
        <p>{{ __('شوف الكباتن اللي حواليك على الخريطة، واسأل المساعد عن أقرب صيدلية أو مستشفى أو بنزينة وهو يقولك على بعد كام.') }}</p>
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
@endsection
