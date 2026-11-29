@extends('layouts.app')
@section('title', 'WAYGO | ' . __('معالم الوادي الجديد'))
@section('content')
@php
  $en = app()->getLocale() === 'en';
  $areaAr = ['Kharga' => 'الخارجة', 'Dakhla' => 'الداخلة', 'Farafra' => 'الفرافرة', 'Western Desert' => 'الصحراء الغربية'];
  $items = json_decode(file_get_contents(resource_path('assistant/landmarks.json')), true);
@endphp
<style>
.lm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-top:18px}
.lm-card{border:1px solid var(--wg-line);border-radius:14px;background:var(--wg-card);padding:18px;display:flex;flex-direction:column;gap:10px;}
.lm-card:hover{border-color:var(--wg-accent,#2fbfa0)}
.lm-card h3{font-size:1.05rem;font-weight:800;margin:0}
.lm-area{font-size:12px;letter-spacing:.05em;font-weight:700;color:var(--muted)}
.lm-card p{margin:0;font-size:14px;line-height:1.75}
.lm-foot{margin-top:auto;display:flex;justify-content:space-between;align-items:center;font-size:12.5px}
.lm-foot a{color:inherit;opacity:.8}
.lm-chips{display:flex;flex-wrap:wrap;gap:8px;margin:14px 0}
.lm-chip{border:1px solid var(--wg-line);background:transparent;color:inherit;border-radius:999px;padding:6px 16px;font-size:13px;font-weight:700;cursor:pointer}
.lm-chip.on{background:var(--wg-accent,#2fbfa0);border-color:transparent;color:#06130f}
#lmMap{height:340px;border-radius:14px;border:1px solid var(--wg-line);direction:ltr}
.lm-note{font-size:12.5px;color:var(--muted);margin-top:14px}
</style>
<div class="wg-eyebrow">WAYGO / {{ __('معالم الوادي الجديد') }}</div>
<h1 class="h3 fw-bold mt-2">{{ __('معالم الوادي الجديد') }}</h1>
<p class="text-muted">{{ __('كل معلومة هنا لها مصدر مذكور، والمواقع على الخريطة مأخوذة من المصدر نفسه.') }}</p>
<div id="lmMap"></div>
<div class="lm-chips" id="lmChips">
  <button class="lm-chip on" data-a="all">{{ __('الكل') }}</button>
  @foreach (['Kharga', 'Dakhla', 'Farafra', 'Western Desert'] as $a)
    <button class="lm-chip" data-a="{{ $a }}">{{ $en ? $a : $areaAr[$a] }}</button>
  @endforeach
</div>
<div class="lm-grid" id="lmGrid">
  @foreach ($items as $i)
    <div class="lm-card" data-a="{{ $i['area'] }}" data-id="{{ $i['id'] }}">
      <span class="lm-area">{{ $en ? $i['area'] : $areaAr[$i['area']] }}</span>
      <h3>{{ $en ? $i['n_en'] : $i['n_ar'] }}</h3>
      <p>{{ $en ? $i['en'] : $i['ar'] }}</p>
      <div class="lm-foot">
        <a href="{{ $i['src'] }}" target="_blank" rel="noopener">{{ __('المصدر') }}: Wikipedia</a>
        @if ($i['lat'])
          <a href="#" class="lm-go" data-lat="{{ $i['lat'] }}" data-lng="{{ $i['lng'] }}">{{ __('على الخريطة') }}</a>
        @endif
      </div>
    </div>
  @endforeach
</div>
<p class="lm-note">{{ __('المعلومات من ويكيبيديا (تم الجلب بتاريخ 29 نوفمبر 2026) وقد تتغير. قرى مثل باريس وتنيدة وموط ستضاف عند توفر مصدر موثق.') }}</p>
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
(function () {
  var items = @json($items), EN = @json($en);
  var map = L.map('lmMap', { scrollWheelZoom: false }).setView([26.4, 29.2], 6);
  L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 17, attribution: 'Imagery &copy; Esri' }).addTo(map);
  var pts = [];
  items.forEach(function (i) {
    if (!i.lat) return;
    pts.push([i.lat, i.lng]);
    var m = L.circleMarker([i.lat, i.lng], { radius: 8, color: '#fff', weight: 2, fillColor: '#2fbfa0', fillOpacity: 1 }).addTo(map);
    m.bindTooltip(EN ? i.n_en : i.n_ar);
    m.on('click', function () { var c = document.querySelector('.lm-card[data-id="' + i.id + '"]'); if (c) c.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
  });
  if (pts.length) map.fitBounds(pts, { padding: [30, 30] });
  document.querySelectorAll('.lm-go').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); document.getElementById('lmMap').scrollIntoView({ behavior: 'smooth', block: 'center' }); map.flyTo([+a.dataset.lat, +a.dataset.lng], 11); }); });
  document.querySelectorAll('.lm-chip').forEach(function (b) { b.addEventListener('click', function () {
    document.querySelectorAll('.lm-chip').forEach(function (x) { x.classList.toggle('on', x === b); });
    document.querySelectorAll('.lm-card').forEach(function (c) { c.style.display = (b.dataset.a === 'all' || c.dataset.a === b.dataset.a) ? '' : 'none'; });
  }); });
})();
</script>
@endsection
