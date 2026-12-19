/* Map for the public share pages. One Leaflet map, with Google's tiles as a layer on top when the
   key works: Google is the basemap, and when it refuses the layer comes off in place over a map
   that is already drawn. Nothing reloads and nothing waits on Google. */
window.ShareMap = (function () {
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
  /* The same teardrop the app uses for a start and a destination, tip on the coordinate. */
  function pinSvg(color) {
    return '<svg viewBox="0 0 32 44" width="31" height="43" xmlns="http://www.w3.org/2000/svg">'
      + '<ellipse cx="16" cy="41.4" rx="6.2" ry="2.2" fill="#000" opacity=".30"/>'
      + '<path d="M16 1.4c-7.2 0-12.4 5.3-12.4 12.2 0 8.9 12.4 22.4 12.4 22.4s12.4-13.5 12.4-22.4C28.4 6.7 23.2 1.4 16 1.4z" fill="' + color + '" stroke="#ffffff" stroke-width="2.4"/>'
      + '<circle cx="16" cy="13.4" r="4.5" fill="#ffffff"/></svg>';
  }


  /* The map itself: the app's own tiles, one API over it for the page, and Google's layer on top. */
  function build(el, center, zoom, maxZoom, basemap, key) {
    var m = L.map(el, { zoomSnap: .5 }).setView(center, zoom);
    /* Imagery is the default; a page that asks for 'road' gets the street map instead, so a
       tracking screen opens on the same daytime road map the app itself draws. */
    var road = basemap === 'road';
    var base = L.tileLayer(road
      ? 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}'
      : 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
      { maxZoom: maxZoom || 19, keepBuffer: 4, updateWhenIdle: false, updateWhenZooming: false, attribution: (road ? 'Tiles &copy; Esri' : 'Imagery &copy; Esri') }).addTo(m);
    var names = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: maxZoom || 19, keepBuffer: 4, pane: 'shadowPane', opacity: .95, interactive: false }).addTo(m);
    var items = [];
    /* Which basemap is drawing, read live by the page's credit line. */
    var provider = 'esri';

    var api = {
      get provider() { return provider; },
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

    /* Google first: its tiles go on top of the map that is already drawn, and come off again in
       place if Google refuses. The Esri layers underneath are handed over so they can be taken off
       while Google draws (its own credit replaces theirs) and put back the moment it stops. */
    if (window.WGGoogleLayer) {
      window.WGGoogleLayer.attach(m, {
        key: key, type: road ? 'roadmap' : 'hybrid', layers: [base, names],
        language: document.documentElement.lang || 'ar',
        onProvider: function (p) { provider = p; }
      });
    }

    return api;
  }

  /** Resolves to the map. `key` is the Google key the server read from .env (empty = no Google). */
  return { init: function (el, o) { o = o || {}; return Promise.resolve(build(el, o.center, o.zoom, o.maxZoom, o.basemap, o.key)); } };
})();
