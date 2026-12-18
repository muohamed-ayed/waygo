{{-- One intercity car: the cabin, the seats and the booking. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('حجز مقعد'))
@push('styles')
<style>
/* The cabin replaces the old 2+2 grid: the layout is the real microbus, so the seat a rider taps
   is the seat he will sit in. */
.ds-cabin{margin-bottom:1rem}
</style>
@endpush
@section('content')
@php $sym = fn ($n) => \App\Support\Digits::ar(number_format((float) $n, 2)); $en = app()->getLocale() === 'en'; @endphp
@php
  $cap = $trip->captain;
  /* One number for the whole page: the seats on the trip row. The header, the car card, the
     counter and the cabin all read it, so no two figures on this screen can disagree. */
  $capacity = (int) $trip->capacity;
  $taken = min($capacity, (int) $trip->seats_taken);
  $left = max(0, $capacity - $taken);
  $carLabel = $trip->vehicle_type === 'turbo' ? __('ميكروباص تيربو') : __('ميكروباص عادي');
@endphp

<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('حجز مقعد') }}</bdi></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ __('من') }} {{ $trip->station?->shortLabel() }} {{ __('إلى') }} {{ $trip->route?->toStation?->shortLabel() }}</h1>
    <p class="wg-muted mb-0">
      {{ $trip->vehicle_type === 'turbo' ? __('ميكروباص تيربو') : __('ميكروباص عادي') }} · {{ \App\Support\Digits::ar((string) $capacity) }} {{ __('مقعد') }} ·
      @if($en){{ $left }} {{ $left === 1 ? 'seat' : 'seats' }} left @elseفاضل <b>{{ \App\Support\Arabic::count($left, 'مقعد', 'مقعدين', 'مقاعد', 'مقعد') }}</b>@endif · {{ __('التحرك') }} {{ $trip->departs_at ? \App\Support\Dates::dayLabel($trip->departs_at) . ' ' . \App\Support\Dates::time($trip->departs_at) : __('قريب') }}
    </p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.station', $trip->station) }}"><i class="fa-solid fa-arrow-right ms-1"></i>{{ __('رجوع للموقف') }}</a>
</div>

{{-- The line itself, drawn: the rider sees where the car goes before he reads a single number. --}}
<div class="wg-card p-3 mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <b><i class="fa-solid fa-route ms-1"></i> {{ __('خط السير') }}</b>
    <span class="small wg-muted">
      @if($trip->route?->distance_km) {{ \App\Support\Digits::ar(number_format((float) $trip->route->distance_km, 1)) }} {{ __('كم') }} @endif
      @if($trip->route?->duration_minutes) · {{ \App\Support\Digits::ar((string) $trip->route->duration_minutes) }} {{ __('دقيقة') }} @endif
      @if(count($stops) > 2) · {{ \App\Support\Arabic::count(count($stops), 'موقف', 'موقفين', 'مواقف', 'موقفًا') }} @endif
    </span>
  </div>
  <div id="tripMap" style="height:270px;border-radius:14px;overflow:hidden;border:1px solid var(--line)"></div>
  <div class="d-flex flex-wrap justify-content-between gap-2 mt-2 small">
    <span><span class="wg-muted">{{ __('من') }}</span> <b>{{ $trip->station?->shortLabel() }}</b></span>
    <span><span class="wg-muted">{{ __('إلى') }}</span> <b>{{ $trip->route?->toStation?->shortLabel() }}</b></span>
  </div>
  @if(count($stops) > 2)
    <div class="small wg-muted mt-2">
      {{ __('بيمر على') }}: {{ collect(array_slice($stops, 1, -1))->pluck('name')->implode(' · ') }}
    </div>
  @endif
</div>

