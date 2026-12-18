{{-- The shared journey page. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('ميكروباص مشترك'))
@section('content')
@php
  $names = fn ($slug) => $corridors[$slug]['name']['ar'];
  $roleIsAdmin = $user->role === 'admin';
  $statusLabel = ['open' => __('مفتوح للحجز'), 'confirmed' => __('مؤكد'), 'pending' => __('مستني موافقة'), 'ready' => __('جاهز للتحرك'), 'departed' => __('في الطريق'), 'cancelled' => __('ملغي')];
@endphp
<div class="wg-page-head"><div><div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ config('oasis_guard.name') }}</bdi></div><h1 class="wg-title">{{ __('ميكروباص مشترك بين المراكز') }}</h1><p class="wg-sub mb-0">{{ __('١٥ مقعد. الحجز من موقف لموقف بالمقعد، والميكروباص بيتحرك لما يتملى، والموعد تقريبي. الدفع كاش في الميكروباص.') }}</p></div><a class="wg-btn-soft" href="{{ route('guard.index') }}"><i class="fa-solid fa-route"></i> {{ config('oasis_guard.name') }}</a></div>

@if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="row g-4">
  <div class="col-lg-8">
    <section class="wg-card p-4 mb-4">
      <h2 class="wg-title h5 mb-3">{{ __('المواعيد القادمة') }}</h2>
      @forelse($departures as $d)
      @php $left = $d->seatsLeft(); $price = $d->pricePerSeat(); $myBooking = $mine->firstWhere('departure_id', $d->id); @endphp
      <div class="wg-dep" data-dep="{{ $d->id }}">
        <div class="wg-dep-main">
          <b>{{ $names($d->corridor) }}</b>
          <span class="wg-dep-time">{{ __('الموعد التقريبي') }}: {{ $d->depart_at->copy()->setTimezone('Africa/Cairo')->translatedFormat('l j F، H:i') }}</span>
          <span class="wg-dep-tag {{ $d->kind }}">{{ $d->kind === 'extra' ? __('رحلة إضافية') : __('موعد يومي') }}</span>
          <span class="wg-dep-tag st-{{ $d->status }}">{{ $statusLabel[$d->status] ?? $d->status }}</span>
        </div>
        <div class="wg-dep-meta">
          <span><i class="fa-solid fa-chair"></i> {{ $left }} / {{ $d->seats_total }} {{ __('مقعد متاح') }}</span>
          <span><i class="fa-solid fa-money-bill"></i> {{ \App\Support\Digits::ar(rtrim(rtrim(number_format($price, 2), '0'), '.')) }} {{ __('ج.م للمقعد') }}</span>
          <span><i class="fa-solid fa-location-dot"></i> {{ __($d->station) }} ← {{ __($cfg['stations_to'][$d->corridor] ?? '') }}</span>
          <span><i class="fa-solid fa-id-badge"></i> {{ $d->driver?->name ?? __('بدون كابتن لسه') }}</span>
        </div>
        <div class="wg-dep-acts">
          @if($user->role === 'passenger')
            @if($myBooking && $myBooking->status === 'booked')
              <span class="wg-dep-tag st-open">{{ __('حجزت') }} {{ $myBooking->seats }} {{ __('مقعد') }}</span>
              @if(! in_array($d->status, ['ready','departed']))<form method="POST" action="{{ route('shared.cancel', $myBooking) }}">@csrf @method('DELETE')<button class="wg-btn-soft">{{ __('إلغاء الحجز') }}</button></form>@endif
              @if($d->journey?->token)<a class="wg-btn-primary" href="{{ route('guard.share', $d->journey->token) }}" target="_blank" rel="noopener">{{ __('تابع الرحلة') }}</a>@endif
              @if($d->offer_state === 'pending' && $myBooking->offer_response !== 'accept')
              <div class="wg-offer w-100"><b>{{ __('تحب تتحرك دلوقتي؟') }}</b>
                <p class="mb-2 small">{{ $d->seatsBooked() }} / {{ $d->seats_total }} {{ __('محجوز. لو كلكم وافقتم السعر') }} {{ \App\Support\Digits::ar(rtrim(rtrim(number_format($d->offer_price, 2), '0'), '.')) }} {{ __('ج.م للمقعد بدل') }} {{ (int) $cfg['base_price'] }}، {{ __('والميكروباص يتحرك فورا من غير ما يستنى آخر المقاعد.') }}</p>
                <div class="d-flex gap-2"><form method="POST" action="{{ route('shared.respond', $myBooking) }}">@csrf<input type="hidden" name="answer" value="accept"><button class="wg-btn-primary">{{ __('موافق') }}</button></form><form method="POST" action="{{ route('shared.respond', $myBooking) }}">@csrf<input type="hidden" name="answer" value="decline"><button class="wg-btn-soft">{{ __('لأ، هستنى') }}</button></form></div></div>
              @elseif($d->offer_state === 'pending')<span class="small wg-muted">{{ __('وافقت على التحرك المبكر. مستنيين باقي الركاب.') }}</span>@endif
            @elseif($d->bookable())
              <form method="POST" action="{{ route('shared.book', $d) }}" class="d-flex gap-2 align-items-center">@csrf
                <select name="seats" class="form-select form-select-sm" style="width:auto">@for($i = 1; $i <= min($cfg['max_seats_per_booking'], $left); $i++)<option>{{ $i }}</option>@endfor</select>
                <button class="wg-btn-primary">{{ __('احجز') }}</button>
              </form>
            @endif
          @endif
          @if($roleIsAdmin)
            @if($d->status === 'pending')<form method="POST" action="{{ route('shared.act', $d) }}">@csrf<input type="hidden" name="action" value="approve"><button class="wg-btn-primary">{{ __('وافق وافتح الحجز') }}</button></form>@endif
            @if(in_array($d->status, ['pending','open','confirmed','ready']))
            <form method="POST" action="{{ route('shared.act', $d) }}" class="d-flex gap-2">@csrf<input type="hidden" name="action" value="assign"><select name="driver_id" class="form-select form-select-sm" style="width:auto">@foreach($captains as $c)<option value="{{ $c->id }}" @selected($d->driver_id === $c->id)>{{ $c->name }}</option>@endforeach</select><button class="wg-btn-soft">{{ __('عيّن كابتن') }}</button></form>
            <form method="POST" action="{{ route('shared.act', $d) }}">@csrf<input type="hidden" name="action" value="reject"><button class="wg-btn-soft">{{ __('إلغاء الموعد') }}</button></form>
            @endif
          @endif
          @if($user->role === 'driver')
            @if(! $d->driver_id && in_array($d->status, ['open','pending','ready']))<form method="POST" action="{{ route('shared.act', $d) }}">@csrf<input type="hidden" name="action" value="take"><button class="wg-btn-primary">{{ $d->status === 'pending' ? __('اقبل الرحلة') : __('خد الموعد ده') }}</button></form>@endif
            @if($d->driver_id === $user->id && in_array($d->status, ['open','confirmed','ready']))
              <form method="POST" action="{{ route('shared.act', $d) }}">@csrf<input type="hidden" name="action" value="start"><button class="wg-btn-primary" @disabled($d->seatsBooked() === 0)>{{ __('ابدأ الرحلة') }} ({{ $d->seatsBooked() }})</button></form>
              <form method="POST" action="{{ route('shared.act', $d) }}">@csrf<input type="hidden" name="action" value="release"><button class="wg-btn-soft">{{ __('تخلّى عن الموعد') }}</button></form>
            @endif
            @if($d->driver_id === $user->id && $d->status === 'departed' && $d->journey_id)<a class="wg-btn-primary" href="{{ route('guard.index') }}">{{ __('متابعة الرحلة ونقاط الطريق') }}</a><span class="small wg-muted gps-note" data-gps="{{ route('shared.pos', $d) }}">{{ __('GPS شغّال: موقعك بيتبعت للركاب') }}</span>@endif
          @endif
        </div>
      </div>
      @empty
      <div class="wg-empty"><div class="ico"><i class="fa-solid fa-bus"></i></div><b>{{ __('مفيش مواعيد قادمة') }}</b>{{ $roleIsAdmin ? __('أنشئ جدول المواعيد من الجنب.') : __('اطلب رحلة إضافية لو محتاج.') }}</div>
      @endforelse
    </section>
  </div>
  <div class="col-lg-4">
    @if($roleIsAdmin)
    <section class="wg-card p-4 mb-4">
      <h2 class="wg-title h5 mb-3">{{ __('إنشاء جدول مواعيد') }}</h2>
      <form method="POST" action="{{ route('shared.schedule') }}" class="d-grid gap-2">@csrf
        <label class="form-label small mb-0">{{ __('الخط') }}</label>
        <select name="corridor" class="form-select">@foreach($corridors as $slug => $c)<option value="{{ $slug }}">{{ $c['name']['ar'] }}</option>@endforeach</select>
        <label class="form-label small mb-0">{{ __('ساعة التحرك كل يوم') }}</label>
        <input type="time" name="time" class="form-control" value="08:00" dir="ltr" required>
        <label class="form-label small mb-0">{{ __('عدد الأيام القادمة') }}</label>
        <input type="number" name="days" class="form-control" value="7" min="1" max="14" required>
        <label class="form-label small mb-0">{{ __('موقف التحرك (اختياري)') }}</label>
        <input name="station" class="form-control" maxlength="120" placeholder="{{ __('الافتراضي: الموقف الرئيسي للخط') }}">
        <button class="wg-btn-primary">{{ __('إنشاء المواعيد') }}</button>
      </form>
    </section>
    @endif
    @if($user->role === 'passenger')
    <section class="wg-card p-4 mb-4">
      <h2 class="wg-title h5 mb-2">{{ __('اطلب رحلة إضافية') }}</h2>
      <p class="small wg-muted">{{ __('السعر يبدأ ١٨٠ ج.م للمقعد وينزل ٢٠ ج.م مع كل ٣ مقاعد تتحجز، لحد ١٢٠ ج.م. بتفتح لما الإدارة توافق أو كابتن يقبلها. الموعد التقريبي لازم يكون بعد ساعتين على الأقل.') }}</p>
      <form method="POST" action="{{ route('shared.extra') }}" class="d-grid gap-2">@csrf
        <select name="corridor" class="form-select">@foreach($corridors as $slug => $c)<option value="{{ $slug }}">{{ $c['name']['ar'] }}</option>@endforeach</select>
        <input type="datetime-local" name="depart_at" class="form-control" dir="ltr" value="{{ now('Africa/Cairo')->addHours(3)->format('Y-m-d\TH:i') }}" required>
        <select name="seats" class="form-select">@for($i = 1; $i <= $cfg['max_seats_per_booking']; $i++)<option value="{{ $i }}">{{ $i }} {{ __('مقعد') }}</option>@endfor</select>
        <button class="wg-btn-primary">{{ __('اطلب الرحلة') }}</button>
      </form>
    </section>
    @endif
    <section class="wg-card p-4"><h2 class="wg-title h6 mb-2">{{ __('القواعد') }}</h2>
      <ul class="small wg-muted mb-0 ps-3">
        <li>{{ __('الميكروباص بيتحرك لما المقاعد تتملى، والموعد تقريبي.') }}</li>
        <li>{{ __('لما يتحجز ١٣ من ١٥ يتعرض على الركاب التحرك فورا بسعر أعلى شوية، وبيتنفذ لو كلهم وافقوا.') }}</li>
        <li>{{ __('الإلغاء مسموح لحد ما الميكروباص يبقى جاهز للتحرك.') }}</li>
        <li>{{ __('أقصى حجز ٤ مقاعد للراكب في الموعد الواحد.') }}</li>
        <li>{{ __('الدفع كاش للكابتن. مفيش دفع إلكتروني.') }}</li>
      </ul></section>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var n = document.querySelector('[data-gps]'); if (!n || !navigator.geolocation) return;
  var csrf = document.querySelector('meta[name="csrf-token"]').content;
  function send() { navigator.geolocation.getCurrentPosition(function (p) { fetch(n.dataset.gps, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ lat: p.coords.latitude, lng: p.coords.longitude }) }); }, function () { n.textContent = 'مش قادر أوصل للـ GPS. اسمح بالموقع في المتصفح.'; }, { enableHighAccuracy: true, timeout: 15000 }); }
  send(); setInterval(send, 15000);
});
</script>
@endsection
