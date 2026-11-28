@extends('layouts.app')
@section('title', 'WAYGO | تأكيد كلمة المرور')
@section('content')
<div class="wg-card wg-auth">
    <div class="head"><h1 class="wg-title h4 mb-1">تأكيد كلمة المرور</h1><p class="wg-sub mb-0">هذه منطقة محمية. أكّد كلمة المرور للمتابعة.</p></div>
    <div class="body">
        <form method="POST" action="{{ route('password.confirm') }}" class="d-grid gap-3">
            @csrf
            <div><label class="form-label" for="password">كلمة المرور</label><input id="password" class="form-control" type="password" name="password" required autocomplete="current-password" autofocus></div>
            <button class="wg-btn-primary" type="submit">تأكيد</button>
        </form>
    </div>
</div>
@endsection
