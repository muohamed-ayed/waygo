@extends('layouts.app')
@section('title', 'WAYGO | ' . __('الدخول بالإيميل'))
@section('lazy-map')@endsection
@section('content')
@include('auth._glass')
<div class="wg-gl">
  <div class="wg-gl-card">
    @include('auth._tabs', ['active' => 'email'])
    <form method="POST" action="{{ route('login') }}" class="d-grid gap-3">@csrf
      <div>
        <label class="form-label small fw-bold" for="loginEmail">{{ __('البريد الإلكتروني') }}</label>
        <input id="loginEmail" type="email" name="login" class="wg-gl-field" value="{{ old('login') }}" required autofocus autocomplete="email" dir="ltr" placeholder="name@example.com">
        @error('login')<div class="wg-gl-err">{{ $message }}</div>@enderror
      </div>
      <div>
        <label class="form-label small fw-bold" for="loginPassword">{{ __('كلمة المرور') }}</label>
        <div class="d-flex gap-2">
          <input type="password" name="password" id="loginPassword" class="wg-gl-field" required autocomplete="current-password" placeholder="********">
          <button type="button" class="wg-gl-link border-0" style="width:56px;flex:none" onclick="togglePassword('loginPassword', 'toggleIcon1')" aria-label="{{ __('إظهار كلمة المرور') }}"><i class="fa-solid fa-eye" id="toggleIcon1"></i></button>
        </div>
      </div>
      <div class="d-flex justify-content-between align-items-center">
        <div class="form-check mb-0">
          <input type="checkbox" name="remember" class="form-check-input" id="remember">
          <label class="form-check-label small" for="remember">{{ __('تذكرني') }}</label>
        </div>
        <a class="small" href="{{ route('password.request') }}">{{ __('نسيت كلمة المرور؟') }}</a>
      </div>
      <button type="submit" class="wg-gl-btn">{{ __('تسجيل الدخول') }}</button>
      <a class="wg-gl-link" href="{{ route('register') }}">{{ __('إنشاء حساب جديد') }}</a>
      <a class="wg-gl-link" href="{{ url('/') }}">{{ __('متابعة كضيف') }}</a>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
    function togglePassword(fieldId, iconId) {
        const passwordField = document.getElementById(fieldId);
        const toggleIcon = document.getElementById(iconId);
        if (passwordField.type === 'password') {
            passwordField.type = 'text';
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
        } else {
            passwordField.type = 'password';
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
        }
    }

    // A slow round trip on a weak connection must not let the same press land twice.
    // The button locks on the first submit and the label says the request is in flight.
    (function () {
        var form = document.querySelector('form[action="' + @json(route('login')) + '"]');
        if (!form) return;
        var button = form.querySelector('button[type="submit"]');
        form.addEventListener('submit', function () {
            if (!form.checkValidity()) return;
            button.disabled = true;
            button.textContent = 'بندخل...';
        });
        window.addEventListener('pageshow', function () {
            button.disabled = false;
            button.textContent = @json(__('تسجيل الدخول'));
        });
    })();
</script>
@endsection