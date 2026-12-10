@extends('layouts.app')
@section('title', 'WAYGO | ' . __('معالم الوادي الجديد'))
@section('content')
@php
  $en = app()->getLocale() === 'en';
  $items = json_decode(file_get_contents(resource_path('assistant/discover.json')), true) ?: [];
  $areas = [['all', 'الكل', 'All'], ['الخارجة', 'الخارجة', 'Kharga'], ['الداخلة', 'الداخلة', 'Dakhla'], ['الفرافرة', 'الفرافرة', 'Farafra'], ['other', 'الصحراء الغربية', 'Western Desert']];
  $areaKey = fn ($p) => in_array($p, ['الخارجة', 'الداخلة', 'الفرافرة'], true) ? $p : 'other';
  $wlNoMore = true;
@endphp
<style>
.lm-wrap{margin-top:14px}
.lm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-top:14px}
.lm-card{border:1px solid var(--wg-line);border-radius:16px;background:var(--wg-card);overflow:hidden;display:flex;flex-direction:column}
.lm-card:hover,.lm-card.lm-hot{border-color:var(--wg-accent,#2fbfa0)}
.lm-ph{aspect-ratio:16/10;background:#101820}
.lm-ph img{width:100%;height:100%;object-fit:cover;display:block}
.lm-body{padding:16px 18px 18px;display:flex;flex-direction:column;gap:8px;flex:1}
.lm-card h3{font-size:1.05rem;font-weight:800;margin:0}
.lm-area{font-size:12px;letter-spacing:.04em;font-weight:700;color:var(--muted)}
.lm-card p{margin:0;font-size:14px;line-height:1.75}
.lm-facts{margin:0;padding:0;list-style:none;font-size:12.5px;display:grid;gap:3px;color:var(--muted)}
.lm-facts b{color:inherit;font-weight:700}
.lm-foot{margin-top:auto;display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center;font-size:12.5px;padding-top:8px}
.lm-foot a{color:inherit;opacity:.85}
.lm-go{font-weight:800;color:var(--wg-accent,#2fbfa0)!important;opacity:1!important}
.lm-chips{display:flex;flex-wrap:wrap;gap:8px;margin:14px 0}
.lm-chip{border:1px solid var(--wg-line);background:transparent;color:inherit;border-radius:999px;padding:6px 16px;font-size:13px;font-weight:700;cursor:pointer}
.lm-chip.on{background:var(--wg-accent,#2fbfa0);border-color:transparent;color:#06130f}
#lmMap{height:360px;border-radius:14px;border:1px solid var(--wg-line);direction:ltr}
.lm-note{font-size:12.5px;color:var(--muted);margin-top:14px}
</style>
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('معالم الوادي الجديد') }}</bdi></div>
<h1 class="h3 fw-bold mt-2">{{ __('معالم الوادي الجديد') }}</h1>
@include('partials.discover')
<h2 class="h5 fw-bold mt-4">{{ __('الخريطة وكل المعالم') }}</h2>
<div id="lmMap" class="mt-2"></div>
<div class="lm-chips" id="lmChips">
  @foreach ($areas as $a)
    <button type="button" class="lm-chip {{ $loop->first ? 'on' : '' }}" data-a="{{ $a[0] }}">{{ $en ? $a[2] : $a[1] }}</button>
  @endforeach
</div>
<div class="lm-grid" id="lmGrid">
  @foreach ($items as $i)
    <article class="lm-card" data-a="{{ $areaKey($i['place']) }}" data-id="{{ $i['id'] }}">
      <div class="lm-ph"><img src="{{ asset('img/discover/' . $i['photo']) }}?v=5" alt="{{ $en ? $i['latin'] : $i['alt'] }}" loading="lazy"></div>
      <div class="lm-body">
        <span class="lm-area">{{ $en ? $i['place_en'] : $i['place'] }} · {{ $en ? $i['era_en'] : $i['era'] }}</span>
        <h3>{{ $en ? $i['latin'] : $i['name'] }}</h3>
        <p>{{ $en ? $i['blurb_en'] : $i['blurb'] }}</p>
        <ul class="lm-facts">
          @foreach ($en ? $i['facts_en'] : $i['facts'] as $f)
            <li><b>{{ $f['label'] }}:</b> {{ $f['value'] }}</li>
          @endforeach
        </ul>
        <div class="lm-foot">
          <a class="lm-go" href="{{ route('rides.index') }}?dest={{ $i['lat'] }},{{ $i['lng'] }},{{ rawurlencode($en ? $i['latin'] : $i['name']) }}">{{ __('روح هناك') }}</a>
          <a href="#" class="lm-map-btn" data-lat="{{ $i['lat'] }}" data-lng="{{ $i['lng'] }}">{{ __('على الخريطة') }}</a>
          <a href="{{ $i['src']['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('المصدر') }}: {{ $i['src']['name'] }}</a>
          <a href="{{ $i['credit']['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('صورة') }}: {{ $i['credit']['author'] }} · {{ $i['credit']['license'] }}</a>
        </div>
      </div>
    </article>
  @endforeach
</div>
<p class="lm-note">{{ __('النصوص المختصرة من ويكيبيديا (CC BY-SA) أو ويكيداتا (CC0) والصور من ويكيميديا كومنز بتراخيص حرة، وقد تتغير المعلومات. الإحداثيات من ويكيداتا.') }}</p>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var items = @json($items), EN = @json($en);
  var map = WG.map.create('lmMap', { center: [26.4, 29.2], zoom: 6, places: false, zones: false, leaflet: { scrollWheelZoom: false } });
  var pts = [];
  items.forEach(function (i) {
    pts.push([i.lat, i.lng]);
    var m = L.circleMarker([i.lat, i.lng], { radius: 8, color: '#fff', weight: 2, fillColor: '#2fbfa0', fillOpacity: 1 }).addTo(map);
    m.bindTooltip(EN ? i.latin : i.name);
    m.on('click', function () {
      var c = document.querySelector('.lm-card[data-id="' + i.id + '"]');
      if (!c) return;
      if (c.style.display === 'none') document.querySelector('.lm-chip[data-a="all"]').click();
      c.scrollIntoView({ behavior: 'smooth', block: 'center' });
      document.querySelectorAll('.lm-card').forEach(function (x) { x.classList.toggle('lm-hot', x === c); });
    });
  });
  if (pts.length) map.fitBounds(pts, { padding: [30, 30] });
  document.querySelectorAll('.lm-map-btn').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); document.getElementById('lmMap').scrollIntoView({ behavior: 'smooth', block: 'center' }); map.flyTo([+a.dataset.lat, +a.dataset.lng], 12); }); });
  document.querySelectorAll('.lm-chip').forEach(function (b) { b.addEventListener('click', function () {
    document.querySelectorAll('.lm-chip').forEach(function (x) { x.classList.toggle('on', x === b); });
    document.querySelectorAll('.lm-card').forEach(function (c) { c.style.display = (b.dataset.a === 'all' || c.dataset.a === b.dataset.a) ? '' : 'none'; });
  }); });
});
</script>
@endsection
