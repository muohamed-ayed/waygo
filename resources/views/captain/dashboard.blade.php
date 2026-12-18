{{-- The station captain's console: the queue, the open car and its seats. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('لوحة الكابتن'))
@section('content')
<div class="wg-card p-4">
  <div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>CAPTAIN</bdi></div>
  <h1 class="wg-title h3 mb-2">{{ __('لوحة الكابتن') }}</h1>
  <p class="wg-muted mb-3">{{ __('استخدم قائمة التنقل للوصول لمساحة التشغيل والرحلات المتاحة.') }}</p>
  <a href="{{ route('rides.index') }}" class="wg-btn-primary">{{ __('فتح مساحة التشغيل') }}</a>
</div>
@endsection
