@extends('layouts.app')
@section('title', 'WAYGO | ' . __('الدخول بالموبايل'))
@section('lazy-map')@endsection
@section('content')
@component('auth._shell', ['icon' => 'fa-mobile-screen', 'title' => e(__('الدخول بالموبايل')), 'sub' => __('هنبعتلك كود من 6 أرقام على رقمك.')])
  @include('auth._tabs', ['active' => 'phone'])
  <form method="POST" action="{{ route('login.phone.send') }}" class="d-grid gap-3">@csrf
    <div>
      <label class="ds-flabel" for="phone">{{ __('رقم الموبايل') }}</label>
      <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" dir="ltr" class="form-control" value="{{ old('phone') }}" placeholder="01xxxxxxxxx" required autofocus>
      @error('phone')<div class="ds-ferr">{{ $message }}</div>@enderror
    </div>
    <p class="ds-authnote">{{ __('هنبعتلك كود من 6 أرقام على رقمك.') }}</p>
    <button class="ds-cta ds-authcta" type="submit">{{ __('ابعتلي الكود') }}</button>
  </form>
  <a class="ds-cta-ghost" href="{{ route('register') }}">{{ __('إنشاء حساب جديد') }}</a>
  <a class="ds-cta-ghost" href="{{ url('/') }}">{{ __('متابعة كضيف') }}</a>
@endcomponent
@endsection
@section('scripts')
<script>
// A slow round trip on a weak connection must not let the same press land twice.
// The button locks on the first submit and the label says the request is in flight.
(function () {
    var form = document.querySelector('form[action="' + @json(route('login.phone.send')) + '"]');
    if (!form) return;
    var button = form.querySelector('button[type="submit"]');
    form.addEventListener('submit', function () {
        if (!form.checkValidity()) return;
        button.disabled = true;
        button.textContent = 'بندخل...';
    });
    window.addEventListener('pageshow', function () {
        button.disabled = false;
        button.textContent = @json(__('ابعتلي الكود'));
    });
})();
</script>
@endsection
