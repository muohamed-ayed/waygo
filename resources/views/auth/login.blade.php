{{-- The email and password sign-in form. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('الدخول بالإيميل'))
@section('lazy-map')@endsection
@section('content')
@component('auth._shell', ['icon' => 'fa-envelope', 'title' => e(__('الدخول بالإيميل')), 'sub' => __('اكتب بريدك الإلكتروني وكلمة المرور.')])
  @include('auth._tabs', ['active' => 'email'])
  <form method="POST" action="{{ route('login') }}" class="d-grid gap-3">@csrf
    <div>
      <label class="ds-flabel" for="loginEmail">{{ __('البريد الإلكتروني') }}</label>
      <input id="loginEmail" type="email" name="login" class="form-control" value="{{ old('login') }}" required autofocus autocomplete="email" dir="ltr" placeholder="name@example.com">
      @error('login')<div class="ds-ferr">{{ $message }}</div>@enderror
    </div>
    <div>
      <label class="ds-flabel" for="loginPassword">{{ __('كلمة المرور') }}</label>
      <div class="d-flex gap-2">
        <input type="password" name="password" id="loginPassword" class="form-control" required autocomplete="current-password" placeholder="********">
        <button type="button" class="ds-eyebtn" onclick="togglePassword('loginPassword', 'toggleIcon1')" aria-label="{{ __('إظهار كلمة المرور') }}"><i class="fa-solid fa-eye" id="toggleIcon1"></i></button>
      </div>
      @error('password')<div class="ds-ferr">{{ $message }}</div>@enderror
    </div>
    <div class="ds-authrow">
      <div class="form-check mb-0">
        <input type="checkbox" name="remember" class="form-check-input" id="remember">
        <label class="form-check-label" for="remember">{{ __('تذكرني') }}</label>
      </div>
      <a class="small" href="{{ route('password.request') }}">{{ __('نسيت كلمة المرور؟') }}</a>
    </div>
    <button type="submit" class="ds-cta ds-authcta">{{ __('تسجيل الدخول') }}</button>
  </form>
  <a class="ds-cta-ghost" href="{{ route('register') }}">{{ __('إنشاء حساب جديد') }}</a>
  <a class="ds-cta-ghost" href="{{ url('/') }}">{{ __('متابعة كضيف') }}</a>
@endcomponent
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
            button.textContent = 'جاري الدخول…';
        });
        window.addEventListener('pageshow', function () {
            button.disabled = false;
            button.textContent = @json(__('تسجيل الدخول'));
        });
    })();
</script>
@endsection