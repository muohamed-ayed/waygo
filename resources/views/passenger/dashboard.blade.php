{{-- The rider's home: where to, the map and the assistant. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('اطلب رحلتك'))

@php
    $me = auth()->user();
    $stage = $activeRide?->stage;
    $steps = ['searching' => 'البحث عن كابتن', 'en_route' => 'الكابتن في الطريق', 'arrived' => 'وصل الكابتن', 'on_trip' => 'الرحلة جارية'];
    $order = array_keys($steps);
    /* The waiting-for-confirmation stage belongs to the "arrived" step: the captain is there and
       the rider still has to say go. */
    $idx = $stage ? array_search($stage === 'start_pending' ? 'arrived' : $stage, $order) : -1;
    $zone = $zones->firstWhere('slug', \App\Support\Cities::zoneSlug($me->city));
    $zoneJs = $zone ? [
        'center' => [floatval($zone->center_lat), floatval($zone->center_lng)],
        'zoom' => intval($zone->default_zoom),
        'bounds' => [
            [floatval($zone->bbox_south), floatval($zone->bbox_west)],
            [floatval($zone->bbox_north), floatval($zone->bbox_east)],
        ],
        'geojson' => $zone->geojson,
    ] : null;
    $rideJs = $activeRide ? [
        'id' => $activeRide->id,
        'pickup' => [floatval($activeRide->pickup_lat), floatval($activeRide->pickup_lng)],
        'dropoff' => [floatval($activeRide->dropoff_lat), floatval($activeRide->dropoff_lng)],
    ] : null;
    if ($activeRide && ! $activeRide->share_token) { $activeRide->update(['share_token' => \Illuminate\Support\Str::random(32)]); }
    $legUrl = $activeRide ? route('rides.leg', $activeRide) : null;
    $trackUrl = $activeRide ? route('rides.tracking', $activeRide) : null;
@endphp

@section('content')
<div class="wg-page-head">
  <div><h1 class="wg-title">{{ $activeRide ? 'رحلتك الآن' : 'إلى أين تريد الذهاب؟' }}</h1>
    <p class="wg-sub mb-0">{{ __('أهلاً') }} {{ $me->name }}{{ app()->getLocale() === 'en' ? ',' : '،' }} {{ \App\Support\Cities::label($me->city) }}. {{ __('الدفع كاش أو من المحفظة') }}</p>
    <div class="d-flex flex-wrap gap-2 mt-2">
      <span class="wg-tip" id="wgGreet"><i class="fa-solid fa-sun"></i> <span>{{ __('أهلاً بيك في الواحة') }}</span></span>
      <span class="wg-tip d-none" id="wgHeat"><i class="fa-solid fa-temperature-high"></i> <span>{{ __('الحر شديد الظهر — خد مياه معاك') }}</span></span>
      <span class="wg-tip"><i class="fa-solid fa-route"></i> <span>{{ __('الواحات: الخارجة، الداخلة، الفرافرة، باريس') }}</span></span>
    </div></div>
</div>

<div class="row g-4 wg-ride-layout">
  <div class="col-xl-4 d-flex flex-column gap-4">
    @if($activeRide)
    <section class="wg-card p-4" id="tripPanel">
      <div class="wg-section-head"><h2 class="wg-title h5">رحلة <bdi>#WG-{{ $activeRide->id }}</bdi></h2><span class="wg-pill" data-s="{{ $stage }}" id="stagePill">{{ $activeRide->stage_label }}</span></div>
      <div class="wg-eta-hero" id="etaHero">
        <span class="wg-eta-hero__label">الوقت المتبقي</span>
        <span class="wg-eta-hero__value" id="etaText">—</span>
      </div>
      <ol class="wg-steps wg-steps--bar mb-3" id="stepper">
        @foreach($steps as $k => $label)<li data-step="{{ $k }}" class="{{ array_search($k, $order) < $idx ? 'done' : (array_search($k, $order) === $idx ? 'now' : '') }}">{{ $label }}</li>@endforeach
      </ol>
      <div class="small wg-muted mb-2 d-none" id="searchNote"></div>
      <div class="wg-route-dots mb-3"><div class="p fw-bold">{{ $activeRide->pickup_point }}<small class="d-block wg-muted fw-normal">{{ \App\Support\Cities::label($activeRide->city) }}</small></div><div class="p to mt-2 fw-bold">{{ $activeRide->dropoff_point }}<small class="d-block wg-muted fw-normal">{{ \App\Support\Cities::label($activeRide->city) }}</small></div></div>
      <div class="wg-inset p-3 mb-3 small" id="driverBox">
        @if($activeRide->driver)
          @php $drvAvg = \App\Models\Ride::where('driver_id', $activeRide->driver_id)->whereNotNull('driver_rating')->avg('driver_rating'); @endphp
          <div class="fw-bold">{{ $activeRide->driver->name }} @if($drvAvg)<span class="wg-muted fw-normal"><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ \App\Support\Digits::ar(number_format($drvAvg, 1)) }}</span>@endif</div><div class="wg-muted">{{ $activeRide->driver->vehicle_details ?: 'بيانات المركبة قيد التحديث' }}</div>
          @if($activeRide->driver->phone)<a class="wg-btn-soft mt-2" href="tel:{{ $activeRide->driver->phone }}"><i class="fa-solid fa-phone"></i>{{ __('اتصل بالكابتن') }}</a>@endif
        @else
          <span class="wg-muted"><span class="wg-spin"></span> نبحث عن أقرب كابتن متصل في {{ \App\Support\Cities::label($me->city) }}…</span>
        @endif
      </div>
      <div class="d-flex justify-content-end small mb-3"><b>{{ \App\Support\Digits::ar(number_format($activeRide->fare_egp, 2)) }} ج.م · {{ $activeRide->paymentLabel() }}</b></div>
      <div class="small wg-muted mb-3">{{ config('waygo.ride_types')[$activeRide->ride_type]['label'] ?? 'اقتصادي' }}</div>
      @if($activeRide->offered_fare_egp !== null)
      {{-- What the captain sees and what he answered: the two prices side by side, so the rider
           never has to wonder whether his offer reached anyone. --}}
      @php
        $wgOffer = (float) $activeRide->offered_fare_egp;
        $wgQuoted = (float) ($activeRide->quoted_fare_egp ?? $activeRide->fare_egp);
        $wgOutcome = $activeRide->offer_outcome ?: 'pending';
      @endphp
      <div class="wg-inset p-3 mb-3" id="offerStatus">
        <div class="d-flex justify-content-between small"><span class="wg-muted">{{ __('عرضك') }}</span><b>{{ \App\Support\Digits::ar(number_format($wgOffer, 2)) }} ج.م</b></div>
        <div class="d-flex justify-content-between small mt-1"><span class="wg-muted">{{ __('الأجرة العادية') }}</span><b>{{ \App\Support\Digits::ar(number_format($wgQuoted, 2)) }} ج.م</b></div>
        <div class="small mt-2">
          @if($wgOutcome === 'accepted')
            <i class="fa-solid fa-circle-check" style="color:#f0873a"></i> {{ __('الكابتن قبل عرضك — هتتحسب') }} <b>{{ \App\Support\Digits::ar(number_format($wgOffer, 2)) }} ج.م</b>.
          @elseif($wgOutcome === 'declined')
            <i class="fa-solid fa-circle-info" style="color:#c9a227"></i> {{ __('الكابتن قبل الرحلة بالأجرة العادية، وعرضك مش مقبول — هتتحسب') }} <b>{{ \App\Support\Digits::ar(number_format($wgQuoted, 2)) }} ج.م</b>.
          @else
            <i class="fa-solid fa-paper-plane" style="color:#2563eb"></i> {{ __('عرضك وصل للكابتن. هو شايف الأجرة العادية وعرضك مع بعض، وبيقبل عرضك أو يكمل بالأجرة العادية.') }}
          @endif
        </div>
      </div>
      @endif
      @if($activeRide->start_requested_at && !$activeRide->started_at)
      {{-- The captain pressed start; the ride only begins when the rider says so here. --}}
      <form class="mb-2" action="{{ route('rides.confirm-start', $activeRide) }}" method="POST">@csrf @method('PATCH')<button class="wg-btn-primary w-100"><i class="fa-solid fa-circle-check"></i> الكابتن مستعد — أكد بدء الرحلة</button></form>
      @endif
      @if(in_array($activeRide->status, ['pending', 'accepted']) && !$activeRide->started_at)
      @php
        $cancelFee = $activeRide->status === 'accepted' ? (float) \App\Models\PlatformSetting::current()->cancellation_fee_egp : 0;
        $cancelFeeTxt = \App\Support\Digits::ar(number_format($cancelFee, 2)) . ' ' . __('ج.م');
      @endphp
      <form class="wg-ride-cancel" action="{{ route('rides.status', $activeRide) }}" method="POST" data-confirm="{{ $cancelFee > 0 ? 'سيتم احتساب رسوم إلغاء ' . $cancelFeeTxt . ' لأن الكابتن قبل الرحلة. متأكد؟' : 'إلغاء طلب الرحلة؟' }}" data-confirm-danger="1" data-confirm-ok="إلغاء الرحلة">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><select name="cancel_reason" class="form-select form-select-sm mb-2" aria-label="{{ __('سبب الإلغاء') }}"><option value="">{{ __('سبب الإلغاء (اختياري)') }}</option>@foreach(\App\Models\Ride::CANCEL_REASONS as $rk => $rl)<option value="{{ $rk }}">{{ $rl }}</option>@endforeach</select><button class="wg-btn-ghost w-100">إلغاء الرحلة @if($cancelFee > 0)<small>(رسوم {{ $cancelFeeTxt }})</small>@endif</button></form>
      @endif
      {{-- The arrival alarm and its tone belong to the centers / microbus flow, not the city ride.
           It is off here on purpose: the rider card shows the captain's live ETA and nothing rings. --}}
      @if($activeRide->status === 'accepted')<div class="mb-2">@include('partials.ride-chat', ['ride' => $activeRide])</div>@endif
      <div class="d-flex gap-2 mb-2">
        <button type="button" class="wg-btn-soft flex-fill" id="shareTrip"><i class="fa-solid fa-share-nodes"></i>{{ __('شارك رحلتي') }}</button>
      </div>
    </section>
    @else
    <section class="wg-card p-4">
      <div class="ds-grab"></div>
      <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
        <h2 class="ds-pname" style="font-size:15px;margin:0">{{ __('تفاصيل الرحلة') }}</h2>
        <span class="ds-lbl" style="margin:0">{{ \App\Support\Cities::label($me->city) }}</span>
      </div>

      {{-- The place card the sheet collapses to: the destination, one line of distance and time,
           and the fare. It fills in as soon as both points are on the map. --}}
      <div class="ds-placecard mb-2" id="placeCard" hidden>
        <div class="ds-pico">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg>
        </div>
        <div style="min-width:0">
          <div class="ds-pname" id="placeCardName">—</div>
          <div class="ds-pmeta" id="placeCardMeta">—</div>
        </div>
      </div>
      <form id="rideForm" class="d-grid gap-3">
        <div><label class="form-label"><i class="fa-solid fa-circle text-success ms-1" style="font-size:.6rem"></i>{{ __('نقطة الانطلاق') }}</label><input id="pickupLocation" class="form-control" placeholder="{{ __('اكتب اسم المكان أو استخدم موقعي') }}" autocomplete="off"></div>
        <div><label class="form-label"><i class="fa-solid fa-square text-danger ms-1" style="font-size:.6rem"></i>{{ __('الوجهة') }}</label><input id="dropoffLocation" class="form-control" placeholder="{{ __('اكتب اسم المكان (محل، مطعم، مستشفى...)') }}" autocomplete="off"></div>
        <div class="d-flex gap-2 wg-ride-quick"><button type="button" class="wg-btn-soft flex-fill" id="locateMe"><i class="fa-solid fa-location-crosshairs"></i>{{ __('موقعي الحالي') }}</button><button type="button" class="wg-btn-soft flex-fill" id="resetMap"><i class="fa-solid fa-rotate-right"></i>{{ __('إعادة تحديد') }}</button></div>
        <details class="ds-more">
          <summary>{{ __('خيارات إضافية') }}</summary>
          <div id="savedPlaces" class="d-flex flex-wrap gap-2 align-items-center mb-2"><span class="small wg-muted">{{ __('أماكنك:') }}</span><span id="savedList" class="d-flex flex-wrap gap-2"></span><input id="savedLabel" class="form-control form-control-sm" style="width:120px" maxlength="40" placeholder="{{ __('الاسم (البيت…)') }}"><button type="button" class="wg-chip-btn" id="savePlaceBtn" title="{{ __('احفظ الوجهة الحالية') }}"><i class="fa-regular fa-bookmark"></i>{{ __('احفظ الوجهة') }}</button></div>
        <div>
          <label class="form-label">{{ __('طريقة الدفع') }}</label>
          <div class="d-flex flex-wrap gap-2" role="group" id="payList">
            <button type="button" class="wg-btn-soft on" data-pay="cash"><i class="fa-solid fa-money-bill-wave"></i> {{ __('كاش') }}</button>
            <button type="button" class="wg-btn-soft" data-pay="wallet"><i class="fa-solid fa-wallet"></i> {{ __('المحفظة') }} ({{ \App\Support\Digits::ar(number_format((float) $me->wallet_balance_egp, 2)) }} {{ __('ج.م') }})</button>
            {{-- The four online methods open the checkout page after the request is sent. --}}
            @foreach(config('payments.methods') as $pmKey => $pm)
              <button type="button" class="wg-btn-soft" data-pay="{{ $pmKey }}"><i class="{{ str_starts_with($pm['icon'], 'fa-brands') ? $pm['icon'] : 'fa-solid ' . $pm['icon'] }}"></i> {{ app()->getLocale() === 'en' ? $pm['en'] : $pm['ar'] }}</button>
            @endforeach
          </div>
          {{-- One line about money, in the words a rider uses: cash goes to the captain, the
               wallet is charged from the balance, and the three online methods open their own
               payment page. No card number is ever asked for in this app. --}}
          <p class="small wg-muted mt-1 mb-0" id="payNote">{{ app()->getLocale() === 'en' ? 'Cash goes to the captain. The wallet is charged from your balance. Vodafone Cash, InstaPay and Apple Pay open their own payment page.' : 'كاش بتدفعه للكابتن. المحفظة بتتخصم من رصيدك. فودافون كاش وإنستاباي وApple Pay بيفتحوا صفحة دفع لوحدهم — ومفيش بيانات كارت في التطبيق.' }}</p>
        </div>
        <div>
          <label class="form-label">{{ __('كود خصم (اختياري)') }}</label>
          <div class="d-flex gap-2"><input id="promoInput" class="form-control" placeholder="{{ __('مثال: WELCOME') }}" maxlength="32" style="text-transform:uppercase"><button type="button" class="wg-btn-soft" id="promoApply">{{ __('تطبيق') }}</button></div>
          <div class="small mt-1" id="promoNote"></div>
        </div>
        </details>
        <div class="wg-inset p-3" id="quoteBox">
          <div class="d-flex justify-content-between small wg-muted fw-bold"><span>{{ __('المسافة') }}</span><span id="distanceText">—</span></div>
          <div class="d-flex justify-content-between small wg-muted fw-bold"><span>{{ __('الوقت التقريبي') }}</span><span id="durationText">—</span></div>
          <div class="d-flex justify-content-between align-items-end mt-2"><div><div class="small wg-muted">{{ __('الأجرة') }}</div><div class="h2 fw-black mb-0" id="fareText">— <small class="fs-6">{{ __('ج.م') }}</small></div></div><span class="wg-pill d-none" id="quoteBadge"></span></div>
          {{-- What the number is made of: start charge, kilometres, class multiplier. --}}
          <div class="wg-fare-breakdown" id="fareBreakdown" hidden></div>
          <div class="small wg-muted mt-2" id="quoteNote">{{ __('حدّد نقطتين على الخريطة لتظهر الأجرة.') }}</div>
          {{-- Haggling: the rider names his price, the captain takes it or lets it go. It only
               appears once there is a trip to haggle about (both points and the class), because
               an offer needs a fare to sit under. --}}
          <div class="mt-2 d-none" id="offerBox">
            <label class="form-label small mb-1" for="offerFare">{{ __('عرضك في السعر (اختياري)') }}</label>
            <div class="d-flex gap-2 align-items-center">
              <input id="offerFare" class="form-control form-control-sm" inputmode="decimal" placeholder="{{ __('اكتب السعر اللي يناسبك') }}" style="max-width:210px" aria-label="{{ __('عرضك في السعر') }}">
              <span class="small wg-muted">{{ __('ج.م') }}</span>
            </div>
            <div class="small wg-muted mt-1" id="offerHint">{{ __('الكابتن بيشوف الأجرة العادية وعرضك مع بعض، ويقبل أو يرفض.') }}</div>
          </div>
          <div id="intercityBox" class="wg-quote d-none" style="border-color:rgba(255,255,255,.45)">
            <div class="d-flex gap-2 align-items-start">
              <i class="fa-solid fa-road-circle-exclamation" style="color:#c9a227;margin-top:3px"></i>
              <div>
                <b id="intercityTitle">{{ __('الوجهة في مركز تاني') }}</b>
                <div class="small wg-muted mt-1" id="intercityText"></div>
              </div>
            </div>
            <button type="button" class="wg-btn-primary w-100 mt-3" id="intercityBtn"><i class="fa-solid fa-van-shuttle"></i>{{ __('اطلب رحلة بين المراكز') }}</button>
            <div class="small wg-muted mt-2">{{ __('الرحلات العادية داخل المركز الواحد بس. الرحلة دي سفر بين مركزين، والسعر بيظهر قبل التأكيد.') }}</div>
            <div class="wg-tip wg-tip-safety mt-2" role="note">
              <i class="fa-solid fa-triangle-exclamation"></i>
              <span>{{ __('طريق صحراوي: خد معاك مياه، واتفق مع الكابتن على نقطة الالتقاط قبل ما يتحرك.') }}</span>
            </div>
          </div>
        </div>
        <div class="wg-type-row">
          <div class="wg-types" id="typeList">
            @foreach(config('waygo.ride_types') as $key => $t)
            <button type="button" class="wg-type {{ $key === ($prefillType ?? 'economy') ? 'on' : '' }}" data-type="{{ $key }}"><i class="fa-solid {{ $t['icon'] }}"></i><b>{{ $t['label'] }}</b><small>{{ $t['hint'] }}</small>@php
              /* Each class has its own card: the least a ride of this class can cost. */
              $wgMinFare = \App\Models\PlatformSetting::current()->minimumFor($key);
              $wgMinFareTxt = \App\Support\Digits::ar(number_format($wgMinFare, fmod($wgMinFare, 1) ? 2 : 0));
            @endphp
            <span class="price" data-price="{{ $key }}" title="{{ __('أقل سعر للفئة') }}">{{ __('من') }} {{ $wgMinFareTxt }}</span></button>
            @endforeach
          </div>
        </div>
        <button class="wg-btn-primary" type="submit" id="requestBtn" disabled><i class="fa-solid fa-car-side"></i>{{ __('اطلب رحلتك') }}</button>
        <div class="small wg-muted text-center">{{ __('بإرسال الطلب أنت توافق على') }} <a href="{{ route('terms') }}">{{ __('شروط الاستخدام') }}</a>.</div>
      </form>
  @if($lastCancelled ?? null)
  {{-- A cancellation leaves money questions behind: what came back, from which method, and where
       the receipt is. It sits at the end of the booking card, under the order button: out of the
       way of a new booking, closable, and the receipt is one press from here. --}}
  <div class="wg-cancel-note" id="cancelNotice" role="status">
    <div class="wg-cancel-note__body">
      <b><i class="fa-solid fa-circle-xmark"></i>{{ __('الرحلة اتلغت') }} <bdi>#WG-{{ $lastCancelled->id }}</bdi></b>
      <span>{{ $lastCancelled->cancellationLines()[0] ?? '' }} · {{ $lastCancelled->paymentLabel() }} · <a href="{{ route('rides.receipt', $lastCancelled) }}">{{ __('الإيصال') }}</a></span>
    </div>
    <form class="wg-cancel-note__close" method="POST" action="{{ route('rides.cancel-notice', $lastCancelled) }}" data-cancel-dismiss>
      @csrf
      <button type="submit" aria-label="{{ __('إخفاء إشعار الإلغاء') }}" title="{{ __('إخفاء إشعار الإلغاء') }}"><i class="fa-solid fa-xmark"></i></button>
    </form>
  </div>
  @endif
    </section>
    @endif
  </div>

  <div class="col-xl-8">
    <section class="wg-card wg-map-card wg-map-fill wg-map-bleed h-100">
      <div class="d-flex justify-content-between align-items-center p-3 wg-map-head" style="border-bottom:1px solid var(--line)"><h2 class="wg-title h5">{{ $activeRide ? 'تتبّع الكابتن' : 'اختر نقاط رحلتك' }}</h2><span class="wg-sub"><i class="fa-solid fa-circle text-success" style="font-size:.55rem"></i>{{ __('الكباتن المتاحون ظاهرون على الخريطة') }}</span></div>
      <div class="wg-map-wrap" style="position:relative"><div id="passengerMap" data-map="google" class="wg-map"></div><div class="wg-map-loading" id="mapLoading" aria-live="polite"><span class="wg-skel-line"></span><span class="wg-skel-line short"></span><span class="small wg-muted mt-2">{{ __('بنحمّل الخريطة والكباتن…') }}</span></div><div class="wg-map-overlay" style="top:12px;inset-inline-start:12px"><span class="wg-map-chip d-none" id="mapChip"></span></div><div class="wg-map-ctl"><button type="button" id="mapLocate" class="wg-map-btn" title="{{ __('موقعي') }}" aria-label="{{ __('موقعي') }}"><i class="fa-solid fa-location-crosshairs"></i></button></div>
        <div class="wg-credit-line">{{ __('صور:') }} Esri, Maxar, Earthstar Geographics</div>
        <div class="wg-map-hint"><i class="fa-solid fa-hand-pointer"></i>{{ __('اضغط على الخريطة: أول ضغطة نقطة الانطلاق، والتانية الوجهة — واسحب الدبوس لو حبيت تعدّل.') }}</div></div>
    </section>
  </div>
</div>

<div class="wg-card p-4 mt-4">
  <div class="wg-section-head"><h2 class="wg-title h5">{{ __('سجل رحلاتك') }}</h2><span class="wg-pill" data-s="offline">{{ \App\Support\Digits::ar((string) $rides->total()) }} {{ __('رحلة') }}</span></div>
  <div class="wg-table-wrap"><div class="table-responsive">
    <div class="table-scroll"><table class="table align-middle">
      <thead><tr><th>{{ __('المسار') }}</th><th>{{ __('المسافة') }}</th><th>{{ __('الأجرة') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('التقييم') }}</th></tr></thead>
      <tbody>
        @forelse($rides as $ride)
        <tr>
          <td><div class="fw-bold">{{ $ride->pickup_point }}<small class="d-block wg-muted fw-normal">{{ \App\Support\Cities::label($ride->city) }}</small></div><small class="wg-muted">{{ __('إلى') }} {{ $ride->dropoff_point }}</small></td>
          <td>{{ \App\Support\Digits::ar($ride->distance_km) }} كم</td>
          <td class="fw-bold">{{ \App\Support\Digits::ar(number_format($ride->fare_egp, 2)) }} ج.م</td>
          <td><span class="wg-pill" data-s="{{ $ride->stage }}">{{ $ride->status_label }}</span>@if($ride->status === 'cancelled')@php $wgRefund = $ride->cancellationLines()[0] ?? null; @endphp@if($wgRefund)<small class="wg-refund-line">{{ $wgRefund }}</small>@endif@endif@if(in_array($ride->status, ['completed','cancelled']))<a class="wg-receipt-link" href="{{ route('rides.receipt', $ride) }}"><i class="fa-solid fa-receipt"></i>{{ __('الإيصال') }}</a>@endif</td>
          <td>
            @if($ride->status === 'completed' && !$ride->driver_rating)
              <form action="{{ route('rides.rating', $ride) }}" method="POST" class="d-flex align-items-center gap-2">@csrf
                <span class="wg-stars">@foreach([5,4,3,2,1] as $n)<input type="radio" name="rating" id="r{{ $ride->id }}-{{ $n }}" value="{{ $n }}" required><label for="r{{ $ride->id }}-{{ $n }}" title="{{ \App\Support\Digits::ar((string) $n) }}">★</label>@endforeach</span>
                <select name="tip_egp" class="form-select form-select-sm" style="width:auto" aria-label="{{ __('إكرامية') }}"><option value="0">{{ __('بدون إكرامية') }}</option><option value="5">{{ __('إكرامية') }} {{ \App\Support\Digits::ar('5') }}</option><option value="10">{{ __('إكرامية') }} {{ \App\Support\Digits::ar('10') }}</option><option value="20">{{ __('إكرامية') }} {{ \App\Support\Digits::ar('20') }}</option></select><button class="wg-btn-soft" style="padding:3px 10px">{{ __('إرسال') }}</button></form>
            @elseif($ride->driver_rating)<span class="text-warning">{{ \App\Support\Digits::ar(number_format((float) $ride->driver_rating, 1)) }} ★</span>
            @else <span class="wg-muted">—</span> @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="5"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-map-location-dot"></i></div><b>{{ __('لسه مفيش رحلات') }}</b>{{ __('أول مشوار بيبدأ من الخريطة. اطلب رحلتك وهتلاقيها هنا.') }}</div></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div></div>
  <div class="mt-3">{{ $rides->links() }}</div>
</div>
@include('partials.assistant')
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
  /* Closing the cancelled-ride notice: it goes away here, and the server remembers that this
     rider has read it so it does not come back on the next visit. Without JavaScript the form
     posts and the page reloads without it. */
  const cancelNotice = document.getElementById('cancelNotice');
  const cancelForm = cancelNotice ? cancelNotice.querySelector('form[data-cancel-dismiss]') : null;
  if (cancelForm) cancelForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const meta = document.querySelector('meta[name="csrf-token"]');
    try {
      const res = await fetch(cancelForm.action, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': meta ? meta.content : '', Accept: 'application/json' },
        body: new FormData(cancelForm),
      });
      if (!res.ok) throw new Error(String(res.status));
      cancelNotice.classList.add('is-gone');
      setTimeout(() => cancelNotice.remove(), 180);
    } catch (err) {
      cancelForm.submit();
    }
  });
  (() => {
    const h = new Date().getHours();
    const g = document.getElementById('wgGreet');
    if (g) g.lastElementChild.textContent = h < 12 ? @json(__('صباح الخير — أهلاً بيك في الواحة')) : (h < 17 ? @json(__('نهارك سعيد — أهلاً بيك في الواحة')) : @json(__('مساء الخير — أهلاً بيك في الواحة')));
    if (h >= 11 && h <= 16) document.getElementById('wgHeat')?.classList.remove('d-none');
  })();
  /* One map stack: the app's own map, with Google's tiles drawn as a layer on top when the key
     works. Google is the basemap and the rider map is the light road map in both themes; if Google
     refuses, its layer comes off in place over a map that is already drawn, so this screen never
     reloads and never waits on Google. */
  const GOOGLE = false;
  const $ = (id) => document.getElementById(id);
  const ZONE = @json($zoneJs);
  const CITY = @json($me->city);
  /* Open on the rider's own city at street zoom, and keep it there: the zones layer must not
     re-fit the whole governorate under us (that opened the map on empty desert at zoom 7). */
  // Wider screens show more ground, so open one step closer there and let the city fill the frame.
  const START_ZOOM = ZONE ? Math.max(ZONE.zoom + (window.innerWidth >= 1200 ? 2 : 2), 14) : 14;
  const MAP_START = { center: ZONE ? ZONE.center : [25.44, 30.55], zoom: START_ZOOM };
  const map = GOOGLE ? WG.googleMap.create('passengerMap', MAP_START) : WG.map.create('passengerMap', Object.assign({ zonesFit: false, places: false, satellite: true }, MAP_START));
  /* If Google builds the box and then refuses to draw, the app takes the box back. */
  if (GOOGLE) WG.googleMap.guard(map);
  if (GOOGLE && map && map.setOptions) {
    /* The map is always the light, daytime road map, whatever the theme is. A night-styled map
       turned the streets, the blocks and the names into a dark surface: the rider could not read
       where he was standing, and the car pins sat on a black field. */
    map.setOptions({
      /* Map type from the user's settings, and the light overlay stays as it is in both cases. */
      mapTypeId: (WG.prefs ? WG.prefs.val('mapType', 'roadmap') : 'roadmap'),
      styles: [],
      mapTypeControl: false, fullscreenControl: false, streetViewControl: false,
      zoomControl: false, clickableIcons: false,
      gestureHandling: 'greedy',
    });
    /* The app's own zoom, satellite and locate buttons: Google's bundled bar sat under the sheet
       and the dock, and its minus half was never on screen at all. */
    WG.googleMap.controls(map, {
      zoom: true, satellite: true, locate: true, locateLabel: @json(__('موقعي')),
      onLocate: () => { const b = document.getElementById('locateMe'); if (b) b.click(); },
    });
    const wrapEl = map.getDiv && map.getDiv().closest('.wg-map-wrap');
    if (wrapEl) wrapEl.classList.add('is-google');
  }
  /* The rider script was written against the app's own map API and switches to Google when it is
     available; these are the four calls Google does not have, so one code path drives both. */
  if (GOOGLE && map) {
    const gFit = map.fitBounds ? map.fitBounds.bind(map) : null;
    map.on = (events, fn) => { ['idle', 'zoom_changed', 'dragend'].forEach((e) => map.addListener(e, fn)); };
    map.once = (event, fn) => google.maps.event.addListenerOnce(map, event === 'tileload' ? 'idle' : event, fn);
    map.setView = (ll, zoom) => {
      const p = Array.isArray(ll) ? { lat: ll[0], lng: ll[1] } : ll;
      if (p && p.lat != null) map.setCenter(p);
      if (zoom) map.setZoom(zoom);
    };
    map.fitBounds = (pts, opts) => {
      if (pts && typeof pts.forEach !== 'function') { if (gFit) gFit(pts, opts); else map.fitBounds(pts); return; }
      const b = new google.maps.LatLngBounds();
      (pts || []).forEach((p) => b.extend(Array.isArray(p) ? { lat: p[0], lng: p[1] } : p));
      if (!b.isEmpty()) { if (gFit) gFit(b, opts); else map.fitBounds(b); }
    };
    map.invalidateSize = () => {};
    map.removeLayer = () => {};
    map.whenReady = (cb) => google.maps.event.addListenerOnce(map, 'idle', cb);
  }
  window.WG_RIDE_MAP = map;
  const remeasure = () => {
    try {
      map.invalidateSize();
    } catch (e) {}
  };
  window.addEventListener('load', remeasure);
  [200, 600, 1400, 2600].forEach((t) => setTimeout(remeasure, t));
  /* The zoom pill sits bottom-right, clear of the top band where the captain card and the map
     chips open, and lifted above the floating dock. */
  if (!GOOGLE && map.zoomControl) map.zoomControl.setPosition('topleft');
  /* The rider stands on the map as the person marker, at the phone's own position: the same
     marker the captain board uses, so one screen and the other read the same way. */
  let youPerson = null, youLL = null;
  if (!GOOGLE && navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(function (pos) {
      try {
        youLL = { lat: pos.coords.latitude, lng: pos.coords.longitude };
        youPerson = L.marker([youLL.lat, youLL.lng], { icon: WG.map.personIcon('searching'), keyboard: false, zIndexOffset: 800 }).addTo(map);
      } catch (e) { /* the map still works without it */ }
    }, function () {}, { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 });
  }
  /* Once the phone already allows location, the "tap the map" hint has done its job: it goes,
     and the map keeps the room. */
  if (navigator.permissions && navigator.permissions.query) {
    navigator.permissions.query({ name: 'geolocation' }).then(function (st) {
      if (st.state === 'granted') { const h = document.querySelector('.wg-map-hint'); if (h) h.classList.add('d-none'); }
    }).catch(function () {});
  }
  /* The trip strip lives on the map: distance, time and fare, all three driven by the destination. */
  const syncStrip = () => {
    const km = document.getElementById('stripKm'), eta = document.getElementById('stripEta'), fare = document.getElementById('stripFare'), box = document.getElementById('mapStrip');
    if (!km || !box) return;
    const num = (t) => (window.WG && WG.fmt && WG.fmt.digits ? WG.fmt.digits((t || '—').trim()) : (t || '—').trim());
    km.textContent = num($('distanceText')?.textContent);
    eta.textContent = num($('durationText')?.textContent);
    fare.textContent = num($('fareText')?.textContent);
    const empty = km.textContent === '—' && eta.textContent === '—' && fare.textContent === '—';
    box.classList.toggle('is-empty', empty);
    const hint = document.querySelector('.wg-map-hint');
    if (hint) hint.classList.toggle('d-none', !empty);
  };
  {
    const host = document.querySelector('.wg-map-wrap');
    if (host) {
      const d = document.createElement('div');
      d.className = 'wg-map-strip is-empty';
      d.id = 'mapStrip';
      d.innerHTML = '<span class="i"><i class="fa-solid fa-route"></i> <span id="stripKm">—</span></span>'
        + '<span class="sep"></span><span class="i"><i class="fa-regular fa-clock"></i> <span id="stripEta">—</span></span>'
        + '<span class="sep"></span><b class="fare" id="stripFare">—</b>';
      ['click', 'mousedown', 'touchstart', 'dblclick', 'wheel'].forEach((ev) => d.addEventListener(ev, (e) => e.stopPropagation()));
      host.appendChild(d);
    }
  }
  /* The form is a bottom sheet over the map on a phone. Start it in peek so the map keeps a
     real tappable area, and give it a grip: without this the sheet covers 74% of the screen
     and a tap meant for the map lands on the form. */
  {
    const layout = document.querySelector('.wg-ride-layout');
    const sheet = layout ? layout.querySelector(':scope > .col-xl-4') : null;
    if (layout && sheet) {
      const grip = document.createElement('button');
      grip.type = 'button';
      grip.className = 'wg-sheet-grip';
      grip.setAttribute('aria-label', @json(__('اطوي أو اعرض لوحة الحجز')));
      grip.innerHTML = '<i></i><span></span>';
      const label = () => {
        const peek = layout.classList.contains('is-peek');
        grip.querySelector('span').textContent = peek ? @json(__('اعرض التفاصيل')) : @json(__('اطوي اللوحة')) ;
        grip.setAttribute('aria-expanded', peek ? 'false' : 'true');
      };
      const phone = () => window.matchMedia('(max-width:767.98px)').matches;
      if (phone()) layout.classList.add('is-peek');
      grip.addEventListener('click', (e) => {
        e.preventDefault(); e.stopPropagation();
        layout.classList.toggle('is-peek');
        label();
        setTimeout(() => { try { map.invalidateSize(); } catch (err) {} }, 260);
      });
      sheet.insertBefore(grip, sheet.firstChild);
      label();
    }
  }
  if (ZONE) {
    // Exposed for the route-width check: the zoom test drives this exact instance.
    window.WG_MAP_INSTANCE = map;
    if (GOOGLE) { WG.googleMap.outline(map, ZONE, { color: '#f0873a' }); }
    else if (ZONE.geojson) {
      const zoneLayer = L.geoJSON(ZONE.geojson, { style: { color: '#f0873a', weight: 2, opacity: .85, fillColor: '#f0873a', fillOpacity: .05 }, interactive: false }).addTo(map);
      if (zoneLayer.getLayers()[0] && zoneLayer.getLayers()[0]._path) zoneLayer.getLayers()[0]._path.classList.add('wg-zone-glow');
    } else L.rectangle(ZONE.bounds, { color: '#f0873a', weight: 2, opacity: .85, fillOpacity: .05, interactive: false }).addTo(map);
  }
  const chip = (msg, act) => {
    const c = $('mapChip');
    c.classList.toggle('d-none', !msg);
    c.classList.toggle('is-action', !!(msg && act));
    c.dataset.act = msg && act ? act : '';
    if (act) c.setAttribute('role', 'button'); else c.removeAttribute('role');
    c.innerHTML = msg || '';
  };
  // The captain count is a real control: it recentres on the captains in range.
  $('mapChip')?.addEventListener('click', () => {
    const c = $('mapChip');
    if (c.dataset.act !== 'cars') return;
    const cars = (window.__wgCars || []).filter((d) => d.lat != null);
    if (!cars.length) return;
    if (cars.length === 1) { map.setView([cars[0].lat, cars[0].lng], Math.max(map.getZoom(), 15), { animate: true }); return; }
    map.fitBounds(cars.map((d) => [d.lat, d.lng]), { padding: [48, 48], maxZoom: 15 });
  });
  // Pickup is valid anywhere inside the markaz polygon (the tight service box is only a fallback),
  // so a tap on the visible map is not rejected just because it is outside the old city box.
  const inside = (ll) => !ZONE || WG.geo.inZone(ZONE, ll.lat, ll.lng) || WG.geo.inService(ZONE, ll.lat, ll.lng);

  /* captains around the passenger (cars). Passengers see captains only, never other passengers. */
  map.on('zoomend moveend', () => nearby.declutter && nearby.declutter());
  /* The captain's own name, and the car he drives only when the account carries one: the word
       "captain" belongs to the name, so it is never printed a second time under it. */
  const captainCard = (d) => '<strong>' + WG.esc(d.name || @json(__('كابتن'))) + '</strong>'
    + (d.vehicle ? '<br>' + WG.esc(d.vehicle) : '')
    + '<br><span class="wg-pill" data-s="' + (d.busy ? 'busy' : 'online') + '">' + (d.busy ? @json(__('في رحلة')) : @json(__('متاح الآن'))) + '</span>';
  const nearby = new (GOOGLE ? WG.googleMap.Fleet : WG.map.Fleet)(map, { duration: 5000, popup: captainCard });
