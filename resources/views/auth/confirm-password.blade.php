{{-- Asks for the password again before a sensitive action. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('تأكيد كلمة المرور'))
@section('lazy-map')@endsection
@section('content')
@component('auth._shell', ['icon' => 'fa-shield-halved', 'title' => e(__('تأكيد كلمة المرور')), 'sub' => __('هذه منطقة محمية. أكّد كلمة المرور للمتابعة.')])
  <form method="POST" action="{{ route('password.confirm') }}" class="d-grid gap-3">
    @csrf
    <div>
      <label class="ds-flabel" for="password">{{ __('كلمة المرور') }}</label>
      <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password" autofocus>
      @error('password')<div class="ds-ferr">{{ $message }}</div>@enderror
    </div>
    <button class="ds-cta ds-authcta" type="submit">{{ __('تأكيد') }}</button>
  </form>
@endcomponent
@endsection
