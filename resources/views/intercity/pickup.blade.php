@extends('layouts.app')
@section('title', 'WAYGO | ' . __('مكان الركوب'))
@push('styles')
<style>
.wg-pick-map{height:320px;border-radius:16px;overflow:hidden;border:1px solid var(--line)}
@media (min-width: 992px){.wg-pick-map{height:420px}}
</style>
@endpush
@section('content')
{{-- After the deposit: where will he stand? At the station, or on a point of the line. --}}
<div class="wg-eyebrow">WAYGO / {{ __('مكان الركوب') }}</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ __('هتركب منين؟') }}</h1>
    <p class="wg-muted mb-0">
      {{ $trip->station?->name_ar }} ← {{ $trip->route?->toStation?->name_ar }} ·
      {{ __('مقعد') }} <b>{{ $booking->seat_no }}</b> · {{ __('كود الركوب') }} <b class="text-warning">{{ $booking->boarding_code }}</b>
    </p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.bookings') }}"><i class="fa-solid fa-ticket ms-1"></i> {{ __('تذاكري') }}</a>
</div>

@if(!$canChange)
  <div class="wg-card p-4">
    <div class="h6 mb-2">{{ __('العربية سابت الموقف') }}</div>
    <p class="wg-muted mb-0">{{ __('مكان الركوب اتقفل بعد التحرك. لو لسه في الطريق، تواصل مع الكابتن من التذكرة.') }}</p>
  </div>
@else
<div class="row g-3">
  <div class="col-lg-5">
    <form method="POST" action="{{ route('intercity.pickup.save', $booking) }}" class="wg-card p-3 mb-3">@csrf
      <input type="hidden" name="pickup_kind" value="station">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <b><i class="fa-solid fa-building-columns ms-1"></i> {{ __('من الموقف') }}</b>
          <div class="small wg-muted mt-1">{{ __('أروح الموقف بنفسي وأستنى العربية في مكانها.') }}</div>
        </div>
        @if($booking->pickup_kind === 'station')
          <span class="wg-pill flex-shrink-0">{{ __('مختار') }}</span>
        @endif
      </div>
      <button class="wg-btn-primary w-100 mt-3">{{ __('أركب من الموقف') }}</button>
    </form>

    <div class="wg-card p-3">
      <b><i class="fa-solid fa-location-dot ms-1"></i> {{ __('من نقطة على الطريق') }}</b>
      <div class="small wg-muted mt-1">{{ __('العربية هتعدي عليك في الطريق. دوس على الخريطة عند المكان اللي هتقف فيه.') }}</div>
      <div class="small wg-muted mt-1">{{ __('هتدفع نفس أجرة الموقف — مفيش زيادة على إنك تركب من الطريق.') }}</div>
      @if($booking->pickup_kind === 'route_point')
        <div class="small mt-2"><i class="fa-solid fa-check text-success ms-1"></i> {{ __('مكانك الحالي') }}: <b>{{ $booking->pickup_label }}</b></div>
      @endif
      <button type="button" class="wg-btn-soft w-100 mt-3" id="openMap"><i class="fa-solid fa-map-location-dot ms-1"></i> {{ __('افتح الخريطة واختار نقطة') }}</button>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="wg-card p-3" id="mapCard" hidden>
      <div class="d-flex justify-content-between align-items-center mb-2">
        <b>{{ __('خط السير — دوس على مكان وقوفك') }}</b>
        <span class="d-flex gap-1">
          <button type="button" class="wg-btn-ghost btn-sm" id="fitAll"><i class="fa-solid fa-maximize ms-1"></i> {{ __('الخط كله') }}</button>
          <button type="button" class="wg-btn-ghost btn-sm" id="myLoc"><i class="fa-solid fa-location-crosshairs ms-1"></i> {{ __('موقعي') }}</button>
        </span>
      </div>
      <div class="wg-pick-map" id="pickupMap"></div>
      <div class="small wg-muted mt-2" id="pickNote">{{ __('لسه مختارتش نقطة.') }}</div>
      <form method="POST" action="{{ route('intercity.pickup.save', $booking) }}" id="pointForm" class="mt-2">@csrf
        <input type="hidden" name="pickup_kind" value="route_point">
        <input type="hidden" name="pickup_lat" id="pLat">
        <input type="hidden" name="pickup_lng" id="pLng">
        <input type="hidden" name="pickup_sequence" id="pSeq" value="0">
        <input type="hidden" name="pickup_label" id="pLabel">
        <button class="wg-btn-primary w-100" id="savePoint" disabled>{{ __('احفظ مكان وقوفي') }}</button>
      </form>
      @error('pickup')<div class="wg-inline-err mt-2">{{ $message }}</div>@enderror
    </div>
  </div>
