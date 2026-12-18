{{-- The deposit payment for an intercity seat. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('عربون الحجز'))
@push('styles')
<style>
.wg-dep-card{max-width:560px;margin:0 auto}
.wg-dep-amt{font-size:2.1rem;font-weight:800;line-height:1.1}
.wg-dep-rows{display:grid;gap:6px}
.wg-dep-rows div{display:flex;justify-content:space-between;gap:10px;font-size:.95rem}
.wg-dep-rows span:last-child{font-weight:700}
.wg-paid{text-align:center;padding:10px 0 2px}
.wg-paid-tick{width:112px;height:112px;display:block;margin:0 auto 6px;transform:scale(.85);opacity:0;animation:wgPop .32s ease-out forwards}
.wg-paid-tick .ring{fill:none;stroke:#f0873a;stroke-width:6;stroke-linecap:round;stroke-dasharray:264;stroke-dashoffset:264;animation:wgRing .6s ease-out forwards}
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
/* The receipt: a paper he can read now and show later, not a green tick and a thank you. */
.wg-receipt{margin-top:14px;text-align:start;border:1px dashed var(--line);border-radius:16px;padding:14px 16px;background:var(--surface-2)}
.wg-receipt-head{display:flex;justify-content:space-between;align-items:center;gap:8px;padding-bottom:8px;margin-bottom:8px;border-bottom:1px solid var(--line)}
.wg-receipt-head span{font-size:.8rem;letter-spacing:.04em;color:var(--muted)}
.wg-receipt-row{display:flex;justify-content:space-between;gap:10px;font-size:.9rem;padding:3px 0}
.wg-receipt-row b{font-weight:700}
.wg-receipt-row.total{margin-top:6px;padding-top:8px;border-top:1px solid var(--line);font-size:1rem}
.wg-receipt-row.total b{font-weight:800}
</style>
@endpush
@section('content')
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('عربون الحجز') }}</bdi></div>

