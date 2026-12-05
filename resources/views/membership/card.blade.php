@extends('layouts.app')
@section('title', 'WAYGO | كارت العضوية')
@push('styles')
<style>
.wg-mcard{position:relative;border-radius:20px;padding:22px;background:linear-gradient(135deg,#1b2233,#0d1220 60%,#2a2413);border:1px solid rgba(201,162,39,.45);overflow:hidden}
.wg-mcard:after{content:"";position:absolute;inset:-40% -10% auto auto;width:260px;height:260px;background:radial-gradient(circle,rgba(201,162,39,.25),transparent 65%)}
.wg-stamp{width:34px;height:34px;border-radius:50%;border:1px dashed rgba(201,162,39,.6);display:flex;align-items:center;justify-content:center;font-size:.8rem}
.wg-stamp[data-on="1"]{background:#c9a227;border-style:solid;color:#141414;font-weight:700}
</style>
@endpush
@section('content')
{{-- Annual membership card: fee discount and six-stamp loyalty sheet (simulated). --}}
<div class="wg-eyebrow">WAYGO / العضوية</div>
<h1 class="wg-title h3 mb-1">كارت عضوية WAYGO</h1>
<p class="wg-muted mb-3">خصم على رسوم الحجز في كل رحلة، وختم على كل رحلة مكتملة — ٦ أختام = مقعد مجاني.</p>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="wg-mcard mb-3">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small" style="opacity:.75">WAYGO MEMBER</div>
          <div class="h4 mb-0">{{ auth()->user()->name }}</div>
        </div>
        <i class="fa-solid fa-tree fa-lg" style="color:#c9a227"></i>
      </div>
      <div class="mt-4 d-flex justify-content-between align-items-end">
        <div>
          <div class="small" style="opacity:.7">رقم الكارت</div>
          <div style="letter-spacing:.18em;font-weight:700">{{ $card?->card_no ?? '— — —' }}</div>
        </div>
        <div class="text-end">
          <div class="small" style="opacity:.7">ينتهي</div>
          <div>{{ \App\Support\Dates::date($card?->expires_on) }}</div>
        </div>
      </div>
    </div>
    @if($active)
      <div class="wg-card p-3">
        <div class="d-flex justify-content-between mb-2"><b>أختامك</b><span class="small wg-muted">{{ $card->rides_count }} رحلة · خصم {{ (int) $card->discount_pct }}%</span></div>
        <div class="d-flex gap-2">
          @for($i = 1; $i <= $stampsNeeded; $i++)
            <div class="wg-stamp" data-on="{{ $i <= $card->stamps ? '1' : '0' }}">{{ $i }}</div>
          @endfor
        </div>
      </div>
    @endif
  </div>

  <div class="col-lg-6">
    <div class="wg-card p-4 h-100">
      <h2 class="h6 mb-2">{{ $active ? 'العضوية شغالة' : 'اعمل كارت العضوية' }}</h2>
      <ul class="small wg-muted">
        <li>خصم {{ (int) ($settings->membership_discount_pct ?? 10) }}% على رسوم الحجز في كل رحلة ميكروباص.</li>
        <li>ختم على كل رحلة مكتملة، و٦ أختام تعني مقعد مجاني (محاكاة).</li>
        <li>الكارت سنوي وبيتجدد بعد سنة من الإصدار.</li>
        <li>الدفع تجريبي في النسخة الحالية: {{ number_format((float) ($settings->membership_price_egp ?? 150), 0) }} ج.م للسنة.</li>
      </ul>
      @unless($active)
        <form method="POST" action="{{ route('membership.join') }}">@csrf
          <button class="wg-btn-primary w-100">إصدار الكارت</button>
        </form>
      @else
        <a class="wg-btn-ghost w-100 text-center" href="{{ route('intercity.index') }}">احجز رحلة وابدأ تجمع أختام</a>
      @endunless
    </div>
  </div>
</div>
@endsection
