@extends('layouts.app')

@section('title', __('WAYGO | تنقّل أذكى في الوادي الجديد'))

@section('content')
<div class="wg-land">

  <section class="wg-land-hero">
    <div>
      <span class="wg-land-eyebrow"><i class="fa-solid fa-location-dot"></i> {{ __('الخارجة · الداخلة · الفرافرة') }}</span>
      <h1>{{ __('تنقّل أذكى في') }}<br><span class="grad">{{ __('الوادي الجديد') }}</span></h1>
      <p class="lead">{{ __('WAYGO يجمع الركاب والكباتن في واحة واحدة: اطلب رحلتك في ثوانٍ، اعرف الأجرة قبل الطلب، ادفع كاش أو من المحفظة، وتابع الكابتن على الخريطة حتى يوصلك.') }}</p>

      <div class="wg-land-cta">
        <a class="wg-btn-primary" href="{{ route('register') }}">{{ __('ابدأ الآن') }} <i class="fa-solid fa-arrow-left"></i></a>
        <a class="wg-btn-ghost" href="{{ route('login') }}">{{ __('لدي حساب · تسجيل الدخول') }}</a>
      </div>

      <div class="wg-land-trust">
        <div><b>3</b>{{ __('واحات مغطاة') }}</div>
        <div><b>4</b>{{ __('أنواع رحلات') }}</div>
        <div><b>24/7</b>{{ __('مشاركة الرحلة مع أهلك') }}</div>
        <div><b>ع/EN</b>{{ __('واجهة عربية وإنجليزية') }}</div>
      </div>
    </div>

    <div class="wg-land-art" aria-hidden="true">
      <div class="wg-glow"></div>
      <svg class="wg-palm-deco l"><use href="#wg-palm"/></svg><svg class="wg-palm-deco r"><use href="#wg-palm"/></svg>
      <div class="wg-tilt"><div class="wg-phone">
        <div class="notch"></div>
        <div class="screen app">
          <div class="ph-bar"><span class="wg-brand"><img class="wg-logo-on-light" src="{{ asset('images/waygo-logo.svg') }}" alt=""><img class="wg-logo-on-dark" src="{{ asset('images/waygo-logo-dark.svg') }}" alt=""></span><span class="ph-av">م</span></div>
          <div class="map" id="heroMap" data-map="google"></div>
          <div class="sheet">
            <div class="ph-h">{{ __('إلى أين تريد الذهاب؟') }}</div>
            <div class="wg-route-dots ph-route"><div class="p fw-bold">{{ __('وسط البلد، الخارجة') }}</div><div class="p to mt-1 fw-bold">{{ __('مستشفى الخارجة العام') }}</div></div>
            <div class="wg-types ph-types">
              <span class="wg-type on"><i class="fa-solid fa-car-side"></i><b>{{ __('اقتصادي') }}</b><span class="price">48 {{ __('ج.م') }}</span></span>
              <span class="wg-type"><i class="fa-solid fa-car"></i><b>{{ __('مريح') }}</b><span class="price">60 {{ __('ج.م') }}</span></span>
              <span class="wg-type"><i class="fa-solid fa-motorcycle"></i><b>{{ __('موتوسيكل') }}</b><span class="price">38 {{ __('ج.م') }}</span></span>
            </div>
            <span class="wg-btn-primary ph-cta"><i class="fa-solid fa-car-side"></i> {{ __('اطلب رحلتك') }}</span>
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
        <span class="wg-land-eyebrow">{{ __('رحلة في ثلاث لقطات') }}</span>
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
        <p>{{ __('شوف الكباتن القريبين منك، والأماكن المهمة: مستشفيات، صيدليات، بنوك، محطات وقود، ومساجد.') }}</p>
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
        <p>{{ __('حساب في دقيقة، بكود تحقق على الشاشة في النسخة التجريبية.') }}</p>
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

  @include('partials.discover')

  <section class="wg-land-final">
    <h2>{{ __('جاهز تبدأ؟') }}</h2>
    <p>{{ __('أنشئ حسابك الآن، واطلب أول رحلة في الخارجة أو الداخلة أو الفرافرة.') }}</p>
    <a class="wg-btn-primary" href="{{ route('register') }}">{{ __('إنشاء حساب') }} <i class="fa-solid fa-arrow-left"></i></a>
  </section>

