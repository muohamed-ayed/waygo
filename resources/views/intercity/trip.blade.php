@extends('layouts.app')
@section('title', 'WAYGO | حجز مقعد')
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
@php $sym = fn ($n) => number_format((float) $n, 2); @endphp
<div class="wg-eyebrow">WAYGO / حجز مقعد</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ $trip->station?->name_ar }} ← {{ $trip->route?->toStation?->name_ar }}</h1>
    <p class="wg-muted mb-0">
      {{ $trip->vehicle_type === 'turbo' ? 'ميكروباص تيربو' : 'ميكروباص عادي' }} · {{ $trip->capacity }} مقعد ·
      فاضل <b>{{ $trip->seatsLeft() }}</b> · التحرك {{ $trip->departs_at ? \App\Support\Dates::dayLabel($trip->departs_at) . ' ' . \App\Support\Dates::time($trip->departs_at) : 'قريب' }}
    </p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.station', $trip->station) }}"><i class="fa-solid fa-arrow-right ms-1"></i> رجوع للموقف</a>
</div>

@if($existing)
  <div class="wg-card p-4">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <div class="h5 mb-1">عندك حجز على العربية دي</div>
        <div class="wg-muted">مقعد <b>{{ $existing->seat_no }}</b> · كود الركوب <b class="text-warning">{{ $existing->boarding_code }}</b></div>
      </div>
      <a class="wg-btn-primary" href="{{ route('intercity.bookings') }}">افتح التذكرة</a>
    </div>
    @if($offer && $offer->status === 'accepted')
      <div class="small wg-muted mt-2">السعر المتفق عليه على الرحلة دي: <b class="text-success">{{ number_format((float) $offer->final_egp, 0) }} ج.م</b></div>
    @endif
  </div>
@elseif($trip->status === 'departed')
  {{-- The captain already pulled out. The form could only fail, and a rider who reloads deserves
       the reason instead of a seat map that no longer books anything. --}}
  <div class="wg-card p-4 text-center">
    <div class="h5 mb-2">الرحلة اتحركت</div>
    <p class="wg-muted mb-3">العربية سابت الموقف الساعة {{ $trip->departs_at?->format('H:i') }}. شوف عربية تانية على نفس الخط.</p>
    <a class="wg-btn-primary" href="{{ route('intercity.station', $trip->station) }}">شوف عربيات تانية</a>
  </div>
