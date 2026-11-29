@extends('layouts.app')
@section('title', 'WAYGO | اطلب رحلتك')

@php
    $me = auth()->user();
    $stage = $activeRide?->stage;
    $steps = ['searching' => 'البحث عن كابتن', 'en_route' => 'الكابتن في الطريق', 'arrived' => 'وصل الكابتن', 'on_trip' => 'الرحلة جارية'];
    $order = array_keys($steps);
    $idx = $stage ? array_search($stage, $order) : -1;
    $zone = $zones->firstWhere('slug', \App\Support\Cities::zoneSlug($me->city));
    $zoneJs = $zone ? [
        'center' => [floatval($zone->center_lat), floatval($zone->center_lng)],
        'zoom' => intval($zone->default_zoom),
        'bounds' => [
            [floatval($zone->bbox_south), floatval($zone->bbox_west)],
            [floatval($zone->bbox_north), floatval($zone->bbox_east)],
        ],
        'geojson' => $zone->geojson,
    ] : null;
    $rideJs = $activeRide ? [
        'id' => $activeRide->id,
        'pickup' => [floatval($activeRide->pickup_lat), floatval($activeRide->pickup_lng)],
        'dropoff' => [floatval($activeRide->dropoff_lat), floatval($activeRide->dropoff_lng)],
    ] : null;
    if ($activeRide && ! $activeRide->share_token) { $activeRide->update(['share_token' => \Illuminate\Support\Str::random(32)]); }
    $legUrl = $activeRide ? route('rides.leg', $activeRide) : null;
    $trackUrl = $activeRide ? route('rides.tracking', $activeRide) : null;
@endphp

@section('content')
<div class="wg-page-head">
  <div><h1 class="wg-title">{{ $activeRide ? 'رحلتك الآن' : 'إلى أين تريد الذهاب؟' }}</h1>
    <p class="wg-sub mb-0">أهلاً {{ $me->name }} · {{ \App\Support\Cities::label($me->city) }} · الدفع كاش أو من المحفظة</p>
    <div class="d-flex flex-wrap gap-2 mt-2">
      <span class="wg-tip" id="wgGreet"><i class="fa-solid fa-sun"></i> <span>{{ __('أهلاً بيك في الواحة') }}</span></span>
      <span class="wg-tip d-none" id="wgHeat"><i class="fa-solid fa-temperature-high"></i> <span>{{ __('الحر شديد الظهر — خد مياه معاك') }}</span></span>
      <span class="wg-tip"><i class="fa-solid fa-route"></i> <span>{{ __('الواحات: الخارجة · الداخلة · الفرافرة') }}</span></span>
    </div></div>
</div>

