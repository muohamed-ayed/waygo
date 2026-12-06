@extends('layouts.app')
@section('title', 'WAYGO | ' . __('ميكروباص بين المراكز'))
@section('content')
{{-- Rider entry point: pick a station, or jump straight into a departure that is boarding now. --}}
<div class="wg-eyebrow">WAYGO / {{ __('بين المراكز والقرى') }}</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ __('احجز مقعدك في الميكروباص') }}</h1>
    <p class="wg-muted mb-0">{{ __('سعر المقعد ثابت على كل خط حسب تعريفة المحافظة، وبتدفع عربون') }} {{ (int) $settings->intercity_deposit_pct }}% {{ __('أونلاين والباقي كاش للكابتن.') }}</p>
  </div>
  <div class="d-flex gap-2">
    <a class="wg-btn-ghost" href="{{ route('intercity.bookings') }}"><i class="fa-solid fa-ticket ms-1"></i>{{ __('تذاكري') }}</a>
    <a class="wg-btn-ghost" href="{{ route('membership.show') }}"><i class="fa-solid fa-id-card ms-1"></i>{{ __('كارت العضوية') }}</a>
  </div>
</div>

@if($myBookings->isNotEmpty())
<div class="wg-card p-3 mb-3">
  <div class="d-flex justify-content-between align-items-center mb-2"><b>{{ __('حجوزاتك الجارية') }}</b><a class="small" href="{{ route('intercity.bookings') }}">{{ __('كل التذاكر') }}</a></div>
  <div class="row g-2">
    @foreach($myBookings as $b)
      <div class="col-md-6 col-xl-4">
        <div class="wg-inset p-3 h-100">
          <div class="d-flex justify-content-between">
            <b>{{ $b->trip?->route?->fromStation?->label() }} ← {{ $b->trip?->route?->toStation?->label() }}</b>
            <span class="wg-pill">{{ $b->status === 'boarded' ? __('ركبت') : __('مؤكد') }}</span>
          </div>
          <div class="small wg-muted mt-1">{{ __('مقعد') }} {{ $b->seat_no }} · {{ __('كود الركوب') }} <b class="text-warning">{{ $b->boarding_code }}</b></div>
        </div>
      </div>
    @endforeach
  </div>
</div>
@endif

{{-- Two distinct entry points: a rider opens the center stations or the village stations, never a mixed list. --}}
<div class="wg-seg mb-3" id="stationSwitch" role="group" aria-label="{{ __('نوع الموقف') }}">
  <button type="button" class="active" data-stations="centers"><i class="fa-solid fa-building-columns ms-1"></i> {{ __('موقف مراكز') }} <span class="n">{{ $centers->count() }}</span></button>
  <button type="button" data-stations="villages"><i class="fa-solid fa-house-chimney ms-1"></i> {{ __('موقف قرى') }} <span class="n">{{ $villages->where('serves_local_unit', true)->where('is_active', true)->count() }}</span></button>
</div>

<section id="centersPane">
<h2 class="h6 mb-2">{{ __('مواقف المراكز') }}</h2>
<p class="small wg-muted mb-2">{{ __('الموقف اللي بيجمع خطوط المراكز: الخارجة، الداخلة، الفرافرة، باريس.') }}</p>
<div class="row g-3 mb-4">
  @foreach($centers as $station)
    <div class="col-sm-6 col-xl-4">
      <a class="wg-card p-3 d-block h-100 text-decoration-none" href="{{ route('intercity.station', $station) }}">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="h6 mb-1">{{ $station->label() }}</div>
            <div class="small wg-muted">{{ $station->notes ?: 'موقف سيارات الأجرة' }}</div>
          </div>
          <span class="wg-badge-gold">{{ \App\Support\Cities::label($station->city) }}</span>
        </div>
        <div class="mt-2 small"><i class="fa-solid fa-van-shuttle ms-1"></i> {{ $station->bookable_trips_count }} {{ __('عربية للتحرك') }}</div>
      </a>
    </div>
  @endforeach
