@extends('layouts.app')
@section('title', 'WAYGO | ' . (app()->getLocale() === 'en' ? ($station->name_en ?: $station->label()) : $station->label()))
@section('content')
{{-- One station board: every car leaving from here, its free seats and its price. --}}
@if($moved ?? false)
  <div class="wg-inset p-3 mb-3 small" data-moved>
    <i class="fa-solid fa-circle-info ms-1"></i>
    {{ __('الموقف ده اتحوّل. الرحلات اللي اتسجلت عليه بتفضل هنا للسجل، والحجز الجديد من الموقف الجديد.') }}
  </div>
@endif
<div class="wg-eyebrow">WAYGO / {{ app()->getLocale() === 'en' ? ($station->name_en ?: $station->label()) : $station->label() }}</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ $station->label() }}</h1>
    <p class="wg-muted mb-0">{{ $station->notes ?: 'موقف سيارات الأجرة' }}@if($station->lat !== null) · {{ \App\Support\Digits::ar(number_format((float) $station->lat, 4)) }}, {{ \App\Support\Digits::ar(number_format((float) $station->lng, 4)) }}@endif</p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.index') }}"><i class="fa-solid fa-arrow-right ms-1"></i>{{ __('كل المواقف') }}</a>
</div>

@if($myBookings->isNotEmpty())
<div class="alert alert-info">
  عندك حجز من الموقف ده: مقعد {{ $myBookings->first()->seat_no }} — كود <b>{{ $myBookings->first()->boarding_code }}</b>.
  <a href="{{ route('intercity.bookings') }}">{{ __('افتح التذكرة') }}</a>
</div>
@endif

<h2 class="h6 mb-2">{{ __('الوجهات من الموقف') }}</h2>
<p class="small wg-muted mb-2">{{ __('كل وجهة ليها دور. الوجهة اللي عليها الدور دلوقتي مكتوب عليها، واللي بعدها بياخد الدور بعدها.') }}</p>
<div class="row g-3 mb-4">
  @forelse($destinations as $d)
    <div class="col-md-6 col-xl-4">
      <div class="wg-card p-3 h-100 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <div class="h6 mb-1">{{ __('إلى') }} {{ $d['to']?->label() ?? $d['to']?->name_ar }}</div>
            <div class="small wg-muted">
              @if($d['next'])
                {{ $d['next']->vehicle_type === 'turbo' ? __('ميكروباص تيربو') : __('ميكروباص عادي') }}
                · {{ $d['next']->capacity }} {{ __('مقعد') }}
              @else
                {{ __('مفيش عربية على الخط ده دلوقتي') }}
              @endif
            </div>
          </div>
          @if($d['turn'])
            <span class="wg-badge-gold">{{ __('الدور الآن') }}</span>
          @elseif($d['next'])
            <span class="wg-pill">{{ __('بعد كده') }}</span>
          @else
            <span class="wg-pill">{{ __('مستنية كابتن') }}</span>
          @endif
        </div>
        {{-- His turn for this destination. Arrival order only: join puts him last, and the number drops as people ahead are served. --}}
        @if($d['to'])
          @if($d['myTurn'])
            <div class="wg-inset p-2 mb-2 small d-flex justify-content-between align-items-center gap-2 flex-wrap" data-my-turn>
              <span>
                <b>{{ __('دورك :n', ['n' => $d['myPlace']['position']]) }}</b>
                <span class="wg-muted">· {{ $d['myPlace']['position'] === 1 ? __('انت أول واحد في الدور') : __('قدامك :n', ['n' => $d['myPlace']['position'] - 1]) }}</span>
              </span>
              <form method="POST" action="{{ route('intercity.turn.leave', $d['myTurn']) }}">
                @csrf
                <button class="wg-btn-ghost" data-leave-turn>{{ __('سيب الدور') }}</button>
              </form>
            </div>
          @else
            <div class="d-flex justify-content-between align-items-center gap-2 mb-2 flex-wrap">
              <span class="small wg-muted" data-queue-count>
                {{ ($d['queue'] ?? 0) > 0 ? __('في الدور :n', ['n' => $d['queue']]) : __('مفيش حد في الدور') }}
              </span>
              <form method="POST" action="{{ route('intercity.turn.join', $station) }}">
                @csrf
                <input type="hidden" name="to_station_id" value="{{ $d['to']->id }}">
                <button class="wg-btn-ghost" data-take-turn>{{ __('خد دورك') }}</button>
              </form>
            </div>
          @endif
        @endif
        @if($d['next'])
          <div class="wg-bar mb-2"><span style="width: {{ (int) round(($d['next']->seats_taken / max(1, $d['next']->capacity)) * 100) }}%"></span></div>
          <div class="small mb-2">
            <div>{{ __('سعر المقعد') }}: <b>{{ \App\Support\Digits::ar(number_format((float) $d['next']->seat_price_egp, 0)) }} {{ __('ج.م') }}</b> + {{ \App\Support\Digits::ar(number_format((float) $d['next']->booking_fee_egp, 0)) }} {{ __('رسوم حجز') }}</div>
            <div class="wg-muted">{{ __('التحرك') }}: {{ \App\Support\Dates::time($d['next']->departs_at) }} · {{ __('الكابتن') }} {{ $d['next']->captain?->name ?? '—' }} · {{ $d['next']->seatsLeft() }} {{ __('فاضل') }}</div>
          </div>
          <div class="mt-auto d-flex gap-2">
            @if($d['next']->seatsLeft() > 0)
              <a class="wg-btn-primary flex-fill text-center" href="{{ route('intercity.trip', $d['next']) }}">{{ __('احجز مقعد') }}</a>
            @else
              <button class="wg-btn-ghost flex-fill" disabled>{{ __('اكتملت') }}</button>
            @endif
          </div>
        @else
          <p class="small wg-muted mb-3">{{ __('أول ما كابتن يفتح عربية على الخط ده تظهر هنا وتقدر تحجز.') }}</p>
          <div class="mt-auto"><button class="wg-btn-ghost w-100" disabled>{{ __('مفيش عربية') }}</button></div>
        @endif
      </div>
    </div>
  @empty
    <div class="col-12"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-route"></i></div><b>{{ __('مفيش خطوط مفتوحة من الموقف ده') }}</b>{{ __('الخطوط بتتفتح من لوحة الإدارة.') }}</div></div>
  @endforelse
