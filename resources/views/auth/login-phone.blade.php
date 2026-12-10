@extends('layouts.app')
@section('title', 'WAYGO | ' . __('الدخول بالموبايل'))
@section('lazy-map')@endsection
@section('content')
@include('auth._glass')
<div class="wg-gl">
  <div class="wg-gl-card">
    @include('auth._tabs', ['active' => 'phone'])
    <form method="POST" action="{{ route('login.phone.send') }}" class="d-grid gap-3">@csrf
      <div>
        <label class="form-label small fw-bold" for="phone">{{ __('رقم الموبايل') }}</label>
        <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" dir="ltr" class="wg-gl-field" value="{{ old('phone') }}" placeholder="01xxxxxxxxx" required autofocus>
        @error('phone')<div class="wg-gl-err">{{ $message }}</div>@enderror
      </div>
      <p class="wg-gl-note mb-0">{{ __('هنبعتلك كود من ٦ أرقام. في النسخة التجريبية الكود بيظهر على الشاشة نفسها.') }}</p>
      <button class="wg-gl-btn" type="submit">{{ __('ابعتلي الكود') }}</button>
      <a class="wg-gl-link" href="{{ route('register') }}">{{ __('إنشاء حساب جديد') }}</a>
      <a class="wg-gl-link" href="{{ url('/') }}">{{ __('متابعة كضيف') }}</a>
    </form>
  </div>
</div>
@endsection
