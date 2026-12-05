@extends('layouts.app')
@section('title', 'WAYGO | تذاكري')
@section('content')
{{-- Rider tickets: seat, boarding code, live status and the alert the app shows while waiting. --}}
<div class="wg-eyebrow">WAYGO / تذاكري</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">تذاكر الميكروباص</h1>
    <p class="wg-muted mb-0">كود الركوب بيتم إدخاله من الكابتن وقت الركوب. الوقت المتوقع بيتحدث لوحده.</p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.index') }}"><i class="fa-solid fa-plus ms-1"></i> حجز جديد</a>
</div>

@forelse($bookings as $booking)
  @php
    $trip = $booking->trip;
    $live = in_array($booking->status, ['held', 'confirmed', 'boarded'], true) && $trip && ! in_array($trip->status, ['cancelled', 'arrived'], true);
  @endphp
  <div class="wg-card p-3 p-md-4 mb-3" data-booking="{{ $booking->id }}" data-live="{{ $live ? 1 : 0 }}">
    <div class="d-flex flex-wrap justify-content-between gap-3">
      <div>
        <div class="h6 mb-1">{{ $trip?->station?->name_ar }} ← {{ $trip?->route?->toStation?->name_ar }}</div>
        <div class="small wg-muted">
          {{ \App\Support\Dates::dateTime($trip?->departs_at) }} ·
          {{ $trip?->vehicle_type === 'turbo' ? 'تيربو' : 'عادي' }} ·
          مقعد <b>{{ $booking->seat_no ?? '—' }}</b>
        </div>
        <div class="mt-2">كود الركوب: <b class="text-warning" style="letter-spacing:.18em;font-size:1.15rem">{{ $booking->boarding_code }}</b></div>
        @if($trip?->captain)
          <div class="small wg-muted mt-1">
            العربية: {{ $trip->captain->vehicle_details ?: ($trip->vehicle_type === 'turbo' ? 'تيربو' : 'ميكروباص') }}
            @if($trip->captain->vehicle_plate) · لوحة <b>{{ $trip->captain->vehicle_plate }}</b>@endif
            · الكابتن {{ $trip->captain->name }}
          </div>
        @endif
      </div>
      <div class="text-end">
        <span class="wg-pill">
          {{ ['held' => 'بانتظار الدفع', 'confirmed' => 'مؤكد', 'boarded' => 'ركبت', 'cancelled' => 'ملغي', 'expired' => 'منتهي'][$booking->status] ?? $booking->status }}
        </span>
        <div class="small wg-muted mt-2">
          سعر المقعد {{ number_format((float) $booking->seat_price_egp, 2) }} ج.م
          @if($trip && (float) $booking->seat_price_egp !== (float) $trip->seat_price_egp)
            <span class="wg-pill ms-1">سعر متفق عليه</span>
          @endif
          · رسوم {{ number_format((float) $booking->fee_egp, 2) }} ج.م
        </div>
        <div class="small wg-muted">دفعت {{ number_format((float) $booking->paid_egp, 2) }} ج.م</div>
        <div class="small wg-muted">الباقي {{ number_format((float) $booking->seat_price_egp + (float) $booking->fee_egp - (float) $booking->discount_egp - (float) $booking->deposit_egp, 2) }} ج.م كاش</div>
      </div>
    </div>

    @if($live)
      <div class="wg-inset p-2 mt-3 small" data-eta>بنحدّث حالة العربية...</div>
    @endif

    <div class="d-flex flex-wrap gap-2 mt-3">
      @if($booking->status === 'confirmed' && $trip && $trip->status !== 'departed')
        <form method="POST" action="{{ route('intercity.cancel', $booking) }}" data-confirm="تأكيد إلغاء الحجز؟ العربون غير مسترد." data-confirm-danger="1">@csrf
          <button class="wg-btn-ghost btn-sm">إلغاء الحجز</button>
        </form>
      @endif
      @if($booking->pickup_kind === 'route_point')
        <span class="wg-pill">نقطة الركوب: {{ $booking->pickup_label }}</span>
      @else
        <span class="wg-pill">من الموقف</span>
      @endif
    </div>
  </div>
@empty
  <div class="wg-empty"><div class="ico"><i class="fa-solid fa-ticket"></i></div><b>لسه مفيش تذاكر</b>اختار موقف واحجز مقعدك من صفحة المواصلات بين المراكز.</div>
@endforelse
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
        if (box) box.textContent = 'مفيش اتصال بالشبكة الآن، بنعيد المحاولة.';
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
