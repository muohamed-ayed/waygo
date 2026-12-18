{{-- The account page: the profile, the documents and the password. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('حسابي'))
@section('content')
<div class="row g-4 justify-content-center">
<div class="col-lg-4">
<div class="wg-card p-4 h-100">
<div class="d-flex align-items-center gap-3">
@if ($user->avatar_path)
  <img class="wg-avatar wg-avatar-img" src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" style="width:64px;height:64px">
@else
  <div class="wg-avatar" style="width:64px;height:64px;font-size:25px">{{ mb_substr($user->name,0,1) }}</div>
@endif
<div>

<h1 class="wg-title h4 mb-0">{{ $user->name }}</h1>
<small class="wg-muted">{{ $user->email }}</small>
</div>
</div>
<hr>
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('نوع الحساب') }}</span><b>{{ ['admin'=>'إدارة','driver'=>'كابتن','passenger'=>'راكب'][$user->role ?? 'passenger'] ?? 'مستخدم' }}</b></div>
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('المركز') }}</span><b>{{ \App\Support\Cities::label($user->city) }}</b></div>
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('الرحلات المكتملة') }}</span><b>{{ \App\Support\Digits::ar((string) $completedTrips) }}</b></div>
@if($user->role!=='driver')
{{-- A rider's own page, with what a captain's page already shows him about himself. --}}
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('تقييمك من الكباتن') }}</span><b>@if($riderRating)<i class="fa-solid fa-star" style="color:#e0a526"></i> {{ \App\Support\Digits::ar(number_format($riderRating, 1)) }} <small class="wg-muted">({{ \App\Support\Digits::ar((string) $riderRatingCount) }})</small>@else <span class="wg-muted">{{ __('لسه من غير تقييم') }}</span>@endif</b></div>
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('رصيد المحفظة') }}</span><b><a href="{{ route('wallet') }}">{{ \App\Support\Digits::ar(number_format((float) $user->wallet_balance_egp, 2)) }} ج.م</a></b></div>
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('الموبايل') }}</span><b>@if($user->phone_verified_at)<i class="fa-solid fa-circle-check text-success"></i> {{ __('موثّق') }}@else <span class="wg-muted">{{ __('لسه ما اتوثّقش') }}</span>@endif</b></div>
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('معانا من') }}</span><b>{{ \App\Support\Dates::date($user->created_at) }}</b></div>
@endif
@if($user->role==='driver')
@php $ratingQ = \App\Models\Ride::where('driver_id', $user->id)->whereNotNull('driver_rating'); $ratingAvg = (clone $ratingQ)->avg('driver_rating'); $ratingN = (clone $ratingQ)->count(); @endphp
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('تقييم الركاب') }}</span><b><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ $ratingAvg ? \App\Support\Digits::ar(number_format($ratingAvg, 1)) : '—' }} <small class="wg-muted">({{ \App\Support\Digits::ar((string) $ratingN) }})</small></b></div>
<div class="d-flex justify-content-between py-2"><span class="wg-muted">{{ __('صافي الأرباح') }}</span><b class="text-success">{{ \App\Support\Digits::ar(number_format($driverEarnings,2)) }} ج.م</b></div>
<div class="small wg-muted mt-3">
<div class="fw-bold mb-1">{{ __('حالة التحقق:') }}</div>
@if($user->verification_status==='approved')
<span class="badge text-bg-success">{{ __('معتمد ومفعّل') }}</span>
@elseif($user->verification_status==='rejected')
<span class="badge text-bg-danger">{{ __('مرفوض') }}</span>
@else
<span class="badge wg-pill" data-s="pending">{{ __('قيد المراجعة') }}</span>
@endif
</div>
@endif
</div>
</div>

<div class="col-lg-7">
<div class="wg-card p-4">

<h2 class="wg-title h4 mb-4">{{ __('بيانات حسابك') }}</h2>
<form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="row g-3">
@csrf @method('PUT')
<input type="hidden" name="form_type" value="profile">
<div class="col-md-6"><label class="form-label">{{ __('الاسم بالكامل') }}</label><input name="name" class="form-control" value="{{ old('name',$user->name) }}" required></div>
<div class="col-md-6"><label class="form-label">{{ __('رقم الموبايل') }}</label><input name="phone" class="form-control" value="{{ old('phone',$user->phone) }}" placeholder="01xxxxxxxxx"></div>
@php
// The date of birth takes a Carbon value or a string from an old database, and an empty value stays empty instead of crashing the page.
  $dobValue = old('date_of_birth');
  if (! $dobValue) {
      $dobValue = $user->date_of_birth instanceof \DateTimeInterface
          ? $user->date_of_birth->format('Y-m-d')
          : (is_string($user->date_of_birth) && $user->date_of_birth !== '' ? substr($user->date_of_birth, 0, 10) : '');
  }
