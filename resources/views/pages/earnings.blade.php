{{-- The captain's earnings summary and the wallet. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('الأرباح'))
@section('content')
@php $max = max(1, $days->max('total')); @endphp
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('ملخص أرباحك') }}</h1><p class="wg-sub mb-0">{{ __('الأرباح بعد العمولة، شاملة الإكراميات.') }}</p></div><a class="wg-btn-soft" href="{{ route('wallet') }}"><i class="fa-solid fa-wallet"></i> {{ __('المحفظة') }}</a></div>
{{-- "Earnings" and "earnings summary" were two menu items for one subject. The balance from
     the wallet sits here now, so one entry answers both questions and the wallet is one press
     away. --}}
<div class="wg-card p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div>
    <div class="small wg-muted">{{ __('رصيد المحفظة') }}</div>
    <div class="h4 mb-0 fw-bold">{{ \App\Support\Digits::ar(number_format($balance, 2)) }} <small class="wg-muted">{{ __('ج.م') }}</small></div>
  </div>
  <a class="wg-btn-soft" href="{{ route('wallet') }}">{{ __('فتح المحفظة') }}</a>
</div>
<div class="row g-3 mb-4">
  @foreach([['اليوم', $today, 'fa-sun'], ['آخر 7 أيام', $week, 'fa-calendar-week'], ['آخر 30 يوم', $month, 'fa-calendar'], ['الإجمالي', $all, 'fa-coins']] as [$l, $v, $i])
  <div class="col-6 col-lg-3"><div class="wg-card wg-kpi p-3"><i class="fa-solid {{ $i }}"></i><div class="small wg-muted">{{ __($l) }}</div><div class="h3 mb-0 fw-bold" data-count="{{ $v }}">{{ number_format($v, 2) }}</div><small>{{ __('ج.م') }}</small></div></div>
  @endforeach
</div>
<div class="row g-4">
  <div class="col-12"><section class="wg-card p-4">
    <h2 class="wg-title h5 mb-3">{{ __('آخر 7 أيام') }}</h2>
    <div class="wg-bars">@foreach($days as $d)<div class="wg-bar"><div class="fill" style="--h:{{ round($d['total'] / $max * 100) }}%"></div><b>{{ number_format($d['total'], 0) }}</b><small>{{ $d['label'] }}</small></div>@endforeach</div>
    <div class="d-flex flex-wrap gap-3 mt-3 small wg-muted"><span><i class="fa-solid fa-flag-checkered"></i> {{ number_format((float) $trips) }} {{ __('رحلة مكتملة') }}</span><span><i class="fa-solid fa-hand-holding-dollar"></i> {{ number_format($tips, 2) }} {{ __('ج.م إكراميات') }}</span><span><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ $rating ? \App\Support\Digits::ar($rating.' ('.$ratingCount.')') : __('لا يوجد تقييم بعد') }}</span></div>
  </section></div>
</div>
@endsection
