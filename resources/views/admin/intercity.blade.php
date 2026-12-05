@extends('layouts.app')
@section('title', 'WAYGO | إدارة الخطوط')
@section('content')
{{-- Admin: the numbers that decide the seat price, the fee and the deposit, plus live trips. --}}
<div class="wg-eyebrow">WAYGO / إدارة الخطوط</div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">الخطوط والمواقف</h1>
    <p class="wg-muted mb-0">سعر المقعد والرسوم والعربون كلهم من هنا. أي تعديل بيظهر للركاب فورًا.</p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('admin.reports') }}"><i class="fa-solid fa-chart-column ms-1"></i> التقارير</a>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="wg-card p-3"><div class="small wg-muted">رحلات النهاردة</div><div class="h4 mb-0">{{ $stats['trips_today'] }}</div></div></div>
  <div class="col-6 col-lg-3"><div class="wg-card p-3"><div class="small wg-muted">مقاعد محجوزة</div><div class="h4 mb-0">{{ $stats['seats_today'] }}</div></div></div>
  <div class="col-6 col-lg-3"><div class="wg-card p-3"><div class="small wg-muted">حجوزات</div><div class="h4 mb-0">{{ $stats['bookings_today'] }}</div></div></div>
  <div class="col-6 col-lg-3"><div class="wg-card p-3"><div class="small wg-muted">عربون محصّل (تجريبي)</div><div class="h4 mb-0">{{ number_format($stats['revenue_today'], 0) }} ج.م</div></div></div>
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
              'intercity_booking_fee_egp' => ['رسوم الحجز (ج.م)', '0.01'],
              'intercity_deposit_pct' => ['نسبة العربون (%)', '0.01'],
              'intercity_capacity_default' => ['عدد المقاعد الافتراضي', '1'],
              'intercity_hold_minutes' => ['مدة تثبيت المقعد قبل الدفع (دقيقة)', '1'],
              'intercity_stop_minutes' => ['دقائق لكل نقطة ركوب في حساب الوصول', '1'],
              'intercity_route_point_km' => ['أقصى بعد عن الخط لراكب النقطة (كم)', '0.01'],
              'membership_price_egp' => ['سعر كارت العضوية (ج.م)', '0.01'],
              'membership_discount_pct' => ['خصم العضوية على الرسوم (%)', '0.01'],
            ];
          @endphp
          @foreach($fields as $name => [$label, $step])
            <div class="col-6">
              <label class="small wg-muted">{{ $label }}</label>
              <input class="form-control" type="number" step="{{ $step }}" min="0" name="{{ $name }}" value="{{ $settings->{$name} }}" required>
            </div>
          @endforeach
          <div class="col-12">
            <div class="form-check form-switch mt-2">
              <input class="form-check-input" type="checkbox" role="switch" id="negOn" name="negotiation_enabled" value="1" @checked($settings->negotiation_enabled)>
              <label class="form-check-label small" for="negOn">تشغيل السوم على السعر</label>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="negAuto" name="negotiation_auto_accept" value="1" @checked($settings->negotiation_auto_accept)>
              <label class="form-check-label small" for="negAuto">قبول عرض الراكب تلقائيًا داخل النطاق (للتجربة، من غير تدخل بشري)</label>
            </div>
          </div>
        </div>
        <button class="wg-btn-primary w-100 mt-3">حفظ الإعدادات</button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="wg-card p-0">
      <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="border-color:var(--line)!important">
        <b>أسعار الخطوط</b><span class="small wg-muted">{{ $routes->count() }} خط</span>
      </div>
      <div class="table-responsive" style="max-height:460px;overflow:auto"><table class="table align-middle mb-0">
        <thead><tr><th>الخط</th><th>رسمي</th><th>سعر WAYGO</th><th>نطاق السوم (من – إلى)</th><th></th></tr></thead>
        <tbody>
        @foreach($routes as $route)
          <tr>
            <td class="small">{{ $route->fromStation?->name_ar }} ← {{ $route->toStation?->name_ar }}</td>
            <td class="small">{{ $route->official_fare_egp !== null ? number_format((float) $route->official_fare_egp, 0) : '—' }}</td>
            <td>
              <form method="POST" action="{{ route('admin.intercity.route', $route) }}" class="d-flex gap-1">@csrf
                <input class="form-control form-control-sm" type="number" step="0.5" min="0" name="seat_price_egp" value="{{ (float) $route->seat_price_egp }}" style="max-width:90px">
                <input type="hidden" name="is_active" value="{{ $route->is_active ? 1 : 0 }}">
                <button class="wg-btn-soft btn-sm">حفظ</button>
              </form>
            </td>
            <td>
              <form method="POST" action="{{ route('admin.intercity.route', $route) }}" class="d-flex gap-1">@csrf
                <input type="hidden" name="seat_price_egp" value="{{ (float) $route->seat_price_egp }}">
                <input type="hidden" name="is_active" value="{{ $route->is_active ? 1 : 0 }}">
                <input class="form-control form-control-sm" type="number" step="0.5" min="0" name="min_fare_egp" placeholder="من"
                       value="{{ $route->min_fare_egp !== null ? (float) $route->min_fare_egp : '' }}" style="max-width:80px">
                <input class="form-control form-control-sm" type="number" step="0.5" min="0" name="max_fare_egp" placeholder="إلى"
                       value="{{ $route->max_fare_egp !== null ? (float) $route->max_fare_egp : '' }}" style="max-width:80px">
                <button class="wg-btn-soft btn-sm">حفظ</button>
              </form>
            </td>
            <td class="small">{{ $route->is_active ? 'شغّال' : 'متوقف' }}</td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    </div>
  </div>
