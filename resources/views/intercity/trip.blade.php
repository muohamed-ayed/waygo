@extends('layouts.app')
@section('title', 'WAYGO | ' . __('حجز مقعد'))
@push('styles')
<style>
/* Seat map: two seats, aisle, two seats - the same layout as the real microbus. */
.wg-seats{display:grid;grid-template-columns:repeat(2,minmax(44px,1fr)) 22px repeat(2,minmax(44px,1fr));gap:8px;max-width:340px}
.wg-seat{border:1px solid var(--line);border-radius:12px;background:var(--inset,rgba(255,255,255,.03));color:inherit;padding:10px 0;font-weight:700;min-height:46px;transition:.15s}
.wg-seat[data-state="free"]:hover{border-color:#c9a227;transform:translateY(-1px)}
.wg-seat[data-state="taken"]{opacity:.35;cursor:not-allowed;text-decoration:line-through}
.wg-seat[data-state="picked"]{background:#c9a227;border-color:#c9a227;color:#141414}
.wg-seat-aisle{width:22px}
.wg-seat-front{grid-column:1 / -1;text-align:center;font-size:.8rem;opacity:.6}
</style>
@endpush
@section('content')
@php $sym = fn ($n) => \App\Support\Digits::ar(number_format((float) $n, 2)); @endphp
<div class="wg-eyebrow">WAYGO / {{ __('حجز مقعد') }}</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ $trip->station?->name_ar }} ← {{ $trip->route?->toStation?->name_ar }}</h1>
    <p class="wg-muted mb-0">
      {{ $trip->vehicle_type === 'turbo' ? 'ميكروباص تيربو' : 'ميكروباص عادي' }} · {{ $trip->capacity }} مقعد ·
      فاضل <b>{{ $trip->seatsLeft() }}</b> · التحرك {{ $trip->departs_at ? \App\Support\Dates::dayLabel($trip->departs_at) . ' ' . \App\Support\Dates::time($trip->departs_at) : 'قريب' }}
    </p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.station', $trip->station) }}"><i class="fa-solid fa-arrow-right ms-1"></i>{{ __('رجوع للموقف') }}</a>
</div>

@if($existing)
  <div class="wg-card p-4">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <div class="h5 mb-1">{{ __('عندك حجز على العربية دي') }}</div>
        <div class="wg-muted">{{ __('مقعد') }}<b>{{ $existing->seat_no }}</b>{{ __('· كود الركوب') }}<b class="text-warning">{{ $existing->boarding_code }}</b></div>
      </div>
      <a class="wg-btn-primary" href="{{ route('intercity.bookings') }}">{{ __('افتح التذكرة') }}</a>
    </div>
  </div>
@elseif($trip->status === 'departed')
  {{-- The captain already pulled out. The form could only fail, and a rider who reloads deserves
       the reason instead of a seat map that no longer books anything. --}}
  <div class="wg-card p-4 text-center">
    <div class="h5 mb-2">{{ __('الرحلة اتحركت') }}</div>
    <p class="wg-muted mb-3">العربية سابت الموقف الساعة {{ $trip->departs_at?->format('H:i') }}. شوف عربية تانية على نفس الخط.</p>
    <a class="wg-btn-primary" href="{{ route('intercity.station', $trip->station) }}">{{ __('شوف عربيات تانية') }}</a>
  </div>
@elseif($trip->seatsLeft() <= 0)
  {{-- A full car: the form could only fail, so it is replaced by the reason and a way out. --}}
  <div class="wg-card p-4 text-center">
    <div class="h5 mb-2">{{ __('العربية اتملت') }}</div>
    <p class="wg-muted mb-3">{{ __('كل المقاعد محجوزة على الرحلة دي. شوف عربية تانية من الموقف، أو جرّب بعد شوية.') }}</p>
    <a class="wg-btn-primary" href="{{ route('intercity.station', $trip->station) }}">{{ __('شوف عربيات تانية') }}</a>
  </div>
