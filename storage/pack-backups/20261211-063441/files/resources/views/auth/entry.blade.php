@extends('layouts.app')
@section('title', 'WAYGO | ادخل أو أكمل كضيف')
{{-- No map on this screen, so the map library is not fetched at all. --}}
@section('lazy-map')@endsection
@section('content')
{{-- One screen: the road, one headline, three ways in. No fields here; a field belongs to the step
     that needs it, and a validation message appears when it actually fails. --}}
<div class="wg-entry">
  <div class="wg-entry-hero">
    <img src="{{ asset('images/entry-desert-road.webp') }}"
         srcset="{{ asset('images/entry-desert-road-640.webp') }} 640w, {{ asset('images/entry-desert-road.webp') }} 1280w"
         sizes="(max-width: 640px) 100vw, 640px"
         alt="" width="1280" height="854" fetchpriority="high" decoding="async">
    <div class="wg-entry-copy">
      <div class="wg-eyebrow">{{ __('WAYGO / الوادي الجديد') }}</div>
      <h1 class="wg-entry-title">{{ __('الطريق اللي بتقوله، بنوصّلك عليه.') }}</h1>
      <p class="wg-entry-sub">{{ __('ميكروباص من الموقف، أو من أي نقطة على الطريق. سعر ثابت وتعريفة منشورة.') }}</p>
    </div>
  </div>

  <div class="wg-gl wg-gl-pull">
    @include('auth._glass')
    <div class="wg-gl-card">
      <div class="wg-gl-tabs mb-3" role="group" aria-label="{{ __('طريقة الدخول') }}">
        <a class="wg-gl-tab" href="{{ route('login.form') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="3" width="10" height="18" rx="2.5"/><path d="M11 18h2"/></svg>{{ __('بالموبايل') }}
        </a>
        <a class="wg-gl-tab" href="{{ route('login.email') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5.5" width="18" height="13" rx="2.5"/><path d="m4 7.5 8 6 8-6"/></svg>{{ __('بالإيميل') }}
        </a>
      </div>
      <div class="d-grid gap-2">
        <a class="wg-gl-link" href="{{ route('register') }}">{{ __('إنشاء حساب جديد') }}</a>
        <a class="wg-gl-link" href="{{ url('/') }}">{{ __('متابعة كضيف') }}</a>
      </div>
      <p class="wg-entry-terms mt-3 mb-0">
        {{ __('بالدخول أنت موافق على') }} <a href="{{ route('terms') }}">{{ __('الشروط') }}</a> · <a href="{{ route('privacy') }}">{{ __('الخصوصية') }}</a>.
        <span class="wg-entry-credit">{{ __('صورة') }}: Vyacheslav Argenberg · CC BY 4.0</span>
      </p>
    </div>
  </div>
</div>
@endsection
@push('head')
{{-- The hero is the largest paint: preload the one the device needs and let the smaller one serve a phone. --}}
<link rel="preload" as="image" href="{{ asset('images/entry-desert-road.webp') }}"
      imagesrcset="{{ asset('images/entry-desert-road-640.webp') }} 640w, {{ asset('images/entry-desert-road.webp') }} 1280w"
      imagesizes="(max-width: 640px) 100vw, 640px" fetchpriority="high">
@endpush
@push('styles')
<style>
  .wg-entry { max-width: 640px; margin: 0 auto; }
  .wg-entry-hero { position: relative; border-radius: 16px; overflow: hidden; background: #1a1a1a; }
  .wg-entry-hero img { display: block; width: 100%; height: clamp(220px, 46vh, 380px); object-fit: cover; }
  .wg-entry-copy { position: absolute; inset-inline: 0; bottom: 0; padding: 16px 16px 40px; background: linear-gradient(to top, rgba(0,0,0,.82), rgba(0,0,0,.45) 55%, rgba(0,0,0,0)); color: #fff; }
  .wg-entry-title { font-size: clamp(22px, 6vw, 30px); line-height: 1.25; font-weight: 800; margin: 4px 0 6px; color: #fff; }
  .wg-entry-sub { margin: 0; font-size: 13.5px; line-height: 1.5; color: rgba(255,255,255,.86); }
  .wg-entry-copy .wg-eyebrow { color: rgba(255,255,255,.75); }
  .wg-entry-actions { display: flex; flex-direction: column; gap: 12px; margin-top: 16px; }
  .wg-entry-btn { display: flex; align-items: center; justify-content: center; min-height: 52px; padding: 0 18px; border-radius: 12px; font-weight: 800; font-size: 15.5px; text-decoration: none; border: 1px solid var(--wg-line, rgba(255,255,255,.16)); color: inherit; }
  .wg-entry-btn-primary { background: #1f8a5b; border-color: #1f8a5b; color: #fff; }
  .wg-entry-btn:active { transform: translateY(1px); }
  .wg-entry-terms { margin: 2px 0 0; font-size: 12px; line-height: 1.6; text-align: center; color: var(--wg-muted, #8a8a8a); }
  .wg-entry-credit { display: block; margin-top: 4px; font-size: 11px; opacity: .8; }
</style>
@endpush
