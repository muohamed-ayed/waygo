@extends('layouts.app')
@section('title', 'WAYGO | ' . $station->name_ar)
@section('content')
{{-- One station board: every car leaving from here, its free seats and its price. --}}
<div class="wg-eyebrow">WAYGO / {{ $station->name_ar }}</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ $station->name_ar }}</h1>
    <p class="wg-muted mb-0">{{ $station->notes ?: 'موقف سيارات الأجرة' }} · {{ number_format((float) $station->lat, 4) }}, {{ number_format((float) $station->lng, 4) }}</p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('intercity.index') }}"><i class="fa-solid fa-arrow-right ms-1"></i> كل المواقف</a>
</div>

@if($myBookings->isNotEmpty())
<div class="alert alert-info">
  عندك حجز من الموقف ده: مقعد {{ $myBookings->first()->seat_no }} — كود <b>{{ $myBookings->first()->boarding_code }}</b>.
  <a href="{{ route('intercity.bookings') }}">افتح التذكرة</a>
</div>
@endif

<h2 class="h6 mb-2">عربيات في الموقف</h2>
<div class="row g-3 mb-4">
  @forelse($trips as $trip)
    <div class="col-md-6 col-xl-4">
      <div class="wg-card p-3 h-100 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <div class="h6 mb-1">إلى {{ $trip->route?->toStation?->name_ar }}</div>
            <div class="small wg-muted">{{ $trip->vehicle_type === 'turbo' ? 'ميكروباص تيربو' : 'ميكروباص عادي' }} · {{ $trip->capacity }} مقعد</div>
          </div>
          <span class="wg-badge-gold">{{ $trip->seatsLeft() }} فاضل</span>
        </div>
        <div class="wg-bar mb-2"><span style="width: {{ (int) round(($trip->seats_taken / max(1, $trip->capacity)) * 100) }}%"></span></div>
        <div class="small mb-2">
          <div>سعر المقعد: <b>{{ number_format((float) $trip->seat_price_egp, 0) }} ج.م</b> + {{ number_format((float) $trip->booking_fee_egp, 0) }} رسوم حجز</div>
          <div class="wg-muted">التحرك: {{ $trip->departs_at?->format('H:i') ?? 'قريب' }} · الكابتن {{ $trip->captain?->name ?? '—' }}</div>
        </div>
        <div class="mt-auto d-flex gap-2">
          @if($trip->seatsLeft() > 0)
            <a class="wg-btn-primary flex-fill text-center" href="{{ route('intercity.trip', $trip) }}">احجز مقعد</a>
          @else
            <button class="wg-btn-ghost flex-fill" disabled>اكتملت</button>
          @endif
        </div>
      </div>
    </div>
  @empty
    <div class="col-12"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-van-shuttle"></i></div><b>مفيش عربيات مفتوحة للحجز</b>الكابتن بيفتح العربية من الموقف لما يجي دوره في الطابور.</div></div>
  @endforelse
</div>

<h2 class="h6 mb-2">خطوط من الموقف</h2>
<div class="wg-card p-0">
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>إلى</th><th>التعريفة الرسمية</th><th>سعر المقعد في WAYGO</th><th>المدة</th><th>المسافة</th></tr></thead>
    <tbody>
    @foreach($routes as $route)
      <tr>
        <td>{{ $route->toStation?->name_ar }}</td>
        <td>{{ $route->official_fare_egp !== null ? number_format((float) $route->official_fare_egp, 0) . ' ج.م' : '—' }}</td>
        <td><b>{{ number_format((float) $route->seat_price_egp, 0) }} ج.م</b></td>
        <td>{{ $route->duration_minutes ? $route->duration_minutes . ' دقيقة' : '—' }}</td>
        <td>{{ $route->distance_km ? $route->distance_km . ' كم' : '—' }}</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
<p class="small wg-muted mt-2">التعريفة الرسمية من بيان محافظة الوادي الجديد بتاريخ 10 مارس 2026. سعر المقعد قابل للتعديل من لوحة الإدارة.</p>
@endsection
