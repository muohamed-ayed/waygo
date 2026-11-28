@extends('layouts.app')
@section('title', 'WAYGO | تأكيد البريد الإلكتروني')
@section('content')
<div class="wg-card wg-auth">
    <div class="head"><h1 class="wg-title h4 mb-1">تأكيد البريد الإلكتروني</h1><p class="wg-sub mb-0">أرسلنا لك رابط تأكيد على بريدك. إن لم يصلك يمكنك طلب رابط جديد.</p></div>
    <div class="body d-grid gap-3">
        @if(session('status') == 'verification-link-sent')<div class="alert alert-success mb-0">تم إرسال رابط تأكيد جديد إلى بريدك الإلكتروني.</div>@endif
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="wg-btn-primary w-100" type="submit"><i class="fa-solid fa-envelope"></i> إعادة إرسال رابط التأكيد</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="wg-btn-ghost w-100" type="submit">تسجيل الخروج</button></form>
    </div>
</div>
@endsection
