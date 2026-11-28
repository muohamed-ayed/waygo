/* WAYGO shared client library — maps, fleet markers, routes, API, toasts, notifications. */
(function () {
  'use strict';
  const WG = (window.WG = window.WG || {});
  WG.routes = window.WG_ROUTES || {};

  /* ---------------------------------------------------------------- helpers */
  WG.esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  WG.csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  WG.cityLabel = (c) => ({ 'El Kharga': 'الخارجة', Dakhla: 'الداخلة', Farafra: 'الفرافرة' }[c] || c || '—');
  WG.fmt = {
    egp: (n) => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
    int: (n) => Number(n || 0).toLocaleString('en-US'),
    time: (d) => (d instanceof Date ? d : new Date(d)).toLocaleTimeString('en-GB'),
  };

  WG.api = async (url, { method = 'GET', body = null } = {}) => {
    const opt = { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
    if (method !== 'GET') opt.headers['X-CSRF-TOKEN'] = WG.csrf();
    if (body !== null) {
      opt.headers['Content-Type'] = 'application/json';
      opt.body = JSON.stringify(body);
    }
    let res;
    try {
      res = await fetch(url, opt);
    } catch (e) {
      return { ok: false, status: 0, data: null, message: 'تعذر الاتصال بالخادم. تحقق من الإنترنت وحاول مرة أخرى.' };
    }
    let data = null;
    try { data = await res.json(); } catch (e) { /* non-JSON body */ }
    let message = null;
    if (!res.ok) {
      message = data?.message
        || (data?.errors && Object.values(data.errors).flat().join(' '))
        || (res.status === 419 ? 'انتهت الجلسة. حدّث الصفحة ثم حاول مجدداً.' : res.status === 429 ? 'محاولات كثيرة. انتظر لحظات.' : 'حدث خطأ غير متوقع.');
    }
    return { ok: res.ok, status: res.status, data, message };
  };

  WG.toast = (title, body = '', type = 'info', ms = 5000) => {
    let box = document.getElementById('wgToasts');
    if (!box) {
      box = document.createElement('div');
      box.id = 'wgToasts';
      box.className = 'wg-toasts';
      box.setAttribute('role', 'status');
      box.setAttribute('aria-live', 'polite');
      document.body.appendChild(box);
    }
    const el = document.createElement('div');
    el.className = 'wg-toast ' + type;
    el.innerHTML = '<div>' + WG.esc(title) + '</div>' + (body ? '<small>' + WG.esc(body) + '</small>' : '');
    box.appendChild(el);
    setTimeout(() => el.remove(), ms);
  };

  /** Poll while the tab is visible; never overlaps runs. */
  WG.poll = (fn, ms) => {
    let timer = null, busy = false, stopped = false;
    const run = async () => {
      if (stopped || busy || document.hidden) return;
      busy = true;
      try { await fn(); } catch (e) { /* surfaced by caller */ }
      busy = false;
    };
    document.addEventListener('visibilitychange', () => { if (!document.hidden) run(); });
    timer = setInterval(run, ms);
    run();
    return { run, stop() { stopped = true; clearInterval(timer); } };
  };

  /* -------------------------------------------------------------------- geo */
  WG.geo = {
    distanceM(lat1, lng1, lat2, lng2) {
      const R = 6371000, r = (x) => (x * Math.PI) / 180;
      const dLat = r(lat2 - lat1), dLng = r(lng2 - lng1);
      const a = Math.sin(dLat / 2) ** 2 + Math.cos(r(lat1)) * Math.cos(r(lat2)) * Math.sin(dLng / 2) ** 2;
      return 2 * R * Math.asin(Math.min(1, Math.sqrt(a)));
    },
    bearing(lat1, lng1, lat2, lng2) {
      const r = (x) => (x * Math.PI) / 180, d = (x) => (x * 180) / Math.PI;
      const y = Math.sin(r(lng2 - lng1)) * Math.cos(r(lat2));
      const x = Math.cos(r(lat1)) * Math.sin(r(lat2)) - Math.sin(r(lat1)) * Math.cos(r(lat2)) * Math.cos(r(lng2 - lng1));
      return (d(Math.atan2(y, x)) + 360) % 360;
    },
  };

  /* -------------------------------------------------------------------- map */
  WG.map = {};
  const TILE = 'https://server.arcgisonline.com/ArcGIS/rest/services/';

  /** Satellite map (Esri World Imagery) + place labels. */
  WG.map.create = (id, opts = {}) => {
    const map = L.map(id, Object.assign({ minZoom: 6, maxZoom: 19 }, opts.leaflet || {}));
    const sat = L.tileLayer(TILE + 'World_Imagery/MapServer/tile/{z}/{y}/{x}', {
      maxZoom: 19, maxNativeZoom: 17, // desert tiles stop at ~17: upscale instead of showing "no data" tiles
      attribution: 'Tiles © Esri — Maxar, Earthstar Geographics',
    }).addTo(map);
    L.tileLayer(TILE + 'Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, maxNativeZoom: 17, opacity: 0.9 }).addTo(map);
    let failed = 0;
    sat.on('tileerror', () => { if (++failed === 8) WG.toast('تعذر تحميل صور الخريطة', 'تحقق من الاتصال بالإنترنت.', 'warn'); });
    map.setView(opts.center || [25.44, 30.55], opts.zoom || 12);
    return map;
  };

  const CAR_SVG = '<svg viewBox="0 0 40 40" aria-hidden="true">'
    + '<path class="body" d="M12 9Q12 3.5 20 3.5T28 9L29 31Q29 36.5 20 36.5T11 31Z" stroke="rgba(0,0,0,.55)" stroke-width="1"/>'
    + '<path d="M14.2 12.2Q20 9.6 25.8 12.2L25 17.2Q20 15.6 15 17.2Z" fill="#d6ecff" opacity=".95"/>'
    + '<rect x="14.5" y="17.6" width="11" height="9" rx="2" fill="rgba(0,0,0,.22)"/>'
    + '<path d="M15.4 27.2Q20 28.7 24.6 27.2L25.2 30.2Q20 31.8 14.8 30.2Z" fill="#9fc6f0" opacity=".85"/>'
    + '<path d="M13.4 5.2h3.2v2h-3.2zM23.4 5.2h3.2v2h-3.2z" fill="#fff3b0"/>'
    + '<path d="M13.2 33.2h3v1.8h-3zM23.8 33.2h3v1.8h-3z" fill="#ef4444"/></svg>';

  /** The car points UP (north) at rotation 0, so rotate(heading) is correct. */
  WG.map.carIcon = (state = 'online') => L.divIcon({
    className: 'wg-car-icon',
    html: '<div class="wg-car is-' + state + '"><div class="wg-car-rot">' + CAR_SVG + '</div></div>',
    iconSize: [42, 42], iconAnchor: [21, 21], popupAnchor: [0, -18],
  });

  WG.map.pin = (kind, text = '') => L.divIcon({
    className: 'wg-pin-icon',
    html: '<div class="wg-pin ' + kind + '"><span>' + WG.esc(text || (kind === 'pickup' ? 'A' : 'B')) + '</span></div>',
    iconSize: [30, 30], iconAnchor: [4, 30], popupAnchor: [10, -28],
  });

  /**
   * Stable marker registry. Markers are created once and then only moved:
   * no clearLayers, no re-creation on poll. Movement is eased via rAF and the
   * rotation is applied to an inner node so it never fights Leaflet's own transform.
   */
  WG.map.Fleet = class {
    constructor(map, { popup, duration = 1500 } = {}) {
      this.map = map;
      this.group = L.layerGroup().addTo(map);
      this.items = new Map();
      this.duration = duration;
      this.popup = popup || ((d) => '<strong>' + WG.esc(d.name) + '</strong>');
      this.hiddenZone = null;
    }
    _node(e) { return e.marker.getElement(); }
    _rot(e) { const r = this._node(e)?.querySelector('.wg-car-rot'); if (r) r.style.transform = 'rotate(' + e.rot + 'deg)'; }
    _state(e) { const c = this._node(e)?.querySelector('.wg-car'); if (c) c.className = 'wg-car is-' + e.state; }
    _turn(e, target) {
      const diff = ((((target - e.rot) % 360) + 540) % 360) - 180; // shortest arc, no 350°→10° spin
      e.rot += diff;
      this._rot(e);
    }
    _glide(e, lat, lng) {
      cancelAnimationFrame(e.raf);
      const from = e.marker.getLatLng();
      e.lat = lat; e.lng = lng;
      if (WG.geo.distanceM(from.lat, from.lng, lat, lng) > 3000) { e.marker.setLatLng([lat, lng]); return; }
      const t0 = performance.now(), ms = this.duration;
      const step = (now) => {
        const t = Math.min(1, (now - t0) / ms);
        const k = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
        e.marker.setLatLng([from.lat + (lat - from.lat) * k, from.lng + (lng - from.lng) * k]);
        e.raf = t < 1 ? requestAnimationFrame(step) : 0;
      };
      e.raf = requestAnimationFrame(step);
    }
    upsert(d) {
      if (d.lat == null || d.lng == null) return;
      const id = String(d.id);
      const state = d.online ? (d.busy ? 'busy' : 'online') : 'offline';
      let e = this.items.get(id);
      if (!e) {
        const marker = L.marker([d.lat, d.lng], { icon: WG.map.carIcon(state), keyboard: false, zIndexOffset: d.online ? 500 : 0 });
        e = { marker, lat: d.lat, lng: d.lng, rot: typeof d.heading === 'number' ? d.heading : 0, state, raf: 0, data: d };
        const entry = e;
        marker.bindPopup(() => this.popup(entry.data));
        marker.on('add', () => { this._rot(entry); this._state(entry); });
        this.items.set(id, e);
        if (this.hiddenZone === null || this.hiddenZone === d.zone) this.group.addLayer(marker);
        return;
      }
      e.data = d;
      if (e.state !== state) { e.state = state; this._state(e); e.marker.setZIndexOffset(d.online ? 500 : 0); }
      const moved = WG.geo.distanceM(e.lat, e.lng, d.lat, d.lng);
      if (typeof d.heading === 'number') this._turn(e, d.heading);
      else if (moved > 6) this._turn(e, WG.geo.bearing(e.lat, e.lng, d.lat, d.lng));
      if (moved > 1) this._glide(e, d.lat, d.lng);
    }
    prune(ids) {
      for (const [id, e] of this.items) {
        if (!ids.has(id)) { cancelAnimationFrame(e.raf); this.group.removeLayer(e.marker); this.items.delete(id); }
      }
    }
    /** Show only one zone's captains (null = all). Markers are hidden, not destroyed. */
    filterZone(slug) {
      this.hiddenZone = slug || null;
      for (const e of this.items.values()) {
        const show = !slug || e.data.zone === slug;
        if (show && !this.group.hasLayer(e.marker)) this.group.addLayer(e.marker);
        if (!show && this.group.hasLayer(e.marker)) this.group.removeLayer(e.marker);
      }
    }
    focus(id) {
      const e = this.items.get(String(id));
      if (!e) return;
      if (!this.group.hasLayer(e.marker)) this.group.addLayer(e.marker);
      this.map.flyTo(e.marker.getLatLng(), Math.max(this.map.getZoom(), 15), { duration: 0.9 });
      e.marker.openPopup();
    }
  };

  /* ----------------------------------------------------------------- routes */
  WG.route = {
    /** Draw an OSRM GeoJSON LineString. Returns null (draws NOTHING) when there is no road geometry. */
    draw(map, geometry, { color = '#f5b942', weight = 6 } = {}) {
      if (!geometry || !Array.isArray(geometry.coordinates) || geometry.coordinates.length < 2) return null;
      if (window.google?.maps && map instanceof google.maps.Map) return WG.googleMap.route(map, geometry, color);
      const pts = geometry.coordinates.map(([lng, lat]) => [lat, lng]);
      const casing = L.polyline(pts, { color: '#0b1220', weight: weight + 4, opacity: 0.55, lineCap: 'round', lineJoin: 'round', interactive: false });
      const line = L.polyline(pts, { color, weight, opacity: 0.95, lineCap: 'round', lineJoin: 'round', interactive: false });
      const g = L.layerGroup([casing, line]).addTo(map);
      g.getBounds = () => line.getBounds();
      return g;
    },
    clear(map, layer) { if (layer) { if (typeof layer.setMap === 'function') layer.setMap(null); else map.removeLayer(layer); } return null; },
    estimate(p, d) {
      return WG.api(WG.routes.estimate, { method: 'POST', body: { pickup_lat: p.lat, pickup_lng: p.lng, dropoff_lat: d.lat, dropoff_lng: d.lng } });
    },
  };

  /** Fly to a zone ({bounds:[[s,w],[n,e]], zoom}) or to the union of all zones. */
  WG.zoneFly = (map, zone, zonesAll) => {
    if (window.google?.maps && map instanceof google.maps.Map) {
      if (zone) { const b = new google.maps.LatLngBounds({ lat: zone.bounds[0][0], lng: zone.bounds[0][1] }, { lat: zone.bounds[1][0], lng: zone.bounds[1][1] }); map.fitBounds(b, 40); if (zone.zoom) google.maps.event.addListenerOnce(map, 'bounds_changed', () => map.setZoom(Math.min(map.getZoom(), zone.zoom))); return; }
      const b = new google.maps.LatLngBounds(); zonesAll.forEach(z => { b.extend({lat:z.bounds[0][0],lng:z.bounds[0][1]}); b.extend({lat:z.bounds[1][0],lng:z.bounds[1][1]}); }); if (!b.isEmpty()) map.fitBounds(b, 30); return;
    }
    if (zone) return map.flyToBounds(zone.bounds, { padding: [40, 40], maxZoom: zone.zoom || 13, duration: 1.1 });
    const b = zonesAll.map((z) => z.bounds);
    if (!b.length) return;
    map.flyToBounds([[Math.min(...b.map((x) => x[0][0])), Math.min(...b.map((x) => x[0][1]))], [Math.max(...b.map((x) => x[1][0])), Math.max(...b.map((x) => x[1][1]))]], { padding: [30, 30], duration: 1.2 });
  };

  /* ------------------------------------------------ Google Maps provider */
  WG.googleMap = {
    ready: () => window.WG_GOOGLE_MAPS_READY || Promise.resolve(false),
    create(id, opts = {}) {
      const c = opts.center || [25.4411, 30.5428];
      return new google.maps.Map(document.getElementById(id), {
        center: { lat: Number(c[0]), lng: Number(c[1]) }, zoom: opts.zoom || 12,
        mapTypeId: google.maps.MapTypeId.SATELLITE, mapTypeControl: true,
        streetViewControl: false, fullscreenControl: true, clickableIcons: true,
        gestureHandling: 'greedy', mapTypeControlOptions: { position: google.maps.ControlPosition.TOP_LEFT }
      });
    },
    marker(map, position, title, color = '#2684ff', draggable = false) {
      const marker = new google.maps.Marker({ map, position, title: title || '', draggable,
        icon: { path: google.maps.SymbolPath.CIRCLE, scale: 8, fillColor: color, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 } });
      return marker;
    },
    polygon(map, paths, options = {}) {
      return new google.maps.Polygon({ map, paths, strokeColor: options.color || '#4f8cff', strokeOpacity: .9,
        strokeWeight: options.weight || 2, fillColor: options.fillColor || '#4f8cff', fillOpacity: options.fillOpacity ?? .08,
        clickable: false });
    },
    geoJson(map, geojson, options = {}) {
      if (!geojson) return;
      const data = typeof geojson === 'string' ? JSON.parse(geojson) : geojson;
      const features = data.type === 'FeatureCollection' ? data.features : [data.type === 'Feature' ? data : { type: 'Feature', properties: {}, geometry: data }];
      const layers = [];
      const addLine = (coords, style = {}) => layers.push(new google.maps.Polyline({ map, path: coords.map(([lng, lat]) => ({ lat, lng })), strokeColor: style.color || options.color || '#4f8cff', strokeOpacity: .9, strokeWeight: style.weight || options.weight || 2 }));
      const addPoly = (rings, style = {}) => layers.push(new google.maps.Polygon({ map, paths: rings.map(r => r.map(([lng, lat]) => ({ lat, lng }))), strokeColor: style.color || options.color || '#4f8cff', strokeOpacity: .9, strokeWeight: style.weight || options.weight || 2, fillColor: style.fillColor || options.fillColor || '#4f8cff', fillOpacity: style.fillOpacity ?? options.fillOpacity ?? .08 }));
      features.forEach(f => { const g = f.geometry; if (!g) return; const t = g.type, c = g.coordinates; if (t === 'Polygon') addPoly(c); else if (t === 'MultiPolygon') c.forEach(addPoly); else if (t === 'LineString') addLine(c); else if (t === 'MultiLineString') c.forEach(addLine); else if (t === 'Point') { const m = WG.googleMap.marker(map, { lat: c[1], lng: c[0] }, f.properties?.name_ar || f.properties?.name_en || ''); layers.push(m); } });
      return { setMap(value) { layers.forEach(l => l.setMap(value)); } };
    },
    fit(map, points, padding = 60) { const b = new google.maps.LatLngBounds(); points.forEach(p => b.extend({ lat: Number(p.lat ?? p[0]), lng: Number(p.lng ?? p[1]) })); map.fitBounds(b, padding); },
    route(map, geometry, color = '#f5b942') {
      if (!geometry?.coordinates || geometry.coordinates.length < 2) return null;
      return new google.maps.Polyline({ map, path: geometry.coordinates.map(([lng, lat]) => ({ lat, lng })), geodesic: false, strokeColor: color, strokeOpacity: .95, strokeWeight: 6 });
    }
  };

  WG.googleMap.Fleet = class {
    constructor(map, { popup, duration = 1500 } = {}) { this.map = map; this.items = new Map(); this.popup = popup || (d => WG.esc(d.name)); this.info = new google.maps.InfoWindow(); this.duration = duration; this.hiddenZone = null; }
    upsert(d) {
      if (d.lat == null || d.lng == null) return;
      const id = String(d.id), state = d.online ? (d.busy ? 'busy' : 'online') : 'offline'; let e = this.items.get(id);
      const color = state === 'busy' ? '#f5b942' : state === 'online' ? '#2684ff' : '#7b8492';
      const pos = { lat: Number(d.lat), lng: Number(d.lng) };
      if (!e) {
        const marker = new google.maps.Marker({ map: this.hiddenZone === null || this.hiddenZone === d.zone ? this.map : null, position: pos, title: d.name, label: { text: '●', color: '#fff', fontSize: '16px' }, icon: { path: google.maps.SymbolPath.CIRCLE, scale: 10, fillColor: color, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 }, zIndex: d.online ? 500 : 1 });
        e = { marker, data: d, state }; this.items.set(id, e);
        marker.addListener('click', () => { this.info.setContent(this.popup(e.data)); this.info.open(this.map, marker); });
        return;
      }
      e.data = d; e.state = state; e.marker.setPosition(pos); e.marker.setIcon({ path: google.maps.SymbolPath.CIRCLE, scale: 10, fillColor: color, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 }); e.marker.setZIndex(d.online ? 500 : 1);
    }
    prune(ids) { for (const [id, e] of this.items) if (!ids.has(id)) { e.marker.setMap(null); this.items.delete(id); } }
    filterZone(slug) { this.hiddenZone = slug || null; for (const e of this.items.values()) e.marker.setMap(!slug || e.data.zone === slug ? this.map : null); }
    focus(id) { const e = this.items.get(String(id)); if (!e) return; e.marker.setMap(this.map); this.map.panTo(e.marker.getPosition()); this.map.setZoom(Math.max(this.map.getZoom(), 15)); google.maps.event.trigger(e.marker, 'click'); }
  };

  /* ------------------------------------------------------------ notifications */
  WG.notif = (() => {
    const seen = new Set();
    let first = true, opened = false;
    const bell = () => document.getElementById('wgBell');
    const panel = () => document.getElementById('wgNotifPanel');
    const dot = () => document.getElementById('wgBellDot');
    const render = (items) => {
      const list = document.getElementById('wgNotifList');
      if (!list) return;
      list.innerHTML = items.length
        ? items.map((i) => '<div class="wg-notif-item ' + (i.read ? '' : 'unread') + '"><b>' + WG.esc(i.title) + '</b><span class="wg-muted">' + WG.esc(i.body) + '</span><div class="small wg-muted mt-1">' + WG.esc(i.age || '') + '</div></div>').join('')
        : '<div class="wg-empty py-4"><div class="ico"><i class="fa-regular fa-bell"></i></div><b>لا توجد إشعارات</b>ستظهر هنا أحداث رحلاتك المهمة.</div>';
    };
    const pull = async () => {
      if (!WG.routes.notifications) return;
      const r = await WG.api(WG.routes.notifications);
      if (!r.ok) return;
      const { unread, items } = r.data;
      const d = dot();
      if (d) { d.textContent = unread > 9 ? '9+' : unread; d.classList.toggle('show', unread > 0); }
      render(items);
      items.filter((i) => !i.read && !seen.has(i.id)).forEach((i) => {
        if (!first) { WG.toast(i.title, i.body, 'ok', 7000); document.dispatchEvent(new CustomEvent('wg:notify', { detail: i })); }
      });
      items.forEach((i) => seen.add(i.id));
      first = false;
    };
    const init = () => {
      const b = bell();
      if (!b) return;
      b.addEventListener('click', (ev) => {
        ev.stopPropagation();
        opened = !opened;
        panel().classList.toggle('open', opened);
        if (opened) setTimeout(async () => { await WG.api(WG.routes.notificationsRead, { method: 'POST' }); pull(); }, 1500);
      });
      document.addEventListener('click', (ev) => { if (opened && !panel().contains(ev.target)) { opened = false; panel().classList.remove('open'); } });
      WG.poll(pull, 20000);
    };
    return { init, pull };
  })();

  /* ------------------------------------------------------------------ theme */
  WG.theme = () => {
    const btn = document.getElementById('themeToggle');
    const logo = document.getElementById('waygoLogo');
    const set = (t) => {
      document.documentElement.dataset.theme = t;
      try { localStorage.setItem('waygo-theme', t); } catch (e) { /* private mode */ }
      if (logo) logo.src = t === 'dark' ? logo.dataset.dark : logo.dataset.light;
      if (btn) btn.innerHTML = t === 'dark' ? '<i class="fa-solid fa-sun"></i>' : '<i class="fa-solid fa-moon"></i>';
    };
    set(document.documentElement.dataset.theme || 'dark');
    btn?.addEventListener('click', () => set(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'));
  };

  document.addEventListener('DOMContentLoaded', () => { WG.theme(); WG.notif.init(); });
})();
