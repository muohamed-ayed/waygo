@extends('layouts.app')
@section('title', 'WAYGO | ' . __('ديبوزيت الحجز'))
@push('styles')
<style>
.wg-dep-card{max-width:560px;margin:0 auto}
.wg-dep-amt{font-size:2.1rem;font-weight:800;line-height:1.1}
.wg-dep-rows{display:grid;gap:6px}
.wg-dep-rows div{display:flex;justify-content:space-between;gap:10px;font-size:.95rem}
.wg-dep-rows span:last-child{font-weight:700}
.wg-paid{text-align:center;padding:10px 0 2px}
.wg-paid-tick{width:112px;height:112px;display:block;margin:0 auto 6px;transform:scale(.85);opacity:0;animation:wgPop .32s ease-out forwards}
.wg-paid-tick .ring{fill:none;stroke:#2ec4a6;stroke-width:6;stroke-linecap:round;stroke-dasharray:264;stroke-dashoffset:264;animation:wgRing .6s ease-out forwards}
.wg-paid-tick .tick{fill:none;stroke:#fff;stroke-width:7;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:64;stroke-dashoffset:64;animation:wgTick .38s .5s ease-out forwards}
.wg-paid-word{font-size:1.35rem;font-weight:800;opacity:0;animation:wgFade .3s .8s ease-out forwards}
.wg-paid-sub{opacity:0;animation:wgFade .3s 1s ease-out forwards}
@keyframes wgPop{to{transform:scale(1);opacity:1}}
@keyframes wgRing{to{stroke-dashoffset:0}}
@keyframes wgTick{to{stroke-dashoffset:0}}
@keyframes wgFade{to{opacity:1}}
@media (prefers-reduced-motion: reduce){
  .wg-paid-tick,.wg-paid-tick .ring,.wg-paid-tick .tick,.wg-paid-word,.wg-paid-sub{animation:none;opacity:1;transform:none;stroke-dashoffset:0}
}
</style>
@endpush
@section('content')
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('ديبوزيت الحجز') }}</bdi></div>

