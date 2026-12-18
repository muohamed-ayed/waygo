@extends('layouts.app')
@section('title', 'WAYGO | ' . __('إدارة الخطوط'))
@section('content')
{{-- Admin: the numbers that decide the seat price, the fee and the deposit, plus live trips. --}}
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>إدارة الخطوط</bdi></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">الخطوط والمواقف</h1>
    <p class="wg-muted mb-0">سعر المقعد والرسوم والعربون كلهم من هنا. أي تعديل بيظهر للركاب فورًا.</p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('admin.reports') }}"><i class="fa-solid fa-chart-column ms-1"></i>{{ __('التقارير') }}</a>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="wg-card p-3"><div class="small wg-muted">رحلات النهاردة</div><div class="h4 mb-0">{{ \App\Support\Digits::ar((string) $stats['trips_today']) }}</div></div></div>
  <div class="col-6 col-lg-3"><div class="wg-card p-3"><div class="small wg-muted">مقاعد محجوزة</div><div class="h4 mb-0">{{ \App\Support\Digits::ar((string) $stats['seats_today']) }}</div></div></div>
  <div class="col-6 col-lg-3"><div class="wg-card p-3"><div class="small wg-muted">حجوزات</div><div class="h4 mb-0">{{ \App\Support\Digits::ar((string) $stats['bookings_today']) }}</div></div></div>
  <div class="col-6 col-lg-3"><div class="wg-card p-3"><div class="small wg-muted">عربون محصّل (تجريبي)</div><div class="h4 mb-0">{{ \App\Support\Digits::ar(number_format($stats['revenue_today'], 0)) }} ج.م</div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="wg-card p-4">
      <h2 class="h6 mb-3">الإعدادات المالية</h2>
      <form method="POST" action="{{ route('admin.intercity.settings') }}">@csrf
        <div class="row g-2">
          @php
            $fields = [
              'intercity_seat_price_egp' => ['سعر المقعد الافتراضي (ج.م)', '0.01'],
              'intercity_booking_fee_egp' => ['رسوم الحجز على المراكز والخطوط الطويلة (ج.م)', '0.01'],
              'intercity_deposit_pct' => ['نسبة العربون (%)', '0.01'],
              'intercity_capacity_default' => ['عدد المقاعد الافتراضي', '1'],
              'intercity_hold_minutes' => ['مدة تثبيت المقعد قبل الدفع (دقيقة)', '1'],
              'intercity_stop_minutes' => ['دقائق لكل نقطة ركوب في حساب الوصول', '1'],
              'intercity_route_point_km' => ['أقصى بعد عن الخط لراكب النقطة (كم)', '0.01'],
            ];
          @endphp
          @foreach($fields as $name => [$label, $step])
            <div class="col-6">
              <label class="small wg-muted">{{ $label }}</label>
              <input class="form-control" type="number" step="{{ $step }}" min="0" name="{{ $name }}" value="{{ $settings->{$name} }}" required>
            </div>
          @endforeach
        </div>
        <button class="wg-btn-primary w-100 mt-3">حفظ الإعدادات</button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="wg-card p-0">
      <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="border-color:var(--line)!important">
        <b>أسعار الخطوط</b><span class="small wg-muted">{{ \App\Support\Digits::ar((string) $routes->count()) }} {{ __('خط سير') }}</span>
      </div>
      <div class="table-responsive" style="max-height:460px;overflow:auto"><table class="table align-middle mb-0 wg-stack-table">
        <thead><tr><th>{{ __('الخط') }}</th><th>رسمي</th><th>سعر WAYGO</th><th>رسوم</th><th></th></tr></thead>
        <tbody>
        @foreach($routes as $route)
          <tr>
            <td class="small" data-label="{{ __('الخط') }}">{{ \App\Support\Digits::ar((string) $route->fromStation?->name_ar) }} ← {{ \App\Support\Digits::ar((string) $route->toStation?->name_ar) }}</td>
            <td class="small" data-label="رسمي">{{ $route->official_fare_egp !== null ? \App\Support\Digits::ar(number_format((float) $route->official_fare_egp, 0)) : '—' }}</td>
            <td class="wg-stack-wide" data-label="سعر WAYGO">
              <form method="POST" action="{{ route('admin.intercity.route', $route) }}" class="d-flex gap-1">@csrf
                <input class="form-control form-control-sm" type="number" step="0.5" min="0" name="seat_price_egp" value="{{ (float) $route->seat_price_egp }}" style="max-width:90px">
                <input type="hidden" name="is_active" value="{{ $route->is_active ? 1 : 0 }}">
                <button class="wg-btn-soft btn-sm">{{ __('حفظ') }}</button>
              </form>
            </td>
            <td class="small" data-label="رسوم">{{ \App\Support\Digits::ar(number_format(\App\Support\BookingFee::forRoute($route), 0)) }}</td>
                        <td class="small" data-label="{{ __('الحالة') }}">{{ $route->is_active ? 'شغّال' : 'متوقف' }}</td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    </div>
  </div>