</div>
@if($turnHolder)
  <p class="small wg-muted mb-4"><i class="fa-solid fa-stopwatch ms-1"></i> {{ __('الدور في الموقف دلوقتي عند') }} <b>{{ $turnHolder->name }}</b>.</p>
@endif

<h2 class="h6 mb-2">{{ __('خطوط من الموقف') }}</h2>
<div class="wg-card p-0">
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>{{ __('إلى') }}</th><th>{{ __('التعريفة (المصدر)') }}</th><th>{{ __('سعر المقعد في WAYGO') }}</th><th>{{ __('المدة') }}</th><th>{{ __('المسافة') }}</th></tr></thead>
    <tbody>
    @foreach($routes as $route)
      <tr>
        <td>{{ $route->toStation?->name_ar }}</td>
        <td>
          @if($route->official_fare_egp !== null)
            {{ \App\Support\Digits::ar(number_format((float) $route->official_fare_egp, (fmod((float) $route->official_fare_egp, 1) ? 2 : 0))) }} ج.م
            <small class="d-block wg-muted">{{ $route->fare_date ? __('تعريفة المحافظة :date', ['date' => $route->fare_date->format('Y-m-d')]) : __('منشورة 2026') }}</small>
          @else
            <span class="wg-muted">{{ __('التعريفة مش منشورة لسه') }}</span>
          @endif
        </td>
        <td>{{ $route->seat_price_egp !== null ? \App\Support\Digits::ar(number_format((float) $route->seat_price_egp, 0)) . ' ج.م' : '—' }}</td>
        <td>{{ $route->duration_minutes ? $route->duration_minutes . ' دقيقة' : '—' }}</td>
        <td>{{ $route->distance_km ? $route->distance_km . ' كم' : '—' }}</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
<p class="small wg-muted mt-2">{{ __('سعر المقعد ثابت على الخط، والتعريفة من تعريفة المحافظة المنشورة 10 مارس 2026.') }}</p>
@endsection