<div class="row g-4">
  <div class="col-xl-4 d-flex flex-column gap-4">
    @if($activeRide)
    <section class="wg-card p-4" id="tripPanel">
      <div class="wg-section-head"><h2 class="wg-title h5">رحلة #WG-{{ $activeRide->id }}</h2><span class="wg-pill" data-s="{{ $stage }}" id="stagePill">{{ $activeRide->stage_label }}</span></div>
      <ol class="wg-steps mb-4" id="stepper">
        @foreach($steps as $k => $label)<li data-step="{{ $k }}" class="{{ array_search($k, $order) < $idx ? 'done' : (array_search($k, $order) === $idx ? 'now' : '') }}">{{ $label }}</li>@endforeach
      </ol>
      <div class="wg-route-dots mb-3"><div class="p fw-bold">{{ $activeRide->pickup_point }}</div><div class="p to mt-2 fw-bold">{{ $activeRide->dropoff_point }}</div></div>
      <div class="wg-inset p-3 mb-3 small" id="driverBox">
        @if($activeRide->driver)
          @php $drvAvg = \App\Models\Ride::where('driver_id', $activeRide->driver_id)->whereNotNull('driver_rating')->avg('driver_rating'); @endphp
          <div class="fw-bold">{{ $activeRide->driver->name }} @if($drvAvg)<span class="wg-muted fw-normal"><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ number_format($drvAvg, 1) }}</span>@endif</div><div class="wg-muted">{{ $activeRide->driver->vehicle_details ?: 'بيانات المركبة قيد التحديث' }}</div>
          @if($activeRide->driver->phone)<a class="wg-btn-soft mt-2" href="tel:{{ $activeRide->driver->phone }}"><i class="fa-solid fa-phone"></i> اتصل بالكابتن</a>@endif
        @else
          <span class="wg-muted"><span class="wg-spin"></span> نبحث عن أقرب كابتن متصل في {{ \App\Support\Cities::label($me->city) }}…</span>
        @endif
      </div>
      <div class="d-flex justify-content-between small mb-3"><span class="wg-muted" id="etaText">—</span><b>{{ number_format($activeRide->fare_egp, 2) }} ج.م · {{ $activeRide->payment_method === 'wallet' ? 'المحفظة' : 'كاش' }}</b></div>
      <div class="small wg-muted mb-3">{{ config('waygo.ride_types')[$activeRide->ride_type]['label'] ?? 'اقتصادي' }}</div>
      @if($activeRide->status === 'accepted')<div class="mb-2">@include('partials.ride-chat', ['ride' => $activeRide])</div>@endif
      <div class="d-flex gap-2 mb-2">
        <button type="button" class="wg-btn-soft flex-fill" id="shareTrip"><i class="fa-solid fa-share-nodes"></i> شارك رحلتي</button>
      </div>
      @if(in_array($activeRide->status, ['pending', 'accepted']) && !$activeRide->started_at)
      @php $cancelFee = $activeRide->status === 'accepted' ? (float) \App\Models\PlatformSetting::current()->cancellation_fee_egp : 0; @endphp
      <form action="{{ route('rides.status', $activeRide) }}" method="POST" data-confirm="{{ $cancelFee > 0 ? 'سيتم احتساب رسوم إلغاء ' . $cancelFee . ' ج.م لأن الكابتن قبل الرحلة. متأكد؟' : 'إلغاء طلب الرحلة؟' }}" data-confirm-danger="1" data-confirm-ok="إلغاء الرحلة">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><select name="cancel_reason" class="form-select form-select-sm mb-2" aria-label="سبب الإلغاء"><option value="">سبب الإلغاء (اختياري)</option>@foreach(\App\Models\Ride::CANCEL_REASONS as $rk => $rl)<option value="{{ $rk }}">{{ $rl }}</option>@endforeach</select><button class="wg-btn-ghost w-100">إلغاء الرحلة @if($cancelFee > 0)<small>(رسوم {{ $cancelFee }} ج.م)</small>@endif</button></form>
      @endif
    </section>
    @else
    <section class="wg-card p-4">
      <h2 class="wg-title h5 mb-3">تفاصيل الرحلة</h2>
      <form id="rideForm" class="d-grid gap-3">
        <div><label class="form-label"><i class="fa-solid fa-circle text-success ms-1" style="font-size:.6rem"></i> نقطة الانطلاق</label><input id="pickupLocation" class="form-control" placeholder="اكتب اسم المكان أو استخدم موقعي" autocomplete="off"></div>
        <div><label class="form-label"><i class="fa-solid fa-square text-danger ms-1" style="font-size:.6rem"></i> الوجهة</label><input id="dropoffLocation" class="form-control" placeholder="اكتب اسم المكان (محل، مطعم، مستشفى...)" autocomplete="off"></div>
        <div id="savedPlaces" class="d-flex flex-wrap gap-2 align-items-center"><span class="small wg-muted">أماكنك:</span><span id="savedList" class="d-flex flex-wrap gap-2"></span><input id="savedLabel" class="form-control form-control-sm" style="width:120px" maxlength="40" placeholder="الاسم (البيت…)"><button type="button" class="wg-chip-btn" id="savePlaceBtn" title="احفظ الوجهة الحالية"><i class="fa-regular fa-bookmark"></i> احفظ الوجهة</button></div>
        <div class="d-flex gap-2"><button type="button" class="wg-btn-soft flex-fill" id="locateMe"><i class="fa-solid fa-location-crosshairs"></i> موقعي الحالي</button><button type="button" class="wg-btn-soft flex-fill" id="resetMap"><i class="fa-solid fa-rotate-right"></i> إعادة تحديد</button></div>
        <div>
          <label class="form-label">نوع الرحلة</label>
          <div class="wg-types" id="typeList">
            @foreach(config('waygo.ride_types') as $key => $t)
            <button type="button" class="wg-type {{ $key === 'economy' ? 'on' : '' }}" data-type="{{ $key }}"><i class="fa-solid {{ $t['icon'] }}"></i><b>{{ $t['label'] }}</b><small>{{ $t['hint'] }}</small><span class="price" data-price="{{ $key }}">—</span></button>
            @endforeach
          </div>
        </div>
        <div>
          <label class="form-label">طريقة الدفع</label>
          <div class="btn-group w-100" role="group" id="payList">
            <button type="button" class="wg-btn-soft on" data-pay="cash"><i class="fa-solid fa-money-bill-wave"></i> كاش</button>
            <button type="button" class="wg-btn-soft" data-pay="wallet"><i class="fa-solid fa-wallet"></i> المحفظة ({{ number_format((float) $me->wallet_balance_egp, 2) }} ج.م)</button>
          </div>
          <div class="wg-pay-ui" id="payUi">
            <button type="button" data-payui="instapay"><i class="fa-solid fa-bolt"></i> InstaPay</button>
            <button type="button" data-payui="vodafone"><i class="fa-solid fa-mobile-screen"></i> Vodafone Cash</button>
            <button type="button" data-payui="apple"><i class="fa-brands fa-apple"></i> Apple Pay</button>
          </div>
          <div class="small wg-muted mt-1 d-none" id="payUiNote">{{ __('وسائل الدفع الإلكتروني للعرض فقط، لا توجد بوابة دفع حقيقية. الدفع الفعلي كاش أو من المحفظة.') }}</div>
        </div>
        <div>
          <label class="form-label">كود خصم (اختياري)</label>
          <div class="d-flex gap-2"><input id="promoInput" class="form-control" placeholder="مثال: WELCOME" maxlength="32" style="text-transform:uppercase"><button type="button" class="wg-btn-soft" id="promoApply">تطبيق</button></div>
          <div class="small mt-1" id="promoNote"></div>
        </div>
        <div class="wg-inset p-3" id="quoteBox">
          <div class="d-flex justify-content-between small wg-muted fw-bold"><span>المسافة</span><span id="distanceText">—</span></div>
          <div class="d-flex justify-content-between small wg-muted fw-bold"><span>الوقت التقريبي</span><span id="durationText">—</span></div>
          <div class="d-flex justify-content-between align-items-end mt-2"><div><div class="small wg-muted">الأجرة</div><div class="h2 fw-black mb-0" id="fareText">— <small class="fs-6">ج.م</small></div></div><span class="wg-pill d-none" id="quoteBadge"></span></div>
          <div class="small wg-muted mt-2" id="quoteNote">حدّد نقطتين على الخريطة لتظهر الأجرة.</div>
          <div id="intercityBox" class="wg-quote d-none" style="border-color:rgba(201,162,39,.45)">
            <div class="d-flex gap-2 align-items-start">
              <i class="fa-solid fa-road-circle-exclamation" style="color:#c9a227;margin-top:3px"></i>
              <div>
                <b id="intercityTitle">الوجهة في مركز تاني</b>
                <div class="small wg-muted mt-1" id="intercityText"></div>
              </div>
            </div>
            <button type="button" class="wg-btn-primary w-100 mt-3" id="intercityBtn"><i class="fa-solid fa-van-shuttle"></i> اطلب رحلة بين المراكز</button>
            <div class="small wg-muted mt-2">الرحلات العادية داخل المركز الواحد بس. الرحلة دي سفر بين مركزين، والسعر بيظهر قبل التأكيد.</div>
            <div class="wg-tip wg-tip-safety mt-2" role="note">
              <i class="fa-solid fa-triangle-exclamation"></i>
              <span>{{ __('طريق صحراوي: خد معاك مياه، واتفق مع الكابتن على نقطة الالتقاط قبل ما يتحرك.') }}</span>
            </div>
          </div>
        </div>
        <button class="wg-btn-primary" type="submit" id="requestBtn" disabled><i class="fa-solid fa-car-side"></i> اطلب رحلتك</button>
        <div class="small wg-muted text-center">بإرسال الطلب أنت توافق على <a href="{{ route('terms') }}">شروط الاستخدام</a>.</div>
      </form>
    </section>
    @endif
  </div>

  <div class="col-xl-8">
    <section class="wg-card wg-map-card h-100">
      <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom:1px solid var(--line)"><h2 class="wg-title h5">{{ $activeRide ? 'تتبّع الكابتن' : 'اختر نقاط رحلتك' }}</h2><span class="wg-sub"><i class="fa-solid fa-circle text-success" style="font-size:.55rem"></i> الكباتن المتاحون ظاهرون على الخريطة</span></div>
      <div style="position:relative"><div id="passengerMap" data-map="google" class="wg-map" style="height:600px"></div><div class="wg-map-overlay" style="top:12px;inset-inline-start:12px"><span class="wg-map-chip d-none" id="mapChip"></span></div>
        <div class="wg-map-hint"><i class="fa-solid fa-hand-pointer"></i> اضغط على الخريطة: أول ضغطة نقطة الانطلاق، والتانية الوجهة — واسحب الدبوس لو حبيت تعدّل.</div></div>
    </section>
  </div>
