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
    ] : null;
    $rideJs = $activeRide ? [
        'id' => $activeRide->id,
        'pickup' => [floatval($activeRide->pickup_lat), floatval($activeRide->pickup_lng)],
        'dropoff' => [floatval($activeRide->dropoff_lat), floatval($activeRide->dropoff_lng)],
    ] : null;
    $legUrl = $activeRide ? route('rides.leg', $activeRide) : null;
    $trackUrl = $activeRide ? route('rides.tracking', $activeRide) : null;
@endphp

@section('content')
<div class="wg-page-head">
  <div><h1 class="wg-title">{{ $activeRide ? 'رحلتك الآن' : 'إلى أين تريد الذهاب؟' }}</h1>
    <p class="wg-sub mb-0">أهلاً {{ $me->name }} · {{ \App\Support\Cities::label($me->city) }} · الدفع كاش للكابتن</p></div>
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
          <div class="fw-bold">{{ $activeRide->driver->name }}</div><div class="wg-muted">{{ $activeRide->driver->vehicle_details ?: 'بيانات المركبة قيد التحديث' }}</div>
          @if($activeRide->driver->phone)<a class="wg-btn-soft mt-2" href="tel:{{ $activeRide->driver->phone }}"><i class="fa-solid fa-phone"></i> اتصل بالكابتن</a>@endif
        @else
          <span class="wg-muted"><span class="wg-spin"></span> نبحث عن أقرب كابتن متصل في {{ \App\Support\Cities::label($me->city) }}…</span>
        @endif
      </div>
      <div class="d-flex justify-content-between small mb-3"><span class="wg-muted" id="etaText">—</span><b>{{ number_format($activeRide->fare_egp, 2) }} ج.م كاش</b></div>
      @if($activeRide->status === 'pending')
      <form action="{{ route('rides.status', $activeRide) }}" method="POST" onsubmit="return confirm('إلغاء طلب الرحلة؟')">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="wg-btn-danger w-100">إلغاء الطلب</button></form>
      @endif
    </section>
    @else
    <section class="wg-card p-4">
      <h2 class="wg-title h5 mb-3">تفاصيل الرحلة</h2>
      <form id="rideForm" class="d-grid gap-3">
        <div><label class="form-label"><i class="fa-solid fa-circle text-success ms-1" style="font-size:.6rem"></i> نقطة الانطلاق</label><input id="pickupLocation" class="form-control" placeholder="اضغط على الخريطة أو استخدم موقعي" readonly></div>
        <div><label class="form-label"><i class="fa-solid fa-square text-danger ms-1" style="font-size:.6rem"></i> الوجهة</label><input id="dropoffLocation" class="form-control" placeholder="اضغط على الخريطة لتحديد الوجهة" readonly></div>
        <div class="d-flex gap-2"><button type="button" class="wg-btn-soft flex-fill" id="locateMe"><i class="fa-solid fa-location-crosshairs"></i> موقعي الحالي</button><button type="button" class="wg-btn-soft flex-fill" id="resetMap"><i class="fa-solid fa-rotate-right"></i> إعادة تحديد</button></div>
        <div class="wg-inset p-3" id="quoteBox">
          <div class="d-flex justify-content-between small wg-muted fw-bold"><span>المسافة</span><span id="distanceText">—</span></div>
          <div class="d-flex justify-content-between small wg-muted fw-bold"><span>الوقت التقريبي</span><span id="durationText">—</span></div>
          <div class="d-flex justify-content-between align-items-end mt-2"><div><div class="small wg-muted">الأجرة · كاش</div><div class="h2 fw-black mb-0" id="fareText">— <small class="fs-6">ج.م</small></div></div><span class="wg-pill d-none" id="quoteBadge"></span></div>
          <div class="small wg-muted mt-2" id="quoteNote">حدّد نقطتين على الخريطة لتظهر الأجرة.</div>
        </div>
        <button class="wg-btn-primary" type="submit" id="requestBtn" disabled><i class="fa-solid fa-car-side"></i> اطلب رحلتك</button>
        <div class="small wg-muted text-center">بإرسال الطلب أنت توافق على <a href="{{ route('terms') }}">شروط الاستخدام</a>.</div>
      </form>
    </section>
    @endif
  </div>

  <div class="col-xl-8">
    <section class="wg-card wg-map-card h-100">
      <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom:1px solid var(--line)"><h2 class="wg-title h5">{{ $activeRide ? 'تتبّع الكابتن' : 'اختر نقاط رحلتك' }}</h2><span class="wg-sub"><i class="fa-solid fa-satellite"></i> قمر صناعي</span></div>
      <div style="position:relative"><div id="passengerMap" class="wg-map" style="height:600px"></div><div class="wg-map-overlay" style="top:12px;inset-inline-start:12px"><span class="wg-map-chip d-none" id="mapChip"></span></div></div>
      <details class="p-3" style="border-top:1px solid var(--line)"><summary class="small fw-bold" style="cursor:pointer">عرض خريطة مدينة الخارجة على Google Maps</summary><iframe title="خريطة مدينة الخارجة" src="https://www.google.com/maps?q=Kharga,Egypt&output=embed" width="100%" height="260" style="border:0;border-radius:12px;margin-top:12px" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></details>
    </section>
  </div>
