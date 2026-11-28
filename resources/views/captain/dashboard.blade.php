@extends('layouts.app')
@section('title','WAYGO | لوحة الكابتن')
@section('content')
<div class="wg-card p-4">
  <div class="wg-eyebrow">WAYGO / CAPTAIN</div>
  <h1 class="wg-title h3 mb-2">لوحة الكابتن</h1>
  <p class="wg-muted mb-3">استخدم قائمة التنقل للوصول لمساحة التشغيل والرحلات المتاحة.</p>
  <a href="{{ route('rides.index') }}" class="wg-btn-primary">فتح مساحة التشغيل</a>
</div>
@endsection
