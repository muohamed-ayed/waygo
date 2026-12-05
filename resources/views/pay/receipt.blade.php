@extends('layouts.app')
@section('title', 'WAYGO | ' . __('إيصال الدفع'))
@section('content')
@php
  $en = app()->getLocale() === 'en';
  $m = $methods[$tx->method];
  $states = ['paid' => __('تم الدفع'), 'failed' => __('فشل الدفع'), 'refunded' => __('تم الاسترداد')];
  $reasons = ['otp_attempts' => __('تجاوزت عدد محاولات الرمز'), 'declined_by_payer' => __('رُفض الطلب من جهتك'), 'cancelled_by_payer' => __('أُلغيت العملية'), 'card_declined' => __('رفضت جهة البطاقة العملية')];
@endphp
<div class="mx-auto" style="max-width:460px;margin:18px auto">
  <div class="wg-card p-4" id="payReceipt">
    <div class="d-flex justify-content-between align-items-center">
      <h1 class="h5 mb-0"><i class="fa-solid {{ $tx->status === 'failed' ? 'fa-circle-xmark' : 'fa-circle-check' }}" style="color:{{ $tx->status === 'failed' ? '#e5484d' : '#2fbfa0' }}"></i> {{ $states[$tx->status] ?? $tx->status }}</h1>
      @if(config('payments.show_demo_marker'))<span class="pay-demo" style="font-size:11px;border:1px dashed #c9a227;color:#c9a227;border-radius:999px;padding:3px 10px">{{ __('دفع تجريبي') }}</span>@endif
    </div>
    <dl class="row small mt-3 mb-0">
      <dt class="col-5 wg-muted">{{ __('المرجع') }}</dt><dd class="col-7" dir="ltr">{{ $tx->reference }}</dd>
      <dt class="col-5 wg-muted">{{ __('المبلغ') }}</dt><dd class="col-7">{{ number_format((float) $tx->amount_egp, 2) }} {{ __('ج.م') }}</dd>
      <dt class="col-5 wg-muted">{{ __('الوسيلة') }}</dt><dd class="col-7">{{ $en ? $m['en'] : $m['ar'] }} {{ $tx->payer_hint }}</dd>
      <dt class="col-5 wg-muted">{{ __('الغرض') }}</dt><dd class="col-7">{{ $tx->purpose === 'ride' ? __('أجرة الرحلة') . ' #WG-' . $tx->ride_id : __('شحن المحفظة') }}</dd>
      <dt class="col-5 wg-muted">{{ __('الوقت') }}</dt><dd class="col-7">{{ ($tx->paid_at ?? $tx->updated_at)->format('Y-m-d H:i') }}</dd>
      @if($tx->failure_reason)<dt class="col-5 wg-muted">{{ __('السبب') }}</dt><dd class="col-7">{{ $reasons[$tx->failure_reason] ?? $tx->failure_reason }}</dd>@endif
    </dl>
    <div class="d-flex gap-2 flex-wrap mt-3">
      @if($tx->status === 'failed')
        <a class="wg-btn-primary" href="{{ $tx->purpose === 'ride' ? route('rides.index') : route('wallet') }}">{{ __('حاول مرة أخرى') }}</a>
        @if($tx->purpose === 'ride')
          <form method="POST" action="{{ route('pay.cash', $tx->reference) }}">@csrf<button class="wg-btn-soft">{{ __('ادفع كاش بدلاً من ذلك') }}</button></form>
        @endif
      @else
        <a class="wg-btn-primary" href="{{ $tx->purpose === 'ride' ? route('rides.index') : route('wallet') }}">{{ $tx->purpose === 'ride' ? __('متابعة الرحلة') : __('المحفظة') }}</a>
      @endif
    </div>
  </div>
</div>
@endsection
