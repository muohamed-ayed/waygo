{{-- The intercity board: the stands and the cars leaving them. --}}
@extends('layouts.app')
@php $isVillages = ($service ?? 'centres') === 'villages'; @endphp
@php $oneStand = $oneStand ?? null; @endphp
@section('title', 'WAYGO | ' . ($isVillages ? __('ميكروباص بين القرى') : ($oneStand ? __('ميكروباص بين القرى والمراكز') : __('ميكروباص بين المراكز'))))
@section('content')
<div class="ds-screen">
{{-- Rider entry point: pick a station, or jump straight into a departure that is boarding now. --}}
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ $isVillages ? __('بين القرى') : ($oneStand ? __('بين القرى والمراكز') : __('بين المراكز')) }}</bdi></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ $isVillages ? __('احجز مقعدك بين القرى') : ($oneStand ? __('احجز مقعدك بين القرى والمراكز') : __('احجز مقعدك في الميكروباص')) }}</h1>
    <p class="wg-muted mb-0">{{ __('سعر المقعد ثابت على كل خط حسب تعريفة المحافظة. بتدفع عربون') }} <bdi>{{ \App\Support\Digits::percent((int) $settings->intercity_deposit_pct) }}</bdi> {{ __('من محفظتك دلوقتي، والباقي بتدفعه للكابتن كاش وقت الركوب.') }}</p>
  </div>
  <div class="d-flex gap-2">
    <a class="wg-btn-ghost" href="{{ route('intercity.bookings') }}"><i class="fa-solid fa-ticket ms-1"></i>{{ __('تذاكري') }}</a>
  </div>
</div>

@if($myBookings->isNotEmpty())
<div class="wg-card p-3 mb-3">
  <div class="d-flex justify-content-between align-items-center mb-2"><b>{{ __('حجوزاتك الجارية') }}</b><a class="small" href="{{ route('intercity.bookings') }}">{{ __('كل التذاكر') }}</a></div>
  <div class="row g-2">
    @foreach($myBookings as $b)
      <div class="col-md-6 col-xl-4">
        <div class="wg-inset p-3 h-100">
          <div class="wg-ticket-head">
            <b>{{ __('من') }} {{ $b->trip?->route?->fromStation?->label() }} {{ __('إلى') }} {{ $b->trip?->route?->toStation?->label() }}</b>
            <span class="wg-pill">{{ $b->status === 'boarded' ? __('ركبت') : __('مؤكد') }}</span>
          </div>
          {{-- The card is what a rider shows at the station, so the departure time belongs on it. --}}
          <div class="small wg-muted mt-1"><i class="fa-regular fa-clock ms-1"></i>@if($b->trip?->status === 'boarding'){{ __('العربية بتحمّل — هتتحرك لما تتملى') }}@else{{ \App\Support\Dates::dateTime($b->trip?->departs_at) }}@endif</div>
          <div class="small wg-muted mt-1">
            {{ __('مقعد') }} {{ \App\Support\Digits::ar((string) $b->seat_no) }}
            @if(in_array($b->status, ['confirmed', 'boarded'], true))
              · {{ __('كود الركوب') }} <b class="text-warning">{{ $b->boarding_code }}</b>
            @else
              · {{ __('ادفع العربون عشان كود الركوب يظهر') }}
            @endif
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>
@endif

{{-- A town with a centre stand and separate village stands: the rider says which he wants before
     he sees any board, because the two are different stands and different lines. --}}
@if(! $isVillages && ! $oneStand && ($villageStands ?? 0) > 0)
<div class="wg-card p-3 mb-3">
  <b class="d-block mb-2">{{ __('تحب تحجز إيه في') }} {{ \App\Support\Cities::label($boardCity) }}؟</b>
  <div class="d-flex gap-2">
    <a class="wg-btn-ghost flex-fill text-center" href="{{ route('intercity.index') }}">{{ __('مراكز') }}</a>
    <a class="wg-btn-ghost flex-fill text-center" href="{{ route('intercity.villages') }}">{{ __('قرى') }}</a>
  </div>
</div>
@endif

@if($isVillages)
<h2 class="h6 mb-2">{{ __('مواقف القرى في') }} {{ \App\Support\Cities::label($boardCity) }}</h2>
<p class="small wg-muted mb-2">{{ __('بتشوف مواقف مدينتك بس، اللي انت واقف فيها. الموقف اللي عليه عربية مفتوحة تدوس عليه وتحجز.') }}</p>
<div class="mb-3">
  <input type="search" id="villageSearch" class="form-control" placeholder="{{ __('دوّر على قرية...') }}" autocomplete="off" aria-label="{{ __('بحث في القرى') }}">
</div>
<p class="small wg-muted mb-3" id="villageCount" data-total="{{ \App\Support\Digits::ar($villageCount) }}">{{ \App\Support\Digits::ar($villageCount) }} {{ __('قرية') }}</p>
@forelse($villages as $board)
  <div class="wg-card p-3 mb-3" data-village-group>
    <div class="d-flex justify-content-between align-items-start mb-2">
      <div>
        <b><i class="fa-solid fa-location-dot ms-1"></i> {{ $board->shortLabel() }}</b>
        <div class="small wg-muted">{{ __('موقف القرى') }} · {{ \App\Support\Cities::label($board->city) }}</div>
      </div>
      <span class="wg-sub">{{ \App\Support\Digits::ar(($villageLines[$board->id] ?? collect())->count()) }} {{ __('قرية') }}</span>
    </div>
    <div class="ds-stack mt-1">
      @foreach(($villageLines[$board->id] ?? collect()) as $line)
        @php $lineFee = \App\Support\BookingFee::roundUp((float) $line->seat_price_egp); @endphp
        <div data-village data-name="{{ $line->toStation?->label() }}">
          <x-trip-card :from="$board->label()" :to="$line->toStation?->label()"
                       :fare="$line->seat_price_egp" :fee="$lineFee"
                       :href="route('intercity.station', ['station' => $board, 'service' => 'villages'])"
                       :tag="$line->fare_source === 'published_2026' ? __('تعريفة المحافظة') : null" />
        </div>
      @endforeach
    </div>
  </div>
