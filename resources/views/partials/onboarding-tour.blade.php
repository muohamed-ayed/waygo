{{--
    First-run guided tour.

    What it does: on the first visit after signing in, it dims the whole page,
    cuts a spotlight around one element at a time and shows a small card that
    explains what that element is for. The user can move with next / back or
    leave with skip, and it never appears again once finished.

    Why: a new user opens the app, gets lost for five seconds and closes it.
    The tour is what stops that. It is built here with plain CSS and JavaScript
    (no library) so it adds no weight to the bundle and no extra dependency to
    the final pack.

    Steps are defined per role, because a rider, a captain and an admin each
    have a different set of important buttons.
--}}
@php
    $tourUser = auth()->user();
    $tourRole = null;
    $tourSteps = [];

    if ($tourUser) {
// Captains are stored as "driver" in the database but the user sees "captain".
        $tourRole = $tourUser->role === 'driver' ? 'captain' : $tourUser->role;
        $seen = is_array($tourUser->tour_seen ?? null) ? $tourUser->tour_seen : [];
        $alreadySeen = ! empty($seen[$tourRole]);

        if (! $alreadySeen) {
            $link = function (string $name): ?string {
                return \Illuminate\Support\Facades\Route::has($name) ? route($name) : null;
            };

            $rides = $link('rides.index');
            $wallet = $link('wallet');
            $support = $link('support.index');
            $profile = $link('profile.show');
            $earnings = $link('driver.earnings');
            $reports = $link('admin.reports');

            // Each step points at a real element on the page. Any step whose
            // element is missing (or hidden, e.g. a collapsed mobile menu) is
            // skipped automatically, so this list never breaks the tour.
            $stepsFor = function () use ($tourRole, $rides, $wallet, $support, $profile, $earnings, $reports) {
                $brand = [
                    'sel' => '.wg-brand',
                    'title' => __('أهلاً بيك في WAYGO'),
                    'desc' => __('ده شعار المنصة، ومن هنا ترجع للصفحة الرئيسية في أي وقت.'),
                ];

                $assistant = [
                    'sel' => '#assistFab',
                    'title' => __('مساعد WAYGO'),
                    'desc' => __('اسأله بالعربي عن أي مكان في الوادي الجديد، أو عن طريقة استخدام المنصة، وهو يجاوبك على طول.'),
                ];

                if ($tourRole === 'passenger') {
                    return array_values(array_filter([
                        $brand,
                        $rides ? ['sel' => 'a[href="'.$rides.'"]', 'title' => __('اطلب رحلتك'), 'desc' => __('من هنا تحدد مكانك ومكان وصولك، وتشوف السعر قبل ما تأكد الحجز.')] : null,
                        $wallet ? ['sel' => 'a[href="'.$wallet.'"]', 'title' => __('المدفوعات'), 'desc' => __('محفظتك ورصيدك وآخر العمليات، كلها في مكان واحد.')] : null,
                        $support ? ['sel' => 'a[href="'.$support.'"]', 'title' => __('الدعم'), 'desc' => __('لو حصلت أي مشكلة في الرحلة، افتح تذكرة من هنا.')] : null,
                        $assistant,
                        $profile ? ['sel' => 'a[href="'.$profile.'"]', 'title' => __('حسابك'), 'desc' => __('بياناتك وصورتك واللغة ومظهر المنصة.')] : null,
                    ]));
                }

                if ($tourRole === 'captain') {
                    return array_values(array_filter([
                        $brand,
                        $rides ? ['sel' => 'a[href="'.$rides.'"]', 'title' => __('لوحة الكابتن'), 'desc' => __('من هنا تشوف الطلبات القريبة منك، وتقبل الرحلة، وتبدأها وتنهيها.')] : null,
                        /* One step for the one item: "earnings" is the summary now, and the wallet sits
                                                   at the top of it. */
                        $earnings ? ['sel' => 'a[href="'.$earnings.'"]', 'title' => __('الأرباح'), 'desc' => __('أرباحك وعدد الرحلات اللي خلصتها، ورصيد محفظتك وتقدر تطلب تحويله من هنا.')] : null,
                        $support ? ['sel' => 'a[href="'.$support.'"]', 'title' => __('الدعم'), 'desc' => __('أي مشكلة في رحلة أو في حسابك، افتح تذكرة.')] : null,
                        $assistant,
                    ]));
                }

                if ($tourRole === 'admin') {
                    return array_values(array_filter([
                        $brand,
                        $rides ? ['sel' => 'a[href="'.$rides.'"]', 'title' => __('مركز العمليات'), 'desc' => __('كل الرحلات الحية، وموافقة الكباتن، وأسعار الرحلات بين المراكز.')] : null,
                        $reports ? ['sel' => 'a[href="'.$reports.'"]', 'title' => __('التقارير'), 'desc' => __('أرقام المنصة: الرحلات والإيرادات وأنشط المحطات.')] : null,
                        $support ? ['sel' => 'a[href="'.$support.'"]', 'title' => __('الدعم'), 'desc' => __('تذاكر المستخدمين بتوصل هنا.')] : null,
                        $assistant,
                    ]));
                }

                return [];
            };

            $tourSteps = $stepsFor();
        }
    }
