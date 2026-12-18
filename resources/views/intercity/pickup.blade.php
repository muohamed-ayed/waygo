{{-- Choose the pickup point on the line. --}}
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
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('مكان الركوب') }}</bdi></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ __('هتركب منين؟') }}</h1>
    <p class="wg-muted mb-0">
      {{ __('من') }} {{ $trip->station?->name_ar }} {{ __('إلى') }} {{ $trip->route?->toStation?->name_ar }} ·
      {{ __('مقعد') }} <b>{{ \App\Support\Digits::ar((string) $booking->seat_no) }}</b> · {{ __('كود الركوب') }} <b class="text-warning">{{ $booking->boarding_code }}</b>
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
          <button type="button" class="wg-btn-ghost btn-sm" id="fitAll" style="white-space:nowrap"><i class="fa-solid fa-maximize ms-1"></i> {{ __('الخط كله') }}</button>
          <button type="button" class="wg-btn-ghost btn-sm" id="myLoc" style="white-space:nowrap"><i class="fa-solid fa-location-crosshairs ms-1"></i> {{ __('موقعي') }}</button>
        </span>
      </div>
      <div class="mb-2">
        <label class="form-label" for="pickSearch"><i class="fa-solid fa-magnifying-glass ms-1"></i> {{ __('ابحث باسم المكان') }}</label>
        <input id="pickSearch" class="form-control" placeholder="{{ __('قهوة، صيدلية، موقف، أي مكان على الطريق') }}" autocomplete="off" spellcheck="false">
      </div>
      <div class="wg-pick-map" id="pickupMap" data-map="google"></div>
      <div class="small wg-muted mt-1" style="font-size:11px" id="pickCredit">© OpenStreetMap</div>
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
  // A straight segment between the two stations is a guess at the road, and the map says so.
  var APPROX = !!(SHAPE && SHAPE.source === 'approx');
  // The station he is boarding from: on a 190 km line the whole route in a phone box is a
