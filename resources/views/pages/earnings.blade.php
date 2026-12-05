@extends('layouts.app')
@section('title', 'Way Go | ' . __('الأرباح'))
@section('content')
@php $max = max(1, $days->max('total')); @endphp
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('ملخص أرباحك') }}</h1><p class="wg-sub mb-0">{{ __('الأرباح بعد العمولة، شاملة الإكراميات.') }}</p></div><a class="wg-btn-soft" href="{{ route('wallet') }}"><i class="fa-solid fa-wallet"></i> {{ __('المحفظة') }}</a></div>
<div class="row g-3 mb-4">
  @foreach([['اليوم', $today, 'fa-sun'], ['آخر 7 أيام', $week, 'fa-calendar-week'], ['آخر 30 يوم', $month, 'fa-calendar'], ['الإجمالي', $all, 'fa-coins']] as [$l, $v, $i])
  <div class="col-6 col-lg-3"><div class="wg-card wg-kpi p-3"><i class="fa-solid {{ $i }}"></i><div class="small wg-muted">{{ __($l) }}</div><div class="h3 mb-0 fw-bold" data-count="{{ $v }}">{{ number_format($v, 2) }}</div><small>{{ __('ج.م') }}</small></div></div>
  @endforeach
</div>
<div class="row g-4">
  <div class="col-lg-7"><section class="wg-card p-4">
    <h2 class="wg-title h5 mb-3">{{ __('آخر 7 أيام') }}</h2>
    <div class="wg-bars">@foreach($days as $d)<div class="wg-bar"><div class="fill" style="--h:{{ round($d['total'] / $max * 100) }}%"></div><b>{{ number_format($d['total'], 0) }}</b><small>{{ $d['label'] }}</small></div>@endforeach</div>
    <div class="d-flex flex-wrap gap-3 mt-3 small wg-muted"><span><i class="fa-solid fa-flag-checkered"></i> {{ $trips }} {{ __('رحلة مكتملة') }}</span><span><i class="fa-solid fa-hand-holding-dollar"></i> {{ number_format($tips, 2) }} {{ __('ج.م إكراميات') }}</span><span><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ $rating ? $rating.' ('.$ratingCount.')' : __('لا يوجد تقييم بعد') }}</span></div>
  </section></div>
  <div class="col-lg-5"><section class="wg-card p-4">
    <h2 class="wg-title h5 mb-1">{{ __('مناطق الطلب العالي') }}</h2><p class="small wg-muted">{{ __('أكتر أماكن الطلب في آخر 3 ساعات.') }}</p>
    @forelse($zones as $z)
      <a class="wg-inset d-flex justify-content-between align-items-center p-3 mb-2 text-decoration-none" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $z['lat'] }},{{ $z['lng'] }}"><span><i class="fa-solid fa-fire" style="color:#e0a526"></i> <b>{{ \Illuminate\Support\Str::limit($z['name'], 30) }}</b></span><span class="wg-pill" data-s="searching">{{ $z['count'] }} {{ __('طلب') }}</span></a>
    @empty
      <div class="wg-empty"><div class="ico"><i class="fa-solid fa-fire"></i></div><b>{{ __('مفيش ضغط حالياً') }}</b>{{ __('هتظهر هنا المناطق لما الطلبات تزيد.') }}</div>
    @endforelse
  </section></div>
</div>
@endsection