@else
<div class="row g-3">
  <div class="col-lg-7">
    <form method="POST" action="{{ route('intercity.book', $trip) }}" id="bookForm" class="wg-card p-4">
      @csrf
      <input type="hidden" name="seat_no" id="seatNo" value="">
      <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
      <input type="hidden" name="pickup_lat" id="pickupLat">
      <input type="hidden" name="pickup_lng" id="pickupLng">
      <input type="hidden" name="pickup_sequence" id="pickupSeq" value="0">

      <h2 class="h6 mb-2">{{ __('1) اختار مقعدك') }}</h2>
      <div class="wg-seats mb-3" id="seatMap" data-trip="{{ $trip->id }}">
        <div class="wg-seat-front"><i class="fa-solid fa-car"></i>{{ __('مقدمة العربية') }}</div>
        @foreach($seatMap as $number => $state)
          <button type="button" class="wg-seat" data-seat="{{ $number }}" data-state="{{ $state === 'taken' ? 'taken' : 'free' }}"
                  @if($state === 'taken') disabled aria-label="مقعد {{ $number }} محجوز" @else aria-label="مقعد {{ $number }} فاضي" @endif>{{ $number }}</button>
          @if($number % 4 === 2)<div class="wg-seat-aisle" aria-hidden="true"></div>@endif
        @endforeach
      </div>
      <div class="small wg-muted mb-3" id="seatNote">{{ __('المقاعد المشطوبة محجوزة. اختيارك بيتمسك لحظيًا، ولو حد سبقك بلحظة هتلاقي رسالة واضحة.') }}</div>

      <input type="hidden" name="pickup_kind" value="station">
      <div class="wg-inset p-3 mb-3 small wg-muted"><i class="fa-solid fa-location-dot ms-1"></i> {{ __('هتركب منين؟ بتختارها بعد الدفع: من الموقف أو من نقطة على الطريق.') }}</div>

      <h2 class="h6 mb-2">{{ __('2) الدفع') }}</h2>
      <div class="wg-inset p-3 mb-3">
        <div class="wg-money-row d-flex justify-content-between"><span>{{ __('سعر المقعد') }}</span><b>{{ $sym($seatPrice) }} {{ __('ج.م') }}</b></div>
        <div class="wg-money-row d-flex justify-content-between"><span>{{ __('رسوم الحجز') }}</span><b>{{ $sym($trip->booking_fee_egp) }} {{ __('ج.م') }}</b></div>
        @if($discount > 0)
          <div class="wg-money-row d-flex justify-content-between text-success"><span>{{ __('خصم العضوية') }} ({{ (int) $member->discount_pct }}%)</span><b>- {{ $sym($discount) }} {{ __('ج.م') }}</b></div>
        @endif
        <hr class="my-2">
        <div class="d-flex justify-content-between"><span>{{ __('الإجمالي') }}</span><b>{{ $sym($payable) }} {{ __('ج.م') }}</b></div>
      </div>
      <div class="d-flex flex-column gap-2 mb-3">
        <label class="wg-inset p-3 d-flex gap-2 align-items-start">
          <input type="radio" name="pay_mode" value="deposit" checked class="mt-1">
          <span><b>{{ __('عربون') }} {{ (int) $settings->intercity_deposit_pct }}% — {{ $sym($deposit) }} {{ __('ج.م') }}</b><br>
            <small class="wg-muted">{{ __('تدفع نص الأجرة دلوقتي، والباقي') }} {{ $sym($payable - $deposit) }} {{ __('ج.م كاش للكابتن.') }}</small></span>
        </label>
        <label class="wg-inset p-3 d-flex gap-2 align-items-start">
          <input type="radio" name="pay_mode" value="full" class="mt-1">
          <span><b>{{ __('دفع كامل') }} — {{ $sym($payable) }} {{ __('ج.م') }}</b><br>
            <small class="wg-muted">{{ __('تدفع الأجرة كلها دلوقتي، ومفيش باقي على الكابتن.') }}</small></span>
        </label>
      </div>
      <p class="small wg-muted">{{ __('الدفع تجريبي في النسخة الحالية. الإلغاء من طرفك قبل التحرك بيحرر المقعد، والعربون غير مسترد؛ لو الكابتن لغى الرحلة العربون يترد بالكامل.') }}</p>
      <button class="wg-btn-primary w-100" type="submit" id="submitBtn">{{ __('ادفع واحجز المقعد') }}</button>
      @error('booking')<div class="wg-inline-err mt-2">{{ $message }}</div>@enderror
    </form>
  </div>
  <div class="col-lg-5">
    <div class="wg-card p-4 mb-3">
      <h2 class="h6 mb-2">{{ __('خط السير') }}</h2>
      <ol class="wg-steps mb-0">
        @foreach($stops as $stop)
          <li class="wg-step"><span class="wg-dot"></span><div><b>{{ $stop['name'] }}</b><div class="small wg-muted">بعد {{ $stop['minutes'] }} دقيقة من البداية</div></div></li>
        @endforeach
      </ol>
    </div>
    @if($member)
      <div class="wg-card p-3"><i class="fa-solid fa-id-card ms-1 text-warning"></i> كارت العضوية شغّال — خصم {{ (int) $member->discount_pct }}% على رسوم الحجز.</div>
    @else
      <div class="wg-card p-3"><i class="fa-solid fa-id-card ms-1"></i>{{ __('عايز خصم على الرسوم؟') }}<a href="{{ route('membership.show') }}">{{ __('اعمل كارت العضوية') }}</a>.</div>
    @endif
  </div>
</div>
@endif
@endsection
@section('scripts')
@unless($existing)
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
