{{-- The desert-road guard: the journeys and their state. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . config('oasis_guard.name'))
@section('content')
@php
  $en = app()->getLocale() === 'en';
  $L = fn ($a) => $a[$en ? 'en' : 'ar'];
@endphp
<style>
.gd-hero{position:relative;padding:26px 24px;border-radius:18px;border:1px solid var(--wg-line);background:linear-gradient(135deg,rgba(52,168,83,.14),rgba(66,133,244,.08) 55%,rgba(251,188,4,.10));overflow:hidden;margin-bottom:20px}
.gd-hero h1{font-weight:800;margin:0 0 6px}
.gd-hero p{margin:0;max-width:640px}
.gd-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-bottom:22px}
.gd-card{border:1px solid var(--wg-line);border-radius:16px;padding:18px;background:var(--wg-card);display:flex;flex-direction:column;gap:10px;transition:transform .25s,border-color .25s}
.gd-card:hover{transform:translateY(-4px);border-color:#34a853}
.gd-card h3{font-size:1.05rem;font-weight:800;margin:0}
.gd-stats{display:flex;gap:16px;font-size:13px;color:var(--muted)}
.gd-stats b{color:inherit;font-size:1.15rem;display:block}
.gd-alert{display:flex;gap:12px;align-items:center;padding:14px 16px;border-radius:14px;border:1px solid #ea4335;background:rgba(234,67,53,.12);margin-bottom:12px;animation:gdpulse 1.8s ease-in-out infinite}
@keyframes gdpulse{50%{box-shadow:0 0 0 6px rgba(234,67,53,.12)}}
.gd-j{border:1px solid var(--wg-line);border-radius:16px;padding:18px;background:var(--wg-card);margin-bottom:14px}
.gd-j.is-stalled{border-color:#ea4335}
.gd-head{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center}
.gd-pill{padding:2px 10px;border-radius:999px;font-size:12px;font-weight:700;border:1px solid var(--wg-line)}
.gd-pill.active{color:#34a853;border-color:#34a853}.gd-pill.requested{color:#fbbc04;border-color:#fbbc04}.gd-pill.completed{color:#4285f4;border-color:#4285f4}.gd-pill.cancelled{color:var(--muted)}
.gd-line{position:relative;display:flex;gap:0;margin:18px 0 6px;overflow-x:auto;padding-bottom:6px}
.gd-stop{flex:1 0 96px;text-align:center;position:relative;font-size:12px}
.gd-stop::before{content:"";position:absolute;top:9px;inset-inline:-50% 50%;height:3px;background:var(--wg-line)}
.gd-stop:first-child::before{display:none}
.gd-stop.done::before{background:#34a853}
.gd-dot{position:relative;z-index:1;width:20px;height:20px;border-radius:50%;margin:0 auto 6px;border:3px solid var(--wg-line);background:var(--wg-card)}
.gd-stop.done .gd-dot{background:#34a853;border-color:#34a853}
.gd-stop.next .gd-dot{border-color:#fbbc04;animation:gdpulse 1.6s infinite}
.gd-stop.late .gd-dot{border-color:#ea4335;background:#ea4335}
.gd-stop small{display:block;color:var(--muted)}
.gd-map{height:340px;border-radius:16px;overflow:hidden;border:1px solid var(--wg-line);margin-bottom:22px}
.gd-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.gd-actions form{display:flex;gap:6px}
</style>

<div class="gd-hero">
  <div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ config('oasis_guard.name') }}</bdi></div>
  <h1 class="h3">{{ config('oasis_guard.name') . ': ' . __('سفر بين المراكز بأمان') }}</h1>
  <p class="wg-muted">{{ __('الطرق بين الواحات طويلة. هنا كل رحلة بين الواحات ليها نقاط متابعة على الطريق، والكابتن بيسجّل وصوله لكل نقطة، وأهلك يتابعوا من رابط مباشر، والإدارة تتنبه فوراً لو نقطة اتأخرت.') }}</p>
</div>


<div class="gd-grid">
@foreach($corridors as $slug => $c)
  @php $p = $plans[$slug] ?? null; @endphp
  <article class="gd-card">
    <h3>{{ $L($c['name']) }}</h3>
    <p class="small wg-muted mb-0">{{ $L($c['text']) }}</p>
    @if($p)
      <div class="gd-stats"><span><b>{{ $p['distance_km'] }}</b>{{ __('كم') }}</span><span><b>{{ floor($p['duration_min']/60) }}:{{ str_pad($p['duration_min']%60, 2, '0', STR_PAD_LEFT) }}</b>{{ __('ساعة تقريباً') }}</span><span><b>{{ $p['stops'] }}</b>{{ __('نقاط متابعة') }}</span></div>
      <div class="small wg-muted">{{ $p['route_ok'] ? __('المسافة والزمن محسوبان من مسار الطريق الفعلي.') : __('المسافة تقريبية بخط مستقيم لأن خدمة المسارات لم تردّ.') }}</div>
    @endif
    @if($user->role === 'passenger')
      <form method="POST" action="{{ route('guard.store') }}" class="d-flex gap-2 mt-auto flex-wrap">
        @csrf
        <input type="hidden" name="corridor" value="{{ $slug }}">
        <input type="datetime-local" name="depart_at" class="form-control form-control-sm" style="max-width:210px" value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}" required>
        <button class="wg-btn-primary">{{ __('اطلب الرحلة') }}</button>
      </form>
    @endif
  </article>
@endforeach
</div>

@if(session('guard_ok'))<div class="alert alert-success">{{ session('guard_ok') }}</div>@endif
@error('depart_at')<div class="alert alert-danger">{{ $message }}</div>@enderror

<div id="gdAlerts"></div>
<div class="gd-map" id="gdMap" data-map="google"></div>

<h2 class="h5 mb-3">{{ $user->role === 'admin' ? __('كل الرحلات الصحراوية') : __('رحلاتي الصحراوية') }}</h2>
<div id="gdList">
@forelse($journeys as $j)
  <div class="gd-j" data-j="{{ $j->id }}"></div>
@empty
  <p class="wg-muted">{{ __('لا توجد رحلات صحراوية بعد.') }}</p>
@endforelse
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const EN = @json($en), ROLE = @json($user->role), CSRF = document.querySelector('meta[name="csrf-token"]').content;
  const PLANS = @json($plans), NAMES = @json(collect($corridors)->map(fn($c) => $c['name'])), CAPS = @json($captains);
  const T = { start: @json(__('ابدأ الرحلة')), checkin: @json(__('سجّل الوصول للنقطة التالية')), cancel: @json(__('إلغاء')), assign: @json(__('تعيين')), share: @json(__('انسخ رابط المتابعة للأهل')), copied: @json(__('تم النسخ')), late: @json(__('تأخر عن نقطة')), captain: @json(__('الكابتن')), none: @json(__('بدون كابتن')), st: { requested: @json(__('قيد التعيين')), active: @json(__('في الطريق')), completed: @json(__('وصل')), cancelled: @json(__('ملغي')) }, stall: @json(__('محاكاة تأخر')), resume: @json(__('استئناف')) };
  const map = WG.map.create('gdMap', { center: [25.9, 29.6], zoom: 7, leaflet: { minZoom: 6 } });
  const layer = L.layerGroup().addTo(map);
  const drawn = new Set();
  Object.entries(PLANS).forEach(([slug, p]) => { L.polyline(p.coords.map((c) => [c[1], c[0]]), { color: '#4285f4', weight: 4, opacity: .75 }).addTo(layer).bindTooltip(NAMES[slug][EN ? 'en' : 'ar'], { sticky: true, className: 'wg-tip' }); p.points.forEach((q) => L.circleMarker([q.lat, q.lng], { radius: q.kind === 'km' ? 4 : 7, color: '#fff', weight: 2, fillColor: q.kind === 'km' ? '#fbbc04' : '#34a853', fillOpacity: 1 }).addTo(layer).bindTooltip(EN ? q.en : q.ar, { className: 'wg-tip' })); });
  const fitAll = () => { const pts = []; Object.values(PLANS).forEach((p) => p.coords.forEach((c) => pts.push([c[1], c[0]]))); if (pts.length) map.fitBounds(L.latLngBounds(pts), { padding: [30, 30] }); };
  fitAll();
  const live = L.layerGroup().addTo(map);
  const post = (id, body) => fetch(@json(url('/guard')) + '/' + id, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' }, body: '_method=PATCH&' + new URLSearchParams(body).toString() }).then(() => refresh());
  const card = (j) => {
    const nameKey = EN ? 'en' : 'ar';
    const next = j.checkpoints.find((c) => !c.reached);
    const stops = j.checkpoints.map((c) => '<div class="gd-stop ' + (c.reached ? 'done' : '') + (j.overdue && j.overdue.seq === c.seq ? ' late' : (next && next.seq === c.seq && j.status === 'active' ? ' next' : '')) + '"><div class="gd-dot"></div><b>' + WG.esc(c[nameKey]) + '</b><small>' + c.km + ' ' + (EN ? 'km' : @json(__('كم'))) + '</small><small>' + (c.reached ? '✓ ' + c.reached : c.eta) + '</small></div>').join('');
    let acts = '';
    if (ROLE === 'admin' && j.status === 'requested') acts += '<form data-assign="' + j.id + '"><select class="form-select form-select-sm" name="driver_id">' + CAPS.map((c) => '<option value="' + c.id + '">' + WG.esc(c.name) + '</option>').join('') + '</select><button class="wg-btn-soft">' + T.assign + '</button></form>';
    if ((ROLE === 'driver' || ROLE === 'admin') && j.status === 'requested' && j.captain) acts += '<button class="wg-btn-primary" data-act="start" data-id="' + j.id + '">' + T.start + '</button>';
    if ((ROLE === 'driver' || ROLE === 'admin') && j.status === 'active') acts += '<button class="wg-btn-primary" data-act="checkin" data-id="' + j.id + '">' + T.checkin + '</button>';
    if (ROLE === 'admin' && j.status === 'active' && j.demo) acts += '<button class="wg-btn-soft" data-act="' + (j.stalled ? 'resume' : 'stall') + '" data-id="' + j.id + '">' + (j.stalled ? T.resume : T.stall) + '</button>';
    if ((ROLE === 'passenger' || ROLE === 'admin') && j.status === 'requested') acts += '<button class="wg-btn-soft" data-act="cancel" data-id="' + j.id + '">' + T.cancel + '</button>';
    if (j.status === 'active' || j.status === 'completed') acts += '<button class="wg-btn-soft mo-copy" data-share="' + j.token + '"><span class="mo-copy-icon" aria-hidden="true"><svg class="clip" viewBox="0 0 20 20"><rect x="6.5" y="6.5" width="10" height="10" rx="2.5"/><path d="M13.5 6.5V5a1.5 1.5 0 0 0-1.5-1.5H5A1.5 1.5 0 0 0 3.5 5v7A1.5 1.5 0 0 0 5 13.5h1.5"/></svg><svg class="check" viewBox="0 0 20 20"><path d="M4.5 10.5l3.5 3.5 7.5-8"/></svg></span> <span class="mo-copy-t">' + T.share + '</span></button>';
    return '<div class="gd-head"><div><b>' + WG.esc(NAMES[j.corridor][nameKey]) + '</b> <span class="wg-muted small">· ' + j.distance_km + ' ' + (EN ? 'km' : @json(__('كم'))) + '</span></div><div><span class="wg-muted small">' + T.captain + ': ' + WG.esc(j.captain || T.none) + '</span> <span class="gd-pill ' + j.status + '">' + T.st[j.status] + '</span></div></div>'
      + (j.overdue ? '<div class="gd-alert mt-3"><i class="fa-solid fa-triangle-exclamation"></i><div><b>' + T.late + ': ' + WG.esc(j.overdue[nameKey]) + '</b></div></div>' : '')
      + '<div class="gd-line">' + stops + '</div><div class="gd-actions">' + acts + '</div>';
  };
  let data = [];
  const render = () => {
    const list = document.getElementById('gdList'); let host = list.querySelectorAll('[data-j]');
    if (!host.length && data.length) { list.innerHTML = data.map((j) => '<div class="gd-j" data-j="' + j.id + '"></div>').join(''); host = list.querySelectorAll('[data-j]'); }
    const ids = new Set(data.map((j) => String(j.id)));
    data.forEach((j) => { let el = list.querySelector('[data-j="' + j.id + '"]'); if (!el) { el = document.createElement('div'); el.className = 'gd-j'; el.dataset.j = j.id; list.prepend(el); } const html = card(j); if (el._h !== html) { el.innerHTML = html; el._h = html; } el.classList.toggle('is-stalled', !!j.overdue); });
    list.querySelectorAll('[data-j]').forEach((el) => { if (!ids.has(el.dataset.j)) el.remove(); });
    const late = data.filter((j) => j.overdue);
    document.getElementById('gdAlerts').innerHTML = (ROLE === 'admin' || ROLE === 'driver') ? late.map((j) => '<div class="gd-alert"><i class="fa-solid fa-bell"></i><div><b>' + T.late + ': ' + WG.esc(j.overdue[EN ? 'en' : 'ar']) + '</b><div class="small wg-muted">' + WG.esc(NAMES[j.corridor][EN ? 'en' : 'ar']) + ' · ' + T.captain + ': ' + WG.esc(j.captain || '—') + '</div></div></div>').join('') : '';
    live.clearLayers();
    data.filter((j) => j.status === 'active').forEach((j) => { if (j.geometry) L.polyline(j.geometry.map((c) => [c[1], c[0]]), { color: j.overdue ? '#ea4335' : '#34a853', weight: 6, opacity: .9 }).addTo(live); const cur = j.checkpoints.filter((c) => c.reached).pop(); if (cur) L.marker([cur.lat, cur.lng], { icon: WG.map.carIcon('busy', 'economy'), zIndexOffset: 800 }).addTo(live).bindTooltip(WG.esc(j.captain || ''), { className: 'wg-tip' }); });
  };
  const refresh = async () => { const r = await WG.api(@json(route('guard.data'))); if (r.ok) { data = r.data.journeys; render(); } };
  document.addEventListener('click', (e) => {
    const a = e.target.closest('[data-act]'); if (a) { post(a.dataset.id, { action: a.dataset.act }); return; }
    const s = e.target.closest('[data-share]'); if (s) { const url = location.origin + @json(url('/guard/s')) + '/' + s.dataset.share; (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(() => { s.dataset.done = ''; s.querySelector('.mo-copy-t').textContent = T.copied; setTimeout(() => { delete s.dataset.done; s.querySelector('.mo-copy-t').textContent = T.share; }, 1800); }).catch(() => { let n = s.parentNode.querySelector('.share-fallback'); if (!n) { n = document.createElement('div'); n.className = 'small wg-muted share-fallback mt-1'; n.style.wordBreak = 'break-all'; s.parentNode.appendChild(n); } n.textContent = url; }); }
  });
  document.addEventListener('submit', (e) => { const f = e.target.closest('[data-assign]'); if (!f) return; e.preventDefault(); post(f.dataset.assign, { action: 'assign', driver_id: f.driver_id.value }); });
  refresh(); setInterval(refresh, 8000);
});
</script>
@endsection
