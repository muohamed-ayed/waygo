@extends('layouts.app')
@section('title', 'WAYGO | ' . __('إيصال الرحلة'))
@section('content')
@php
  $types = config('waygo.ride_types');
  $fare = (float) $ride->fare_egp;
  $done = $ride->status === 'completed';
@endphp
<div class="wg-card p-4 mx-auto" style="max-width:560px">
  <div class="d-flex justify-content-between align-items-start mb-3">
    <div><div class="wg-eyebrow">WAYGO</div><h1 class="h4 mb-0">إيصال الرحلة #WG-{{ $ride->id }}</h1></div>
    <span class="wg-pill" data-s="{{ $done ? 'approved' : 'rejected' }}">{{ $done ? 'مكتملة' : 'ملغاة' }}</span>
  </div>
  <div class="table-scroll"><table class="table table-sm mb-3"><tbody>
    <tr><td class="wg-muted">{{ __('التاريخ') }}</td><td>{{ \App\Support\Dates::date($ride->completed_at ?? $ride->cancelled_at ?? $ride->created_at) }}</td></tr>
    <tr><td class="wg-muted">{{ __('الوقت') }}</td><td>{{ \App\Support\Dates::time($ride->completed_at ?? $ride->cancelled_at ?? $ride->created_at) }}</td></tr>
    <tr><td class="wg-muted">{{ __('من') }}</td><td>{{ $ride->pickup_point }}</td></tr>
    <tr><td class="wg-muted">{{ __('إلى') }}</td><td>{{ $ride->dropoff_point }}</td></tr>
    <tr><td class="wg-muted">{{ __('المسافة') }}</td><td>{{ \App\Support\Digits::ar(number_format((float) $ride->distance_km, 1)) }} كم</td></tr>
    <tr><td class="wg-muted">{{ __('نوع الرحلة') }}</td><td>{{ $types[$ride->ride_type]['label'] ?? 'اقتصادي' }}</td></tr>
    <tr><td class="wg-muted">{{ __('الكابتن') }}</td><td>{{ $ride->driver?->name ?? '—' }}</td></tr>
    <tr><td class="wg-muted">{{ __('طريقة الدفع') }}</td><td>{{ $ride->payment_method === 'wallet' ? 'المحفظة' : 'كاش' }}</td></tr>
  </tbody></table></div>
  @if($done)
    <div class="d-flex justify-content-between h5"><span>{{ __('الإجمالي') }}</span><b>{{ \App\Support\Digits::ar(number_format($fare, 2)) }} ج.م</b></div>
    @if($viewer->role !== 'passenger')
      <div class="d-flex justify-content-between small wg-muted"><span>{{ __('رسوم المنصة') }}</span><span>{{ \App\Support\Digits::ar(number_format((float) $ride->platform_fee_egp, 2)) }} ج.م</span></div>
      <div class="d-flex justify-content-between small wg-muted"><span>{{ __('صافي الكابتن') }}</span><span>{{ \App\Support\Digits::ar(number_format((float) $ride->driver_earnings_egp, 2)) }} ج.م</span></div>
    @endif
  @else
    <div class="d-flex justify-content-between h5"><span>{{ __('رسوم الإلغاء') }}</span><b>{{ \App\Support\Digits::ar(number_format((float) $ride->cancel_fee_egp, 2)) }} ج.م</b></div>
  @endif
  <div class="d-flex gap-2 mt-4"><button class="wg-btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i>{{ __('طباعة') }}</button><a class="wg-btn-ghost" href="{{ route('wallet') }}">{{ __('رجوع') }}</a></div>
</div>
@endsection
