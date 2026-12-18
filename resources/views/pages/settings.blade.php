{{-- The account settings. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('الإعدادات'))
@section('content')
@php $role = auth()->user()->role; @endphp
<div class="wg-page-head"><div><h1 class="wg-title">{{ __('الإعدادات') }}</h1><p class="wg-sub mb-0">{{ __('كل اختيار بيتطبق فوراً وبيتحفظ على جهازك.') }}</p></div><button class="wg-btn-ghost" id="prefReset"><i class="fa-solid fa-rotate-left"></i> {{ __('رجّع الافتراضي') }}</button></div>

<div class="row g-4">
  <div class="col-lg-6"><section class="wg-card p-4 h-100">
    <h2 class="wg-title h5 mb-3"><i class="fa-solid fa-palette me-2"></i>{{ __('المظهر') }}</h2>
    <div class="wg-set-row"><div><b>{{ __('الثيم') }}</b><small>{{ __('فاتح أو داكن أو حسب جهازك') }}</small></div>
      <div class="wg-seg" data-pref="theme" data-default="dark"><button data-v="light">{{ __('فاتح') }}</button><button data-v="dark">{{ __('داكن') }}</button><button data-v="system">{{ __('تلقائي') }}</button></div></div>
    <div class="wg-set-row"><div><b>{{ __('حجم الخط') }}</b><small>{{ __('كبّر النص لو محتاج قراءة أريح') }}</small></div>
      <div class="wg-seg" data-pref="text" data-default="normal"><button data-v="normal">{{ __('عادي') }}</button><button data-v="large">{{ __('كبير') }}</button><button data-v="xl">{{ __('كبير جداً') }}</button></div></div>
    <div class="wg-set-row"><div><b>{{ __('كثافة العرض') }}</b><small>{{ __('مريح أو مضغوط') }}</small></div>
      <div class="wg-seg" data-pref="density" data-default="comfy"><button data-v="comfy">{{ __('مريح') }}</button><button data-v="compact">{{ __('مضغوط') }}</button></div></div>
    <div class="wg-set-row"><div><b>{{ __('نوع الخريطة') }}</b><small>{{ __('خريطة طريق، أو قمر صناعي بأسماء الأماكن، على كل صفحة فيها خريطة') }}</small></div>
      <div class="wg-seg" data-pref="mapType" data-default="roadmap"><button data-v="roadmap">{{ __('خريطة طريق') }}</button><button data-v="hybrid">{{ __('قمر + أسماء') }}</button></div></div>
    <div class="wg-set-row"><div><b>{{ __('اللغة') }}</b><small>{{ __('عربي أو إنجليزي') }}</small></div>
      <div class="wg-seg"><a class="{{ app()->getLocale() === 'ar' ? 'on' : '' }}" href="{{ route('locale.switch', 'ar') }}">العربية</a><a class="{{ app()->getLocale() === 'en' ? 'on' : '' }}" href="{{ route('locale.switch', 'en') }}">إنجليزي</a></div></div>
  </section></div>

  <div class="col-lg-6"><section class="wg-card p-4 h-100">
    <h2 class="wg-title h5 mb-3"><i class="fa-solid fa-universal-access me-2"></i>{{ __('إمكانية الوصول') }}</h2>
    <div class="wg-set-row"><div><b>{{ __('الحركة') }}</b><small>{{ __('كاملة، أو مخففة لو الحركة بتتعبك') }}</small></div>
      <div class="wg-seg" data-pref="motion" data-default="full"><button data-v="full">{{ __('كاملة') }}</button><button data-v="reduced">{{ __('مخففة') }}</button></div></div>
    <div class="wg-set-row"><div><b>{{ __('تباين عالي') }}</b><small>{{ __('حدود وألوان أوضح') }}</small></div><label class="wg-switch"><input type="checkbox" data-pref-bool="contrast" data-on="high"><span></span></label></div>
    <div class="wg-set-row"><div><b>{{ __('صوت التنبيهات') }}</b><small>{{ __('نغمة عند وصول طلب أو رسالة') }}</small></div><label class="wg-switch"><input type="checkbox" id="prefSound"><span></span></label></div>
    <div class="wg-set-row"><div><b>{{ __('اهتزاز الجهاز') }}</b><small>{{ __('اهتزاز خفيف مع التنبيهات على الموبايل') }}</small></div><label class="wg-switch"><input type="checkbox" data-pref-bool="haptics" data-on="1"><span></span></label></div>
  </section></div>

  <div class="col-lg-6"><section class="wg-card p-4 h-100">
    <h2 class="wg-title h5 mb-3"><i class="fa-solid fa-map me-2"></i>{{ __('الخريطة والوحدات') }}</h2>
    <div class="wg-set-row"><div><b>{{ __('وحدة المسافة') }}</b><small>{{ __('كيلومتر أو ميل') }}</small></div>
      <div class="wg-seg" data-pref="units" data-default="km"><button data-v="km">{{ __('كم') }}</button><button data-v="mi">{{ __('ميل') }}</button></div></div>
    @if($role === 'passenger')
    <div class="wg-set-row"><div><b>{{ __('حدد موقعي تلقائياً') }}</b><small>{{ __('أول ما تفتح صفحة الطلب') }}</small></div><label class="wg-switch"><input type="checkbox" data-pref-bool="autoLocate" data-on="1"><span></span></label></div>
    @endif
  </section></div>

  <div class="col-lg-6"><section class="wg-card p-4 h-100">
    <h2 class="wg-title h5 mb-3"><i class="fa-solid fa-shield-halved me-2"></i>{{ __('الخصوصية والبيانات') }}</h2>
    <p class="small wg-muted">{{ __('الإعدادات دي محفوظة على جهازك بس، مش على السيرفر.') }}</p>
    <div class="d-flex flex-wrap gap-2 mb-3"><button class="wg-btn-soft" id="clearCache"><i class="fa-solid fa-broom"></i> {{ __('امسح الأماكن المخزنة مؤقتاً') }}</button></div>
    <div class="d-flex flex-wrap gap-2"><a class="wg-btn-soft" href="{{ route('privacy') }}">{{ __('سياسة الخصوصية') }}</a><a class="wg-btn-soft" href="{{ route('terms') }}">{{ __('شروط الاستخدام') }}</a><a class="wg-btn-soft" href="{{ route('profile.show') }}">{{ __('بيانات الحساب') }}</a><a class="wg-btn-soft" href="{{ route('support.index') }}">{{ __('الدعم') }}</a></div>
  </section></div>
</div>
@endsection

@section('scripts')
<script>
/* The page bundle is deferred, so it is not defined while this block is parsed. Waiting for
   DOMContentLoaded keeps every control on this page bound instead of dying on a missing WG. */
document.addEventListener('DOMContentLoaded', () => {
  const P = WG.prefs;
  document.querySelectorAll('.wg-seg[data-pref]').forEach((seg) => {
    const k = seg.dataset.pref, cur = P.val(k, seg.dataset.default);
    const mark = (v) => seg.querySelectorAll('button').forEach((b) => b.classList.toggle('on', b.dataset.v === v));
    mark(cur);
    seg.querySelectorAll('button').forEach((b) => b.onclick = () => { P.set(k, b.dataset.v); mark(b.dataset.v); WG.toast(@json(__('اتحفظ')), '', 'ok', 1500); });
  });
  document.querySelectorAll('input[data-pref-bool]').forEach((cb) => {
    const k = cb.dataset.prefBool, on = cb.dataset.on, def = cb.dataset.defaultOn === '1';
    const v = P.get()[k];
    cb.checked = v === undefined ? def : v === on || v === true;
    cb.onchange = () => { P.set(k, cb.checked ? (on === '1' ? true : on) : (k === 'contrast' ? '' : false)); };
  });
  const snd = document.getElementById('prefSound');
  snd.checked = localStorage.getItem('wg_mute') !== '1';
  snd.onchange = () => { if (WG.sound?.setMuted) WG.sound.setMuted(!snd.checked); else localStorage.setItem('wg_mute', snd.checked ? '0' : '1'); };
  document.getElementById('prefReset').onclick = () => { P.reset(); location.reload(); };
  document.getElementById('clearCache').onclick = () => {
    Object.keys(localStorage).filter((x) => x.startsWith('wgpoi:')).forEach((x) => localStorage.removeItem(x));
    WG.toast(@json(__('تم المسح')), '', 'ok', 2000);
  };
});
</script>
@endsection
