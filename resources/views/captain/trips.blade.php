@extends('layouts.app')
@section('title', 'WAYGO | ' . __('لوحة الكابتن'))
@section('content')
{{-- Captain console: queue place, opening a car, boarding riders and the trip lifecycle. --}}
<div class="wg-eyebrow">{{ __('WAYGO / كابتن الموقف') }}</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ $currentTrip ? 'رحلتك الحالية' : 'الطابور والرحلات' }}</h1>
    <p class="wg-muted mb-0">{{ __(auth()->user()->captainKindLabel()) }} · {{ auth()->user()->vehicle_details ?: __('بيانات المركبة من صفحة المركبة') }}</p>
  </div>
  <div class="d-flex gap-2">
    <a class="wg-btn-ghost" href="{{ route('captain.vehicle') }}"><i class="fa-solid fa-camera ms-1"></i>{{ __('صور المركبة') }}</a>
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
        {{-- Booked first, capacity second, and the pair pinned left to right: in an RTL line a
             bare "0 / 15" reads as 15 / 0, so a captain with an empty car reads it as full. --}}
        <div class="small wg-muted">
          رحلة #{{ $currentTrip->id }} · {{ $currentTrip->vehicle_type === 'turbo' ? 'تيربو' : 'عادي' }} ·
          {{ __('محجوز') }} <b dir="ltr">{{ number_format((float) $currentTrip->seats_taken) }} / {{ number_format((float) $currentTrip->capacity) }}</b> مقعد
        </div>
        <div class="small wg-muted">
          @if($etaToEnd !== null) باقي {{ number_format((float) $etaToEnd) }} دقيقة للنهاية @else وقت التحرك {{ ($currentTrip->departed_at ?? $currentTrip->departs_at) ? \App\Support\Dates::time($currentTrip->departed_at ?? $currentTrip->departs_at) : __('بدون وقت') }} @endif
        </div>
        @if($currentTrip->status === 'boarding')
          <div class="small mt-1">
            @if((int) $currentTrip->seats_taken < 1)
              <span class="wg-pill">العربية لسه فاضية — ضيف الركاب الأول وبعدها «تحرّكنا».</span>
            @elseif($currentTrip->seatsLeft() > 0)
              <span class="wg-muted">فاضل {{ \App\Support\Arabic::count($currentTrip->seatsLeft(), 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا') }} — تقدر تضيف ركاب قبل ما تتحرك.</span>
            @endif
          </div>
        @endif
      </div>
      <div class="d-flex flex-wrap gap-2">
        @if($currentTrip->status === 'boarding')
          {{-- An empty car has nothing to move: the press used to close the trip and leave him
               unable to add the riders who were standing at the stand. --}}
          <form method="POST" action="{{ route('captain.trips.depart', $currentTrip) }}">@csrf
            <button class="wg-btn-primary" @disabled((int) $currentTrip->seats_taken < 1) title="{{ (int) $currentTrip->seats_taken < 1 ? __('العربية فاضية') : '' }}">{{ __('تحرّكنا') }}</button>
          </form>
        @elseif($currentTrip->status === 'departed')
          <form method="POST" action="{{ route('captain.trips.arrive', $currentTrip) }}">@csrf<button class="wg-btn-primary">{{ __('وصلنا') }}</button></form>
        @endif
        <form method="POST" action="{{ route('captain.trips.cancel', $currentTrip) }}" data-confirm="إلغاء الرحلة بيلغي حجوزات كل الركاب عليها. متأكد؟" data-confirm-danger="1">@csrf
          <button class="wg-btn-ghost">{{ __('إلغاء الرحلة') }}</button>
        </form>
      </div>
    </div>

    @php $departConfirm = session('depart_confirm'); @endphp
    @if($departConfirm && (int) ($departConfirm['trip_id'] ?? 0) === (int) $currentTrip->id)
      {{-- He pressed «تحرّكنا» on a car that still has room. The question carries the numbers, and
           the clock only starts on his second, explicit press. --}}
      <div class="wg-inset p-3 mb-3" role="alert">
        <b>العربية فيها {{ \App\Support\Digits::ar((string) $departConfirm['taken']) }} من {{ \App\Support\Digits::ar((string) $departConfirm['capacity']) }} مقعد — فاضل {{ \App\Support\Arabic::count((int) $departConfirm['left'], 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا') }}.</b>
        <div class="small wg-muted mt-1">لو سجّلت التحرك دلوقتي، الرحلة تتحول «في الطريق» ومحدش يقدر يحجز عليها من الموقع. اللي هيركب في الطريق تقدر تضيفه من كارت «ضيف راكب» تحت.</div>
        <div class="d-flex flex-wrap gap-2 mt-2">
          <form method="POST" action="{{ route('captain.trips.depart', $currentTrip) }}">@csrf
            <input type="hidden" name="confirmed" value="1">
            <button class="wg-btn-primary btn-sm">أيوه، اتحركنا</button>
          </form>
          <a class="wg-btn-ghost btn-sm" href="{{ route('captain.trips') }}">لسه، هكمّل تحميل</a>
        </div>
      </div>
    @endif

    @if($currentTrip->status === 'boarding')
      {{-- The rider shows a square on his ticket and the captain photographs it: the seat is marked
           boarded without anyone reading a code out loud. Typing the code stays right underneath. --}}
      <div class="ds-card mb-3" style="padding:14px" id="scanCard">
        <b><i class="fa-solid fa-camera ms-1"></i> {{ __('امسح كود الراكب') }}</b>
        <div class="small wg-muted mt-1">{{ __('صوّر المربع اللي على تليفون الراكب وهو بيعتبرها.') }}</div>
        <button type="button" class="wg-btn-soft btn-sm mt-2" id="scanStart">{{ __('افتح الكاميرا') }}</button>
        <video id="scanVideo" playsinline muted style="display:none;width:100%;max-width:300px;border-radius:12px;margin-top:10px;background:#000"></video>
        <div class="small mt-2" id="scanNote"></div>
        <form method="POST" action="{{ route('captain.scan', $currentTrip) }}" id="scanForm">@csrf
          <input type="hidden" name="token" id="scanToken">
        </form>
      </div>
    @endif

    @php
      // Where the riders who are not at the station are standing, on the line this car drives.
      $pickupPoints = collect($passengers)->map(fn ($r) => $r['booking'])
        ->filter(fn ($b) => $b->pickup_kind === 'route_point' && $b->pickup_lat && $b->pickup_lng)
        ->map(fn ($b) => [
          'lat' => (float) $b->pickup_lat,
          'lng' => (float) $b->pickup_lng,
          'name' => $b->user?->name,
          'label' => $b->pickup_label,
        ])->values();
      $tripShape = $currentTrip->route?->geometry ? json_decode($currentTrip->route->geometry, true) : null;
    @endphp
    @if($pickupPoints->count())
      <div class="wg-card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <b><i class="fa-solid fa-location-dot ms-1"></i> مستنيين على الطريق</b>
          <span class="small wg-muted">{{ number_format((float) $pickupPoints->count()) }} نقطة</span>
        </div>
        {{-- Capped: the shipped tiles cover one band of the governorate, and a 1300px-wide strip
               would ask for ground that was never seeded and show the page behind it. --}}
        <div id="capMap" style="height:300px;max-width:760px;border-radius:14px;overflow:hidden;border:1px solid var(--line)"></div>
        <div class="small wg-muted mt-2">النقط دي على خط سيرك، بتعدي عليها في طريقك — مش محتاجة موافقة.</div>
      </div>
    @endif

    @if(in_array($currentTrip->status, ['boarding', 'departed'], true))
      {{-- Most of the load is loaded at the stand, not booked on the site: he fills the car himself
           and the seats land on the same counter as the bookings. --}}
      <div class="wg-card p-3 mb-3" id="addRider">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <b><i class="fa-solid fa-user-plus ms-1"></i> {{ __('ضيف راكب ركب من الموقف') }}</b>
            <div class="small wg-muted">{{ __('اللي ركب معاك ومحجزش من الموقع: اكتب اسمه وعدد المقاعد، والفلوس كاش في إيدك.') }}</div>
          </div>
          <span class="small wg-muted">محجوز <b dir="ltr">{{ number_format((float) $currentTrip->seats_taken) }} / {{ number_format((float) $currentTrip->capacity) }}</b></span>
        </div>
        @if($currentTrip->seatsLeft() > 0)
          <form method="POST" action="{{ route('captain.trips.passenger.add', $currentTrip) }}" class="row g-2 mt-1 align-items-end">
            @csrf
            <div class="col-12 col-md-4">
              <label class="small wg-muted" for="riderName">{{ __('اسم الراكب') }}</label>
              <input id="riderName" name="name" class="form-control form-control-sm" maxlength="60" required autocomplete="off">
            </div>
            <div class="col-6 col-md-2">
              <label class="small wg-muted" for="riderSeats">{{ __('عدد المقاعد') }}</label>
              <input id="riderSeats" name="seats" type="number" inputmode="numeric" min="1" max="{{ $currentTrip->seatsLeft() }}" value="1" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3">
              <label class="small wg-muted" for="riderPhone">{{ __('موبايل (اختياري)') }}</label>
              <input id="riderPhone" name="phone" class="form-control form-control-sm" dir="ltr" maxlength="20" autocomplete="off">
            </div>
            <div class="col-12 col-md-3">
              <button class="wg-btn-primary btn-sm w-100">{{ __('ضيف على العربية') }}</button>
            </div>
          </form>
        @else
          <div class="small wg-muted mt-2">{{ __('العربية اكتملت — مفيش مقعد فاضي.') }}</div>
        @endif
      </div>
    @endif

    <style>
      /* On the phone the captain actually carries, the table was wider than the screen and the
         boarding code sat behind a sideways scroll. Below 576px every row becomes a card. */
      @media (max-width: 575.98px) {
        .cap-rows table, .cap-rows thead, .cap-rows tbody, .cap-rows tr, .cap-rows td { display: block; width: 100%; }
        .cap-rows thead { display: none; }
        .cap-rows tr { border: 1px solid var(--line); border-radius: 14px; padding: .6rem .75rem; margin-bottom: .6rem; }
        .cap-rows td { border: 0; padding: .25rem 0; display: flex; align-items: center; justify-content: space-between; gap: .75rem; text-align: start; }
        .cap-rows td::before { content: attr(data-label); color: var(--wg-muted, #9aa79f); font-size: .78rem; flex: 0 0 auto; }
        .cap-rows td form { width: 100%; }
      }
    </style>
    <div class="table-responsive mb-3 cap-rows"><table class="table align-middle mb-0">
      <thead><tr><th>{{ __('مقعد') }}</th><th>الراكب</th><th>{{ __('مكان الركوب') }}</th><th>{{ __('الحالة') }}</th><th>الوقت المتوقع</th><th>{{ __('كود الركوب') }}</th></tr></thead>
      <tbody>
      @forelse($passengers as $row)
        @php $b = $row['booking']; @endphp
        <tr>
          <td data-label="مقعد"><b>{{ number_format((float) $b->seat_no) }}</b></td>
          <td data-label="الراكب">
            <b class="d-block">{{ $b->riderName() }}</b>
            @if($b->isWalkIn())
              <span class="wg-pill">من الموقف</span>
            @endif
            @if($b->riderPhone())
              <a class="wg-call" href="tel:{{ $b->riderPhone() }}" dir="ltr" title="اتصل بالراكب"><i class="fa-solid fa-phone"></i> {{ $b->riderPhone() }}</a>
            @endif
          </td>
          <td class="small" data-label="مكان الركوب">
            @if($b->pickup_kind === 'station')
              الموقف
            @else
              {{-- He waits on the road, and the captain does not approve the point: it is on the
                   line the car already drives, so it only has to be read, not accepted. --}}
              <b class="d-block">مستني على الطريق</b>
              <span class="wg-muted">{{ $b->pickup_label }}</span>
            @endif
          </td>
          <td data-label="الحالة"><span class="wg-pill">{{ $b->status === 'boarded' ? 'ركب' : 'مؤكد' }}</span></td>
          <td class="small" data-label="الوقت المتوقع">{{ $row['eta'] === null ? '—' : $row['eta'] . ' دقيقة' }}</td>
          <td data-label="كود الركوب">
            @if($b->status === 'confirmed')
              <form method="POST" action="{{ route('captain.board', $b) }}" class="wg-board-form">@csrf
                <input class="wg-input form-control form-control-sm" name="code" placeholder="الكود" maxlength="8" required>
                <button class="wg-btn-soft btn-sm" type="submit">{{ __('تأكيد') }}</button>
              </form>
            @else
              <span class="small wg-muted">{{ __('تم') }}</span>
              @if($b->isWalkIn())
                {{-- A wrong name, a wrong count, or a rider who got off: the seat goes back to free. --}}
                <form method="POST" action="{{ route('captain.trips.passenger.remove', $b) }}" data-confirm="تشيل {{ $b->riderName() }} من العربية؟ المقعد يرجع فاضي." data-confirm-danger="1">@csrf
                  <button class="wg-btn-ghost btn-sm" type="submit">{{ __('شيل') }}</button>
                </form>
              @endif
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6"><div class="wg-empty py-3"><b>لسه مفيش حد على العربية</b>اللي ركب من الموقف ضيفه من كارت «ضيف راكب» اللي فوق، واللي حجز من الموقع بيظهر هنا لوحده.</div></td></tr>
      @endforelse
      </tbody>
    </table></div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <button class="wg-btn-soft" id="shareLoc" data-trip="{{ $currentTrip->id }}" aria-pressed="false">
        <i class="fa-solid fa-location-arrow ms-1"></i><span id="shareLabel">{{ __('مشاركة موقعي مع الركاب') }}</span></button>
      <span class="small wg-muted" id="locNote">{{ __('المشاركة بتتوقف لوحدها بعد وصول الرحلة.') }}</span>
    </div>
  </div>
@endif

@if($currentTrip)
  {{-- The queue and the open-a-trip form are hidden while a trip is running. Say why, so the
       captain is not left hunting for a form that is not on the page. --}}
  <div class="wg-card p-3 mb-3 wg-sub">{{ __('عندك رحلة مفتوحة. اقفلها الأول عشان تفتح واحدة تانية.') }}</div>
@else
  <div class="row g-3">
    <div class="col-lg-6">
      <div class="wg-card p-4 h-100">
        <h2 class="h6 mb-2">{{ __('طابور المواقف') }}</h2>
        @if($queue->isEmpty())
          <p class="small wg-muted">{{ __('لسه مش مسجل في طابور. اختار الموقف اللي انت واقف فيه وسجّل.') }}</p>
        @else
          <div class="d-flex flex-column gap-2 mb-2">
            @foreach($queue as $entry)
              <div class="wg-inset p-2 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <div>
                  <b>{{ $entry->station?->name_ar }}@if($entry->route?->toStation?->name_ar) — إلى {{ $entry->route->toStation->name_ar }}@endif</b>
                  <div class="small wg-muted">
                    @if($entry->status === 'current')
                      الدور عليك الآن. افتح العربية من هنا.
                    @elseif($entry->ahead === 0)
                      دورك جاي. اضغط «دوري» عشان تمسك الدور.
                    @else
                      قبلك {{ $entry->ahead }} كابتن في الطابور{{ $entry->holder?->captain?->name ? ' · الدور دلوقتي عند ' . $entry->holder->captain->name : '' }}.
                    @endif
                  </div>
                </div>
                <div class="d-flex gap-1">
                  @if($entry->status === 'waiting')
                    @if($entry->ahead === 0)
                      <form method="POST" action="{{ route('captain.queue.claim', $entry->station) }}">@csrf<button class="wg-btn-primary btn-sm">{{ __('دوري') }}</button></form>
                    @else
                      <button class="wg-btn-ghost btn-sm" type="button" disabled title="مش دورك لسه">{{ __('دوري') }}</button>
                    @endif
                    <form method="POST" action="{{ route('captain.queue.leave', $entry) }}">@csrf<button class="wg-btn-ghost btn-sm">{{ __('اخرج من الطابور') }}</button></form>
                  @else
                    <span class="wg-badge-gold">جاهز</span>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif

        {{-- The turn is for a line, not for the stand: pick the destination you are loading for,
             and you stand in that line's queue only. --}}
        <div class="d-flex flex-column gap-2" id="standList">
          @foreach($stations as $station)
            @php $stationRoutes = $routes->where('from_station_id', $station->id); @endphp
            @if($stationRoutes->isEmpty())
              <form method="POST" action="{{ route('captain.queue.join', $station) }}" data-stand="{{ $station->id }}" data-lat="{{ $station->lat }}" data-lng="{{ $station->lng }}">@csrf
                <button class="wg-btn-ghost btn-sm w-100">{{ $station->name_ar }}</button>
              </form>
            @else
              <form method="POST" action="{{ route('captain.queue.join', $station) }}" class="d-flex gap-1 align-items-center" data-stand="{{ $station->id }}" data-lat="{{ $station->lat }}" data-lng="{{ $station->lng }}">@csrf
                <select class="form-select form-select-sm" name="route_id" required aria-label="{{ __('الوجهة') }}">
                  @foreach($stationRoutes as $route)
                    @php $n = $stationQueueCounts->get($station->id . ':' . $route->id)?->c ?? 0; @endphp
                    {{-- An arrow between two Arabic names reads backwards: it points right while the sentence
                           runs right to left. «من … إلى …» says the direction with no glyph to misread. --}}
                    <option value="{{ $route->id }}">من {{ $station->shortLabel() }} إلى {{ $route->toStation?->shortLabel() }}@if($n > 0) · {{ $n }} في الطابور @endif</option>
                  @endforeach
                </select>
                <button class="wg-btn-ghost btn-sm text-nowrap">{{ __('سجّل الدور') }}</button>
              </form>
            @endif
          @endforeach
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="wg-card p-4 h-100">
        <h2 class="h6 mb-2">{{ __('افتح رحلة') }}</h2>
        @if($queue->where('status', 'current')->isEmpty())
          <p class="small wg-muted">{{ __('لازم يكون الدور عليك عشان تفتح رحلة. ده بيمنع إن كابتنين يفتحوا نفس العربية في نفس اللحظة.') }}</p>
        @else
          @php $currentEntry = $queue->where('status', 'current')->first(); @endphp
          <form method="POST" action="{{ route('captain.trips.open') }}">@csrf
            <input type="hidden" name="station_id" value="{{ $currentEntry->station_id }}">
            {{-- The turn was taken for one line, so the trip is that line: no second choice here. --}}
            @if($currentEntry->route_id)
              <input type="hidden" name="route_id" value="{{ $currentEntry->route_id }}">
              <div class="mb-2"><label class="small wg-muted">{{ __('الخط') }}</label>
                <div class="wg-inset p-2"><b>إلى {{ $currentEntry->route?->toStation?->name_ar ?? '—' }}</b>
                  @if($currentEntry->route?->seat_price_egp)
                    <span class="small wg-muted">· {{ number_format((float) $currentEntry->route->seat_price_egp, 0) }} ج.م للمقعد</span>
                  @endif
                </div>
              </div>
            @else
              <div class="mb-2"><label class="small wg-muted">{{ __('الخط') }}</label>
                <select class="form-select" name="route_id" required>
                  @foreach($routes->where('from_station_id', $currentEntry->station_id) as $route)
                    <option value="{{ $route->id }}">إلى {{ $route->toStation?->name_ar }} — {{ number_format((float) $route->seat_price_egp, 0) }} ج.م للمقعد</option>
                  @endforeach
                </select>
              </div>
            @endif
            {{-- His car, from his account: he never retypes it at the stand, and the seats come with
                 it. Changing it is the vehicle page, one place, and it shows up here at once. --}}
            <div class="wg-inset p-2 mb-2 small">
              عربيتك: <b>{{ auth()->user()->vehicleClassLabel() }}</b>
              · <b>{{ \App\Support\Digits::ar((string) auth()->user()->vehicleSeats()) }}</b> مقعد
              · <a href="{{ route('captain.vehicle') }}">{{ __('تغيير نوع العربية') }}</a>
            </div>
            <button class="wg-btn-primary w-100">فتح العربية للحجز</button>
          </form>
        @endif
      </div>
    </div>
  </div>
@endif

@if($todayTrips->isNotEmpty())
  <h2 class="h6 mt-4 mb-2">{{ __('رحلاتك النهاردة') }}</h2>
  {{-- Cards, not a table: a station name is long and a five-column table on a phone
       squeezes the status chip on top of it. --}}
  <div class="ds-stack">
    @foreach($todayTrips as $trip)
      <div class="ds-card">
        <div class="ds-top">
          <span class="ds-veh">#{{ $trip->id }} · {{ $trip->vehicle_type === 'turbo' ? __('ميكروباص تيربو') : __('ميكروباص عادي') }} · {{ number_format((float) $trip->capacity) }} {{ __('مقعد') }}</span>
          <span class="ds-chip {{ $trip->status === 'cancelled' ? 'warn' : '' }}"><i></i>{{ ['scheduled' => __('مجدولة'), 'boarding' => __('في الموقف'), 'departed' => __('في الطريق'), 'arrived' => __('وصلت'), 'cancelled' => __('ملغاة')][$trip->status] ?? $trip->status }}</span>
        </div>
        <div class="ds-route">
          <div class="ds-place">
            <div class="ds-lbl"><span>{{ __('إلى') }}</span><span class="ds-from">{{ $trip->station?->shortLabel() }}</span></div>
            <div class="ds-name">{{ $trip->route?->toStation?->shortLabel() ?? '—' }}</div>
          </div>
          {{-- Booked first, capacity second, and the pair pinned left to right: in an RTL line a
               bare "0 / 14" reads as 14 / 0, and a captain cannot afford to misread that. --}}
          <div class="ds-price">
            <div class="ds-lbl">{{ __('محجوز / إجمالي') }}</div>
            <div class="ds-amt" dir="ltr">{{ number_format((float) $trip->seats_taken) }}<span class="cur"> / {{ number_format((float) $trip->capacity) }}</span></div>
          </div>
        </div>
        <div class="ds-foot">
          {{-- The list mixes today's trips with trips days away, all at the same clock time: the date has to be on the row. --}}
          <span>{{ __('التحرك') }} <b>{{ ($trip->departed_at ?? $trip->departs_at) ? \App\Support\Dates::dayLabel($trip->departed_at ?? $trip->departs_at) . ' · ' . \App\Support\Dates::time($trip->departed_at ?? $trip->departs_at) : __('بدون وقت') }}</b></span>
          <span>{{ $trip->seatsLeft() > 0 ? 'فاضل ' . \App\Support\Arabic::count($trip->seatsLeft(), 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا') : __('اكتملت') }}</span>
        </div>
        @if($trip->status === 'departed' && $currentTrip?->id !== $trip->id)
          <form method="POST" action="{{ route('captain.trips.arrive', $trip) }}" class="mt-2">@csrf<button class="ds-cta" style="height:42px;margin-top:10px">{{ __('وصلنا') }}</button></form>
        @endif
        @if($trip->status === 'scheduled')
          {{-- A captain who cannot make a trip says so here instead of leaving riders waiting
               for the office. Nothing is charged online, so nothing is refunded. --}}
          <form method="POST" action="{{ route('captain.trips.cancel', $trip) }}" class="mt-2"
                data-confirm="{{ __('إلغاء الرحلة بيلغي حجوزات كل الركاب عليها، ومفيش مبالغ مدفوعة تترد. متأكد؟') }}" data-confirm-danger="1">@csrf
            <button class="wg-btn-ghost btn-sm mt-2">{{ __('مش هقدر أروح — إلغاء الرحلة') }}</button>
          </form>
        @endif
      </div>
    @endforeach
  </div>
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
        paint('on', 'إيقاف المشاركة');
        note.textContent = 'بنشارك موقعك كل ' + d.interval + ' ثانية' + (d.eta !== null ? ' · باقي ' + d.eta + ' دقيقة للنهاية' : '');
      }).catch(function () { note.textContent = 'الشبكة ضعيفة، هنعيد المحاولة.'; });
    }, function () {
      note.textContent = 'مفيش إذن موقع. اسمح للموقع من إعدادات المتصفح وبعدين دوس تاني.';
      stop();
      paint('error', 'الموقع مش مسموح');
    }, { timeout: 8000, maximumAge: 5000 });
  }

  function loop() {
    if (!on) return;
    if (!document.hidden) send(false);
    timer = setTimeout(loop, interval);
  }
  var label = document.getElementById('shareLabel');
  /* The press has to show on the button the moment it happens: «بنشارك» with a lit dot, or the
     reason it could not start. A button that looks identical on and off reads as broken. */
  function paint(state, text) {
    btn.dataset.state = state;
    btn.setAttribute('aria-pressed', state === 'on' ? 'true' : 'false');
    if (label) label.textContent = text;
  }
  function stop(msg) {
    on = false; clearTimeout(timer);
    paint('off', @json(__('مشاركة موقعي مع الركاب')));
    if (msg) note.textContent = msg;
  }
  btn.addEventListener('click', function () {
    on = !on;
    if (on) {
      paint('starting', 'بندور على موقعك…');
      note.textContent = 'بنطلب إذن الموقع من المتصفح.';
      send(true);
      loop();
    } else {
      stop('المشاركة اتوقفت.');
    }
  });
})();
</script>
<script>
/* An offer that arrives while he is sitting here shows up on its own. The box is redrawn from the
   server, never guessed, and the swap waits while he is typing a counter. */
(function () {
  var slot = document.getElementById('offerSlot');
  if (!slot || !window.fetch) { return; }
  var busy = false;
  function typing() {
    var inputs = slot.querySelectorAll('input');
    for (var i = 0; i < inputs.length; i++) {
      if (inputs[i] === document.activeElement || inputs[i].value.trim() !== '') { return true; }
    }
    return false;
  }
  function tick() {
    if (busy || document.hidden || typing()) { return; }
    busy = true;
    fetch(slot.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.text() : ''; })
      .then(function (html) { if (html) { slot.innerHTML = html; } })
      .catch(function () {})
      .then(function () { busy = false; });
  }
  setInterval(tick, 15000);
})();
</script>
@if($currentTrip && $pickupPoints->count())
<script>
/* The shared library is a deferred script: wait for it, or WG is not there yet. */
document.addEventListener('DOMContentLoaded', function () {
  var POINTS = @json($pickupPoints);
  var SHAPE = @json($tripShape);
  if (!document.getElementById('capMap')) return;
  // His own subject, not the governorate: the zones layer must not re-fit this map.
  // Open on the riders, not on the library's default governorate centre: a wide box drawn at the
  // far end of the map asks for ground that was never seeded before the fit even runs.
  var map = WG.map.create('capMap', { zoomControl: true, zonesFit: false, center: [POINTS[0].lat, POINTS[0].lng], zoom: 12 });
  if (SHAPE && SHAPE.coordinates && SHAPE.coordinates.length > 1) { WG.route.draw(map, SHAPE); }
  POINTS.forEach(function (p) {
    L.circleMarker([p.lat, p.lng], { radius: 7, color: '#c9a227', fillColor: '#c9a227', fillOpacity: 1, weight: 2 })
      .addTo(map).bindPopup('<b>' + (p.name || @json(__('راكب'))) + '</b><br>' + (p.label || ''));
  });
  // The captain's subject is where the riders stand, not the whole 190 km line: fit the points
  // and let the line run off the edges as context.
  var bounds = L.latLngBounds(POINTS.map(function (p) { return [p.lat, p.lng]; }));
  setTimeout(function () {
    map.invalidateSize({ animate: false });
    map.fitBounds(bounds, { padding: [40, 40], maxZoom: 13 });
  }, 400);
});
</script>
@endif
@endif
<script>
(function () {
  var btn = document.getElementById('scanStart');
  var video = document.getElementById('scanVideo');
  var note = document.getElementById('scanNote');
  var form = document.getElementById('scanForm');
  var token = document.getElementById('scanToken');
  if (!btn || !form) return;

  btn.addEventListener('click', function () {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      note.textContent = 'المتصفح ده مش بيفتح كاميرا. اكتب الكود في خانة الراكب تحت.';
      return;
    }
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (stream) {
      video.style.display = 'block';
      video.srcObject = stream;
      video.play();
      if (!('BarcodeDetector' in window)) {
        note.textContent = 'المتصفح مش بيقرا الكود من الكاميرا. اكتب الكود في خانة الراكب تحت.';
        return;
      }
      var detector = new BarcodeDetector({ formats: ['qr_code'] });
      note.textContent = 'وجّه الكاميرا على المربع...';
      var stop = false;
      (function loop() {
        if (stop) return;
        detector.detect(video).then(function (codes) {
          if (codes && codes.length) {
            stop = true;
            stream.getTracks().forEach(function (t) { t.stop(); });
            video.style.display = 'none';
            note.textContent = 'اتقري الكود، بنأكد الركوب...';
            token.value = codes[0].rawValue;
            form.submit();
            return;
          }
          requestAnimationFrame(loop);
        }).catch(function () { stop = true; note.textContent = 'حصلت مشكلة في القراءة. اكتب الكود في خانة الراكب تحت.'; });
      })();
    }).catch(function () {
      note.textContent = 'مفيش إذن كاميرا. اكتب الكود في خانة الراكب تحت.';
    });
  });
})();
</script>
@endsection
<script>
(function () {
  /* «أنا واقف فين؟» — the browser knows, so the stand he is nearest to goes to the top of the
     list and is marked, instead of making him hunt for the town he is sitting in. */
  var box = document.getElementById('standList');
  if (!box || !navigator.geolocation) return;
  navigator.geolocation.getCurrentPosition(function (pos) {
    var me = { lat: pos.coords.latitude, lng: pos.coords.longitude };
    var forms = Array.prototype.slice.call(box.children);
    forms.forEach(function (f) {
      var lat = parseFloat(f.dataset.lat), lng = parseFloat(f.dataset.lng);
      f.dataset.km = (isFinite(lat) && isFinite(lng))
        ? Math.hypot((lat - me.lat) * 111, (lng - me.lng) * 100.5) : 1e9;
    });
    forms.sort(function (a, b) { return a.dataset.km - b.dataset.km; });
    forms.forEach(function (f) { box.appendChild(f); });
    if (forms[0] && Number(forms[0].dataset.km) < 60) {
      forms[0].classList.add('is-nearest');
      var note = document.createElement('div');
      note.className = 'small wg-muted mt-1';
      note.textContent = 'أقرب موقف لموقعك دلوقتي — الدور من هنا.';
      box.insertBefore(note, forms[0]);
    }
  }, function () { /* no location: the list stays as it is */ }, { timeout: 8000, maximumAge: 60000 });
})();
</script>
