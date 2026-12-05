@extends('layouts.app')
@section('title', 'WAYGO | لوحة الكابتن')
@section('content')
{{-- Captain console: queue place, opening a car, boarding riders and the trip lifecycle. --}}
<div class="wg-eyebrow">WAYGO / كابتن الموقف</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ $currentTrip ? 'رحلتك الحالية' : 'الطابور والرحلات' }}</h1>
    <p class="wg-muted mb-0">{{ auth()->user()->captainKindLabel() }} · {{ auth()->user()->vehicle_details ?: 'بيانات المركبة من صفحة المركبة' }}</p>
  </div>
  <div class="d-flex gap-2">
    <a class="wg-btn-ghost" href="{{ route('captain.vehicle') }}"><i class="fa-solid fa-camera ms-1"></i> صور المركبة</a>
    <a class="wg-btn-ghost" href="{{ route('intercity.index') }}"><i class="fa-solid fa-map ms-1"></i> صفحة الركاب</a>
  </div>
</div>

@unless(auth()->user()->verification_status === 'approved')
  <div class="alert alert-warning">حسابك لسه في مراجعة الإدارة. تقدر تجهّز بيانات المركبة، وبعد الموافقة تفتح رحلات.</div>
@endunless

@if($currentTrip)
  <div class="wg-card p-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
      <div>
        <div class="h5 mb-1">{{ $currentTrip->station?->name_ar }} ← {{ $currentTrip->route?->toStation?->name_ar }}</div>
        <div class="small wg-muted">
          رحلة #{{ $currentTrip->id }} · {{ $currentTrip->vehicle_type === 'turbo' ? 'تيربو' : 'عادي' }} ·
          {{ $currentTrip->seats_taken }} / {{ $currentTrip->capacity }} مقعد
          @if($etaToEnd !== null) · باقي {{ $etaToEnd }} دقيقة للنهاية @endif
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        @if($currentTrip->status === 'boarding')
          <form method="POST" action="{{ route('captain.trips.depart', $currentTrip) }}">@csrf<button class="wg-btn-primary">تحرّكنا</button></form>
        @elseif($currentTrip->status === 'departed')
          <form method="POST" action="{{ route('captain.trips.arrive', $currentTrip) }}">@csrf<button class="wg-btn-primary">وصلنا</button></form>
        @endif
        <form method="POST" action="{{ route('captain.trips.cancel', $currentTrip) }}" data-confirm="إلغاء الرحلة يرد العربون لكل الركاب. متأكد؟" data-confirm-danger="1">@csrf
          <button class="wg-btn-ghost">إلغاء الرحلة</button>
        </form>
      </div>
    </div>

    <div class="table-responsive mb-3"><table class="table align-middle mb-0">
      <thead><tr><th>مقعد</th><th>الراكب</th><th>مكان الركوب</th><th>الحالة</th><th>الوقت المتوقع</th><th>كود الركوب</th></tr></thead>
      <tbody>
      @forelse($passengers as $row)
        @php $b = $row['booking']; @endphp
        <tr>
          <td><b>{{ $b->seat_no }}</b></td>
          <td>{{ $b->user?->name }}</td>
          <td class="small">{{ $b->pickup_kind === 'station' ? 'الموقف' : $b->pickup_label }}</td>
          <td><span class="wg-pill">{{ $b->status === 'boarded' ? 'ركب' : 'مؤكد' }}</span></td>
          <td class="small">{{ $row['eta'] === null ? '—' : $row['eta'] . ' دقيقة' }}</td>
          <td>
            @if($b->status === 'confirmed')
              <form method="POST" action="{{ route('captain.board', $b) }}" class="d-flex gap-1">@csrf
                <input class="wg-input form-control form-control-sm" name="code" placeholder="الكود" maxlength="8" style="max-width:110px" required>
                <button class="wg-btn-soft btn-sm">تأكيد</button>
              </form>
            @else
              <span class="small wg-muted">تم</span>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6"><div class="wg-empty py-3"><b>لسه مفيش حجوزات على العربية</b>الركاب بيحجزوا من صفحة الموقف.</div></td></tr>
      @endforelse
      </tbody>
    </table></div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <button class="wg-btn-soft" id="shareLoc" data-trip="{{ $currentTrip->id }}">
        <i class="fa-solid fa-location-arrow ms-1"></i> مشاركة موقعي مع الركاب
      </button>
      <span class="small wg-muted" id="locNote">المشاركة بتتوقف لوحدها بعد وصول الرحلة.</span>
    </div>
  </div>
@endif

