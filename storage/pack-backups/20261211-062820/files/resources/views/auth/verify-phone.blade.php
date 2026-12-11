@extends('layouts.app')
@section('title', 'WAYGO | ' . __('تأكيد رقم الهاتف'))
@section('lazy-map')@endsection
@section('content')
@include('auth._glass')
<div class="wg-gl">
  <div class="wg-gl-card">
    <div class="head mb-3">
      <h1 class="wg-title h4 mb-1">{{ __('تأكيد رقم الهاتف') }}</h1>
      <p class="wg-gl-note mb-0">{{ __('بعتنا كود من ٦ أرقام على') }} <bdi dir="ltr">{{ $phone }}</bdi></p>
    </div>
    @if(session('success'))<div class="wg-gl-demo mb-3">{{ session('success') }}</div>@endif
    @if($demoCode)
      <div class="wg-gl-demo mb-3" id="demoOtp">{{ __('وضع تجريبي: مفيش رسالة SMS حقيقية. الكود هو') }}<b>{{ $demoCode }}</b></div>
    @endif
    <form method="POST" action="{{ route('phone.verify.submit') }}" id="otpForm" class="d-grid gap-3">@csrf
      <div class="wg-otp {{ $errors->has('code') ? 'shake' : '' }}" id="otpCells">
        @for($i = 0; $i < 6; $i++)
          <input type="text" inputmode="numeric" maxlength="1" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" aria-label="{{ __('الرقم') }} {{ \App\Support\Digits::ar($i + 1) }}">
        @endfor
      </div>
      <input type="hidden" name="code" id="otpValue">
      @error('code')<div class="wg-gl-err" id="otpErr">{{ $message }}</div>@enderror
      <button class="wg-gl-btn" type="submit" id="otpGo" disabled>{{ __('تأكيد') }}</button>
    </form>
    <form method="POST" action="{{ route('phone.verify.resend') }}" class="mt-3">@csrf
      <button class="wg-gl-link w-100 border-0" type="submit">{{ __('ابعت كود جديد') }}</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf
      <button class="wg-gl-link w-100 border-0" type="submit">{{ __('تسجيل الخروج') }}</button>
    </form>
  </div>
</div>
@endsection
@section('scripts')
<script>
(function () {
  var cells = Array.prototype.slice.call(document.querySelectorAll('#otpCells input'));
  var out = document.getElementById('otpValue'), go = document.getElementById('otpGo');
  function sync() {
    var v = cells.map(function (c) { return c.value; }).join('');
    out.value = v; go.disabled = v.length !== 6;
    var err = document.getElementById('otpErr'); if (err) err.hidden = true;
  }
  cells.forEach(function (c, i) {
    c.addEventListener('input', function () {
      c.value = c.value.replace(/\D/g, '').slice(-1);
      if (c.value) { c.classList.add('pop'); setTimeout(function () { c.classList.remove('pop'); }, 150); if (cells[i + 1]) cells[i + 1].focus(); }
      sync();
    });
    c.addEventListener('keydown', function (e) { if (e.key === 'Backspace' && !c.value && cells[i - 1]) { cells[i - 1].focus(); } });
    c.addEventListener('paste', function (e) {
      var t = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
      if (!t) return;
      e.preventDefault();
      t.split('').forEach(function (ch, k) { if (cells[k]) cells[k].value = ch; });
      (cells[Math.min(t.length, 5)] || cells[5]).focus(); sync();
    });
  });
  cells[0].focus();
})();
</script>
@endsection
