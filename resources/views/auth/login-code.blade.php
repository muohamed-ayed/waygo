@extends('layouts.app')
@section('title', 'WAYGO | ' . __('كود التأكيد'))
@section('lazy-map')@endsection
@section('content')
@include('auth._glass')
<div class="wg-gl">
  <div class="wg-gl-card">
    @include('auth._tabs', ['active' => 'phone'])
    @if($demoCode)
      <div class="wg-gl-demo mb-3" id="demoOtp">{{ __('كود تجريبي للنموذج الأولي. مفيش رسالة SMS حقيقية دلوقتي، والـ SMS الحقيقي هييجي بعدين.') }}<b>{{ $demoCode }}</b></div>
    @endif
    <p class="wg-gl-note">{{ __('اكتب الكود اللي اتبعت للرقم') }} <bdi dir="ltr">{{ $phone }}</bdi></p>
    <form method="POST" action="{{ route('login.phone.verify') }}" id="otpForm" class="d-grid gap-3">@csrf
      <div class="wg-otp {{ $errors->has('code') ? 'shake' : '' }}" id="otpCells">
        @for($i = 0; $i < 6; $i++)
          <input type="text" inputmode="numeric" maxlength="1" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" aria-label="{{ __('الرقم') }} {{ \App\Support\Digits::ar($i + 1) }}">
        @endfor
      </div>
      <input type="hidden" name="code" id="otpValue">
      @error('code')<div class="wg-gl-err" id="otpErr">{{ $message }}</div>@enderror
      <button class="wg-gl-btn" type="submit" id="otpGo" disabled>{{ __('تأكيد') }}</button>
    </form>
    <form method="POST" action="{{ route('login.phone.resend') }}" class="mt-3">@csrf
      <button class="wg-gl-link w-100 border-0" type="submit" id="otpResend" disabled data-wait="{{ $seconds }}">{{ __('ابعت كود جديد') }}</button>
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
  var btn = document.getElementById('otpResend'), left = parseInt(btn.dataset.wait, 10) || 0, label = btn.textContent;
  function ar(n) { return String(n).replace(/[0-9]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'[d]; }); }
  function tick() {
    if (left > 0) { btn.disabled = true; btn.textContent = label + ' · ' + ar(left); left--; setTimeout(tick, 1000); }
    else { btn.disabled = false; btn.textContent = label; }
  }
  tick();
})();
</script>
@endsection