</div>

<h2 class="h6 mt-4 mb-2">{{ __('الرحلات') }}</h2>
<div class="wg-card p-0"><div class="table-responsive"><table class="table align-middle mb-0 wg-stack-table">
  <thead><tr><th>#</th><th>{{ __('الخط') }}</th><th>{{ __('الكابتن') }}</th><th>{{ __('الحالة') }}</th><th>محجوز / إجمالي</th><th>{{ __('التحرك') }}</th><th></th></tr></thead>
  <tbody>
  @foreach($trips as $trip)
    <tr>
      <td data-label="#">{{ $trip->id }}</td>
      <td class="small" data-label="{{ __('الخط') }}">{{ \App\Support\Digits::ar((string) $trip->station?->name_ar) }} ← {{ \App\Support\Digits::ar((string) $trip->route?->toStation?->name_ar) }}</td>
      <td class="small" data-label="{{ __('الكابتن') }}">{{ $trip->captain?->name ?? '—' }}</td>
      <td data-label="{{ __('الحالة') }}"><span class="wg-pill">{{ ['scheduled' => 'مجدولة', 'boarding' => 'في الموقف', 'departed' => 'في الطريق', 'arrived' => 'وصلت', 'cancelled' => 'ملغاة'][$trip->status] ?? $trip->status }}</span></td>
      <td data-label="محجوز / إجمالي"><span dir="ltr">{{ \App\Support\Digits::ar((string) $trip->seats_taken) }} / {{ \App\Support\Digits::ar((string) $trip->capacity) }}</span></td>
      <td class="small" data-label="{{ __('التحرك') }}">{{ \App\Support\Dates::dateTime($trip->departs_at) }}</td>
      <td class="wg-stack-wide">
        @if(in_array($trip->status, ['scheduled', 'boarding', 'departed'], true))
          <form method="POST" action="{{ route('admin.intercity.cancel', $trip) }}" data-confirm="إلغاء الرحلة وإلغاء حجوزاتها؟" data-confirm-danger="1">@csrf
            <button class="wg-btn-ghost btn-sm">{{ __('إلغاء') }}</button>
          </form>
        @endif
      </td>
    </tr>
  @endforeach
  </tbody>
</table></div></div>

<h2 class="h6 mt-4 mb-2">المواقف</h2>
<div class="wg-card p-0"><div class="table-responsive"><table class="table align-middle mb-0 wg-stack-table">
  <thead><tr><th>الموقف</th><th>{{ __('المركز') }}</th><th>{{ __('النوع') }}</th><th>الإحداثيات</th><th>ملاحظات</th></tr></thead>
  <tbody>
  @foreach($stations as $station)
    <tr>
      <td data-label="الموقف">{{ \App\Support\Digits::ar((string) $station->name_ar) }}</td>
      <td class="small" data-label="{{ __('المركز') }}">{{ \App\Support\Cities::label($station->city) }}</td>
      <td class="small" data-label="{{ __('النوع') }}">{{ $station->kind === 'center' ? 'موقف مركز' : 'نقطة قرية' }}</td>
      <td class="small" data-label="الإحداثيات">{{ \App\Support\Digits::ar(number_format((float) $station->lat, 4)) }}, {{ \App\Support\Digits::ar(number_format((float) $station->lng, 4)) }}</td>
      <td class="small wg-muted wg-stack-wide" data-label="ملاحظات">{{ $station->notes }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div></div>
@endsection