<div class="wg-dep-card">
  {{-- Paid: the tick, the tone and the receipt. The panel is already in the page, so the script
       can show it in the same tap that paid instead of waiting for a fresh document. --}}
  <div class="wg-card p-4 wg-paid" id="depPaid" @unless($paid) hidden @endunless>
    <svg class="wg-paid-tick" viewBox="0 0 96 96" aria-hidden="true">
      <circle class="ring" cx="48" cy="48" r="42"></circle>
      <path class="tick" d="M30 50 L43 63 L67 37"></path>
    </svg>
    <div class="wg-paid-word" id="paidWord">{{ $paid ? __('تم الدفع') : '' }}</div>
    <p class="wg-muted wg-paid-sub mb-2" id="paidSub">
      @if($paid)
        {{ __('اتخصم :amount من محفظتك، والمقعد :seat بقى لك.', ['amount' => $receipt['amount'], 'seat' => $receipt['seat']]) }}
      @endif
    </p>

    <div class="wg-receipt" id="depReceipt">
      <div class="wg-receipt-head">
        <b>{{ __('إيصال دفع') }}</b>
        <span dir="ltr" data-r="reference">{{ $paid ? $receipt['reference'] : '' }}</span>
      </div>
      <div class="wg-receipt-row"><span>{{ __('التاريخ') }}</span><b data-r="when">{{ $paid ? $receipt['when'] : '' }}</b></div>
      <div class="wg-receipt-row"><span>{{ __('الرحلة') }}</span><b data-r="route">{{ $paid ? __('من') . ' ' . $receipt['from'] . ' ' . __('إلى') . ' ' . $receipt['to'] : '' }}</b></div>
      <div class="wg-receipt-row"><span>{{ __('المقعد') }}</span><b data-r="seat">{{ $paid ? $receipt['seat'] : '' }}</b></div>
      <div class="wg-receipt-row"><span>{{ __('كود الركوب') }}</span><b dir="ltr" data-r="code">{{ $paid ? $receipt['code'] : '' }}</b></div>
      <div class="wg-receipt-row total"><span>{{ __('دفعت من المحفظة (عربون)') }}</span><b data-r="amount">{{ $paid ? $receipt['amount'] : '' }}</b></div>
      <div class="wg-receipt-row"><span>{{ __('إجمالي المقعد') }}</span><b data-r="total">{{ $paid ? $receipt['total'] : '' }}</b></div>
      <div class="wg-receipt-row"><span>{{ __('الباقي للكابتن كاش وقت الركوب') }}</span><b data-r="rest">{{ $paid ? $receipt['rest'] : '' }}</b></div>
    </div>

    <a class="wg-btn-primary w-100 mt-3" href="{{ route('intercity.pickup', $booking) }}">{{ __('اختار مكان الركوب') }} <i class="fa-solid fa-arrow-left"></i></a>
    <a class="wg-btn-ghost w-100 mt-2" href="{{ route('intercity.bookings') }}">{{ __('تذاكري') }}</a>
  </div>

  <div class="wg-card p-4" id="depPay" @if($paid) hidden @endif>
    <h1 class="wg-title h4 mb-1">{{ __('ادفع عربون المقعد') }}</h1>
    <p class="wg-muted mb-3">
      {{ __('من') }} {{ $trip->station?->shortLabel() }} {{ __('إلى') }} {{ $trip->route?->toStation?->shortLabel() }} ·
      {{ __('مقعد') }} <b>{{ \App\Support\Digits::ar((string) $booking->seat_no) }}</b>
      {{-- No code on this screen: the code is the ticket, and the ticket is his after he pays. --}}
    </p>

    <div class="d-flex justify-content-between align-items-end mb-1">
      <div class="wg-muted small">{{ __('العربون المطلوب') }}</div>
      <div class="wg-dep-amt">{{ \App\Support\Digits::money((float) $deposit, 2) }}</div>
    </div>
    <div class="wg-dep-rows mt-3 mb-3">
      <div><span class="wg-muted">{{ __('سعر المقعد') }}</span><span>{{ \App\Support\Digits::money((float) $booking->seat_price_egp, 2) }}</span></div>
      <div><span class="wg-muted">{{ __('رسوم الحجز') }}</span><span>{{ \App\Support\Digits::money((float) $booking->fee_egp, 2) }}</span></div>
      <div><span class="wg-muted">{{ __('الإجمالي') }}</span><span>{{ \App\Support\Digits::money((float) $total, 2) }}</span></div>
      <div><span class="wg-muted">{{ __('رصيد محفظتك') }}</span><span>{{ \App\Support\Digits::money((float) $balance, 2) }}</span></div>
    </div>

    @if ($errors->any())
      <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
    @endif
    <div class="alert alert-danger small py-2" id="depError" hidden></div>

    @if($balance >= $deposit)
      <form method="POST" action="{{ route('intercity.deposit.pay', $booking) }}" id="depForm">@csrf
        <button class="wg-btn-primary w-100" id="depPayBtn" type="submit">{{ __('ادفع العربون') }} <span class="ms-1">{{ \App\Support\Digits::money((float) $deposit, 2) }}</span></button>
      </form>
      <p class="wg-muted small mt-2 mb-0">{{ __('العربون بيتخصم من محفظة WAYGO مرة واحدة، والباقي مع الكابتن وقت الركوب.') }}</p>
    @else
      {{-- No cash escape. The deposit is what makes the seat his, so a wallet that cannot cover
           it is told the seat is not confirmed yet and offered the top-up, not a free ride. --}}
      <div class="wg-card p-3 mb-2" style="border-color:rgba(255,255,255,.5)">
        <b class="d-block mb-1">{{ __('المقعد محجوز لك مؤقتًا، ولسه مش مؤكد') }}</b>
        <p class="wg-muted small mb-2">{{ __('محتاج :amount في المحفظة عشان العربون يتخصم، ومحفظتك فيها :balance. المقعد بيرجع للبيع لو العربون ماتدفعش قبل :until.', ['amount' => \App\Support\Digits::money((float) $deposit, 2), 'balance' => \App\Support\Digits::money((float) $balance, 2), 'until' => \App\Support\Dates::time($booking->hold_expires_at)]) }}</p>
        <form method="POST" action="{{ route('wallet.topup') }}" class="d-flex gap-2 flex-wrap">@csrf
          @foreach(config('waygo.wallet_topups') as $topup)
            <button name="amount" value="{{ $topup }}" class="wg-btn-ghost">+ {{ \App\Support\Digits::ar((string) $topup) }} ج.م</button>
          @endforeach
        </form>
      </div>
      <a class="wg-btn-ghost w-100" href="{{ route('wallet') }}">{{ __('روح للمحفظة') }}</a>
    @endif
  </div>