@if(! $currentTrip)
  <div class="row g-3">
    <div class="col-lg-6">
      <div class="wg-card p-4 h-100">
        <h2 class="h6 mb-2">طابور المواقف</h2>
        @if($queue->isEmpty())
          <p class="small wg-muted">انت مش في طابور. اختار موقف وسجّل، ولما يجي دورك اضغط «دوري».</p>
        @else
          <div class="d-flex flex-column gap-2 mb-2">
            @foreach($queue as $entry)
              <div class="wg-inset p-2 d-flex justify-content-between align-items-center">
                <div>
                  <b>{{ $entry->station?->name_ar }}</b>
                  <div class="small wg-muted">
                    {{ $entry->status === 'current' ? 'الدور عليك الآن' : 'في الانتظار' }}
                  </div>
                </div>
                <div class="d-flex gap-1">
                  @if($entry->status === 'waiting')
                    <form method="POST" action="{{ route('captain.queue.claim', $entry->station) }}">@csrf<button class="wg-btn-primary btn-sm">دوري</button></form>
                    <form method="POST" action="{{ route('captain.queue.leave', $entry) }}">@csrf<button class="wg-btn-ghost btn-sm">خروج</button></form>
                  @else
                    <span class="wg-badge-gold">جاهز</span>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif

        <div class="d-flex flex-wrap gap-2">
          @foreach($stations as $station)
            <form method="POST" action="{{ route('captain.queue.join', $station) }}">@csrf
              <button class="wg-btn-ghost btn-sm">{{ $station->name_ar }}</button>
            </form>
          @endforeach
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="wg-card p-4 h-100">
        <h2 class="h6 mb-2">افتح رحلة</h2>
        @if($queue->where('status', 'current')->isEmpty())
          <p class="small wg-muted">لازم يكون الدور عليك عشان تفتح رحلة. ده بيمنع إن كابتنين يفتحوا نفس العربية في نفس اللحظة.</p>
        @else
          @php $currentEntry = $queue->where('status', 'current')->first(); @endphp
          <form method="POST" action="{{ route('captain.trips.open') }}">@csrf
            <input type="hidden" name="station_id" value="{{ $currentEntry->station_id }}">
            <div class="mb-2"><label class="small wg-muted">الخط</label>
              <select class="form-select" name="route_id" required>
                @foreach($routes->where('from_station_id', $currentEntry->station_id) as $route)
                  <option value="{{ $route->id }}">إلى {{ $route->toStation?->name_ar }} — {{ number_format((float) $route->seat_price_egp, 0) }} ج.م للمقعد</option>
                @endforeach
              </select>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6"><label class="small wg-muted">نوع العربية</label>
                <select class="form-select" name="vehicle_type"><option value="regular">عادي</option><option value="turbo">تيربو</option></select>
              </div>
              <div class="col-6"><label class="small wg-muted">عدد المقاعد</label>
                <input class="form-control" type="number" name="capacity" min="1" max="20" value="{{ auth()->user()->vehicle_capacity ?: 14 }}" required>
              </div>
            </div>
            <div class="mb-2"><label class="small wg-muted">وقت التحرك المتوقع</label>
              <input class="form-control" type="datetime-local" name="departs_at" value="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}">
            </div>
            <button class="wg-btn-primary w-100">فتح العربية للحجز</button>
          </form>
        @endif
      </div>
    </div>
  </div>
@endif

@if($todayTrips->isNotEmpty())
  <h2 class="h6 mt-4 mb-2">رحلاتك النهاردة</h2>
  <div class="wg-card p-0"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>الخط</th><th>الحالة</th><th>المقاعد</th><th>التحرك</th></tr></thead>
    <tbody>
    @foreach($todayTrips as $trip)
      <tr>
        <td>{{ $trip->id }}</td>
        <td>{{ $trip->station?->name_ar }} ← {{ $trip->route?->toStation?->name_ar }}</td>
        <td><span class="wg-pill">{{ ['scheduled' => 'مجدولة', 'boarding' => 'في الموقف', 'departed' => 'في الطريق', 'arrived' => 'وصلت', 'cancelled' => 'ملغاة'][$trip->status] ?? $trip->status }}</span></td>
        <td>{{ $trip->seats_taken }} / {{ $trip->capacity }}</td>
        <td class="small">{{ $trip->departs_at?->format('H:i') ?? '—' }}</td>
      </tr>
    @endforeach
    </tbody>
  </table></div></div>
@endif
@endsection
@section('scripts')
@if($currentTrip)
<script>
(function () {
  var btn = document.getElementById('shareLoc');
  var note = document.getElementById('locNote');
  if (!btn || !navigator.geolocation) { if (note) note.textContent = 'المتصفح مش بيدعم تحديد الموقع.'; return; }
  var timer = null;
  var interval = 20000; // the server answers with the interval it wants next
  var on = false;

  function send(force) {
    navigator.geolocation.getCurrentPosition(function (pos) {
      fetch('/captain/trips/' + btn.dataset.trip + '/location', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
        body: JSON.stringify({ lat: pos.coords.latitude, lng: pos.coords.longitude, force: !!force })
      }).then(function (r) { return r.json(); }).then(function (d) {
        if (!d.interval) { stop('الرحلة خلصت، المشاركة اتوقفت.'); return; }
        interval = d.interval * 1000;
        note.textContent = 'بنشارك موقعك كل ' + d.interval + ' ثانية' + (d.eta !== null ? ' · باقي ' + d.eta + ' دقيقة للنهاية' : '');
      }).catch(function () { note.textContent = 'الشبكة ضعيفة، هنعيد المحاولة.'; });
    }, function () { note.textContent = 'مفيش إذن موقع، المشاركة متوقفة.'; stop(); }, { timeout: 8000, maximumAge: 5000 });
  }

  function loop() {
    if (!on) return;
    if (!document.hidden) send(false);
    timer = setTimeout(loop, interval);
  }
  function stop(msg) { on = false; clearTimeout(timer); if (msg) note.textContent = msg; btn.textContent = 'مشاركة موقعي مع الركاب'; }
  btn.addEventListener('click', function () {
    on = !on;
    if (on) { btn.textContent = 'إيقاف المشاركة'; send(true); loop(); }
    else { stop('المشاركة اتوقفت.'); }
  });
})();
</script>
@endif
@endsection