<div class="wg-dep-card">
  @if($paid)
    <div class="wg-card p-4 wg-paid">
      <svg class="wg-paid-tick" viewBox="0 0 96 96" aria-hidden="true">
        <circle class="ring" cx="48" cy="48" r="42"></circle>
        <path class="tick" d="M30 50 L43 63 L67 37"></path>
      </svg>
      @php($charged = (float) $booking->paid_egp)
      <div class="wg-paid-word">{{ $charged > 0 ? __('تم الدفع') : __('المقعد محجوز') }}</div>
      @if($charged > 0)
        <p class="wg-muted wg-paid-sub mb-3">{{ __('اتخصم :amount من محفظتك، والمقعد :seat محجوز لك.', ['amount' => \App\Support\Digits::money($charged, 2), 'seat' => \App\Support\Digits::ar((string) $booking->seat_no)]) }}</p>
      @else
        {{-- Nothing left the wallet, so the screen must not claim it did. --}}
        <p class="wg-muted wg-paid-sub mb-3">{{ __('المقعد :seat محجوز لك، والديبوزيت هتدفعه للكابتن نقدًا عند الركوب.', ['seat' => \App\Support\Digits::ar((string) $booking->seat_no)]) }}</p>
      @endif
      <a class="wg-btn-primary w-100" href="{{ route('intercity.pickup', $booking) }}">{{ __('اختار مكان الركوب') }} <i class="fa-solid fa-arrow-left"></i></a>
      <a class="wg-btn-ghost w-100 mt-2" href="{{ route('intercity.bookings') }}">{{ __('تذاكري') }}</a>
    </div>
    <script>
      /* The tone is synthesised, so it fires the moment the page paints with the tick instead of
         waiting for an mp3 to download. */
      (function () {
        try { if (window.WG && WG.sound && WG.sound.paid) WG.sound.paid(); } catch (e) {}
      })();
    </script>
  @else
    <div class="wg-card p-4">
      <h1 class="wg-title h4 mb-1">{{ __('ادفع ديبوزيت المقعد') }}</h1>
      <p class="wg-muted mb-3">
        {{ __('من') }} {{ $trip->station?->name_ar }} {{ __('إلى') }} {{ $trip->route?->toStation?->name_ar }} ·
        {{ __('مقعد') }} <b>{{ \App\Support\Digits::ar((string) $booking->seat_no) }}</b> ·
        {{ __('كود الركوب') }} <b class="text-warning">{{ $booking->boarding_code }}</b>
      </p>

      <div class="d-flex justify-content-between align-items-end mb-1">
        <div class="wg-muted small">{{ __('الديبوزيت المطلوب') }}</div>
        <div class="wg-dep-amt">{{ \App\Support\Digits::money((float) $deposit, 2) }}</div>
      </div>
      <div class="wg-dep-rows mt-3 mb-3">
        <div><span class="wg-muted">{{ __('سعر المقعد') }}</span><span>{{ \App\Support\Digits::money((float) $booking->seat_price_egp, 2) }}</span></div>
        <div><span class="wg-muted">{{ __('رسوم الحجز') }}</span><span>{{ \App\Support\Digits::money((float) $booking->fee_egp, 2) }}</span></div>
        @if((float) $booking->discount_egp > 0)
          <div><span class="wg-muted">{{ __('خصم العضوية') }}</span><span>-{{ \App\Support\Digits::money((float) $booking->discount_egp, 2) }}</span></div>
        @endif
        <div><span class="wg-muted">{{ __('الإجمالي') }}</span><span>{{ \App\Support\Digits::money((float) $total, 2) }}</span></div>
        <div><span class="wg-muted">{{ __('رصيد محفظتك') }}</span><span>{{ \App\Support\Digits::money((float) $balance, 2) }}</span></div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
      @endif

      @if($balance >= $deposit)
        <form method="POST" action="{{ route('intercity.deposit.pay', $booking) }}" id="depForm">@csrf
          <button class="wg-btn-primary w-100" id="depPay">{{ __('ادفع') }} <span class="ms-1">{{ \App\Support\Digits::money((float) $deposit, 2) }}</span></button>
        </form>
        <p class="wg-muted small mt-2 mb-0">{{ __('الديبوزيت بيتخصم من محفظة WAYGO مرة واحدة، والباقي مع الكابتن.') }}</p>
      @else
        {{-- No cash escape. The deposit is what makes the seat his, so a wallet that cannot cover
             it is told the seat is not confirmed yet and offered the top-up, not a free ride. --}}
        <div class="wg-card p-3 mb-2" style="border-color:rgba(201,162,39,.5)">
          <b class="d-block mb-1">{{ __('المقعد محجوز لك مؤقتًا، ولسه مش مؤكد') }}</b>
          <p class="wg-muted small mb-2">{{ __('محتاج :amount في المحفظة عشان الديبوزيت يتخصم، ومحفظتك فيها :balance. المقعد بيرجع للبيع لو الديبوزيت ماتدفعش قبل :until.', ['amount' => \App\Support\Digits::money((float) $deposit, 2), 'balance' => \App\Support\Digits::money((float) $balance, 2), 'until' => \App\Support\Dates::time($booking->hold_expires_at)]) }}</p>
          <form method="POST" action="{{ route('wallet.topup') }}" class="d-flex gap-2 flex-wrap">@csrf
            @foreach(config('waygo.wallet_topups') as $topup)
              <button name="amount" value="{{ $topup }}" class="wg-btn-ghost">+ {{ \App\Support\Digits::ar((string) $topup) }} ج.م</button>
            @endforeach
          </form>
        </div>
        <a class="wg-btn-ghost w-100" href="{{ route('wallet') }}">{{ __('روح للمحفظة') }}</a>
      @endif
    </div>
  @endif
</div>
@endsection
