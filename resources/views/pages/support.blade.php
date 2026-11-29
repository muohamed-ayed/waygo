@extends('layouts.app')
@section('title', 'Way Go | ' . __('الدعم'))
@section('content')
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('الدعم والشكاوى') }}</h1><p class="wg-sub mb-0">{{ __('ابعت مشكلتك وهنرد عليك هنا وفي الإشعارات.') }}</p></div></div>
<div class="row g-4">
  <div class="col-lg-5">
    <section class="wg-card p-4">
      <h2 class="wg-title h5 mb-3">{{ __('بلاغ جديد') }}</h2>
      <form method="POST" action="{{ route('support.store') }}" class="d-grid gap-3">@csrf
        <div><label class="form-label">{{ __('نوع المشكلة') }}</label><select name="category" class="form-select" required>@foreach(\App\Models\SupportTicket::CATEGORIES as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
        <div><label class="form-label">{{ __('الرحلة (اختياري)') }}</label><select name="ride_id" class="form-select"><option value="">—</option>@foreach($rides as $r)<option value="{{ $r->id }}">#WG-{{ $r->id }} · {{ \Illuminate\Support\Str::limit($r->pickup_point, 22) }}</option>@endforeach</select></div>
        <div><label class="form-label">{{ __('العنوان') }}</label><input name="subject" class="form-control" maxlength="120" required value="{{ old('subject') }}"></div>
        <div><label class="form-label">{{ __('التفاصيل') }}</label><textarea name="message" class="form-control" rows="4" minlength="5" maxlength="2000" required>{{ old('message') }}</textarea></div>
        @if($errors->any())<div class="small text-danger">{{ $errors->first() }}</div>@endif
        <button class="wg-btn-primary"><i class="fa-solid fa-paper-plane"></i> {{ __('إرسال البلاغ') }}</button>
      </form>
    </section>
  </div>
  <div class="col-lg-7">
    <section class="wg-card p-4">
      <h2 class="wg-title h5 mb-3">{{ __('بلاغاتك') }}</h2>
      @forelse($tickets as $t)
        <div class="wg-inset p-3 mb-3">
          <div class="d-flex justify-content-between align-items-center gap-2"><b>{{ $t->subject }}</b><span class="wg-pill" data-s="{{ $t->status === 'resolved' ? 'completed' : 'searching' }}">{{ $t->status === 'resolved' ? __('تم الحل') : __('مفتوح') }}</span></div>
          <div class="small wg-muted mt-1">{{ __(\App\Models\SupportTicket::CATEGORIES[$t->category] ?? 'أخرى') }} · {{ $t->created_at->diffForHumans() }}</div>
          <p class="small mt-2 mb-0">{{ $t->message }}</p>
          @if($t->admin_reply)<div class="wg-quote mt-2 small"><b>{{ __('رد الدعم') }}:</b> {{ $t->admin_reply }}</div>@endif
        </div>
      @empty
        <div class="wg-empty"><div class="ico"><i class="fa-solid fa-life-ring"></i></div><b>{{ __('مفيش بلاغات') }}</b>{{ __('لو حصلت مشكلة في رحلة، ابعتها من هنا.') }}</div>
      @endforelse
    </section>
  </div>
</div>
@endsection
