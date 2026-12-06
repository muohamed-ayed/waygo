@extends('layouts.app')
@section('title', 'Way Go | ' . __('التقارير'))
@section('content')
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('التقارير') }}</h1><p class="wg-sub mb-0">{{ $from->format('Y-m-d') }} → {{ $to->format('Y-m-d') }}</p></div>
  <form class="d-flex flex-wrap gap-2 align-items-center" method="GET"><input type="date" name="from" class="form-control" value="{{ $from->format('Y-m-d') }}" style="width:auto"><input type="date" name="to" class="form-control" value="{{ $to->format('Y-m-d') }}" style="width:auto"><button class="wg-btn-soft">{{ __('عرض') }}</button><button class="wg-btn-primary" name="format" value="xlsx"><i class="fa-solid fa-file-excel"></i> {{ __('تصدير Excel') }}</button><button class="wg-btn-soft" name="format" value="csv"><i class="fa-solid fa-file-csv"></i> {{ __('تصدير CSV') }}</button></form></div>
<div class="row g-3 mb-4">
  @foreach([['كل الرحلات', $total], ['مكتملة', $completed], ['ملغية', $cancelled], ['الإيراد (ج.م)', \App\Support\Digits::ar(number_format($revenue, 2))], ['إكراميات (ج.م)', \App\Support\Digits::ar(number_format($tips, 2))]] as [$l, $v])
  <div class="col-6 col-lg"><div class="wg-card wg-kpi p-3"><div class="small wg-muted">{{ __($l) }}</div><div class="h3 mb-0 fw-bold">{{ $v }}</div></div></div>
  @endforeach
</div>
<div class="row g-4">
  <div class="col-lg-4"><section class="wg-card p-4"><h2 class="wg-title h5 mb-3">{{ __('حسب نوع الرحلة') }}</h2>@forelse($byType as $k => $r)<div class="d-flex justify-content-between small mb-2"><span>{{ __(config('waygo.ride_types')[$k]['label'] ?? $k) }}</span><b>{{ $r['n'] }} · {{ \App\Support\Digits::ar(number_format($r['sum'], 0)) }} {{ __('ج.م') }}</b></div>@empty<div class="wg-muted small">—</div>@endforelse</section></div>
  <div class="col-lg-4"><section class="wg-card p-4"><h2 class="wg-title h5 mb-3">{{ __('أسباب الإلغاء') }}</h2>@forelse($reasons as $k => $n)<div class="d-flex justify-content-between small mb-2"><span>{{ __(\App\Models\Ride::CANCEL_REASONS[$k] ?? $k) }}</span><b>{{ $n }}</b></div>@empty<div class="wg-muted small">—</div>@endforelse</section></div>
  <div class="col-lg-4"><section class="wg-card p-4"><h2 class="wg-title h5 mb-3">{{ __('أكتر الكباتن رحلات') }}</h2>@forelse($top as $r)<div class="d-flex justify-content-between small mb-2"><span>{{ $r['name'] }}</span><b>{{ $r['n'] }} · {{ \App\Support\Digits::ar(number_format($r['sum'], 0)) }}</b></div>@empty<div class="wg-muted small">—</div>@endforelse</section></div>
</div>
@endsection
