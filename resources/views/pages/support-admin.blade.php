{{-- The support inbox the admin answers from. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('بلاغات الدعم'))
@section('content')
<div style="padding-bottom:96px">
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('بلاغات الدعم') }}</h1><p class="wg-sub mb-0">{{ \App\Support\Digits::ar((string) $openCount) }} {{ __('مفتوح') }}</p></div>
  <div class="d-flex gap-2">@foreach(['open' => 'مفتوحة', 'resolved' => 'محلولة', 'all' => 'الكل'] as $k => $l)<a class="{{ $status === $k ? 'wg-btn-primary' : 'wg-btn-soft' }}" href="{{ route('support.index', ['status' => $k]) }}">{{ __($l) }}</a>@endforeach</div></div>
@forelse($tickets as $t)
  <section class="wg-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start gap-2"><div><b>{{ $t->subject }}</b><div class="small wg-muted">{{ $t->user?->name }} ({{ ['passenger' => 'راكب', 'driver' => 'كابتن', 'admin' => 'أدمن'][$t->user?->role] ?? $t->user?->role }}) · {{ __(\App\Models\SupportTicket::CATEGORIES[$t->category] ?? 'أخرى') }} @if($t->ride_id)· <bdi>#WG-{{ $t->ride_id }}</bdi>@endif · {{ \App\Support\Digits::ago($t->created_at) }}</div></div><span class="wg-pill" data-s="{{ $t->status === 'resolved' ? 'completed' : 'searching' }}">{{ $t->status === 'resolved' ? __('تم الحل') : __('مفتوح') }}</span></div>
    <p class="mt-2 mb-2">{{ $t->message }}</p>
    @if($t->photo_path)<a href="{{ route('support.photo', $t) }}" target="_blank" class="d-inline-block mb-2"><img src="{{ route('support.photo', $t) }}" alt="" style="max-width:240px;border-radius:12px;display:block"></a>@endif
    @if($t->replies->isNotEmpty())
      <div class="mt-2 mb-3">
        @foreach($t->replies as $r)
          <div class="mb-2 {{ $r->role === 'admin' ? 'wg-quote' : '' }}">
            <div class="small"><b>{{ $r->role === 'admin' ? __('الدعم') : ($t->user?->name ?? __('الراكب')) }}</b> · {{ \App\Support\Digits::ago($r->created_at) }}</div>
            @if($r->body)<div class="small">{{ $r->body }}</div>@endif
            @if($r->media_path)
              @if($r->media_kind === 'audio')
                <audio controls preload="metadata" style="width:100%;max-width:320px;margin-top:.4rem" src="{{ route('support.reply.media', $r) }}"></audio>
              @else
                <a href="{{ route('support.reply.media', $r) }}" target="_blank"><img src="{{ route('support.reply.media', $r) }}" alt="" style="max-width:200px;border-radius:12px;display:block;margin-top:.4rem"></a>
              @endif
            @endif
          </div>
        @endforeach
      </div>
    @endif
    <form method="POST" action="{{ route('support.reply', $t) }}" enctype="multipart/form-data" class="d-grid gap-2">@csrf
      <textarea name="body" class="form-control" rows="2" maxlength="2000" placeholder="{{ __('اكتب الرد') }}"></textarea>
      <div>
        <input type="file" name="reply_media" id="replyMedia{{ $t->id }}" accept="image/*,audio/*" style="position:absolute;width:1px;height:1px;opacity:0">
        <label for="replyMedia{{ $t->id }}" class="wg-btn-soft d-inline-flex align-items-center gap-2"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 16V4"/><path d="M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"/></svg> {{ __('صورة أو تسجيل صوتي (اختياري)') }}</label>
        <span class="small wg-muted ms-2" id="replyMediaName{{ $t->id }}"></span>
      </div>
      <div class="d-flex gap-2"><select name="status" class="form-select" style="max-width:180px"><option value="resolved">{{ __('تم الحل') }}</option><option value="open" @selected($t->status === 'open')>{{ __('يفضل مفتوح') }}</option></select><button class="wg-btn-primary"><i class="fa-solid fa-reply"></i> {{ __('إرسال الرد') }}</button></div>
    </form>
  </section>
@empty
  <div class="wg-card p-4"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-inbox"></i></div><b>{{ __('مفيش بلاغات هنا') }}</b></div></div>
@endforelse
{{ $tickets->links() }}
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('input[name="reply_media"]').forEach((input) => {
    input.addEventListener('change', () => {
      const note = document.getElementById('replyMediaName' + input.id.replace('replyMedia', ''));
      const file = input.files && input.files[0];
      if (note) note.textContent = file ? file.name : '';
    });
  });
});
</script>
</div>
@endsection
