@extends('layouts.app')
@section('title', 'WAYGO | المحفظة')
@section('content')
@php $types = config('waygo.ride_types'); @endphp
<div class="wg-eyebrow">WAYGO / {{ $mode === 'driver' ? 'أرباحي' : 'محفظتي' }}</div>
<h1 class="wg-title h3 mb-3">{{ $mode === 'driver' ? 'أرباحك وتقييمك' : 'محفظتك ومدفوعاتك' }}</h1>

@if($mode === 'passenger')
<div class="row g-3 mb-3">
  <div class="col-md-5">
    <div class="wg-card p-4 h-100">
      <div class="small wg-muted">رصيد المحفظة</div>
      <div class="h2 mb-2">{{ number_format($balance, 2) }} ج.م</div>
      <p class="small wg-muted">الدفع كاش متاح دائماً. يمكنك شحن المحفظة والدفع منها عند طلب الرحلة. الشحن هنا تجريبي لأنه لا توجد بوابة دفع متصلة.</p>
      <form method="POST" action="{{ route('wallet.topup') }}" class="d-flex gap-2 flex-wrap">@csrf
        @foreach(config('waygo.wallet_topups') as $amount)
          <button name="amount" value="{{ $amount }}" class="wg-btn-ghost">+ {{ $amount }} ج.م</button>
        @endforeach
      </form>
    </div>
  </div>
  <div class="col-md-7">
    <div class="wg-card p-4 h-100"><div class="small wg-muted">إجمالي ما دفعته في الرحلات المكتملة</div><div class="h2 mb-0">{{ number_format($gross, 2) }} ج.م</div></div>
  </div>
</div>
@else
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="wg-card p-3"><div class="small wg-muted">تقييمك</div><div class="h4"><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ $rating_avg ? number_format($rating_avg, 1) : '—' }} <small class="wg-muted">({{ $rating_count }})</small></div></div></div>
  <div class="col-md-3"><div class="wg-card p-3"><div class="small wg-muted">أجرة رحلاتك</div><div class="h4">{{ number_format($gross,2) }}</div></div></div>
  <div class="col-md-3"><div class="wg-card p-3"><div class="small wg-muted">خصم المنصة على رحلاتك</div><div class="h4">{{ number_format($commission,2) }}</div></div></div>
  <div class="col-md-3"><div class="wg-card p-3"><div class="small wg-muted">صافي ربحك</div><div class="h4 text-success">{{ number_format($net,2) }}</div></div></div>
</div>
@endif

<div class="wg-card p-4">
  <h2 class="h6 mb-3">سجل الرحلات</h2>
  <div class="table-responsive"><div class="table-scroll"><table class="table align-middle"><thead><tr><th>الرحلة</th><th>النوع</th><th>الحالة</th><th>المبلغ</th><th>الدفع</th><th>التقييم</th><th>التاريخ</th><th></th></tr></thead><tbody>
  @forelse($history as $trip)
    <tr>
      <td>#WG-{{ $trip->id }}</td>
      <td>{{ $types[$trip->ride_type]['label'] ?? 'اقتصادي' }}</td>
      <td>{{ $trip->status === 'completed' ? 'مكتملة' : 'ملغاة' }}</td>
      <td>{{ number_format($trip->status === 'completed' ? $trip->fare_egp : $trip->cancel_fee_egp, 2) }}</td>
      <td>{{ $trip->payment_method === 'wallet' ? 'محفظة' : 'كاش' }}</td>
      <td>@if($trip->driver_rating)<i class="fa-solid fa-star" style="color:#e0a526"></i> {{ $trip->driver_rating }}@else — @endif</td>
      <td>{{ \App\Support\Dates::dateTime($trip->completed_at ?? $trip->cancelled_at) }}</td>
      <td><a href="{{ route('rides.receipt', $trip) }}" target="_blank" class="small">الإيصال</a></td>
    </tr>
  @empty
    <tr><td colspan="8"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-seedling"></i></div><b>{{ $mode === 'driver' ? 'لسه مفيش رحلات مكتملة' : 'لسه مفيش رحلات' }}</b>{{ $mode === 'driver' ? 'أول رحلة تخلص هتلاقي صافي ربحها هنا، ومحسوب بعد عمولة المنصة.' : 'أول رحلة تخلص هتلاقي إيصالها وسجلها هنا. الدفع كاش متاح دايماً.' }}</div></td></tr>
  @endforelse
  </tbody></table></div></div>
  @if($mode === 'driver')<p class="small wg-muted mb-0">هذه أرقام رحلاتك فقط، وليست تقارير المنصة.</p>@endif
</div>
@endsection
