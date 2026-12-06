@extends('layouts.app')

@section('content')
<div class="wg-card wg-auth">
    <div class="head">
        <h1 class="wg-title h4 mb-1">{{ __('تسجيل الدخول') }}</h1>
        <p class="wg-sub mb-0">{{ __('منظومة النقل الذكي في الخارجة والداخلة والفرافرة.') }}</p>
    </div>
    <div class="body">
        <div>
            <div>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-bold small">{{ __('البريد الإلكتروني أو رقم الهاتف') }}</label>
                        <div class="input-group">
                            <input type="text" name="login" class="form-control" value="{{ old('login') }}" required autofocus placeholder="أدخل البريد أو رقم الهاتف">
                            <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">{{ __('كلمة المرور') }}</label>
                        <div class="input-group">
                            <input type="password" name="password" id="loginPassword" class="form-control" required placeholder="********">
                            <button type="button" class="wg-btn-soft" onclick="togglePassword('loginPassword', 'toggleIcon1')">
                                <i class="fa-solid fa-eye" id="toggleIcon1"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input type="checkbox" name="remember" class="form-check-input" id="remember">
                            <label class="form-check-label small" for="remember">{{ __('تذكرني') }}</label>
                        </div>
                        <a class="small" href="{{ route('password.request') }}">{{ __('نسيت كلمة المرور؟') }}</a>
                    </div>

                    <button type="submit" class="wg-btn-primary w-100 mb-3">{{ __('تسجيل الدخول') }}</button>

                    <div class="text-center">
                        <a href="{{ route('register') }}" class="small">{{ __('ليس لديك حساب؟ انشئ حساباً جديداً') }}</a>
                    </div>
                </form>
            </div>
        </div>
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