</div>

<h2 class="h6 mt-4 mb-2">عروض الأسعار المفتوحة</h2>
<div class="wg-card p-3 mb-3">
  @if(($offers ?? collect())->isEmpty())
    <p class="small wg-muted mb-0">مفيش عروض مفتوحة دلوقتي.</p>
  @else
    <div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>الراكب</th><th>الخط</th><th>عرضه</th><th>الرد</th><th></th></tr></thead>
      <tbody>
      @foreach($offers as $offer)
        <tr>
          <td class="small">{{ $offer->user?->name }}</td>
          <td class="small">{{ $offer->trip?->route?->fromStation?->name_ar }} ← {{ $offer->trip?->route?->toStation?->name_ar }}</td>
          <td class="small">{{ number_format((float) $offer->offered_egp, 0) }} ج.م</td>
          <td class="small">{{ $offer->status === 'countered' ? number_format((float) $offer->counter_egp, 0) . ' ج.م' : $offer->status }}</td>
          <td>
            <form method="POST" action="{{ route('admin.intercity.offer.respond', $offer) }}" class="d-flex gap-1">@csrf
              <button class="wg-btn-soft btn-sm" name="action" value="accept">اقبل</button>
              <input class="form-control form-control-sm" type="number" step="0.5" min="1" name="counter_egp" placeholder="رد" style="max-width:80px">
              <button class="wg-btn-ghost btn-sm" name="action" value="counter">رد</button>
              <button class="wg-btn-ghost btn-sm" name="action" value="decline">ارفض</button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  @endif
</div>

<h2 class="h6 mt-4 mb-2">الرحلات</h2>
<div class="wg-card p-0"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>#</th><th>الخط</th><th>الكابتن</th><th>الحالة</th><th>المقاعد</th><th>التحرك</th><th></th></tr></thead>
  <tbody>
  @foreach($trips as $trip)
    <tr>
      <td>{{ $trip->id }}</td>
      <td class="small">{{ $trip->station?->name_ar }} ← {{ $trip->route?->toStation?->name_ar }}</td>
      <td class="small">{{ $trip->captain?->name ?? '—' }}</td>
      <td><span class="wg-pill">{{ ['scheduled' => 'مجدولة', 'boarding' => 'في الموقف', 'departed' => 'في الطريق', 'arrived' => 'وصلت', 'cancelled' => 'ملغاة'][$trip->status] ?? $trip->status }}</span></td>
      <td>{{ $trip->seats_taken }} / {{ $trip->capacity }}</td>
      <td class="small">{{ $trip->departs_at?->format('m-d H:i') ?? '—' }}</td>
      <td>
        @if(in_array($trip->status, ['scheduled', 'boarding', 'departed'], true))
          <form method="POST" action="{{ route('admin.intercity.cancel', $trip) }}" data-confirm="إلغاء الرحلة ورد العربون؟" data-confirm-danger="1">@csrf
            <button class="wg-btn-ghost btn-sm">إلغاء</button>
          </form>
        @endif
      </td>
    </tr>
  @endforeach
  </tbody>
</table></div></div>

<h2 class="h6 mt-4 mb-2">المواقف</h2>
<div class="wg-card p-0"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>الموقف</th><th>المركز</th><th>النوع</th><th>الإحداثيات</th><th>ملاحظات</th></tr></thead>
  <tbody>
  @foreach($stations as $station)
    <tr>
      <td>{{ $station->name_ar }}</td>
      <td class="small">{{ \App\Support\Cities::label($station->city) }}</td>
      <td class="small">{{ $station->kind === 'center' ? 'موقف مركز' : 'نقطة قرية' }}</td>
      <td class="small">{{ number_format((float) $station->lat, 4) }}, {{ number_format((float) $station->lng, 4) }}</td>
      <td class="small wg-muted">{{ $station->notes }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div></div>
@endsection