// hairline, so the map opens here and "the whole line" zooms out to the line on demand.
  var HOME = @json($trip->station && $trip->station->lat ? [$trip->station->lat, $trip->station->lng] : (count($stops) ? [$stops[0]['lat'], $stops[0]['lng']] : null));
  var openBtn = document.getElementById('openMap');
  var card = document.getElementById('mapCard');
  if (!openBtn || !card) return;

  var map = null, line = null, pin = null;
  var latIn = document.getElementById('pLat'), lngIn = document.getElementById('pLng');
  var seqIn = document.getElementById('pSeq'), labelIn = document.getElementById('pLabel');
  var note = document.getElementById('pickNote'), save = document.getElementById('savePoint');

  /* Searching by name is the way most riders actually know a place: type it, tap the result,
     and the same marker and label the map tap produces is dropped where the place is. It is wired
     once the map exists, so it never touches the page before the map bundle has loaded. */
  var searchIn = document.getElementById('pickSearch');
  var searchWired = false;
  function wireSearch() {
    if (searchWired || !searchIn || !WG.placePicker) return;
    searchWired = true;
    WG.placePicker(searchIn, {
      nearby: true,
      bias: function () { return HOME ? { lat: HOME[0], lng: HOME[1] } : null; },
      onPick: function (p) {
        ensureMap();
        var q = onRoad(p.lat, p.lng);
        if (!q) return;
        map.setView([q.lat, q.lng], 15);
        place(q.lat, q.lng);
        if (p.name) { labelIn.value = p.name; note.textContent = p.name; }
      }
    });
  }

  function nearestStop(lat, lng) {
    var best = null, bestKm = Infinity;
    stops.forEach(function (s, i) {
      var km = WG.geo.distanceM(lat, lng, s.lat, s.lng) / 1000;
      if (km < bestKm) { bestKm = km; best = { stop: s, index: i }; }
    });
    return best;
  }

  function place(lat, lng) {
    if (!pin) {
      pin = L.marker([lat, lng], {
        icon: L.divIcon({
          className: 'wg-pin-icon',
          iconSize: [30, 40],
          iconAnchor: [15, 39],
          popupAnchor: [0, -36],
          html: '<svg viewBox="0 0 30 40" width="30" height="40" aria-hidden="true">'
            + '<path d="M15 1C7.8 1 2 6.8 2 14c0 9.6 13 25 13 25s13-15.4 13-25c0-7.2-5.8-13-13-13z" fill="#f0873a" stroke="#ffffff" stroke-width="2"/>'
            + '<circle cx="15" cy="14" r="5" fill="#0a0a0b"/></svg>'
        })
      }).addTo(map);
    } else { pin.setLatLng([lat, lng]); }
    var near = nearestStop(lat, lng);
    var nearKm = near ? WG.geo.distanceM(lat, lng, near.stop.lat, near.stop.lng) / 1000 : Infinity;
    var between = stops.length > 1 && near ? stops.slice().sort(function (a, b) { return WG.geo.distanceM(lat, lng, a.lat, a.lng) - WG.geo.distanceM(lat, lng, b.lat, b.lng); }).slice(0, 2).map(function (x) { return x.name; }) : [];
    var label = near && nearKm <= 3 ? ('على الطريق قريب من ' + near.stop.name)
      : (between.length === 2 ? ('على الطريق بين ' + between[0] + ' و' + between[1]) : 'نقطة على الطريق');
    latIn.value = lat; lngIn.value = lng; seqIn.value = near ? near.index : 0; labelIn.value = label;
    note.textContent = label;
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

  // Every way a point can arrive — a tap, the phone's own GPS, a search result — goes through
  // the same rule: it lands on the road the car drives, and a point off the road is refused.
  function onRoad(lat, lng) {
    if (!(SHAPE && SHAPE.coordinates && SHAPE.coordinates.length > 1) || APPROX) return { lat: lat, lng: lng };
    var snap = snapToShape(lat, lng);
    if (snap.km > 3) {
      note.textContent = 'النقطة دي بعيدة عن خط سير العربية. دوس على الطريق نفسه.';
      return null;
    }
    return { lat: snap.lat, lng: snap.lng };
  }

  function ensureMap() {
    if (map) return;
    card.hidden = false;
    // zonesFit off: this map's subject is his own boarding point, not the whole governorate.
    map = WG.map.create('pickupMap', { zoomControl: true, zonesFit: false, center: HOME || undefined, zoom: 12 });
    wireSearch();
    // The credit sits on its own line under the frame, never over the road, and it names the
    // basemap that is actually drawing: Google's tiles on top, the app's own map underneath.
    if (map.attributionControl) { map.attributionControl.remove(); }
    var credit = document.getElementById('pickCredit');
    var paintCredit = function () { if (credit) { credit.textContent = WG.map.providerOf(map) === 'google' ? 'صور: Google' : '© OpenStreetMap'; } };
    paintCredit();
    document.addEventListener('wg-map-provider', paintCredit);
    if (map.zoomControl) { map.zoomControl.setPosition('topright'); }
    var pts = stops.map(function (s) { return [s.lat, s.lng]; });
    if (SHAPE && SHAPE.coordinates && SHAPE.coordinates.length > 1) {
      // The researched road this line actually travels, not a segment between its ends.
      line = WG.route.draw(map, SHAPE);
      var bounds = L.latLngBounds(SHAPE.coordinates.map(function (c) { return [c[1], c[0]]; }));
      // A long line (El-Kharga - El-Dakhla is 190 km) in a phone box is a hairline he cannot tap,
// so a long line opens on his own station and "the whole line" zooms out to the whole road.
      var longLine = (bounds.getNorth() - bounds.getSouth()) > 0.5 || (bounds.getEast() - bounds.getWest()) > 0.5;
      map.fitBounds(bounds, { padding: [64, 52] });
      if (APPROX) {
        note.textContent = 'الخط ده مرسوم تقريبًا بين الموقفين، مش على مسار الطريق الفعلي. دوس على أقرب نقطة لمكان وقوفك.';
      }
      if (window.ResizeObserver) { new ResizeObserver(function () { map.invalidateSize(); map.fitBounds(bounds, { padding: [64, 52] }); }).observe(document.getElementById('pickupMap')); }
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
      if (s.short) {
        L.marker([s.lat, s.lng], { interactive: false, icon: L.divIcon({ className: '', iconSize: [0, 0], html: '<span style="position:absolute;transform:translate(-50%,-170%);white-space:nowrap;background:rgba(15,20,24,.88);color:#f4ead0;border:1px solid rgba(255,255,255,.6);border-radius:10px;padding:2px 8px;font-size:11px;font-weight:700">' + s.short + '</span>' }) }).addTo(map);
      }
    });
    map.on('click', function (e) {
      // A seat costs the same wherever he boards, and the car only stops on its own road, so a
      // tap lands on the line: it is projected onto the nearest segment. A tap far off the road
      // is refused instead of being dragged to a place he did not choose.
      var p = onRoad(e.latlng.lat, e.latlng.lng);
      if (!p) return;
      place(p.lat, p.lng);
    });
    setTimeout(function () { map.invalidateSize(); }, 200);
  }

  openBtn.addEventListener('click', function () { ensureMap(); card.scrollIntoView({ behavior: 'smooth', block: 'center' }); });

  document.getElementById('fitAll').addEventListener('click', function () {
    ensureMap();
    if (SHAPE && SHAPE.coordinates && SHAPE.coordinates.length > 1) {
      map.fitBounds(SHAPE.coordinates.map(function (c) { return [c[1], c[0]]; }), { padding: [64, 52] });
    }
  });

  document.getElementById('myLoc').addEventListener('click', function () {
    ensureMap();
    if (!navigator.geolocation) { note.textContent = 'المتصفح مش بيدعم تحديد الموقع.'; return; }
    note.textContent = 'بنجيب موقعك...';
    navigator.geolocation.getCurrentPosition(function (pos) {
      var q = onRoad(pos.coords.latitude, pos.coords.longitude);
      if (!q) { map.setView([pos.coords.latitude, pos.coords.longitude], 13); return; }
      place(q.lat, q.lng);
      map.setView([q.lat, q.lng], 14);
    }, function () { note.textContent = 'مفيش إذن موقع — دوس على الخريطة عند مكان وقوفك.'; }, { timeout: 8000 });
  });
})();
</script>
@endif
@endsection
