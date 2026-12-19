<!doctype html>
{{-- The public page someone opens from a shared journey link. --}}
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>WAYGO | {{ __('متابعة الرحلة الصحراوية') }}</title>
  <meta name="theme-color" content="#0d1512">
  @include('partials.favicon')
  <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
  <style>
    html,body{margin:0;font-family:system-ui,'Segoe UI',Tahoma,sans-serif;background:#0d1512;color:#eef5f1}
    .bar{padding:14px 18px;background:#121d19;border-bottom:1px solid #ffffff1a;display:flex;justify-content:space-between;align-items:center}
    .bar b{letter-spacing:.1em}
    #map{height:46vh}
    .wrap{padding:16px 18px;max-width:720px;margin:auto}
    .alert{display:none;padding:12px 14px;border-radius:12px;border:1px solid #ea4335;background:rgba(234,67,53,.14);margin-bottom:12px;font-weight:700}
    .row{display:flex;gap:12px;align-items:flex-start;padding:10px 0;border-bottom:1px solid #ffffff12}
    .dot{width:18px;height:18px;border-radius:50%;border:3px solid #3c4a44;margin-top:2px;flex:none}
    .row.done .dot{background:#34a853;border-color:#34a853}.row.next .dot{border-color:#fbbc04}.row.late .dot{background:#ea4335;border-color:#ea4335}
    small{color:#9fb3ab;display:block}
  </style>
</head>
<body>
  <div class="bar"><b>WAYGO</b><span id="st">...</span></div>
  <div id="map"></div>
  <div class="wrap"><div class="alert" id="al"></div><small id="est" style="display:none;margin-bottom:8px">{{ __('الموقع على الخريطة تقديري حسب الوقت بين نقطتين وليس تتبعاً مباشراً.') }}</small><div id="meta"></div><div id="rows"></div></div>
  <div class="wrap"><details id="qrBox" style="margin:8px 0"><summary style="cursor:pointer;font-weight:700">{{ __('افتح الرابط على هاتف آخر') }}</summary><div id="qrImg" style="background:#fff;padding:10px;border-radius:12px;display:inline-block;margin-top:8px"></div></details></div>
  <script src="{{ asset('vendor/qrcode/qrcode.js') }}"></script>
  <script>
    (function () {
      if (!window.qrcode) return;
      var q = qrcode(0, 'M'); q.addData(location.href); q.make();
      document.getElementById('qrImg').innerHTML = q.createSvgTag({ cellSize: 5, margin: 0, scalable: true });
      var sv = document.querySelector('#qrImg svg'); if (sv) { sv.style.width = '180px'; sv.style.height = '180px'; }
    })();
  </script>
  <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
  <script src="{{ asset('vendor/leaflet/Leaflet.GoogleMutant.js') }}"></script>
  <script src="{{ asset('js/google-layer.js') }}?v={{ \App\Support\AssetVersion::of('js/google-layer.js') }}"></script>
  <script>
    const EN = @json(app()->getLocale() === 'en'), URL_DATA = @json(route('guard.sdata', $token));
    const L10N = { requested: @json(__('قيد التعيين')), active: @json(__('في الطريق')), completed: @json(__('وصل بسلام')), cancelled: @json(__('ملغي')), late: @json(__('تأخر عن نقطة')), cap: @json(__('الكابتن')), est: @json(__('موقع تقديري على الطريق')) };
    const map = L.map('map').setView([25.9, 29.6], 7);
    /* The app's own tiles are drawn first, so the journey is on screen before anything else
       answers; Google's tiles then go on top and come off again in place if Google refuses. */
    const baseMap = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 18, attribution: 'Imagery &copy; Esri' }).addTo(map);
    if (window.WGGoogleLayer) {
      window.WGGoogleLayer.attach(map, {
        key: @json((string) config('services.google_maps.key')), type: 'hybrid', layers: [baseMap],
        language: @json(app()->getLocale()),
      });
    }
    let layer = L.layerGroup().addTo(map), fitted = false;
    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    function estimate(j, cur, next) {
      const g = (j.geometry || []).map((c) => [c[1], c[0]]);
      if (!next || !g.length || j.stalled) return [cur.lat, cur.lng];
      const span = Math.max(1, next.eta_ts - cur.reached_ts);
      const f = Math.min(1, Math.max(0, (Date.now() / 1000 - cur.reached_ts) / span));
      const d = [0];
      for (let i = 1; i < g.length; i++) d.push(d[i - 1] + map.distance(g[i - 1], g[i]));
      const near = (c) => { let b = 0, bd = 1e18; for (let i = 0; i < g.length; i++) { const x = (g[i][0] - c.lat) ** 2 + (g[i][1] - c.lng) ** 2; if (x < bd) { bd = x; b = i; } } return d[b]; };
      const a = near(cur), z = near(next), t = a + (z - a) * f;
      for (let i = 1; i < g.length; i++) { if (d[i] >= t) { const r = (t - d[i - 1]) / Math.max(1, d[i] - d[i - 1]); return [g[i - 1][0] + (g[i][0] - g[i - 1][0]) * r, g[i - 1][1] + (g[i][1] - g[i - 1][1]) * r]; } }
      return [cur.lat, cur.lng];
    }
    async function tick() {
      try {
        const j = await (await fetch(URL_DATA)).json();
        const k = EN ? 'en' : 'ar';
        document.getElementById('st').textContent = L10N[j.status] || j.status;
        document.getElementById('meta').innerHTML = '<small>' + j.distance_km + ' ' + (EN ? 'km' : @json(__('كم'))) + ' · ' + L10N.cap + ': ' + esc(j.captain || '-') + '</small>';
        const al = document.getElementById('al');
        if (j.overdue) { al.style.display = 'block'; al.textContent = L10N.late + ': ' + j.overdue[k]; } else { al.style.display = 'none'; }
        const next = j.checkpoints.find((c) => !c.reached);
        document.getElementById('rows').innerHTML = j.checkpoints.map((c) => '<div class="row ' + (c.reached ? 'done' : '') + (j.overdue && j.overdue.seq === c.seq ? ' late' : (next && next.seq === c.seq && j.status === 'active' ? ' next' : '')) + '"><div class="dot"></div><div><b>' + esc(c[k]) + '</b><small>' + c.km + ' ' + (EN ? 'km' : @json(__('كم'))) + ' · ' + (c.reached ? '✓ ' + c.reached : c.eta) + '</small></div></div>').join('');
        layer.clearLayers();
        if (j.geometry) { const line = L.polyline(j.geometry.map((c) => [c[1], c[0]]), { color: j.overdue ? '#ea4335' : '#34a853', weight: 5 }).addTo(layer); if (!fitted) { map.fitBounds(line.getBounds(), { padding: [20, 20] }); fitted = true; } }
        j.checkpoints.forEach((c) => L.circleMarker([c.lat, c.lng], { radius: 6, color: '#fff', weight: 2, fillColor: c.reached ? '#34a853' : '#fbbc04', fillOpacity: 1 }).addTo(layer));
        const cur = j.checkpoints.filter((c) => c.reached).pop();
        if (cur && j.status === 'active') {
          const pos = j.pos ? [j.pos.lat, j.pos.lng] : estimate(j, cur, next);
          L.circleMarker(pos, { radius: 9, color: '#4285f4', weight: 3, fillColor: '#fff', fillOpacity: .95 }).bindTooltip(j.pos ? (EN ? 'Live GPS' : 'موقع مباشر من GPS الكابتن') : L10N.est).addTo(layer);
          document.getElementById('est').style.display = j.pos ? 'none' : 'block';
        } else { document.getElementById('est').style.display = 'none'; }
      } catch (e) {}
    }
    tick(); setInterval(tick, 8000);
  </script>
</body>
</html>