@endphp
<div class="col-md-6"><label class="form-label" for="dob">{{ __('تاريخ الميلاد') }}</label>
  <input id="dob" type="date" name="date_of_birth" class="form-control" value="{{ $dobValue }}" max="{{ now()->subYears(18)->format('Y-m-d') }}">
  <small class="wg-muted">{{ __('لازم 18 سنة على الأقل.') }}</small>
</div>
<div class="col-12"><label class="form-label">{{ __('مركزك الأساسي') }}</label><select name="city" class="form-select">@foreach(\App\Support\Cities::LABELS as $key => $label)<option value="{{ $key }}" {{ $user->city===$key?'selected':'' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-12">
  <label class="form-label">الصورة الشخصية {{ $user->role==='driver' ? '(مطلوبة للاعتماد)' : '(اختيارية)' }}</label>
  {{-- What he has now, next to the field that replaces it: the page used to say "no file chosen"
         over a photo that was already saved, so he could not tell what he was replacing. --}}
  @if($user->avatar_path)
    <div class="d-flex align-items-center gap-2 mb-2">
      <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:1px solid var(--line)">
      <span class="small wg-muted">{{ __('دي صورتك الحالية — اختار صورة جديدة لو عايز تغيّرها.') }}</span>
    </div>
  @endif
  <input type="file" name="avatar" class="form-control" accept="image/jpeg,image/png,image/webp" data-pick-preview="avatarPreview" @if($user->avatar_path) data-has-file="1" @endif>
  <img id="avatarPreview" alt="" hidden style="max-width:140px;max-height:140px;border-radius:12px;margin-top:.5rem;display:block;object-fit:cover">
</div>
<div class="col-12"><button class="wg-btn-primary">{{ __('حفظ التغييرات') }}</button></div>
</form>

@if($user->role==='driver')
<hr>
<div class="mt-4"></div>
<h3 class="wg-title h5 mb-3">{{ __('مستندات التحقق') }}</h3>
<form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="row g-3">
@csrf @method('PUT')
<input type="hidden" name="form_type" value="documents">
<div class="col-md-6">
<label class="form-label">{{ __('بيانات المركبة') }}</label>
<input type="text" name="vehicle_details" class="form-control" value="{{ old('vehicle_details', $user->vehicle_details) }}" placeholder="مثال: تويوتا كورولا 2020 أبيض">
</div>
<div class="col-md-4">
<label class="form-label">صورة البطاقة (الأمامية)</label>
<input type="file" name="id_front" class="form-control" accept="image/*,.pdf" data-pick-preview="idFrontPreview" @if($user->id_front_path) data-has-file="1" @endif>
@if($user->id_front_path)
  {{-- The picture he already sent, so he sees what he is replacing instead of a bare tick. --}}
  <a href="{{ route('profile.document', 'front') }}" target="_blank" rel="noopener" class="d-block mt-2">
    <img src="{{ route('profile.document', 'front') }}" alt="{{ __('البطاقة (أمام)') }}" style="max-width:100%;max-height:180px;border-radius:12px;display:block;object-fit:cover;border:1px solid var(--line)">
  </a>
  <small class="text-success"><i class="fa-solid fa-check ms-1"></i>{{ __('تم الرفع — دي الصورة المحفوظة') }}</small>
@endif
<img id="idFrontPreview" alt="" hidden style="max-width:100%;max-height:180px;border-radius:12px;margin-top:.5rem;display:block;object-fit:cover">
</div>
<div class="col-md-4">
<label class="form-label">صورة البطاقة (الخلفية)</label>
<input type="file" name="id_back" class="form-control" accept="image/*,.pdf" data-pick-preview="idBackPreview" @if($user->id_back_path) data-has-file="1" @endif>
@if($user->id_back_path)
  <a href="{{ route('profile.document', 'back') }}" target="_blank" rel="noopener" class="d-block mt-2">
    <img src="{{ route('profile.document', 'back') }}" alt="{{ __('البطاقة (خلف)') }}" style="max-width:100%;max-height:180px;border-radius:12px;display:block;object-fit:cover;border:1px solid var(--line)">
  </a>
  <small class="text-success"><i class="fa-solid fa-check ms-1"></i>{{ __('تم الرفع — دي الصورة المحفوظة') }}</small>
@endif
<img id="idBackPreview" alt="" hidden style="max-width:100%;max-height:180px;border-radius:12px;margin-top:.5rem;display:block;object-fit:cover">
</div>
<div class="col-md-4">
<label class="form-label">{{ __('رخصة القيادة') }}</label>
<input type="file" name="license_document" class="form-control" accept="image/*,.pdf" data-pick-preview="licensePreview" @if($user->license_document_path) data-has-file="1" @endif>
@if($user->license_document_path)
  <a href="{{ route('profile.document', 'license') }}" target="_blank" rel="noopener" class="d-block mt-2">
    <img src="{{ route('profile.document', 'license') }}" alt="{{ __('رخصة القيادة') }}" style="max-width:100%;max-height:180px;border-radius:12px;display:block;object-fit:cover;border:1px solid var(--line)">
  </a>
  <small class="text-success"><i class="fa-solid fa-check ms-1"></i>{{ __('تم الرفع — دي الصورة المحفوظة') }}</small>
@endif
<img id="licensePreview" alt="" hidden style="max-width:100%;max-height:180px;border-radius:12px;margin-top:.5rem;display:block;object-fit:cover">
</div>
<div class="col-12">
<button class="wg-btn-primary">{{ __('رفع المستندات') }}</button>
{{-- The real state of the account, not a fixed sentence saying "we will review it" even after approval. --}}
@if($user->verification_status === 'approved')
  <div class="alert alert-success small mt-3 mb-0"><i class="fa-solid fa-circle-check ms-1"></i>{{ __('حسابك معتمد. لو رفعت مستند جديد، هنراجعه الأول قبل أي تغيير في حالة الاعتماد.') }}</div>
@elseif($user->verification_status === 'rejected')
  <div class="alert alert-danger small mt-3 mb-0"><i class="fa-solid fa-triangle-exclamation ms-1"></i>{{ __('المستندات اترفضت. ارفع صور واضحة تاني وهنراجعها من جديد.') }}</div>
@else
  <div class="small wg-muted d-block mt-2">{{ __('مستنداتك قيد المراجعة من قبل الإدارة. هتعرف من الإشعارات أول ما تتاعتمد.') }}</div>
@endif
</div>
</form>
@endif

<hr>
<div class="d-flex justify-content-between align-items-center">
<div><b>{{ __('كلمة المرور') }}</b><div class="small wg-muted">{{ __('تقدر تغيّرها من هنا في أي وقت.') }}</div></div>
<button type="button" class="wg-btn-soft" data-bs-toggle="collapse" data-bs-target="#passwordChange">{{ __('تغيير كلمة المرور') }}</button>
</div>
<div class="collapse mt-3" id="passwordChange">
<form action="{{ route('password.update') }}" method="POST" class="row g-2">
@csrf @method('PUT')
<div class="col-md-4"><input type="password" name="current_password" class="form-control" placeholder="كلمة المرور الحالية" required></div>
<div class="col-md-4"><input type="password" name="password" class="form-control" placeholder="كلمة المرور الجديدة" required></div>
<div class="col-md-4"><input type="password" name="password_confirmation" class="form-control" placeholder="تأكيد كلمة المرور" required></div>
<div class="col-12"><button class="wg-btn-primary">{{ __('حفظ كلمة المرور الجديدة') }}</button></div>
</form>
</div>
</div>
</div>
</div>
<section class="wg-card p-4 mt-4" id="dangerZone">
  <h2 class="wg-title h6 mb-2">{{ __('حذف الحساب') }}</h2>
  <p class="wg-sub mb-3">{{ __('حذف نهائي، مفيش رجوع بعديه. بياناتك الشخصية بتتشال، وسجل رحلاتك بيفضل مجهول بدون اسمك.') }}</p>
  <form action="{{ route('account.destroy') }}" method="POST" class="row g-2" data-confirm="{{ __('حذف الحساب نهائياً؟ مش هتقدر ترجع بعد كده.') }}" data-confirm-danger="1" data-confirm-ok="{{ __('احذف حسابي') }}">
    @csrf @method('DELETE')
    <div class="col-md-5"><label class="form-label" for="deletePassword">{{ __('كلمة المرور للتأكيد') }}</label><input id="deletePassword" type="password" name="password" class="form-control" required autocomplete="current-password"></div>
    <div class="col-md-4 d-flex align-items-end"><button class="wg-btn-danger w-100" type="submit"><i class="fa-solid fa-trash"></i> {{ __('حذف الحساب نهائياً') }}</button></div>
  </form>
</section>
@endsection

@section('scripts')
<script>
/* الصورة اللي اختارها بتظهر تحت الخانة فوراً، قبل أي رفع. ملف PDF بيظهر باسمه بدل الصورة. */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-pick-preview]').forEach((input) => {
    input.addEventListener('change', () => {
      const img = document.getElementById(input.dataset.pickPreview);
      const file = input.files && input.files[0];
      let note = input.parentElement.querySelector('[data-pick-note]');
      if (!note) {
        note = document.createElement('small');
        note.className = 'wg-muted d-block mt-1';
        note.setAttribute('data-pick-note', '1');
        if (img && img.parentElement === input.parentElement) { img.insertAdjacentElement('afterend', note); }
        else { input.insertAdjacentElement('afterend', note); }
      }
      if (!file) {
        if (img) { img.hidden = true; img.removeAttribute('src'); }
        note.textContent = '';
        return;
      }
      if (file.type && file.type.indexOf('image/') === 0) {
        if (img) { img.src = URL.createObjectURL(file); img.hidden = false; }
        note.textContent = 'الصورة الجديدة اللي اخترتها — لسه محتاجة حفظ.';
      } else {
        if (img) { img.hidden = true; img.removeAttribute('src'); }
        note.textContent = file.name;
      }
    });
  });
});
</script>
@endsection