@if(!$activeRide || $activeRide->status === 'pending')
  WG.poll(async () => {
    const r = await WG.api(@json(route('passenger.captains')));
    if (!r.ok) return;
    const list = Array.isArray(r.data) ? r.data : [];
    list.forEach((d) => nearby.upsert(d));
    document.getElementById('mapLoading')?.classList.add('is-done');
    nearby.prune(new Set(list.map((d) => String(d.id))));
    nearby.declutter && nearby.declutter();
    window.__wgCars = list;
    const free = list.filter((d) => !d.busy).length;
    chip(free ? '<i class="fa-solid fa-car-side"></i> ' + WG.t(@json(__(':n كابتن في النطاق · اعرضهم')), { n: WG.fmt.digits(String(free)) }) : '<i class="fa-solid fa-car-side"></i> ' + @json(__('لا يوجد كباتن متاحون حالياً')), free ? 'cars' : null);
  }, 6000);
@endif
@if(!$activeRide)
  let pickup = null, dropoff = null, pm = null, dm = null, line = null, seq = 0;
  document.getElementById('mapLocate')?.addEventListener('click', () => {
    if (pickup && pickup.lat != null) { map.setView([pickup.lat, pickup.lng], Math.max(map.getZoom(), 15), { animate: true }); return; }
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition(
      (pos) => map.setView([pos.coords.latitude, pos.coords.longitude], 15, { animate: true }),
      () => {}, { timeout: 8000, maximumAge: 60000 });
  });
  let rideType = @json($prefillType ?? 'economy'), payMethod = 'cash', fares = null, promo = '', lastQuote = null;
  const showFares = () => {
    document.querySelectorAll('[data-price]').forEach((el) => { el.textContent = fares && fares[el.dataset.price] != null ? WG.fmt.egp(fares[el.dataset.price]) : '—'; });
    if (fares && fares[rideType] != null) $('fareText').innerHTML = WG.fmt.egp(fares[rideType]) + ' <small class="fs-6">{{ __('ج.م') }}</small>';
    syncStrip();
  };
  $('promoApply').addEventListener('click', () => { promo = $('promoInput').value.trim().toUpperCase(); $('promoNote').textContent = ''; quote(); });
  $('typeList').addEventListener('click', (e) => {
    const b = e.target.closest('[data-type]'); if (!b) return;
    rideType = b.dataset.type;
    document.querySelectorAll('#typeList .wg-type').forEach((x) => {
      const on = x === b;
      x.classList.toggle('on', on);
      x.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    showFares();
    /* The lines under the fare belong to the class on screen: repaint them from the same quote. */
    if (lastQuote) paintBreakdown(lastQuote);
  });
  /* The chosen type is announced on load too, so the styling and the screen reader agree. */
  document.querySelectorAll('#typeList .wg-type').forEach((x) => x.setAttribute('aria-pressed', x.classList.contains('on') ? 'true' : 'false'));
  $('payList').addEventListener('click', (e) => { const b = e.target.closest('[data-pay]'); if (!b) return; payMethod = b.dataset.pay; document.querySelectorAll('#payList [data-pay]').forEach((x) => x.classList.toggle('on', x === b)); });
  // Server-side reverse lookup: Google Places (New) first, so a tap on a shop reads as that shop's name.
  const reverse = async (lat, lng) => {
    try {
      const r = await fetch(WG.routes.placesReverse + '?lat=' + lat + '&lng=' + lng, { headers: { Accept: 'application/json' } });
      const d = await r.json();
      return d.name || (lat.toFixed(5) + ', ' + lng.toFixed(5));
    } catch (e) { return lat.toFixed(5) + ', ' + lng.toFixed(5); }
  };
  /* Reverse geocoding answers with whatever the map data calls the spot, and in town that is
     often a Latin business name. A rider reads Arabic: keep the answer only if it is Arabic,
     otherwise take the nearest Arabic name around it, otherwise say plainly that this is a
     point on the map (not "my location" - it is not). */
  const AR_NAME = /[\u0600-\u06FF]/;
  const POINT_NAME = @json(__('موقع محدد على الخريطة'));
  const mapLabel = async (lat, lng) => {
    const first = await rev(lat, lng);
    /* Whatever the map data calls this exact point is the name of this exact point: an Arabic
           name, a Latin one, the name of the shop he is pointing at. The old code threw that answer
           away when it was not Arabic and borrowed the nearest Arabic name instead, which is how a
           tap near a cafe called "Paris Cafe" came back named after a cafe somewhere else. */
    if (first && first !== POINT_NAME && !/^\s*\d/.test(first)) return first;
    try {
      const r = await fetch(WG.routes.placesNearby + '?lat=' + lat + '&lng=' + lng, { headers: { Accept: 'application/json' } });
      const d = await r.json();
      const near = (d.results || []).find((x) => x && x.name && (x.dist_m == null || x.dist_m <= 60));
      if (near) return near.name;
    } catch (e) { /* offline: the honest fallback below still holds */ }
    return POINT_NAME;
  };
  // Type a place name (Arabic or English) and pick it: marker, route and fare follow.
  WG.routes.placesSearch = @json(route('places.search'));
  WG.routes.placesReverse = @json(route('places.reverse'));
  WG.routes.placesNearby = @json(route('places.nearby'));
  // Bias the local search to the rider's city, not the markaz polygon's centre (that one sits in the desert).
  const pickBias = () => pickup || (ZONE && ZONE.center ? { lat: ZONE.center[0], lng: ZONE.center[1] } : (map.getCenter ? { lat: map.getCenter().lat, lng: map.getCenter().lng } : null));
  /* The name he picked is the name the trip carries: the picker hands its own result straight to
     the map instead of asking the map data to guess a name for the same coordinates. */
  if (WG.placePicker) WG.placePicker($('pickupLocation'), { bias: pickBias, nearby: true, onPick: (p) => place({ lat: p.lat, lng: p.lng }, 'pickup', p.name) });
  if (WG.placePicker) WG.placePicker($('dropoffLocation'), { bias: pickBias, nearby: true, onPick: (p) => place({ lat: p.lat, lng: p.lng }, 'dropoff', p.name) });
  // A destination picked on the map or by the assistant: /rides?dest=lat,lng,NAME
  // Sets the destination marker and name first, then tries the current location for pickup,
  // and tells the passenger plainly what is still missing. Route and fares follow once both exist.
  const goThere = async () => {
    let raw = null;
    try { raw = new URLSearchParams(location.search).get('dest'); } catch (e) {}
    if (!raw) { try { raw = sessionStorage.getItem('wg-dest'); } catch (e) {} }
    if (!raw) return;
    const bits = raw.split(',');
    const dLat = parseFloat(bits[0]), dLng = parseFloat(bits[1]);
    let dName = bits.slice(2).join(',').trim();
    try { dName = decodeURIComponent(dName); } catch (e) { /* already decoded */ }
    if (!isFinite(dLat) || !isFinite(dLng)) return;
    try { sessionStorage.setItem('wg-dest', raw); } catch (e) {}
    try {
      await WG.zones.load();
      await place({ lat: dLat, lng: dLng }, 'dropoff', dName || null);
      if (!dropoff) { // outside the service area: the toast already said why; keep the name visible
        if (dName) $('dropoffLocation').value = dName;
        return;
      }
      if (GOOGLE) { map.panTo({ lat: dLat, lng: dLng }); map.setZoom(13); } else map.setView([dLat, dLng], 13);
      try { sessionStorage.removeItem('wg-dest'); } catch (e) {}
      if (!pickup) {
        const askPickup = (why) => {
          chip(WG.t(@json(__('الوجهة: :place')), { place: WG.esc(dName || @json(__('المكان اللي اخترته'))) }) + ' · ' + why);
          WG.toast(@json(__('حدّد نقطة الانطلاق')), why, 'warn');
          $('pickupLocation').focus();
        };
        if (!navigator.geolocation || !window.isSecureContext) {
          askPickup(@json(__('المتصفح بيمنع تحديد الموقع على الرابط ده، اكتب مكان الانطلاق أو اضغط على الخريطة.')));
        } else {
          navigator.geolocation.getCurrentPosition(async (g) => {
            const ll = { lat: g.coords.latitude, lng: g.coords.longitude };
            showYou(ll);
            if (inside(ll)) { await place(ll, 'pickup'); chip(''); } else askPickup(WG.t(@json(__('موقعك الحالي خارج نطاق :c، اكتب مكان الانطلاق أو اضغط على الخريطة.')), { c: WG.cityLabel(CITY) }));
          }, () => askPickup(@json(__('مقدرناش نحدد موقعك. اكتب مكان الانطلاق أو اضغط على الخريطة.'))), { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 });
        }
      }
    } catch (e) {
      console.error('[WAYGO] go-there failed', e);
      if (dName) $('dropoffLocation').value = dName;
      WG.toast(@json(__('مقدرناش نحدد الوجهة')), @json(__('اكتب اسم المكان في خانة الوجهة أو اضغط على الخريطة.')), 'warn');
    }
  };
  // showYou and the click handlers are defined further down, so start once the page script has run.
  setTimeout(goThere, 350);
  const clearQuote = (note) => {
    $('distanceText').textContent = '—'; $('durationText').textContent = '—'; $('fareText').innerHTML = '— <small class="fs-6">{{ __('ج.م') }}</small>';
    fares = null; showFares();
    $('quoteBadge').classList.add('d-none'); $('quoteNote').textContent = note || @json(__('حدّد نقطتين على الخريطة لتظهر الأجرة.')); $('requestBtn').disabled = true; line = WG.route.clear(map, line);
    lastQuote = null; offerReady(null);
  };
  /* The offer box has nothing to haggle about until the trip exists: it opens with a quote, and
     the floor is written as a number he can check against the fare, not as a percentage alone. */
  const offerReady = (d) => {
    const box = $('offerBox'), hint = $('offerHint'), input = $('offerFare');
    if (!box) return;
    const fare = d && d.breakdown ? Number(d.breakdown.total_egp) : null;
    const open = fare !== null && isFinite(fare) && fare > 0;
    box.classList.toggle('d-none', !open);
    if (!open) { if (input) input.value = ''; return; }
    const floorPct = Math.round(Number(@json((float) \App\Models\PlatformSetting::current()->negotiation_floor_pct)));
    const floor = Math.round(fare * floorPct) / 100;
    if (hint) hint.textContent = WG.t(@json(__('الكابتن بيشوف الأجرة العادية (:fare ج.م) وعرضك مع بعض، ويقبل أو يرفض. أقل عرض بنقبله :floor ج.م، لأن ده :pct٪ من الأجرة.')), { fare: WG.fmt.digits(fare.toFixed(2)), floor: WG.fmt.digits(floor.toFixed(2)), pct: WG.fmt.digits(String(floorPct)) });
    if (input) input.placeholder = WG.t(@json(__('أقل من :fare ج.م؟ اكتب عرضك')), { fare: WG.fmt.digits(fare.toFixed(2)) });
  };
  const quote = async () => {
    if (!pickup || !dropoff) { if (pickup || dropoff) clearQuote(@json(__('حدّد النقطة التانية (الانطلاق والوجهة) لتظهر الأجرة والمسار.'))); return; }
    const my = ++seq; clearQuote(@json(__('جارٍ حساب المسار والأجرة…')));
    const r = await WG.route.estimate(pickup, dropoff, promo, rideType);
    if (my !== seq) return; // a newer selection won
    if (!r.ok) return clearQuote(r.message || @json(__('تعذر حساب الأجرة الآن.')));
    const d = r.data;
    $('distanceText').textContent = WG.units.km(d.distance_km);
    $('durationText').textContent = d.duration_min ? WG.t(@json(__('≈ :n دقيقة')), { n: WG.fmt.digits(String(Math.round(d.duration_min))) }) : '—';
    fares = d.fares || { economy: d.fare_egp }; lastQuote = d; showFares();
    $('promoNote').className = 'small mt-1 ' + (d.promo ? 'text-success' : 'text-danger');
    $('promoNote').textContent = d.promo ? (WG.t(@json(__('تم تطبيق :code: :label')), { code: d.promo.code, label: d.promo.label })) : (d.promo_invalid ? @json(__('كود الخصم غير صالح أو منتهي.')) : '');
    const b = $('quoteBadge'); b.classList.remove('d-none'); b.dataset.s = d.ok ? 'completed' : 'pending'; b.textContent = d.ok ? @json(__('مسار طريق فعلي')) : @json(__('تقدير تقريبي'));
    $('quoteNote').textContent = d.ok ? @json(__('الأجرة محسوبة على مسافة الطريق الفعلية.')) : @json(__('تعذر حساب مسار الطريق؛ الأجرة مبنية على مسافة تقريبية ولن يُرسم مسار.'));
    /* Late-night price: say it out loud instead of letting the rider discover it in the number. */
    if (d.night) $('quoteNote').textContent += ' ' + WG.t(@json(__('زيادة ليلية :p٪ من ١١ بالليل لـ ٦ الصبح.')), { p: WG.fmt.digits(String(Math.round(d.night_pct))) });
    { const zc = WG.zones.chip(pickup, dropoff); if (zc) $('quoteNote').textContent += ' ' + zc + '.'; }
    // The online methods open the city-ride checkout; a between-centres request is settled with
    // the captain, so those buttons step out of the way instead of failing validation.
    const intercityQuote = !!(d.markaz && d.markaz.same === false);
    document.querySelectorAll('#payList [data-pay]').forEach((x) => {
      const online = !['cash', 'wallet'].includes(x.dataset.pay);
      x.classList.toggle('d-none', intercityQuote && online);
      if (intercityQuote && online && x.classList.contains('on')) { const c = document.querySelector('#payList [data-pay="cash"]'); if (c) c.click(); }
    });
    const ib = $('intercityBox');
    if (d.markaz && d.markaz.same === false) {
      // In-city prices for a 190 km trip are nonsense: show only the intercity price.
      fares = null; showFares();
      if (d.intercity) $('fareText').innerHTML = WG.fmt.egp(d.intercity.fare_egp) + ' <small class="fs-6">{{ __('ج.م') }}</small>';
      const to = (d.markaz.dropoff && d.markaz.dropoff.name) || @json(__('مركز تاني'));
      const from = (d.markaz.pickup && d.markaz.pickup.name) || @json(__('مركزك'));
      $('intercityTitle').textContent = WG.t(@json(__('المكان ده في :to مش :from')), { to: to, from: from });
      const q = d.intercity ? (d.intercity.km + ' ' + @json(__('كم')) + ' · ' + WG.fmt.egp(d.intercity.fare_egp) + ' ' + @json(__('ج.م'))) : '';
      $('intercityText').textContent = WG.t(@json(__('الرحلة العادية داخل المركز الواحد بس. للسفر لـ :to لازم تروح مركز :from الأول، أو اطلب رحلة بين المراكز من هنا: :q')), { to: to, from: from, q: q });
      ib.classList.remove('d-none');
      $('requestBtn').disabled = true;
    } else if (ib) {
      ib.classList.add('d-none');
    }
    paintBreakdown(d);
    offerReady(d);
    line = WG.route.clear(map, line);
    if (d.ok && d.geometry) { line = WG.route.draw(map, d.geometry); /* The same frame on both providers, computed from the route itself. */ WG.route.fit(map, line, { pad: 0.1, maxZoom: 16 }); }
    $('requestBtn').disabled = false;
  };
  const rev = async (lat, lng) => { try { const t = await reverse(lat, lng); return t || (lat.toFixed(5) + ', ' + lng.toFixed(5)); } catch (e) { return lat.toFixed(5) + ', ' + lng.toFixed(5); } };
  /* The fare is not one number out of nowhere: it is written as the lines a rider can read.
     No symbols to decode — every line says in words what it is and what it costs. */
  const paintBreakdown = (d) => {
    const box = $('fareBreakdown');
    if (!box) return;
    const b = d && d.breakdown;
    if (!b) { box.hidden = true; box.innerHTML = ''; return; }
    const egp = (v) => WG.fmt.egp(v);
    const rows = [];
    const kmTxt = WG.fmt.digits(Number(b.km).toFixed(2).replace(/\.?0+$/, ''));
    const rateTxt = WG.fmt.digits(Number(b.per_km_egp).toFixed(2));
    rows.push('<span>' + @json(__('فتح العداد')) + '</span><b>' + egp(b.opening_egp) + '</b>');
    rows.push('<span>' + WG.t(@json(__('المسافة :km كم، والكيلو بـ :rate ج.م')), { km: kmTxt, rate: rateTxt }) + '</span><b>' + egp(b.distance_egp) + '</b>');
    if (b.minimum_applied) rows.push('<span>' + WG.t(@json(__('أقل سعر للفئة :min ج.م — الفرق علينا')), { min: WG.fmt.digits(Number(b.minimum_egp).toFixed(2)) }) + '</span><b>' + egp(b.minimum_egp) + '</b>');
    if (b.discount_egp) rows.push('<span>' + @json(__('خصم كود')) + '</span><b>− ' + egp(b.discount_egp) + '</b>');
    rows.push('<span>' + @json(__('الإجمالي')) + '</span><b>' + egp(b.total_egp) + '</b>');
    box.innerHTML = rows.map((r) => '<div class="wg-fare-row">' + r + '</div>').join('');
    box.hidden = false;
  };
  const place = async (ll, type, label) => {
    // Pickup must be in your own markaz. A destination outside it is allowed on purpose:
    // the quote then explains it is in another markaz and offers the intercity flow.
    if (!WG.zones.contains(ll.lat, ll.lng)) return WG.toast(@json(__('خارج نطاق الخدمة')), WG.zones.message(), 'warn');
    if (type === 'pickup' && !inside(ll)) return WG.toast(@json(__('خارج نطاق الخدمة')), WG.t(@json(__('اختر نقطة انطلاق داخل :c.')), { c: WG.cityLabel(CITY) }), 'warn');
    const p = { lat: ll.lat, lng: ll.lng };
    const mk = (kind, t) => GOOGLE ? WG.googleMap.marker(map, {lat:ll.lat,lng:ll.lng}, t === 'A' ? @json(__('نقطة الانطلاق')) : @json(__('الوجهة')), kind === 'pickup' ? '#2563eb' : '#dc2626', true) : L.marker(ll, { icon: WG.map.pin(kind, t), draggable: true }).addTo(map);
    if (type === 'pickup') {
      pickup = p;
      /* The start dot and the rider dot are the same point: keep the start dot only, so the
         pickup never stacks on top of the live position marker. */
      /* "My current location" puts the start pin on his own spot, so the blue dot goes: two marks on
               the same place read as two different points. The radius follows the fix's accuracy, because
               a laptop's Wi-Fi fix can be a few hundred metres wide. */
      const nearMe = Math.max(60, window.WG_ACC || 0);
      if (youLL && Math.hypot((p.lat - youLL.lat) * 111320, (p.lng - youLL.lng) * 100500) < nearMe) {
        /* map.removeLayer is Leaflet's; on Google the marker is removed with setMap(null).
           Without that, the blue dot stayed under the blue pin and read as two points. */
        if (youPerson) { map.removeLayer(youPerson); youPerson = null; }
        if (youMk) { GOOGLE ? youMk.setMap(null) : map.removeLayer(youMk); youMk = null; }
        if (youAccuracy) { GOOGLE ? youAccuracy.setMap(null) : map.removeLayer(youAccuracy); youAccuracy = null; }
      }
      if (pm) { GOOGLE ? pm.setPosition(p) : pm.setLatLng(ll); } else { pm = mk('pickup', 'A'); if (GOOGLE) pm.addListener('dragend', () => { const q=pm.getPosition(); place({lat:q.lat(),lng:q.lng()}, 'pickup'); }); else pm.on('dragend', () => place(pm.getLatLng(), 'pickup')); }
// The button says "my current location", so the label says that too: a GPS point is not a shop
      // that happens to be 20 m away. The pin carries the coordinates for the captain.
      $('pickupLocation').value = @json(__('جارٍ تحديد العنوان…')); $('pickupLocation').value = label || await mapLabel(p.lat, p.lng);
    } else {
      dropoff = p; if (dm) { GOOGLE ? dm.setPosition(p) : dm.setLatLng(ll); } else { dm = mk('dropoff', 'B'); if (GOOGLE) dm.addListener('dragend', () => { const q=dm.getPosition(); place({lat:q.lat(),lng:q.lng()}, 'dropoff'); }); else dm.on('dragend', () => place(dm.getLatLng(), 'dropoff')); }
      $('dropoffLocation').value = label || @json(__('جارٍ تحديد العنوان…')); if (!label) $('dropoffLocation').value = await mapLabel(p.lat, p.lng);
    }
    // One point only: go to it, so the rider sees the pin instead of the middle of the markaz.
    // With both points, quote() fits the two together and draws the line.
    if (!(pickup && dropoff)) {
      const one = type === 'pickup' ? pickup : dropoff;
      if (one) { if (GOOGLE) { map.setCenter(one); map.setZoom(15); } else map.setView([one.lat, one.lng], 15); }
    }
    quote();
  };
  let googleClickAt = 0;
  /* A pan is not a tap. Both the Maps click and the container fallback go through this, so
     dragging the map never drops a point where the finger stopped. */
  const mapEl0 = document.getElementById('passengerMap');
  let downAt = null;
  mapEl0.addEventListener('pointerdown', (ev) => { downAt = { x: ev.clientX, y: ev.clientY, t: Date.now() }; }, true);
  mapEl0.addEventListener('touchstart', (ev) => {
    const t = ev.touches && ev.touches[0];
    if (t) downAt = { x: t.clientX, y: t.clientY, t: Date.now() };
  }, { capture: true, passive: true });
  const wasDrag = (x, y) => {
    if (!downAt) return false;
    const moved = Math.hypot(x - downAt.x, y - downAt.y);
    const held = Date.now() - downAt.t;
    downAt = null;
    return moved > 8 || held > 600;
  };
  if (GOOGLE) {
    map.addListener('click', (e) => {
      googleClickAt = Date.now();
      const dom = e.domEvent || {};
      if (wasDrag(dom.clientX || 0, dom.clientY || 0)) return;
      place({ lat: e.latLng.lat(), lng: e.latLng.lng() }, pickup ? 'dropoff' : 'pickup');
    });
    // Safety net: if the Maps click never reaches us (overlay, custom control, odd browser), the
    // container click still sets the point through the map projection.
    let proj = null;
    const ov = new google.maps.OverlayView();
    ov.onAdd = () => {}; ov.onRemove = () => {}; ov.draw = () => { proj = ov.getProjection(); };
    ov.setMap(map);
    mapEl0.addEventListener('click', (ev) => {
      if (wasDrag(ev.clientX, ev.clientY)) return;
      if (Date.now() - googleClickAt < 900 || !proj) return;
      const r = ev.currentTarget.getBoundingClientRect();
      const ll = proj.fromContainerPixelToLatLng(new google.maps.Point(ev.clientX - r.left, ev.clientY - r.top));
      if (ll) place({ lat: ll.lat(), lng: ll.lng() }, pickup ? 'dropoff' : 'pickup');
    });
  } else map.on('click', (e) => place(e.latlng, pickup ? 'dropoff' : 'pickup'));
  let youMk = null, youAccuracy = null;
  /* How wide the fix is, drawn around the pin. A Wi-Fi fix on a laptop can be a few hundred
     metres wide: the pin stays on the point the browser gave, and the circle says how much of
     that point is a guess instead of the screen quietly claiming his doorstep. */
  const showAccuracy = (ll, metres) => {
    const radius = Math.max(0, Number(metres) || 0);
    if (!radius) {
      if (youAccuracy) { GOOGLE ? youAccuracy.setMap(null) : map.removeLayer(youAccuracy); youAccuracy = null; }
      return;
    }
    if (GOOGLE) {
      if (youAccuracy) { youAccuracy.setCenter(ll); youAccuracy.setRadius(radius); }
      else youAccuracy = new google.maps.Circle({ map, center: ll, radius, clickable: false,
        fillColor: '#2563eb', fillOpacity: 0.12, strokeColor: '#2563eb', strokeOpacity: 0.45, strokeWeight: 1, zIndex: 5 });
    } else if (youAccuracy) { youAccuracy.setLatLng([ll.lat, ll.lng]); youAccuracy.setRadius(radius); }
    else youAccuracy = L.circle([ll.lat, ll.lng], { radius, color: '#2563eb', weight: 1, opacity: .45, fillColor: '#2563eb', fillOpacity: .12, interactive: false }).addTo(map);
  };
  const showYou = (ll) => {
    window.WG_HERE = { lat: ll.lat, lng: ll.lng };
    youLL = { lat: ll.lat, lng: ll.lng };
    if (GOOGLE) {
      if (youMk) youMk.setPosition(ll);
      else youMk = new google.maps.Marker({ map, position: ll, title: @json(__('موقعك')), zIndex: 999, clickable: false,
        icon: { path: google.maps.SymbolPath.CIRCLE, scale: 9, fillColor: '#2563eb', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 } });
    } else if (youMk) youMk.setLatLng([ll.lat, ll.lng]);
    else youMk = L.marker([ll.lat, ll.lng], { interactive: false, zIndexOffset: 900,
      icon: L.divIcon({ className: '', iconSize: [20, 20], iconAnchor: [10, 10], html: '<span class="wg-you"></span>' }) }).addTo(map);
  };
  /* The screen asks for the fix once when it opens, and the button asks again: two lookups running
     at the same time put the same answer on the screen twice, one box on top of the other. */
  let locating = false;
  $('locateMe').onclick = async () => {
    if (!navigator.geolocation) return WG.toast(@json(__('المتصفح لا يدعم تحديد الموقع')), @json(__('اضغط على الخريطة لتحديد نقطة الانطلاق.')), 'err');
    if (locating) return;
    locating = true;
    const btn = $('locateMe'); btn.disabled = true; btn.classList.add('is-busy');
    const done = () => { locating = false; btn.disabled = false; btn.classList.remove('is-busy'); };
    navigator.geolocation.getCurrentPosition(async (p) => {
      done();
      const ll = { lat: p.coords.latitude, lng: p.coords.longitude };
      const acc = Math.round((p.coords && p.coords.accuracy) || 0);
      window.WG_ACC = acc;
      if (GOOGLE) { map.panTo(ll); map.setZoom(16); } else map.setView([ll.lat, ll.lng], 16);
      showYou(ll);
      if (!inside(ll)) {
        /* Only now is it true: the fix really did land outside the centre he is riding in. */
        WG.toast(WG.t(@json(__('موقعك خارج نطاق :c')), { c: WG.cityLabel(CITY) }), @json(__('اختار نقطة انطلاق جوّه النطاق من الخريطة.')), 'warn');
      } else {
        showAccuracy(ll, acc);
        await place(ll, 'pickup', @json(__('موقعي الحالي')));
        /* On a laptop the browser places him by Wi-Fi, not by GPS. The circle on the map already
           shows how wide the fix is, so this says it once, in one line, and stops. */
        if (acc > 150) {
          WG.toast(@json(__('دقة موقعك')), WG.t(@json(__('الدبوس على أقرب نقطة للمتصفح، والدائرة حواليه بتوضح إنها دقيقة حوالي :m متر — اسحبه لو مش على بابك.')), { m: WG.fmt.digits(String(acc)) }), 'info', 9000);
        } else {
          showAccuracy(ll, 0);
        }
      }
    }, (err) => {
      done();
      const denied = err && err.code === 1;
      WG.toast(denied ? @json(__('إذن الموقع مرفوض')) : @json(__('تعذر تحديد موقعك')), denied ? @json(__('فعّل إذن الموقع للموقع من إعدادات المتصفح، أو اضغط على الخريطة.')) : @json(__('جرّب مرة تانية أو اضغط على الخريطة.')), 'warn');
    }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 });
  };
  /* The start point is where he is standing, so the screen asks for it once when it opens
     instead of making him hunt for the button. A refusal or a slow fix leaves the map tappable. */
  setTimeout(() => { if (!pickup) { try { $('locateMe').onclick(); } catch (e) { /* the map is still tappable */ } } }, 900);

  /* Saved places: one tap sets the destination. */
  const SAVED_URL = @json(route('places.saved'));
  const renderSaved = (list) => {
    const box = $('savedList'); box.innerHTML = '';
    list.forEach((p) => {
      const b = document.createElement('span'); b.className = 'wg-chip-btn';
      b.innerHTML = '<i class="fa-solid ' + WG.esc(p.icon) + '"></i> ' + WG.esc(p.label) + ' <i class="fa-solid fa-xmark rm" title="{{ __('حذف') }}"></i>';
      b.onclick = (ev) => {
        if (ev.target.classList.contains('rm')) { WG.api(SAVED_URL + '/' + p.id, { method: 'DELETE' }).then(loadSaved); return; }
        const ll = { lat: p.lat, lng: p.lng };
        if (GOOGLE) { map.panTo(ll); } else map.setView([ll.lat, ll.lng], 14);
        place(ll, 'dropoff').then(() => { $('dropoffLocation').value = p.label; });
      };
      box.appendChild(b);
    });
  };
  const loadSaved = () => WG.api(SAVED_URL).then((r) => renderSaved((r.data && r.data.places) || [])).catch(() => {});
  $('savePlaceBtn').onclick = async () => {
    if (!dropoff) return WG.toast(@json(__('حدّد الوجهة الأول')), @json(__('اختار وجهة على الخريطة وبعدين احفظها.')), 'warn');
    const label = ($('savedLabel').value.trim() || $('dropoffLocation').value.trim()).slice(0, 40);
    if (!label) return;
    $('savedLabel').value = '';
    const r = await WG.api(SAVED_URL, { method: 'POST', body: { label: label, address: $('dropoffLocation').value, lat: dropoff.lat, lng: dropoff.lng, icon: /بيت|منزل|home/i.test(label) ? 'fa-house' : /شغل|عمل|work/i.test(label) ? 'fa-briefcase' : 'fa-star' } });
    if (r.ok) { WG.toast(@json(__('اتحفظ')), label, 'ok'); loadSaved(); } else WG.toast(@json(__('تعذر الحفظ')), r.message || '', 'err');
  };
  loadSaved();
  if (WG.prefs.val('autoLocate', false) && !@json($prefillDest ?? null)) setTimeout(() => $('locateMe').click(), 600);
  // Destination handed over from the Discover cards ("go there"), kept through login.
  const PREFILL = @json($prefillDest ?? null);
  if (PREFILL) {
    const ll = { lat: PREFILL.lat, lng: PREFILL.lng };
    if (GOOGLE) { map.setCenter(ll); map.setZoom(Math.max(map.getZoom(), 12)); } else { map.setView([ll.lat, ll.lng], 12); }
    place(ll, 'dropoff').then(() => { if (PREFILL.name) $('dropoffLocation').value = PREFILL.name; });
  }
  $('resetMap').onclick = () => { seq++; pickup = dropoff = null; [pm, dm].forEach((m) => { if(m) GOOGLE ? m.setMap(null) : map.removeLayer(m); }); pm = dm = null; $('pickupLocation').value = ''; $('dropoffLocation').value = ''; clearQuote(); if (ZONE) { if(GOOGLE){map.setCenter({lat:ZONE.center[0],lng:ZONE.center[1]});map.setZoom(Math.min(ZONE.zoom+1,13));}else map.flyTo(ZONE.center,Math.min(ZONE.zoom+1,13));} };
  $('rideForm').addEventListener('submit', async (e) => {
    e.preventDefault(); if (!pickup || !dropoff) return;
    const btn = $('requestBtn'); btn.disabled = true; btn.innerHTML = '<span class="wg-spin"></span> ' + @json(__('جارٍ إرسال الطلب…'));
    /* A request that never answers must not leave him on a dead button: after 15 s the button
       comes back and the page reloads, which also shows a ride that is already running. */
    const reset = () => { clearTimeout(watchdog); btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-car-side"></i> ' + @json(__('اطلب رحلتك')); };
    const watchdog = setTimeout(() => { WG.toast(@json(__('الطلب أخد وقت أطول من المعتاد')), @json(__('بنجدّد الصفحة عشان تشوف حالة الرحلة.')), 'info'); location.reload(); }, 15000);
    const r = await WG.api(@json(route('rides.store')), { method: 'POST', body: { city: CITY, pickup_point: $('pickupLocation').value, dropoff_point: $('dropoffLocation').value, pickup_lat: pickup.lat, pickup_lng: pickup.lng, dropoff_lat: dropoff.lat, dropoff_lng: dropoff.lng, payment_method: payMethod, ride_type: rideType, promo_code: promo || null, offer_fare: ($('offerFare') && $('offerFare').value.trim() !== '') ? $('offerFare').value.trim() : null } });
    // An online method sends the rider straight to the checkout; cash and wallet go back to the map.
    if (r.ok && r.data && r.data.pay_url) { location.href = r.data.pay_url; return; }
    if (r.ok) { clearTimeout(watchdog); location.reload(); return; }
    clearTimeout(watchdog);
    /* 409: a ride is already running. Show it instead of leaving the form spinning. */
    if (r.status === 409) {
      WG.toast(@json(__('عندك رحلة شغّالة')), r.message || @json(__('استنى الرحلة الحالية تخلص أو الغيها.')), 'warn', 9000);
      setTimeout(() => location.reload(), 1200);
      return;
    }
    WG.toast(@json(__('تعذر إرسال الطلب')), r.message, 'err', 8000);
    reset();
  });
@else
  /* On a live ride the loading scrim was never dismissed, so it sat over the map for the whole
     trip and hid the route under a "loading the map" message. */
  const mapLoader = document.getElementById('mapLoading');
  if (mapLoader) {
    const loaderDone = () => mapLoader.classList.add('is-done');
    if (GOOGLE) { map.addListener('idle', loaderDone); setTimeout(loaderDone, 1200); }
    else { map.once('tileload', loaderDone); map.whenReady(() => setTimeout(loaderDone, 900)); }
  }
  const RIDE = @json($rideJs), START = @json($stage);
  const P = RIDE.pickup, D = RIDE.dropoff;
  if (GOOGLE) { const a=WG.googleMap.marker(map,{lat:P[0],lng:P[1]},@json(__('نقطة الانطلاق')),'#2563eb'); const b=WG.googleMap.marker(map,{lat:D[0],lng:D[1]},@json(__('الوجهة')),'#dc2626'); } else { L.marker(P, { icon: WG.map.pin('pickup', 'A') }).addTo(map).bindPopup(@json(__('نقطة الانطلاق'))); L.marker(D, { icon: WG.map.pin('dropoff', 'B') }).addTo(map).bindPopup(@json(__('الوجهة'))); } WG.route.fit(map, [P, D], { pad: 0.1, maxZoom: 16 });
  const fleet = new (GOOGLE ? WG.googleMap.Fleet : WG.map.Fleet)(map, { duration: 5000, popup: (d) => '<strong>' + WG.esc(d.name) + '</strong><br>' + WG.esc(d.vehicle || '') });
  const order = ['searching', 'en_route', 'arrived', 'on_trip'], labels = { searching: @json(__('جارٍ البحث عن كابتن')), en_route: @json(__('الكابتن في الطريق إليك')), arrived: @json(__('الكابتن وصل نقطة الالتقاط')), on_trip: @json(__('الرحلة جارية')) };
  let stage = START, leg = null, lastLeg = null;

  const drawLeg = async (drv) => {
    const r = await WG.api(@json($legUrl));
    leg = WG.route.clear(map, leg);
    if (r.ok && r.data.ok && r.data.geometry) {
      leg = WG.route.draw(map, r.data.geometry);
      /* Under a minute the rounded number is a zero, which reads as "no time at all":
               say "less than a minute" instead, and keep the distance in metres under 1 km. */
      const mins = Number(r.data.duration_min);
      const nText = !isFinite(mins) ? '—' : (mins < 1 ? @json(__('أقل من دقيقة')) : WG.fmt.digits(String(Math.round(mins))) + ' ' + @json(__('دقيقة')));
      const km = Number(r.data.distance_km);
      const dText = !isFinite(km) ? '—' : (km < 1 ? WG.fmt.digits(km.toFixed(2)) : WG.fmt.digits(km.toFixed(1))) + ' ' + @json(__('كم'));
      /* Once the captain is at the pickup there is no arrival to estimate any more, and an
         "arriving in 11 minutes" under "captain has arrived" contradicts itself. */
      const atPickup = (stage === 'arrived' || stage === 'start_pending') && r.data.leg === 'to_pickup';
      $('etaText').textContent = atPickup
        ? @json(__('الكابتن مستني عند نقطة الالتقاط'))
        : WG.t(r.data.leg === 'to_pickup' ? @json(__('الكابتن يصل خلال ≈ :n · :d')) : @json(__('الوصول للوجهة خلال ≈ :n · :d')), { n: nText, d: dText });
      lastEta = r.data.duration_min; lastLegKind = r.data.leg; alarmEta();
      chip('');
    } else if (r.ok || r.status === 200) {
      chip('<i class="fa-solid fa-triangle-exclamation"></i> ' + @json(__('تعذر رسم مسار الطريق الآن'))); $('etaText').textContent = @json(__('تعذر حساب الوقت المتبقي'));
    }
    lastLeg = { t: Date.now(), lat: drv?.lat, lng: drv?.lng };
  };

  $('intercityBtn')?.addEventListener('click', async () => {
    if (!pickup || !dropoff) return;
    const btn = $('intercityBtn');
    const quoteText = $('intercityText').textContent;
    const ok = await WG.confirm(WG.t(@json(__('رحلة بين المراكز: :q')), { q: quoteText }) + '\n\n' + @json(__('السعر تقديري على المسافة، والكابتن بيشوفها كرحلة سفر ويوافق عليها. تأكد الطلب؟')), { okText: @json(__('أكد رحلة السفر')), danger: false });
    if (!ok) return;
    btn.disabled = true;
    const r = await WG.api(@json(route('rides.intercity')), { method: 'POST', body: {
      pickup_point: $('pickupLocation').value || @json(__('نقطة الانطلاق')),
      dropoff_point: $('dropoffLocation').value || @json(__('الوجهة')),
      pickup_lat: pickup.lat, pickup_lng: pickup.lng,
      dropoff_lat: dropoff.lat, dropoff_lng: dropoff.lng,
      payment_method: payMethod, confirmed: 'accepted',
    } });
    if (r.ok) { WG.toast(@json(__('تم إرسال طلب رحلة بين المراكز')), @json(__('هنبلغك أول ما كابتن يقبل.')), 'ok'); setTimeout(() => location.reload(), 1200); }
    else { btn.disabled = false; WG.toast(@json(__('تعذر إرسال الطلب')), r.message, 'err', 8000); }
  });

  /* Arrival alarm: one setting for the trip. It fires when the captain actually starts moving
     toward the pickup, and again the chosen minutes before he gets there. Each fires once, never
     after he has arrived, and the latch holds when the estimate goes back up and comes down. */
  const ALARM_KEY = 'alarm_' + RIDE.id;
  const alarm = Object.assign({ move: false, min: null, moveFired: false, etaFired: false }, WG.prefs.val(ALARM_KEY, {}));
  let lastEta = null, lastLegKind = null, moveRef = null;
  const alarmBox = $('alarmBox');
  const alarmPaint = () => {
    if (!alarmBox) return;
    alarmBox.querySelectorAll('[data-alarm]').forEach((b) => {
      const k = b.dataset.alarm;
      const on = k === 'move' ? alarm.move : (k === 'custom' ? (alarm.min != null && [5, 10, 15].indexOf(alarm.min) < 0) : alarm.min === Number(k));
      b.classList.toggle('is-on', on);
    });
  };
  const alarmSave = () => { WG.prefs.set(ALARM_KEY, alarm); alarmPaint(); };
  /* The two alarm tones live in public/sounds and follow the same mute switch as the rest of the
     app, so a rider who silenced the message chime is not shouted at by the arrival alarm. */
  const ALARM_SND = { moved: @json(asset('sounds/alarm-moved.mp3')), arrived: @json(asset('sounds/alarm-arrived.mp3')) };
  const alarmSound = (kind) => {
    try {
      if (WG.sound && WG.sound.isMuted && WG.sound.isMuted()) return;
      const a = new Audio(ALARM_SND[kind] || ALARM_SND.moved);
      a.volume = 0.9;
      const p = a.play();
      if (p && p.catch) { p.catch(() => {}); }
    } catch (e) { /* a browser that blocks audio still gets the banner */ }
  };
  const alarmAsk = () => { try { if (window.Notification && Notification.permission === 'default') Notification.requestPermission(); } catch (e) { /* the banner is enough */ } };
  const alarmFire = (title, body, kind) => {
    /* Off for the city ride: the arrival alarm is a centers / microbus feature. */
    if (!$('alarmBox')) return;
    alarmSound(kind || 'moved');
    WG.toast(title, body, 'ok', 12000);
    try { if (window.Notification && Notification.permission === 'granted') new Notification(title, { body: body, tag: ALARM_KEY }); } catch (e) { /* the banner still stands */ }
  };
  const alarmMoved = () => {
    if (!alarm.move || alarm.moveFired || stage !== 'en_route') return false;
    alarm.moveFired = true; alarmSave();
    alarmFire(@json(__('الكابتن اتحرك')), @json(__('الكابتن بدأ يتحرك في طريقه إليك.')), 'moved');
    return true;
  };
  /* The stage change to en_route reloads the page so the driver box is drawn again, and that reload
     used to wipe the banner before he could see it. The alarm leaves a marker and the banner comes
     back once after the reload. */
  try {
    if (sessionStorage.getItem('wgAlarmFlash') === ALARM_KEY) {
      sessionStorage.removeItem('wgAlarmFlash');
      setTimeout(() => alarmFire(@json(__('الكابتن اتحرك')), @json(__('الكابتن بدأ يتحرك في طريقه إليك.')), 'moved'), 600);
    }
  } catch (e) { /* no session storage: the notification path still stands */ }
  /* The arrival alarm is the second tone. The stage change reloads the page for the driver box, so
     the marker below brings the banner and the sound back once after that reload. */
  try {
    if (sessionStorage.getItem('wgArrivedFlash') === ALARM_KEY) {
      sessionStorage.removeItem('wgArrivedFlash');
      setTimeout(() => alarmFire(@json(__('الكابتن وصل نقطة الالتقاط')), @json(__('الكابتن مستنيك عند نقطة الالتقاط.')), 'arrived'), 700);
    }
  } catch (e) { /* the toast on the live stage change still fires */ }
  const alarmEta = () => {
    if (alarm.min == null || alarm.etaFired || lastEta == null) return;
    if (lastLegKind !== 'to_pickup' || stage !== 'en_route') return;
    if (lastEta > alarm.min) return;
    alarm.etaFired = true; alarmSave();
    alarmFire(@json(__('الكابتن قرب يوصل')), WG.t(@json(__('فاضل ≈ :n دقيقة على وصوله لنقطة الالتقاط.')), { n: WG.fmt.digits(String(Math.round(lastEta))) }), 'arrived');
  };
  if (alarmBox) {
    const muteBtn = $('alarmMute');
    if (muteBtn) {
      const paintMute = () => {
        const m = !!(WG.sound && WG.sound.isMuted && WG.sound.isMuted());
        muteBtn.classList.toggle('is-off', m);
        muteBtn.setAttribute('aria-pressed', m ? 'true' : 'false');
        const ic = muteBtn.querySelector('i');
        if (ic) ic.className = m ? 'fa-solid fa-volume-xmark' : 'fa-solid fa-volume-high';
      };
      muteBtn.addEventListener('click', () => {
        if (WG.sound && WG.sound.setMuted) WG.sound.setMuted(!WG.sound.isMuted());
        paintMute();
      });
      paintMute();
    }
    alarmBox.querySelectorAll('[data-alarm]').forEach((b) => b.addEventListener('click', () => {
      const k = b.dataset.alarm;
      if (k === 'custom') { $('alarmCustomWrap').classList.toggle('d-none'); if ($('alarmCustom')) $('alarmCustom').focus(); return; }
      alarmAsk();
      if (k === 'move') { alarm.move = !alarm.move; alarm.moveFired = false; }
      else { const m = Number(k); alarm.min = alarm.min === m ? null : m; alarm.etaFired = false; }
      alarmSave();
    }));
    const okBtn = $('alarmCustomOk');
    if (okBtn) okBtn.addEventListener('click', () => {
      const raw = String($('alarmCustom').value || '').replace(/[\u0660-\u0669]/g, (d) => String('0123456789'.indexOf(d)));
      const v = parseInt(raw, 10);
      if (!v || v < 1 || v > 60) { WG.toast(@json(__('وقت غير صالح')), @json(__('اكتب عدد دقايق من 1 إلى 60.')), 'warn'); return; }
      alarmAsk(); alarm.min = v; alarm.etaFired = false; alarmSave();
      $('alarmCustomWrap').classList.add('d-none'); $('alarmCustom').value = '';
    });
    alarmPaint();
  }

  const poller = WG.poll(async () => {
    const r = await WG.api(@json($trackUrl));
    if (!r.ok) { chip('<i class="fa-solid fa-triangle-exclamation"></i> ' + @json(__('انقطع الاتصال — نحاول مجدداً'))); return; }
    const d = r.data;
    if (d.status === 'completed' || d.status === 'cancelled') { location.reload(); return; }
    /* A rider sitting alone with no captain should hear it, and that cancelling now costs nothing. */
    const sNote = $('searchNote');
    if (sNote) {
      if (d.status === 'pending' && Number(d.pending_minutes) >= 4) {
        sNote.textContent = WG.t(@json(__('مفيش كابتن قبل لحد دلوقتي، وبقالك :n دقايق مستني. تقدر تلغي مجانًا وتجرب تاني.')), { n: WG.fmt.digits(String(d.pending_minutes)) });
        sNote.classList.remove('d-none');
      } else if (d.status !== 'pending') { sNote.classList.add('d-none'); }
    }
    if (d.stage !== stage) { // live stage change, no reload
      stage = d.stage; $('stagePill').dataset.s = stage; $('stagePill').textContent = d.stage_label;
      const c = order.indexOf(stage === 'start_pending' ? 'arrived' : stage);
      document.querySelectorAll('#stepper li').forEach((li) => { const i = order.indexOf(li.dataset.step); li.className = i < c ? 'done' : (i === c ? 'now' : ''); });
      if (stage === 'en_route' && alarmMoved()) {
        try { sessionStorage.setItem('wgAlarmFlash', ALARM_KEY); } catch (e) { /* the notification still fires */ }
      }
      if (stage === 'arrived') {
        try { sessionStorage.setItem('wgArrivedFlash', ALARM_KEY); } catch (e) { /* the toast below still fires */ }
        alarmFire(@json(__('الكابتن وصل نقطة الالتقاط')), @json(__('الكابتن مستنيك عند نقطة الالتقاط.')), 'arrived');
      }
      if (!d.driver || stage === 'en_route') location.reload(); // driver box is server-rendered
    }
    /* The captain's position moving is the alarm he asked for: waiting turned into on the way. */
    if (d.driver && d.driver.lat != null && stage === 'en_route' && alarm.move && !alarm.moveFired) {
      if (moveRef == null) moveRef = { lat: d.driver.lat, lng: d.driver.lng };
      else if (WG.geo.distanceM(moveRef.lat, moveRef.lng, d.driver.lat, d.driver.lng) > 30) alarmMoved();
    }
    if (d.driver && d.driver.lat != null) {
      fleet.upsert({ id: 'drv', name: d.driver.name, vehicle: d.driver.vehicle, lat: d.driver.lat, lng: d.driver.lng, heading: d.driver.heading, online: d.driver.live, busy: true });
      const moved = lastLeg && lastLeg.lat != null ? WG.geo.distanceM(lastLeg.lat, lastLeg.lng, d.driver.lat, d.driver.lng) : 9999;
      if (!lastLeg || moved > 150 || Date.now() - lastLeg.t > 60000) drawLeg(d.driver);
    } else if (!lastLeg) { lastLeg = { t: Date.now() }; drawLeg(null); }
  }, 5000);
  document.addEventListener('wg:notify', () => poller.run());

  /* Safety: share live GPS with the operations team during the trip, and the trip-share link. */
  if (navigator.geolocation) {
    let lastSent = 0, here = null;
    navigator.geolocation.watchPosition((p) => {
      here = { lat: p.coords.latitude, lng: p.coords.longitude };
      if (Date.now() - lastSent < 10000) return;
      lastSent = Date.now();
      WG.api(@json(route('passenger.location')), { method: 'POST', body: here });
    }, () => {}, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
    window.__wgHere = () => here;
  }
  $('shareTrip')?.addEventListener('click', async () => {
    const url = @json(route('share.view', $activeRide->share_token ?? 'none'));
    try { if (navigator.share) { await navigator.share({ title: 'WAYGO', text: @json(__('تابع رحلتي مباشرة')), url }); return; } await navigator.clipboard.writeText(url); WG.toast(@json(__('تم نسخ رابط الرحلة')), @json(__('أرسله لمن تثق به ليتابع رحلتك مباشرة.')), 'ok'); } catch (e) { WG.toast(@json(__('رابط الرحلة')), url, 'info', 12000); }
  });
@endif
});
</script>

@if(! $activeRide)
{{-- The sheet carries the destination card: it mirrors the quote the map already computes, so the
     rider sees where he is going, how far, and how much, without reading the whole form. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
  var card = document.getElementById('placeCard');
  var name = document.getElementById('placeCardName');
  var meta = document.getElementById('placeCardMeta');
  var box = document.querySelector('.wg-ride-layout #quoteBox') || document.getElementById('quoteBox');
  var dist = box ? box.querySelector('#distanceText') : null;
  var dur = box ? box.querySelector('#durationText') : null;
  var fare = box ? box.querySelector('#fareText') : null;
  var drop = document.getElementById('dropoffLocation');
  if (!card || !dist || !fare) return;

  /* One source for the numbers: the quote the app itself renders in the sheet. The card is a
     mirror of it, never a second calculation, so the two can never disagree. */
  function sync() {
    var has = dist.textContent && dist.textContent.trim() !== '—';
    card.hidden = !has;
    if (!has) return;
    if (name) name.textContent = (drop && drop.value.trim()) || @json(__('الوجهة'));
    var d = dist.textContent.trim();
    var t = (dur && dur.textContent.trim() !== '—') ? dur.textContent.trim() : null;
    var f = fare.textContent.trim();
    if (meta) meta.textContent = (t ? d + ' · ' + t : d) + (f && f !== '—' ? ' · ' + f : '');
  }

  [dist, dur, fare].forEach(function (el) {
    if (!el) return;
    new MutationObserver(sync).observe(el, { childList: true, characterData: true, subtree: true });
  });
  if (drop) drop.addEventListener('input', sync);
  sync();
});
</script>
@endif

@endsection
