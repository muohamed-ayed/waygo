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

  function poll(card) {
    fetch('/intercity/bookings/' + card.dataset.booking + '/eta', { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        var box = card.querySelector('[data-eta]');
        if (box) box.textContent = d.message;
        if (d.trip && d.trip.status === 'arrived') card.dataset.live = '0';
      })
      .catch(function () {
        var box = card.querySelector('[data-eta]');
        if (box) box.textContent = '{{ __("مفيش اتصال بالشبكة الآن، بنعيد المحاولة.") }}';
      });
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
