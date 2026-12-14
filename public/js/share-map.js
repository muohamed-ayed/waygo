/* Map for the public share pages. Google Maps first (key from .env, passed in by the page), Esri
   through Leaflet as the fallback. Same small API on both, so the pages do not care which one runs.
   A Google failure only affects the page it happened on; the next load tries Google again. */
window.ShareMap = (function () {
  function loadGoogle(key) {
    return new Promise(function (resolve) {
      if (!key || navigator.onLine === false) return resolve(false);
      var done = false, finish = function (ok) { if (!done) { done = true; resolve(ok); } };
      window.gm_authFailure = function () { console.warn('[WayGo] Google Maps rejected the key (referrer, quota or API not enabled). Using Esri for this page.'); window.__shareGoogleFailed = true; finish(false); if (window.__shareOnFail) window.__shareOnFail(); };
      window.__shareMapsReady = function () { finish(true); };
      var s = document.createElement('script');
      s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) + '&v=weekly&region=EG&loading=async&callback=__shareMapsReady';
      s.async = true;
      s.onerror = function () { console.warn('[WayGo] Google Maps script did not load. Using Esri.'); finish(false); };
      document.head.appendChild(s);
      setTimeout(function () { if (!done) console.warn('[WayGo] Google Maps did not answer in 7 s. Using Esri.'); finish(false); }, 7000);
    });
  }
  function leaflet(el, center, zoom, maxZoom, basemap) {
    var m = L.map(el, { zoomSnap: .5 }).setView(center, zoom);
    /* Imagery is the default; a page that asks for 'road' gets the street map instead, so a
       tracking screen opens on the same daytime road map the app itself draws. */
    var base = basemap === 'road'
      ? 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}'
      : 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
    L.tileLayer(base, { maxZoom: maxZoom || 19, keepBuffer: 4, updateWhenIdle: false, updateWhenZooming: false, attribution: (basemap === 'road' ? 'Tiles &copy; Esri' : 'Imagery &copy; Esri') }).addTo(m);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: maxZoom || 19, keepBuffer: 4, pane: 'shadowPane', opacity: .95, interactive: false }).addTo(m);
    var items = [];
    return {
      provider: 'esri',
      dot: function (ll, o) { var x = L.circleMarker(ll, { radius: o.radius || 8, color: o.stroke || '#fff', weight: 3, fillColor: o.fill, fillOpacity: 1 }).addTo(m); if (o.tip) x.bindTooltip(o.tip); items.push(x); return { set: function (p) { x.setLatLng(p); }, tip: function (t) { x.bindTooltip(t); } }; },
      line: function (pts, o) { var x = L.polyline(pts, { color: o.color, weight: o.weight || 6, opacity: .95 }).addTo(m); items.push(x); return x; },
      clear: function () { items.forEach(function (i) { m.removeLayer(i); }); items = []; },
      fit: function (pts) { m.fitBounds(L.latLngBounds(pts).pad(.25)); },
      distance: function (a, b) { return m.distance(a, b); }
    };
  }
  function google(el, center, zoom, basemap) {
    var m = new google.maps.Map(el, { center: { lat: center[0], lng: center[1] }, zoom: zoom, mapTypeId: basemap === 'road' ? 'roadmap' : 'hybrid', streetViewControl: false, gestureHandling: 'greedy' });
    var items = [], R = Math.PI / 180;
    var ll = function (p) { return { lat: p[0], lng: p[1] }; };
    return {
      provider: 'google',
      dot: function (p, o) { var x = new google.maps.Marker({ map: m, position: ll(p), title: o.tip || '', icon: { path: google.maps.SymbolPath.CIRCLE, scale: o.radius || 8, fillColor: o.fill, fillOpacity: 1, strokeColor: o.stroke || '#fff', strokeWeight: 3 } }); items.push(x); return { set: function (q) { x.setPosition(ll(q)); }, tip: function (t) { x.setTitle(t); } }; },
      line: function (pts, o) { var x = new google.maps.Polyline({ map: m, path: pts.map(ll), strokeColor: o.color, strokeWeight: o.weight || 6, strokeOpacity: .95 }); items.push(x); return x; },
      clear: function () { items.forEach(function (i) { i.setMap(null); }); items = []; },
      fit: function (pts) { var b = new google.maps.LatLngBounds(); pts.forEach(function (p) { b.extend(ll(p)); }); m.fitBounds(b, 40); },
      distance: function (a, b) { var dl = (b[0] - a[0]) * R, dg = (b[1] - a[1]) * R, x = Math.sin(dl / 2) ** 2 + Math.cos(a[0] * R) * Math.cos(b[0] * R) * Math.sin(dg / 2) ** 2; return 12742000 * Math.asin(Math.sqrt(x)); }
    };
  }
  /** Resolves to the map. `key` is the Google key the server read from .env (empty = fallback only). */
  return { init: function (el, o) { return loadGoogle(o.key).then(function (ok) { return ok ? google(el, o.center, o.zoom, o.basemap) : leaflet(el, o.center, o.zoom, o.maxZoom, o.basemap); }); } };
})();