</div>
@endsection
@section('scripts')
<script>
(function () {
  var form = document.getElementById('depForm');
  var paidPanel = document.getElementById('depPaid');
  var payPanel = document.getElementById('depPay');
  var errBox = document.getElementById('depError');

  function money(v) { return v == null ? '' : String(v); }

  /* The tick, the receipt and the tone, in the tap that paid. A redirect would load a fresh
     document, and a fresh document is not allowed to make a sound until the visitor touches it:
     that is why the old success screen was silent. */
  function showPaid(r) {
    if (!r) return;
    var set = function (key, value) {
      var el = paidPanel.querySelector('[data-r="' + key + '"]');
      if (el) el.textContent = value == null ? '' : value;
    };
    set('reference', r.reference);
    set('when', r.when);
    set('route', '{{ __('من') }} ' + r.from + ' {{ __('إلى') }} ' + r.to);
    set('seat', r.seat);
    set('code', r.code);
    set('amount', r.amount);
    set('total', r.total);
    set('rest', r.rest);
    var word = document.getElementById('paidWord');
    if (word) word.textContent = '{{ __('تم الدفع') }}';
    var sub = document.getElementById('paidSub');
    if (sub) sub.textContent = '{{ __('اتخصم') }} ' + r.amount + ' {{ __('من محفظتك، والمقعد') }} ' + r.seat + ' {{ __('بقى لك.') }}';
    payPanel.hidden = true;
    paidPanel.hidden = false;
    paidPanel.scrollIntoView({ block: 'start', behavior: 'smooth' });
    try { if (window.WG && WG.sound && WG.sound.paid) WG.sound.paid(); } catch (e) {}
    try { if (navigator.vibrate) navigator.vibrate([30, 40, 80]); } catch (e) {}
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      if (!window.fetch || !window.FormData) return; // no fetch: the plain POST still works
      e.preventDefault();
      var btn = document.getElementById('depPayBtn');
      if (btn) { btn.disabled = true; btn.textContent = '{{ __('بندفع...') }}'; }
      if (errBox) errBox.hidden = true;

      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: {
          'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
          'Accept': 'application/json'
        }
      }).then(function (res) {
        return res.json().then(function (data) { return { ok: res.ok, data: data }; });
      }).then(function (out) {
        if (!out.ok || !out.data || !out.data.ok) {
          if (btn) { btn.disabled = false; btn.textContent = '{{ __('ادفع العربون') }} ' + money(@json(\App\Support\Digits::money((float) $deposit, 2))); }
          if (errBox) { errBox.textContent = (out.data && out.data.message) || '{{ __('الدفع ماحصلش. جرّب تاني.') }}'; errBox.hidden = false; }
          return;
        }
        showPaid(out.data.receipt);
      }).catch(function () {
        // The network died mid-flight: the plain form post is the honest fallback.
        form.submit();
      });
    });
  }

  /* A page that is already paid (a reload, or a link from "my tickets") plays the tone once.
       Browsers may refuse it without a tap; the receipt below is what matters there. */
  @if($paid)
  try { if (window.WG && WG.sound && WG.sound.paid) WG.sound.paid(); } catch (e) {}
  @endif
})();
</script>
@endsection
