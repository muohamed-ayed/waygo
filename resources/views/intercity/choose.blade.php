@extends('layouts.app')
@section('title', 'WAYGO | ' . __('بين المراكز والقرى'))
@section('content')
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('المواصلات') }}</bdi></div>
<h1 class="wg-title h3 mb-1">{{ __('رايح فين؟') }}</h1>
<p class="wg-muted mb-3">{{ __('اختار نوع المشوار الأول، وبعدها بنوريك العربيات اللي بتحمّل.' ) }}</p>

<div class="d-flex flex-column gap-3">
  <a class="wg-card p-3 text-decoration-none" href="{{ route('intercity.centres') }}" style="display:block">
    <div class="d-flex align-items-center gap-3">
      <span class="wg-inset" style="width:46px;height:46px;display:grid;place-items:center;border-radius:14px">
        <i class="fa-solid fa-city" style="font-size:1.1rem"></i>
      </span>
      <div>
        <div class="h6 mb-1">{{ __('بين المراكز') }}</div>
        <div class="small wg-muted">{{ __('من مركز لمركز: الخارجة، الداخلة، الفرافرة، باريس. ميكروباص من موقف المراكز.') }}</div>
      </div>
    </div>
  </a>

  @if(($villageStands ?? 0) > 0)
  <a class="wg-card p-3 text-decoration-none" href="{{ route('intercity.villages') }}" style="display:block">
    <div class="d-flex align-items-center gap-3">
      <span class="wg-inset" style="width:46px;height:46px;display:grid;place-items:center;border-radius:14px">
        <i class="fa-solid fa-house-chimney" style="font-size:1.1rem"></i>
      </span>
      <div>
        <div class="h6 mb-1">{{ __('بين القرى') }}</div>
        <div class="small wg-muted">{{ __('من موقف القرى لقرية من قرى المركز.') }}</div>
      </div>
    </div>
  </a>
  @endif
</div>
@endsection
