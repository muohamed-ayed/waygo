{{-- Another person's public profile. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . $person->name)
@section('content')
<div class="wg-page-head"><div><h1 class="wg-title">{{ $isCaptain ? __('ملف الكابتن') : __('ملف الراكب') }}</h1><p class="wg-sub mb-0">{{ __('المعلومات العامة فقط. بيانات الهوية والتواصل لا تظهر هنا.') }}</p></div></div>
<div class="row justify-content-center">
  <div class="col-lg-6">
    <section class="wg-card p-4 wg-pubprofile">
      <div class="wg-pub-head">
        @if($person->avatar_path)
          <img class="wg-pub-photo" src="{{ $person->avatarUrl() }}" alt="{{ $person->name }}">
        @else
          <div class="wg-pub-photo wg-pub-initial">{{ mb_substr($person->name, 0, 1) }}</div>
        @endif
        <div>
          <h2 class="wg-title h4 mb-1">{{ $person->name }}</h2>
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="wg-pill" data-s="offline">{{ $isCaptain ? __('كابتن') : __('راكب') }}</span>
            @if($isCaptain && $person->verification_status === 'approved')<span class="wg-pill" data-s="approved"><i class="fa-solid fa-circle-check"></i> {{ __('كابتن موثّق') }}</span>@endif
          </div>
        </div>
      </div>
      <div class="wg-pub-stats">
        <div><b>{{ $avg !== null ? \App\Support\Digits::ar(number_format($avg, 1)) : '—' }}</b><span><i class="fa-solid fa-star"></i> {{ __('متوسط التقييم') }}@if($ratedCount) ({{ $ratedCount }})@endif</span></div>
        <div><b>{{ \App\Support\Digits::ar((string) $trips) }}</b><span>{{ __('رحلة مكتملة') }}</span></div>
        <div><b>{{ $person->city ?: '—' }}</b><span>{{ __('المدينة') }}</span></div>
      </div>
      @if($isCaptain && $person->vehicle_details)
        <div class="wg-pub-row"><i class="fa-solid fa-car-side"></i><div><small class="wg-muted">{{ __('السيارة') }}</small><div class="fw-bold">{{ $person->vehicle_details }}</div></div></div>
      @endif
      <div class="wg-pub-row"><i class="fa-regular fa-calendar"></i><div><small class="wg-muted">{{ __('عضو منذ') }}</small><div class="fw-bold">{{ $since->translatedFormat('F Y') }}</div></div></div>
      @if(! $isSelf && ! $viewerIsAdmin && $sharedRide)
        <a class="wg-btn-danger w-100 mt-3" href="{{ route('support.index', ['category' => 'captain', 'ride_id' => $sharedRide->id, 'subject' => 'بلاغ عن ' . $person->name]) }}"><i class="fa-solid fa-flag"></i> {{ __('إبلاغ الإدارة عن هذا الحساب') }}</a>
        <p class="small wg-muted mt-2 mb-0">{{ __('يصل البلاغ للإدارة فقط، والرحلة المشتركة تُرفق به.') }}</p>
      @endif
    </section>
  </div>
</div>
@endsection
