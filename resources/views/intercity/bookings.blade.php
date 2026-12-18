{{-- The rider's intercity tickets. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('تذاكري'))
@section('content')
<div class="ds-screen">
{{-- Rider tickets: seat, boarding code, live status and the alert the app shows while waiting. --}}
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('تذاكري') }}</bdi></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ __('تذاكر الميكروباص') }}</h1>
    <p class="wg-muted mb-0">{{ __('كود الركوب بيتم إدخاله من الكابتن وقت الركوب. الوقت المتوقع بيتحدث لوحده.') }}</p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.index') }}"><i class="fa-solid fa-plus ms-1"></i>{{ __('حجز جديد') }}</a>
</div>

@php $wgLiveMaps = []; @endphp
@forelse($bookings as $booking)
  @php
    $trip = $booking->trip;
    $live = in_array($booking->status, ['held', 'confirmed', 'boarded'], true) && $trip && ! in_array($trip->status, ['cancelled', 'arrived'], true);
  @endphp
  <div class="wg-card p-3 p-md-4 mb-3" data-booking="{{ $booking->id }}" data-live="{{ $live ? 1 : 0 }}">
    <div class="d-flex flex-wrap justify-content-between gap-3">
      <div>
        {{-- One sentence, one weight, the same row the board and the seat page draw. --}}
        <div class="h6 mb-1 ds-oneline">{{ __('من') }} {{ $trip?->station?->shortLabel() }} {{ __('إلى') }} {{ $trip?->route?->toStation?->shortLabel() }}</div>
        <div class="small wg-muted">
          {{ \App\Support\Dates::dateTime($trip?->departs_at) }} ·
          {{ $trip?->vehicle_type === 'turbo' ? __('تيربو') : __('عادي') }} ·
          {{ app()->getLocale() === 'en' ? 'Seat' : __('مقعد') }} <b>{{ $booking->seat_no === null ? '—' : \App\Support\Digits::ar((string) $booking->seat_no) }}</b>
        </div>
        {{-- The boarding code is the ticket: it appears once the deposit is paid, never before. --}}
        @if(in_array($booking->status, ['confirmed', 'boarded'], true))
          <div class="mt-2">{{ __('كود الركوب:') }}<b class="text-warning" style="letter-spacing:.18em;font-size:1.15rem">{{ $booking->boarding_code }}</b></div>
        @elseif($booking->status === 'held')
          <div class="mt-2 small wg-muted">
            <i class="fa-solid fa-lock ms-1"></i>{{ __('كود الركوب بيظهر بعد دفع العربون.') }}
            <a href="{{ route('intercity.deposit', $booking) }}">{{ __('ادفع العربون') }}</a>
          </div>
        @endif
        @if($live && in_array($booking->status, ['confirmed', 'boarded'], true))
          {{-- The driver photographs this from his own phone and the seat is marked boarded: the
               code the rider reads out loud is the same one, printed under the square. --}}
          <div class="wg-qr" data-qr="{{ 'WAYGO|' . ($trip?->id ?? 0) . '|' . $booking->id . '|' . $booking->boarding_code }}" data-qr-size="124">
            <div class="wg-qr-box" data-qr-target></div>
            <div class="wg-qr-hint">{{ __('ورّي المربع ده للكابتن يصوّره، ويتسجل إنك ركبت.') }}</div>
          </div>
        @endif
        @if(in_array($booking->status, ['confirmed', 'boarded'], true) && in_array($trip?->status, ['scheduled', 'boarding'], true))
          <div class="small mt-2">
            <i class="fa-solid fa-location-dot ms-1"></i>
            {{ $booking->pickup_kind === 'route_point' ? __('بتستنى على الطريق') . ': ' . $booking->pickup_label : __('بتستنى في الموقف') }}
            · <a href="{{ route('intercity.pickup', $booking) }}">{{ $booking->pickup_kind === 'route_point' ? __('غيّر مكان وقوفك') : __('اختار نقطة على الطريق') }}</a>
          </div>
        @endif
        @if($trip?->captain)
          <div class="small wg-muted mt-1">
            {{ __('العربية:') }} {{ $trip->captain->vehicle_details ?: ($trip->vehicle_type === 'turbo' ? __('تيربو') : __('ميكروباص')) }}
            @if($trip->captain->vehicle_plate) · {{ __('لوحة') }} <b>{{ $trip->captain->vehicle_plate }}</b>@endif
            · {{ __('الكابتن') }} {{ $trip->captain->name }}
          </div>
        @endif
      </div>
      <div class="text-end">
        <span class="wg-pill">
          {{ ['held' => 'بانتظار الدفع', 'confirmed' => 'مؤكد', 'boarded' => 'ركبت', 'cancelled' => 'ملغي', 'expired' => 'منتهي'][$booking->status] ?? $booking->status }}
        </span>
        @php $wgTotal = (float) $booking->seat_price_egp + (float) $booking->fee_egp - (float) $booking->discount_egp; @endphp
        <div class="mt-2"><b>{{ __('الإجمالي') }} {{ number_format($wgTotal, 2) }} {{ __('ج.م') }}</b></div>
        <div class="small wg-muted">
          {{ number_format((float) $booking->seat_price_egp, 2) }} + {{ number_format((float) $booking->fee_egp, 2) }} {{ __('ج.م') }}@if((float) $booking->discount_egp > 0) − {{ number_format((float) $booking->discount_egp, 2) }} {{ __('خصم') }}@endif
          @if($trip && (float) $booking->seat_price_egp !== (float) $trip->seat_price_egp)
            <span class="wg-pill ms-1">{{ __('سعر متفق عليه') }}</span>
          @endif
        </div>
        @if((float) $booking->paid_egp > 0)
          <div class="small wg-muted">{{ __('دفعت') }} {{ number_format((float) $booking->paid_egp, 2) }} {{ __('ج.م') }}</div>
          {{-- The receipt of the deposit, one tap away, on every paid ticket. --}}
          <div class="small mt-1"><a href="{{ route('intercity.deposit', $booking) }}"><i class="fa-solid fa-file-circle-check ms-1"></i>{{ __('الإيصال') }}</a></div>
        @elseif(in_array($booking->status, ['confirmed', 'held'], true))
          <div class="small wg-muted">{{ __('العربون') }} {{ number_format((float) $booking->deposit_egp, 2) }} {{ __('ج.م') }} {{ __('كاش') }} {{ __('عند الركوب') }}</div>
        @endif
        @if((float) $booking->refunded_egp > 0)
          <div class="small wg-muted">{{ __('اترد') }} {{ number_format((float) $booking->refunded_egp, 2) }} {{ __('ج.م') }}</div>
        @elseif(in_array($booking->status, ['confirmed', 'boarded'], true) && $trip?->status !== 'cancelled')
          @php
            $wgCovered = max((float) $booking->paid_egp, (float) $booking->deposit_egp);
            $wgDue = (float) $booking->seat_price_egp + (float) $booking->fee_egp - (float) $booking->discount_egp - $wgCovered;
          @endphp
          @if($wgDue > 0.005)
            <div class="small wg-muted">{{ __('الباقي') }} {{ number_format($wgDue, 2) }} {{ __('ج.م') }} {{ __('كاش') }}</div>
          @endif
        @endif
      </div>
    </div>

    @if($trip?->status === 'cancelled')
      <div class="wg-inset p-2 mt-3 small">
        <i class="fa-solid fa-triangle-exclamation ms-1"></i>
        {{ __('الرحلة دي اتلغت.') }}
        @if((float) $booking->refunded_egp > 0)
          {{ __('واترد لك') }} {{ number_format((float) $booking->refunded_egp, 2) }} {{ __('ج.م على نفس طريقة الدفع.') }}
        @else
          {{ __('مفيش مبلغ مدفوع عليك.') }}
        @endif
        <a href="{{ route('intercity.index') }}" class="ms-1">{{ __('احجز على رحلة تانية') }}</a>
      </div>
    @elseif($live)
      <div class="wg-inset p-2 mt-3 small" data-eta>{{ __('بنحدّث حالة العربية...') }}</div>
    @endif

    @if($live)
      @php
        /* Everything the map needs, read once on the server: the road the car drives, its two
           ends, his own boarding point and where the car was the last time the captain pinged. */
        $wgShape = $trip?->route?->geometry ? json_decode($trip->route->geometry, true) : null;
        $wgFrom = $trip?->station && $trip->station->lat
          ? ['lat' => (float) $trip->station->lat, 'lng' => (float) $trip->station->lng, 'name' => $trip->station->shortLabel()]
          : null;
        $wgTo = $trip?->route?->toStation && $trip->route->toStation->lat
          ? ['lat' => (float) $trip->route->toStation->lat, 'lng' => (float) $trip->route->toStation->lng, 'name' => $trip->route->toStation->shortLabel()]
          : null;
        $wgPickup = $booking->pickup_kind === 'route_point' && $booking->pickup_lat !== null
          ? ['lat' => (float) $booking->pickup_lat, 'lng' => (float) $booking->pickup_lng, 'name' => $booking->pickup_label]
          : null;
        $wgCaptain = $trip?->current_lat !== null
          ? ['lat' => (float) $trip->current_lat, 'lng' => (float) $trip->current_lng]
          : null;
        $wgLiveMaps[] = [
          'id' => $booking->id,
          'shape' => $wgShape,
          'from' => $wgFrom,
          'to' => $wgTo,
          'pickup' => $wgPickup,
          'captain' => $wgCaptain,
          'trip' => $trip?->id,
          'moved' => (bool) ($trip?->status === 'departed'),
          /* Before he boards, the ticket's subject is the car coming to his own stop; after he
             boards it is the whole road ahead. */
          'boarded' => $booking->status === 'boarded',
        ];
      @endphp
      <div class="wg-live-wrap mt-3">
        <div class="wg-live-map" id="liveMap{{ $booking->id }}" data-map="google" aria-label="{{ __('العربية على الخريطة') }}"></div>
        <div class="wg-live-chip" data-live-chip="{{ $booking->id }}">{{ __('بنحدّث حالة العربية...') }}</div>
      </div>
    @endif

    <div class="d-flex flex-wrap gap-2 mt-3">
      @if($booking->status === 'confirmed' && $trip && $trip->status !== 'departed')
        <form method="POST" action="{{ route('intercity.cancel', $booking) }}" data-confirm="{{ __('تأكيد إلغاء الحجز؟ المقعد هيتحرر، ومفيش مبلغ مدفوع هيتخصم.') }}" data-confirm-danger="1">@csrf
          <button class="wg-btn-ghost btn-sm">{{ __('إلغاء الحجز') }}</button>
        </form>
      @endif
    </div>
  </div>