</div>

<div class="wg-card p-4 mt-4">
  <div class="wg-section-head"><h2 class="wg-title h5">سجل رحلاتك</h2><span class="wg-pill" data-s="offline">{{ $rides->total() }} رحلة</span></div>
  <div class="wg-table-wrap"><div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>المسار</th><th>المسافة</th><th>الأجرة</th><th>الحالة</th><th>التقييم</th></tr></thead>
      <tbody>
        @forelse($rides as $ride)
        <tr>
          <td><div class="fw-bold">{{ $ride->pickup_point }}</div><small class="wg-muted">إلى {{ $ride->dropoff_point }}</small></td>
          <td>{{ $ride->distance_km }} كم</td>
          <td class="fw-bold">{{ number_format($ride->fare_egp, 2) }} ج.م</td>
          <td><span class="wg-pill" data-s="{{ $ride->stage }}">{{ $ride->status_label }}</span></td>
          <td>
            @if($ride->status === 'completed' && !$ride->driver_rating)
              <form action="{{ route('rides.rating', $ride) }}" method="POST" class="d-flex align-items-center gap-2">@csrf
                <span class="wg-stars">@foreach([5,4,3,2,1] as $n)<input type="radio" name="rating" id="r{{ $ride->id }}-{{ $n }}" value="{{ $n }}" required><label for="r{{ $ride->id }}-{{ $n }}" title="{{ $n }}">★</label>@endforeach</span>
                <button class="wg-btn-soft" style="padding:3px 10px">إرسال</button></form>
            @elseif($ride->driver_rating)<span class="text-warning">{{ $ride->driver_rating }} ★</span>
            @else <span class="wg-muted">—</span> @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="5"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-map-location-dot"></i></div><b>لا توجد رحلات بعد</b>أول مشوار يبدأ من الخريطة.</div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div></div>
  <div class="mt-3">{{ $rides->links() }}</div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
  const GOOGLE = await WG.googleMap.ready();
  const $ = (id) => document.getElementById(id);
  const ZONE = @json($zoneJs);
  const CITY = @json($me->city);
  const map = GOOGLE ? WG.googleMap.create('passengerMap', { center: ZONE ? ZONE.center : [25.44, 30.55], zoom: ZONE ? Math.min(ZONE.zoom + 1, 13) : 12 }) : WG.map.create('passengerMap', { center: ZONE ? ZONE.center : [25.44, 30.55], zoom: ZONE ? Math.min(ZONE.zoom + 1, 13) : 12 });
  if (ZONE) { if (GOOGLE) WG.googleMap.polygon(map, [{lat:ZONE.bounds[0][0],lng:ZONE.bounds[0][1]},{lat:ZONE.bounds[0][0],lng:ZONE.bounds[1][1]},{lat:ZONE.bounds[1][0],lng:ZONE.bounds[1][1]},{lat:ZONE.bounds[1][0],lng:ZONE.bounds[0][1]}], { color:'#4f8cff', fillOpacity:0 }); else L.rectangle(ZONE.bounds, { color: '#4f8cff', weight: 1.5, fill: false, dashArray: '6 6', interactive: false }).addTo(map); }
  const chip = (msg) => { const c = $('mapChip'); c.classList.toggle('d-none', !msg); c.innerHTML = msg || ''; };
  const inside = (ll) => !ZONE || (ll.lat >= ZONE.bounds[0][0] && ll.lat <= ZONE.bounds[1][0] && ll.lng >= ZONE.bounds[0][1] && ll.lng <= ZONE.bounds[1][1]);