</div>

<div class="wg-card p-4 mt-4">
  <div class="wg-section-head"><h2 class="wg-title h5">سجل رحلاتك</h2><span class="wg-pill" data-s="offline">{{ $rides->total() }} رحلة</span></div>
  <div class="wg-table-wrap"><div class="table-responsive">
    <div class="table-scroll"><table class="table align-middle">
      <thead><tr><th>المسار</th><th>المسافة</th><th>الأجرة</th><th>الحالة</th><th>التقييم</th></tr></thead>
      <tbody>
        @forelse($rides as $ride)
        <tr>
          <td><div class="fw-bold">{{ $ride->pickup_point }}</div><small class="wg-muted">إلى {{ $ride->dropoff_point }}</small></td>
          <td>{{ $ride->distance_km }} كم</td>
          <td class="fw-bold">{{ number_format($ride->fare_egp, 2) }} ج.م</td>
          <td><span class="wg-pill" data-s="{{ $ride->stage }}">{{ $ride->status_label }}</span>@if(in_array($ride->status, ['completed','cancelled']))<a class="d-block small mt-1" href="{{ route('rides.receipt', $ride) }}" target="_blank">الإيصال</a>@endif</td>
          <td>
            @if($ride->status === 'completed' && !$ride->driver_rating)
              <form action="{{ route('rides.rating', $ride) }}" method="POST" class="d-flex align-items-center gap-2">@csrf
                <span class="wg-stars">@foreach([5,4,3,2,1] as $n)<input type="radio" name="rating" id="r{{ $ride->id }}-{{ $n }}" value="{{ $n }}" required><label for="r{{ $ride->id }}-{{ $n }}" title="{{ $n }}">★</label>@endforeach</span>
                <select name="tip_egp" class="form-select form-select-sm" style="width:auto" aria-label="إكرامية"><option value="0">بدون إكرامية</option><option value="5">إكرامية 5</option><option value="10">إكرامية 10</option><option value="20">إكرامية 20</option></select><button class="wg-btn-soft" style="padding:3px 10px">إرسال</button></form>
            @elseif($ride->driver_rating)<span class="text-warning">{{ $ride->driver_rating }} ★</span>
            @else <span class="wg-muted">—</span> @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="5"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-map-location-dot"></i></div><b>لا توجد رحلات بعد</b>أول مشوار يبدأ من الخريطة.</div></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div></div>
  <div class="mt-3">{{ $rides->links() }}</div>
