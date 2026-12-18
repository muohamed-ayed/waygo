{{-- One receipt. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('إيصال الرحلة'))
@section('content')
<div class="ds-screen">
@php
  $types = config('waygo.ride_types');
  $fare = (float) $ride->fare_egp;
  $done = $ride->status === 'completed';
@endphp
<div class="wg-card p-4 mx-auto wg-receipt" style="max-width:560px">
  <div class="d-flex justify-content-between align-items-start mb-3">
    <div><div class="wg-eyebrow">WAYGO</div><h1 class="h4 mb-0">إيصال الرحلة <bdi>#WG-{{ $ride->id }}</bdi></h1></div>
    <span class="wg-pill" data-s="{{ $done ? 'approved' : 'rejected' }}">{{ $done ? 'مكتملة' : 'ملغاة' }}</span>
  </div>
  <div class="table-scroll"><table class="table table-sm mb-3"><tbody>
    <tr><td class="wg-muted">{{ __('التاريخ') }}</td><td>{{ \App\Support\Dates::dateFull($ride->completed_at ?? $ride->cancelled_at ?? $ride->created_at) }}</td></tr>
    <tr><td class="wg-muted">{{ __('الوقت') }}</td><td>{{ \App\Support\Dates::time($ride->completed_at ?? $ride->cancelled_at ?? $ride->created_at) }}</td></tr>
    {{-- A place name that already carries the town must not print the town again under it. --}}
    @php($town = \App\Support\Cities::label($ride->city))
    @php($pickName = trim((string) $ride->pickup_point))
    @php($dropName = trim((string) $ride->dropoff_point))
    <tr><td class="wg-muted">{{ __('من') }}</td><td>{{ $pickName !== '' ? $pickName : $town }}@if($pickName !== '' && !\Illuminate\Support\Str::contains($pickName, $town))<small class="d-block wg-muted">{{ $town }}</small>@endif</td></tr>
    <tr><td class="wg-muted">{{ __('إلى') }}</td><td>{{ $dropName !== '' ? $dropName : $town }}@if($dropName === '' || $dropName === $town)<small class="d-block wg-muted">{{ __('نقطة داخل المدينة') }}</small>@elseif(!\Illuminate\Support\Str::contains($dropName, $town))<small class="d-block wg-muted">{{ $town }}</small>@endif</td></tr>
    <tr><td class="wg-muted">{{ __('المسافة') }}</td><td>{{ \App\Support\Digits::ar(number_format((float) $ride->distance_km, 1)) }} كم</td></tr>
    <tr><td class="wg-muted">{{ __('نوع الرحلة') }}</td><td>{{ $types[$ride->ride_type]['label'] ?? 'اقتصادي' }}</td></tr>
    <tr><td class="wg-muted">{{ __('الكابتن') }}</td><td>{{ $ride->driver?->name ?? '—' }}</td></tr>
    <tr><td class="wg-muted">{{ __('طريقة الدفع') }}</td><td>{{ $ride->paymentLabel() }}</td></tr>
  </tbody></table></div>
  @if($done)
    <div class="d-flex justify-content-between h5"><span>{{ __('الإجمالي') }}</span><b>{{ \App\Support\Digits::ar(number_format($fare, 2)) }} ج.م</b></div>
    @if($viewer->role !== 'passenger')
      <div class="d-flex justify-content-between small wg-muted"><span>{{ __('رسوم المنصة') }}</span><span>{{ \App\Support\Digits::ar(number_format((float) $ride->platform_fee_egp, 2)) }} ج.م</span></div>
      <div class="d-flex justify-content-between small wg-muted"><span>{{ __('صافي الكابتن') }}</span><span>{{ \App\Support\Digits::ar(number_format((float) $ride->driver_earnings_egp, 2)) }} ج.م</span></div>
    @endif
  @else
    {{-- A cancelled ride is a money story, not just a status: the fee, what came back and where. --}}
    <div class="d-flex justify-content-between h5"><span>{{ __('رسوم الإلغاء') }}</span><b>{{ \App\Support\Digits::ar(number_format((float) $ride->cancel_fee_egp, 2)) }} ج.م</b></div>
    <div class="d-grid gap-1 mt-2">
      @foreach($ride->cancellationLines() as $wgLine)
        <div class="small wg-muted"><i class="fa-solid fa-circle-info ms-1"></i> {{ $wgLine }}</div>
      @endforeach
      @if(($wgFacts = $ride->cancellationFacts()) && $wgFacts['refunded'] > 0)
        <div class="small wg-muted"><i class="fa-solid fa-rotate-left ms-1"></i> {{ __('المبلغ المدفوع') }} {{ \App\Support\Digits::ar(number_format((float) $wgFacts['paid_online'], 2)) }} ج.م — {{ __('رجع') }} {{ \App\Support\Digits::ar(number_format((float) $wgFacts['refunded'], 2)) }} ج.م.</div>
      @endif
    </div>
  @endif
  {{-- The receipt is opened from the ride list, so it goes back there instead of to the wallet. --}}
  <div class="d-flex gap-2 mt-4"><button class="wg-btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i>{{ __('طباعة') }}</button><a class="wg-btn-ghost" href="{{ route('rides.index') }}"><i class="fa-solid fa-arrow-right ms-1"></i>{{ __('رجوع لرحلاتك') }}</a></div>
</div>
</div>
@endsection