</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
  const el = document.getElementById('heroMap');
  if (!el) return;
  // Non-interactive map of Kharga with a sample trip. Google when the key is configured, otherwise crisp free tiles.
  const A = [25.4440, 30.5400], B = [25.4590, 30.5530];
  const route = [A, [25.4470, 30.5425], [25.4505, 30.5450], [25.4540, 30.5480], [25.4565, 30.5505], B];
  const mid = [(A[0] + B[0]) / 2 + 0.0035, (A[1] + B[1]) / 2];
  // A captain dot drives the route on a loop (skipped for reduced motion).
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.dataset.motion === 'reduced';
  const at = (t) => { const n = route.length - 1, f = Math.min(n - 1e-6, t * n), i = Math.floor(f), k = f - i; return [route[i][0] + (route[i + 1][0] - route[i][0]) * k, route[i][1] + (route[i + 1][1] - route[i][1]) * k]; };
  const drive = (set) => { if (still) return; const t0 = performance.now(); const tick = (now) => { set(at(Math.max(0, (now - t0) / 9000) % 1)); requestAnimationFrame(tick); }; requestAnimationFrame(tick); };
  const ok = window.WG_GOOGLE_MAPS_READY ? await window.WG_GOOGLE_MAPS_READY : false;
  if (ok && window.google && google.maps) {
    const g = (p) => ({ lat: p[0], lng: p[1] });
    const map = new google.maps.Map(el, { center: g(mid), zoom: 15, mapTypeId: google.maps.MapTypeId.HYBRID,
      disableDefaultUI: true, gestureHandling: 'none', keyboardShortcuts: false, clickableIcons: false });
    new google.maps.Polyline({ map, path: route.map(g), strokeColor: '#0b1f1a', strokeOpacity: .55, strokeWeight: 9 });
    new google.maps.Polyline({ map, path: route.map(g), strokeColor: '#3ecfb2', strokeOpacity: 1, strokeWeight: 5 });
    const dot = (c) => ({ path: google.maps.SymbolPath.CIRCLE, scale: 8, fillColor: c, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 });
    new google.maps.Marker({ map, position: g(A), icon: dot('#16a34a'), clickable: false });
    new google.maps.Marker({ map, position: g(B), icon: dot('#dc2626'), clickable: false });
    const car = new google.maps.Marker({ map, position: g(A), clickable: false, zIndex: 50, icon: { path: google.maps.SymbolPath.CIRCLE, scale: 7, fillColor: '#3ecfb2', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 } });
    drive((p) => car.setPosition(g(p)));
    const bb = new google.maps.LatLngBounds(); route.forEach((q) => bb.extend(g(q)));
    map.fitBounds(bb, { top: 80, left: 40, right: 40, bottom: 170 });
    return;
  }
  if (!window.L) return;
  const map = L.map(el, { zoomControl: false, attributionControl: false, dragging: false, scrollWheelZoom: false,
    doubleClickZoom: false, boxZoom: false, keyboard: false, touchZoom: false, tap: false, zoomSnap: 1, fadeAnimation: false });
  const t = 'https://server.arcgisonline.com/ArcGIS/rest/services/';
  L.tileLayer(t + 'World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, maxNativeZoom: 18, detectRetina: true, keepBuffer: 4 }).addTo(map);
  L.tileLayer(t + 'Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, maxNativeZoom: 18, detectRetina: true }).addTo(map);
  L.tileLayer(t + 'Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, maxNativeZoom: 18, detectRetina: true }).addTo(map);
  L.polyline(route, { color: '#0b1f1a', weight: 9, opacity: .55 }).addTo(map);
  L.polyline(route, { color: '#3ecfb2', weight: 5, opacity: 1, lineCap: 'round' }).addTo(map);
  const dot = (c) => L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11],
    html: '<span style="display:block;width:22px;height:22px;border-radius:50%;background:' + c + ';border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.5)"></span>' });
  L.marker(A, { icon: dot('#16a34a'), interactive: false }).addTo(map);
  L.marker(B, { icon: dot('#dc2626'), interactive: false }).addTo(map);
  const car = L.marker(A, { interactive: false, zIndexOffset: 500, icon: L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11], html: '<span class="wg-hero-car"></span>' }) }).addTo(map);
  drive((p) => car.setLatLng(p));
  map.fitBounds(L.latLngBounds(route), { paddingTopLeft: [36, 80], paddingBottomRight: [36, 170] });
});
</script>
@endsection
