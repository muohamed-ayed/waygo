{{-- The wallet: the balance and the top-up. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('المحفظة'))
@section('content')
@php $types = config('waygo.ride_types'); @endphp
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ $mode === 'driver' ? 'أرباحي' : 'محفظتي' }}</bdi></div>
<h1 class="wg-title h3 mb-3">{{ $mode === 'driver' ? 'أرباحك وتقييمك' : 'محفظتك ومدفوعاتك' }}</h1>

@if($mode === 'passenger')
<div class="row g-3 mb-3">
  <div class="col-md-5">
    <div class="wg-card p-4 h-100">
      <div class="small wg-muted">{{ __('رصيد المحفظة') }}</div>
      <div class="h2 mb-2">{{ \App\Support\Digits::ar(number_format($balance, 2)) }} ج.م</div>
      <p class="small wg-muted">{{ __('الكاش متاح دايمًا. تقدر تشحن محفظتك وتدفع منها وقت طلب الرحلة.') }}</p>
      <form method="POST" action="{{ route('wallet.topup') }}" class="d-flex gap-2 flex-wrap">@csrf
        @foreach(config('waygo.wallet_topups') as $amount)
          <button name="amount" value="{{ $amount }}" class="wg-btn-ghost">+ {{ \App\Support\Digits::ar((string) $amount) }} ج.م</button>
        @endforeach
      </form>
      <p class="small wg-muted mt-2 mb-0">{{ __('الشحن هنا تجريبي: مفيش بوابة دفع متوصلة، والرصيد بيزيد على طول.') }}</p>
    </div>
  </div>
  <div class="col-md-7">
    <div class="wg-card p-4 h-100"><div class="small wg-muted">{{ __('إجمالي ما دفعته في الرحلات المكتملة') }}</div><div class="h2 mb-0">{{ \App\Support\Digits::ar(number_format($gross, 2)) }} ج.م</div></div>
  </div>
</div>
@else
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="wg-card p-3"><div class="small wg-muted">{{ __('تقييمك') }}</div><div class="h4"><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ $rating_avg ? \App\Support\Digits::ar(number_format($rating_avg, 1)) : '—' }} <small class="wg-muted">({{ \App\Support\Digits::ar((string) $rating_count) }})</small></div></div></div>
  <div class="col-md-3"><div class="wg-card p-3"><div class="small wg-muted">{{ __('أجرة رحلاتك') }}</div><div class="h4">{{ \App\Support\Digits::ar(number_format($gross,2)) }}</div></div></div>
  <div class="col-md-3"><div class="wg-card p-3"><div class="small wg-muted">{{ __('خصم المنصة على رحلاتك') }}</div><div class="h4">{{ \App\Support\Digits::ar(number_format($commission,2)) }}</div></div></div>
  <div class="col-md-3"><div class="wg-card p-3"><div class="small wg-muted">{{ __('صافي ربحك') }}</div><div class="h4 text-success">{{ \App\Support\Digits::ar(number_format($net,2)) }}</div></div></div>
</div>
@endif

<div class="wg-card p-4">
  <h2 class="h6 mb-3">{{ __('سجل الرحلات') }}</h2>
  <div class="table-responsive"><div class="table-scroll"><table class="table align-middle wg-stack-table"><thead><tr><th>{{ __('الرحلة') }}</th><th>{{ __('النوع') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('المبلغ') }}</th><th>{{ __('الدفع') }}</th><th>{{ __('التقييم') }}</th><th>{{ __('التاريخ') }}</th><th></th></tr></thead><tbody>
  @forelse($history as $trip)
    <tr>
      <td data-label="{{ __('الرحلة') }}"><bdi>#WG-{{ $trip->id }}</bdi></td>
      <td data-label="{{ __('النوع') }}">{{ $types[$trip->ride_type]['label'] ?? 'اقتصادي' }}</td>
      <td data-label="{{ __('الحالة') }}">{{ $trip->status === 'completed' ? 'مكتملة' : 'ملغاة' }}</td>
      <td data-label="{{ __('المبلغ') }}">{{ \App\Support\Digits::ar(number_format($trip->status === 'completed' ? $trip->fare_egp : $trip->cancel_fee_egp, 2)) }}</td>
      <td data-label="{{ __('الدفع') }}">{{ $trip->payment_method === 'wallet' ? 'محفظة' : 'كاش' }}</td>
      <td data-label="{{ __('التقييم') }}">@if($trip->driver_rating)<i class="fa-solid fa-star" style="color:#e0a526"></i> {{ \App\Support\Digits::ar((string) $trip->driver_rating) }}@else — @endif</td>
      <td data-label="{{ __('التاريخ') }}">{{ \App\Support\Dates::dateTime($trip->completed_at ?? $trip->cancelled_at) }}</td>
      <td data-label="" class="wg-stack-wide"><a href="{{ route('rides.receipt', $trip) }}" target="_blank" class="small">{{ __('الإيصال') }}</a></td>
    </tr>
  @empty
    <tr><td colspan="8"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-seedling"></i></div><b>{{ $mode === 'driver' ? 'لسه مفيش رحلات مكتملة' : 'لسه مفيش رحلات' }}</b>{{ $mode === 'driver' ? 'أول رحلة تخلص هتلاقي صافي ربحها هنا، ومحسوب بعد عمولة المنصة.' : 'أول رحلة تخلص هتلاقي إيصالها وسجلها هنا. الدفع كاش متاح دايماً.' }}</div></td></tr>
  @endforelse
  </tbody></table></div></div>
  @if($mode === 'driver')<p class="small wg-muted mb-0">{{ __('الأرقام دي لرحلاتك انت بس، مش تقارير المنصة.') }}</p>@endif
  @if($mode === 'passenger')<p class="small wg-muted mb-0">{{ __('السجل هنا بيعرض آخر ٧ أيام. الأقدم من كده بيتشال من القائمة تلقائيًا، وسجل رحلاتك الكامل في صفحة رحلاتك.') }}</p>@endif
</div>
@endsection
