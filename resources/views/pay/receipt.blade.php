@extends('layouts.app')
@section('title', 'WAYGO | ' . __('إيصال الدفع'))
@section('content')
@php
  $en = app()->getLocale() === 'en';
  $m = ['icon' => $tx->methodIcon(), 'ar' => $tx->methodLabel('ar'), 'en' => $tx->methodLabel('en')];
  $states = ['paid' => __('تم الدفع'), 'failed' => __('فشل الدفع'), 'refunded' => __('تم الاسترداد')];
  $reasons = ['otp_attempts' => __('تجاوزت عدد محاولات الرمز'), 'declined_by_payer' => __('رُفض الطلب من جهتك'), 'cancelled_by_payer' => __('أُلغيت العملية'), 'card_declined' => __('رفضت جهة البطاقة العملية')];
@endphp
<div class="mx-auto" style="max-width:460px;margin:18px auto">
  <div class="wg-card p-4" id="payReceipt">
    <div class="d-flex justify-content-between align-items-center">
      <h1 class="h5 mb-0"><i class="fa-solid {{ $tx->status === 'failed' ? 'fa-circle-xmark' : 'fa-circle-check' }}" style="color:{{ $tx->status === 'failed' ? '#e5484d' : '#2fbfa0' }}"></i> {{ $states[$tx->status] ?? $tx->status }}</h1>
      @if(config('payments.show_demo_marker'))<span class="pay-demo" style="font-size:11px;border:1px dashed #c9a227;color:#c9a227;border-radius:999px;padding:3px 10px">{{ __('الدفع الإلكتروني تجريبي') }}</span>@endif
    </div>
    <dl class="row small mt-3 mb-0">
      <dt class="col-5 wg-muted">{{ __('المرجع') }}</dt><dd class="col-7" dir="ltr">{{ $tx->reference }}</dd>
      <dt class="col-5 wg-muted">{{ __('المبلغ') }}</dt><dd class="col-7">{{ \App\Support\Digits::money((float) $tx->amount_egp, 2) }}</dd>
      <dt class="col-5 wg-muted">{{ __('الوسيلة') }}</dt><dd class="col-7">{{ $en ? $m['en'] : $m['ar'] }} {{ $tx->payer_hint }}</dd>
      <dt class="col-5 wg-muted">{{ __('الغرض') }}</dt><dd class="col-7">{{ $tx->purpose === 'ride' ? __('أجرة الرحلة') . ' #WG-' . $tx->ride_id : ($tx->purpose === 'package' ? __('باقة رحلات') : ($tx->purpose === 'membership' ? __('كارت العضوية') : __('شحن المحفظة'))) }}</dd>
      {{-- Date and time on their own rows: one line of both puts the meridiem «م» next to a
           number it does not belong to when the page reads right to left. --}}
      <dt class="col-5 wg-muted">{{ __('التاريخ') }}</dt><dd class="col-7">{{ \App\Support\Digits::ar(\App\Support\Dates::dateFull($tx->paid_at ?? $tx->updated_at)) }}</dd>
      <dt class="col-5 wg-muted">{{ __('الوقت') }}</dt><dd class="col-7">{{ \App\Support\Digits::ar(\App\Support\Dates::time($tx->paid_at ?? $tx->updated_at)) }}</dd>
      @if($tx->failure_reason)<dt class="col-5 wg-muted">{{ __('السبب') }}</dt><dd class="col-7">{{ $reasons[$tx->failure_reason] ?? $tx->failure_reason }}</dd>@endif
    </dl>
    <div class="d-flex gap-2 flex-wrap mt-3">
      @if($tx->status === 'failed')
        <a class="wg-btn-primary" href="{{ $tx->purpose === 'ride' ? route('rides.index') : (in_array($tx->purpose, ['package', 'membership'], true) ? route('membership.show') : route('wallet')) }}">{{ __('جرّب تاني') }}</a>
        @if($tx->purpose === 'ride')
          <form method="POST" action="{{ route('pay.cash', $tx->reference) }}">@csrf<button class="wg-btn-soft">{{ __('ادفع كاش بدل كده') }}</button></form>
        @endif
      @else
        <a class="wg-btn-primary" href="{{ $tx->purpose === 'ride' ? route('rides.index') : (in_array($tx->purpose, ['package', 'membership'], true) ? route('membership.show') : route('wallet')) }}">{{ $tx->purpose === 'ride' ? __('متابعة الرحلة') : (in_array($tx->purpose, ['package', 'membership'], true) ? __('العضوية') : __('المحفظة')) }}</a>
      @endif
    </div>
  </div>
</div>
@endsection
