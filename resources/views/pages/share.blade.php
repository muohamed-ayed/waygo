<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>WAYGO | تتبع الرحلة</title>
  @include('partials.favicon')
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
  <div id="info">رابط مشاركة الرحلة: يُظهر مكان السيارة ومسار الرحلة مباشرة.</div>
  <script src="{{ asset("vendor/leaflet/leaflet.js") }}"></script>
  <script>
    const map = L.map('map').setView([25.44, 30.55], 12);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: 'Imagery &copy; Esri, Maxar' }).addTo(map);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, pane: 'shadowPane', opacity: 0.95, interactive: false }).addTo(map);
    let car, from, to, fitted = false;
    async function tick() {
      try {
        const r = await fetch(@json(route('share.data', $token)), { headers: { Accept: 'application/json' } });
        const d = await r.json();
        document.getElementById('stage').textContent = d.stage_label || d.status;
        if (d.pickup && !from) from = L.marker([d.pickup.lat, d.pickup.lng]).addTo(map).bindTooltip(d.pickup.name || '');
        if (d.dropoff && !to) to = L.marker([d.dropoff.lat, d.dropoff.lng]).addTo(map).bindTooltip(d.dropoff.name || '');
        if (d.driver && d.driver.lat != null) {
          const ll = [d.driver.lat, d.driver.lng];
          car ? car.setLatLng(ll) : (car = L.circleMarker(ll, { radius: 9, color: '#fff', weight: 3, fillColor: '#1f9d6b', fillOpacity: 1 }).addTo(map));
          document.getElementById('info').textContent = (d.driver.name || '') + (d.driver.vehicle ? ' · ' + d.driver.vehicle : '');
        }
        if (!fitted && from && to) { map.fitBounds(L.featureGroup([from, to]).getBounds().pad(0.3)); fitted = true; }
      } catch (e) {}
    }
    tick(); setInterval(tick, 6000);
  </script>
</body>
</html>