@if(!$activeRide)
  let pickup = null, dropoff = null, pm = null, dm = null, line = null, seq = 0;
  const reverse = (lat, lng) => fetch('https://nominatim.openstreetmap.org/reverse?format=json&accept-language=ar&lat=' + lat + '&lon=' + lng)
    .then((r) => r.json()).then((d) => (d.display_name || '').split(',').slice(0, 3).join('،') || (lat.toFixed(5) + ', ' + lng.toFixed(5)))
    .catch(() => lat.toFixed(5) + ', ' + lng.toFixed(5));
  const clearQuote = (note) => {
    $('distanceText').textContent = '—'; $('durationText').textContent = '—'; $('fareText').innerHTML = '— <small class="fs-6">ج.م</small>';
    $('quoteBadge').classList.add('d-none'); $('quoteNote').textContent = note || 'حدّد نقطتين على الخريطة لتظهر الأجرة.'; $('requestBtn').disabled = true; line = WG.route.clear(map, line);
  };
  const quote = async () => {
    if (!pickup || !dropoff) return;
    const my = ++seq; clearQuote('جارٍ حساب المسار والأجرة…');
    const r = await WG.route.estimate(pickup, dropoff);
    if (my !== seq) return; // a newer selection won
    if (!r.ok) return clearQuote(r.message || 'تعذر حساب الأجرة الآن.');
    const d = r.data;
    $('distanceText').textContent = d.distance_km + ' كم';
    $('durationText').textContent = d.duration_min ? '≈ ' + Math.round(d.duration_min) + ' دقيقة' : '—';
    $('fareText').innerHTML = WG.fmt.egp(d.fare_egp) + ' <small class="fs-6">ج.م</small>';
    const b = $('quoteBadge'); b.classList.remove('d-none'); b.dataset.s = d.ok ? 'completed' : 'pending'; b.textContent = d.ok ? 'مسار طريق فعلي' : 'تقدير تقريبي';
    $('quoteNote').textContent = d.ok ? 'الأجرة محسوبة على مسافة الطريق الفعلية.' : 'تعذر حساب مسار الطريق؛ الأجرة مبنية على مسافة تقريبية ولن يُرسم مسار.';
    line = WG.route.clear(map, line);
    if (d.ok && d.geometry) { line = WG.route.draw(map, d.geometry); if (GOOGLE) { const b=new google.maps.LatLngBounds(); d.geometry.coordinates.forEach(([lng,lat])=>b.extend({lat,lng})); map.fitBounds(b, 60); } else map.fitBounds(line.getBounds().pad(0.25)); }
    $('requestBtn').disabled = false;
  };
  const place = async (ll, type) => {
    if (!inside(ll)) return WG.toast('خارج نطاق الخدمة', 'اختر نقطة داخل ' + WG.cityLabel(CITY) + '.', 'warn');
    const p = { lat: ll.lat, lng: ll.lng };
    const mk = (kind, t) => GOOGLE ? WG.googleMap.marker(map, {lat:ll.lat,lng:ll.lng}, t === 'A' ? 'نقطة الانطلاق' : 'الوجهة', kind === 'pickup' ? '#16a34a' : '#dc2626', true) : L.marker(ll, { icon: WG.map.pin(kind, t), draggable: true }).addTo(map);
    if (type === 'pickup') {
      pickup = p; if (pm) { GOOGLE ? pm.setPosition(p) : pm.setLatLng(ll); } else { pm = mk('pickup', 'A'); if (GOOGLE) pm.addListener('dragend', () => { const q=pm.getPosition(); place({lat:q.lat(),lng:q.lng()}, 'pickup'); }); else pm.on('dragend', () => place(pm.getLatLng(), 'pickup')); }
      $('pickupLocation').value = 'جارٍ تحديد العنوان…'; $('pickupLocation').value = await reverse(p.lat, p.lng);
    } else {
      dropoff = p; if (dm) { GOOGLE ? dm.setPosition(p) : dm.setLatLng(ll); } else { dm = mk('dropoff', 'B'); if (GOOGLE) dm.addListener('dragend', () => { const q=dm.getPosition(); place({lat:q.lat(),lng:q.lng()}, 'dropoff'); }); else dm.on('dragend', () => place(dm.getLatLng(), 'dropoff')); }
      $('dropoffLocation').value = 'جارٍ تحديد العنوان…'; $('dropoffLocation').value = await reverse(p.lat, p.lng);
    }
    quote();
  };
  if (GOOGLE) map.addListener('click', (e) => place({lat:e.latLng.lat(),lng:e.latLng.lng()}, pickup ? 'dropoff' : 'pickup')); else map.on('click', (e) => place(e.latlng, pickup ? 'dropoff' : 'pickup'));
  $('locateMe').onclick = () => {
    if (!navigator.geolocation) return WG.toast('المتصفح لا يدعم تحديد الموقع', '', 'err');
    navigator.geolocation.getCurrentPosition((p) => { const ll = {lat:p.coords.latitude,lng:p.coords.longitude}; if (GOOGLE) {map.setCenter(ll);map.setZoom(16);} else map.setView(L.latLng(ll.lat,ll.lng),16); place(ll, 'pickup'); },
      () => WG.toast('تعذر تحديد موقعك', 'اسمح للموقع من المتصفح أو اضغط على الخريطة.', 'warn'), { enableHighAccuracy: true, timeout: 15000 });
  };
  $('resetMap').onclick = () => { seq++; pickup = dropoff = null; [pm, dm].forEach((m) => { if(m) GOOGLE ? m.setMap(null) : map.removeLayer(m); }); pm = dm = null; $('pickupLocation').value = ''; $('dropoffLocation').value = ''; clearQuote(); if (ZONE) { if(GOOGLE){map.setCenter({lat:ZONE.center[0],lng:ZONE.center[1]});map.setZoom(Math.min(ZONE.zoom+1,13));}else map.flyTo(ZONE.center,Math.min(ZONE.zoom+1,13));} };
  $('rideForm').addEventListener('submit', async (e) => {
    e.preventDefault(); if (!pickup || !dropoff) return;
    const btn = $('requestBtn'); btn.disabled = true; btn.innerHTML = '<span class="wg-spin"></span> جارٍ إرسال الطلب…';
    const r = await WG.api(@json(route('rides.store')), { method: 'POST', body: { city: CITY, pickup_point: $('pickupLocation').value, dropoff_point: $('dropoffLocation').value, pickup_lat: pickup.lat, pickup_lng: pickup.lng, dropoff_lat: dropoff.lat, dropoff_lng: dropoff.lng, payment_method: 'cash' } });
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
@endif
});
</script>
@endsection
