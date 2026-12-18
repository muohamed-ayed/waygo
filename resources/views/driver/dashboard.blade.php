{{-- The city captain's dashboard: his rides and his live state. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('لوحة الكابتن'))

@php
    $me = auth()->user();
    $stage = $activeRide?->stage;
    $steps = [['accepted', 'قبلت الرحلة'], ['arrived', 'وصلت للراكب'], ['started', 'بدأت الرحلة'], ['done', 'إنهاء']];
    $doneUpTo = match ($stage) { 'en_route' => 0, 'arrived' => 1, 'start_pending' => 2, 'on_trip' => 2, default => -1 };
    $activeJs = $activeRide ? [
        'id' => $activeRide->id,
        'stage' => $stage,
        'pickup' => [floatval($activeRide->pickup_lat), floatval($activeRide->pickup_lng)],
        'dropoff' => [floatval($activeRide->dropoff_lat), floatval($activeRide->dropoff_lng)],
    ] : null;
    $lastJs = $me->current_lat !== null ? [floatval($me->current_lat), floatval($me->current_lng)] : null;
    $zoneJs = $zone ? ['center' => [floatval($zone->center_lat), floatval($zone->center_lng)], 'zoom' => intval($zone->default_zoom)] : null;
    $legUrl = $activeRide ? route('rides.leg', $activeRide) : null;
@endphp

@section('content')
<div class="wg-page-head">
  <div>
    <h1 class="wg-title">لوحة الكابتن</h1>
    @php $myAvg = \App\Models\Ride::where('driver_id', $me->id)->whereNotNull('driver_rating')->avg('driver_rating'); @endphp
    <p class="wg-sub mb-0">{{ \App\Support\Cities::label($me->city) }} · كل طلب واضح قبل القبول، وأرباحك محسوبة بشفافية.@if($myAvg) · تقييمك <i class="fa-solid fa-star" style="color:#e0a526"></i> {{ number_format($myAvg, 1) }}@endif</p>
  </div>
  @if(!$verificationPending)
  <div class="d-flex align-items-center gap-2">
    <span class="wg-pill" data-s="{{ $me->is_online ? 'online' : 'offline' }}" id="onlineBadge">{{ $me->is_online ? 'متصل' : 'غير متصل' }}</span>
    <button id="onlineToggle" class="wg-btn-primary" type="button"><i class="fa-solid fa-power-off"></i> <span id="onlineToggleText">{{ $me->is_online ? 'إيقاف استقبال الطلبات' : 'ابدأ استقبال الطلبات' }}</span></button>
  </div>
  @endif
</div>

@if($verificationPending)
  <div class="wg-card p-5 text-center">
    <div class="wg-empty">
      <div class="ico text-warning"><i class="fa-solid fa-shield-halved"></i></div>
      @if($verificationStatus === 'rejected')
        <h2 class="wg-title h4">مقدرناش نعتمد حسابك</h2>
        <p class="wg-sub mb-3">راجع بياناتك ومستنداتك من صفحة الحساب ثم تواصل مع الإدارة لإعادة المراجعة.</p>
      @else
        <h2 class="wg-title h4">حسابك قيد مراجعة الإدارة</h2>
        <p class="wg-sub mb-3">بعد مراجعة بيانات المركبة والمستندات واعتماد الحساب ستظهر لك الطلبات المتاحة في مركزك، وسنُخطرك هنا فور الاعتماد.</p>
      @endif
      <a href="{{ route('profile.show') }}" class="wg-btn-soft">فتح صفحة الحساب</a>
    </div>
  </div>
@else
  <div class="row g-3 mb-4" id="driverStats">
    <div class="col-6 col-xl-3"><div class="wg-kpi" data-tone="success"><div class="top"><span class="label">أرباح اليوم</span><span class="chip"><i class="fa-solid fa-sun"></i></span></div><div class="value">{!! \App\Support\Digits::moneySplit($todayEarnings) !!}<small>ج.م</small></div><div class="hint">بعد عمولة المنصة</div></div></div>
    <div class="col-6 col-xl-3"><div class="wg-kpi"><div class="top"><span class="label">إجمالي أرباحك</span><span class="chip"><i class="fa-solid fa-wallet"></i></span></div><div class="value">{!! \App\Support\Digits::moneySplit($driverEarnings) !!}<small>ج.م</small></div><div class="hint">منذ البداية</div></div></div>
    <div class="col-6 col-xl-3"><div class="wg-kpi wg-kpi-count" data-tone="info"><div class="top"><span class="label">رحلات مكتملة</span><span class="chip"><i class="fa-solid fa-route"></i></span></div><div class="value">{{ number_format((float) $driverTrips) }}</div><div class="hint">أُنهيت بنجاح</div></div></div>
    {{-- What he carries to the office tonight: the cash in his hand and the commission he owes. --}}
    <div class="col-6 col-xl-3"><div class="wg-kpi" data-tone="warning"><div class="top"><span class="label">عمولة النهارده</span><span class="chip"><i class="fa-solid fa-hand-holding-dollar"></i></span></div><div class="value">{!! \App\Support\Digits::moneySplit($todayCommission) !!}<small>ج.م</small></div><div class="hint">عمولة المنصة</div></div></div>
    <div class="col-6 col-xl-3"><div class="wg-kpi" data-tone="info"><div class="top"><span class="label">كاش معاك</span><span class="chip"><i class="fa-solid fa-money-bill-wave"></i></span></div><div class="value">{!! \App\Support\Digits::moneySplit($todayCash) !!}<small>ج.م</small></div><div class="hint">تسلّمه للمكتب</div></div></div>
    <div class="col-6 col-xl-3"><div class="wg-kpi wg-kpi-count" data-tone="warning"><div class="top"><span class="label">طلبات متاحة</span><span class="chip"><i class="fa-solid fa-bell"></i></span></div><div class="value" id="kpiRequests">{{ number_format((float) $availableRides->count()) }}</div><div class="hint">في {{ \App\Support\Cities::label($me->city) }}</div></div></div>
  </div>

  @php
    $walletNow = (float) $me->wallet_balance_egp;
    $ratedCount = \App\Models\Ride::where('driver_id', $me->id)->whereNotNull('driver_rating')->count();
    $myAvgNow = \App\Models\Ride::where('driver_id', $me->id)->whereNotNull('driver_rating')->avg('driver_rating');
  @endphp
  @if($walletNow < 0)
  <div class="wg-card p-3 mb-3 d-flex align-items-center gap-2" style="border-color:rgba(217,103,92,.5)">
    <i class="fa-solid fa-hand-holding-dollar" style="color:#d9675c"></i>
    <div class="small">عليك للمكتب <b>{{ \App\Support\Digits::ar(number_format(abs($walletNow), 2)) }} ج.م</b> عمولة. بتتخصم لما تسلّم الكاش، وبتفضل شغال عادي.</div>
  </div>
  @endif
  @if($ratedCount >= 10 && $myAvgNow !== null && (float) $myAvgNow < 4.0)
  <div class="wg-card p-3 mb-3 d-flex align-items-center gap-2" style="border-color:rgba(224,165,38,.55)">
    <i class="fa-solid fa-star-half-stroke" style="color:#e0a526"></i>
    <div class="small">تقييمك {{ \App\Support\Digits::ar(number_format((float) $myAvgNow, 1)) }}. لو نزل تحت ٣.٥ استقبال الطلبات بيتوقف لحد ما الإدارة تراجع حسابك.</div>
  </div>
  @endif

  <div class="row g-4">
    <div class="col-xl-5 d-flex flex-column gap-4">
      {{-- Active trip --}}
      @if($activeRide)
      <div class="wg-card p-4" id="activeTrip" data-ride="{{ $activeRide->id }}">
        <div class="wg-section-head"><h2 class="wg-title h5">رحلتك الحالية <span class="wg-muted fw-normal"><bdi>#WG-{{ $activeRide->id }}</bdi></span></h2><span class="wg-pill" data-s="{{ $stage }}">{{ $activeRide->stage_label }}</span></div>
        <ol class="wg-steps mb-4">
          @foreach($steps as $i => [$k, $label])<li class="{{ $i <= $doneUpTo ? 'done' : ($i === $doneUpTo + 1 ? 'now' : '') }}">{{ $label }}</li>@endforeach
        </ol>
        <div class="wg-route-dots mb-3">
          <div class="p"><div class="small wg-muted">الراكب: <b>{{ $activeRide->user->name }}</b>@if($activeRide->user->phone) · <a class="wg-call" href="tel:{{ $activeRide->user->phone }}" dir="ltr" title="اتصل بالراكب">{{ $activeRide->user->phone }}</a>@endif</div><div class="fw-bold">{{ $activeRide->pickup_point }}</div></div>
          <div class="p to mt-2"><div class="fw-bold">{{ $activeRide->dropoff_point }}</div></div>
        </div>
        <div class="d-flex justify-content-between small mb-3"><span class="wg-muted" id="tripLegInfo">جارٍ حساب المسار…</span><b class="text-success">{{ __('صافي ربحك') }} {{ number_format($activeRide->fare_egp * (1 - $commission / 100), 2) }} {{ __('ج.م') }}</b></div>
        <div class="mb-3">@include('partials.ride-chat', ['ride' => $activeRide])</div>
        <div class="d-grid gap-2">
          @if($stage === 'en_route')
            <button class="wg-btn-primary stage-btn" data-action="arrived"><i class="fa-solid fa-location-dot"></i> وصلت لنقطة الالتقاط</button>
          @elseif($stage === 'arrived')
            <button class="wg-btn-primary stage-btn" data-action="started"><i class="fa-solid fa-play"></i> ابدأ الرحلة</button>
          @elseif($stage === 'start_pending')
            <button class="wg-btn-soft" type="button" disabled><i class="fa-solid fa-hourglass-half"></i> مستني الراكب يأكد البدء</button>
          @else
            <button class="wg-btn-primary" id="completeBtn"><i class="fa-solid fa-flag-checkered"></i> إنهاء الرحلة وتحصيل {{ number_format($activeRide->fare_egp, 2) }} ج.م</button>
          @endif
          @if(in_array($stage, ['arrived', 'start_pending'], true))
            <button class="wg-btn-ghost" id="noShowBtn" type="button"><i class="fa-solid fa-user-slash"></i> الراكب مش موجود</button>
          @endif
          @if($activeRide->user->phone)<a class="wg-btn-soft" href="tel:{{ $activeRide->user->phone }}"><i class="fa-solid fa-phone"></i> اتصل بالراكب</a>@endif
        </div>
      </div>
      @endif

      {{-- Requests --}}
      <div class="wg-card p-4">
        <div class="wg-section-head"><div><h2 class="wg-title h5">طلبات قريبة منك</h2><div class="wg-sub">{{ __('تتحدث القائمة تلقائياً. اقرأ المسار والأجرة وصافي ربحك قبل القبول.') }}</div></div><span class="wg-sub" id="feedStamp"></span></div>
        {{-- The accept buttons are the whole point of a request card, so the list keeps room for
             the floating dock under its last card instead of letting the dock sit on the buttons. --}}
        <div id="requests" class="d-grid gap-3"><div class="wg-skel" style="height:120px"></div><div class="wg-skel" style="height:120px"></div></div>
        <div class="d-md-none" style="height:calc(84px + env(safe-area-inset-bottom))" aria-hidden="true"></div>
      </div>
    </div>

    <div class="col-xl-7">
      <div class="wg-card wg-map-card h-100">
        <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom:1px solid var(--line)"><h2 class="wg-title h5">موقعك والطلبات</h2><span class="wg-sub" id="gpsState"><i class="fa-solid fa-satellite-dish"></i> الموقع متوقف</span></div>
        <div style="position:relative"><div id="driverMap" data-map="google" class="wg-map" style="height:620px"></div>
          <div class="wg-map-overlay" style="top:12px;inset-inline-start:12px"><span class="wg-map-chip d-none" id="routeChip"></span></div></div>
        <div class="p-3 wg-sub">{{ __('مشاركة الموقع تبدأ فقط بعد الضغط على «ابدأ استقبال الطلبات» وتتوقف عند إيقافها. بنرسم طريقك على الطرق الحقيقية، مش خط مستقيم.') }}</div>
      </div>
    </div>
  </div>

  <div class="wg-card p-4 mt-4">
    <h2 class="wg-title h5 mb-3">{{ __('سجل رحلاتك') }}</h2>
    <div class="wg-table-wrap"><div class="table-responsive">
      <div class="table-scroll wg-log-rows"><table class="table align-middle">
        <thead><tr><th>{{ __('الرحلة') }}</th><th>{{ __('الأجرة') }}</th><th>{{ __('عمولة المنصة') }}</th><th>{{ __('صافي ربحك') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse($myRides as $ride)
          <tr>
            <td data-label="الرحلة"><bdi>#WG-{{ $ride->id }}</bdi><small class="d-block wg-muted">{{ $ride->pickup_point }} ← {{ $ride->dropoff_point }}</small></td>
            <td data-label="الأجرة" class="wg-money-cell">{!! \App\Support\Digits::moneySplit($ride->fare_egp) !!}</td>
            <td data-label="عمولة المنصة" class="wg-money-cell">{!! \App\Support\Digits::moneySplit($ride->platform_fee_egp) !!}</td>
            <td data-label="صافي ربحك" class="wg-money-cell fw-bold text-success">{!! \App\Support\Digits::moneySplit($ride->driver_earnings_egp) !!}</td>
            <td data-label="الحالة"><span class="wg-pill" data-s="{{ $ride->status }}">{{ $ride->status_label }}</span></td>
            <td>
              <a class="small" href="{{ route('rides.receipt', $ride) }}" target="_blank">الإيصال</a>
              @if($ride->status === 'completed' && !$ride->rider_rating)
              <form action="{{ route('rides.rating', $ride) }}" method="POST" class="d-flex align-items-center gap-1 mt-1">@csrf
                <span class="wg-stars">@foreach([5,4,3,2,1] as $n)<input type="radio" name="rating" id="rr{{ $ride->id }}-{{ $n }}" value="{{ $n }}" required><label for="rr{{ $ride->id }}-{{ $n }}" title="{{ number_format((float) $n) }}">★</label>@endforeach</span>
                <button class="wg-btn-soft" style="padding:2px 8px;font-size:12px">قيّم الراكب</button></form>
              @elseif($ride->rider_rating)<div class="small text-warning">تقييم الراكب {{ number_format((float) $ride->rider_rating) }} ★</div>@endif
            </td>
          </tr>
          @empty
          <tr><td colspan="6"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-clock-rotate-left"></i></div><b>لسه مفيش رحلات منتهية</b>سيظهر هنا سجل الرحلات المكتملة والملغاة.</div></td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div></div>
    <div class="mt-3">{{ $myRides->links() }}</div>
  </div>
@endif
@include('partials.assistant')
@endsection

@section('scripts')
@if(!$verificationPending)
<script>
function wgAr(n){return String(n);}
document.addEventListener('DOMContentLoaded', () => {
  const $ = (id) => document.getElementById(id);
  const R = {
    loc: @json(route('driver.location')), online: @json(route('driver.online')), feed: @json(route('driver.feed')),
    status: @json(url('/rides')) , 
  };
  const ACTIVE = @json($activeJs);
  const LAST = @json($lastJs);
  const ZONE = @json($zoneJs);

  const map = WG.map.create('driverMap', { center: LAST || (ZONE && ZONE.center) || [25.44, 30.55], zoom: LAST ? 15 : (ZONE ? Math.min(ZONE.zoom + 1, 13) : 12) });
  const me = new WG.map.Fleet(map, { duration: 2500, popup: () => '<strong>' + WG.tr('موقعك الحالي') + '</strong>' });
  let meLatLng = LAST ? { lat: LAST[0], lng: LAST[1] } : null;
  if (LAST) me.upsert({ id: 'me', name: 'أنا', lat: LAST[0], lng: LAST[1], online: false, busy: !!ACTIVE });

  /* ---------------- online + GPS ---------------- */
  let isOnline = @json($me->is_online ? true : false), watchId = null, sent = { t: 0, lat: null, lng: null }, hdg = null;
  const ui = () => {
    $('onlineBadge').dataset.s = isOnline ? 'online' : 'offline';
    $('onlineBadge').textContent = isOnline ? 'متصل' : 'غير متصل';
    $('onlineToggleText').textContent = isOnline ? 'إيقاف استقبال الطلبات' : 'ابدأ استقبال الطلبات';
    $('gpsState').innerHTML = isOnline ? '<i class="fa-solid fa-satellite-dish text-success"></i> ' + WG.tr('يشارك موقعك الآن') : '<i class="fa-solid fa-satellite-dish"></i> ' + WG.tr('الموقع متوقف');
  };
  const pushLocation = async (lat, lng, heading) => {
    const r = await WG.api(R.loc, { method: 'POST', body: { lat, lng, heading: heading ?? null, online: true } });
    if (!r.ok) WG.toast('تعذر إرسال موقعك', r.message, 'err');
  };
  const onFix = (p) => {
    const lat = p.coords.latitude, lng = p.coords.longitude, now = Date.now();
    let h = (Number.isFinite(p.coords.heading) && (p.coords.speed || 0) > 1) ? p.coords.heading : null;
    if (h === null && meLatLng && WG.geo.distanceM(meLatLng.lat, meLatLng.lng, lat, lng) > 8) h = WG.geo.bearing(meLatLng.lat, meLatLng.lng, lat, lng);
    if (h !== null) hdg = h;
    meLatLng = { lat, lng };
    me.upsert({ id: 'me', name: 'أنا', lat, lng, heading: hdg, online: true, busy: !!ACTIVE });
    if (!isOnline) { isOnline = true; ui(); WG.toast('أنت متصل الآن', 'ستصلك الطلبات القريبة تلقائياً.', 'ok'); }
    if (!sent.lat) map.setView([lat, lng], Math.max(map.getZoom(), 15));
    const moved = sent.lat ? WG.geo.distanceM(sent.lat, sent.lng, lat, lng) : 999;
    if (now - sent.t >= 4000 && (moved >= 8 || now - sent.t >= 20000)) { sent = { t: now, lat, lng }; pushLocation(lat, lng, hdg); }
  };
  const startGps = () => {
    if (!navigator.geolocation) { WG.toast('المتصفح لا يدعم تحديد الموقع', '', 'err'); return false; }
    if (watchId !== null) return true;
    watchId = navigator.geolocation.watchPosition(onFix, async () => {
      WG.toast('محتاج إذن الموقع', 'من أيقونة القفل في شريط العنوان اسمح بالموقع، وبعدها اضغط «متصل» تاني.', 'err', 9000);
      stopGps(); isOnline = false; ui(); await WG.api(R.online, { method: 'PATCH', body: { online: false } });
    }, { enableHighAccuracy: true, maximumAge: 4000, timeout: 20000 });
    return true;
  };
  const stopGps = () => { if (watchId !== null) navigator.geolocation.clearWatch(watchId); watchId = null; sent = { t: 0, lat: null, lng: null }; };

  $('onlineToggle').addEventListener('click', async (e) => {
    const btn = e.currentTarget; btn.disabled = true;
    if (!isOnline) {
      // The board only says online once a fix actually arrives. Flipping it here first meant a
// denied location permission left "online" on screen while nothing was being sent.
      if (startGps()) { WG.toast('بنستنى إشارة الموقع', 'أول ما الموقع يوصل هتبقى متصل وتستقبل الطلبات.', 'ok'); feedPoll.run(); }
    } else {
      const r = await WG.api(R.online, { method: 'PATCH', body: { online: false } });
      if (r.ok) { isOnline = false; stopGps(); ui(); me.upsert({ id: 'me', name: 'أنا', lat: meLatLng.lat, lng: meLatLng.lng, online: false }); }
      else WG.toast('تعذر الإيقاف', r.message, 'err');
    }
    btn.disabled = false;
  });
  ui();
  if (isOnline) startGps();

  /* ---------------- requests feed ---------------- */
  const pins = new Map(); // ride id -> pickup marker (kept, never cleared wholesale)
  let known = null, routeLayer = null, lastList = [];
  // Offer window: each request shows a 45 s countdown; declining or letting it run out hides it for this captain only.
  const OFFER_S = 45, seen = new Map(), dismissed = new Set(JSON.parse(sessionStorage.getItem('wgDismissed') || '[]'));
  const dismiss = (id) => { dismissed.add(Number(id)); sessionStorage.setItem('wgDismissed', JSON.stringify([...dismissed].slice(-200))); };
  const left = (id) => Math.max(0, OFFER_S - Math.floor((Date.now() - (seen.get(Number(id)) || Date.now())) / 1000));
  const card = (r, fresh) => '<div class="wg-req ' + (fresh ? 'is-new' : '') + '" data-id="' + r.id + '">'
    + '<div class="wg-count"><i style="width:' + Math.round(left(r.id) / OFFER_S * 100) + '%"></i></div>'
    + '<div class="d-flex justify-content-between align-items-center mb-2"><span class="wg-pill" data-s="pending">' + WG.tr('طلب') + ' ' + '\u2066#WG-' + r.id + '\u2069' + (r.type ? ' · ' + WG.esc(r.type) : '') + (r.payment === 'wallet' ? ' · ' + WG.tr('محفظة') : '') + '</span><b class="text-success">' + WG.fmt.egp(r.earnings_egp) + ' ' + WG.tr('ج.م') + ' ' + WG.tr('لك') + '</b></div>'
    + '<div class="small wg-muted mb-1">' + WG.esc(r.passenger || WG.tr('راكب')) + (r.passenger_rating ? ' <i class="fa-solid fa-star" style="color:#e0a526"></i> ' + wgAr(r.passenger_rating) : '') + '</div>'
    + '<div class="wg-route-dots"><div class="p fw-bold">' + WG.esc(r.pickup_point) + '</div><div class="p to mt-1 wg-muted small">' + WG.esc(r.dropoff_point) + '</div></div>'
    + '<div class="d-flex justify-content-between small mt-2 wg-muted"><span>' + wgAr(r.distance_km) + ' ' + WG.tr('كم') + ' · ' + (r.pickup_distance_km !== null ? WG.tr('يبعد عنك') + ' ' + wgAr(r.pickup_distance_km) + ' ' + WG.tr('كم') : WG.tr('موقعك غير محدد')) + '</span>'
    + (r.offer_egp ? '' : '<span>' + WG.tr('الأجرة') + ' ' + WG.fmt.egp(r.fare_egp) + '</span>') + '</div>'
    /* The rider named a price: the captain sees both numbers, one under the other, and answers
       one of them. No strikethrough, nothing to work out. */
    + (r.offer_egp ? '<div class="wg-inset p-2 mt-2 small"><div class="d-flex justify-content-between"><span class="wg-muted">' + WG.tr('الأجرة العادية') + '</span><b>' + WG.fmt.egp(r.quoted_egp || r.fare_egp) + ' ' + WG.tr('ج.م') + '</b></div>'
        + '<div class="d-flex justify-content-between mt-1"><span class="wg-muted">' + WG.tr('عرض الراكب') + '</span><b style="color:#f0873a">' + WG.fmt.egp(r.offer_egp) + ' ' + WG.tr('ج.م') + '</b></div></div>' : '')
    /* The two answers sit on their own row each, so a phone never squeezes them into circles:
       his price on top (the main action), the normal fare under it beside route and reject. */
    + (r.offer_egp
        ? '<div class="d-flex gap-2 mt-3"><button class="wg-btn-primary flex-fill accept-btn" data-offer="1" style="white-space:nowrap;min-height:44px" ' + (isOnline && !ACTIVE ? '' : 'disabled') + '><i class="fa-solid fa-check"></i> ' + WG.tr('اقبل بعرضه') + ' ' + WG.fmt.egp(r.offer_egp) + '</button></div>'
          + '<div class="d-flex gap-2 mt-2">'
          + '<button class="wg-btn-soft flex-fill accept-btn" data-offer="0" style="white-space:nowrap;min-height:44px" ' + (isOnline && !ACTIVE ? '' : 'disabled') + '>' + WG.tr('اقبل بالأجرة العادية') + '</button>'
        : '<div class="d-flex gap-2 mt-3">'
          + '<button class="wg-btn-primary flex-fill accept-btn" data-offer="1" style="min-height:44px" ' + (isOnline && !ACTIVE ? '' : 'disabled') + '><i class="fa-solid fa-check"></i> ' + (ACTIVE ? WG.tr('أنهِ رحلتك الحالية أولاً') : (isOnline ? WG.tr('قبول الرحلة') : WG.tr('اتصل أولاً'))) + '</button>')
    + '<button class="wg-btn-soft preview-btn" style="flex:0 0 auto" title="' + WG.tr('عرض مسار الرحلة') + '"><i class="fa-solid fa-route"></i></button>'
    + '<button class="wg-btn-ghost reject-btn" style="flex:0 0 auto;white-space:nowrap;min-width:56px" title="' + WG.tr('رفض') + '"><i class="fa-solid fa-xmark"></i> <span class="cd">' + wgAr(left(r.id)) + '</span></button></div></div>';

  const drawTrip = async (r) => {
    routeLayer = WG.route.clear(map, routeLayer);
    const chip = $('routeChip'); chip.classList.remove('d-none'); chip.innerHTML = '<span class="wg-spin"></span> ' + WG.tr('جارٍ حساب المسار…');
    const res = await WG.route.estimate({ lat: r.pickup[0], lng: r.pickup[1] }, { lat: r.dropoff[0], lng: r.dropoff[1] });
    if (res.ok && res.data.ok && res.data.geometry) {
      routeLayer = WG.route.draw(map, res.data.geometry);
      /* The same frame on every provider, and a ceiling on the zoom so a short hop does not end
         up framed at street level. */
      WG.route.fit(map, routeLayer, { pad: 0.06, maxZoom: 16 });
      chip.textContent = WG.t('مسار الطريق: :km كم · حوالي :min دقيقة', { km: WG.fmt.digits(res.data.distance_km), min: WG.fmt.digits(String(Math.round(res.data.duration_min))) });
    } else {
      chip.textContent = WG.t('تعذر رسم مسار الطريق الآن (المسافة التقريبية :km كم)', { km: (res.data?.distance_km != null ? WG.fmt.digits(res.data.distance_km) : '—') });
    }
  };

  const renderFeed = (all) => {
    lastList = all;
    all.forEach((r) => { seen.set(r.id, Date.now() - (OFFER_S - (r.offer_left ?? OFFER_S)) * 1000); });
    const list = all.filter((r) => !dismissed.has(r.id) && left(r.id) > 0);
    const ids = new Set(list.map((r) => r.id));
    const fresh = known === null ? new Set() : new Set(list.filter((r) => !known.has(r.id)).map((r) => r.id));
    if (fresh.size) WG.sound.newRequest();
    if (fresh.size) WG.toast('طلب رحلة جديد', list.find((r) => fresh.has(r.id)).pickup_point, 'warn', 7000);
    known = ids;
    $('kpiRequests').textContent = wgAr(list.length);
    $('requests').innerHTML = list.length ? list.map((r) => card(r, fresh.has(r.id))).join('')
      : '<div class="wg-empty"><div class="ico"><i class="fa-regular fa-compass"></i></div><b>' + WG.tr('مفيش طلبات جديدة دلوقتي') + '</b>' + (isOnline ? 'الوادي كبير والطلبات بتيجي على موجات. خليك متصل وهتلاقيها هنا أول ما توصل.' : 'اضغط «ابدأ استقبال الطلبات» وهنوصّلك بطلبات الخارجة كلها.') + '</div>';
    list.forEach((r) => { if (r.pickup && !pins.has(r.id)) { const m = L.marker(r.pickup, { icon: WG.map.pin('pickup', '•') }).addTo(map).bindPopup('طلب #' + r.id + ' · ' + WG.esc(r.pickup_point)); pins.set(r.id, m); } });
    for (const [id, m] of pins) if (!ids.has(id)) { map.removeLayer(m); pins.delete(id); }
    $('feedStamp').textContent = WG.tr('آخر تحديث') + ' ' + WG.fmt.time(new Date());
    window.__reqs = Object.fromEntries(list.map((r) => [r.id, r]));
  };

  $('requests').addEventListener('click', async (e) => {
    const el = e.target.closest('.wg-req'); if (!el) return;
    const id = el.dataset.id, r = (window.__reqs || {})[id];
    if (e.target.closest('.preview-btn') && r && r.pickup && r.dropoff) return drawTrip(r);
    if (e.target.closest('.reject-btn')) { dismiss(id); WG.api('/driver/offers/' + id + '/decline', { method: 'POST' }).catch(() => {}); WG.toast('تم رفض الطلب', 'مش هيظهر لك تاني.', 'info', 2500); return renderFeed(lastList); }
    const btn = e.target.closest('.accept-btn');
    if (btn && !btn.disabled) {
      btn.disabled = true; btn.innerHTML = '<span class="wg-spin"></span> ' + WG.tr('جارٍ القبول…');
      /* data-offer=1 takes the rider's price, data-offer=0 takes the ride at the normal fare. */
      const takeOffer = btn.dataset.offer !== '0';
      const res = await WG.api(R.status + '/' + id + '/status', { method: 'PATCH', body: { status: 'accepted', accept_offer: takeOffer } });
      if (res.ok) { WG.toast(WG.tr('تم قبول الرحلة'), takeOffer && r && r.offer_egp ? WG.tr('بالسعر اللي عرضه الراكب.') : WG.tr('بالأجرة العادية.'), 'ok'); setTimeout(() => location.reload(), 700); }
      else { WG.toast(WG.tr('تعذر قبول الرحلة'), res.message, 'err', 7000); btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-check"></i> ' + WG.tr('قبول الرحلة'); feedPoll.run(); }
    }
  });

  setInterval(() => {
    const cards = document.querySelectorAll('#requests .wg-req'); if (!cards.length) return;
    let expired = false;
    cards.forEach((c) => { const l = left(c.dataset.id); const cd = c.querySelector('.cd'); if (cd) cd.textContent = wgAr(l); const bar = c.querySelector('.wg-count i'); if (bar) bar.style.width = Math.round(l / OFFER_S * 100) + '%'; if (l <= 0) expired = true; });
    if (expired) renderFeed(lastList);
  }, 1000);

  const feedPoll = WG.poll(async () => {
    const r = await WG.api(R.feed);
    if (!r.ok) { $('feedStamp').innerHTML = '<span class="wg-inline-err"><i class="fa-solid fa-triangle-exclamation"></i> تعذر التحديث</span>'; return; }
    if (r.data.online !== isOnline && watchId === null) { isOnline = r.data.online; ui(); }
    renderFeed(r.data.requests);
  }, 7000);

  /* ---------------- active trip ---------------- */
  if (ACTIVE) {
    L.marker(ACTIVE.pickup, { icon: WG.map.pin('pickup', 'A') }).addTo(map).bindPopup('موقع الراكب');
    L.marker(ACTIVE.dropoff, { icon: WG.map.pin('dropoff', 'B') }).addTo(map).bindPopup('وجهة الرحلة');
    let legLayer = null, lastLegAt = null;
    const loadLeg = async () => {
      const r = await WG.api(@json($legUrl));
      const info = $('tripLegInfo');
      legLayer = WG.route.clear(map, legLayer);
      if (r.ok && r.data.ok && r.data.geometry) {
        legLayer = WG.route.draw(map, r.data.geometry);
        info.textContent = (r.data.leg === 'to_pickup' ? @json(__('إلى الراكب:')) : @json(__('إلى الوجهة:'))) + ' ' + WG.fmt.digits(r.data.distance_km) + ' ' + @json(__('كم')) + ' · ' + WG.fmt.digits(String(Math.round(r.data.duration_min))) + ' ' + @json(__('دقيقة'));
        if (!lastLegAt) map.fitBounds(legLayer.getBounds().pad(0.2));
      } else {
        info.textContent = 'تعذر رسم مسار الطريق الآن. سنعيد المحاولة تلقائياً.';
      }
      lastLegAt = meLatLng ? { ...meLatLng, t: Date.now() } : { t: Date.now() };
    };
    WG.poll(async () => { // refetch when moved >150 m or every 60 s
      if (!lastLegAt || Date.now() - lastLegAt.t > 60000 || (meLatLng && lastLegAt.lat && WG.geo.distanceM(meLatLng.lat, meLatLng.lng, lastLegAt.lat, lastLegAt.lng) > 150)) await loadLeg();
    }, 10000);

    WG.poll(async () => { // the passenger or admin may cancel while the captain is on the way
      const t = await WG.api(@json($activeRide ? route('rides.tracking', $activeRide) : null));
      if (t.ok && t.data.status === 'cancelled') { WG.toast('تم إلغاء الرحلة', 'ألغى الراكب أو الإدارة هذه الرحلة.', 'warn', 6000); setTimeout(() => location.reload(), 1500); }
    }, 8000);

    document.querySelectorAll('.stage-btn').forEach((b) => b.addEventListener('click', async () => {
      b.disabled = true;
      const r = await WG.api(R.status + '/' + ACTIVE.id + '/stage', { method: 'PATCH', body: { action: b.dataset.action } });
      if (r.ok) location.reload(); else { WG.toast('تعذر التحديث', r.message, 'err'); b.disabled = false; }
    }));
    $('noShowBtn')?.addEventListener('click', async (e) => {
      const btn = e.currentTarget;
      if (!(await WG.confirm('الراكب مش موجود بعد ما استنيته؟ الرحلة هتتقفل كغياب راكب، ورسوم الإلغاء بتتحسب عليه مش عليك.', { okText: 'أعلن غياب الراكب' }))) return;
      btn.disabled = true;
      const r = await WG.api(R.status + '/' + ACTIVE.id + '/no-show', { method: 'PATCH', body: {} });
      if (r.ok) { WG.toast('اتقفلت كغياب راكب', r.message || '', 'info', 6000); setTimeout(() => location.reload(), 1200); }
      else { WG.toast('مش دلوقتي', r.message, 'warn', 6000); btn.disabled = false; }
    });
    $('completeBtn')?.addEventListener('click', async (e) => {
      const btn = e.currentTarget;
      if (!(await WG.confirm(@json($activeRide && $activeRide->payment_method === 'wallet' ? 'هل وصلت للوجهة؟ الأجرة تُخصم من محفظة الراكب.' : 'هل وصلت للوجهة واستلمت الأجرة كاش؟'), { okText: 'إنهاء الرحلة' }))) return;
      btn.disabled = true;
      const r = await WG.api(R.status + '/' + ACTIVE.id + '/status', { method: 'PATCH', body: { status: 'completed' } });
      if (r.ok) location.reload(); else { WG.toast('تعذر إنهاء الرحلة', r.message, 'err'); btn.disabled = false; }
    });
  }
});
</script>
@endif
@endsection
