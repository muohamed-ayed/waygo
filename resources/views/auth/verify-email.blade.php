{{-- Tells the user to confirm the email address. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('تأكيد البريد الإلكتروني'))
@section('lazy-map')@endsection
@section('content')
@component('auth._shell', ['icon' => 'fa-envelope-circle-check', 'title' => e(__('تأكيد البريد الإلكتروني')), 'sub' => __('أرسلنا لك رابط تأكيد على بريدك. إن لم يصلك يمكنك طلب رابط جديد.')])
  @if(session('status') == 'verification-link-sent')<div class="ds-authdemo mb-3">{{ __('تم إرسال رابط تأكيد جديد إلى بريدك الإلكتروني.') }}</div>@endif
  <form method="POST" action="{{ route('verification.send') }}">@csrf
    <button class="ds-cta ds-authcta" type="submit">{{ __('إعادة إرسال رابط التأكيد') }}</button>
  </form>
  <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf
    <button class="ds-cta-ghost w-100" type="submit">{{ __('تسجيل الخروج') }}</button>
  </form>
@endcomponent
@endsection
