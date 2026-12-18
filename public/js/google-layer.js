/* Google's tiles as a layer on an existing Leaflet map, for the pages that do not load the app's
   own library (the public share pages). One loader for the Maps API, one layer, and an instant way
   back to the map underneath when Google refuses: a quota, a rejected key, an API that is not
   enabled, or no network. Nothing here reloads a page and nothing waits on Google to draw. */
window.WGGoogleLayer = (function () {
  'use strict';

  var SKIP = 2 * 60 * 1000;
  var TIMEOUT = 7000;
  var loading = null;

  /* Google failed on this device a moment ago: do not ask again on this page. */
  function off() {
    try { var v = sessionStorage.getItem('wg-nogoogle'); var t = v ? Number(v) : 0; return !!t && Date.now() - t < SKIP; } catch (e) { return false; }
  }
  // Remembers the failure so the next page opens on the map underneath instead of asking Google.
  function mark() { try { sessionStorage.setItem('wg-nogoogle', String(Date.now())); } catch (e) {} }
  // Clears the mark: Google drew, so the key works.
  function clear() { try { sessionStorage.removeItem('wg-nogoogle'); } catch (e) {} }

  /* Loads the Maps API once per page. Resolves false on any failure; it never rejects. */
  function load(key, language, region) {
    if (!key || navigator.onLine === false) { return Promise.resolve(false); }
    if (window.google && window.google.maps && window.google.maps.Map) { return Promise.resolve(true); }
    if (loading) { return loading; }
    loading = new Promise(function (resolve) {
      var done = false;
      var finish = function (ok) { if (!done) { done = true; resolve(ok); } };
      var prev = window.gm_authFailure;
      window.gm_authFailure = function () { try { if (typeof prev === 'function') { prev(); } } catch (e) {} finish(false); };
      window.__wgGoogleLayerReady = function () { finish(true); };
      var s = document.createElement('script');
      s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key)
        + '&v=weekly&loading=async&callback=__wgGoogleLayerReady&region=' + encodeURIComponent(region || 'EG')
        + '&language=' + encodeURIComponent(language || 'ar');
      s.async = true;
      s.onerror = function () { finish(false); };
      document.head.appendChild(s);
      setTimeout(function () { finish(false); }, TIMEOUT);
    });
    return loading;
  }

  /* Tells the page which basemap is drawing, so its credit line can follow it. */
  function announce(map, provider, onProvider) {
    if (typeof onProvider === 'function') { try { onProvider(provider); } catch (e) {} }
    try {
      map.getContainer().dispatchEvent(new CustomEvent('wg-map-provider', { bubbles: true, detail: { map: map, provider: provider } }));
    } catch (e) { /* the map still draws */ }
  }

  /**
   * Puts Google on `map`. `layers` are the Leaflet layers underneath (the caller's own tiles):
   * they are taken off while Google draws and put back the moment it refuses, which is also what
   * keeps the credit honest.
   * options: { key, type: 'hybrid'|'roadmap', layers: [L.Layer], language, region, onProvider }
   * Resolves to true when Google is drawing, false when the map underneath stays.
   */
  function attach(map, o) {
    o = o || {};
    var layers = o.layers || [];
    var provider = 'esri';
    if (!map || !(window.L && L.gridLayer && L.gridLayer.googleMutant)) { return Promise.resolve(false); }
    if (off()) { return Promise.resolve(false); }

    var putBack = function () {
      layers.forEach(function (l) { try { if (!map.hasLayer(l)) { l.addTo(map); } } catch (e) {} });
    };

    return load(o.key, o.language, o.region).then(function (ok) {
      if (!ok) { mark(); return false; }
      var layer = null;
      try {
        layer = L.gridLayer.googleMutant({ type: o.type === 'hybrid' ? 'hybrid' : 'roadmap', maxZoom: 19, colorScheme: 'LIGHT', styles: [] }).addTo(map);
      } catch (e) { mark(); return false; }
      layers.forEach(function (l) { try { map.removeLayer(l); } catch (e) {} });
      provider = 'google';
      clear();
      announce(map, provider, o.onProvider);

      /* Google's own panel inside the box means the key was refused after the script loaded. */
      var drop = function () {
        if (provider !== 'google') { return; }
        provider = 'esri';
        try { map.removeLayer(layer); } catch (e) {}
        putBack();
        mark();
        announce(map, provider, o.onProvider);
      };
      map.__wgGoogleDrop = drop;
      try {
        var prev = window.gm_authFailure;
        window.gm_authFailure = function () { try { if (typeof prev === 'function') { prev(); } } catch (e) {} drop(); };
      } catch (e) { /* the panel watch below still runs */ }
      var tries = 0;
      var watch = setInterval(function () {
        tries += 1;
        var el = map.getContainer && map.getContainer();
        if (provider !== 'google' || !el || tries > 16) { clearInterval(watch); return; }
        if (el.querySelector('.gm-err-container')) { clearInterval(watch); drop(); }
      }, 250);
      return true;
    }).catch(function () { return false; });
  }

  return { attach: attach, off: off, mark: mark, clear: clear };
})();
