@extends('layouts.app')
@section('title','Way Go | الإعدادات')
@section('content')
<div class="row justify-content-center"><div class="col-lg-8"><h1 class="wg-title h2 mb-4">إعدادات التجربة</h1><div class="wg-card p-4 mb-3"><div class="d-flex justify-content-between align-items-center gap-3"><div><h2 class="wg-title h5 mb-1">المظهر</h2><p class="wg-muted small mb-0">اختار الوضع اللي يريح عينك. اختيارك بيتحفظ على نفس الجهاز.</p></div><button class="wg-btn-primary" id="settingsTheme"><i class="fa-solid fa-moon ms-2"></i> تبديل المظهر</button></div></div><div class="wg-card p-4"><h2 class="wg-title h5">الخصوصية والمساعدة</h2><div class="d-flex flex-wrap gap-2"><a class="wg-btn-soft" href="{{ route('privacy') }}">سياسة الخصوصية</a><a class="wg-btn-soft" href="{{ route('terms') }}">شروط الاستخدام</a><a class="wg-btn-soft" href="{{ route('profile.show') }}">بيانات الحساب</a></div></div></div></div>
@endsection
@section('scripts')<script>document.getElementById('settingsTheme').onclick=()=>document.getElementById('themeToggle')?.click();</script>@endsection
