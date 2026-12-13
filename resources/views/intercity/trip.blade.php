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
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('حجز مقعد') }}</bdi></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ __('من') }} {{ $trip->station?->shortLabel() }} {{ __('إلى') }} {{ $trip->route?->toStation?->shortLabel() }}</h1>
    <p class="wg-muted mb-0">
      {{ $trip->vehicle_type === 'turbo' ? __('ميكروباص تيربو') : __('ميكروباص عادي') }} · {{ \App\Support\Digits::ar((string) $trip->capacity) }} {{ __('مقعد') }} ·
      @if($en){{ $trip->seatsLeft() }} {{ $trip->seatsLeft() === 1 ? 'seat' : 'seats' }} left @elseفاضل <b>{{ \App\Support\Arabic::count($trip->seatsLeft(), 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا') }}</b>@endif · {{ __('التحرك') }} {{ $trip->departs_at ? \App\Support\Dates::dayLabel($trip->departs_at) . ' ' . \App\Support\Dates::time($trip->departs_at) : __('قريب') }}
    </p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.station', $trip->station) }}"><i class="fa-solid fa-arrow-right ms-1"></i>{{ __('رجوع للموقف') }}</a>
</div>

@if($existing)
  {{-- He is already on this car. Give him the booking itself, not one thin strip and a page of
       empty space under it. --}}
  <div class="wg-card p-4">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
      <div>
        <div class="h5 mb-1">{{ __('عندك حجز على العربية دي') }}</div>
        <div class="wg-muted">{{ __('الكابتن بيعرفك بكود الركوب وقت الطلوع.') }}</div>
      </div>
      <span class="wg-pill" data-s="ok">{{ __('مؤكد') }}</span>
    </div>
    <div class="wg-money-row d-flex justify-content-between"><span class="wg-muted">{{ __('المقعد') }}</span><b>{{ \App\Support\Digits::ar((string) $existing->seat_no) }}</b></div>
    <div class="wg-money-row d-flex justify-content-between"><span class="wg-muted">{{ __('كود الركوب') }}</span><b class="text-warning" dir="ltr">{{ $existing->boarding_code }}</b></div>
    <div class="wg-money-row d-flex justify-content-between"><span class="wg-muted">{{ __('التحرك') }}</span><b>{{ $trip->departs_at ? \App\Support\Dates::dayLabel($trip->departs_at) . ' · ' . \App\Support\Dates::time($trip->departs_at) : __('قريب') }}</b></div>
    <div class="wg-money-row d-flex justify-content-between"><span class="wg-muted">{{ __('من') }}</span><b>{{ $trip->station?->shortLabel() }}</b></div>
    <div class="wg-money-row d-flex justify-content-between"><span class="wg-muted">{{ __('إلى') }}</span><b>{{ $trip->route?->toStation?->shortLabel() }}</b></div>
    <div class="d-grid gap-2 mt-3">
      <a class="wg-btn-primary" href="{{ route('intercity.bookings') }}">{{ __('افتح التذكرة') }}</a>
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
@elseif($trip->seatsLeft() <= 0)
  {{-- A full car: the form could only fail, so it is replaced by the reason and a way out. --}}
  <div class="wg-card p-4 text-center">
    <div class="h5 mb-2">{{ __('العربية اتملت') }}</div>
    <p class="wg-muted mb-3">{{ __('كل المقاعد محجوزة على الرحلة دي. شوف عربية تانية من الموقف، أو جرّب بعد شوية.') }}</p>
    <a class="wg-btn-primary" href="{{ route('intercity.station', $trip->station) }}">{{ __('شوف عربيات تانية') }}</a>
  </div>
@else
    <form method="POST" action="{{ route('intercity.book', $trip) }}" id="bookForm" class="wg-card p-4 ds-seatgrid">
      @csrf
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
        /* The real microbus: driver plus two beside him, three rows of a single seat on the door
           side and a pair beside it, and a three-seat bench at the back. 14 sellable seats. */
        $numbers = array_keys($seatMap);
        $front = array_splice($numbers, 0, 2);
        $bench = count($numbers) > 3 ? array_splice($numbers, -3) : [];
        $middle = array_chunk($numbers, 3);
        $seatBtn = function ($no) use ($seatMap) {
            $state = ($seatMap[$no] ?? 'free') === 'taken' ? 'taken' : 'free';

            return [$no, $state];
        };
      @endphp
      <div class="ds-cabin" id="seatMap" data-trip="{{ $trip->id }}">
        <div class="ds-deck">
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
            <div class="ds-wall"></div>
          </div>

          <div class="ds-divider"></div>

          @foreach($middle as $i => $row)
            <div class="ds-row">
              @foreach($row as $idx => $no)
                @if($idx === 2)
                  <div class="ds-gap">@if($i === 0)<span>{{ __('ممر') }}</span>@endif</div>
                @endif
                @php [$no, $state] = $seatBtn($no); @endphp
                <button type="button" class="ds-seat wg-seat" data-seat="{{ $no }}" data-state="{{ $state }}"
                        @if($state === 'taken') disabled aria-label="{{ __('مقعد :n محجوز', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @else aria-label="{{ __('مقعد :n فاضي', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @endif>{{ \App\Support\Digits::ar((string) $no) }}</button>
              @endforeach
              <div class="ds-wall">@if($i === 0)<div class="ds-door">{{ __('الباب') }}</div>@endif</div>
            </div>
          @endforeach

          @if($bench)
            <div class="ds-row wide" style="margin-top:2px">
              @foreach(array_reverse($bench) as $no)
                @php [$no, $state] = $seatBtn($no); @endphp
                <button type="button" class="ds-seat wg-seat" data-seat="{{ $no }}" data-state="{{ $state }}"
                        @if($state === 'taken') disabled aria-label="{{ __('مقعد :n محجوز', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @else aria-label="{{ __('مقعد :n فاضي', ['n' => \App\Support\Digits::ar((string) $no)]) }}" @endif>{{ \App\Support\Digits::ar((string) $no) }}</button>
              @endforeach
              <div class="ds-wall"></div>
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
        @if($discount > 0)
          <div class="wg-money-row d-flex justify-content-between text-success"><span>{{ __('خصم العضوية') }} ({{ \App\Support\Digits::percent((int) $member->discount_pct) }})</span><b>- {{ $sym($discount) }} <bdi>{{ __('ج.م') }}</bdi></b></div>
        @endif
        <hr class="my-2">
        <div class="d-flex justify-content-between"><span>{{ __('الإجمالي') }}</span><b>{{ $sym($payable) }} <bdi>{{ __('ج.م') }}</bdi></b></div>
      </div>
      <div class="d-flex flex-column gap-2 mb-3">
        <div class="wg-inset p-3">
          <b>{{ __('العربون') }} {{ \App\Support\Digits::percent((int) $settings->intercity_deposit_pct) }} {{ __('من الإجمالي') }} — {{ $sym($deposit) }} <bdi>{{ __('ج.م') }}</bdi></b><br>
          <small class="wg-muted">{{ __('بيتدفع كاش للكابتن وقت الركوب، ومعاه الباقي') }} {{ $sym($payable - $deposit) }} {{ __('ج.م. بوابة الدفع لسه مش متوصلة، فمفيش دفع أونلاين في النسخة دي.') }}</small>
        </div>
      </div>
      <p class="small wg-muted">{{ __('الحجز من غير دفع أونلاين، فمفيش مبلغ بيتخصم منك. الإلغاء من طرفك قبل التحرك بيحرر المقعد، ولو الكابتن لغى الرحلة مفيش حاجة تترد لأنه ماتدفعش.') }}</p>
      @error('booking')<div class="wg-inline-err mt-2">{{ $message }}</div>@enderror

      <div class="ds-side">
        <div class="wg-card p-4 mb-3">
          <h2 class="h6 mb-2">{{ __('خط السير') }}</h2>
          {{-- Down the page, not across it: «الموقف الإقليمي الجديد بمدينة الخارجة» cannot fit in
               half a phone width, and across a row it printed on top of its own dot. --}}
          <ol class="wg-stops mb-0">
            @foreach($stops as $stop)
              <li><b>{{ $stop['name'] }}</b>@if((int) $stop['minutes'] > 0)<span class="small wg-muted"> · بعد {{ \App\Support\Digits::ar((string) (int) $stop['minutes']) }} دقيقة</span>@endif</li>
            @endforeach
          </ol>
        </div>
      </div>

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
