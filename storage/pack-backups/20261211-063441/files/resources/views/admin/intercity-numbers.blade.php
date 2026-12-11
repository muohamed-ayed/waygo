@extends('layouts.app')
@section('title', 'WAYGO | ' . __('أرقام المواصلات'))
@section('content')
@php $ic = $ic ?? []; @endphp
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('المواصلات بين المراكز والقرى') }}</bdi></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="wg-title h3 mb-1">{{ __('أرقام المواصلات') }}</h1>
    <p class="wg-muted mb-0">{{ __('آخر ٣٠ يوم على خطوط المراكز والقرى: المقاعد المتباعة، الإشغال، المحصّل، والمسترد.') }}</p>
  </div>
  <a class="wg-btn-ghost" href="{{ route('admin.dashboard') }}">{{ __('رجوع للمركز') }}</a>
</div>

<div class="row g-2 mb-3">
  <div class="col-6 col-md-3"><div class="wg-kpi" data-tone="info"><div class="top"><span class="label">{{ __('حجوزات النهاردة') }}</span><span class="chip"><i class="fa-solid fa-inbox"></i></span></div><div class="value">{{ \App\Support\Digits::ar((string) ($ic['today_bookings'] ?? 0)) }}</div><div class="hint">{{ __('منها') }} {{ \App\Support\Digits::ar((string) ($ic['today_sold'] ?? 0)) }} {{ __('مقعد مؤكد') }}</div></div></div>
  <div class="col-6 col-md-3"><div class="wg-kpi" data-tone="success"><div class="top"><span class="label">{{ __('محصّل آخر ٣٠ يوم') }}</span><span class="chip"><i class="fa-solid fa-coins"></i></span></div><div class="value">{{ \App\Support\Digits::ar(number_format((float) ($ic['paid'] ?? 0), 2)) }}<small>{{ __('ج.م') }}</small></div><div class="hint">{{ __('عربون ومقدمات الحجز') }}</div></div></div>
  <div class="col-6 col-md-3"><div class="wg-kpi" data-tone="warning"><div class="top"><span class="label">{{ __('اترد للركاب') }}</span><span class="chip"><i class="fa-solid fa-rotate-left"></i></span></div><div class="value">{{ \App\Support\Digits::ar(number_format((float) ($ic['refunded'] ?? 0), 2)) }}<small>{{ __('ج.م') }}</small></div><div class="hint">{{ __('إلغاء من الكابتن أو المنصة') }}</div></div></div>
  <div class="col-6 col-md-3"><div class="wg-kpi" data-tone="accent"><div class="top"><span class="label">{{ __('محصّل النهاردة') }}</span><span class="chip"><i class="fa-solid fa-wallet"></i></span></div><div class="value">{{ \App\Support\Digits::ar(number_format((float) ($ic['today_paid'] ?? 0), 2)) }}<small>{{ __('ج.م') }}</small></div><div class="hint">{{ __('من حجوزات النهاردة') }}</div></div></div>
</div>

<div class="wg-card p-3 p-md-4 mb-3">
  <div class="wg-section-head mb-2"><h2 class="wg-title h6">{{ __('بالمدينة') }}</h2><span class="wg-sub">{{ __('الإشغال محسوب على الرحلات اللي اتحركت') }}</span></div>
  <div class="row g-2">
    @forelse(($ic['cities'] ?? []) as $row)
      <div class="col-12 col-md-6">
        <div class="wg-city">
          <div class="d-flex align-items-center justify-content-between gap-2">
            <b>{{ \App\Support\Cities::label($row['city']) ?: $row['city'] }}</b>
            <span class="wg-sub">{{ __('إشغال') }} {{ \App\Support\Digits::ar((string) $row['occupancy']) }}%</span>
          </div>
          <div class="progress my-2" style="height:6px"><div class="progress-bar bg-success" style="width:{{ min(100, $row['occupancy']) }}%"></div></div>
          <div class="wg-stat-grid">
            <div><span>{{ __('حجوزات') }}</span><b>{{ \App\Support\Digits::ar((string) $row['bookings']) }}</b></div>
            <div><span>{{ __('مقاعد') }}</span><b>{{ \App\Support\Digits::ar((string) $row['sold']) }}</b></div>
            <div><span>{{ __('إلغاء') }}</span><b>{{ \App\Support\Digits::ar((string) $row['cancel_rate']) }}%</b></div>
            <div><span>{{ __('محصّل') }}</span><b>{{ \App\Support\Digits::ar(number_format((float) $row['paid'], 2)) }}</b></div>
            <div><span>{{ __('اترد') }}</span><b>{{ \App\Support\Digits::ar(number_format((float) $row['refunded'], 2)) }}</b></div>
            <div><span>{{ __('قيمة التذاكر') }}</span><b>{{ \App\Support\Digits::ar(number_format((float) ($row['value'] ?? 0), 2)) }}</b></div>
          </div>
        </div>
      </div>
    @empty
      <div class="col-12"><div class="wg-muted small">{{ __('مفيش حجوزات بين المراكز في آخر ٣٠ يوم.') }}</div></div>
    @endforelse
  </div>
</div>

<div class="wg-card p-3 p-md-4">
  <div class="wg-section-head mb-2"><h2 class="wg-title h6">{{ __('كل الخطوط') }}</h2><span class="wg-sub">{{ __('مرتبة بعدد المقاعد المتباعة') }}</span></div>
  <div class="wg-list">
    @forelse(($ic['lines'] ?? []) as $line)
      <div class="d-flex align-items-center justify-content-between gap-2 py-2 border-bottom" style="border-color:rgba(255,255,255,.06)!important">
        <div class="flex-grow-1" style="min-width:0">
          <div class="small fw-bold text-truncate">{{ $line['from_ar'] }} <span class="wg-muted">←</span> {{ $line['to_ar'] }}</div>
          <div class="small wg-muted d-flex align-items-center gap-2 mt-1 flex-wrap">
            <span>{{ \App\Support\Digits::ar((string) $line['sold']) }} {{ __('مقعد') }}</span>
            <span>· {{ \App\Support\Digits::ar((string) $line['bookings']) }} {{ __('حجز') }}</span>
            <span class="progress" style="height:6px;width:80px"><span class="progress-bar" style="display:block;width:{{ min(100, $line['occupancy']) }}%"></span></span>
            <span>{{ \App\Support\Digits::ar((string) $line['occupancy']) }}%</span>
          </div>
        </div>
        <div class="text-end small fw-bold text-nowrap">{{ \App\Support\Digits::ar(number_format((float) $line['paid'], 2)) }}<span class="wg-muted"> {{ __('ج.م') }}</span></div>
      </div>
    @empty
      <div class="wg-muted small py-2">{{ __('مفيش خطوط عليها حجوزات في آخر ٣٠ يوم.') }}</div>
    @endforelse
  </div>
</div>
<div style="height:96px"></div>
@endsection
