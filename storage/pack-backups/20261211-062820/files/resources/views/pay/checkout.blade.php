@extends('layouts.app')
@section('title', 'WAYGO | ' . __('إتمام الدفع'))
@section('content')
@php
  $en = app()->getLocale() === 'en';
  $m = $methods[$tx->method];
  $label = $en ? $m['en'] : $m['ar'];
@endphp
<style>
.pay-wrap{max-width:460px;margin:18px auto}
.pay-card{border:1px solid var(--wg-line);border-radius:20px;background:var(--wg-card);padding:22px}
.pay-amt{font-size:2rem;font-weight:800}
.pay-demo{display:inline-block;font-size:11px;letter-spacing:.06em;font-weight:800;border:1px dashed #c9a227;color:#c9a227;border-radius:999px;padding:3px 10px}
.pay-sheet{background:#111;color:#fff;border-radius:22px;padding:22px;text-align:center}
.pay-sheet .btn-apple{background:#fff;color:#000;border-radius:14px;font-weight:800;padding:12px 18px;border:0;width:100%}
.pay-ipa{border:1px solid var(--wg-line);border-radius:14px;padding:14px;margin:12px 0}
.pay-otp{letter-spacing:.35em;text-align:center;font-size:1.4rem}
</style>
<div class="pay-wrap">
  <div class="pay-card">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <b><i class="fa-solid {{ $m['icon'] }}"></i> {{ $label }}</b>
      @if(config('payments.show_demo_marker'))<span class="pay-demo">{{ __('دفع تجريبي') }}</span>@endif
    </div>
    <div class="small wg-muted">{{ $tx->purpose === 'ride' ? __('أجرة الرحلة') . ' #WG-' . $tx->ride_id : ($tx->purpose === 'package' ? __('باقة رحلات') : ($tx->purpose === 'membership' ? __('كارت العضوية') : __('شحن المحفظة'))) }} · {{ $tx->reference }}</div>
    <div class="pay-amt my-3">{{ \App\Support\Digits::money((float) $tx->amount_egp, 2) }}</div>
    @if ($errors->any())
      <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
    @endif
    @if ($tx->method === 'vodafone')
      @if ($tx->stage === 'start')
        <form method="POST" action="{{ route('pay.advance', $tx->reference) }}" id="payForm">@csrf
          <label class="form-label">{{ __('رقم محفظة فودافون كاش') }}</label>
          <input class="form-control" name="wallet_number" inputmode="numeric" maxlength="11" placeholder="010XXXXXXXX" value="{{ old('wallet_number') }}" autocomplete="off" dir="ltr">
          <button class="wg-btn-primary w-100 mt-3">{{ __('إرسال رمز التحقق') }}</button>
        </form>
      @else
        <form method="POST" action="{{ route('pay.advance', $tx->reference) }}" id="payForm">@csrf
          <p class="small">{{ __('أرسلنا رمز تحقق من ٦ أرقام إلى المحفظة') }} {{ $tx->payer_hint }}.</p>
          @if(config('payments.show_demo_marker'))<p class="small wg-muted">{{ __('رمز العرض التجريبي') }}: <b>{{ config('payments.demo_otp') }}</b></p>@endif
          <input class="form-control pay-otp" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" dir="ltr">
          <button class="wg-btn-primary w-100 mt-3">{{ __('تأكيد الدفع') }}</button>
        </form>
      @endif
    @elseif ($tx->method === 'instapay')
      @if ($tx->stage === 'start')
        <form method="POST" action="{{ route('pay.advance', $tx->reference) }}" id="payForm">@csrf
          <label class="form-label">{{ __('عنوان الدفع في إنستاباي أو رقم الهاتف') }}</label>
          <input class="form-control" name="ipa" placeholder="name@instapay" value="{{ old('ipa') }}" autocomplete="off" dir="ltr">
          <button class="wg-btn-primary w-100 mt-3">{{ __('طلب الموافقة') }}</button>
        </form>
      @else
        <div class="pay-ipa small">{{ __('طلب دفع بانتظار موافقتك في تطبيق إنستاباي') }} ({{ $tx->payer_hint }}).</div>
        <form method="POST" action="{{ route('pay.advance', $tx->reference) }}" class="d-flex gap-2" id="payForm">@csrf
          <button class="wg-btn-primary flex-fill" name="decision" value="approve">{{ __('موافقة') }}</button>
          <button class="wg-btn-soft flex-fill" name="decision" value="decline">{{ __('رفض') }}</button>
        </form>
      @endif
    @elseif ($tx->method === 'apple')
      <div class="pay-sheet">
        <div class="mb-2"><i class="fa-brands fa-apple"></i> Pay</div>
        <div class="small mb-3" style="opacity:.75">WAYGO · {{ \App\Support\Digits::money((float) $tx->amount_egp, 2) }}</div>
        <form method="POST" action="{{ route('pay.advance', $tx->reference) }}" id="payForm">@csrf
          <button class="btn-apple" name="decision" value="confirm"><i class="fa-brands fa-apple"></i> {{ __('ادفع') }}</button>
          <button class="wg-btn-soft w-100 mt-2" name="decision" value="cancel">{{ __('إلغاء') }}</button>
        </form>
      </div>
    @else
      <form method="POST" action="{{ route('pay.advance', $tx->reference) }}" id="payForm">@csrf
        <label class="form-label">{{ __('رقم البطاقة') }}</label>
        <input class="form-control" name="card_number" inputmode="numeric" placeholder="4242 4242 4242 4242" value="{{ old('card_number') }}" autocomplete="off" dir="ltr">
        <div class="row g-2 mt-1">
          <div class="col-6"><label class="form-label">{{ __('الانتهاء') }}</label><input class="form-control" name="expiry" placeholder="MM/YY" value="{{ old('expiry') }}" autocomplete="off" dir="ltr"></div>
          <div class="col-6"><label class="form-label">CVC</label><input class="form-control" name="cvc" inputmode="numeric" maxlength="4" autocomplete="off" dir="ltr"></div>
        </div>
        @if(config('payments.show_demo_marker'))<p class="small wg-muted mt-2">{{ __('بطاقة العرض: 4242 4242 4242 4242 تنجح، وبطاقة تنتهي بالأرقام 0002 تُرفض.') }}</p>@endif
        <button class="wg-btn-primary w-100 mt-3">{{ __('ادفع') }} {{ \App\Support\Digits::money((float) $tx->amount_egp, 2) }}</button>
      </form>
    @endif
  </div>
</div>
@endsection