@elseif($trip->seatsLeft() <= 0)
  {{-- A full car: the form could only fail, so it is replaced by the reason and a way out. --}}
  <div class="wg-card p-4 text-center">
    <div class="h5 mb-2">العربية اتملت</div>
    <p class="wg-muted mb-3">كل المقاعد محجوزة على الرحلة دي. شوف عربية تانية من الموقف، أو جرّب بعد شوية.</p>
    <a class="wg-btn-primary" href="{{ route('intercity.station', $trip->station) }}">شوف عربيات تانية</a>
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

      <h2 class="h6 mb-2">1) اختار مقعدك</h2>
      <div class="wg-seats mb-3" id="seatMap" data-trip="{{ $trip->id }}">
        <div class="wg-seat-front"><i class="fa-solid fa-car"></i> مقدمة العربية</div>
        @foreach($seatMap as $number => $state)
          <button type="button" class="wg-seat" data-seat="{{ $number }}" data-state="{{ $state === 'taken' ? 'taken' : 'free' }}"
                  @if($state === 'taken') disabled aria-label="مقعد {{ $number }} محجوز" @else aria-label="مقعد {{ $number }} فاضي" @endif>{{ $number }}</button>
          @if($number % 4 === 2)<div class="wg-seat-aisle" aria-hidden="true"></div>@endif
        @endforeach
      </div>
      <div class="small wg-muted mb-3" id="seatNote">المقاعد المشطوبة محجوزة. اختيارك بيتمسك لحظيًا، ولو حد سبقك بلحظة هتلاقي رسالة واضحة.</div>

      <h2 class="h6 mb-2">2) هتركب منين؟</h2>
      <div class="d-flex flex-column gap-2 mb-2">
        <label class="wg-inset p-3 d-flex gap-2 align-items-start">
          <input type="radio" name="pickup_kind" value="station" checked class="mt-1">
          <span><b>من الموقف</b><br><small class="wg-muted">أروح الموقف بنفسي. هيتوصلك تنبيه لما العربية تكون على وشك التحرك.</small></span>
        </label>
        @if(count($pickupPoints))
        <label class="wg-inset p-3 d-flex gap-2 align-items-start">
          <input type="radio" name="pickup_kind" value="route_point" class="mt-1">
          <span class="flex-fill"><b>من نقطة على الطريق</b><br><small class="wg-muted">الكابتن يمر عليك في الترتيب. هيتوصلك وقت الوصول المتوقع.</small>
            <select class="form-select mt-2" id="pickupSelect" disabled>
              <option value="">اختار النقطة</option>
              @foreach($pickupPoints as $index => $point)
                <option value="{{ $point['name'] }}" data-lat="{{ $point['lat'] }}" data-lng="{{ $point['lng'] }}" data-seq="{{ $index + 1 }}">{{ $point['name'] }} — بعد {{ $point['minutes'] }} دقيقة</option>
              @endforeach
            </select>
          </span>
        </label>
        @endif
      </div>
      <button type="button" class="wg-btn-soft btn-sm mb-3" id="locateBtn"><i class="fa-solid fa-location-crosshairs ms-1"></i> حدد موقعي واختار نوع الركوب تلقائيًا</button>
      <div class="small wg-muted mb-3" id="locateNote"></div>

      <h2 class="h6 mb-2">3) الدفع</h2>
      <div class="wg-inset p-3 mb-3">
        <div class="wg-money-row d-flex justify-content-between"><span>{{ $offer && $offer->status === 'accepted' ? 'سعر متفق عليه' : 'سعر المقعد' }}</span><b>{{ $sym($seatPrice) }} ج.م</b></div>
        <div class="wg-money-row d-flex justify-content-between"><span>رسوم الحجز</span><b>{{ $sym($trip->booking_fee_egp) }} ج.م</b></div>
        @if($discount > 0)
          <div class="wg-money-row d-flex justify-content-between text-success"><span>خصم العضوية ({{ (int) $member->discount_pct }}%)</span><b>- {{ $sym($discount) }} ج.م</b></div>
        @endif
        <hr class="my-2">
        <div class="d-flex justify-content-between"><span>الإجمالي</span><b>{{ $sym($payable) }} ج.م</b></div>
        <div class="d-flex justify-content-between text-warning"><span>تدفع دلوقتي (عربون {{ (int) $settings->intercity_deposit_pct }}%)</span><b>{{ $sym($deposit) }} ج.م</b></div>
        <div class="d-flex justify-content-between small wg-muted"><span>الباقي كاش للكابتن</span><span>{{ $sym($payable - $deposit) }} ج.م</span></div>
      </div>
      <p class="small wg-muted">الدفع تجريبي في النسخة الحالية. الإلغاء من طرفك قبل التحرك بيحرر المقعد، والعربون غير مسترد؛ لو الكابتن لغى الرحلة العربون يترد بالكامل.</p>
      <button class="wg-btn-primary w-100" type="submit" id="submitBtn">تأكيد الحجز</button>
      @error('booking')<div class="wg-inline-err mt-2">{{ $message }}</div>@enderror
    </form>

    {{-- Price negotiation: only on a line with an admin band, and only one offer per rider. --}}
    @if($negotiationOn && $band)
      <div class="wg-card p-4 mt-3" id="wg-offer">
        <h2 class="h6 mb-2">السوم على السعر</h2>
        <p class="small wg-muted mb-2">الخط ده بيقبل سوم بين {{ number_format($band['min'], 0) }} و {{ number_format($band['max'], 0) }} ج.م. الرد بيجي مرة واحدة، والسعر اللي بيتفق عليه بيتثبت ومش بيتغير بعد الحجز.</p>

        @error('offered_egp')<div class="wg-inline-err mb-2">{{ $message }}</div>@enderror

        @if(! $offer)
          <form method="POST" action="{{ route('intercity.offer', $trip) }}" class="d-flex gap-2 align-items-end">
            @csrf
            <div class="flex-grow-1">
              <label class="small wg-muted" for="offeredEgp">عرضك بالسعر (ج.م)</label>
              {{-- type=text, not number: an Arabic keyboard types ٩٨ and a number input silently
                   refuses it in WebKit. The digits are normalised in the page and again on the server. --}}
              <input class="form-control mt-1" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="4"
                     autocomplete="off" name="offered_egp" id="offeredEgp" data-digits
                     value="{{ (int) $band['min'] }}" required>
            </div>
            <button class="wg-btn-soft" type="submit">ابعت العرض</button>
          </form>
        @elseif($offer->status === 'pending')
          <div class="wg-inset p-3 small">عرضك {{ $sym($offer->offered_egp) }} ج.م مستني رد الكابتن.</div>
        @elseif($offer->status === 'countered')
          <div class="wg-inset p-3 small mb-2">الكابتن رد بـ <b>{{ $sym($offer->counter_egp) }} ج.م</b> بدل {{ $sym($offer->offered_egp) }} ج.م.</div>
          <div class="d-flex gap-2">
            <form method="POST" action="{{ route('intercity.offer.accept', $offer) }}">@csrf<button class="wg-btn-primary btn-sm">اقبل السعر</button></form>
            <form method="POST" action="{{ route('intercity.offer.decline', $offer) }}">@csrf<button class="wg-btn-ghost btn-sm">ارفض</button></form>
          </div>
        @elseif($offer->status === 'accepted')
          <div class="wg-inset p-3 small text-success">اتفقنا على <b>{{ $sym($offer->final_egp) }} ج.م</b> للمقعد. السعر مثبت.</div>
        @else
          <div class="wg-inset p-3 small">العرض اترفض. تقدر تحجز بالسعر الرسمي {{ $sym($trip->seat_price_egp) }} ج.م.</div>
        @endif
      </div>
    @endif
  </div>
  <div class="col-lg-5">
    <div class="wg-card p-4 mb-3">
      <h2 class="h6 mb-2">خط السير</h2>
      <ol class="wg-steps mb-0">
        @foreach($stops as $stop)
          <li class="wg-step"><span class="wg-dot"></span><div><b>{{ $stop['name'] }}</b><div class="small wg-muted">بعد {{ $stop['minutes'] }} دقيقة من البداية</div></div></li>
        @endforeach
      </ol>
    </div>
    @if($member)
      <div class="wg-card p-3"><i class="fa-solid fa-id-card ms-1 text-warning"></i> كارت العضوية شغّال — خصم {{ (int) $member->discount_pct }}% على رسوم الحجز.</div>
    @else
      <div class="wg-card p-3"><i class="fa-solid fa-id-card ms-1"></i> عايز خصم على الرسوم؟ <a href="{{ route('membership.show') }}">اعمل كارت العضوية</a>.</div>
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

  var select = document.getElementById('pickupSelect');
  var kindRadios = document.querySelectorAll('input[name="pickup_kind"]');
  var lat = document.getElementById('pickupLat');
  var lng = document.getElementById('pickupLng');
  var seq = document.getElementById('pickupSeq');

  function syncPickup() {
    var kind = document.querySelector('input[name="pickup_kind"]:checked').value;
    if (select) select.disabled = kind !== 'route_point';
    if (kind === 'station') { lat.value = ''; lng.value = ''; seq.value = 0; }
    else if (select && select.selectedOptions[0]) {
      var o = select.selectedOptions[0];
      lat.value = o.dataset.lat || ''; lng.value = o.dataset.lng || ''; seq.value = o.dataset.seq || 0;
    }
  }
  kindRadios.forEach(function (r) { r.addEventListener('change', syncPickup); });
  if (select) select.addEventListener('change', syncPickup);

  // The rider's own position decides whether he is a station boarder or a route-point rider.
  var locateBtn = document.getElementById('locateBtn');
  var note = document.getElementById('locateNote');
  if (locateBtn) locateBtn.addEventListener('click', function () {
    if (!navigator.geolocation) { note.textContent = 'المتصفح مش بيدعم تحديد الموقع.'; return; }
    note.textContent = 'بنجيب موقعك...';
    navigator.geolocation.getCurrentPosition(function (pos) {
      note.textContent = 'تم تحديد موقعك. لو بعيد عن الخط هنحجزك كراكب موقف تلقائيًا.';
      document.getElementById('bookForm').insertAdjacentHTML('beforeend',
        '<input type="hidden" name="rider_lat" value="' + pos.coords.latitude + '"><input type="hidden" name="rider_lng" value="' + pos.coords.longitude + '">');
    }, function () { note.textContent = 'مفيش إذن موقع — عادي، اختار الموقف أو النقطة يدويًا.'; }, { timeout: 8000 });
  });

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
