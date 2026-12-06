@extends('layouts.app')
@section('title', 'WAYGO | ' . __('كلمة مرور جديدة'))
@section('content')
<div class="wg-card wg-auth">
    <div class="head"><h1 class="wg-title h4 mb-1">{{ __('تعيين كلمة مرور جديدة') }}</h1><p class="wg-sub mb-0">{{ __('اختر كلمة مرور قوية لا تستخدمها في موقع آخر.') }}</p></div>
    <div class="body">
        <form method="POST" action="{{ route('password.store') }}" class="d-grid gap-3">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <div><label class="form-label" for="email">{{ __('البريد الإلكتروني') }}</label><input id="email" class="form-control" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"></div>
            <div><label class="form-label" for="password">{{ __('كلمة المرور الجديدة') }}</label><input id="password" class="form-control" type="password" name="password" required autocomplete="new-password"></div>
            <div><label class="form-label" for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label><input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="wg-btn-primary" type="submit"><i class="fa-solid fa-key"></i>{{ __('حفظ كلمة المرور') }}</button>
        </form>
    </div>
</div>
@endsection
