@extends('layouts.app')
@section('title', 'WAYGO | المحفظة')
@section('content')
<div class="wg-eyebrow">WAYGO / {{ $mode === 'driver' ? 'أرباحي' : 'مدفوعاتي' }}</div>
<h1 class="wg-title h3 mb-3">{{ $mode === 'driver' ? 'أرباحك' : 'ما دفعته' }}</h1>
@if($mode === 'passenger')
<div class="wg-card p-4 mb-3"><div class="small wg-muted">إجمالي ما دفعته في الرحلات المكتملة</div><div class="h2 mb-0">{{ number_format($gross, 2) }} ج.م</div><p class="small wg-muted mt-2 mb-0">هذا هو المبلغ المستحق عليك كراكب. تفاصيل العمولة ونصيب الكابتن غير ظاهرة لحسابك.</p></div>
<div class="wg-card p-4"><table class="table"><thead><tr><th>الرحلة</th><th>المبلغ</th><th>التاريخ</th></tr></thead><tbody>
@forelse($trips as $trip)<tr><td>#WG-{{ $trip->id }}</td><td>{{ number_format($trip->fare_egp, 2) }}</td><td>{{ $trip->completed_at?->format('Y-m-d H:i') }}</td></tr>
@empty<tr><td colspan="3" class="wg-muted">لا مدفوعات مكتملة بعد.</td></tr>@endforelse
</tbody></table></div>
@else
<div class="row g-3 mb-3">
<div class="col-md-4"><div class="wg-card p-3"><div class="small wg-muted">أجرة رحلاتك</div><div class="h4">{{ number_format($gross,2) }}</div></div></div>
<div class="col-md-4"><div class="wg-card p-3"><div class="small wg-muted">خصم المنصة على رحلاتك</div><div class="h4">{{ number_format($commission,2) }}</div></div></div>
<div class="col-md-4"><div class="wg-card p-3"><div class="small wg-muted">صافي ربحك</div><div class="h4 text-success">{{ number_format($net,2) }}</div></div></div>
</div>
<div class="wg-card p-4"><table class="table"><thead><tr><th>الرحلة</th><th>الأجرة</th><th>خصمك</th><th>صافي</th></tr></thead><tbody>
@forelse($trips as $trip)<tr><td>#WG-{{ $trip->id }}</td><td>{{ number_format($trip->fare_egp,2) }}</td><td>{{ number_format($trip->platform_fee_egp,2) }}</td><td>{{ number_format($trip->driver_earnings_egp,2) }}</td></tr>
@empty<tr><td colspan="4" class="wg-muted">لا أرباح بعد.</td></tr>@endforelse
</tbody></table><p class="small wg-muted mb-0">هذه أرقام رحلاتك فقط، وليست تقارير المنصة.</p></div>
@endif
@endsection
