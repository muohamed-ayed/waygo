{{-- Sets a new password from the emailed link. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('كلمة مرور جديدة'))
@section('lazy-map')@endsection
@section('content')
@component('auth._shell', ['icon' => 'fa-lock', 'title' => e(__('تعيين كلمة مرور جديدة')), 'sub' => __('اختر كلمة مرور قوية لا تستخدمها في موقع آخر.')])
  <form method="POST" action="{{ route('password.store') }}" class="d-grid gap-3">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <div>
      <label class="ds-flabel" for="email">{{ __('البريد الإلكتروني') }}</label>
      <input id="email" class="form-control" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" dir="ltr">
      @error('email')<div class="ds-ferr">{{ $message }}</div>@enderror
    </div>
    <div>
      <label class="ds-flabel" for="password">{{ __('كلمة المرور الجديدة') }}</label>
      <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password">
      @error('password')<div class="ds-ferr">{{ $message }}</div>@enderror
    </div>
    <div>
      <label class="ds-flabel" for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label>
      <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>
    <button class="ds-cta ds-authcta" type="submit">{{ __('حفظ كلمة المرور') }}</button>
  </form>
@endcomponent
@endsection
