{{-- The live page of a city ride. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('تتبّع الرحلة'))

@php
    $done = in_array($ride->status, ['completed', 'cancelled'], true);
    $canCancel = in_array($ride->status, ['pending', 'accepted'], true) && ! $ride->started_at;
    $awaitingRider = $ride->start_requested_at && ! $ride->started_at;
    $cancelFee = $ride->status === 'accepted' ? (float) \App\Models\PlatformSetting::current()->cancellation_fee_egp : 0.0;
    $cancelFeeTxt = \App\Support\Digits::ar(number_format($cancelFee, 2)) . ' ' . __('ج.م');
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('css/live-track.css') }}?v={{ \App\Support\AssetVersion::of('css/live-track.css') }}">
@endpush

@section('content')
{{-- The ride in flight: the road on the map, one line of state and time on top of it, and the
     sheet under it in the order a rider looks for it — the captain, where the ride stands, the
     booking itself, then the steps it has been through. --}}
<div class="lt-page" id="ltPage">
  <div class="lt-stage">
    {{-- data-map="google" asks the page shell for Google Maps: its tiles are the basemap here,
         drawn as a layer inside the app's own map, and they come off in place if Google refuses. --}}
    <div id="liveMap" class="lt-map" data-map="google"></div>
    <div class="lt-chip" id="ltChip" data-state="{{ $ride->stage }}" aria-live="polite">
      <span class="lt-chip__dot" aria-hidden="true"></span>
      <span class="lt-chip__state" id="ltChipState">{{ $ride->stage_label }}</span>
      <span class="lt-chip__meta" id="ltChipMeta"></span>
    </div>
    <div class="lt-map-credit" id="ltCredit" data-prefix="{{ __('صور:') }}">{{ __('صور:') }} Esri</div>
  </div>

  <section class="lt-sheet" id="ltStageWrap" data-state="{{ $ride->stage }}">
    <div class="lt-grip" aria-hidden="true"></div>

    <div class="lt-head">
      <span class="lt-head__code">{{ __('رحلة') }} <bdi>#{{ $track['ride']['code'] }}</bdi></span>
      <span class="lt-pill" id="ltStage" data-s="{{ $ride->stage }}">{{ $ride->stage_label }}</span>
    </div>

    {{-- 1. The captain, first: who is coming and how to reach him. --}}
    <div class="lt-driver">
      <div class="lt-avatar" id="ltDriverInitial" aria-hidden="true">{{ $ride->driver ? mb_substr($ride->driver->name, 0, 1) : '؟' }}</div>
      <div class="lt-driver__body">
        <div class="lt-driver__name">
          <span id="ltDriverName">{{ $ride->driver->name ?? __('بندوّر على كابتن') }}</span>
          @if($driverRating)
          <span class="lt-driver__star" title="{{ __('تقييم الكابتن') }}">★ {{ \App\Support\Digits::ar(number_format((float) $driverRating, 1)) }}</span>
          @endif
        </div>
        <div class="lt-driver__meta" id="ltDriverMeta">
          {{ $ride->driver?->vehicle_details ?: __('أول ما كابتن يقبل، بياناته تظهر هنا') }}
        </div>
      </div>
      <div class="lt-driver__actions">
        <a class="lt-icon-btn" id="ltCall" href="tel:{{ $ride->driver?->phone }}" aria-label="{{ __('اتصل بالكابتن') }}" @if(! $ride->driver?->phone) hidden @endif><i class="fa-solid fa-phone"></i></a>
      </div>
    </div>

    {{-- 2. Where the ride stands, and the one thing the rider may have to do about it. --}}
    <div class="lt-block">
      <p class="lt-note" id="ltNote">{{ $track['stage_note'] }}</p>

      @if($awaitingRider)
      {{-- The captain pressed start; the ride only begins when the rider says so here. --}}
      <form class="lt-cta" action="{{ route('rides.confirm-start', $ride) }}" method="POST">
        @csrf @method('PATCH')
        <button class="lt-btn lt-btn--primary"><i class="fa-solid fa-circle-check"></i> {{ __('الكابتن مستعد — أكد بدء الرحلة') }}</button>
      </form>
      @endif
    </div>

    {{-- 3. The booking itself. --}}
    <div class="lt-block">
      <h2 class="lt-block__title">{{ __('الرحلة') }}</h2>
      <div class="lt-route">
        <span class="lt-route__dot" aria-hidden="true"></span>
        <span class="lt-route__line" aria-hidden="true"></span>
        <div>
          <div class="lt-route__name" id="ltPickupName">{{ $ride->pickup_point }}</div>
          <div class="lt-route__sub" id="ltCity">{{ $ride->city_label }}</div>
        </div>
        <div>
          <div class="lt-route__name" id="ltDropoffName">{{ $ride->dropoff_point }}</div>
        </div>
        <span class="lt-route__dot lt-route__dot--to" aria-hidden="true"></span>
      </div>

      <div class="lt-facts mt-3">
        <div class="lt-fact"><span class="lt-fact__k">{{ __('المسافة') }}</span><span class="lt-fact__v" id="ltDistance">{{ \App\Support\Digits::ar($ride->distance_km) }} {{ __('كم') }}</span></div>
        <div class="lt-fact"><span class="lt-fact__k">{{ __('الأجرة') }}</span><span class="lt-fact__v" id="ltFare">{{ \App\Support\Digits::ar(number_format((float) $ride->fare_egp, 2)) }} {{ __('ج.م') }}</span></div>
        <div class="lt-fact"><span class="lt-fact__k">{{ __('الدفع') }}</span><span class="lt-fact__v" id="ltPayment">{{ $track['ride']['payment_label'] }}</span></div>
        <div class="lt-fact"><span class="lt-fact__k">{{ __('نوع العربية') }}</span><span class="lt-fact__v" id="ltType">{{ $track['ride']['type_label'] }}</span></div>
      </div>

      @if($ride->offered_fare_egp !== null)
      {{-- His price and the normal one side by side, and what the captain answered: the rider
           never has to guess whether his offer reached anyone or which price he will pay. --}}
      @php
        $wgOffer = (float) $ride->offered_fare_egp;
        $wgQuoted = (float) ($ride->quoted_fare_egp ?? $ride->fare_egp);
        $wgOutcome = $ride->offer_outcome ?: 'pending';
      @endphp
      <div class="lt-block" id="offerStatus">
        <h2 class="lt-block__title">{{ __('السوم على السعر') }}</h2>
        <div class="lt-facts">
          <div class="lt-fact"><span class="lt-fact__k">{{ __('عرضك') }}</span><span class="lt-fact__v">{{ \App\Support\Digits::ar(number_format($wgOffer, 2)) }} {{ __('ج.م') }}</span></div>
          <div class="lt-fact"><span class="lt-fact__k">{{ __('الأجرة العادية') }}</span><span class="lt-fact__v">{{ \App\Support\Digits::ar(number_format($wgQuoted, 2)) }} {{ __('ج.م') }}</span></div>
        </div>
        <p class="lt-note mt-2">
          @if($wgOutcome === 'accepted')
            {{ __('الكابتن قبل عرضك — هتتحسب') }} {{ \App\Support\Digits::ar(number_format($wgOffer, 2)) }} {{ __('ج.م') }}.
          @elseif($wgOutcome === 'declined')
            {{ __('الكابتن قبل الرحلة بالأجرة العادية، وعرضك مش مقبول — هتتحسب') }} {{ \App\Support\Digits::ar(number_format($wgQuoted, 2)) }} {{ __('ج.م') }}.
          @else
            {{ __('عرضك وصل للكابتن. هو شايف الأجرة العادية وعرضك مع بعض، وبيقبل عرضك أو يكمل بالأجرة العادية.') }}
          @endif
        </p>
      </div>
      @endif
    </div>

    {{-- 4. The steps, in the order they happened. --}}
    <div class="lt-block">
      <h2 class="lt-block__title">{{ __('مسار الرحلة') }}</h2>
      <ol class="lt-steps" id="ltSteps">
        @foreach($track['steps'] as $step)
        <li class="lt-step" data-state="{{ $step['state'] }}">
          <span class="lt-step__dot" aria-hidden="true"></span>
          <span class="lt-step__label">{{ $step['label'] }}</span>
          <span class="lt-step__time">{{ $step['time'] ?? '' }}</span>
        </li>
        @endforeach
      </ol>
    </div>

    {{-- 5. What the rider can do from here. --}}
    @if(! $done)
    <div class="lt-cta">
      <button type="button" class="lt-btn" id="ltShare"><i class="fa-solid fa-share-nodes"></i> {{ __('شارك رحلتي') }}</button>

      @if($ride->status === 'accepted')
      <div>@include('partials.ride-chat', ['ride' => $ride])</div>
      @endif

      @if($canCancel)
      <form class="lt-cancel" action="{{ route('rides.status', $ride) }}" method="POST" data-confirm="{{ $cancelFee > 0 ? __('سيتم احتساب رسوم إلغاء') . ' ' . $cancelFeeTxt . ' ' . __('لأن الكابتن قبل الرحلة. متأكد؟') : __('إلغاء طلب الرحلة؟') }}" data-confirm-danger="1" data-confirm-ok="{{ __('إلغاء الرحلة') }}">
        @csrf @method('PATCH')
        <input type="hidden" name="status" value="cancelled">
        <select name="cancel_reason" aria-label="{{ __('سبب الإلغاء') }}">
          <option value="">{{ __('سبب الإلغاء (اختياري)') }}</option>
          @foreach(\App\Models\Ride::CANCEL_REASONS as $rk => $rl)
          <option value="{{ $rk }}">{{ $rl }}</option>
          @endforeach
        </select>
        <button class="lt-btn lt-btn--danger">{{ __('إلغاء الرحلة') }} @if($cancelFee > 0)<small>({{ __('رسوم') }} {{ $cancelFeeTxt }})</small>@endif</button>
      </form>
      @endif
    </div>
    @else
    <div class="lt-cta">
      <a class="lt-btn lt-btn--primary" href="{{ route('rides.index') }}"><i class="fa-solid fa-house"></i> {{ __('رجوع للرئيسية') }}</a>
      @if($ride->status === 'completed')
      <a class="lt-btn" href="{{ route('rides.receipt', $ride) }}" target="_blank" rel="noopener"><i class="fa-solid fa-receipt"></i> {{ __('الإيصال') }}</a>
      @endif
    </div>
    @endif
  </section>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/live-track.js') }}?v={{ \App\Support\AssetVersion::of('js/live-track.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  LiveTrack.init({
    mode: 'app',
    mapId: 'liveMap',
    dataUrl: @json($trackUrl),
    legUrl: @json($legUrl),
    center: @json($mapStart['center']),
    zoom: @json($mapStart['zoom']),
    carType: @json($ride->ride_type ?: 'economy'),
    pollMs: 5000,
    done: @json($done),
    reloadOnDone: true,
    initial: @json($track),
  });

  var share = document.getElementById('ltShare');
  if (share) {
    share.addEventListener('click', async function () {
      var url = @json($shareUrl);
      try {
        if (navigator.share) { await navigator.share({ title: 'WAYGO', text: @json(__('تابع رحلتي مباشرة')), url: url }); return; }
        await navigator.clipboard.writeText(url);
        if (window.WG && WG.toast) { WG.toast(@json(__('تم نسخ رابط الرحلة')), @json(__('أرسله لمن تثق به ليتابع رحلتك مباشرة.')), 'ok'); }
      } catch (e) {
        if (window.WG && WG.toast) { WG.toast(@json(__('رابط الرحلة')), url, 'info', 12000); }
      }
    });
  }
});
</script>
@endsection
