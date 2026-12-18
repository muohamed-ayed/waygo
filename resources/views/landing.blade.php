@extends('layouts.app')

@section('title', __('WAYGO | تنقّل أذكى في الوادي الجديد'))
@section('lazy-map')@endsection
{{-- Inlines the hero rules and defers the big sheets; see layouts/app.blade.php. --}}
@section('critical-css')@endsection
@section('motion')@endsection
{{-- The landing keeps its own first paint: the loading screen is for the app, not the poster. --}}
@section('no-loader')@endsection
{{-- The pattern is painted on the body, edge to edge, so the floating header sits on the page. --}}
@section('body-class', 'wg-pattern wg-land-page')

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

    <div class="wg-land-art">
      <div class="wg-glow"></div>
      <svg class="wg-palm-deco l" aria-hidden="true"><use href="#wg-palm"/></svg><svg class="wg-palm-deco r" aria-hidden="true"><use href="#wg-palm"/></svg>
      {{-- The device, not a mockup: a titanium frame with its own side keys, a dynamic island,
           a glare across the glass, and a real status bar. Inside it the app shows a day-lit
           road map in the Google style, the four places WAYGO serves, and a microbus running
           the line. Everything is drawn here in plain SVG and CSS, so the hero never waits on
           a map API and the phone is never an empty box on a slow connection. --}}
      <div class="wg-tilt"><div class="wg-phone">
        <i class="wg-key vol"></i><i class="wg-key pwr"></i>
        <div class="wg-island"><i></i></div>
        <div class="screen app">
          <div class="map wg-gmap" id="heroMap" aria-hidden="true">
            <svg class="wg-gmap-svg" viewBox="0 0 282 604" preserveAspectRatio="xMidYMid slice" focusable="false">
              <defs>
                <linearGradient id="wgLand" x1="0" y1="0" x2=".7" y2="1">
                  <stop offset="0" stop-color="#F7F4EC"/>
                  <stop offset=".55" stop-color="#F1EDE2"/>
                  <stop offset="1" stop-color="#EAE5D6"/>
                </linearGradient>
                <filter id="wgMapShadow" x="-60%" y="-60%" width="220%" height="220%">
                  <feDropShadow dx="0" dy="1.4" stdDeviation="1.8" flood-color="#5b5340" flood-opacity=".38"/>
                </filter>
                <filter id="wgBusShadow" x="-90%" y="-90%" width="280%" height="280%">
                  <feDropShadow dx="0" dy="2" stdDeviation="2.2" flood-color="#0b1a14" flood-opacity=".42"/>
                </filter>
              </defs>

              <rect width="282" height="604" fill="url(#wgLand)"/>

              {{-- Sand ridges: the faint contour lines a road map shows in open desert. --}}
              <g class="wg-gmap-ridge">
                <path d="M-10 62C50 46 96 72 150 54S236 28 292 46"/>
                <path d="M-10 156C46 138 104 164 158 144S244 116 292 134"/>
                <path d="M-10 306C52 288 108 314 162 294S250 270 292 288"/>
                <path d="M-10 424C48 406 110 432 164 412S252 388 292 406"/>
                <path d="M-10 512C50 494 112 518 166 498S254 474 292 492"/>
              </g>

              {{-- Palm groves: the green belts the oases actually sit in. --}}
              <g class="wg-gmap-park">
                <path d="M60 106c22-10 46-4 52 10s-8 26-30 26-44-10-44-22 10-10 22-14Z"/>
                <path d="M94 238c20-9 42-3 48 10s-8 24-28 24-40-9-40-21 8-9 20-13Z"/>
                <path d="M158 356c18-8 38-2 43 9s-7 22-25 22-36-8-36-19 7-8 18-12Z"/>
                <path d="M124 430c14-6 30-2 34 7s-6 17-20 17-29-6-29-15 5-6 15-9Z"/>
              </g>

              {{-- The built-up ground of each town, then its blocks. --}}
              <g class="wg-gmap-urban">
                <ellipse cx="96" cy="126" rx="34" ry="25"/>
                <ellipse cx="124" cy="256" rx="40" ry="29"/>
                <ellipse cx="186" cy="372" rx="52" ry="37"/>
                <ellipse cx="150" cy="442" rx="29" ry="21"/>
              </g>
              <g class="wg-gmap-block">
                <rect x="76" y="114" width="12" height="9" rx="1.6"/><rect x="92" y="112" width="14" height="10" rx="1.6"/>
                <rect x="78" y="128" width="10" height="8" rx="1.6"/><rect x="94" y="130" width="13" height="8" rx="1.6"/>
                <rect x="110" y="122" width="9" height="7" rx="1.6"/>

                <rect x="102" y="242" width="14" height="10" rx="1.6"/><rect x="120" y="240" width="12" height="9" rx="1.6"/>
                <rect x="136" y="246" width="10" height="8" rx="1.6"/><rect x="104" y="258" width="12" height="9" rx="1.6"/>
                <rect x="122" y="260" width="15" height="9" rx="1.6"/><rect x="106" y="272" width="11" height="7" rx="1.6"/>

                <rect x="158" y="358" width="15" height="11" rx="1.6"/><rect x="178" y="356" width="13" height="10" rx="1.6"/>
                <rect x="196" y="362" width="12" height="9" rx="1.6"/><rect x="160" y="374" width="13" height="10" rx="1.6"/>
                <rect x="180" y="376" width="16" height="10" rx="1.6"/><rect x="200" y="378" width="11" height="8" rx="1.6"/>
                <rect x="164" y="392" width="14" height="9" rx="1.6"/><rect x="184" y="394" width="12" height="8" rx="1.6"/>

                <rect x="138" y="434" width="12" height="9" rx="1.6"/><rect x="154" y="436" width="10" height="8" rx="1.6"/>
                <rect x="142" y="448" width="11" height="8" rx="1.6"/>
              </g>

              {{-- Side streets, drawn under the two main roads. --}}
              <g class="wg-gmap-street">
                <path d="M66 132h64M96 100v50M74 144h72"/>
                <path d="M94 270h58M124 224v62M102 284h64"/>
                <path d="M150 404h76M186 342v76M156 418h82M170 386h56"/>
                <path d="M130 460h40M150 424v44"/>
                <path d="M-8 190C40 184 78 178 118 164M282 224C240 218 196 212 156 202"/>
                <path d="M-8 326C44 320 92 314 136 300M282 342C238 336 196 330 152 320"/>
              </g>

              {{-- The roads that make the line: the desert highway, then the town links. --}}
              <g class="wg-gmap-road">
                <path class="case" d="M96 118C102 158 112 208 124 252C138 302 164 336 186 366C202 398 168 418 150 440"/>
                <path class="fill" d="M96 118C102 158 112 208 124 252C138 302 164 336 186 366C202 398 168 418 150 440"/>
                <path class="case" d="M-8 288C36 284 78 276 124 252"/>
                <path class="fill" d="M-8 288C36 284 78 276 124 252"/>
                <path class="case" d="M186 366C224 358 254 344 290 334"/>
                <path class="fill" d="M186 366C224 358 254 344 290 334"/>
                <path class="case" d="M124 252C130 224 158 214 196 220"/>
                <path class="fill" d="M124 252C130 224 158 214 196 220"/>
              </g>

              {{-- The line WAYGO runs, in the blue a directions map uses: الفرافرة down through
                   الداخلة to الخارجة, the same journey the sheet under the map names. --}}
              <path class="wg-gmap-route-case" d="M96 118C102 158 112 208 124 252C138 302 164 336 186 366"/>
              <path class="wg-gmap-route" d="M96 118C102 158 112 208 124 252C138 302 164 336 186 366"/>

              {{-- Start: the circle a directions map draws at the first point. --}}
              <g class="wg-gmap-start" transform="translate(96 118)">
                <circle class="ring" r="9"/><circle class="dot" r="5.2"/>
              </g>

              {{-- The stops between: white discs the route passes through. --}}
              <g class="wg-gmap-stop" transform="translate(124 252)"><circle r="4.4"/><circle class="in" r="1.9"/></g>

              {{-- End: the pin a directions map drops on the destination. --}}
              <g class="wg-gmap-pin" transform="translate(186 366)" filter="url(#wgMapShadow)">
                <path d="M0 0c-6.1 0-11 4.9-11 11 0 8.2 11 19 11 19s11-10.8 11-19c0-6.1-4.9-11-11-11Z"/>
                <circle cx="0" cy="10.6" r="4"/>
              </g>

              {{-- Place names, the way a road map sets them: grey, white halo, no box. --}}
              <g class="wg-gmap-lbl">
                <text x="108" y="100">الفرافرة</text>
                <text x="136" y="236">الداخلة</text>
                <text x="146" y="342">الخارجة</text>
                <text x="104" y="416">باريس</text>
              </g>
              <g class="wg-gmap-sub">
                <text x="196" y="212" transform="rotate(-9 196 212)">طريق الواحات</text>
                <text x="34" y="336">واحة الخارجة</text>
              </g>

              {{-- The microbus, seen from above and drawn nose-first along +x, which is the
                   direction the path runs: so it sits square on the road and turns with it.
                   A long body, a wide windscreen, a roof panel with its vents, four tyres,
                   two mirrors and two headlights: a 15-seat van, not a green box. --}}
              <g class="wg-gmap-bus" filter="url(#wgBusShadow)">
                <g class="van">
                  <rect class="tyre" x="-13.6" y="-10.7" width="7" height="2.7" rx="1.2"/>
                  <rect class="tyre" x="-13.6" y="8" width="7" height="2.7" rx="1.2"/>
                  <rect class="tyre" x="6.2" y="-10.7" width="6.2" height="2.7" rx="1.2"/>
                  <rect class="tyre" x="6.2" y="8" width="6.2" height="2.7" rx="1.2"/>
                  <rect class="body" x="-17" y="-8.6" width="34" height="17.2" rx="4.8"/>
                  <rect class="roof" x="-12.8" y="-6.2" width="21.6" height="12.4" rx="2.8"/>
                  <rect class="vent" x="-4.2" y="-4.8" width="8.6" height="2.8" rx="1.1"/>
                  <rect class="vent" x="-4.2" y="2" width="8.6" height="2.8" rx="1.1"/>
                  <path class="wind" d="M11.6 -6.4c2.1 0 3.6 1.4 3.6 3.5v5.8c0 2.1-1.5 3.5-3.6 3.5h-1.5c-1.3 0-2.3-1-2.3-2.3v-8.2c0-1.3 1-2.3 2.3-2.3Z"/>
                  <rect class="wind" x="-15.4" y="-5.4" width="2.5" height="10.8" rx="1.2"/>
                  <rect class="mirror" x="8.8" y="-10.8" width="2.8" height="1.7" rx=".8"/>
                  <rect class="mirror" x="8.8" y="9.1" width="2.8" height="1.7" rx=".8"/>
                  <circle class="lamp" cx="15.9" cy="-5.4" r="1.25"/>
                  <circle class="lamp" cx="15.9" cy="5.4" r="1.25"/>
                </g>
              </g>
            </svg>

            <div class="wg-gmap-top">
              <span class="wg-gmap-search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.6"/><path d="M15.4 15.4 21 21"/></svg>
                <b>{{ __('إلى أين؟') }}</b>
              </span>
              <span class="wg-gmap-av">م</span>
            </div>

            <span class="wg-gmap-fab" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M12 3.2v2.6M12 18.2v2.6M3.2 12h2.6M18.2 12h2.6"/><circle cx="12" cy="12" r="4.1"/></svg>
            </span>
            <span class="wg-gmap-scale" aria-hidden="true"><i></i>500 {{ __('م') }}</span>
          </div>

          {{-- A real status bar: bars, a wifi fan (a dot, then two arcs that open downward
               and bulge up) and a battery. Every mark carries its own fill and stroke, so the
               generic svg rules cannot flatten one of them into a bar. --}}
          <div class="wg-status" aria-hidden="true">
            <span class="t">12:12</span>
            <span class="ic">
              <svg class="s-signal" viewBox="0 0 18 12" fill="currentColor"><rect x="0" y="7.6" width="3" height="4.4" rx="1"/><rect x="4.7" y="5.4" width="3" height="6.6" rx="1"/><rect x="9.4" y="2.9" width="3" height="9.1" rx="1"/><rect x="14.1" y="0" width="3" height="12" rx="1"/></svg>
              <svg class="s-wifi" viewBox="0 0 16 12"><circle cx="8" cy="9.5" r="1.55" fill="currentColor"/><path d="M5.05 6.55a4.2 4.2 0 0 1 5.9 0" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round"/><path d="M2.35 3.75a8.2 8.2 0 0 1 11.3 0" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round"/></svg>
              <svg class="s-batt" viewBox="0 0 26 12"><rect x="0.7" y="0.7" width="21" height="10.6" rx="3.1" fill="none" stroke="currentColor" stroke-width="1.4" opacity=".55"/><rect x="2.6" y="2.6" width="15.2" height="6.8" rx="1.9" fill="currentColor"/><path d="M23.7 4.1v3.8a2.1 2.1 0 0 0 0-3.8Z" fill="currentColor" opacity=".55"/></svg>
            </span>
          </div>

          <div class="sheet wg-hero-sheet">
            <span class="wg-sheet-grab" aria-hidden="true"></span>
            {{-- The line the bus above is running, and nothing else: the same two ends the
                 route on the map joins, with the vehicle the app books for it. --}}
            <div class="wg-sheet-route" aria-hidden="true"><i class="a"></i><em>{{ __('من الفرافرة') }}</em><span class="ln"></span><em>{{ __('إلى الخارجة') }}</em><i class="b"></i></div>
            <div class="wg-sheet-meta" aria-hidden="true"><i class="fa-solid fa-van-shuttle"></i>{{ __('ميكروباص ١٥ راكب') }}<span class="dot">·</span>{{ __('طريق الواحات') }}</div>
            <a class="wg-btn-primary ph-cta" href="{{ route('register') }}">{{ __('احجز مقعدك') }}</a>
          </div>
        </div>
        <div class="wg-glare" aria-hidden="true"></div>
        <div class="wg-home" aria-hidden="true"></div>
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
