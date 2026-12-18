{{-- The admin's payments page. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('المدفوعات'))
@section('content')
@php
  $en = app()->getLocale() === 'en';
  $st = ['pending' => __('معلق'), 'awaiting_otp' => __('بانتظار الرمز'), 'awaiting_approval' => __('بانتظار الموافقة'), 'paid' => __('مدفوع'), 'failed' => __('فاشل'), 'refunded' => __('مسترد')];
@endphp
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('المدفوعات') }}</bdi></div>
<h1 class="h3 fw-bold mt-2">{{ __('المدفوعات') }}</h1>
<p class="small wg-muted">{{ __('بوابة الدفع تجريبية دلوقتي، ومفيش فلوس حقيقية بتتحصّل منها.') }}</p>
<div class="row g-2 mb-3">
  @foreach(['paid', 'failed', 'refunded'] as $s)
    <div class="col-4"><div class="wg-card p-3"><div class="small wg-muted">{{ $st[$s] }}</div><div class="h5 mb-0">{{ \App\Support\Digits::ar((string) (int) ($counts[$s]->c ?? 0)) }}</div><div class="small wg-muted">{{ \App\Support\Digits::ar(number_format((float) ($counts[$s]->s ?? 0), 2)) }} <bdi>{{ __('ج.م') }}</bdi></div></div></div>
  @endforeach
</div>
<form method="GET" class="wg-filter-row mb-3" id="payFilter">
  <select name="status" class="form-select"><option value="">{{ __('كل الحالات') }}</option>@foreach($st as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
  <select name="method" class="form-select"><option value="">{{ __('كل الوسائل') }}</option>@foreach($methods as $k => $m)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $en ? $m['en'] : $m['ar'] }}</option>@endforeach</select>
  <button class="wg-btn-soft">{{ __('تصفية') }}</button>
</form>
<div class="wg-card p-0 table-responsive">
  <table class="table mb-0 align-middle small wg-stack-table">
    <thead><tr><th>{{ __('المرجع') }}</th><th>{{ __('المستخدم') }}</th><th>{{ __('الغرض') }}</th><th>{{ __('الوسيلة') }}</th><th>{{ __('المبلغ') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الوقت') }}</th></tr></thead>
    <tbody>
    @forelse($rows as $r)
      <tr><td dir="ltr" data-label="{{ __('المرجع') }}">{{ $r->reference }}</td><td data-label="{{ __('المستخدم') }}">{{ $r->user?->name }}</td><td data-label="{{ __('الغرض') }}">{{ $r->purpose === 'ride' ? __('رحلة') . ' #' . $r->ride_id : ($r->purpose === 'package' ? __('باقة رحلات') : ($r->purpose === 'membership' ? __('كارت العضوية') : __('شحن المحفظة'))) }}</td><td data-label="{{ __('الوسيلة') }}">{{ $r->methodLabel($en ? 'en' : 'ar') }}</td><td data-label="{{ __('المبلغ') }}">{{ \App\Support\Digits::ar(number_format((float) $r->amount_egp, 2)) }}</td><td data-label="{{ __('الحالة') }}">{{ $st[$r->status] ?? $r->status }}</td><td data-label="{{ __('الوقت') }}">{{ $r->created_at->format('Y-m-d H:i') }}</td></tr>
    @empty
      <tr><td colspan="7" class="text-center py-4 wg-muted">{{ __('لا توجد معاملات بعد.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<p class="wg-scroll-note">{{ __('اسحب الجدول لباقي الأعمدة') }}</p>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
