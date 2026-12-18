/* Map for the public share pages. Google Maps first (key from .env, passed in by the page), Esri
   through Leaflet as the fallback. Same small API on both, so the pages do not care which one runs.
   A Google failure only affects the page it happened on; the next load tries Google again. */
window.ShareMap = (function () {
  /* The app already knows Google failed on this device (key rejected, quota gone): for a couple of
     minutes the next page draws its own map instead of asking Google again. The skip expires on its
     own, so a key that has been repaired is used again by the next page in the same tab. */
  var NOGOOGLE_SKIP = 2 * 60 * 1000;
  // When Google Maps last failed on this device.
  function failedAt() {
    try { var v = sessionStorage.getItem('wg-nogoogle'); var t = v ? Number(v) : 0; return v && !isNaN(t) ? t : 0; } catch (e) { return 0; }
  }
  // Whether Google Maps should be skipped for now.
  function googleOff() {
    var at = failedAt();
    return !!at && Date.now() - at < NOGOOGLE_SKIP;
  }
  // Clears the failure mark, because Google Maps worked.
  function googleWorked() {
    try { sessionStorage.removeItem('wg-nogoogle'); } catch (e) {}
  }
  /* A page that asked Google and got nothing must not keep Google's own white error panel: mark
     the device and reload once, so this page comes back on the app's map. */
  // Marks the device and reloads once when Google Maps failed.
  function giveUp() {
    var at = failedAt();
    if (at && Date.now() - at < 10000) return; /* this failure is already handled: never reload twice */
    try { sessionStorage.setItem('wg-nogoogle', String(Date.now())); } catch (e) { return; }
    if (window.__shareReloading) return;
    window.__shareReloading = true;
    setTimeout(function () { try { location.reload(); } catch (e) {} }, 40);
  }
  // Reloads once if Google's own error panel appears.
  function watchForErrorPanel(el) {
    var tries = 0;
    var t = setInterval(function () {
      tries++;
      var bad = el && (el.querySelector('.gm-err-container') || /Google Maps correctly|خرائط Google بشكل صحيح/.test(el.textContent || ''));
      if (bad) { clearInterval(t); giveUp(); return; }
      if (tries > 12) clearInterval(t);
    }, 250);
  }
  // Loads the Google Maps script.
  function loadGoogle(key) {
    return new Promise(function (resolve) {
      if (!key || navigator.onLine === false || googleOff()) return resolve(false);
      /* The demo key over its daily cap reports on console.error and never calls gm_authFailure. */
      var origErr = console.error;
      console.error = function () {
        try {
          var m = String(arguments[0] || '');
          if (/Maps Demo Key limit|Google Maps JavaScript API error/.test(m)) { window.__shareGoogleFailed = true; giveUp(); }
        } catch (e) {}
        return origErr.apply(console, arguments);
      };
      var done = false, finish = function (ok) { if (!done) { done = true; resolve(ok); } };
      window.gm_authFailure = function () { console.warn('[WayGo] Google Maps rejected the key (referrer, quota or API not enabled). Using the app map for this page.'); window.__shareGoogleFailed = true; finish(false); if (window.__shareOnFail) window.__shareOnFail(); giveUp(); };
      window.__shareMapsReady = function () { googleWorked(); finish(true); };
      var s = document.createElement('script');
      s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) + '&v=weekly&region=EG&loading=async&callback=__shareMapsReady';
      s.async = true;
      s.onerror = function () { console.warn('[WayGo] Google Maps script did not load. Using the app map.'); finish(false); };
      document.head.appendChild(s);
      setTimeout(function () { if (!done) console.warn('[WayGo] Google Maps did not answer in 7 s. Using Esri.'); finish(false); }, 7000);
    });
  }
  // Builds the map with Leaflet.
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
      car: function (p, heading) { var icon = L.divIcon({ className: 'lt-car-icon', html: carSvg(heading), iconSize: [44, 44], iconAnchor: [22, 22] }); var x = L.marker(p, { icon: icon, keyboard: false, zIndexOffset: 800 }).addTo(m); items.push(x); return { set: function (q, h) { x.setLatLng(q); x.setIcon(L.divIcon({ className: 'lt-car-icon', html: carSvg(h), iconSize: [44, 44], iconAnchor: [22, 22] })); } }; },
      line: function (pts, o) { var x = L.polyline(pts, { color: o.color, weight: o.weight || 6, opacity: .95 }).addTo(m); items.push(x); return x; },
      pin: function (p, o) {
        var icon = L.divIcon({ className: 'lt-pin', html: pinSvg(o.fill || '#2563eb'), iconSize: [31, 43], iconAnchor: [15.5, 42] });
        var x = L.marker(p, { icon: icon, keyboard: false, zIndexOffset: 700 }).addTo(m); items.push(x);
        return { set: function (q) { x.setLatLng(q); } };
      },
      clear: function () { items.forEach(function (i) { m.removeLayer(i); }); items = []; },
      fit: function (pts) { m.fitBounds(L.latLngBounds(pts).pad(.25)); },
      distance: function (a, b) { return m.distance(a, b); }
    };
  }
  /* The same top-down car the app draws for a captain, rotated to the heading inside the SVG (this
     page has no CSS rotation of its own). No badge and no disc behind it: the vehicle is the marker. */
  function carSvg(heading) {
    var turn = Math.round(Number(heading) || 0);
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" width="40" height="40" aria-hidden="true">'
      + '<g transform="rotate(' + turn + ' 20 20)">'
      + '<rect x="7" y="11" width="4" height="6" rx="1.5" fill="#10161b"/><rect x="29" y="11" width="4" height="6" rx="1.5" fill="#10161b"/>'
      + '<rect x="7" y="25" width="4" height="6" rx="1.5" fill="#10161b"/><rect x="29" y="25" width="4" height="6" rx="1.5" fill="#10161b"/>'
      + '<path d="M11 10Q11 4 20 4Q29 4 29 10L30 29Q30 36 20 36Q10 36 10 29Z" fill="#19b394" stroke="rgba(0,0,0,.4)" stroke-width=".8" stroke-linejoin="round"/>'
      + '<path d="M13 12Q20 9 27 12L26 18L14 18Z" fill="#14202a"/>'
      + '<rect x="14" y="19" width="12" height="7" rx="2" fill="rgba(255,255,255,.55)"/>'
      + '<path d="M14 27Q20 29 26 27L27 30Q20 33 13 30Z" fill="#14202a"/>'
      + '<rect x="13" y="5" width="5" height="2" rx="1" fill="#fff8c9"/><rect x="22" y="5" width="5" height="2" rx="1" fill="#fff8c9"/>'
      + '<rect x="13" y="33" width="4" height="2" rx="1" fill="#ff4a3d"/><rect x="23" y="33" width="4" height="2" rx="1" fill="#ff4a3d"/>'
      + '</g></svg>';
  }
  // An SVG as a data URL.
  function svgUrl(svg) { return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg); }
  /* The same teardrop the app uses for a start and a destination, tip on the coordinate. */
  function pinSvg(color) {
    return '<svg viewBox="0 0 32 44" width="31" height="43" xmlns="http://www.w3.org/2000/svg">'
      + '<ellipse cx="16" cy="41.4" rx="6.2" ry="2.2" fill="#000" opacity=".30"/>'
      + '<path d="M16 1.4c-7.2 0-12.4 5.3-12.4 12.2 0 8.9 12.4 22.4 12.4 22.4s12.4-13.5 12.4-22.4C28.4 6.7 23.2 1.4 16 1.4z" fill="' + color + '" stroke="#ffffff" stroke-width="2.4"/>'
      + '<circle cx="16" cy="13.4" r="4.5" fill="#ffffff"/></svg>';
  }

  /* Named so it never shadows the global `google` namespace: the old `function google(...)` did,
     and every `google.maps` inside it read the function instead of the SDK — the share page threw
     before it drew anything, which is why it opened empty. */
  function googleMap(el, center, zoom, basemap) {
    var G = window.google;
    var m = new G.maps.Map(el, { center: { lat: center[0], lng: center[1] }, zoom: zoom, mapTypeId: basemap === 'road' ? 'roadmap' : 'hybrid', streetViewControl: false, gestureHandling: 'greedy' });
    var items = [], R = Math.PI / 180;
    var ll = function (p) { return { lat: p[0], lng: p[1] }; };
    return {
      provider: 'google',
      dot: function (p, o) { var x = new G.maps.Marker({ map: m, position: ll(p), title: o.tip || '', icon: { path: G.maps.SymbolPath.CIRCLE, scale: o.radius || 8, fillColor: o.fill, fillOpacity: 1, strokeColor: o.stroke || '#fff', strokeWeight: 3 } }); items.push(x); return { set: function (q) { x.setPosition(ll(q)); }, tip: function (t) { x.setTitle(t); } }; },
      car: function (p, heading) { var icon = { url: svgUrl(carSvg(heading)), scaledSize: new G.maps.Size(44, 44), anchor: new G.maps.Point(22, 22) }; var x = new G.maps.Marker({ map: m, position: ll(p), icon: icon, zIndex: 800 }); items.push(x); return { set: function (q, h) { x.setPosition(ll(q)); x.setIcon({ url: svgUrl(carSvg(h)), scaledSize: new G.maps.Size(44, 44), anchor: new G.maps.Point(22, 22) }); } }; },
      line: function (pts, o) { var x = new G.maps.Polyline({ map: m, path: pts.map(ll), strokeColor: o.color, strokeWeight: o.weight || 6, strokeOpacity: .95 }); items.push(x); return x; },
      pin: function (p, o) {
        var icon = { url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(pinSvg(o.fill || '#2563eb')), scaledSize: new G.maps.Size(31, 43), anchor: new G.maps.Point(15.5, 42) };
        var x = new G.maps.Marker({ map: m, position: ll(p), icon: icon, zIndex: 700 }); items.push(x);
        return { set: function (q) { x.setPosition(ll(q)); } };
      },
      clear: function () { items.forEach(function (i) { i.setMap(null); }); items = []; },
      fit: function (pts) { var b = new G.maps.LatLngBounds(); pts.forEach(function (p) { b.extend(ll(p)); }); m.fitBounds(b, 40); },
      distance: function (a, b) { var dl = (b[0] - a[0]) * R, dg = (b[1] - a[1]) * R, x = Math.sin(dl / 2) ** 2 + Math.cos(a[0] * R) * Math.cos(b[0] * R) * Math.sin(dg / 2) ** 2; return 12742000 * Math.asin(Math.sqrt(x)); }
    };
  }
  /** Resolves to the map. `key` is the Google key the server read from .env (empty = fallback only). */
  return { init: function (el, o) {
    return loadGoogle(o.key).then(function (ok) {
      if (!ok) return leaflet(el, o.center, o.zoom, o.maxZoom, o.basemap);
      var m = googleMap(el, o.center, o.zoom, o.basemap);
      watchForErrorPanel(el);
      return m;
    });
  } };
})();
