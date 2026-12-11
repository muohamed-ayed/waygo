@extends('layouts.app')
@section('title', 'WAYGO | ' . __('ادخل أو أكمل كضيف'))
{{-- No map on this screen, so the map library is not fetched at all. --}}
@section('lazy-map')@endsection
@section('content')
{{-- The road, then the card. On a phone the card sits under the photo, never on top of it;
     on a wide screen the two share one row. --}}
<div class="wg-entry wg-card-one">
  <div class="wg-entry-hero no-photo">
    <img src="{{ asset('images/entry-desert-road.webp') }}"
         srcset="{{ asset('images/entry-desert-road-640.webp') }} 640w, {{ asset('images/entry-desert-road.webp') }} 1280w"
         sizes="(max-width: 900px) 100vw, 560px"
         alt="" width="1280" height="854" fetchpriority="high" decoding="async"
         onload="this.parentElement.classList.remove('no-photo')"
         onerror="this.classList.add('is-broken');this.parentElement.classList.add('no-photo')">
    <div class="wg-entry-copy">
      <div class="wg-eyebrow">{{ __('WAYGO / الوادي الجديد') }}</div>
      <h1 class="wg-entry-title">{{ __('الطريق اللي بتقوله، بنوصّلك عليه.') }}</h1>
      <p class="wg-entry-sub">{{ __('ميكروباص من الموقف، أو من أي نقطة على الطريق. سعر ثابت وتعريفة منشورة.') }}</p>
      <div class="wg-entry-credit">{{ __('صورة') }}: Vyacheslav Argenberg · CC BY 4.0</div>
    </div>
  </div>
  {{-- A cached image can be complete before its load handler runs; clear the fallback either way. --}}
  <script>var _heroImg = document.querySelector('.wg-entry-hero img'); if (_heroImg && _heroImg.complete) { _heroImg.parentElement.classList.remove('no-photo'); }</script>

  @component('auth._shell', ['icon' => 'fa-right-to-bracket', 'title' => e(__('ادخل لحسابك')), 'sub' => __('بالموبايل أو بالإيميل، أو كمّل كضيف من غير حساب.')])
    @include('auth._tabs')
    <a class="ds-cta" href="{{ route('register') }}">{{ __('إنشاء حساب جديد') }}</a>
    <a class="ds-cta-ghost" href="{{ url('/') }}">{{ __('متابعة كضيف') }}</a>
    <p class="ds-authterms">
      {{ __('بالدخول أنت موافق على') }} <a href="{{ route('terms') }}">{{ __('الشروط') }}</a> {{ __('و') }} <a href="{{ route('privacy') }}">{{ __('الخصوصية') }}</a>.
    </p>
  @endcomponent
</div>
@endsection
@push('head')
{{-- The hero is the largest paint: preload the one the device needs and let the smaller one serve a phone. --}}
<link rel="preload" as="image" href="{{ asset('images/entry-desert-road.webp') }}"
      imagesrcset="{{ asset('images/entry-desert-road-640.webp') }} 640w, {{ asset('images/entry-desert-road.webp') }} 1280w"
      imagesizes="(max-width: 900px) 100vw, 560px" fetchpriority="high">
@endpush
