{{-- Asks for the email that receives the reset link. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('استعادة كلمة المرور'))
@section('lazy-map')@endsection
@section('content')
@component('auth._shell', ['icon' => 'fa-key', 'title' => e(__('استعادة كلمة المرور')), 'sub' => __('اكتب بريدك الإلكتروني وسنرسل لك رابطاً لتعيين كلمة مرور جديدة.')])
  @if(session('status'))<div class="ds-authdemo mb-3">{{ session('status') }}</div>@endif
  <form method="POST" action="{{ route('password.email') }}" class="d-grid gap-3">
    @csrf
    <div>
      <label class="ds-flabel" for="email">{{ __('البريد الإلكتروني') }}</label>
      <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr" placeholder="name@example.com">
      @error('email')<div class="ds-ferr">{{ $message }}</div>@enderror
    </div>
    <button class="ds-cta ds-authcta" type="submit">{{ __('أرسل رابط الاستعادة') }}</button>
  </form>
  <a class="ds-cta-ghost" href="{{ route('login') }}">{{ __('العودة لتسجيل الدخول') }}</a>
@endcomponent
@endsection
