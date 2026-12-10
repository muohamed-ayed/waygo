@extends('layouts.app')
@section('title', 'WAYGO | ' . __('كارت العضوية'))
@push('styles')
<style>
.wg-mcard{position:relative;border-radius:20px;padding:22px;background:linear-gradient(135deg,#1b2233,#0d1220 60%,#2a2413);border:1px solid rgba(201,162,39,.45);overflow:hidden;color:#f7f2e3}
.wg-mcard .lbl{font-size:12px;letter-spacing:.02em;color:rgba(247,242,227,.78)}
.wg-mcard .val{font-size:15px;font-weight:700;color:#fdfaf1}
.wg-mcard .brand{font-size:12px;letter-spacing:.16em;color:rgba(247,242,227,.72)}
.wg-mcard .no{font-size:18px;font-weight:800;letter-spacing:.16em;color:#f0cf6a}
.wg-mcard .name{font-size:22px;font-weight:800;color:#fffdf6}
.wg-mcard .tree{color:#f0cf6a}
.wg-mcard:after{content:"";position:absolute;inset:-40% -10% auto auto;width:260px;height:260px;background:radial-gradient(circle,rgba(201,162,39,.25),transparent 65%)}
.wg-stamp{width:34px;height:34px;border-radius:50%;border:1px dashed rgba(201,162,39,.6);display:flex;align-items:center;justify-content:center;font-size:.8rem}
.wg-mcard.is-preview{opacity:.74}
.wg-mcard.is-preview .no{font-size:1rem;letter-spacing:0}
.wg-stamp[data-on="1"]{background:#c9a227;border-style:solid;color:#141414;font-weight:700}
</style>
@endpush
@section('content')
{{-- Annual membership card: fee discount and six-stamp loyalty sheet (simulated). --}}
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('العضوية') }}</bdi></div>
<h1 class="wg-title h3 mb-1">{{ __('كارت عضوية WAYGO') }}</h1>
<p class="wg-muted mb-3">{{ __('خصم على رسوم الحجز في كل رحلة، وختم على كل رحلة مكتملة — ٦ أختام = مقعد مجاني.') }}</p>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="wg-mcard mb-3{{ $card ? '' : ' is-preview' }}">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="brand">WAYGO MEMBER</div>
          <div class="name">{{ auth()->user()->name }}</div>
        </div>
        <i class="fa-solid fa-tree fa-lg tree"></i>
      </div>
      <div class="mt-4 d-flex justify-content-between align-items-end gap-3">
        <div>
          <div class="lbl">{{ __('رقم الكارت') }}</div>
          <div class="no">{{ $card?->card_no ?? __('لسه مفيش كارت') }}</div>
        </div>
        <div class="text-end">
          <div class="lbl">{{ __('ينتهي') }}</div>
          <div class="val">{{ $card ? \App\Support\Digits::ar(\App\Support\Dates::dateFull($card->expires_on)) : '—' }}</div>
        </div>
      </div>
    </div>
    @if($active)
      <div class="wg-card p-3">
        <div class="d-flex justify-content-between mb-2"><b>{{ __('أختامك') }}</b><span class="small wg-muted">{{ __(':n رحلة · خصم :p', ['n' => \App\Support\Digits::ar($card->rides_count), 'p' => \App\Support\Digits::percent((int) $card->discount_pct)]) }}</span></div>
        <div class="d-flex gap-2">
          @for($i = 1; $i <= $stampsNeeded; $i++)
            <div class="wg-stamp" data-on="{{ $i <= $card->stamps ? '1' : '0' }}">{{ \App\Support\Digits::ar($i) }}</div>
          @endfor
        </div>
      </div>
    @endif
  </div>

  <div class="col-lg-6">
    <div class="wg-card p-4 h-100">
      <h2 class="h6 mb-2">{{ $active ? __('العضوية شغالة') : __('اعمل كارت العضوية') }}</h2>
      <ul class="small wg-muted">
        <li>{{ __('خصم :p على رسوم الحجز في كل رحلة ميكروباص.', ['p' => \App\Support\Digits::percent((int) ($settings->membership_discount_pct ?? 10))]) }}</li>
        <li>{{ __('ختم على كل رحلة مكتملة، و٦ أختام تعني مقعد مجاني (محاكاة).') }}</li>
        <li>{{ __('الكارت سنوي وبيتجدد بعد سنة من الإصدار.') }}</li>
        <li>{{ __('الدفع تجريبي في النسخة الحالية: :price للسنة.', ['price' => \App\Support\Digits::money((float) ($settings->membership_price_egp ?? 150))]) }}</li>
      </ul>
      @unless($active)
        <form method="POST" action="{{ route('membership.join') }}">@csrf
          <button class="wg-btn-primary w-100">{{ __('إصدار الكارت') }}</button>
        </form>
      @else
        <a class="wg-btn-ghost w-100 text-center" href="{{ route('intercity.index') }}">{{ __('احجز رحلة وابدأ تجمع أختام') }}</a>
      @endunless

    </div>
  </div>
      {{-- Packages sit here, next to the card, and never inside the booking flow.
           Every number comes from config('waygo.packages'); empty it and the block disappears. --}}
      @php($packages = config('waygo.packages', []))
      @php($packageFare = (float) config('waygo.package_fare', 0))
      @if(!empty($packages))
        <div class="wg-card p-3 mt-3" id="packagesCard">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <b>{{ __('باقات') }}</b><span class="small wg-muted">{{ __('مشاويرك جاهزة') }}</span>
          </div>
          <div class="wg-packages-grid">
            @foreach($packages as $key => $pkg)
              @php($rides = (int) ($pkg['rides'] ?? 0))
              @php($price = (float) $pkg['price'])
              @php($worth = round($rides * $packageFare, 2))
              @php($saving = max(0, round($worth - $price, 2)))
              <div class="wg-package" data-key="{{ $key }}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <b class="d-block">{{ __($pkg['name']) }}</b>
                    @if(!empty($pkg['hint']))<small class="wg-muted d-block">{{ __($pkg['hint']) }}</small>@endif
                    <small class="wg-muted d-block">
                      {{ __(':n رحلة · صالحة :d يوم', ['n' => \App\Support\Digits::ar($rides), 'd' => \App\Support\Digits::ar((int) ($pkg['valid_days'] ?? 30))]) }}
                    </small>
                  </div>
                  <div class="text-end">
                    <b class="d-block">{{ \App\Support\Digits::money($price) }}</b>
                    @if($saving > 0)
                      <small class="wg-muted d-block">{{ __('بدل :price', ['price' => \App\Support\Digits::money($worth, 2)]) }}</small>
                      <small class="d-block" style="color:#2f8f6f">{{ __('توفير :saving', ['saving' => \App\Support\Digits::money($saving, 2)]) }}</small>
                    @endif
                  </div>
                </div>
                <form method="POST" action="{{ route('membership.package.buy', $key) }}" class="mt-2">
                  @csrf
                  <input type="hidden" name="method" value="card">
                  <button type="submit" class="wg-btn-soft w-100">{{ __('اشتري الباقة') }}</button>
                </form>
              </div>
            @endforeach
          </div>
          <p class="small wg-muted mt-2 mb-0">{{ __('الباقة بتتخصم من أجرة الرحلات، والحجز نفسه زي ما هو. الدفع تجريبي في النسخة التجريبية.') }}</p>
        </div>
      @endif
</div>
@endsection