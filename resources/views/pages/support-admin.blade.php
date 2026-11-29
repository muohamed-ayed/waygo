@extends('layouts.app')
@section('title', 'Way Go | ' . __('بلاغات الدعم'))
@section('content')
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('بلاغات الدعم') }}</h1><p class="wg-sub mb-0">{{ $openCount }} {{ __('مفتوح') }}</p></div>
  <div class="d-flex gap-2">@foreach(['open' => 'مفتوحة', 'resolved' => 'محلولة', 'all' => 'الكل'] as $k => $l)<a class="{{ $status === $k ? 'wg-btn-primary' : 'wg-btn-soft' }}" href="{{ route('support.index', ['status' => $k]) }}">{{ __($l) }}</a>@endforeach</div></div>
@forelse($tickets as $t)
  <section class="wg-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start gap-2"><div><b>{{ $t->subject }}</b><div class="small wg-muted">{{ $t->user?->name }} ({{ $t->user?->role }}) · {{ __(\App\Models\SupportTicket::CATEGORIES[$t->category] ?? 'أخرى') }} @if($t->ride_id)· #WG-{{ $t->ride_id }}@endif · {{ $t->created_at->diffForHumans() }}</div></div><span class="wg-pill" data-s="{{ $t->status === 'resolved' ? 'completed' : 'searching' }}">{{ $t->status === 'resolved' ? __('تم الحل') : __('مفتوح') }}</span></div>
    <p class="mt-2 mb-2">{{ $t->message }}</p>
    <form method="POST" action="{{ route('support.reply', $t) }}" class="d-grid gap-2">@csrf
      <textarea name="admin_reply" class="form-control" rows="2" required maxlength="2000" placeholder="{{ __('اكتب الرد') }}">{{ $t->admin_reply }}</textarea>
      <div class="d-flex gap-2"><select name="status" class="form-select" style="max-width:180px"><option value="resolved">{{ __('تم الحل') }}</option><option value="open" @selected($t->status === 'open')>{{ __('يفضل مفتوح') }}</option></select><button class="wg-btn-primary"><i class="fa-solid fa-reply"></i> {{ __('إرسال الرد') }}</button></div>
    </form>
  </section>
@empty
  <div class="wg-card p-4"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-inbox"></i></div><b>{{ __('مفيش بلاغات هنا') }}</b></div></div>
@endforelse
{{ $tickets->links() }}
@endsection
