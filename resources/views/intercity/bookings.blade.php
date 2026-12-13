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
        <div class="h6 mb-1">{{ $trip?->station?->label() }} ← {{ $trip?->route?->toStation?->label() }}</div>
        <div class="small wg-muted">
          {{ \App\Support\Dates::dateTime($trip?->departs_at) }} ·
          {{ $trip?->vehicle_type === 'turbo' ? __('تيربو') : __('عادي') }} ·
          {{ app()->getLocale() === 'en' ? 'Seat' : __('مقعد') }} <b>{{ $booking->seat_no === null ? '—' : \App\Support\Digits::ar((string) $booking->seat_no) }}</b>
        </div>
        <div class="mt-2">{{ __('كود الركوب:') }}<b class="text-warning" style="letter-spacing:.18em;font-size:1.15rem">{{ $booking->boarding_code }}</b></div>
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
        ];
      @endphp
      <div class="wg-live-wrap mt-3">
        <div class="wg-live-map" id="liveMap{{ $booking->id }}" aria-label="{{ __('العربية على الخريطة') }}"></div>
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

  function label(lat, lng, text, above) {
    /* Beside the dot, not over it: a label above the marker hides under the car when it passes. */
    var shift = above ? 'translate(12px,-50%)' : 'translate(calc(-100% - 12px),-50%)';
    return L.marker([lat, lng], { interactive: false, icon: L.divIcon({
      className: '', iconSize: [0, 0],
      html: '<span style="position:absolute;transform:' + shift + ';white-space:nowrap;background:rgba(15,20,24,.88);color:#f4ead0;border:1px solid rgba(201,162,39,.6);border-radius:10px;padding:2px 8px;font-size:11px;font-weight:700">' + text + '</span>'
    }) });
  }

  /* The app already draws a car from above for the city map; the rider's ticket uses the same one
     instead of a plain circle, so the thing moving on the road reads as the microbus. */
  function captainIcon() {
    if (WG.map && WG.map.carIcon) return WG.map.carIcon('online', 'economy');
    return L.divIcon({ className: '', iconSize: [34, 34], iconAnchor: [17, 17],
      html: '<span style="display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#0f6f5f;border:2px solid #fff"><i class="fa-solid fa-van-shuttle" style="color:#fff;font-size:15px"></i></span>' });
  }

  function buildMap(item) {
    var el = document.getElementById('liveMap' + item.id);
    if (!el || !window.L || !window.WG || !WG.map || !WG.route) return;
    var map = WG.map.create('liveMap' + item.id, { zoomControl: false, zonesFit: false, center: item.from ? [item.from.lat, item.from.lng] : undefined, zoom: 11 });
    if (map.attributionControl) map.attributionControl.remove();
    if (map.zoomControl) map.removeControl(map.zoomControl);
    map.dragging && map.dragging.disable();
    map.scrollWheelZoom && map.scrollWheelZoom.disable();
    var pts = [];
    if (item.shape && item.shape.coordinates && item.shape.coordinates.length > 1) {
      WG.route.draw(map, item.shape);
      item.shape.coordinates.forEach(function (c) { pts.push([c[1], c[0]]); });
    }
    if (item.from) { pin(item.from.lat, item.from.lng, '#0f6f5f').addTo(map); label(item.from.lat, item.from.lng, item.from.name || '', false).addTo(map); pts.push([item.from.lat, item.from.lng]); }
    if (item.to) { pin(item.to.lat, item.to.lng, '#c9a227').addTo(map); label(item.to.lat, item.to.lng, item.to.name || '', true).addTo(map); pts.push([item.to.lat, item.to.lng]); }
    if (item.pickup) { dot(item.pickup.lat, item.pickup.lng, '#2ec4a6').addTo(map); pts.push([item.pickup.lat, item.pickup.lng]); }
    var car = null;
    if (item.captain) { car = L.marker([item.captain.lat, item.captain.lng], { icon: captainIcon(), zIndexOffset: 900 }).addTo(map); }
    if (pts.length > 1) { map.fitBounds(L.latLngBounds(pts), { padding: [28, 24] }); }
    else if (pts.length === 1) { map.setView(pts[0], 12); }
    maps[item.id] = { map: map, car: car };
    setTimeout(function () { map.invalidateSize(); if (pts.length > 1) map.fitBounds(L.latLngBounds(pts), { padding: [28, 24] }); }, 220);
  }

  /* Leaflet and the map bundle are deferred, so they are not there yet while this inline block
     runs. The maps are built once the page has finished loading, and never hold the ticket up. */
  function buildAll() {
    if (!window.L || !window.WG || !WG.map || !WG.route) return;
    LIVE.forEach(function (item) { try { buildMap(item); } catch (e) { /* the map is an extra, the ticket still works */ } });
  }
  if (document.readyState === 'complete') buildAll();
  else window.addEventListener('load', buildAll);

  function moveCar(id, lat, lng) {
    var m = maps[id];
    if (!m || lat === null || lng === null) return;
    if (!m.car) { m.car = L.marker([lat, lng], { icon: captainIcon(), zIndexOffset: 900 }).addTo(m.map); }
    else { m.car.setLatLng([lat, lng]); }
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
