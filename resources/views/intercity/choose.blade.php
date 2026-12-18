{{-- Choose between the centres service and the villages service. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('بين المراكز والقرى'))
@section('content')
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('المواصلات') }}</bdi></div>
<h1 class="wg-title h3 mb-1">{{ __('رايح فين؟') }}</h1>
<p class="wg-muted mb-3">{{ __('اختار نوع المشوار الأول، وبعدها بنوريك العربيات اللي بتحمّل.' ) }}</p>

<div class="d-flex flex-column gap-3">
  {{-- The two services, as two buttons: a card that only carries text reads as a paragraph, so
         each one now has a chevron, a label that says "choose", and a press state. --}}
  <a class="wg-card wg-choice p-3 text-decoration-none" href="{{ route('intercity.centres') }}">
    <div class="d-flex align-items-center gap-3">
      <span class="wg-choice-ico"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i></span>
      <div class="flex-grow-1">
        <div class="h6 mb-1">{{ __('بين المراكز') }}</div>
        <div class="small wg-muted">{{ __('مركز ↔ مركز: الخارجة، الداخلة، الفرافرة، باريس. ميكروباص من موقف المراكز.') }}</div>
      </div>
      <span class="wg-choice-go">{{ __('اختار') }} <i class="fa-solid fa-arrow-left" aria-hidden="true"></i></span>
    </div>
  </a>

  @if(($villageStands ?? 0) > 0)
  <a class="wg-card wg-choice p-3 text-decoration-none" href="{{ route('intercity.villages') }}">
    <div class="d-flex align-items-center gap-3">
      <span class="wg-choice-ico"><i class="fa-solid fa-seedling" aria-hidden="true"></i></span>
      <div class="flex-grow-1">
        <div class="h6 mb-1">{{ __('بين القرى') }}</div>
        <div class="small wg-muted">{{ __('قرية ↔ قرية ومن الموقف لأي قرية: جدة، عزبة طليب، جورمشين وغيرها.') }}</div>
      </div>
      <span class="wg-choice-go">{{ __('اختار') }} <i class="fa-solid fa-arrow-left" aria-hidden="true"></i></span>
    </div>
  </a>
  @endif
</div>
@endsection
