@extends('layouts.app')
@section('title', 'Way Go | ' . __('التقارير'))
@section('content')
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('التقارير') }}</h1><p class="wg-sub mb-0">{{ \App\Support\Digits::ar($from->format('d/m/Y')) }} → {{ \App\Support\Digits::ar($to->format('d/m/Y')) }}</p></div>
  <form method="GET" class="wg-report-filter">
    <div class="wg-report-filter-row">
      <input type="text" name="from" inputmode="numeric" placeholder="{{ __('يوم/شهر/سنة') }}" class="form-control" value="{{ \App\Support\Digits::ar($from->format('d/m/Y')) }}">
      <span class="wg-muted">→</span>
      <input type="text" name="to" inputmode="numeric" placeholder="{{ __('يوم/شهر/سنة') }}" class="form-control" value="{{ \App\Support\Digits::ar($to->format('d/m/Y')) }}">
      <button class="wg-btn-soft">{{ __('عرض') }}</button>
    </div>
    <div class="wg-report-filter-row">
      <button class="wg-btn-primary" name="format" value="xlsx"><i class="fa-solid fa-file-excel"></i> {{ __('تصدير Excel') }}</button>
      <button class="wg-btn-soft" name="format" value="csv"><i class="fa-solid fa-file-csv"></i> {{ __('تصدير CSV') }}</button>
    </div>
  </form></div>
<div class="row g-3 mb-4">
  @foreach([['كل الرحلات', \App\Support\Digits::ar((string) $total)], ['مكتملة', \App\Support\Digits::ar((string) $completed)], ['ملغية', \App\Support\Digits::ar((string) $cancelled)], ['الإيراد (ج.م)', \App\Support\Digits::ar(number_format($revenue, 2))], ['إكراميات (ج.م)', \App\Support\Digits::ar(number_format($tips, 2))]] as [$l, $v])
  <div class="col-6 col-lg"><div class="wg-card wg-kpi p-3"><div class="small wg-muted">{{ __($l) }}</div><div class="h3 mb-0 fw-bold">{{ $v }}</div></div></div>
  @endforeach
</div>
<div class="row g-4">
  <div class="col-lg-4"><section class="wg-card p-4"><h2 class="wg-title h5 mb-3">{{ __('حسب نوع الرحلة') }}</h2>@forelse($byType as $k => $r)<div class="d-flex justify-content-between small mb-2"><span>{{ __(config('waygo.ride_types')[$k]['label'] ?? $k) }}</span><b>{{ \App\Support\Digits::ar((string) $r['n']) }} · {{ \App\Support\Digits::ar(number_format($r['sum'], 0)) }} {{ __('ج.م') }}</b></div>@empty<div class="wg-muted small">—</div>@endforelse</section></div>
  <div class="col-lg-4"><section class="wg-card p-4"><h2 class="wg-title h5 mb-3">{{ __('أسباب الإلغاء') }}</h2>@forelse($reasons as $k => $n)<div class="d-flex justify-content-between small mb-2"><span>{{ __(\App\Models\Ride::CANCEL_REASONS[$k] ?? $k) }}</span><b>{{ \App\Support\Digits::ar((string) $n) }}</b></div>@empty<div class="wg-muted small">—</div>@endforelse</section></div>
  <div class="col-lg-4"><section class="wg-card p-4"><h2 class="wg-title h5 mb-3">{{ __('أكتر الكباتن رحلات') }}</h2>@forelse($top as $r)<div class="d-flex justify-content-between small mb-2"><span>{{ $r['name'] }}</span><b>{{ \App\Support\Digits::ar((string) $r['n']) }} · {{ \App\Support\Digits::ar(number_format($r['sum'], 0)) }}</b></div>@empty<div class="wg-muted small">—</div>@endforelse</section></div>
</div>
@endsection
