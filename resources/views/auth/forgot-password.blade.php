@extends('layouts.app')
@section('title', 'WAYGO | استعادة كلمة المرور')
@section('content')
<div class="wg-card wg-auth">
    <div class="head"><h1 class="wg-title h4 mb-1">استعادة كلمة المرور</h1><p class="wg-sub mb-0">اكتب بريدك الإلكتروني وسنرسل لك رابطاً لتعيين كلمة مرور جديدة.</p></div>
    <div class="body">
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('password.email') }}" class="d-grid gap-3">
            @csrf
            <div><label class="form-label" for="email">البريد الإلكتروني</label><input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
            <button class="wg-btn-primary" type="submit"><i class="fa-solid fa-paper-plane"></i> أرسل رابط الاستعادة</button>
            <a class="text-center small" href="{{ route('login') }}">العودة لتسجيل الدخول</a>
        </form>
    </div>
</div>
@endsection