</div>
@endif
@endsection
@section('scripts')
@if($canChange)
<script>
(function () {
  var stops = @json($stops);
  var SHAPE = @json($shape);
  // The station he is boarding from: on a 190 km line the whole route in a phone box is a
  // hairline, so the map opens here and «الخط كله» zooms out to the line on demand.
  var HOME = @json($trip->station ? [$trip->station->lat, $trip->station->lng] : (count($stops) ? [$stops[0]['lat'], $stops[0]['lng']] : null));
  var openBtn = document.getElementById('openMap');
  var card = document.getElementById('mapCard');
  if (!openBtn || !card) return;

  var map = null, line = null, pin = null;
  var latIn = document.getElementById('pLat'), lngIn = document.getElementById('pLng');
  var seqIn = document.getElementById('pSeq'), labelIn = document.getElementById('pLabel');
  var note = document.getElementById('pickNote'), save = document.getElementById('savePoint');

  function nearestStop(lat, lng) {
    var best = null, bestKm = Infinity;
    stops.forEach(function (s, i) {
      var km = WG.geo.distanceM(lat, lng, s.lat, s.lng) / 1000;
      if (km < bestKm) { bestKm = km; best = { stop: s, index: i }; }
    });
    return best;
  }

  function place(lat, lng) {
    if (!pin) { pin = L.marker([lat, lng], { icon: WG.map.pin('pickup', 'أ') }).addTo(map); }
    else { pin.setLatLng([lat, lng]); }
    var near = nearestStop(lat, lng);
    var label = near ? ('على الطريق قريب من ' + near.stop.name) : 'نقطة على الطريق';
    latIn.value = lat; lngIn.value = lng; seqIn.value = near ? near.index : 0; labelIn.value = label;
    note.textContent = label + ' · ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
    save.disabled = false;
  }

  // Projects a tap onto the stored road: the nearest point on the nearest segment, in metres
  // over a local flat projection, which is exact enough at governorate scale.
  function snapToShape(lat, lng) {
    var best = null;
    var cos = Math.cos(lat * Math.PI / 180);
    var pts = SHAPE.coordinates.map(function (c) { return [c[0] * 111320 * cos, c[1] * 110540]; });
    var me = [lng * 111320 * cos, lat * 110540];
    for (var i = 0; i < pts.length - 1; i++) {
      var ax = pts[i][0], ay = pts[i][1], bx = pts[i + 1][0], by = pts[i + 1][1];
      var dx = bx - ax, dy = by - ay;
      var len2 = dx * dx + dy * dy;
      var t = len2 === 0 ? 0 : Math.max(0, Math.min(1, ((me[0] - ax) * dx + (me[1] - ay) * dy) / len2));
      var px = ax + t * dx, py = ay + t * dy;
      var d = Math.hypot(me[0] - px, me[1] - py);
      if (best === null || d < best.m) {
        best = { m: d, lat: py / 110540, lng: px / (111320 * cos) };
      }
    }
    return { lat: best.lat, lng: best.lng, km: best.m / 1000 };
  }

  function ensureMap() {
    if (map) return;
    card.hidden = false;
    // zonesFit off: this map's subject is his own boarding point, not the whole governorate.
    map = WG.map.create('pickupMap', { zoomControl: true, zonesFit: false, center: HOME || undefined, zoom: 12 });
    var pts = stops.map(function (s) { return [s.lat, s.lng]; });
    if (SHAPE && SHAPE.coordinates && SHAPE.coordinates.length > 1) {
      // The researched road this line actually travels, not a segment between its ends.
      line = WG.route.draw(map, SHAPE);
      var bounds = L.latLngBounds(SHAPE.coordinates.map(function (c) { return [c[1], c[0]]; }));
      // A long line (El-Kharga - El-Dakhla is 190 km) in a phone box is a hairline he cannot tap,
      // so a long line opens on his own station and «الخط كله» zooms out to the whole road.
      var longLine = (bounds.getNorth() - bounds.getSouth()) > 0.5 || (bounds.getEast() - bounds.getWest()) > 0.5;
      if (HOME && longLine) { map.setView(HOME, 12); } else { map.fitBounds(bounds, { padding: [24, 24] }); }
    } else {
      map.setView(pts.length ? pts[0] : [25.44, 30.55], pts.length ? 11 : 10);
      if (pts.length > 1) {
        // Nobody has shaped this line yet: say so rather than draw a road that does not exist.
        document.getElementById('pickNote').textContent = 'مسار الخط ده لسه مرسومش على الخريطة، بس دوس في أي مكان على الطريق اللي بين الموقفين.';
      }
    }
    stops.forEach(function (s) {
      // bubblingMouseEvents: the stop keeps its name popup, and the tap still reaches the map so
      // a rider standing at the stop can pick his point there too.
      L.circleMarker([s.lat, s.lng], { radius: 5, color: '#c9a227', fillColor: '#c9a227', fillOpacity: 1, weight: 2, bubblingMouseEvents: true })
        .addTo(map).bindPopup(s.name);
    });
    map.on('click', function (e) {
      // A seat costs the same wherever he boards, and the car only stops on its own road, so a
      // tap lands on the line: it is projected onto the nearest segment. A tap far off the road
      // is refused instead of being dragged to a place he did not choose.
      if (SHAPE && SHAPE.coordinates && SHAPE.coordinates.length > 1) {
        var snap = snapToShape(e.latlng.lat, e.latlng.lng);
        if (snap.km > 3) {
          note.textContent = 'النقطة دي بعيدة عن خط سير العربية. دوس على الطريق نفسه.';
          return;
        }
        place(snap.lat, snap.lng);
        return;
      }
      place(e.latlng.lat, e.latlng.lng);
    });
    setTimeout(function () { map.invalidateSize(); }, 200);
  }

  openBtn.addEventListener('click', function () { ensureMap(); card.scrollIntoView({ behavior: 'smooth', block: 'center' }); });

  document.getElementById('fitAll').addEventListener('click', function () {
    ensureMap();
    if (SHAPE && SHAPE.coordinates && SHAPE.coordinates.length > 1) {
      map.fitBounds(SHAPE.coordinates.map(function (c) { return [c[1], c[0]]; }), { padding: [24, 24] });
    }
  });

  document.getElementById('myLoc').addEventListener('click', function () {
    ensureMap();
    if (!navigator.geolocation) { note.textContent = 'المتصفح مش بيدعم تحديد الموقع.'; return; }
    note.textContent = 'بنجيب موقعك...';
    navigator.geolocation.getCurrentPosition(function (pos) {
      place(pos.coords.latitude, pos.coords.longitude);
      map.setView([pos.coords.latitude, pos.coords.longitude], 13);
    }, function () { note.textContent = 'مفيش إذن موقع — دوس على الخريطة عند مكان وقوفك.'; }, { timeout: 8000 });
  });
})();
</script>
@endif
@endsection