@endphp

@if(! empty($tourSteps))
<style>
/* Tour shell: covers the page and blocks stray clicks while the tour is open. */
.wgt{position:fixed;inset:0;z-index:4200;display:none;font-family:Cairo,system-ui,sans-serif;pointer-events:none}
/* The tour explains the screen, it does not lock it: the rider's first tap lands on the real control. */
.wgt-card{pointer-events:auto}
.wgt.on{display:block}
/* The spotlight: one element whose huge outer shadow dims everything around it. */
.wgt-hole{position:absolute;border-radius:14px;box-shadow:0 0 0 9999px var(--scrim);outline:2px solid var(--accent);outline-offset:0;transition:top .18s ease,left .18s ease,width .18s ease,height .18s ease}
/* The explanation card. */
.wgt-card{position:absolute;width:min(340px,calc(100vw - 28px));background:var(--surface);color:var(--ink);border:1px solid var(--line);border-radius:18px;padding:16px 16px 12px;box-shadow:var(--shadow);visibility:hidden}
.wgt-step{font-size:.72rem;font-weight:700;letter-spacing:.04em;color:var(--accent);margin-bottom:6px}
.wgt-title{margin:0 0 6px;font-size:1.05rem;font-weight:800;line-height:1.5}
.wgt-desc{margin:0;font-size:.9rem;line-height:1.75;color:var(--muted)}
.wgt-actions{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:14px}
.wgt-nav{display:flex;gap:8px}
.wgt-btn{border:0;border-radius:12px;padding:9px 16px;font-family:inherit;font-size:.88rem;font-weight:700;cursor:pointer;transition:transform .12s ease,opacity .12s ease}
.wgt-btn:active{transform:scale(.97)}
.wgt-main{background:var(--accent);color:var(--accent-ink)}
.wgt-main:disabled,.wgt-btn:disabled{opacity:1;cursor:default;background:var(--surface-2);color:var(--muted);border:1px solid var(--line)}
.wgt-ghost{background:var(--surface-2);color:var(--ink)}
.wgt-ghost:hover{background:var(--surface-3)}
@media (max-width:480px){.wgt-desc{font-size:.86rem}.wgt-btn{padding:9px 13px;font-size:.84rem}}
/* Phone: the card becomes a full-width strip and the scrim gets lighter, so the tour
   explains the screen instead of hiding it. Measured at 430x932: card 185px -> 132px,
   scrim .78 -> .58, and it never covers the element it is pointing at. */