{{-- The car and the man driving it: who he is riding with, and how full the car is. --}}
<div class="ds-card mb-3">
  <div class="ds-top">
    <span class="ds-veh">{{ $carLabel }} · {{ $en ? $capacity . ' ' . __('مقعد') : \App\Support\Arabic::count($capacity, 'مقعد', 'مقعدين', 'مقاعد', 'مقعد') }}</span>
    <span class="ds-chip {{ $left <= 2 ? 'warn' : '' }}"><i></i>{{ $left > 0 ? ($en ? $left . ' ' . ($left === 1 ? 'seat' : 'seats') . ' left' : 'فاضل ' . \App\Support\Arabic::count($left, 'مقعد', 'مقعدين', 'مقاعد', 'مقعد')) : __('اكتملت') }}</span>
  </div>

  <div class="d-flex flex-wrap gap-2 mt-2">
    <div class="wg-inset p-2 flex-grow-1 ds-cap">
      @if($cap?->avatar_path)
        <img class="ds-cap-photo" src="{{ $cap->avatarUrl() }}" alt="{{ $cap->name }}">
      @else
        <span class="ds-cap-photo ini">{{ mb_substr((string) ($cap?->name ?? '؟'), 0, 1) }}</span>
      @endif
      <div style="min-width:0">
        <div class="ds-lbl">{{ __('الكابتن') }}</div>
        <b class="d-block">{{ $cap?->name ?? '—' }}</b>
        {{-- His number is for a rider who is riding with him, not for anyone who opens the car:
             it appears the moment the seat is his, and not one screen earlier. --}}
        @if($existing && in_array($existing->status, ['confirmed', 'boarded'], true) && $cap?->phone)
          <a class="wg-call" href="tel:{{ $cap->phone }}" dir="ltr"><i class="fa-solid fa-phone"></i> {{ $cap->phone }}</a>
        @endif
      </div>
    </div>
    <div class="wg-inset p-2">
      <div class="ds-lbl">{{ __('لوحة العربية') }}</div>
      {{-- The plate is required on the captain's account now, so this is a plate, never a dash. --}}
      <b dir="ltr">{{ $cap?->vehicle_plate ?: __('لسه مسجلش') }}</b>
    </div>
    <div class="wg-inset p-2">
      {{-- Booked first, capacity second, pinned left to right: in an RTL line a bare «2 / 15»
           reads as «15 / 2» and the rider thinks the car is almost empty. --}}
      <div class="ds-lbl">{{ __('محجوز / إجمالي') }}</div>
      <b dir="ltr">{{ \App\Support\Digits::ar((string) $taken) }} / {{ \App\Support\Digits::ar((string) $capacity) }}</b>
    </div>
  </div>

  <div class="ds-foot">
    <span>
      @if($trip->status === 'boarding')
        {{ __('بتحمّل') }} <b>{{ __('لحد ما تتملى') }}</b>
      @elseif($trip->status === 'departed')
        {{ __('في الطريق') }} <b>{{ $trip->departed_at ? \App\Support\Dates::time($trip->departed_at) : '' }}</b>
      @else
        {{ __('التحرك') }} <b>{{ $trip->departs_at ? \App\Support\Dates::dayLabel($trip->departs_at) . ' · ' . \App\Support\Dates::time($trip->departs_at) : __('قريب') }}</b>
      @endif
    </span>
    <span>{{ $trip->station?->shortLabel() }} ← {{ $trip->route?->toStation?->shortLabel() }}</span>
  </div>
</div>

@if($existing && ! $again)
  {{-- What the seat costs, in one place: the fare, the fee, the total, and what is paid in cash.
       Only here: the booking form below carries its own breakdown. --}}
  <div class="wg-card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <b><i class="fa-solid fa-file-circle-check ms-1"></i> {{ __('تفصيل السعر') }}</b>
      <span class="small wg-muted">{{ __('للمقعد الواحد') }}</span>
    </div>
    <div class="wg-money-row d-flex justify-content-between"><span class="wg-muted">{{ __('سعر المقعد') }}</span><b>{{ $sym($seatPrice) }} <bdi>{{ __('ج.م') }}</bdi></b></div>
    <div class="wg-money-row d-flex justify-content-between"><span class="wg-muted">{{ __('رسوم الحجز') }}</span><b>{{ $sym((float) $trip->booking_fee_egp) }} <bdi>{{ __('ج.م') }}</bdi></b></div>
    <hr class="my-2">
    <div class="d-flex justify-content-between"><span><b>{{ __('الإجمالي') }}</b></span><b>{{ $sym($payable) }} <bdi>{{ __('ج.م') }}</bdi></b></div>
    <div class="small wg-muted mt-2">
      {{ __('العربون') }} {{ \App\Support\Digits::percent((int) $settings->intercity_deposit_pct) }} = {{ $sym($deposit) }} {{ __('ج.م') }}
      · {{ __('الباقي') }} {{ $sym(round($payable - $deposit, 2)) }} {{ __('ج.م كاش للكابتن وقت الركوب.') }}
    </div>
  </div>

  {{-- He is already on this car: his ticket, at the size of a ticket. The trip, the car and the
       money are above him; this card is the two things he actually shows at the stand. --}}
  <div class="wg-card p-4">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
      <div>
        <div class="h5 mb-1">{{ __('انت على العربية دي') }}</div>
        <div class="wg-muted">{{ __('عندك مقعد محجوز على الرحلة دي. الكابتن بيعرفك بكود الركوب وقت الطلوع.') }}</div>
      </div>
      <span class="wg-pill" data-s="{{ $existing->status === 'boarded' ? 'completed' : 'ok' }}">{{ $existing->status === 'boarded' ? __('ركب') : __('مؤكد') }}</span>
    </div>

    <div class="row g-2">
      <div class="col-6">
        <div class="wg-inset p-3 text-center">
          <div class="ds-lbl">{{ __('مقعدك') }}</div>
          <div class="h2 mb-0">{{ \App\Support\Digits::ar((string) $existing->seat_no) }}</div>
        </div>
      </div>
      <div class="col-6">
        <div class="wg-inset p-3 text-center">
          <div class="ds-lbl">{{ __('كود الركوب') }}</div>
          @if(in_array($existing->status, ['confirmed', 'boarded'], true))
            <div class="h2 mb-0 text-warning" dir="ltr">{{ $existing->boarding_code }}</div>
          @else
            {{-- The code is the ticket. It is not his until the deposit is paid. --}}
            <div class="small wg-muted">{{ __('بيظهر بعد دفع العربون') }}</div>
          @endif
        </div>
      </div>
    </div>

    <div class="small wg-muted mt-3">
      {{ __('ركوبك من') }} <b>{{ $existing->pickup_kind === 'route_point' ? ($existing->pickup_label ?: __('نقطة على الطريق')) : ($trip->station?->shortLabel() ?? __('الموقف')) }}</b>
      @if((float) $existing->paid_egp > 0) · {{ __('دفعت') }} {{ $sym((float) $existing->paid_egp) }} {{ __('ج.م') }} @endif
    </div>

    <div class="d-grid gap-2 mt-3">
      @if(! in_array($existing->status, ['confirmed', 'boarded'], true))
        <a class="wg-btn-primary" href="{{ route('intercity.deposit', $existing) }}">{{ __('ادفع العربون وكمل') }}</a>
      @else
        <a class="wg-btn-primary" href="{{ route('intercity.bookings') }}">{{ __('افتح التذكرة') }}</a>
      @endif
      {{-- He came back to this car on purpose: he is booking the second seat for someone with him. --}}
      <a class="wg-btn-ghost" href="{{ route('intercity.trip', ['trip' => $trip, 'again' => 1]) }}"><i class="fa-solid fa-plus ms-1"></i>{{ __('احجز مقعد تاني لحد معاك') }}</a>
      <a class="wg-btn-ghost" href="{{ route('intercity.station', $trip->station) }}">{{ __('شوف عربيات تانية') }}</a>
    </div>
  </div>
@elseif($trip->status === 'departed')
  {{-- The captain already pulled out. The form could only fail, and a rider who reloads deserves
       the reason instead of a seat map that no longer books anything. --}}
  <div class="wg-card p-4 text-center">
    <div class="h5 mb-2">{{ __('الرحلة اتحركت') }}</div>
    <p class="wg-muted mb-3">العربية سابت الموقف الساعة {{ \App\Support\Dates::time($trip->departs_at) }}. شوف عربية تانية على نفس الخط.</p>
    <a class="wg-btn-primary" href="{{ route('intercity.station', $trip->station) }}">{{ __('شوف عربيات تانية') }}</a>
  </div>
@elseif($left <= 0)
  {{-- A full car: the form could only fail, so it is replaced by the reason and a way out. --}}
  <div class="wg-card p-4 text-center">
    <div class="h5 mb-2">{{ __('العربية اتملت') }}</div>
    <p class="wg-muted mb-3">{{ __('كل المقاعد محجوزة على الرحلة دي. شوف عربية تانية من الموقف، أو جرّب بعد شوية.') }}</p>
    <a class="wg-btn-primary" href="{{ route('intercity.station', $trip->station) }}">{{ __('شوف عربيات تانية') }}</a>
  </div>
@else
    <form method="POST" action="{{ route('intercity.book', $trip) }}" id="bookForm" class="wg-card p-4 ds-seatgrid">
      @csrf
      @if($existing && $again)
        <input type="hidden" name="again" value="1">
        <div class="wg-inset p-3 mb-3 small">
          <i class="fa-solid fa-user-plus ms-1"></i>
          {{ __('انت محجوز على العربية دي بمقعد') }} <b>{{ \App\Support\Digits::ar((string) $existing->seat_no) }}</b>.
          {{ __('المقعد اللي هتختاره دلوقتي لحد معاك.') }}
        </div>
      @endif
      <input type="hidden" name="seat_no" id="seatNo" value="">
      <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
      <input type="hidden" name="pickup_lat" id="pickupLat">
      <input type="hidden" name="pickup_lng" id="pickupLng">
      <input type="hidden" name="pickup_sequence" id="pickupSeq" value="0">

      {{-- Two blocks: the cabin (the screen) and everything that is decided after it. On a phone
           they stack in this order; on a desktop they sit side by side with the cabin held in
           place, so the seat and the total are never a scroll apart. --}}
      <div class="ds-sg-a">
      <h2 class="h6 mb-2">{{ __('1) اختار مقعدك') }}</h2>
      @php
        /* The cabin is the car itself. Turbo (15 seats): two beside the driver, three rows of
                   three, and four on the back bench. Regular (14): the same cabin with three on the bench.
                   The bench is what is left after the front pair and the nine middle seats, so no seat
                   hangs alone under another row: seat 12 used to sit by itself with 13/14/15 below it. */
        $numbers = array_keys($seatMap);
        $front = array_splice($numbers, 0, 2);
        $bench = count($numbers) > 9 ? array_splice($numbers, -min(count($numbers), max(3, count($numbers) - 9))) : [];
        $middle = array_chunk($numbers, 3);
        $seatBtn = function ($no) use ($seatMap) {
            $state = ($seatMap[$no] ?? 'free') === 'taken' ? 'taken' : 'free';

            return [$no, $state];
        };
      @endphp
      <div class="ds-cabin" id="seatMap" data-trip="{{ $trip->id }}">
        <div class="ds-deck">
          {{-- The door is a caption on the body, not a box in a row: inside the row it printed on
               top of the seat beside it. --}}
          <div class="ds-door">{{ __('الباب') }}</div>

          {{-- Front row: the driver alone on the left, two seats beside him. --}}
          <div class="ds-row wide">
            <div class="ds-drv">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="2.6"/><path d="M12 3.5v6M4.6 16.2l5-3M19.4 16.2l-5-3"/></svg>
              {{ __('السواق') }}
            </div>
            @foreach(array_reverse($front) as $no)
              @php [$no, $state] = $seatBtn($no); @endphp
              <button type="button" class="ds-seat wg-seat" data-seat="{{ $no }}" data-state="{{ $state }}"
                      @if($state === 'taken') disabled aria-label="{{ __('مقعد :n محجوز', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @else aria-label="{{ __('مقعد :n فاضي', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @endif>{{ \App\Support\Digits::ar((string) $no) }}</button>
            @endforeach
          </div>

          <div class="ds-divider"></div>

          {{-- Every other row: two seats, the aisle, one seat. --}}
          @foreach($middle as $i => $row)
            <div class="ds-row {{ count($row) > 1 ? 'mid' : 'one' }}">
              @foreach($row as $idx => $no)
                @if($idx === 2)
                  <div class="ds-aisle">@if($i === 0)<span>{{ __('ممر') }}</span>@endif</div>
                @endif
                @php [$no, $state] = $seatBtn($no); @endphp
                <button type="button" class="ds-seat wg-seat" data-seat="{{ $no }}" data-state="{{ $state }}"
                        @if($state === 'taken') disabled aria-label="{{ __('مقعد :n محجوز', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @else aria-label="{{ __('مقعد :n فاضي', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @endif>{{ \App\Support\Digits::ar((string) $no) }}</button>
              @endforeach
            </div>
          @endforeach

          {{-- The back bench: three seats across on the regular car, four on the turbo. --}}
          @if($bench)
            <div class="ds-row wide bench">
              @foreach(array_reverse($bench) as $no)
                @php [$no, $state] = $seatBtn($no); @endphp
                <button type="button" class="ds-seat wg-seat" data-seat="{{ $no }}" data-state="{{ $state }}"
                        @if($state === 'taken') disabled aria-label="{{ __('مقعد :n محجوز', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @else aria-label="{{ __('مقعد :n فاضي', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @endif>{{ \App\Support\Digits::ar((string) $no) }}</button>
              @endforeach
            </div>
          @endif

          {{-- The strip at the back of the cabin is the luggage space, not the colour key. --}}
          <div class="ds-lug" aria-hidden="true"></div>
        </div>
        <div class="ds-legend">
          <span class="ds-key">{{ __('المفتاح') }}</span>
          <span><i class="ds-sw"></i>{{ __('متاح') }}</span>
          <span><i class="ds-sw t"></i>{{ __('محجوز') }}</span>
          <span><i class="ds-sw o"></i>{{ __('مقعدك') }}</span>
        </div>
      </div>
      <div class="small wg-muted mb-3" id="seatNote"></div>
      </div>

      <div class="ds-sg-b">
      <input type="hidden" name="pickup_kind" value="station">
      <div class="wg-inset p-3 mb-3 small wg-muted"><i class="fa-solid fa-location-dot ms-1"></i> {{ __('هتركب منين؟ بتختارها بعد الحجز: من الموقف أو من نقطة على الطريق.') }}</div>

      <h2 class="h6 mb-2">{{ __('2) الدفع') }}</h2>
      <div class="wg-inset p-3 mb-3">
        <div class="wg-money-row d-flex justify-content-between"><span>{{ __('سعر المقعد') }}</span><b>{{ $sym($seatPrice) }} <bdi>{{ __('ج.م') }}</bdi></b></div>
        <div class="wg-money-row d-flex justify-content-between"><span>{{ __('رسوم الحجز') }}</span><b>{{ $sym($trip->booking_fee_egp) }} <bdi>{{ __('ج.م') }}</bdi></b></div>
        <hr class="my-2">
        <div class="d-flex justify-content-between"><span>{{ __('الإجمالي') }}</span><b>{{ $sym($payable) }} <bdi>{{ __('ج.م') }}</bdi></b></div>
      </div>
      {{-- Two lines, two amounts: what leaves the wallet now, and what the captain takes on
           boarding. The old paragraph mixed the two and added a payment-gateway excuse that
           contradicted the wallet charge right above it. --}}
      <div class="d-flex flex-column gap-2 mb-3">
        <div class="wg-inset p-3 ds-payline">
          <b class="ds-pay-now">{{ __('تدفع دلوقتي من محفظتك') }} {{ $sym($deposit) }} <bdi>{{ __('ج.م') }}</bdi></b>
          <small class="wg-muted">{{ __('ده العربون') }} — {{ \App\Support\Digits::percent((int) $settings->intercity_deposit_pct) }} {{ __('من الإجمالي، وبيتخصم من محفظة WAYGO على طول.') }}</small>
        </div>
        <div class="wg-inset p-3 ds-payline">
          <b>{{ __('وتدفع للكابتن وقت الركوب') }} {{ $sym(round($payable - $deposit, 2)) }} <bdi>{{ __('ج.م') }}</bdi></b>
          <small class="wg-muted">{{ __('كاش مع الكابتن لما تركب العربية.') }}</small>
        </div>
      </div>
      <p class="small wg-muted">{{ __('لو لغيت الحجز قبل ما العربية تتحرك، المقعد بيرجع للبيع، والمبلغ اللي دفعته مش بيرجع.') }}</p>
      @error('booking')<div class="wg-inline-err mt-2">{{ $message }}</div>@enderror

      {{-- The total and the one action. On a phone it is pinned where the thumb is, above the dock. --}}
      <div class="ds-sheet-sticky">
        <div class="ds-sum">
          <div>
            <div class="ds-lbl">{{ __('المقعد المختار') }}</div>
            <div class="ds-seatno" id="pickedSeat">{{ __('اختار مقعد من الكابينة') }}</div>
          </div>
          <div class="ds-price">
            <div class="ds-lbl">{{ __('الإجمالي') }}</div>
            <div class="ds-tot">{{ $sym($payable) }}<span><bdi>{{ __('ج.م') }}</bdi></span></div>
            <div class="ds-breakdown">{{ $sym($seatPrice) }} + {{ $sym((float) $trip->booking_fee_egp) }} <bdi>{{ __('ج.م') }}</bdi></div>
          </div>
        </div>
        <button class="ds-cta" type="submit" id="submitBtn">{{ __('احجز المقعد') }}</button>
      </div>
      </div>
    </form>
@endif
@endsection
@section('scripts')
<script>
/* The map on this page: Google first, the app's own Leaflet map only when Google cannot load —
   the same rule the rider map follows. On Google the line is the road itself (Directions between
   the two stands); the route's stored geometry is the fallback, and the view is fitted to
   whatever was drawn, so the map is the car's road and not the whole governorate. */
document.addEventListener('DOMContentLoaded', function () {
  var el = document.getElementById('tripMap');
  if (!el) { return; }
  var SHAPE = @json($shape);
  var FROM = @json($fromPoint);
  var TO = @json($toPoint);
  var labelFrom = @json($trip->station?->shortLabel());
  var labelTo = @json($trip->route?->toStation?->shortLabel());

  var stored = [];
  if (SHAPE && SHAPE.coordinates) {
    stored = SHAPE.coordinates.map(function (c) { return { lat: c[1], lng: c[0] }; });
  }
  var ends = [];
  if (FROM && FROM[0] != null) { ends.push({ ll: FROM, color: '#0f2a44', label: labelFrom }); }
  if (TO && TO[0] != null) { ends.push({ ll: TO, color: '#c9a227', label: labelTo }); }
  if (!stored.length && !ends.length) { el.style.display = 'none'; return; }

  function fitGoogle(map, path) {
    var b = new google.maps.LatLngBounds();
    path.forEach(function (p) { b.extend(p); });
    if (ends.length) { ends.forEach(function (e) { b.extend({ lat: e.ll[0], lng: e.ll[1] }); }); }
    /* The map has no size until it is in the page: fit on idle, and once more after layout. */
    google.maps.event.addListenerOnce(map, 'idle', function () { map.fitBounds(b, 28); });
    setTimeout(function () { map.fitBounds(b, 28); }, 350);
  }

  function googleMap() {
    var map = WG.googleMap.create('tripMap', { center: ends.length ? ends[0].ll : [stored[0].lat, stored[0].lng], zoom: 10 });
    ends.forEach(function (e) {
      new google.maps.Marker({ map: map, position: { lat: e.ll[0], lng: e.ll[1] }, title: e.label || '',
        icon: { path: google.maps.SymbolPath.CIRCLE, scale: 7, fillColor: e.color, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 } });
    });

    var draw = function (path) {
      if (path && path.length > 1) {
        new google.maps.Polyline({ map: map, path: path, strokeColor: '#0f2a44', strokeOpacity: .95, strokeWeight: 5 });
      }
      fitGoogle(map, (path && path.length > 1) ? path : (ends.length ? ends.map(function (e) { return { lat: e.ll[0], lng: e.ll[1] }; }) : stored));
    };

    /* The road, not the shape file: Directions between the two stands, step by step. A key without
       the Directions API, a quota, or no network falls back to the geometry we already store. */
    if (ends.length === 2 && google.maps.DirectionsService) {
      new google.maps.DirectionsService().route({
        origin: { lat: ends[0].ll[0], lng: ends[0].ll[1] },
        destination: { lat: ends[1].ll[0], lng: ends[1].ll[1] },
        travelMode: google.maps.TravelMode.DRIVING
      }, function (res, status) {
        var path = [];
        if (status === 'OK' && res && res.routes && res.routes[0]) {
          res.routes[0].legs.forEach(function (leg) {
            leg.steps.forEach(function (st) { st.path.forEach(function (p) { path.push(p); }); });
          });
        }
        draw(path);
      });
      return;
    }
    draw(stored);
  }

  function leafletMap() {
    if (!window.L || !window.WG || !WG.map) { el.style.display = 'none'; return; }
    var map = WG.map.create('tripMap', { places: false, zonesFit: false, center: ends.length ? ends[0].ll : [stored[0].lat, stored[0].lng], zoom: 10 });
    if (SHAPE) { WG.route.draw(map, SHAPE); }
    ends.forEach(function (e) {
      L.circleMarker(e.ll, { radius: 8, color: '#fff', weight: 3, fillColor: e.color, fillOpacity: 1 })
        .addTo(map).bindTooltip(e.label || '', { direction: 'top', offset: [0, -8] });
    });
    var all = stored.map(function (p) { return [p.lat, p.lng]; });
    ends.forEach(function (e) { all.push(e.ll); });
    setTimeout(function () {
      map.invalidateSize({ animate: false });
      if (all.length > 1) { map.fitBounds(L.latLngBounds(all), { padding: [28, 28], maxZoom: 14 }); }
    }, 250);
  }

  var ready = (window.WG && WG.googleMap && WG.googleMap.ready) ? WG.googleMap.ready() : false;
  Promise.resolve(ready).catch(function () { return false; }).then(function (ok) {
    if (ok && window.google && google.maps) {
      try { googleMap(); return; } catch (e) { /* the fallback below still draws the line */ }
    }
    leafletMap();
  });
});
</script>
@unless($existing && ! $again)
<script>
(function () {
  var map = document.getElementById('seatMap');
  var seatInput = document.getElementById('seatNo');
  var submit = document.getElementById('submitBtn');

  // The pick survives a reload: a rider who refreshes, or comes back from another tab,
  // keeps the seat they chose as long as nobody else took it in between.
  var tripKey = 'wgSeat:' + (map.dataset.trip || '');
  var seatNote = document.getElementById('seatNote');
  var seatNoteDefault = seatNote ? seatNote.textContent : '';

  function pickSeat(btn) {
    map.querySelectorAll('.wg-seat').forEach(function (b) { if (b.dataset.state === 'picked') b.dataset.state = 'free'; });
    btn.dataset.state = 'picked';
    seatInput.value = btn.dataset.seat;
    var picked = document.getElementById('pickedSeat');
    if (picked) picked.textContent = 'مقعد ' + (window.WG && WG.fmt ? WG.fmt.digits(btn.dataset.seat) : btn.dataset.seat);
    try { sessionStorage.setItem(tripKey, btn.dataset.seat); } catch (err) {}
    if (seatNote) seatNote.textContent = seatNoteDefault;
  }

  map.addEventListener('click', function (e) {
    var btn = e.target.closest('.wg-seat');
    if (!btn || btn.dataset.state === 'taken') return;
    pickSeat(btn);
  });

  (function restore() {
    var saved = null;
    try { saved = sessionStorage.getItem(tripKey); } catch (err) { return; }
    if (!saved) return;
    var btn = map.querySelector('.wg-seat[data-seat="' + saved + '"]');
    if (btn && btn.dataset.state !== 'taken') {
      pickSeat(btn);
    } else {
      try { sessionStorage.removeItem(tripKey); } catch (err) {}
      if (seatNote) seatNote.textContent = 'المقعد اللي كنت مختاره اتحجز قبل ما تكمل. اختار مقعد تاني.';
    }
  })();

  // A tap on a dead network must say so. Without this the request dies silently and the
  // rider is left looking at a button that did nothing.
  window.addEventListener('pageshow', function () { if (submit) submit.disabled = false; });

  document.getElementById('bookForm').addEventListener('submit', function (e) {
    if (!seatInput.value) { e.preventDefault(); WG.notice(submit, 'اختار مقعد الأول.', 'error'); seatInput.focus(); return; }
    if (navigator.onLine === false) {
      e.preventDefault();
      WG.notice(submit, 'مفيش نت دلوقتي. الحجز ما اتبعتش — اختيارك محفوظ، دوس تأكيد تاني لما الشبكة ترجع.', 'error');
      return;
    }
    submit.disabled = true;
    submit.textContent = 'بنحجز...';
  });
})();
</script>
@endunless
@endsection