</div>

@if($departures->isNotEmpty())
<h2 class="h6 mb-2">{{ __('عربيات هتتحرك دلوقتي') }}</h2>
<div class="wg-card p-0 mb-4">
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('النوع') }}</th><th>{{ __('فاضل') }}</th><th>{{ __('المقعد') }}</th><th>{{ __('التحرك') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($departures as $trip)
      <tr>
        <td>{{ $trip->station?->label() }}</td>
        <td>{{ $trip->route?->toStation?->label() }}</td>
        <td><span class="wg-pill">{{ $trip->vehicle_type === 'turbo' ? __('تيربو') : __('عادي') }}</span></td>
        <td><b class="{{ $trip->seatsLeft() <= 2 ? 'text-warning' : '' }}">{{ $trip->seatsLeft() }}</b> / {{ $trip->capacity }}</td>
        <td>{{ \App\Support\Digits::ar(number_format((float) $trip->seat_price_egp, 0)) }} + {{ \App\Support\Digits::ar(number_format((float) $trip->booking_fee_egp, 0)) }} {{ __('رسوم') }}</td>
        <td class="small">{{ \App\Support\Dates::dayLabel($trip->departs_at) }} {{ \App\Support\Dates::time($trip->departs_at) }}</td>
        <td class="text-end">
          @if($trip->seatsLeft() > 0)
            <a class="wg-btn-primary btn-sm" href="{{ route('intercity.trip', $trip) }}">{{ __('احجز') }}</a>
          @else
            <span class="wg-pill">{{ __('اكتملت') }}</span>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
@else
<div class="wg-empty mb-4"><div class="ico"><i class="fa-solid fa-van-shuttle"></i></div><b>{{ __('مفيش عربيات مفتوحة للحجز الآن') }}</b>{{ __('الكابتن بيفتح العربية من الموقف لما يجي دوره. جرّب صفحة الموقف بعد شوية.') }}</div>
@endif

</section>

<section id="villagesPane" hidden>
<h2 class="h6 mb-2">{{ __('موقف قرى') }}</h2>
<p class="small wg-muted mb-2">{{ __('مواقف القرى في الخارجة والداخلة، واحد في كل وحدة محلية. باريس والفرافرة مالهمش خدمة قرى، عندهم موقف مراكز بس. الموقف اللي عليه عربية مفتوحة تدوس عليه وتحجز.') }}</p>
<div class="mb-3">
  <input type="search" id="villageSearch" class="form-control" placeholder="{{ __('دوّر على قرية...') }}" autocomplete="off" aria-label="{{ __('بحث في القرى') }}">
</div>
<p class="small wg-muted mb-3" id="villageCount" data-total="{{ $villages->count() }}">{{ $villages->where('serves_local_unit', true)->where('is_active', true)->count() }} {{ __('موقف قرى شغال') }} · {{ $villages->where('serves_local_unit', true)->count() }} {{ __('قرية') }}</p>
@forelse($villages->groupBy('city') as $city => $group)
  <div class="wg-card p-3 mb-3" data-village-group>
    <div class="d-flex justify-content-between align-items-center mb-2">
      <b>{{ \App\Support\Cities::label($city) }}</b>
      <span class="wg-sub">{{ $group->count() }} {{ __('قرية') }}</span>
    </div>
    <div class="row g-2">
      @foreach($group as $v)
        <div class="col-sm-6 col-xl-4" data-village data-name="{{ $v->label() }} {{ $v->name_en }}">
          @if($v->is_active && ($v->lat !== null || ! $v->serves_local_unit))
            <a class="wg-inset p-2 d-flex justify-content-between align-items-center text-decoration-none" href="{{ route('intercity.station', $v) }}">
              <span><i class="fa-solid fa-location-dot ms-1"></i> {{ $v->label() }}</span>
              <span class="wg-sub">{{ $v->bookable_trips_count }} <i class="fa-solid fa-van-shuttle"></i></span>
            </a>
          @else
            <div class="wg-inset p-2 d-flex justify-content-between align-items-center">
              <span class="wg-muted"><i class="fa-regular fa-circle ms-1"></i> {{ $v->label() }}</span>
              <span class="wg-sub">{{ __('من غير نقطة مؤكدة') }}</span>
            </div>
          @endif
        </div>
      @endforeach
    </div>
  </div>
@empty
  <div class="wg-empty mb-4"><div class="ico"><i class="fa-solid fa-house-chimney"></i></div><b>{{ __('مفيش قرى في القايمة') }}</b>{{ __('قايمة القرى بتتحمّل من ملف البيانات المعتمد.') }}</div>
@endforelse
<p class="small wg-muted" id="villageNone" hidden>{{ __('مفيش قرية بالاسم ده.') }}</p>

@if($villageDepartures->isNotEmpty())
<h2 class="h6 mb-2">{{ __('عربيات هتتحرك دلوقتي') }}</h2>
<div class="wg-card p-0 mb-4">
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('النوع') }}</th><th>{{ __('فاضل') }}</th><th>{{ __('المقعد') }}</th><th>{{ __('التحرك') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($villageDepartures as $trip)
      <tr>
        <td>{{ $trip->station?->label() }}</td>
        <td>{{ $trip->route?->toStation?->label() }}</td>
        <td><span class="wg-pill">{{ $trip->vehicle_type === 'turbo' ? __('تيربو') : __('عادي') }}</span></td>
        <td><b class="{{ $trip->seatsLeft() <= 2 ? 'text-warning' : '' }}">{{ $trip->seatsLeft() }}</b> / {{ $trip->capacity }}</td>
        <td>{{ \App\Support\Digits::ar(number_format((float) $trip->seat_price_egp, 0)) }} + {{ \App\Support\Digits::ar(number_format((float) $trip->booking_fee_egp, 0)) }} {{ __('رسوم') }}</td>
        <td class="small">{{ \App\Support\Dates::dayLabel($trip->departs_at) }} {{ \App\Support\Dates::time($trip->departs_at) }}</td>
        <td class="text-end">
          @if($trip->seatsLeft() > 0)
            <a class="wg-btn-primary btn-sm" href="{{ route('intercity.trip', $trip) }}">{{ __('احجز') }}</a>
          @else
            <span class="wg-pill">{{ __('اكتملت') }}</span>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
@else
<div class="wg-empty mb-4"><div class="ico"><i class="fa-solid fa-van-shuttle"></i></div><b>{{ __('مفيش عربيات مفتوحة للحجز الآن') }}</b>{{ __('الكابتن بيفتح العربية من الموقف لما يجي دوره. جرّب صفحة الموقف بعد شوية.') }}</div>
@endif


</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const sw = document.getElementById('stationSwitch');
  const panes = { centers: document.getElementById('centersPane'), villages: document.getElementById('villagesPane') };
  if (!sw || !panes.centers || !panes.villages) return;
  const show = (key) => {
    Object.entries(panes).forEach(([k, el]) => { el.hidden = k !== key; });
    sw.querySelectorAll('[data-stations]').forEach((b) => b.classList.toggle('active', b.dataset.stations === key));
    history.replaceState(null, '', '#' + key);
  };
  sw.addEventListener('click', (e) => { const b = e.target.closest('[data-stations]'); if (b) show(b.dataset.stations); });
  if (location.hash === '#villages') show('villages');

  const search = document.getElementById('villageSearch');
  if (search) {
    const norm = (t) => (t || '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').trim().toLowerCase();
    const rows = Array.from(document.querySelectorAll('[data-village]'));
    const groups = Array.from(document.querySelectorAll('[data-village-group]'));
    const none = document.getElementById('villageNone');
    const count = document.getElementById('villageCount');
    search.addEventListener('input', () => {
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
    });
  }
});
</script>
@endsection