@media (max-width:575px){
  .wgt-card{left:8px!important;right:8px!important;width:auto!important;border-radius:16px;padding:11px 13px 9px;box-shadow:0 10px 30px rgba(0,0,0,.35)}
  .wgt-card .wgt-title{font-size:.98rem;margin:0 0 3px;line-height:1.45}
  .wgt-card .wgt-desc{font-size:.82rem;line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
  .wgt-step{margin-bottom:3px;font-size:.68rem}
  .wgt-actions{margin-top:9px}
  .wgt-btn{padding:8px 14px;font-size:.84rem}
  .wgt-x{width:26px;height:26px;font-size:17px;top:6px;inset-inline-start:8px}
  .wgt-hole{box-shadow:0 0 0 9999px rgba(4,8,15,.52)}
  html[data-theme="dark"] .wgt-hole{box-shadow:0 0 0 9999px rgba(0,0,0,.58)}
}
.wgt-x{position:absolute;top:8px;inset-inline-start:10px;width:30px;height:30px;border:0;border-radius:50%;background:var(--surface-2);color:var(--ink);font-size:19px;line-height:1;display:flex;align-items:center;justify-content:center;cursor:pointer}
.wgt-x:hover{background:var(--surface-3)}
</style>

<div class="wgt" id="wgTour" aria-hidden="true">
    <div class="wgt-hole" id="wgTourHole"></div>
    <div class="wgt-card" id="wgTourCard" role="dialog" aria-modal="true" aria-labelledby="wgTourTitle">
        <button type="button" class="wgt-x" id="wgTourClose" aria-label="{{ __('إغلاق الجولة') }}">&times;</button>
        <div class="wgt-step" id="wgTourStep"></div>
        <h6 class="wgt-title" id="wgTourTitle"></h6>
        <p class="wgt-desc" id="wgTourDesc"></p>
        <div class="wgt-actions">
            <button type="button" class="wgt-btn wgt-ghost" id="wgTourSkip">{{ __('تخطي') }}</button>
            <div class="wgt-nav">
                <button type="button" class="wgt-btn wgt-ghost" id="wgTourPrev">{{ __('السابق') }}</button>
                <button type="button" class="wgt-btn wgt-main" id="wgTourNext">{{ __('التالي') }}</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
  'use strict';
  var role = @json($tourRole);
  var steps = @json($tourSteps);
  var seenUrl = @json(route('tour.seen'));
  var storeKey = 'wg-tour-' + role + '-' + @json((string) (auth()->id() ?? 'guest'));

  /* If this browser already finished the tour, do nothing at all (no flash). */
  try { if (localStorage.getItem(storeKey) === '1') return; } catch (e) {}

  var root = document.getElementById('wgTour');
  var hole = document.getElementById('wgTourHole');
  var card = document.getElementById('wgTourCard');
  var elStep = document.getElementById('wgTourStep');
  var elTitle = document.getElementById('wgTourTitle');
  var elDesc = document.getElementById('wgTourDesc');
  var btnPrev = document.getElementById('wgTourPrev');
  var btnNext = document.getElementById('wgTourNext');
  var btnSkip = document.getElementById('wgTourSkip');
  if (!root || !hole || !card) return;

  /* Keep only the steps that point at something actually visible right now. */
  var list = steps.filter(function (s) {
    var el = document.querySelector(s.sel);
    if (!el) return false;
    var r = el.getBoundingClientRect();
    return r.width > 4 && r.height > 4;
  });
  if (!list.length) return;

  /* A one-step tour is a card over the page for no benefit, and the intercity board is
     where a rider decides where to go: nothing covers it. */
  if (list.length < 2) return;
  if (location.pathname.indexOf('/intercity') === 0) return;

  /* Every number the user reads is Arabic-Indic, the step counter included. */
  function arNum(n) { return String(n); }

  var index = 0;

  /* Tell the server the tour is finished so it never shows again, on any device. */
  function remember() {
    try { localStorage.setItem(storeKey, '1'); } catch (e) {}
    var token = document.querySelector('meta[name="csrf-token"]');
    fetch(seenUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token ? token.getAttribute('content') : ''
      },
      body: JSON.stringify({ tour: role })
    }).catch(function () {});
  }

  function close() {
    root.classList.remove('on');
    root.setAttribute('aria-hidden', 'true');
    document.removeEventListener('keydown', onKey);
    window.removeEventListener('resize', draw);
    remember();
  }

  /* Position the spotlight over the current target and the card near it. */
  function draw() {
    var step = list[index];
    var el = document.querySelector(step.sel);
    if (!el) { next(); return; }

    var r = el.getBoundingClientRect();
    var pad = 8;

    hole.style.top = Math.max(2, r.top - pad) + 'px';
    hole.style.left = Math.max(2, r.left - pad) + 'px';
    hole.style.width = Math.min(window.innerWidth - 4, r.width + pad * 2) + 'px';
    hole.style.height = Math.min(window.innerHeight - 4, r.height + pad * 2) + 'px';

    // The counter is digits and a slash: left-to-right, or bidi renders step one as "2 / 1".
    elStep.textContent = '\u202A' + arNum(index + 1) + ' / ' + arNum(list.length) + '\u202C';
    elStep.style.direction = 'ltr';
    elStep.style.textAlign = 'start';
    elTitle.textContent = step.title;
    elDesc.textContent = step.desc;

    btnPrev.disabled = index === 0;
    btnNext.textContent = index === list.length - 1 ? @json(__('تمام')) : @json(__('التالي'));

    card.style.visibility = 'hidden';
    card.style.top = '0px';
    card.style.left = '0px';

    var cardH = card.offsetHeight;
    var cardW = card.offsetWidth;
    /* The card goes to whichever end of the screen the target is not: a card that covers the
       button the tour is telling you to press is worse than no tour. */
    var roomBelow = window.innerHeight - (r.bottom + pad) - 12;
    var top = roomBelow > cardH + 12 ? (r.bottom + pad + 12) : (r.top - pad - cardH - 12);
    if (top < 12) top = 12;
    if (top + cardH > window.innerHeight - 12) { top = Math.max(12, window.innerHeight - cardH - 12); }
    if (top < r.bottom + pad && top + cardH > r.top - pad) {
      top = (r.top > window.innerHeight / 2) ? 12 : Math.max(12, window.innerHeight - cardH - 12);
    }

    /* Phone: one strip above the dock when the target is up top, one strip at the top when
       the target is near the bottom. It never lands on the thing it is pointing at. */
    if (window.matchMedia('(max-width: 575px)').matches) {
      var dock = 78;
      top = (r.top + r.height / 2) < window.innerHeight * 0.58
        ? (window.innerHeight - cardH - dock - 10)
        : 12;
      if (top < 12) top = 12;
    }

    /* The primary action on the screen wins over the card: if the card would sit on top of
       the button the page exists for, it moves to the other end of the screen instead. */
    var primary = document.querySelectorAll('main .btn, main button.btn, main [type="submit"], main a.btn, main .wg-primary, main .btn-primary, main .wg-btn-primary');
    var overlapsPrimary = function (t) {
      for (var i = 0; i < primary.length; i++) {
        var b = primary[i].getBoundingClientRect();
        if (b.width < 4 || b.height < 4) continue;
        if (t < b.bottom + 6 && t + cardH > b.top - 6) return true;
      }
      return false;
    };
    if (overlapsPrimary(top)) {
      var altTop = (r.top > window.innerHeight / 2) ? 12 : Math.max(12, window.innerHeight - cardH - 92);
      if (!overlapsPrimary(altTop)) { top = altTop; }
      else { top = 12; }
    }

    var left = r.left + r.width / 2 - cardW / 2;
    left = Math.max(12, Math.min(window.innerWidth - cardW - 12, left));

    card.style.top = top + 'px';
    card.style.left = left + 'px';
    card.style.visibility = 'visible';
  }

  function go(i) {
    index = Math.max(0, Math.min(list.length - 1, i));
    draw();
  }

  function next() {
    if (index >= list.length - 1) { close(); return; }
    go(index + 1);
  }

  function onKey(e) {
    if (e.key === 'Escape') { close(); }
    else if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
      /* RTL: right arrow goes back, left arrow goes forward. */
      if (e.key === 'ArrowRight') go(index - 1); else next();
    }
  }

  btnNext.addEventListener('click', next);
  btnPrev.addEventListener('click', function () { go(index - 1); });
  btnSkip.addEventListener('click', close);
  var btnClose = document.getElementById('wgTourClose');
  if (btnClose) { btnClose.addEventListener('click', close); }
  document.addEventListener('keydown', onKey);
  window.addEventListener('resize', draw);

  /* Let the page paint first, then open the tour so positions are final. */
  window.setTimeout(function () {
    root.classList.add('on');
    root.setAttribute('aria-hidden', 'false');
    draw();
  }, 650);
})();
</script>
@endif
