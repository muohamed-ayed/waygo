@extends('layouts.app')
@section('title', 'WAYGO | ' . __('تأكيد رقم الهاتف'))
@section('content')
<div class="wg-card wg-auth">
    <div class="head"><h1 class="wg-title h4 mb-1">{{ __('تأكيد رقم الهاتف') }}</h1><p class="wg-sub mb-0">أدخل الكود المكوّن من 6 أرقام للرقم {{ $phone }}.</p></div>
    <div class="body d-grid gap-3">
        @if(session('success'))<div class="alert alert-success mb-0">{{ session('success') }}</div>@endif
        @if($demoCode)<div class="alert alert-warning mb-0" id="demoOtp">{{ __('وضع تجريبي: لا توجد رسالة SMS حقيقية. الكود هو') }}<b dir="ltr">{{ $demoCode }}</b></div>@endif
        <form method="POST" action="{{ route('phone.verify.submit') }}" class="d-grid gap-3">@csrf
            <input name="code" class="form-control text-center" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="------" required autofocus dir="ltr">
            @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
            <button class="wg-btn-primary w-100" type="submit">{{ __('تأكيد') }}</button>
        </form>
        <form method="POST" action="{{ route('phone.verify.resend') }}">@csrf<button class="wg-btn-ghost w-100" type="submit">{{ __('إرسال كود جديد') }}</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="wg-btn-ghost w-100" type="submit">{{ __('تسجيل الخروج') }}</button></form>
    </div>
</div>
@endsection
