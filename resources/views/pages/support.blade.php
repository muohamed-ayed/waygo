{{-- The rider's support page: a ticket and its replies. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('الدعم'))
@section('content')
<div style="padding-bottom:96px">
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('الدعم والشكاوى') }}</h1><p class="wg-sub mb-0">{{ __('ابعت مشكلتك وهنرد عليك هنا وفي الإشعارات.') }}</p></div></div>
<div class="row g-4">
  <div class="col-lg-5">
    <section class="wg-card p-4">
      <h2 class="wg-title h5 mb-3">{{ __('بلاغ جديد') }}</h2>
      <form method="POST" action="{{ route('support.store') }}" enctype="multipart/form-data" class="d-grid gap-3">@csrf
        <div><label class="form-label">{{ __('نوع المشكلة') }}</label><select name="category" class="form-select" required>@foreach(\App\Models\SupportTicket::categoriesFor(auth()->user()) as $k => $l)<option value="{{ $k }}" @selected(old('category', request('category')) === $k)>{{ __($l) }}</option>@endforeach</select></div>
        <div><label class="form-label">{{ __('الرحلة (اختياري)') }}</label><select name="ride_id" class="form-select"><option value="">—</option>@foreach($rides as $r)<option value="{{ $r->id }}"><bdi>#WG-{{ $r->id }}</bdi> · {{ \Illuminate\Support\Str::limit($r->pickup_point, 22) }}</option>@endforeach</select></div>
        <div><label class="form-label">{{ __('التفاصيل') }}</label><textarea name="message" class="form-control" rows="5" minlength="5" maxlength="2000" required placeholder="{{ __('اكتب اللي حصل بالتفصيل') }}">{{ old('message', request('message')) }}</textarea></div>
        <div>
          <label class="form-label">{{ __('صورة (اختياري)') }}</label>
          <input type="file" name="photo" id="supportPhoto" accept="image/*" capture="environment" style="position:absolute;width:1px;height:1px;opacity:0">
          <label for="supportPhoto" class="wg-btn-soft w-100 d-inline-flex align-items-center justify-content-center gap-2"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 8.5h2.6l1.4-2h8l1.4 2H20a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.4"/></svg> {{ __('اختار صورة') }}</label>
          <div class="small wg-muted mt-1" id="supportPhotoNote">{{ __('صورة للمشكلة بتوصل مع البلاغ وتساعدنا نحلها أسرع.') }}</div>
          <img id="supportPhotoPreview" alt="" style="display:none;max-width:160px;border-radius:12px;margin-top:.5rem">
        </div>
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
          <div class="d-flex justify-content-between align-items-center gap-2"><b>{{ __(\App\Models\SupportTicket::labelFor($t->category)) }}</b><span class="wg-pill" data-s="{{ $t->status === 'resolved' ? 'completed' : 'searching' }}">{{ $t->status === 'resolved' ? __('تم الحل') : __('مفتوح') }}</span></div>
          <div class="small wg-muted mt-1">{{ \App\Support\Digits::ago($t->created_at) }}</div>
          <p class="small mt-2 mb-0">{{ $t->message }}</p>
          @if($t->photo_path)<a href="{{ route('support.photo', $t) }}" target="_blank"><img src="{{ route('support.photo', $t) }}" alt="" style="max-width:220px;border-radius:12px;display:block;margin-top:.5rem"></a>@endif
          @foreach($t->replies as $r)
            <div class="mt-2 {{ $r->role === 'admin' ? 'wg-quote' : '' }}">
              <div class="small"><b>{{ $r->role === 'admin' ? __('الدعم') : __('أنت') }}</b> · {{ \App\Support\Digits::ago($r->created_at) }}</div>
              @if($r->body)<div class="small">{{ $r->body }}</div>@endif
              @if($r->media_path)
                @if($r->media_kind === 'audio')
                  <audio controls preload="metadata" style="width:100%;margin-top:.4rem" src="{{ route('support.reply.media', $r) }}"></audio>
                @else
                  <a href="{{ route('support.reply.media', $r) }}" target="_blank"><img src="{{ route('support.reply.media', $r) }}" alt="" style="max-width:220px;border-radius:12px;display:block;margin-top:.4rem"></a>
                @endif
              @endif
            </div>
          @endforeach
          @if($t->status === 'open')
            <form method="POST" action="{{ route('support.message', $t) }}" enctype="multipart/form-data" class="d-grid gap-2 mt-3">@csrf
              <textarea name="body" class="form-control" rows="2" maxlength="2000" placeholder="{{ __('اكتب ردك') }}"></textarea>
              <div class="d-flex align-items-center gap-2">
                <input type="file" name="reply_media" id="riderMedia{{ $t->id }}" accept="image/*,audio/*" style="position:absolute;width:1px;height:1px;opacity:0">
                <label for="riderMedia{{ $t->id }}" class="wg-btn-soft d-inline-flex align-items-center gap-2"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 16V4"/><path d="M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"/></svg> {{ __('صورة أو تسجيل') }}</label>
                <span class="small wg-muted" id="riderMediaName{{ $t->id }}"></span>
                <button class="wg-btn-primary ms-auto">{{ __('ابعت') }}</button>
              </div>
              {{-- The chosen picture appears under the field before sending. --}}
              <img id="riderMediaPrev{{ $t->id }}" alt="" hidden style="max-width:200px;max-height:200px;border-radius:12px;margin-top:.5rem;display:block;object-fit:cover">
            </form>
          @endif
        </div>
      @empty
        <div class="wg-empty"><div class="ico"><i class="fa-solid fa-life-ring"></i></div><b>{{ __('مفيش بلاغات') }}</b>{{ __('لو حصلت مشكلة في رحلة، ابعتها من هنا.') }}</div>
      @endforelse
    </section>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('input[name="reply_media"]').forEach((input) => {
    input.addEventListener('change', () => {
      const suffix = input.id.replace('riderMedia', '');
      const note = document.getElementById('riderMediaName' + suffix);
      const prev = document.getElementById('riderMediaPrev' + suffix);
      const file = input.files && input.files[0];
      if (prev) { prev.hidden = true; prev.removeAttribute('src'); }
      if (note) note.textContent = file ? file.name : '';
      /* الصورة بتظهر، والصوت بيظهر باسمه بس لأنه بيتشغل من المشغل مش من صورة. */
      if (prev && file && file.type && file.type.indexOf('image/') === 0) {
        prev.src = URL.createObjectURL(file);
        prev.hidden = false;
      }
    });
  });
  const input = document.getElementById('supportPhoto');
  const note = document.getElementById('supportPhotoNote');
  const prev = document.getElementById('supportPhotoPreview');
  if (!input) return;
  input.addEventListener('change', () => {
    const file = input.files && input.files[0];
    if (!file) { prev.style.display = 'none'; return; }
    note.textContent = file.name;
    prev.src = URL.createObjectURL(file);
    prev.style.display = 'block';
  });
});
</script>
</div>
@endsection