</div>
@include('partials.assistant')
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
  (() => {
    const h = new Date().getHours();
    const g = document.getElementById('wgGreet');
    if (g) g.lastElementChild.textContent = h < 12 ? 'صباح الخير — أهلاً بيك في الواحة' : (h < 17 ? 'نهارك سعيد — أهلاً بيك في الواحة' : 'مساء الخير — أهلاً بيك في الواحة');
    if (h >= 11 && h <= 16) document.getElementById('wgHeat')?.classList.remove('d-none');
  })();
  const GOOGLE = await WG.googleMap.ready();
  const $ = (id) => document.getElementById(id);
  const ZONE = @json($zoneJs);
  const CITY = @json($me->city);
  const map = GOOGLE ? WG.googleMap.create('passengerMap', { center: ZONE ? ZONE.center : [25.44, 30.55], zoom: ZONE ? Math.min(ZONE.zoom + 1, 13) : 12 }) : WG.map.create('passengerMap', { center: ZONE ? ZONE.center : [25.44, 30.55], zoom: ZONE ? Math.min(ZONE.zoom + 1, 13) : 12 });
  if (ZONE) {
    if (GOOGLE) { WG.googleMap.outline(map, ZONE, { color: '#2f8f6f' }); }
    else if (ZONE.geojson) {
      const zoneLayer = L.geoJSON(ZONE.geojson, { style: { color: '#2f8f6f', weight: 2, opacity: .85, fillColor: '#2f8f6f', fillOpacity: .05 }, interactive: false }).addTo(map);
      if (zoneLayer.getLayers()[0] && zoneLayer.getLayers()[0]._path) zoneLayer.getLayers()[0]._path.classList.add('wg-zone-glow');
    } else L.rectangle(ZONE.bounds, { color: '#2f8f6f', weight: 2, opacity: .85, fillOpacity: .05, interactive: false }).addTo(map);
  }
  const chip = (msg) => { const c = $('mapChip'); c.classList.toggle('d-none', !msg); c.innerHTML = msg || ''; };
  // Pickup is valid anywhere inside the markaz polygon (the tight service box is only a fallback),
  // so a tap on the visible map is not rejected just because it is outside the old city box.
  const inside = (ll) => !ZONE || WG.geo.inZone(ZONE, ll.lat, ll.lng) || WG.geo.inService(ZONE, ll.lat, ll.lng);

  /* captains around the passenger (cars). Passengers see captains only, never other passengers. */
  const nearby = new (GOOGLE ? WG.googleMap.Fleet : WG.map.Fleet)(map, { duration: 5000, popup: (d) => '<strong>' + WG.esc(d.name) + '</strong><br>' + WG.esc(d.vehicle || 'كابتن WAYGO') + '<br><span class="wg-pill" data-s="' + (d.busy ? 'busy' : 'online') + '">' + (d.busy ? 'في رحلة' : 'متاح الآن') + '</span>' });
@if(!$activeRide || $activeRide->status === 'pending')
  WG.poll(async () => {
    const r = await WG.api(@json(route('passenger.captains')));
    if (!r.ok) return;
    const list = Array.isArray(r.data) ? r.data : [];
    list.forEach((d) => nearby.upsert(d));
    nearby.prune(new Set(list.map((d) => String(d.id))));
    const free = list.filter((d) => !d.busy).length;
    chip(free ? '<i class="fa-solid fa-car-side"></i> ' + free + ' كابتن متاح حولك الآن' : '<i class="fa-solid fa-car-side"></i> لا يوجد كباتن متاحون حالياً');
  }, 6000);
