<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>WAYGO | تتبع الرحلة</title>
  <link rel="stylesheet" href="{{ asset("vendor/leaflet/leaflet.css") }}">
  <style>
    html,body{height:100%;margin:0;font-family:system-ui,'Segoe UI',Tahoma,sans-serif;background:#0f1419;color:#fff}
    #bar{padding:14px 16px;background:#141b22;border-bottom:1px solid #ffffff1a;display:flex;justify-content:space-between;align-items:center}
    #bar b{letter-spacing:.08em}
    #map{height:calc(100% - 112px)}
    #info{padding:12px 16px;background:#141b22;font-size:14px}
  </style>
</head>
<body>
  <div id="bar"><b>WAYGO</b><span id="stage">...</span></div>
  <div id="map"></div>
  <div id="info">{{ __('رابط مشاركة الرحلة: يُظهر مكان السيارة ومسار الرحلة مباشرة.') }}</div>
  <script src="{{ asset("vendor/leaflet/leaflet.js") }}"></script>
  <script src="{{ asset("js/share-map.js") }}"></script>
  <script>
    let map = null, routed = false, car, from, to, fitted = false;
    const pts = [];
    async function tick() {
      if (!map) return;
      try {
        const r = await fetch(@json(route('share.data', $token)), { headers: { Accept: 'application/json' } });
        const d = await r.json();
        document.getElementById('stage').textContent = d.stage_label || d.status;
        if (d.route && d.route.length && !routed) { routed = true; map.line(d.route, { color: '#2f80ff', weight: 6 }); d.route.forEach((p) => pts.push(p)); }
        if (d.pickup && !from) { from = map.dot([d.pickup.lat, d.pickup.lng], { fill: '#1f9d6b', radius: 13, tip: d.pickup.name || '' }); pts.push([d.pickup.lat, d.pickup.lng]); }
        if (d.dropoff && !to) { to = map.dot([d.dropoff.lat, d.dropoff.lng], { fill: '#e5484d', radius: 13, tip: d.dropoff.name || '' }); pts.push([d.dropoff.lat, d.dropoff.lng]); }
        if (d.driver && d.driver.lat != null) {
          const ll = [d.driver.lat, d.driver.lng];
          car ? car.set(ll) : (car = map.dot(ll, { fill: '#f5c542', stroke: '#0f1419', radius: 6 }));
          document.getElementById('info').textContent = (d.driver.name || '') + (d.driver.vehicle ? ' \u00b7 ' + d.driver.vehicle : '');
        }
        if (!fitted && from && to) {  /* pts holds the route too, so the whole road is in view */ map.fit(pts); fitted = true; }
      } catch (e) {}
    }
    ShareMap.init(document.getElementById('map'), { key: @json((string) config('services.google_maps.key')), center: [25.44, 30.55], zoom: 12 }).then((m) => { map = m; tick(); setInterval(tick, 6000); });
  </script>
</body>
</html>