@empty
  <div class="wg-empty"><div class="ico"><i class="fa-solid fa-ticket"></i></div><b>{{ __('لسه مفيش تذاكر') }}</b>{{ __('اختار موقف واحجز مقعدك من صفحة المواصلات بين المراكز.') }}</div>
@endforelse
</div>
@endsection
@section('scripts')
{{-- The boarding square is drawn in the browser: no image request, and it works offline. --}}
<script defer src="{{ asset('js/qrcode.js') }}?v={{ \App\Support\AssetVersion::of('js/qrcode.js') }}"></script>
<script>
(function () {
  var cards = Array.prototype.slice.call(document.querySelectorAll('[data-booking][data-live="1"]'));
  if (!cards.length) return;

  /* The one line a rider reads on the map: how far the car is, not a paragraph. */
  function chipText(d) {
    if (!d || !d.trip) return '';
    if (d.trip.status === 'cancelled') return '{{ __("الرحلة اتلغت") }}';
    if (d.trip.status === 'arrived') return '{{ __("الرحلة وصلت") }}';
    if (d.arrived) return '{{ __("الكابتن وصل نقطتك") }}';
    if (d.trip.status === 'departed' && d.eta_minutes) return '{{ __("باقي") }} ' + d.eta_minutes + ' {{ __("دقيقة") }}';
    if (d.trip.status === 'boarding') return '{{ __("العربية في الموقف") }}';
    return '';
  }

  function poll(card) {
    fetch('/intercity/bookings/' + card.dataset.booking + '/eta', { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        var box = card.querySelector('[data-eta]');
        if (box) box.textContent = d.message;
        var chip = card.querySelector('[data-live-chip]');
        if (chip) chip.textContent = chipText(d);
        if (d.trip && typeof d.trip.lat === 'number' && typeof d.trip.lng === 'number') {
          moveCar(card.dataset.booking, d.trip.lat, d.trip.lng);
        }
        if (d.trip && d.trip.status === 'arrived') card.dataset.live = '0';
      })
      .catch(function () {
        var box = card.querySelector('[data-eta]');
        if (box) box.textContent = '{{ __("مفيش اتصال بالشبكة الآن، بنعيد المحاولة.") }}';
      });
  }

  /* ---- the map: the whole road in frame, and the car moving on it ------------------------- */
  var LIVE = @json($wgLiveMaps);
  var maps = {};

  function dot(lat, lng, color) {
    return L.marker([lat, lng], { interactive: false, icon: L.divIcon({
      className: '', iconSize: [14, 14], iconAnchor: [7, 7],
      html: '<span style="display:block;width:14px;height:14px;border-radius:50%;background:' + color + ';border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.45)"></span>'
    }) });
  }

  /* A pin, the way a rider reads a place: the drop points at the spot, the head carries the colour. */
  function pin(lat, lng, color) {
    return L.marker([lat, lng], { interactive: false, icon: L.divIcon({
      className: 'wg-pin-icon', iconSize: [28, 38], iconAnchor: [14, 37],
      html: '<svg viewBox="0 0 30 40" width="28" height="38" aria-hidden="true">'
        + '<path d="M15 1C7.8 1 2 6.8 2 14c0 9.6 13 25 13 25s13-15.4 13-25c0-7.2-5.8-13-13-13z" fill="' + color + '" stroke="#ffffff" stroke-width="2"/>'
        + '<circle cx="15" cy="14" r="5" fill="#ffffff"/></svg>'
    }) });
  }

  /* A captain ping is GPS, and GPS drifts: the microbus is placed on the road it is driving when
     the ping is close to it, so it never floats beside its own line. */
  function projectOn(pts, lat, lng) {
    if (!pts || pts.length < 2) return { lat: lat, lng: lng };
    var cos = Math.cos(lat * Math.PI / 180);
    var x = lng * 111320 * cos, y = lat * 110540;
    var best = null;
    for (var i = 0; i < pts.length - 1; i++) {
      var ax = pts[i][1] * 111320 * cos, ay = pts[i][0] * 110540;
      var bx = pts[i + 1][1] * 111320 * cos, by = pts[i + 1][0] * 110540;
      var dx = bx - ax, dy = by - ay, len2 = dx * dx + dy * dy;
      var t = len2 === 0 ? 0 : Math.max(0, Math.min(1, ((x - ax) * dx + (y - ay) * dy) / len2));
      var px = ax + t * dx, py = ay + t * dy;
      var d = Math.hypot(x - px, y - py);
      if (best === null || d < best.d) {
        /* The bearing of the segment the car landed on, so the bus points down its own road. */
        var bearing = Math.atan2(bx - ax, by - ay) * 180 / Math.PI;
        best = { d: d, lat: py / 110540, lng: px / (111320 * cos), heading: bearing };
      }
    }
    if (!best || best.d > 2000) return { lat: lat, lng: lng, heading: 0 };
    return { lat: best.lat, lng: best.lng, heading: best.heading };
  }

  /* The two ends of the trip are named beside their pins. The chip hangs off a zero-size anchor
     by a physical left/right edge, so its own width never matters and it cannot drift. */
  function endLabel(lat, lng, text, side) {
    var css = side === 'left'
      ? 'right:16px;top:50%;transform:translateY(-50%)'
      : 'left:16px;top:50%;transform:translateY(-50%)';
    return L.marker([lat, lng], { interactive: false, icon: L.divIcon({
      className: '', iconSize: [0, 0], iconAnchor: [0, 0],
      html: '<span class="wg-endlabel" style="position:absolute;' + css + '">' + text + '</span>'
    }) });
  }

  /* Between centres the vehicle is a microbus, so the ticket draws a microbus from above: a long
     body with a wide windscreen, side windows and a roof, turned to the direction of the road it
     is on. Nothing sits behind it, and it stands on the line rather than beside it. */
  var BUS_SVG = '<svg viewBox="0 0 48 116" aria-hidden="true">'
    + '<defs>'
    + '<radialGradient id="wgBusSh" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#000" stop-opacity=".34"/><stop offset=".62" stop-color="#000" stop-opacity=".12"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient>'
    + '<linearGradient id="wgBusBody" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#f0873a"/><stop offset=".28" stop-color="#ffa877"/><stop offset=".72" stop-color="#ffa877"/><stop offset="1" stop-color="#f0873a"/></linearGradient>'
    + '</defs>'
    + '<ellipse cx="24" cy="62" rx="20" ry="52" fill="url(#wgBusSh)"/>'
    + '<rect x="4.6" y="18" width="6" height="9" rx="2.4" fill="#0b2a25"/>'
    + '<rect x="37.4" y="18" width="6" height="9" rx="2.4" fill="#0b2a25"/>'
    + '<rect x="4.6" y="84" width="6" height="9" rx="2.4" fill="#0b2a25"/>'
    + '<rect x="37.4" y="84" width="6" height="9" rx="2.4" fill="#0b2a25"/>'
    + '<rect x="6" y="4" width="36" height="108" rx="13" fill="url(#wgBusBody)" stroke="#0a322c" stroke-width="1.6"/>'
    + '<rect x="10" y="5.6" width="28" height="6" rx="3" fill="rgba(255,255,255,.30)"/>'
    + '<path d="M9.8 13 Q24 8.6 38.2 13 L37.4 27 Q24 23 10.6 27 Z" fill="#0d222c"/>'
    + '<path d="M13 15.4 Q24 12 35 15.4" stroke="rgba(255,255,255,.5)" stroke-width="1.8" fill="none"/>'
    + '<rect x="9" y="30.6" width="30" height="50" rx="4" fill="rgba(10,10,11,.22)"/>'
    + '<rect x="11.6" y="33" width="9.4" height="15" rx="2" fill="#0d222c"/>'
    + '<rect x="27" y="33" width="9.4" height="15" rx="2" fill="#0d222c"/>'
    + '<rect x="11.6" y="53" width="9.4" height="15" rx="2" fill="#0d222c"/>'
    + '<rect x="27" y="53" width="9.4" height="15" rx="2" fill="#0d222c"/>'
    + '<rect x="20.6" y="36" width="6.8" height="30" rx="3.4" fill="rgba(255,255,255,.22)"/>'
    + '<path d="M10.4 86.6 Q24 91 37.6 86.6 L37.2 99.6 Q24 104 10.8 99.6 Z" fill="#0d222c"/>'
    + '<path d="M13 88.6 Q24 92 35 88.6" stroke="rgba(255,255,255,.35)" stroke-width="1.4" fill="none"/>'
    + '<rect x="10.4" y="7" width="8.6" height="3.2" rx="1.6" fill="#fff6c2"/>'
    + '<rect x="29" y="7" width="8.6" height="3.2" rx="1.6" fill="#fff6c2"/>'
    + '<rect x="10" y="107.2" width="6.8" height="2.8" rx="1.4" fill="#ff4a3d"/>'
    + '<rect x="31.2" y="107.2" width="6.8" height="2.8" rx="1.4" fill="#ff4a3d"/>'
    + '</svg>';

  /* heading: 0 = nose up (north), so the icon turns with the road it is driving on. */
  function captainIcon(heading) {
    var rot = typeof heading === 'number' ? heading : 0;
    return L.divIcon({
      className: 'wg-bus-icon',
      iconSize: [22, 54], iconAnchor: [11, 27], popupAnchor: [0, -24],
      html: '<div class="wg-bus-rot" style="transform:rotate(' + rot + 'deg)">' + BUS_SVG + '</div>'
    });
  }

  function buildMap(item) {
    var el = document.getElementById('liveMap' + item.id);
    if (!el || !window.L || !window.WG || !WG.map || !WG.route) return;
    /* places:false — the ticket's map has one subject, the car on its road. Place dots belong to
       the city map, and on a ticket they sat under the car as a badge that was never ours. */
    var map = WG.map.create('liveMap' + item.id, { google: true, zoomControl: false, zonesFit: false, places: false, center: item.from ? [item.from.lat, item.from.lng] : undefined, zoom: 11 });
    if (map.attributionControl) map.attributionControl.remove();
    if (map.zoomControl) map.removeControl(map.zoomControl);
    /* Dragging and pinching stay on: he wants to zoom in on his own stop and see where he stands.
       The wheel stays off so a page scroll never gets caught by the map. */
    map.scrollWheelZoom && map.scrollWheelZoom.disable();
    map.touchZoom && map.touchZoom.enable();
    map.doubleClickZoom && map.doubleClickZoom.enable();
    var pts = [];
    if (item.shape && item.shape.coordinates && item.shape.coordinates.length > 1) {
      /* The road as a ribbon: a soft dark casing with the line on top, so it reads as a road
         under the car instead of a hairline lost in the desert. */
      item.shape.coordinates.forEach(function (c) { pts.push([c[1], c[0]]); });
      L.polyline(pts, { color: '#0a2b33', weight: 14, opacity: .26, lineCap: 'round', lineJoin: 'round', interactive: false }).addTo(map);
      L.polyline(pts, { color: '#f0873a', weight: 8, opacity: .92, lineCap: 'round', lineJoin: 'round', interactive: false }).addTo(map);
    } else if (item.from && item.to) {
      /* Nobody has shaped this line yet: a dashed straight line between the two stands still tells
         him which way the car goes, and says out loud that it is not the surveyed road. */
      L.polyline([[item.from.lat, item.from.lng], [item.to.lat, item.to.lng]],
        { color: '#f0873a', weight: 4, opacity: .75, dashArray: '7 9', interactive: false }).addTo(map);
    }
    if (item.from) { pin(item.from.lat, item.from.lng, '#a94a0e').addTo(map); endLabel(item.from.lat, item.from.lng, @json(__('من')) + ' ' + (item.from.name || ''), 'left').addTo(map); pts.push([item.from.lat, item.from.lng]); }
    if (item.to) { pin(item.to.lat, item.to.lng, '#c9a227').addTo(map); endLabel(item.to.lat, item.to.lng, @json(__('إلى')) + ' ' + (item.to.name || ''), 'left').addTo(map); pts.push([item.to.lat, item.to.lng]); }
    if (item.pickup) {
      dot(item.pickup.lat, item.pickup.lng, '#f0873a').addTo(map);
      endLabel(item.pickup.lat, item.pickup.lng, 'مكان وقوفك', 'left').addTo(map);
      pts.push([item.pickup.lat, item.pickup.lng]);
    }
    var car = null;
    if (item.captain) {
      var c = projectOn(pts, item.captain.lat, item.captain.lng);
      car = L.marker([c.lat, c.lng], { icon: captainIcon(c.heading), zIndexOffset: 900 }).addTo(map);
    }
    /* The camera follows the job the ticket has right now: while the car is still on its way the
       frame is the car and his own stop, so he watches it come to him; once he is on board the
       frame is the whole road ahead. */
    function frame() {
      var b = null;
      if (!item.boarded && item.moved && item.captain && item.pickup) {
        b = L.latLngBounds([[item.captain.lat, item.captain.lng], [item.pickup.lat, item.pickup.lng]]);
      } else if (pts.length > 1) {
        b = L.latLngBounds(pts);
      }
      if (b) map.fitBounds(b, { paddingTopLeft: [104, 44], paddingBottomRight: [26, 26], maxZoom: 14 });
      else if (pts.length === 1) map.setView(pts[0], 12);
    }
    frame();
    maps[item.id] = { map: map, car: car, frame: frame, item: item, road: pts };
    setTimeout(function () { map.invalidateSize(); frame(); }, 220);
  }

  /* Leaflet and the map bundle are deferred, so they are not there yet while this inline block
     runs. The maps are built once the page has finished loading, and never hold the ticket up. */
  function buildAll() {
    if (!window.L || !window.WG || !WG.map || !WG.route) return;
    LIVE.forEach(function (item) { try { buildMap(item); } catch (e) { /* the map is an extra, the ticket still works */ } });
  }

  /* The boarding square: drawn once per ticket from the token on the card. */
  function drawCodes() {
    if (typeof qrcode !== 'function') return;
    document.querySelectorAll('[data-qr]').forEach(function (box) {
      var target = box.querySelector('[data-qr-target]');
      if (!target || target.dataset.done) return;
      try {
        var qr = qrcode(0, 'M');
        qr.addData(box.dataset.qr);
        qr.make();
        target.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
        target.dataset.done = '1';
      } catch (e) { /* a square that cannot be drawn never blocks the ticket */ }
    });
  }
  if (document.readyState === 'complete') { buildAll(); drawCodes(); }
  else window.addEventListener('load', function () { buildAll(); drawCodes(); });

  function moveCar(id, lat, lng) {
    var m = maps[id];
    if (!m || lat === null || lng === null) return;
    var c = projectOn(m.road, lat, lng);
    if (!m.car) { m.car = L.marker([c.lat, c.lng], { icon: captainIcon(c.heading), zIndexOffset: 900 }).addTo(m.map); }
    else { m.car.setLatLng([c.lat, c.lng]); m.car.setIcon(captainIcon(c.heading)); }
    /* The car is coming to him: the frame keeps the car and his stop together as it moves. */
    if (m.item) { m.item.captain = { lat: lat, lng: lng }; }
    if (m.frame) m.frame();
  }

  // One timer for the page, not one per ticket; backs off when the tab is hidden.
  var index = 0;
  function tick() {
    if (document.hidden) return;
    poll(cards[index % cards.length]);
    index++;
  }
  cards.forEach(poll);
  setInterval(tick, 20000);
})();
</script>
@endsection
