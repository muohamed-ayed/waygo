@extends('layouts.app')
@section('title', 'WAYGO | ' . __('كارت العضوية'))
@push('styles')
<style>
/* One card, held in the hand. Everything else on the page is quiet so the card is the only
   thing that looks expensive. */
.mc-wrap{max-width:520px}
.mc{position:relative;border-radius:22px;padding:20px 20px 16px;overflow:hidden;color:#f6f1e2;
  background:
    radial-gradient(120% 90% at 100% 0%,rgba(201,162,39,.30),transparent 55%),
    radial-gradient(90% 70% at 0% 100%,rgba(46,196,166,.18),transparent 60%),
    linear-gradient(150deg,#101a24 0%,#0b1418 48%,#1a1a12 100%);
  border:1px solid rgba(201,162,39,.38);
  box-shadow:0 18px 40px -22px rgba(0,0,0,.9),inset 0 1px 0 rgba(255,255,255,.06)}
.mc:before{content:"";position:absolute;inset:0;background:
  repeating-linear-gradient(115deg,rgba(255,255,255,.035) 0 1px,transparent 1px 26px);pointer-events:none}
.mc-top{display:flex;align-items:center;justify-content:space-between;gap:10px;position:relative;z-index:1}
.mc-mark{display:flex;align-items:center;gap:8px;font-weight:800;letter-spacing:.14em;font-size:12.5px;color:rgba(246,241,226,.9)}
.mc-mark i{color:#f0cf6a;font-size:15px}
.mc-tag{font-size:10.5px;font-weight:800;letter-spacing:.06em;padding:4px 10px;border-radius:999px;
  border:1px solid rgba(201,162,39,.5);color:#f0cf6a;background:rgba(201,162,39,.10)}
.mc-chip{width:38px;height:28px;border-radius:7px;margin:16px 0 0;position:relative;z-index:1;
  background:linear-gradient(135deg,#e8cd78,#b8933a 55%,#f3e2a4);box-shadow:inset 0 0 0 1px rgba(0,0,0,.18)}
.mc-chip:before,.mc-chip:after{content:"";position:absolute;background:rgba(0,0,0,.22)}
.mc-chip:before{inset:9px 6px auto;height:1px}
.mc-chip:after{inset:17px 6px auto;height:1px}
.mc-name{margin-top:14px;position:relative;z-index:1}
.mc-name small{display:block;font-size:11px;letter-spacing:.10em;color:rgba(246,241,226,.62);margin-bottom:2px}
.mc-name b{font-size:21px;font-weight:800;color:#fffdf6;letter-spacing:.01em}
.mc-foot{display:flex;justify-content:space-between;align-items:flex-end;gap:14px;margin-top:16px;position:relative;z-index:1}
.mc-foot small{display:block;font-size:10.5px;letter-spacing:.08em;color:rgba(246,241,226,.60);margin-bottom:3px}
.mc-no{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:15px;font-weight:700;color:#f0cf6a;letter-spacing:.12em;direction:ltr}
.mc-exp{font-size:13.5px;font-weight:700;color:#fdfaf1;direction:ltr}
.mc-off .mc-no,.mc-off .mc-name b{color:rgba(246,241,226,.45)}
.mc-off{border-style:dashed;border-color:rgba(255,255,255,.18);box-shadow:none}
.mc-off .mc-chip{filter:grayscale(1);opacity:.5}

.mc-stamps{margin-top:14px;border-radius:16px;border:1px solid var(--line);background:var(--surface-2);padding:14px}
.mc-stamps-head{display:flex;justify-content:space-between;align-items:baseline;gap:10px;margin-bottom:10px}
.mc-rail{display:flex;gap:8px}
.mc-dot{flex:1;height:34px;border-radius:10px;display:grid;place-items:center;font-size:12px;font-weight:800;
  border:1px dashed color-mix(in srgb,var(--wg-gold,#c9a227) 55%,transparent);color:var(--muted)}
.mc-dot[data-on="1"]{border:1px solid transparent;color:#14140c;
  background:linear-gradient(135deg,#f0cf6a,#c9a227);box-shadow:0 4px 12px -6px rgba(201,162,39,.9)}

.mc-perks{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px}
.mc-perk{border:1px solid var(--line);border-radius:14px;padding:10px 8px;text-align:center;background:var(--surface-2)}
.mc-perk i{display:block;font-size:15px;color:var(--primary);margin-bottom:5px}
.mc-perk b{display:block;font-size:12.5px}
.mc-perk span{font-size:11px;color:var(--muted)}
@media (max-width:400px){.mc-perks{grid-template-columns:1fr 1fr}}

.pk-title{display:flex;justify-content:space-between;align-items:baseline;margin:22px 0 10px}
.pk-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
@media (max-width:560px){.pk-grid{grid-template-columns:1fr;gap:8px}.pk{padding:12px 13px;gap:6px}.pk form{margin-top:4px}}
.pk{border:1px solid var(--line);border-radius:16px;padding:14px;background:var(--surface-2);display:flex;flex-direction:column;gap:8px}
.pk b.n{font-size:14.5px}
.pk .amt{font-size:19px;font-weight:800;line-height:1.25}
.pk .was-save{display:flex;align-items:baseline;gap:8px;flex-wrap:wrap;margin-top:1px}
.pk .was{font-size:11.5px;color:var(--muted);text-decoration:line-through}
.pk .save{font-size:11.5px;font-weight:800;color:var(--wg-gold,#c9a227);background:rgba(201,162,39,.12);padding:1px 7px;border-radius:999px}
.pk .meta{font-size:11.5px;color:var(--muted)}
.pk form{margin-top:auto}
</style>
@endpush
@section('content')
@php
  $money = fn ($n) => \App\Support\Digits::money((float) $n, 2);
  $num = fn ($n) => \App\Support\Digits::ar((string) (int) $n);
@endphp
<div class="mc-wrap">
  <div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('العضوية') }}</bdi></div>
  <h1 class="wg-title h3 mb-1">{{ __('كارت عضوية WAYGO') }}</h1>
  <p class="wg-muted mb-3">{{ __('كارت واحد، خصم على كل حجز، ومقعد مجاني كل 6 رحلات.') }}</p>

  <div class="mc{{ $card ? '' : ' mc-off' }}">
    <div class="mc-top">
      <span class="mc-mark"><i class="fa-solid fa-tree"></i> WAYGO</span>
      <span class="mc-tag">{{ $active ? __('عضوية سنوية') : __('معاينة') }}</span>
    </div>
    <div class="mc-chip"></div>
    <div class="mc-name">
      <small>{{ __('صاحب الكارت') }}</small>
      <b>{{ auth()->user()->name }}</b>
    </div>
    <div class="mc-foot">
      <div>
        <small>{{ __('رقم الكارت') }}</small>
        <div class="mc-no">{{ $card?->card_no ?? '•••• •••• ••••' }}</div>
      </div>
      <div class="text-end">
        <small>{{ __('ينتهي') }}</small>
        <div class="mc-exp">{{ $card ? \App\Support\Dates::dateFull($card->expires_on) : '— / —' }}</div>
      </div>
    </div>
  </div>

  @if($active)
    <div class="mc-stamps">
      <div class="mc-stamps-head">
        <b>{{ __('أختامك') }}</b>
        <span class="small wg-muted">{{ __(':a من :b أختام', ['a' => $num($card->stamps), 'b' => $num($stampsNeeded)]) }}</span>
      </div>
      <div class="mc-rail">
        @for($i = 1; $i <= $stampsNeeded; $i++)
          <div class="mc-dot" data-on="{{ $i <= $card->stamps ? '1' : '0' }}">{{ $i <= $card->stamps ? '✓' : '' }}</div>
        @endfor
      </div>
      <p class="small wg-muted mt-2 mb-0">{{ __('فاضل :n رحلة على مقعد مجاني.', ['n' => $num(max(0, $stampsNeeded - $card->stamps))]) }}</p>
    </div>
  @else
    <div class="d-grid mt-3">
      <form method="POST" action="{{ route('membership.join') }}">@csrf
        <button class="wg-btn-primary w-100">{{ __('إصدار الكارت بـ:price', ['price' => $money($settings->membership_price_egp ?? 150)]) }}</button>
      </form>
    </div>
  @endif

  <div class="mc-perks">
    <div class="mc-perk"><i class="fa-solid fa-percent"></i><b>{{ \App\Support\Digits::percent((int) ($settings->membership_discount_pct ?? 10)) }}</b><span>{{ __('خصم على الرسوم') }}</span></div>
    <div class="mc-perk"><i class="fa-solid fa-ticket"></i><b>{{ $num($stampsNeeded) }} {{ __('رحلات') }}</b><span>{{ __('= مقعد مجاني') }}</span></div>
    <div class="mc-perk"><i class="fa-solid fa-calendar-days"></i><b>{{ __('سنة') }}</b><span>{{ __('صلاحية الكارت') }}</span></div>
  </div>

  @php($packages = config('waygo.packages', []))
  @php($packageFare = (float) config('waygo.package_fare', 0))
  @if(!empty($packages))
    <div class="pk-title">
      <b>{{ __('باقات الرحلات') }}</b>
      <span class="small wg-muted">{{ __('تدفع مرة، تركب كام مرة') }}</span>
    </div>
    <div class="pk-grid">
      @foreach($packages as $key => $pkg)
        @php($rides = (int) ($pkg['rides'] ?? 0))
        @php($price = (float) $pkg['price'])
        @php($worth = round($rides * $packageFare, 2))
        @php($saving = max(0, round($worth - $price, 2)))
        <div class="pk">
          <b class="n">{{ $num($rides) }} {{ __('رحلات') }}</b>
          <div>
            <div class="amt">{{ $money($price) }}</div>
            @if($saving > 0)
              <div class="was-save"><span class="was">{{ $money($worth) }}</span><span class="save">{{ __('توفير') }} {{ $money($saving) }}</span></div>
            @endif
          </div>
          <div class="meta">{{ __('صالح :d يوم', ['d' => $num($pkg['valid_days'] ?? 30)]) }} · {{ $num($packageFare) }} {{ __('ج.م للرحلة') }}</div>
          <form method="POST" action="{{ route('membership.package.buy', $key) }}">@csrf
            <input type="hidden" name="method" value="card">
            <button type="submit" class="wg-btn-soft w-100">{{ __('اشتري') }}</button>
          </form>
        </div>
      @endforeach
    </div>
    <p class="small wg-muted mt-2">{{ __('خصم الباقة بيتطبق تلقائي على أجرة رحلاتك.') }}</p>
  @endif
</div>
@endsection