@empty
  <div class="wg-empty mb-4"><div class="ico"><i class="fa-solid fa-house-chimney"></i></div><b>{{ __('مفيش موقف قرى في مدينتك') }}</b>{{ __('مواقف القرى بتتحمّل من ملف البيانات المعتمد.') }}</div>
@endforelse
<p class="small wg-muted" id="villageNone" hidden>{{ __('مفيش قرية بالاسم ده.') }}</p>
@else
@if($oneStand)
{{-- One stand: the town terminal takes the centres and the villages, so the page says so. --}}
<h2 class="h6 mb-2">{{ __('الموقف في') }} {{ \App\Support\Cities::label($boardCity) }}</h2>
<p class="small wg-muted mb-2">{{ __('موقف المدينة بيشيل خطوط المراكز والقرى من مكان واحد. تدوس عليه تشوف الوجهتين وتحجز.') }}</p>
@else
<h2 class="h6 mb-2">{{ __('مواقف المراكز في') }} {{ \App\Support\Cities::label($boardCity) }}</h2>
<p class="small wg-muted mb-2">{{ __('موقف مدينتك، اللي بيجمع خطوط المراكز من عندك.') }}</p>
@endif
<div class="row g-3 mb-4">
  @foreach($centers as $station)
    {{-- One centre in a three-up row leaves two empty thirds: let a lone card take its own width. --}}
    {{-- One centre in a three-up row leaves two empty thirds: a lone card takes a wide column. --}}
    <div class="col-sm-6 {{ $centers->count() === 1 ? 'col-12 col-xl-8' : 'col-xl-4' }}">
      <a class="wg-card p-3 d-block h-100 text-decoration-none" href="{{ route('intercity.station', $station) }}">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="h6 mb-1">{{ $station->label() }}</div>
            <div class="small wg-muted">{{ $station->notes ?: __('موقف سيارات الأجرة') }}</div>
          </div>
          <span class="wg-badge-gold">{{ \App\Support\Cities::label($station->city) }}</span>
        </div>
        <div class="mt-2 small"><i class="fa-solid fa-van-shuttle ms-1"></i> {{ \App\Support\Digits::ar((string) $station->cars_ready) }} {{ __('عربية للتحرك') }}</div>
      </a>
    </div>
  @endforeach
</div>
@endif

@if($departures->isNotEmpty())
<h2 class="h6 mb-2">{{ __('عربيات هتتحرك دلوقتي') }}</h2>
{{-- One card per departure: two names and the price, then the time and the fee on a hairline. --}}
<div class="ds-stack mb-4">
  @foreach($departures as $trip)
    <x-trip-card
      :from="$trip->station?->label()"
      :to="$trip->route?->toStation?->label()"
      :fare="$trip->seat_price_egp"
      :fee="$trip->booking_fee_egp"
      :left="$trip->seatsLeft()"
      :departs="$trip->status === 'boarding' ? __('لحد ما تتملى') : \App\Support\Dates::time($trip->departs_at)"
      :stand="$trip->station?->label()"
      :href="$trip->seatsLeft() > 0 ? route('intercity.trip', $trip) : null"
      :vehicle="$trip->vehicle_type === 'turbo' ? __('ميكروباص تيربو') : __('ميكروباص عادي')" />
  @endforeach
</div>
@else
<div class="wg-empty mb-4"><div class="ico"><i class="fa-solid fa-van-shuttle"></i></div><b>{{ __('مفيش عربيات مفتوحة للحجز الآن') }}</b>{{ __('الكابتن بيفتح العربية من الموقف لما يجي دوره. جرّب صفحة الموقف بعد شوية.') }}</div>
@endif

@if($isVillages)
<script>
document.addEventListener('DOMContentLoaded', () => {
  const search = document.getElementById('villageSearch');
  if (!search) return;
  const norm = (t) => (t || '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').trim().toLowerCase();
  const rows = Array.from(document.querySelectorAll('[data-village]'));
  const groups = Array.from(document.querySelectorAll('[data-village-group]'));
  const none = document.getElementById('villageNone');
  const count = document.getElementById('villageCount');
  let timer = null;
  const apply = () => {
    const q = norm(search.value);
    let shown = 0;
    rows.forEach((row) => {
      const hit = q === '' || norm(row.dataset.name).includes(q);
      row.hidden = !hit;
      if (hit) shown++;
    });
    groups.forEach((g) => { g.hidden = !g.querySelector('[data-village]:not([hidden])'); });
    if (none) none.hidden = shown !== 0;
    /* A ratio, not a word: "1 / 119" reads the same in Arabic and English. */
    if (count) { count.textContent = q === '' ? count.dataset.total : shown + ' / ' + count.dataset.total; count.style.direction = 'ltr'; }
  };
  /* Typing is debounced: the filter runs once the rider pauses, not on every keystroke. */
  search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(apply, 180); });
});
</script>
@endif
<div style="height:96px"></div>
</div>
@endsection