@endif
@if(!$activeRide)
  let pickup = null, dropoff = null, pm = null, dm = null, line = null, seq = 0;
  let rideType = 'economy', payMethod = 'cash', fares = null, promo = '';
  const showFares = () => {
    document.querySelectorAll('[data-price]').forEach((el) => { el.textContent = fares && fares[el.dataset.price] != null ? WG.fmt.egp(fares[el.dataset.price]) : '—'; });
    if (fares && fares[rideType] != null) $('fareText').innerHTML = WG.fmt.egp(fares[rideType]) + ' <small class="fs-6">ج.م</small>';
  };
  $('promoApply').addEventListener('click', () => { promo = $('promoInput').value.trim().toUpperCase(); $('promoNote').textContent = ''; quote(); });
  $('typeList').addEventListener('click', (e) => { const b = e.target.closest('[data-type]'); if (!b) return; rideType = b.dataset.type; document.querySelectorAll('#typeList .wg-type').forEach((x) => x.classList.toggle('on', x === b)); showFares(); });
  $('payUi').addEventListener('click', (e) => { const b = e.target.closest('[data-payui]'); if (!b) return; document.querySelectorAll('#payUi [data-payui]').forEach((x) => x.classList.toggle('on', x === b)); $('payUiNote').classList.remove('d-none'); payMethod = 'cash'; document.querySelectorAll('#payList [data-pay]').forEach((x) => x.classList.toggle('on', x.dataset.pay === 'cash')); });
  $('payList').addEventListener('click', (e) => { const b = e.target.closest('[data-pay]'); if (!b) return; payMethod = b.dataset.pay; document.querySelectorAll('#payList [data-pay]').forEach((x) => x.classList.toggle('on', x === b)); });
  // Server-side reverse lookup: Google Places (New) first, so a tap on a shop reads as that shop's name.
  const reverse = async (lat, lng) => {
    try {
      const r = await fetch(WG.routes.placesReverse + '?lat=' + lat + '&lng=' + lng, { headers: { Accept: 'application/json' } });
      const d = await r.json();
      return d.name || (lat.toFixed(5) + ', ' + lng.toFixed(5));
    } catch (e) { return lat.toFixed(5) + ', ' + lng.toFixed(5); }
  };
  // Type a place name (Arabic or English) and pick it: marker, route and fare follow.
  WG.routes.placesSearch = @json(route('places.search'));
  WG.routes.placesReverse = @json(route('places.reverse'));
  const pickBias = () => pickup || (map.getCenter ? { lat: map.getCenter().lat, lng: map.getCenter().lng } : null);
  WG.placePicker($('pickupLocation'), { bias: pickBias, onPick: (p) => place({ lat: p.lat, lng: p.lng }, 'pickup') });
  WG.placePicker($('dropoffLocation'), { bias: pickBias, onPick: (p) => place({ lat: p.lat, lng: p.lng }, 'dropoff') });
  // "Go there" from the discover cards and the assistant: /rides?dest=lat,lng,NAME
  // Sets the destination marker and name first, then tries the current location for pickup,
  // and tells the passenger plainly what is still missing. Route and fares follow once both exist.
  const goThere = async () => {
    let raw = null;
    try { raw = new URLSearchParams(location.search).get('dest'); } catch (e) {}
    if (!raw) { try { raw = sessionStorage.getItem('wg-dest'); } catch (e) {} }
    if (!raw) return;
    const bits = raw.split(',');
    const dLat = parseFloat(bits[0]), dLng = parseFloat(bits[1]);
    let dName = bits.slice(2).join(',').trim();
    try { dName = decodeURIComponent(dName); } catch (e) { /* already decoded */ }
    if (!isFinite(dLat) || !isFinite(dLng)) return;
    try { sessionStorage.setItem('wg-dest', raw); } catch (e) {}
    try {
      await WG.zones.load();
      await place({ lat: dLat, lng: dLng }, 'dropoff', dName || null);
      if (!dropoff) { // outside the service area: the toast already said why; keep the name visible
        if (dName) $('dropoffLocation').value = dName;
        return;
      }
      if (GOOGLE) { map.panTo({ lat: dLat, lng: dLng }); map.setZoom(13); } else map.setView([dLat, dLng], 13);
      try { sessionStorage.removeItem('wg-dest'); } catch (e) {}
      if (!pickup) {
        const askPickup = (why) => {
          chip('الوجهة: ' + WG.esc(dName || 'المكان اللي اخترته') + ' · ' + why);
          WG.toast('حدّد نقطة الانطلاق', why, 'warn');
          $('pickupLocation').focus();
        };
        if (!navigator.geolocation || !window.isSecureContext) {
          askPickup('المتصفح بيمنع تحديد الموقع على الرابط ده، اكتب مكان الانطلاق أو اضغط على الخريطة.');
        } else {
          navigator.geolocation.getCurrentPosition(async (g) => {
            const ll = { lat: g.coords.latitude, lng: g.coords.longitude };
            showYou(ll);
            if (inside(ll)) { await place(ll, 'pickup'); chip(''); } else askPickup('موقعك الحالي خارج نطاق ' + WG.cityLabel(CITY) + '، اكتب مكان الانطلاق أو اضغط على الخريطة.');
          }, () => askPickup('مقدرناش نحدد موقعك. اكتب مكان الانطلاق أو اضغط على الخريطة.'), { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 });
        }
      }
    } catch (e) {
      console.error('[WAYGO] go-there failed', e);
      if (dName) $('dropoffLocation').value = dName;
      WG.toast('مقدرناش نحدد الوجهة', 'اكتب اسم المكان في خانة الوجهة أو اضغط على الخريطة.', 'warn');
    }
  };
  // showYou and the click handlers are defined further down, so start once the page script has run.
  setTimeout(goThere, 350);
  const clearQuote = (note) => {
    $('distanceText').textContent = '—'; $('durationText').textContent = '—'; $('fareText').innerHTML = '— <small class="fs-6">ج.م</small>';
    fares = null; showFares();
    $('quoteBadge').classList.add('d-none'); $('quoteNote').textContent = note || 'حدّد نقطتين على الخريطة لتظهر الأجرة.'; $('requestBtn').disabled = true; line = WG.route.clear(map, line);
  };
  const quote = async () => {
    if (!pickup || !dropoff) { if (pickup || dropoff) clearQuote('حدّد النقطة التانية (الانطلاق والوجهة) لتظهر الأجرة والمسار.'); return; }
    const my = ++seq; clearQuote('جارٍ حساب المسار والأجرة…');
    const r = await WG.route.estimate(pickup, dropoff, promo);
    if (my !== seq) return; // a newer selection won
    if (!r.ok) return clearQuote(r.message || 'تعذر حساب الأجرة الآن.');
    const d = r.data;
    $('distanceText').textContent = WG.units.km(d.distance_km);
    $('durationText').textContent = d.duration_min ? '≈ ' + Math.round(d.duration_min) + ' دقيقة' : '—';
    fares = d.fares || { economy: d.fare_egp }; showFares();
    $('promoNote').className = 'small mt-1 ' + (d.promo ? 'text-success' : 'text-danger');
    $('promoNote').textContent = d.promo ? ('تم تطبيق ' + d.promo.code + ': ' + d.promo.label) : (d.promo_invalid ? 'كود الخصم غير صالح أو منتهي.' : '');
    const b = $('quoteBadge'); b.classList.remove('d-none'); b.dataset.s = d.ok ? 'completed' : 'pending'; b.textContent = d.ok ? 'مسار طريق فعلي' : 'تقدير تقريبي';
    $('quoteNote').textContent = d.ok ? 'الأجرة محسوبة على مسافة الطريق الفعلية.' : 'تعذر حساب مسار الطريق؛ الأجرة مبنية على مسافة تقريبية ولن يُرسم مسار.';
    { const zc = WG.zones.chip(pickup, dropoff); if (zc) $('quoteNote').textContent += ' ' + zc + '.'; }
    const ib = $('intercityBox');
    if (d.markaz && d.markaz.same === false) {
      // In-city prices for a 190 km trip are nonsense: show only the intercity price.
      fares = null; showFares();
      if (d.intercity) $('fareText').innerHTML = WG.fmt.egp(d.intercity.fare_egp) + ' <small class="fs-6">ج.م</small>';
      const to = (d.markaz.dropoff && d.markaz.dropoff.name) || 'مركز تاني';
      const from = (d.markaz.pickup && d.markaz.pickup.name) || 'مركزك';
      $('intercityTitle').textContent = 'المكان ده في ' + to + ' مش ' + from;
      $('intercityText').textContent = 'الرحلة العادية داخل المركز الواحد بس. للسفر لـ' + to + ' لازم تروح مركز ' + from
        + ' الأول، أو اطلب رحلة بين المراكز من هنا: ' + (d.intercity ? (d.intercity.km + ' كم · ' + WG.fmt.egp(d.intercity.fare_egp) + ' ج.م') : '');
      ib.classList.remove('d-none');
      $('requestBtn').disabled = true;
    } else if (ib) {
      ib.classList.add('d-none');
    }
    line = WG.route.clear(map, line);
    if (d.ok && d.geometry) { line = WG.route.draw(map, d.geometry); if (GOOGLE) { const b=new google.maps.LatLngBounds(); d.geometry.coordinates.forEach(([lng,lat])=>b.extend({lat,lng})); map.fitBounds(b, 60); } else map.fitBounds(line.getBounds().pad(0.25)); }
    $('requestBtn').disabled = false;
  };
  const rev = async (lat, lng) => { try { const t = await reverse(lat, lng); return t || (lat.toFixed(5) + ', ' + lng.toFixed(5)); } catch (e) { return lat.toFixed(5) + ', ' + lng.toFixed(5); } };
  const place = async (ll, type, label) => {
    // Pickup must be in your own markaz. A destination outside it is allowed on purpose:
    // the quote then explains it is in another markaz and offers the intercity flow.
    if (!WG.zones.contains(ll.lat, ll.lng)) return WG.toast('خارج نطاق الخدمة', WG.zones.message(), 'warn');
    if (type === 'pickup' && !inside(ll)) return WG.toast('خارج نطاق الخدمة', 'اختر نقطة انطلاق داخل ' + WG.cityLabel(CITY) + '.', 'warn');
    const p = { lat: ll.lat, lng: ll.lng };
    const mk = (kind, t) => GOOGLE ? WG.googleMap.marker(map, {lat:ll.lat,lng:ll.lng}, t === 'A' ? 'نقطة الانطلاق' : 'الوجهة', kind === 'pickup' ? '#16a34a' : '#dc2626', true) : L.marker(ll, { icon: WG.map.pin(kind, t), draggable: true }).addTo(map);
    if (type === 'pickup') {
      pickup = p; if (pm) { GOOGLE ? pm.setPosition(p) : pm.setLatLng(ll); } else { pm = mk('pickup', 'A'); if (GOOGLE) pm.addListener('dragend', () => { const q=pm.getPosition(); place({lat:q.lat(),lng:q.lng()}, 'pickup'); }); else pm.on('dragend', () => place(pm.getLatLng(), 'pickup')); }
      $('pickupLocation').value = 'جارٍ تحديد العنوان…'; $('pickupLocation').value = await rev(p.lat, p.lng);
    } else {
      dropoff = p; if (dm) { GOOGLE ? dm.setPosition(p) : dm.setLatLng(ll); } else { dm = mk('dropoff', 'B'); if (GOOGLE) dm.addListener('dragend', () => { const q=dm.getPosition(); place({lat:q.lat(),lng:q.lng()}, 'dropoff'); }); else dm.on('dragend', () => place(dm.getLatLng(), 'dropoff')); }
      $('dropoffLocation').value = label || 'جارٍ تحديد العنوان…'; if (!label) $('dropoffLocation').value = await rev(p.lat, p.lng);
    }
    quote();
  };
  let googleClickAt = 0;
  if (GOOGLE) {
    map.addListener('click', (e) => { googleClickAt = Date.now(); place({ lat: e.latLng.lat(), lng: e.latLng.lng() }, pickup ? 'dropoff' : 'pickup'); });
    // Safety net: if the Maps click never reaches us (overlay, custom control, odd browser), the
    // container click still sets the point through the map projection.
    let proj = null;
    const ov = new google.maps.OverlayView();
    ov.onAdd = () => {}; ov.onRemove = () => {}; ov.draw = () => { proj = ov.getProjection(); };
    ov.setMap(map);
    document.getElementById('passengerMap').addEventListener('click', (ev) => {
      if (Date.now() - googleClickAt < 900 || !proj) return;
      const r = ev.currentTarget.getBoundingClientRect();
      const ll = proj.fromContainerPixelToLatLng(new google.maps.Point(ev.clientX - r.left, ev.clientY - r.top));
      if (ll) place({ lat: ll.lat(), lng: ll.lng() }, pickup ? 'dropoff' : 'pickup');
    });
  } else map.on('click', (e) => place(e.latlng, pickup ? 'dropoff' : 'pickup'));
  let youMk = null;
  const showYou = (ll) => {
    window.WG_HERE = { lat: ll.lat, lng: ll.lng };
    if (GOOGLE) {
      if (youMk) youMk.setPosition(ll);
      else youMk = new google.maps.Marker({ map, position: ll, title: 'موقعك', zIndex: 999, clickable: false,
        icon: { path: google.maps.SymbolPath.CIRCLE, scale: 9, fillColor: '#2563eb', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 } });
    } else if (youMk) youMk.setLatLng([ll.lat, ll.lng]);
    else youMk = L.marker([ll.lat, ll.lng], { interactive: false, zIndexOffset: 900,
      icon: L.divIcon({ className: '', iconSize: [20, 20], iconAnchor: [10, 10], html: '<span class="wg-you"></span>' }) }).addTo(map);
  };
  $('locateMe').onclick = async () => {
    if (!navigator.geolocation) return WG.toast('المتصفح لا يدعم تحديد الموقع', 'اضغط على الخريطة لتحديد نقطة الانطلاق.', 'err');
    const btn = $('locateMe'); btn.disabled = true; btn.classList.add('is-busy');
    const done = () => { btn.disabled = false; btn.classList.remove('is-busy'); };
    navigator.geolocation.getCurrentPosition(async (p) => {
      done();
      const ll = { lat: p.coords.latitude, lng: p.coords.longitude };
      if (GOOGLE) { map.panTo(ll); map.setZoom(16); } else map.setView([ll.lat, ll.lng], 16);
      showYou(ll);
      if (inside(ll)) await place(ll, 'pickup');
      else WG.toast('موقعك خارج نطاق ' + WG.cityLabel(CITY), 'اتعلّم مكانك على الخريطة، اختر نقطة انطلاق داخل النطاق.', 'warn');
    }, (err) => {
      done();
      const denied = err && err.code === 1;
      WG.toast(denied ? 'إذن الموقع مرفوض' : 'تعذر تحديد موقعك', denied ? 'فعّل إذن الموقع للموقع من إعدادات المتصفح، أو اضغط على الخريطة.' : 'جرّب مرة تانية أو اضغط على الخريطة.', 'warn');
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 });
  };
  /* Saved places: one tap sets the destination. */
  const SAVED_URL = @json(route('places.saved'));
  const renderSaved = (list) => {
    const box = $('savedList'); box.innerHTML = '';
    list.forEach((p) => {
      const b = document.createElement('span'); b.className = 'wg-chip-btn';
      b.innerHTML = '<i class="fa-solid ' + WG.esc(p.icon) + '"></i> ' + WG.esc(p.label) + ' <i class="fa-solid fa-xmark rm" title="حذف"></i>';
      b.onclick = (ev) => {
        if (ev.target.classList.contains('rm')) { WG.api(SAVED_URL + '/' + p.id, { method: 'DELETE' }).then(loadSaved); return; }
        const ll = { lat: p.lat, lng: p.lng };
        if (GOOGLE) { map.panTo(ll); } else map.setView([ll.lat, ll.lng], 14);
        place(ll, 'dropoff').then(() => { $('dropoffLocation').value = p.label; });
      };
      box.appendChild(b);
    });
  };
  const loadSaved = () => WG.api(SAVED_URL).then((r) => renderSaved((r.data && r.data.places) || [])).catch(() => {});
  $('savePlaceBtn').onclick = async () => {
    if (!dropoff) return WG.toast('حدّد الوجهة الأول', 'اختار وجهة على الخريطة وبعدين احفظها.', 'warn');
    const label = ($('savedLabel').value.trim() || $('dropoffLocation').value.trim()).slice(0, 40);
    if (!label) return;
    $('savedLabel').value = '';
    const r = await WG.api(SAVED_URL, { method: 'POST', body: { label: label, address: $('dropoffLocation').value, lat: dropoff.lat, lng: dropoff.lng, icon: /بيت|منزل|home/i.test(label) ? 'fa-house' : /شغل|عمل|work/i.test(label) ? 'fa-briefcase' : 'fa-star' } });
    if (r.ok) { WG.toast('اتحفظ', label, 'ok'); loadSaved(); } else WG.toast('تعذر الحفظ', r.message || '', 'err');
  };
  loadSaved();
  if (WG.prefs.val('autoLocate', false) && !@json($prefillDest ?? null)) setTimeout(() => $('locateMe').click(), 600);
  // Destination handed over from the Discover cards ("go there"), kept through login.
  const PREFILL = @json($prefillDest ?? null);
  if (PREFILL) {
    const ll = { lat: PREFILL.lat, lng: PREFILL.lng };
    if (GOOGLE) { map.setCenter(ll); map.setZoom(Math.max(map.getZoom(), 12)); } else { map.setView([ll.lat, ll.lng], 12); }
    place(ll, 'dropoff').then(() => { if (PREFILL.name) $('dropoffLocation').value = PREFILL.name; });
  }
  $('resetMap').onclick = () => { seq++; pickup = dropoff = null; [pm, dm].forEach((m) => { if(m) GOOGLE ? m.setMap(null) : map.removeLayer(m); }); pm = dm = null; $('pickupLocation').value = ''; $('dropoffLocation').value = ''; clearQuote(); if (ZONE) { if(GOOGLE){map.setCenter({lat:ZONE.center[0],lng:ZONE.center[1]});map.setZoom(Math.min(ZONE.zoom+1,13));}else map.flyTo(ZONE.center,Math.min(ZONE.zoom+1,13));} };
  $('rideForm').addEventListener('submit', async (e) => {
    e.preventDefault(); if (!pickup || !dropoff) return;
    const btn = $('requestBtn'); btn.disabled = true; btn.innerHTML = '<span class="wg-spin"></span> جارٍ إرسال الطلب…';
    const r = await WG.api(@json(route('rides.store')), { method: 'POST', body: { city: CITY, pickup_point: $('pickupLocation').value, dropoff_point: $('dropoffLocation').value, pickup_lat: pickup.lat, pickup_lng: pickup.lng, dropoff_lat: dropoff.lat, dropoff_lng: dropoff.lng, payment_method: payMethod, ride_type: rideType, promo_code: promo || null } });
    if (r.ok) location.reload(); else { WG.toast('تعذر إرسال الطلب', r.message, 'err', 8000); btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-car-side"></i> اطلب رحلتك'; }
  });
@else
  const RIDE = @json($rideJs), START = @json($stage);
  const P = RIDE.pickup, D = RIDE.dropoff;
  if (GOOGLE) { const a=WG.googleMap.marker(map,{lat:P[0],lng:P[1]},'نقطة الانطلاق','#16a34a'); const b=WG.googleMap.marker(map,{lat:D[0],lng:D[1]},'الوجهة','#dc2626'); WG.googleMap.fit(map,[P,D],60); } else { L.marker(P, { icon: WG.map.pin('pickup', 'A') }).addTo(map).bindPopup('نقطة الانطلاق'); L.marker(D, { icon: WG.map.pin('dropoff', 'B') }).addTo(map).bindPopup('الوجهة'); map.fitBounds([P,D],{padding:[60,60]}); }
  const fleet = new (GOOGLE ? WG.googleMap.Fleet : WG.map.Fleet)(map, { duration: 5000, popup: (d) => '<strong>' + WG.esc(d.name) + '</strong><br>' + WG.esc(d.vehicle || '') });
  const order = ['searching', 'en_route', 'arrived', 'on_trip'], labels = { searching: 'جارٍ البحث عن كابتن', en_route: 'الكابتن في الطريق إليك', arrived: 'الكابتن وصل نقطة الالتقاط', on_trip: 'الرحلة جارية' };
  let stage = START, leg = null, lastLeg = null;

  const drawLeg = async (drv) => {
    const r = await WG.api(@json($legUrl));
    leg = WG.route.clear(map, leg);
    if (r.ok && r.data.ok && r.data.geometry) {
      leg = WG.route.draw(map, r.data.geometry, { color: r.data.leg === 'to_pickup' ? '#38bdf8' : '#f5b942' });
      $('etaText').textContent = (r.data.leg === 'to_pickup' ? 'الكابتن يصل خلال ≈ ' : 'الوصول للوجهة خلال ≈ ') + Math.round(r.data.duration_min) + ' دقيقة · ' + r.data.distance_km + ' كم';
      chip('');
    } else if (r.ok || r.status === 200) {
      chip('<i class="fa-solid fa-triangle-exclamation"></i> تعذر رسم مسار الطريق الآن'); $('etaText').textContent = 'تعذر حساب الوقت المتبقي';
    }
    lastLeg = { t: Date.now(), lat: drv?.lat, lng: drv?.lng };
  };

  $('intercityBtn')?.addEventListener('click', async () => {
    if (!pickup || !dropoff) return;
    const btn = $('intercityBtn');
    const quoteText = $('intercityText').textContent;
    const ok = await WG.confirm('رحلة بين المراكز: ' + quoteText + '\n\nالسعر تقديري على المسافة، والكابتن بيشوفها كرحلة سفر ويوافق عليها. تأكد الطلب؟', { okText: 'أكد رحلة السفر', danger: false });
    if (!ok) return;
    btn.disabled = true;
    const r = await WG.api(@json(route('rides.intercity')), { method: 'POST', body: {
      pickup_point: $('pickupLocation').value || 'نقطة الانطلاق',
      dropoff_point: $('dropoffLocation').value || 'الوجهة',
      pickup_lat: pickup.lat, pickup_lng: pickup.lng,
      dropoff_lat: dropoff.lat, dropoff_lng: dropoff.lng,
      payment_method: payMethod, confirmed: 'accepted',
    } });
    if (r.ok) { WG.toast('تم إرسال طلب رحلة بين المراكز', 'هنبلغك أول ما كابتن يقبل.', 'ok'); setTimeout(() => location.reload(), 1200); }
    else { btn.disabled = false; WG.toast('تعذر إرسال الطلب', r.message, 'err', 8000); }
  });

  const poller = WG.poll(async () => {
    const r = await WG.api(@json($trackUrl));
    if (!r.ok) { chip('<i class="fa-solid fa-triangle-exclamation"></i> انقطع الاتصال — نحاول مجدداً'); return; }
    const d = r.data;
    if (d.status === 'completed' || d.status === 'cancelled') { location.reload(); return; }
    if (d.stage !== stage) { // live stage change, no reload
      stage = d.stage; $('stagePill').dataset.s = stage; $('stagePill').textContent = d.stage_label;
      document.querySelectorAll('#stepper li').forEach((li) => { const i = order.indexOf(li.dataset.step), c = order.indexOf(stage); li.className = i < c ? 'done' : (i === c ? 'now' : ''); });
      if (!d.driver || stage === 'en_route') location.reload(); // driver box is server-rendered
    }
    if (d.driver && d.driver.lat != null) {
      fleet.upsert({ id: 'drv', name: d.driver.name, vehicle: d.driver.vehicle, lat: d.driver.lat, lng: d.driver.lng, heading: d.driver.heading, online: d.driver.live, busy: true });
      const moved = lastLeg && lastLeg.lat != null ? WG.geo.distanceM(lastLeg.lat, lastLeg.lng, d.driver.lat, d.driver.lng) : 9999;
      if (!lastLeg || moved > 150 || Date.now() - lastLeg.t > 60000) drawLeg(d.driver);
    } else if (!lastLeg) { lastLeg = { t: Date.now() }; drawLeg(null); }
  }, 5000);
  document.addEventListener('wg:notify', () => poller.run());

  /* Safety: share live GPS with the operations team during the trip, and the trip-share link. */
  if (navigator.geolocation) {
    let lastSent = 0, here = null;
    navigator.geolocation.watchPosition((p) => {
      here = { lat: p.coords.latitude, lng: p.coords.longitude };
      if (Date.now() - lastSent < 10000) return;
      lastSent = Date.now();
      WG.api(@json(route('passenger.location')), { method: 'POST', body: here });
    }, () => {}, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
    window.__wgHere = () => here;
  }
  $('shareTrip')?.addEventListener('click', async () => {
    const url = @json(route('share.view', $activeRide->share_token ?? 'none'));
    try { if (navigator.share) { await navigator.share({ title: 'WAYGO', text: 'تابع رحلتي مباشرة', url }); return; } await navigator.clipboard.writeText(url); WG.toast('تم نسخ رابط الرحلة', 'أرسله لمن تثق به ليتابع رحلتك مباشرة.', 'ok'); } catch (e) { WG.toast('رابط الرحلة', url, 'info', 12000); }
  });
@endif
});
</script>

@include('partials.discover')
@endsection
