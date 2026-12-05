@extends('layouts.app')
@section('title', 'WAYGO | ميكروباص بين المراكز')
@section('content')
{{-- Rider entry point: pick a station, or jump straight into a departure that is boarding now. --}}
<div class="wg-eyebrow">WAYGO / بين المراكز والقرى</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">احجز مقعدك في الميكروباص</h1>
    <p class="wg-muted mb-0">سعر المقعد ثابت على كل خط حسب تعريفة المحافظة، وبتدفع عربون {{ (int) $settings->intercity_deposit_pct }}% أونلاين والباقي كاش للكابتن.</p>
  </div>
  <div class="d-flex gap-2">
    <a class="wg-btn-ghost" href="{{ route('intercity.bookings') }}"><i class="fa-solid fa-ticket ms-1"></i> تذاكري</a>
    <a class="wg-btn-ghost" href="{{ route('membership.show') }}"><i class="fa-solid fa-id-card ms-1"></i> كارت العضوية</a>
  </div>
</div>

@if($myBookings->isNotEmpty())
<div class="wg-card p-3 mb-3">
  <div class="d-flex justify-content-between align-items-center mb-2"><b>حجوزاتك الجارية</b><a class="small" href="{{ route('intercity.bookings') }}">كل التذاكر</a></div>
  <div class="row g-2">
    @foreach($myBookings as $b)
      <div class="col-md-6 col-xl-4">
        <div class="wg-inset p-3 h-100">
          <div class="d-flex justify-content-between">
            <b>{{ $b->trip?->route?->fromStation?->name_ar }} ← {{ $b->trip?->route?->toStation?->name_ar }}</b>
            <span class="wg-pill">{{ $b->status === 'boarded' ? 'ركبت' : 'مؤكد' }}</span>
          </div>
          <div class="small wg-muted mt-1">مقعد {{ $b->seat_no }} · كود الركوب <b class="text-warning">{{ $b->boarding_code }}</b></div>
        </div>
      </div>
    @endforeach
  </div>
</div>
@endif

<h2 class="h6 mb-2">مواقف المراكز</h2>
<div class="row g-3 mb-4">
  @foreach($centers as $station)
    <div class="col-sm-6 col-xl-4">
      <a class="wg-card p-3 d-block h-100 text-decoration-none" href="{{ route('intercity.station', $station) }}">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="h6 mb-1">{{ $station->name_ar }}</div>
            <div class="small wg-muted">{{ $station->notes ?: 'موقف سيارات الأجرة' }}</div>
          </div>
          <span class="wg-badge-gold">{{ \App\Support\Cities::label($station->city) }}</span>
        </div>
        <div class="mt-2 small"><i class="fa-solid fa-van-shuttle ms-1"></i> {{ $station->bookable_trips_count }} عربية للتحرك</div>
      </a>
    </div>
  @endforeach
</div>

@if($departures->isNotEmpty())
<h2 class="h6 mb-2">عربيات هتتحرك دلوقتي</h2>
<div class="wg-card p-0 mb-4">
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>من</th><th>إلى</th><th>النوع</th><th>فاضل</th><th>المقعد</th><th>التحرك</th><th></th></tr></thead>
    <tbody>
    @foreach($departures as $trip)
      <tr>
        <td>{{ $trip->station?->name_ar }}</td>
        <td>{{ $trip->route?->toStation?->name_ar }}</td>
        <td><span class="wg-pill">{{ $trip->vehicle_type === 'turbo' ? 'تيربو' : 'عادي' }}</span></td>
        <td><b class="{{ $trip->seatsLeft() <= 2 ? 'text-warning' : '' }}">{{ $trip->seatsLeft() }}</b> / {{ $trip->capacity }}</td>
        <td>{{ number_format((float) $trip->seat_price_egp, 0) }} + {{ number_format((float) $trip->booking_fee_egp, 0) }} رسوم</td>
        <td class="small">{{ \App\Support\Dates::dayLabel($trip->departs_at) }} {{ \App\Support\Dates::time($trip->departs_at) }}</td>
        <td class="text-end">
          @if($trip->seatsLeft() > 0)
            <a class="wg-btn-primary btn-sm" href="{{ route('intercity.trip', $trip) }}">احجز</a>
          @else
            <span class="wg-pill">اكتملت</span>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
@else
<div class="wg-empty mb-4"><div class="ico"><i class="fa-solid fa-van-shuttle"></i></div><b>مفيش عربيات مفتوحة للحجز الآن</b>الكابتن بيفتح العربية من الموقف لما يجي دوره. جرّب صفحة الموقف بعد شوية.</div>
@endif

@if($villages->isNotEmpty())
<h2 class="h6 mb-2">نقاط القرى</h2>
<div class="d-flex flex-wrap gap-2 mb-3">
  @foreach($villages as $v)
    <a class="wg-pill text-decoration-none" href="{{ route('intercity.station', $v) }}">{{ $v->name_ar }}</a>
  @endforeach
</div>
<p class="small wg-muted">القرى اللي مالهاش موقف، الركوب منها بيكون من نقطة على خط السير — الكابتن بيمر عليها بالترتيب.</p>
@endif
@endsection
