{{-- The captain's trips and the boarding list of each one. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('لوحة الكابتن'))
@section('content')
{{-- Captain console: queue place, opening a car, boarding riders and the trip lifecycle. --}}
<div class="wg-eyebrow">{{ __('WAYGO / كابتن الموقف') }}</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ $currentTrip ? 'رحلتك الحالية' : 'الدور والرحلات' }}</h1>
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
        <div class="h5 mb-1">{{ __('من :a إلى :b', ['a' => $currentTrip->station?->shortLabel(), 'b' => $currentTrip->route?->toStation?->shortLabel()]) }}</div>
        {{-- Booked first, capacity second, and the pair pinned left to right: in an RTL line a
             bare "0 / 15" reads as 15 / 0, so a captain with an empty car reads it as full. --}}
        <div class="small wg-muted">
          رحلة #{{ $currentTrip->id }} · {{ $currentTrip->vehicle_type === 'turbo' ? 'تيربو' : 'عادي' }} ·
          {{ __('محجوز') }} <b dir="ltr">{{ number_format((float) $currentTrip->seats_taken) }} / {{ number_format((float) $currentTrip->capacity) }}</b> مقعد
        </div>
        <div class="small wg-muted">
          @if($etaToEnd !== null) {{ __('باقي') }} {{ number_format((float) $etaToEnd) }} {{ __('دقيقة للنهاية') }} @else {{ __('وقت التحرك') }} {{ ($currentTrip->departed_at ?? $currentTrip->departs_at) ? \App\Support\Dates::time($currentTrip->departed_at ?? $currentTrip->departs_at) : __('بدون وقت') }} @endif
        </div>
        @if($currentTrip->status === 'boarding')
          <div class="small mt-1">
            @if((int) $currentTrip->seats_taken < 1)
              <span class="wg-pill">العربية لسه فاضية — ضيف الركاب الأول وبعدها «تحرّكنا».</span>
            @elseif($currentTrip->seatsLeft() > 0)
              <span class="wg-muted">{{ __('فاضل') }} {{ \App\Support\Arabic::count($currentTrip->seatsLeft(), 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا', ['seat', 'seats']) }} — تقدر تضيف ركاب قبل ما تتحرك.</span>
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
        <form method="POST" action="{{ route('captain.trips.cancel', $currentTrip) }}" data-confirm="{{ __('إلغاء الرحلة بيلغي حجوزات كل الركاب عليها. متأكد؟') }}" data-confirm-danger="1">@csrf
          <button class="wg-btn-ghost">{{ __('إلغاء الرحلة') }}</button>
        </form>
      </div>
    </div>

    @php $departConfirm = session('depart_confirm'); @endphp
    @if($departConfirm && (int) ($departConfirm['trip_id'] ?? 0) === (int) $currentTrip->id)
      {{-- He pressed "we moved" on a car that still has room. The question carries the numbers, and
                 the clock only starts on his second, explicit press. --}}
      <div class="wg-inset p-3 mb-3" role="alert">
        <b>{{ __('العربية فيها :taken من :capacity مقعد — فاضل :left.', ['taken' => \App\Support\Digits::ar((string) $departConfirm['taken']), 'capacity' => \App\Support\Digits::ar((string) $departConfirm['capacity']), 'left' => \App\Support\Arabic::count((int) $departConfirm['left'], 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا', ['seat', 'seats'])]) }}</b>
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
           boarded without anyone reading a code out loud. Typing the code stays right underneath,
           and the camera always has a way out of it. --}}
      <div class="ds-card mb-3" style="padding:14px" id="scanCard">
        <b><i class="fa-solid fa-camera ms-1"></i> {{ __('امسح كود الراكب') }}</b>
        <div class="small wg-muted mt-1">{{ __('صوّر المربع اللي على تليفون الراكب وهو بيعتبرها.') }}</div>
        <div class="d-flex flex-wrap gap-2 mt-2">
          <button type="button" class="wg-btn-soft btn-sm" id="scanStart">{{ __('افتح الكاميرا') }}</button>
          <button type="button" class="wg-btn-ghost btn-sm" id="scanStop" hidden>{{ __('اقفل الكاميرا') }}</button>
        </div>
        <video id="scanVideo" playsinline muted autoplay style="display:none;width:100%;max-width:320px;border-radius:12px;margin-top:10px;background:#000"></video>
        <div class="small mt-2" id="scanNote" role="status" aria-live="polite"></div>
        <div class="small wg-muted mt-1">{{ __('مش شغالة معاك؟ اكتب كود الراكب في الخانة اللي جنب اسمه في الجدول تحت — بيشتغل عادي من غير كاميرا.') }}</div>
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
        {{-- data-map="google" is what asks the page shell to fetch the Google Maps API: without it
             this screen was the only map in the product still drawn from the app's own tiles. --}}
        <div id="capMap" data-map="google" style="height:300px;max-width:760px;border-radius:14px;overflow:hidden;border:1px solid var(--line)"></div>
        <div class="small wg-muted mt-2">النقط دي على خط سيرك، بتعدي عليها في طريقك — مش محتاجة موافقة.</div>
      </div>
    @endif

    @if(in_array($currentTrip->status, ['boarding', 'departed'], true))
      {{-- Most of the load is loaded at the stand, not booked on the site: he fills the car himself
           and the seats land on the same counter as the bookings. One passenger at a time — a seat,
           a name, and a phone if he has one — and the form comes back ready for the next one. --}}
      <div class="wg-card p-3 mb-3" id="addRider">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <b><i class="fa-solid fa-user-plus ms-1"></i> {{ __('ضيف راكب ركب من الموقف') }}</b>
            <div class="small wg-muted">{{ __('راكب واحد في المرة: رقم المقعد واسمه، والموبايل لو عندك. الفلوس كاش في إيدك.') }}</div>
          </div>
          <span class="small wg-muted">محجوز <b dir="ltr">{{ number_format((float) $currentTrip->seats_taken) }} / {{ number_format((float) $currentTrip->capacity) }}</b></span>
        </div>
        @if($nextFreeSeat)
          <form method="POST" action="{{ route('captain.trips.passenger.add', $currentTrip) }}" class="row g-2 mt-1 align-items-end">
            @csrf
            <div class="col-4 col-md-2">
              <label class="small wg-muted" for="riderSeat">{{ __('رقم المقعد') }}</label>
              <input id="riderSeat" name="seat" type="number" inputmode="numeric" min="1" max="{{ (int) $currentTrip->capacity }}" value="{{ old('seat', $nextFreeSeat) }}" class="form-control form-control-sm" required>
            </div>
            <div class="col-8 col-md-4">
              <label class="small wg-muted" for="riderName">{{ __('اسم الراكب') }}</label>
              <input id="riderName" name="name" value="{{ old('name') }}" class="form-control form-control-sm" maxlength="60" required autocomplete="off">
            </div>
            <div class="col-6 col-md-3">
              <label class="small wg-muted" for="riderPhone">{{ __('موبايل (اختياري)') }}</label>
              <input id="riderPhone" name="phone" value="{{ old('phone') }}" class="form-control form-control-sm" dir="ltr" maxlength="20" autocomplete="off">
            </div>
            <div class="col-6 col-md-3">
              <button class="wg-btn-primary btn-sm w-100">{{ __('ضيف الراكب') }}</button>
            </div>
          </form>
          <div class="small wg-muted mt-1">{{ __('العربية') }} {{ \App\Support\Digits::ar((string) $currentTrip->capacity) }} {{ __('مقعد') }} · {{ __('فاضل') }} {{ \App\Support\Arabic::count($currentTrip->seatsLeft(), 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا', ['seat', 'seats']) }}.</div>
        @else
          <div class="small wg-muted mt-2">{{ __('العربية اكتملت —') }} {{ \App\Support\Digits::ar((string) $currentTrip->capacity) }} {{ __('مقعد كلهم محجوزين.') }}</div>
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
      <thead><tr><th>{{ __('مقعد') }}</th><th>{{ __('الراكب') }}</th><th>{{ __('مكان الركوب') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الوقت المتوقع') }}</th><th>{{ __('كود الركوب') }}</th></tr></thead>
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
          <td class="small" data-label="{{ __('مكان الركوب') }}">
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
          <td class="small" data-label="{{ __('الوقت المتوقع') }}">{{ $row['eta'] === null ? '—' : $row['eta'] . ' ' . __('دقيقة') }}</td>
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
                <form method="POST" action="{{ route('captain.trips.passenger.remove', $b) }}" data-confirm="{{ __('تشيل :name من العربية؟ المقعد يرجع فاضي.', ['name' => $b->riderName()]) }}" data-confirm-danger="1">@csrf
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

{{-- Which direction he loads follows where he is standing, so the page names the stand first and
     lets him change it when the phone's location is refused or wrong. --}}
<div class="wg-card p-3 mb-3" id="standNow">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <b><i class="fa-solid fa-location-dot ms-1"></i> {{ __('الموقف اللي انت واقف فيه') }}</b>
      <div class="small wg-muted" id="standNote">
        @if($tripStand)
          {{ __('انت واقف في الموقف ده والرحلة مفتوحة منه — مفيش رحلة تانية بتتفتح غير لما تقفل دي.') }}
        @elseif($service === 'centres' && $hasPair)
          {{-- The rule on screen: his pair, and only his pair. --}}
          {{ __('خطك انت بس: من :a إلى :b. مفيش خط تاني بيظهر هنا.', ['a' => $homeStation?->shortLabel() ?? '—', 'b' => $partnerStation?->shortLabel() ?? '—']) }}
        @elseif($service === 'centres')
          {{ __('خطك لسه مش متحدد — حدده من الكارت اللي تحت، وبعدها الشاشة بتعرض خطك انت بس.') }}
        @else
          {{ __('الرحلات اللي بتتفتح من هنا هي الخطوط الطالعة من الموقف ده.') }}
        @endif
      </div>
    </div>
    <div class="h5 mb-0">{{ $currentStand?->shortLabel() ?? '—' }}</div>
  </div>
  @if($tripStand)
    {{-- The stand follows the open car, not the phone: no picker and no location hop, so the page
         cannot slide to the other end of his line while he is mid-trip. --}}
  @elseif($standChoices->count() > 1)
    <form method="GET" action="{{ route('captain.trips') }}" class="d-flex flex-wrap gap-2 align-items-center mt-2">
      <label class="small wg-muted mb-0" for="standPick">{{ __('مش في الموقف ده؟') }}</label>
      <select id="standPick" name="stand" class="form-select form-select-sm" style="max-width:260px" onchange="this.form.submit()">
        @foreach($standChoices as $stand)
          <option value="{{ $stand->id }}" @selected((int) $currentStand?->id === (int) $stand->id)>{{ $stand->shortLabel() }}</option>
        @endforeach
      </select>
      <noscript><button class="wg-btn-ghost btn-sm">{{ __('غيّر الموقف') }}</button></noscript>
    </form>
  @endif
  {{-- The stands he may work and where each one is: the browser knows his location, so the page
       opens on the stand he is actually standing in instead of the one on his account. --}}
  @unless($tripStand)
    <script type="application/json" id="standChoicesData">@json($standChoices->map(fn ($stand) => ['id' => (int) $stand->id, 'lat' => (float) $stand->lat, 'lng' => (float) $stand->lng])->values())</script>
    <div id="standGeo" data-stand="{{ (int) $currentStand?->id }}" data-url="{{ route('captain.trips') }}" hidden></div>
  @endunless
</div>

{{-- A centres captain drives one line between two stands. Until the far end is on his account he
     has no pair and no destinations, so he picks it here once: from then on the console shows his
     pair only, never the other cars loading from the same stand. --}}
@if($service === 'centres' && ! $hasPair)
  <div class="wg-card p-3 mb-3" id="pickPair">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <b><i class="fa-solid fa-route ms-1"></i> {{ __('خطك لسه مش متحدد') }}</b>
        <div class="small wg-muted mt-1">
          {{ __('كابتن المراكز بيمشي على خط واحد بين موقفين. اختار الموقف التاني اللي بتشتغل عليه، وبعدها الشاشة بتعرض خطك انت بس — مفيش خط تاني هيظهرلك.') }}
        </div>
      </div>
      <div class="h5 mb-0">{{ $homeStation?->shortLabel() ?? '—' }}</div>
    </div>
    @if($pairChoices->isEmpty())
      <div class="wg-inset p-2 small mt-2">
        {{ __('مفيش خط مراكز شغال من') }} {{ $homeStation?->shortLabel() ?? '—' }} {{ __('دلوقتي. كلّم الإدارة.') }}
      </div>
    @else
      <form method="POST" action="{{ route('captain.pair') }}" class="d-flex flex-wrap gap-2 align-items-end mt-2">
        @csrf
        <div>
          <label class="small wg-muted d-block mb-1" for="pairPick">{{ __('الموقف التاني') }}</label>
          <select id="pairPick" name="partner_station_id" class="form-select form-select-sm" required style="min-width:220px">
            @foreach($pairChoices as $stand)
              <option value="{{ $stand->id }}">{{ $stand->shortLabel() }}</option>
            @endforeach
          </select>
        </div>
        <button class="wg-btn-primary btn-sm">{{ __('ثبّت خطي') }}</button>
      </form>
      <div class="small wg-muted mt-1">{{ __('بتتحدد مرة واحدة، وبعدها الخط ده هو شغلك انت.') }}</div>
    @endif
  </div>
@endif

<div class="row g-3">
  <div class="col-lg-6">
    <div class="wg-card p-4 h-100">
      <h2 class="h6 mb-2">{{ __('الدور في الموقف') }}</h2>
      @if($queue->isEmpty() && ! $currentTrip)
        {{-- With a car open he cannot join anything, so the empty state does not tell him to. --}}
        <p class="small wg-muted">{{ __('لسه مش داخل الدور. ادخل الدور على الخط اللي انت محمّل عليه، وهنقولك مكانك في الدور.') }}</p>
      @else
        <div class="d-flex flex-column gap-2 mb-2">
        @foreach($queue as $entry)
          <div class="wg-inset p-2 d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <div>
              <b>{{ $entry->station?->shortLabel() }}@if($entry->route?->toStation?->shortLabel()) — إلى {{ $entry->route->toStation->shortLabel() }}@endif</b>
              <div class="small wg-muted">
                @if($entry->status === 'current')
                  الدور بقى عليك — افتح العربية من كارت «افتح رحلة» اللي جنبك.
                @elseif($entry->ahead === 0)
                  انت الأول في الدور. اضغط «دوري» عشان تمسك الدور، وبعدها العربية بتتفتح.
                @else
                  انت رقم {{ \App\Support\Digits::ar((string) ($entry->ahead + 1)) }} في الدور — قبلك {{ \App\Support\Arabic::count((int) $entry->ahead, 'كابتن', 'كابتنين', 'كباتن', 'كابتن', ['captain', 'captains']) }}{{ $entry->holder?->captain?->name ? ' · الدور دلوقتي عند ' . $entry->holder->captain->name : '' }}.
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
                <form method="POST" action="{{ route('captain.queue.leave', $entry) }}">@csrf<button class="wg-btn-ghost btn-sm">{{ __('اخرج من الدور') }}</button></form>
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
        @if($currentTrip)
          {{-- One car at a time: with a car open the console offers no second turn and no second
             trip, so the only way on is to finish the one he is driving. --}}
          <div class="wg-inset p-2 small">{{ __('قافل عربية دلوقتي. خلّص الرحلة الأول، وبعدها ترجع تدخل الدور.') }}</div>
        @elseif(! $currentStand)
          <p class="small wg-muted">{{ __('مفيش موقف متسجل على حسابك. كلّم الإدارة عشان يتربط حسابك بموقف.') }}</p>
        @elseif($routes->isEmpty())
          <div class="wg-inset p-2 small">
            @if($service === 'centres' && ! $hasPair)
              {{ __('حدد خطك الأول من الكارت اللي فوق، وبعدها تقدر تدخل الدور.') }}
            @else
              {{ __('مفيش خط متاح من') }} {{ $currentStand->shortLabel() }} {{ __('دلوقتي.') }}
              <span class="small wg-muted d-block mt-1">{{ __('الخطوط اللي لسه من غير تعريفة منشورة مابتظهرش لحد ما التعريفة تتنشر.') }}</span>
            @endif
          </div>
        @else
          <form method="POST" action="{{ route('captain.queue.join', $currentStand) }}" class="d-flex gap-1 align-items-center">@csrf
            <select class="form-select form-select-sm" name="route_id" required aria-label="{{ __('الوجهة') }}">
              @foreach($routes as $route)
                @php $n = $stationQueueCounts->get($currentStand->id . ':' . $route->id)?->c ?? 0; @endphp
                {{-- An arrow between two Arabic names reads backwards: it points right while the sentence
                                       runs right to left. "From ... to ..." says the direction with no glyph to misread. --}}
                <option value="{{ $route->id }}">{{ __('من :a إلى :b', ['a' => $currentStand->shortLabel(), 'b' => $route->toStation?->shortLabel()]) }}@if($n > 0) · {{ $n }} في الدور @endif</option>
              @endforeach
            </select>
            <button class="wg-btn-ghost btn-sm text-nowrap">{{ __('ادخل الدور') }}</button>
          </form>
          <div class="small wg-muted">{{ __('الدخول في الدور بيقولك مكانك — مش بيفتح رحلة.') }}</div>
        @endif
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="wg-card p-4 h-100">
      <h2 class="h6 mb-2">{{ __('افتح رحلة') }}</h2>
      {{-- The one thing that stops a captain opening a car belongs on the control that opens it,
           not on a line of its own above the two cards. --}}
      @if($currentTrip)
        <div class="wg-inset p-2 small">
          <b>{{ __('عندك رحلة مفتوحة.') }}</b> {{ __('اقفلها الأول عشان تفتح واحدة تانية.') }}
          <span class="d-block mt-1 wg-muted">{{ __('الرحلة المفتوحة فوق: سجّل «تحرّكنا» ولما توصل «وصلنا»، وبعدها الكارت ده يرجع يفتح عربية جديدة.') }}</span>
        </div>
      @elseif($queue->where('status', 'current')->isEmpty())
        <p class="small wg-muted">{{ __('لازم يكون الدور عليك عشان تفتح رحلة. ادخل الدور، ولما يبقى الدور عليك اضغط «دوري» — وبعدها العربية بتتفتح من هنا. ده اللي بيمنع إن كابتنين يفتحوا نفس العربية في نفس اللحظة.') }}</p>
      @elseif($openRoutes->isEmpty())
        <div class="wg-inset p-2 small">{{ __('الدور عندك على خط مش متاح دلوقتي — اقفل الدور وارجع سجّل على خط تاني.') }}</div>
      @else
        @php $currentEntry = $queue->where('status', 'current')->first(); @endphp
        <form method="POST" action="{{ route('captain.trips.open') }}">@csrf
          <input type="hidden" name="station_id" value="{{ $currentEntry->station_id }}">
          {{-- The turn was taken for one line, so the trip is that line: no second choice here. --}}
          @if($currentEntry->route_id)
            <input type="hidden" name="route_id" value="{{ $currentEntry->route_id }}">
            <div class="mb-2"><label class="small wg-muted">{{ __('الخط') }}</label>
              <div class="wg-inset p-2"><b>{{ __('من :a إلى :b', ['a' => $currentEntry->station?->shortLabel(), 'b' => $currentEntry->route?->toStation?->shortLabel() ?? '—']) }}</b>
                @if($currentEntry->route?->seat_price_egp)
                  <span class="small wg-muted">· {{ number_format((float) $currentEntry->route->seat_price_egp, 0) }} ج.م للمقعد</span>
                @endif
              </div>
            </div>
          @else
            <div class="mb-2"><label class="small wg-muted">{{ __('الخط') }}</label>
              <select class="form-select" name="route_id" required>
                @foreach($openRoutes as $route)
                  <option value="{{ $route->id }}">{{ __('من :a إلى :b', ['a' => $currentEntry->station?->shortLabel(), 'b' => $route->toStation?->shortLabel()]) }} — {{ number_format((float) $route->seat_price_egp, 0) }} ج.م للمقعد</option>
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
            {{-- Every row reads the same way: the line in words, "from ... to ...", in one weight. The
                             line used to sit tiny in the label while only the destination was bold, so two
                             trips on the same road did not look like the same kind of row. --}}
            <div class="ds-lbl"><span>{{ __('الخط') }}</span></div>
            <div class="ds-name sm">{{ __('من :a إلى :b', ['a' => $trip->station?->shortLabel() ?? '—', 'b' => $trip->route?->toStation?->shortLabel() ?? '—']) }}</div>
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
          <span>{{ $trip->seatsLeft() > 0 ? __('فاضل') . ' ' . \App\Support\Arabic::count($trip->seatsLeft(), 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا', ['seat', 'seats']) : __('اكتملت') }}</span>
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
{{-- The QR reader is a vendored decoder (Apache-2.0, see js/jsqr.LICENSE.txt): the browser's own
     BarcodeDetector only exists on Android Chrome, so scanning used to say it could not read.
     It is loaded here, on the console only, and the page works without it. --}}
<script defer src="{{ asset('js/jsqr.min.js') }}?v={{ \App\Support\AssetVersion::of('js/jsqr.min.js') }}"></script>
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
  /* The press has to show on the button the moment it happens: "sharing" with a lit dot, or the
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
/* The map of the riders waiting on his line.
   Google first, the same basemap the rider sees: this screen was the last one drawing the app's
   own tiles, so the captain's map did not match anything else in the product. Every waiting rider
   is a location pin whose tip sits on his point on the road, and the line is drawn underneath it,
   so the pin reads as standing on the line instead of floating below it. */
document.addEventListener('DOMContentLoaded', function () {
  var POINTS = @json($pickupPoints);
  var SHAPE = @json($tripShape);
  if (!document.getElementById('capMap') || !POINTS.length) { return; }

  function label(p) {
    return (p.name || @json(__('راكب'))) + (p.label ? ' · ' + p.label : '');
  }

  function drawLeaflet() {
    var map = WG.map.create('capMap', { zoomControl: true, zonesFit: false, places: false, center: [POINTS[0].lat, POINTS[0].lng], zoom: 11 });
    if (SHAPE && SHAPE.coordinates && SHAPE.coordinates.length > 1) { WG.route.draw(map, SHAPE); }
    POINTS.forEach(function (p) {
      L.marker([p.lat, p.lng], { icon: WG.map.personIcon('waiting'), keyboard: false })
        .addTo(map).bindPopup('<b>' + WG.esc(label(p)) + '</b>');
    });
    var bounds = L.latLngBounds(POINTS.map(function (p) { return [p.lat, p.lng]; }));
    setTimeout(function () { map.invalidateSize({ animate: false }); map.fitBounds(bounds, { padding: [40, 40], maxZoom: 13 }); }, 400);
  }

  /* One map stack: the app's own map, with Google's tiles on top. Google is the basemap when the
     key works; when it refuses the layer comes off in place, so this screen never reloads. */
  drawLeaflet();
});
</script>
@endif
@endif
<script>
(function () {
  var start = document.getElementById('scanStart');
  var stop = document.getElementById('scanStop');
  var video = document.getElementById('scanVideo');
  var note = document.getElementById('scanNote');
  var form = document.getElementById('scanForm');
  var token = document.getElementById('scanToken');
  if (!start || !form) return;

  var stream = null, raf = null, canvas = null, ctx = null;

  function say(text) { if (note) note.textContent = text; }

  /* One way out of the camera, always: the light goes off and the buttons go back to the start. */
  function close(text) {
    if (raf) { cancelAnimationFrame(raf); raf = null; }
    if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
    try { video.pause(); } catch (e) {}
    video.srcObject = null;
    video.style.display = 'none';
    start.hidden = false;
    stop.hidden = true;
    if (text) say(text);
  }

  function decode(frame) {
    if (!canvas) { canvas = document.createElement('canvas'); ctx = canvas.getContext('2d', { willReadFrequently: true }); }
    var w = video.videoWidth || 0, h = video.videoHeight || 0;
    if (!w || !h) return null;

    /* A phone frame is 1920px wide and the decoder only needs the square, so the frame is scaled
       down to 640 before every read: the scan keeps up with the camera instead of lagging behind. */
    var scale = Math.min(1, 640 / Math.max(w, h));
    canvas.width = Math.round(w * scale);
    canvas.height = Math.round(h * scale);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    var pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);

    var found = null;
    try {
      found = window.jsQR(pixels.data, canvas.width, canvas.height, { inversionAttempts: 'dontInvert' });
    } catch (e) {
      found = null;
    }
    return found && found.data ? found.data : null;
  }

  function loop() {
    if (!stream) return;
    var code = decode();
    if (code) {
      close('اتقري الكود، بنأكد الركوب...');
      token.value = code;
      form.submit();
      return;
    }
    raf = requestAnimationFrame(loop);
  }

  start.addEventListener('click', function () {
    /* The reason is said out loud instead of leaving him pressing a button that does nothing. */
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      say('المتصفح مابيديش كاميرا على الرابط ده (لازم https أو localhost). اكتب كود الراكب في الخانة اللي جنبه في الجدول تحت — شغال عادي.');
      return;
    }
    if (typeof window.jsQR !== 'function') {
      say('قارئ الكود ماحملش عندك، فالكاميرا مش هتقدر تقرا المربع. اكتب كود الراكب في الخانة اللي جنبه في الجدول تحت — شغال عادي.');
      return;
    }

    start.disabled = true;
    say('بنفتح الكاميرا...');

    navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 } }, audio: false })
      .then(function (opened) {
        stream = opened;
        video.srcObject = opened;
        video.style.display = 'block';
        start.hidden = true;
        stop.hidden = false;
        start.disabled = false;
        var playing = video.play();
        if (playing && playing.catch) playing.catch(function () {});
        say('وجّه الكاميرا على مربع التذكرة. لو مش لاقيه، اضغط «اقفل الكاميرا» واكتب الكود في الجدول تحت.');
        raf = requestAnimationFrame(loop);
      })
      .catch(function (err) {
        start.disabled = false;
        var name = err && err.name ? err.name : '';
        if (name === 'NotAllowedError' || name === 'SecurityError') {
          say('رفضت إذن الكاميرا. اسمح بالكاميرا من إعدادات المتصفح للصفحة دي، أو اكتب كود الراكب في الجدول تحت.');
        } else if (name === 'NotFoundError' || name === 'OverconstrainedError') {
          say('مفيش كاميرا متاحة على الجهاز ده. اكتب كود الراكب في الجدول تحت.');
        } else {
          say('الكاميرا مافتحتش. اكتب كود الراكب في الجدول تحت — شغال عادي.');
        }
      });
  });

  stop.addEventListener('click', function () { close('اتقفلت الكاميرا. تقدر تفتحها تاني أو تكتب الكود في الجدول تحت.'); });

  /* Leaving the page or hiding it must not keep the camera light on. */
  document.addEventListener('visibilitychange', function () { if (document.hidden && stream) close(null); });
  window.addEventListener('pagehide', function () { if (stream) close(null); });
})();
</script>
<script>
(function () {
  /* "Where am I standing?" - the direction he loads follows the stand he is actually standing in,
       so the browser's own location picks it. The server answers on ?stand=<id>; a location that is
       refused, slow or too far from both ends leaves him on his home stand instead of every line. */
  var data = document.getElementById('standChoicesData');
  var here = document.getElementById('standGeo');
  if (!data || !here || !navigator.geolocation) return;

  var stands = [];
  try { stands = JSON.parse(data.textContent) || []; } catch (e) { return; }
  if (!stands.length) return;

  var current = parseInt(here.dataset.stand, 10) || 0;

  function km(a, b) {
    return Math.hypot((a.lat - b.lat) * 111, (a.lng - b.lng) * 100.5);
  }

  navigator.geolocation.getCurrentPosition(function (pos) {
    var me = { lat: pos.coords.latitude, lng: pos.coords.longitude };
    var nearest = null, best = 1e9;
    stands.forEach(function (s) {
      var d = km(me, s);
      if (d < best) { best = d; nearest = s; }
    });

    /* Between two centres 190 km apart there is no tie to break; a reading that is nowhere near
       either one is a location the page should not act on. */
    if (!nearest || best > 60 || nearest.id === current) return;

    var url = new URL(here.dataset.url, window.location.origin);
    url.searchParams.set('stand', nearest.id);
    window.location.replace(url.toString());
  }, function () {
    /* No location: the stand on the page (his home stand) stays, and the picker above is there
       for a captain who knows he is at the other end. */
  }, { timeout: 8000, maximumAge: 120000 });
})();
</script>
<script>
(function () {
  /* After a walk-in lands, the form is back with the next free seat in it: the cursor goes to the
     name so the captain can take the next rider without touching the seat field. */
  if (location.hash !== '#addRider') return;
  var name = document.getElementById('riderName');
  if (!name) return;
  try { name.focus({ preventScroll: true }); } catch (e) { name.focus(); }
  var card = document.getElementById('addRider');
  if (card && card.scrollIntoView) card.scrollIntoView({ block: 'center' });
})();
</script>
@endsection
