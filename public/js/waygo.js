/* WAYGO shared client library — maps, fleet markers, routes, API, toasts, notifications. */
(function () {
  'use strict';
  const WG = (window.WG = window.WG || {});
  WG.routes = window.WG_ROUTES || {};

  /* ---------------------------------------------------------------- helpers */
  /** Client-side phrase translator (dictionary injected by the layout when the site is in English). */
  WG.tr = (() => {
    const dict = window.WG_I18N || {};
    const keys = Object.keys(dict).sort((a, b) => b.length - a.length);
    if (!keys.length) return (s) => s;
    const esc = (k) => k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const re = new RegExp('(?<![\\u0600-\\u06FF])(?:' + keys.map(esc).join('|') + ')(?![\\u0600-\\u06FF])', 'g');
    return (s) => String(s ?? '').replace(re, (m) => dict[m] ?? m);
  })();
  const WG_LOCALE_EN = () => window.WG_LOCALE === 'en';
  WG.esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  WG.csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  WG.cityLabel = (c) => WG.tr(({ 'El Kharga': 'الخارجة', Dakhla: 'الداخلة', Farafra: 'الفرافرة' })[c] || c || '—');
  /* User preferences (device-local): theme, text size, motion, contrast, density, units, map type, sound, auto-locate. */
  WG.prefs = {
    get() { try { return JSON.parse(localStorage.getItem('waygo-prefs') || '{}'); } catch (e) { return {}; } },
    val(k, d) { const v = this.get()[k]; return v === undefined ? d : v; },
    set(k, v) {
      const p = this.get(); p[k] = v;
      try { localStorage.setItem('waygo-prefs', JSON.stringify(p)); } catch (e) { /* private mode */ }
      this.apply();
    },
    reset() { try { localStorage.removeItem('waygo-prefs'); localStorage.removeItem('waygo-theme'); localStorage.removeItem('wg_mute'); } catch (e) { /* ignore */ } this.apply(true); },
    apply(clear) {
      const d = document.documentElement, p = this.get();
      ['motion', 'text', 'contrast', 'density'].forEach((k) => { if (p[k]) d.dataset[k] = p[k]; else delete d.dataset[k]; });
      if (p.theme === 'system') d.dataset.theme = matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
      else if (p.theme) d.dataset.theme = p.theme;
      else if (clear) d.dataset.theme = 'dark';
    },
  };
  WG.units = {
    km: (n) => (WG.prefs.val('units', 'km') === 'mi' ? (Number(n) * 0.621371).toFixed(1) + ' ' + WG.tr('ميل') : Number(n) + ' ' + WG.tr('كم')),
  };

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
      return { ok: false, status: 0, data: null, message: WG.tr('تعذر الاتصال بالخادم. تحقق من الإنترنت وحاول مرة أخرى.') };
    }
    let data = null;
    try { data = await res.json(); } catch (e) { /* non-JSON body */ }
    let message = null;
    if (!res.ok) {
      message = data?.message
        || (data?.errors && Object.values(data.errors).flat().join(' '))
        || WG.tr(res.status === 419 ? 'انتهت الجلسة. حدّث الصفحة ثم حاول مجدداً.' : res.status === 429 ? 'محاولات كثيرة. انتظر لحظات.' : 'حدث خطأ غير متوقع.');
    }
    return { ok: res.ok, status: res.status, data, message };
  };

  WG.toast = (title, body = '', type = 'info', ms = 5000) => {
    title = WG.tr(title); body = WG.tr(body);
    if (WG.prefs.val('haptics', false) && navigator.vibrate && type !== 'ok') { try { navigator.vibrate(type === 'err' ? [40, 40, 40] : 30); } catch (e) { /* ignore */ } }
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
    el.innerHTML = '<div>' + WG.esc(title) + '</div>' + (body ? '<small>' + WG.esc(body) + '</small>' : '')
      + '<button type="button" class="wg-toast-x" aria-label="' + WG.esc(WG.tr('إغلاق')) + '">&times;</button>';
    box.appendChild(el);
    const timer = setTimeout(() => el.remove(), ms);
    el.querySelector('.wg-toast-x').addEventListener('click', () => { clearTimeout(timer); el.remove(); });
  };

  /** Inline confirm: no dialog, no overlay. The question appears inside the form (or under the
   *  control) that asked, with its own تأكيد / إلغاء buttons; the action fires from there.
   *  Returns a Promise<boolean>. */
  WG.confirm = (message, opts = {}) => new Promise((resolve) => {
    message = WG.tr(message);
    const anchor = opts.el || document.activeElement;
    /* Ask inside a container wide enough to read: a table cell is not, so walk up past the
       table parts to the card that holds it and put the question at the end of that. */
    const wideEnough = (n) => {
      if (!n || n === document.body || n.clientWidth < 240) return false;
      if (/^(TD|TH|TR|TBODY|THEAD|TABLE)$/.test(n.tagName)) return false;
      const ox = getComputedStyle(n).overflowX;   // a sideways scroller would push the question off screen
      return ox !== 'auto' && ox !== 'scroll';
    };
    let host = null;
    for (let n = anchor; n && n !== document.body; n = n.parentElement) {
      if (wideEnough(n)) { host = n; break; }
    }
    if (!host) host = (anchor && anchor.parentElement) || document.body;
    const box = document.createElement('div');
    box.className = 'wg-inline-confirm' + (opts.danger ? ' danger' : '');
    box.setAttribute('role', 'group');
    box.setAttribute('aria-live', 'polite');
    box.innerHTML = '<p>' + WG.esc(message) + '</p>'
      + '<div class="acts"><button type="button" data-no>' + WG.esc(opts.cancelText || 'إلغاء') + '</button>'
      + '<button type="button" data-yes>' + WG.esc(opts.okText || 'تأكيد') + '</button></div>';
    host.appendChild(box);
    const done = (v) => {
      box.remove();
      document.removeEventListener('keydown', key);
      if (anchor && anchor.focus) { try { anchor.focus(); } catch (e) { /* ignore */ } }
      resolve(v);
    };
    const key = (e) => { if (e.key === 'Escape') done(false); };
    document.addEventListener('keydown', key);
    box.addEventListener('click', (e) => {
      if (e.target.closest('[data-no]')) done(false);
      else if (e.target.closest('[data-yes]')) done(true);
    });
    try { box.querySelector('[data-yes]').focus({ preventScroll: true }); } catch (e) { /* ignore */ }
  });

  /** A short line of text under the control that caused it. No overlay, no timer, aria-live. */
  WG.notice = (el, message, kind = 'info') => {
    if (typeof el === 'string') el = document.getElementById(el);
    if (!el) return null;
    const where = el.form || el.parentElement;
    let box = where && where.querySelector('.wg-inline-note[data-for="' + (el.id || 'x') + '"]');
    if (!box) {
      box = document.createElement('div');
      box.className = 'wg-inline-note';
      box.dataset.for = el.id || 'x';
      (where || document.body).appendChild(box);
    }
    box.className = 'wg-inline-note ' + (kind === 'error' ? 'error' : kind === 'ok' ? 'ok' : '');
    box.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    box.setAttribute('aria-live', kind === 'error' ? 'assertive' : 'polite');
    box.textContent = WG.tr(message);
    return box;
  };

  /** Any form with data-confirm="..." asks in-app first, then submits. */
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (!f || !f.dataset || !f.dataset.confirm) return;
    if (f.dataset.wgConfirmed === '1') { delete f.dataset.wgConfirmed; return; }
    e.preventDefault();
    e.stopPropagation();
    WG.confirm(f.dataset.confirm, {
      el: f,
      danger: f.dataset.confirmDanger === '1',
      okText: f.dataset.confirmOk || 'تأكيد',
    }).then((ok) => {
      if (!ok) return;
      f.dataset.wgConfirmed = '1';
      if (f.requestSubmit) f.requestSubmit(); else f.submit();
    });
  }, true);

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

  /* One map style on every page: satellite imagery with place/road labels on top (Esri World Imagery + Reference). */
  const BASE_URL = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
  const BASE_OPTS = { maxZoom: 19, maxNativeZoom: 17, attribution: 'Imagery &copy; Esri, Maxar, Earthstar Geographics' };
  const LABELS_URL = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}';
  const LABELS_OPTS = { maxNativeZoom: 13, maxZoom: 14, pane: 'shadowPane', opacity: 0.95, interactive: false };

  /* Offline tiles: Kharga and Dakhla are pre-seeded at z10-z14 inside public/tiles and served by
     this app, so the map still draws on a LAN with no internet. Capped by bounds and zoom; the
     vector style takes over when someone switches to it and the network is there. */
  const LOCAL_URL = (window.WG_TILES_URL || '/tiles') + '/{z}/{x}/{y}.jpg';
  const LOCAL_LABELS_URL = (window.WG_TILES_LABELS_URL || '/tiles-labels') + '/{z}/{x}/{y}.png';
  const LOCAL_BOUNDS = L.latLngBounds([[25.29, 28.83], [25.64, 30.70]]);
  const LOCAL_OPTS = { minZoom: 10, maxZoom: 14, maxNativeZoom: 14, bounds: LOCAL_BOUNDS, keepBuffer: 2, attribution: '&copy; Esri' };

  /** Places (POI) shown by default, grouped by category. Data: OpenStreetMap via Overpass (loaded for the visible area). */
  WG.places = {
    CATS: [
      { k: 'health', label: 'صحة', icon: 'fa-kit-medical', color: '#a8432f', tags: [['amenity', 'hospital|clinic|pharmacy|doctors|dentist']] },
      { k: 'edu', label: 'تعليم', icon: 'fa-graduation-cap', color: '#0f766e', tags: [['amenity', 'school|university|college|kindergarten']] },
      { k: 'food', label: 'مطاعم وكافيهات', icon: 'fa-utensils', color: '#b9762a', tags: [['amenity', 'restaurant|cafe|fast_food']] },
      { k: 'shop', label: 'تسوق', icon: 'fa-cart-shopping', color: '#2f8f6f', tags: [['shop', 'supermarket|mall|convenience|bakery|department_store'], ['amenity', 'marketplace']] },
      { k: 'fuel', label: 'بنزينة', icon: 'fa-gas-pump', color: '#c9a227', tags: [['amenity', 'fuel']] },
      { k: 'bank', label: 'بنوك وبريد', icon: 'fa-building-columns', color: '#4b6b7a', tags: [['amenity', 'bank|atm|post_office']] },
      { k: 'mosque', label: 'مساجد وكنائس', icon: 'fa-place-of-worship', color: '#5f8a5f', tags: [['amenity', 'place_of_worship']] },
      { k: 'hotel', label: 'فنادق وسياحة', icon: 'fa-hotel', color: '#9c6b2f', tags: [['tourism', 'hotel|guest_house|hostel|attraction|museum|viewpoint'], ['leisure', 'park']] },
      { k: 'gov', label: 'خدمات حكومية', icon: 'fa-landmark', color: '#64748b', tags: [['amenity', 'police|townhall|courthouse|fire_station']] },
    ],
    ENDPOINTS: ['https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter'],
    MIN_ZOOM: 12,
    classify(tags) {
      for (const c of this.CATS) for (const [k, re] of c.tags) if (tags[k] && new RegExp('^(' + re + ')$').test(tags[k])) return c;
      return null;
    },
    query(b) {
      const bb = '(' + [b.getSouth(), b.getWest(), b.getNorth(), b.getEast()].map((x) => x.toFixed(4)).join(',') + ')';
      const parts = [];
      this.CATS.forEach((c) => c.tags.forEach(([k, re]) => parts.push('nwr["' + k + '"~"^(' + re + ')$"]' + bb + ';')));
      return '[out:json][timeout:25];(' + parts.join('') + ');out center 500;';
    },
    async fetchArea(b) {
      const q = this.query(b);
      const key = 'wgpoi:' + q.length + ':' + [b.getSouth(), b.getWest(), b.getNorth(), b.getEast()].map((x) => x.toFixed(2)).join('_');
      try { const c = JSON.parse(localStorage.getItem(key) || 'null'); if (c && Date.now() - c.t < 12 * 3600e3) return c.d; } catch (e) { /* ignore */ }
      for (const url of this.ENDPOINTS) {
        try {
          const ctl = new AbortController(); const to = setTimeout(() => ctl.abort(), 22000);
          const r = await fetch(url, { method: 'POST', body: 'data=' + encodeURIComponent(q), headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, signal: ctl.signal });
          clearTimeout(to);
          if (!r.ok) continue;
          const j = await r.json(); const d = (j.elements || []).slice(0, 500);
          try { localStorage.setItem(key, JSON.stringify({ t: Date.now(), d })); } catch (e) { /* quota */ }
          return d;
        } catch (e) { /* try next endpoint */ }
      }
      return null;
    },
    /** Adds the category panel (all ON by default) and keeps the markers in sync with the visible area. */
    attach(map) {
      const P = this;
      map.createPane('wgPoi').style.zIndex = 450;
      const groups = {}, on = {}, seen = new Set(), fetched = [];
      P.CATS.forEach((c) => { groups[c.k] = L.layerGroup().addTo(map); on[c.k] = true; });
      groups.towns = L.layerGroup().addTo(map); on.towns = true;

      const ctl = L.control({ position: 'topleft' });
      let statusEl;
      ctl.onAdd = () => {
        const d = L.DomUtil.create('div', 'wg-poi-panel closed');
        d.innerHTML = WG.tr('<button type="button" class="head" aria-expanded="false"><i class="fa-solid fa-layer-group"></i> الأماكن <i class="fa-solid fa-chevron-up chev"></i></button>'
          + '<div class="body">' + [{ k: 'towns', label: 'مدن وقرى', icon: 'fa-city', color: '#f59e0b' }].concat(P.CATS).map((c) =>
            '<label class="cat" style="--c:' + c.color + '"><input type="checkbox" data-k="' + c.k + '" checked><span class="ic"><i class="fa-solid ' + c.icon + '"></i></span><span>' + c.label + '</span></label>').join('')
          + '<div class="st" data-st></div></div>');
        statusEl = d.querySelector('[data-st]');
        L.DomEvent.disableClickPropagation(d); L.DomEvent.disableScrollPropagation(d);
        d.querySelector('.head').addEventListener('click', (e) => { const open = d.classList.toggle('closed'); e.currentTarget.setAttribute('aria-expanded', String(!open)); });
        d.querySelectorAll('input[data-k]').forEach((cb) => cb.addEventListener('change', () => {
          on[cb.dataset.k] = cb.checked;
          if (cb.checked) groups[cb.dataset.k].addTo(map); else map.removeLayer(groups[cb.dataset.k]);
        }));
        return d;
      };
      // No category toggle: every category is always shown.
      const status = (t) => { if (statusEl) statusEl.textContent = WG.tr(t || ''); };

      // cities / villages (static file shipped with the app)
      if (window.WG_GEO_URL) {
        fetch(window.WG_GEO_URL).then((r) => r.json()).then((geo) => {
          (geo.features || []).forEach((f) => {
            if (!f.geometry || f.geometry.type !== 'Point') return;
            const [lng, lat] = f.geometry.coordinates;
            L.marker([lat, lng], { pane: 'wgPoi', keyboard: false, icon: L.divIcon({ className: 'wg-town-icon', html: '<span>' + WG.esc((WG_LOCALE_EN() ? (f.properties.name_en || f.properties.name_ar) : (f.properties.name_ar || f.properties.name_en)) || '') + '</span>', iconSize: [0, 0] }) }).addTo(groups.towns);
          });
        }).catch(() => {});
      }

      const addElements = (els) => {
        els.forEach((el) => {
          const id = el.type + el.id; if (seen.has(id)) return;
          const tags = el.tags || {}, c = P.classify(tags); if (!c) return;
          const lat = el.lat ?? el.center?.lat, lng = el.lon ?? el.center?.lon; if (lat == null) return;
          seen.add(id);
          const name = (WG_LOCALE_EN() ? (tags['name:en'] || tags.name || tags['name:ar']) : (tags['name:ar'] || tags.name || tags['name:en'])) || WG.tr(c.label);
          L.marker([lat, lng], { pane: 'wgPoi', keyboard: false, icon: L.divIcon({ className: 'wg-poi-icon', html: '<div class="wg-poi" style="--c:' + c.color + '"><i class="fa-solid ' + c.icon + '"></i></div>', iconSize: [26, 26], iconAnchor: [13, 13] }) })
            .bindTooltip(WG.esc(name), { direction: 'top', offset: [0, -10] })
            .bindPopup('<strong>' + WG.esc(name) + '</strong><br><span class="wg-muted">' + WG.tr(c.label) + '</span>')
            .addTo(groups[c.k]);
        });
      };

      let busy = false, timer = 0;
      const load = async () => {
        if (busy) return;
        if (map.getZoom() < P.MIN_ZOOM) { status('قرّب الخريطة لعرض الأماكن'); return; }
        const view = map.getBounds();
        if (fetched.some((f) => f.contains(view))) { status(seen.size + ' مكان'); return; }
        const area = view.pad(0.3);
        busy = true; status('جارٍ تحميل الأماكن…');
        const els = await P.fetchArea(area);
        busy = false;
        if (els) { fetched.push(area); addElements(els); status(seen.size ? seen.size + ' مكان' : 'لا توجد أماكن مسجلة هنا'); }
        else status('تعذر تحميل الأماكن الآن');
      };
      map.on('moveend', () => { clearTimeout(timer); timer = setTimeout(load, 500); });
      setTimeout(load, 400);
    },
  };

  /** Shared map factory: same tiles + same places panel everywhere. */
  WG.map.create = (id, opts = {}) => {
    const map = L.map(id, Object.assign({ minZoom: 6, maxZoom: 19, zoomControl: true }, opts.leaflet || {}));
    const base = L.tileLayer(BASE_URL, BASE_OPTS);
    const labels = L.tileLayer(LABELS_URL, LABELS_OPTS);
    const local = L.tileLayer(LOCAL_URL, LOCAL_OPTS);
    const localLabels = L.tileLayer(LOCAL_LABELS_URL, Object.assign({}, LOCAL_OPTS, { pane: 'shadowPane', opacity: 0.95, interactive: false }));
    let refreshToggle = () => {};
    /* Default: WAYGO vector map (MapLibre GL, OpenFreeMap tiles, no key). Satellite (Esri) is optional; it is also the fallback when WebGL is missing. */
    const canVector = () => { try { if (!(window.maplibregl && L.maplibreGL && window.WG_MAP_STYLE)) return false; const c = document.createElement('canvas'); return !!(c.getContext('webgl2') || c.getContext('webgl')); } catch (e) { return false; } };
    /* Local tiles are the default: they are already on disk, they paint immediately, and the demo
       area has to work with the router unplugged. Vector and satellite stay one tap away. */
    let vec = null, mode = WG.prefs.val('mapBase3', 'local');
    if (!['local', 'vector', 'sat', 'raster'].includes(mode)) mode = 'local';
    if ((mode === 'vector' || mode === 'sat') && !canVector()) mode = 'local';
    if (navigator.onLine === false && mode !== 'local' && mode !== 'raster') mode = 'local';
    const styleUrl = () => window.WG_MAP_STYLE + '/' + (mode === 'sat' ? 'sat' : (document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark')) + '.json?lang=' + (window.WG_LOCALE === 'en' ? 'en' : 'ar');
    const applyMode = () => {
      if (vec) { map.removeLayer(vec); vec = null; }
      map.removeLayer(base); map.removeLayer(labels); map.removeLayer(local); map.removeLayer(localLabels);
      if (mode === 'local') {
        /* Pre-seeded tiles for the two oases, straight from this app. */
        local.addTo(map); localLabels.addTo(map);
        map.getContainer().classList.remove('wg-vector', 'wg-sat');
      } else if (mode === 'vector' || mode === 'sat') {
        vec = L.maplibreGL({ style: styleUrl(), attribution: (mode === 'sat' ? 'Imagery &copy; Esri, Maxar, Earthstar Geographics &middot; ' : '') + '<a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a> &copy; OpenMapTiles &middot; &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>' }).addTo(map);
        map.getContainer().classList.add('wg-vector'); map.getContainer().classList.toggle('wg-sat', mode === 'sat');
      } else { base.addTo(map); labels.addTo(map); map.getContainer().classList.remove('wg-vector', 'wg-sat'); }
    };
    applyMode();
    /* A vector style that never finishes loading means no network: drop to the local tiles instead
       of leaving a blank canvas in front of the room. */
    if (mode === 'vector' || mode === 'sat') {
      setTimeout(() => { try { const m = vec && vec.getMaplibreMap && vec.getMaplibreMap(); if (m && !m.isStyleLoaded()) { mode = 'local'; applyMode(); refreshToggle(); } } catch (e) { /* keep the vector map */ } }, 3000);
    }
    try { new MutationObserver(() => { if (mode === 'vector' && vec && vec.getMaplibreMap) vec.getMaplibreMap().setStyle(styleUrl()); }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] }); } catch (e) { /* theme switch needs a reload then */ }
    if (opts.layerToggle !== false && canVector()) {
      const ctl = L.control({ position: 'bottomleft' });
      ctl.onAdd = () => { const b = L.DomUtil.create('button', 'wg-layer-btn'); b.type = 'button'; b.setAttribute('aria-label', 'نوع الخريطة');
        const NEXT = { local: 'vector', vector: 'sat', sat: 'local' };
        const set = () => { const n = NEXT[mode] || 'vector';
          b.innerHTML = n === 'sat' ? '<i class="fa-solid fa-satellite"></i> قمر صناعي'
            : (n === 'vector' ? '<i class="fa-solid fa-map"></i> خريطة' : '<i class="fa-solid fa-location-dot"></i> خريطة العرض'); };
        set(); refreshToggle = set; L.DomEvent.disableClickPropagation(b);
        b.onclick = () => { mode = NEXT[mode] || 'local'; WG.prefs.set && WG.prefs.set('mapBase3', mode); applyMode(); set(); };
        return b; };
      ctl.addTo(map);
    }
    // Google first: when the Maps key works, Google's own hybrid map replaces the Esri tiles (all markers and routes stay as they are).
    /* Off by default: the map is drawn from the local tiles, and nothing in the demo asks for a
       provider basemap. A page can still opt in with google: true. */
    if (opts.google === true && navigator.onLine !== false) {
      WG.googleMap.ready().then((ok) => {
        if (!ok || !(L.gridLayer && L.gridLayer.googleMutant)) return;
        const type = ({ hybrid: 'hybrid', roadmap: 'roadmap', terrain: 'terrain' })[WG.prefs.val('mapType', 'hybrid')] || 'hybrid';
        try { L.gridLayer.googleMutant({ type, maxZoom: 19 }).addTo(map).bringToBack(); map.removeLayer(base); map.removeLayer(labels); map.removeLayer(local); map.removeLayer(localLabels); if (vec) { map.removeLayer(vec); vec = null; } if (map.getMinZoom() < 8) map.setMinZoom(8); }
        catch (e) { /* keep the Esri tiles */ }
      });
    }
    let failed = 0;
    /* Raster base unreachable (LAN without internet): fall back to the tiles on disk, quietly. */
    base.on('tileerror', () => { failed += 1; if (failed === 6 && mode !== 'local') { mode = 'local'; applyMode(); refreshToggle(); } });
    local.on('tileerror', () => { if (++failed === 1) WG.toast('خريطة العرض', 'المنطقة دي بره الخريطة المحملة — هتظهر لما النت يرجع.', 'warn'); });
    map.setView(opts.center || [25.44, 30.55], opts.zoom || 12);
    if (opts.places !== false) WG.places.attach(map);
    if (opts.zones !== false) WG.zones.drawLeaflet(map);
    // keep tiles filling the container when the layout settles after load (grid, fonts, panels)
    try {
      const el = map.getContainer();
      if (window.ResizeObserver) new ResizeObserver(() => map.invalidateSize({ animate: false })).observe(el);
      [250, 900, 2000].forEach((t) => setTimeout(() => map.invalidateSize({ animate: false }), t));
    } catch (e) { /* best effort */ }
    return map;
  };

  // 3D-styled car marker (white rounded EV, dark glass roof, light bar front, red bar rear),
  // drawn top-down so it reads like the reference renders the user sent.
  const CAR_SVG = '<svg viewBox="0 0 40 40" aria-hidden="true">'
    + '<defs><linearGradient id="wgCarBody" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#d9dee2"/><stop offset=".45" stop-color="#ffffff"/><stop offset="1" stop-color="#cfd5da"/></linearGradient>'
    + '<linearGradient id="wgCarGlass" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2b3238"/><stop offset="1" stop-color="#0c1014"/></linearGradient></defs>'
    + '<ellipse cx="20" cy="23" rx="12.5" ry="18.5" fill="rgba(0,0,0,.28)"/>'
    + '<rect x="6.2" y="9" width="4" height="8" rx="1.8" fill="#15191c"/><rect x="29.8" y="9" width="4" height="8" rx="1.8" fill="#15191c"/>'
    + '<rect x="6.2" y="25" width="4" height="8" rx="1.8" fill="#15191c"/><rect x="29.8" y="25" width="4" height="8" rx="1.8" fill="#15191c"/>'
    + '<rect x="7.1" y="11" width="2" height="4" rx="1" fill="#aab3b9"/><rect x="30.9" y="11" width="2" height="4" rx="1" fill="#aab3b9"/>'
    + '<rect x="7.1" y="27" width="2" height="4" rx="1" fill="#aab3b9"/><rect x="30.9" y="27" width="2" height="4" rx="1" fill="#aab3b9"/>'
    + '<path class="body" d="M11.4 9Q11.4 2.6 20 2.6T28.6 9L29.6 30Q29.6 37.6 20 37.6T10.4 30Z" fill="url(#wgCarBody)" stroke="#e9edf0" stroke-width="1"/>'
    + '<path d="M13.2 11.4Q20 8 26.8 11.4L26 31Q20 33.4 14 31Z" fill="#fff" stroke="#e3e8eb" stroke-width=".8"/>'
    + '<path d="M14.6 12.6Q20 10 25.4 12.6L24.6 29.6Q20 31.4 15.4 29.6Z" fill="url(#wgCarGlass)"/>'
    + '<path d="M16 13.8Q20 12.2 24 13.8L23.4 18.4Q20 17.4 16.6 18.4Z" fill="#5b646b" opacity=".75"/>'
    + '<path d="M9.4 12.6l-2.6-.4a1 1 0 0 0-.4 1.9l3 .6zM30.6 12.6l2.6-.4a1 1 0 0 1 .4 1.9l-3 .6z" fill="#0f1316"/>'
    + '<path d="M13.4 5.3Q20 3.6 26.6 5.3" stroke="#fff" stroke-width="1.7" fill="none" stroke-linecap="round" class="wg-car-front"/>'
    + '<path d="M14.2 35.4Q20 36.8 25.8 35.4" stroke="#ff4a3d" stroke-width="1.8" fill="none" stroke-linecap="round"/>'
    + '</svg>';

  /** Three car classes (economy white, comfort champagne, XL graphite and larger). */
  WG.carTypeOf = (d) => ['economy', 'comfort', 'xl'][Math.abs(Number(d && (d.id || d.driver_id) || 0)) % 3];
  const carSvgFor = (type) => {
    if (type === 'comfort') return CAR_SVG.replace('#d9dee2', '#e3cf98').replace('#ffffff"/><stop offset="1" stop-color="#cfd5da', '#fff3cf"/><stop offset="1" stop-color="#d3bb78');
    if (type === 'xl') return CAR_SVG.replace('#d9dee2', '#2b3136').replace('#ffffff"/><stop offset="1" stop-color="#cfd5da', '#6a747c"/><stop offset="1" stop-color="#262b30');
    return CAR_SVG;
  };
  WG.carSvgFor = carSvgFor;
  WG.carSvg = CAR_SVG;

  /** The car points UP (north) at rotation 0, so rotate(heading) is correct. */
  WG.map.carIcon = (state = 'online', type = 'economy') => L.divIcon({
    className: 'wg-car-icon',
    html: '<div class="wg-car is-' + state + ' t-' + type + '"><div class="wg-car-rot">' + carSvgFor(type) + '</div></div>',
    iconSize: [28, 28], iconAnchor: [14, 14], popupAnchor: [0, -14],
  });

  /** Passenger marker: pulsing ring + person glyph. */
  WG.map.personIcon = (stage = 'searching') => L.divIcon({
    className: 'wg-person-icon',
    html: '<div class="wg-person is-' + stage + '"><span class="ring"></span><span class="dot"><i class="fa-solid fa-person"></i></span></div>',
    iconSize: [38, 38], iconAnchor: [19, 19], popupAnchor: [0, -16],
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
      // Wide zoom: shrink cars to small dots-with-heading so a busy city does not turn into a pile.
      try {
        const sizeByZoom = () => { const z = map.getZoom(); const c = map.getContainer(); c.classList.toggle('wg-zoom-far', z < 12); c.classList.toggle('wg-zoom-mid', z >= 12 && z < 14); };
        map.on('zoomend', sizeByZoom); sizeByZoom();
      } catch (e) { /* google map: no zoom classes */ }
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
        const marker = L.marker([d.lat, d.lng], { icon: WG.map.carIcon(state, WG.carTypeOf(d)), keyboard: false, zIndexOffset: d.online ? 500 : 0 });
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
    estimate(p, d, promo) {
      return WG.api(WG.routes.estimate, { method: 'POST', body: { pickup_lat: p.lat, pickup_lng: p.lng, dropoff_lat: d.lat, dropoff_lng: d.lng, promo_code: promo || null } });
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
      const m = new google.maps.Map(document.getElementById(id), {
        center: { lat: Number(c[0]), lng: Number(c[1]) }, zoom: opts.zoom || 12,
        mapTypeId: ({ hybrid: google.maps.MapTypeId.HYBRID, roadmap: google.maps.MapTypeId.ROADMAP, terrain: google.maps.MapTypeId.TERRAIN })[WG.prefs.val('mapType', 'hybrid')] || google.maps.MapTypeId.HYBRID, mapTypeControl: true,
        streetViewControl: false, fullscreenControl: true, clickableIcons: true,
        gestureHandling: 'greedy', mapTypeControlOptions: { position: google.maps.ControlPosition.TOP_LEFT }
      });
      WG.zones.drawGoogle(m);
      return m;
    },
    /** Google marker icon for a car, rotated to the given heading (deg, 0 = north). */
    carIcon(state = 'online', rot = 0, type = 'economy') {
      const tint = state === 'offline' ? 'opacity=".55"' : '';
      const svg = carSvgFor(type).replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" ' + tint + ' ')
        .replace('<ellipse', '<g transform="rotate(' + Math.round(rot) + ' 20 20)"><ellipse')
        .replace('</svg>', '</g></svg>');
      return {
        url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg),
        scaledSize: new google.maps.Size(type === 'xl' ? 56 : 46, type === 'xl' ? 56 : 46),
        anchor: new google.maps.Point(type === 'xl' ? 28 : 23, type === 'xl' ? 28 : 23),
      };
    },
    marker(map, position, title, color = '#0f6f5f', draggable = false) {
      const marker = new google.maps.Marker({ map, position, title: title || '', draggable,
        icon: { path: google.maps.SymbolPath.CIRCLE, scale: 8, fillColor: color, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 } });
      return marker;
    },
    polygon(map, paths, options = {}) {
      return new google.maps.Polygon({ map, paths, strokeColor: options.color || '#2f8f6f', strokeOpacity: .9,
        strokeWeight: options.weight || 2, fillColor: options.fillColor || '#2f8f6f', fillOpacity: options.fillOpacity ?? .08,
        clickable: false });
    },
    geoJson(map, geojson, options = {}) {
      if (!geojson) return;
      const data = typeof geojson === 'string' ? JSON.parse(geojson) : geojson;
      const features = data.type === 'FeatureCollection' ? data.features : [data.type === 'Feature' ? data : { type: 'Feature', properties: {}, geometry: data }];
      const layers = [];
      const addLine = (coords, style = {}) => layers.push(new google.maps.Polyline({ map, path: coords.map(([lng, lat]) => ({ lat, lng })), strokeColor: style.color || options.color || '#2f8f6f', strokeOpacity: .9, strokeWeight: style.weight || options.weight || 2 }));
      const addPoly = (rings, style = {}) => layers.push(new google.maps.Polygon({ map, paths: rings.map(r => r.map(([lng, lat]) => ({ lat, lng }))), strokeColor: style.color || options.color || '#2f8f6f', strokeOpacity: .9, strokeWeight: style.weight || options.weight || 2, fillColor: style.fillColor || options.fillColor || '#2f8f6f', fillOpacity: style.fillOpacity ?? options.fillOpacity ?? .08 }));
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
      const color = state === 'busy' ? '#f5b942' : state === 'online' ? '#0f6f5f' : '#7b8492';
      const pos = { lat: Number(d.lat), lng: Number(d.lng) };
      if (!e) {
        const marker = new google.maps.Marker({ map: this.hiddenZone === null || this.hiddenZone === d.zone ? this.map : null, position: pos, title: d.name, icon: WG.googleMap.carIcon(state, d.heading || 0, WG.carTypeOf(d)), zIndex: d.online ? 500 : 1 });
        e = { marker, data: d, state }; this.items.set(id, e);
        marker.addListener('click', () => { this.info.setContent(this.popup(e.data)); this.info.open(this.map, marker); });
        return;
      }
      e.data = d; e.state = state; e.marker.setPosition(pos); e.marker.setIcon(WG.googleMap.carIcon(state, d.heading || 0, WG.carTypeOf(d))); e.marker.setZIndex(d.online ? 500 : 1);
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
        : WG.tr('<div class="wg-empty py-4"><div class="ico"><i class="fa-regular fa-bell"></i></div><b>لا توجد إشعارات</b>ستظهر هنا أحداث رحلاتك المهمة.</div>');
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
    // Smooth theme change: a circular reveal from the toggle (View Transitions where supported).
    const reduce = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const swap = (t, ev) => {
      if (!document.startViewTransition || reduce() || !ev) { set(t); return; }
      const x = ev.clientX || window.innerWidth - 48, y = ev.clientY || 48;
      const r = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y)) + 24;
      const vt = document.startViewTransition(() => set(t));
      if (!vt || !vt.ready) return;
      vt.ready.then(() => {
        document.documentElement.animate(
          { clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + r + 'px at ' + x + 'px ' + y + 'px)'] },
          { duration: 560, easing: 'cubic-bezier(.22,.9,.24,1)', pseudoElement: '::view-transition-new(root)' }
        );
      }).catch(() => {});
    };
    set(document.documentElement.dataset.theme || 'dark');
    btn?.addEventListener('click', (e) => swap(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark', e));
  };

  document.addEventListener('DOMContentLoaded', () => { WG.theme(); WG.notif.init(); });
})();


/* Geometry helpers: point-in-polygon against a zone ({bounds, geojson}). */
WG.geo = Object.assign(WG.geo || {}, {
  ring(ring, lat, lng) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
      const xi = ring[i][0], yi = ring[i][1], xj = ring[j][0], yj = ring[j][1];
      if ((yi > lat) !== (yj > lat) && lng < ((xj - xi) * (lat - yi)) / ((yj - yi) || 1e-12) + xi) inside = !inside;
    }
    return inside;
  },
  /** Service area check: the tight city box (the markaz polygon is for detection/drawing, not for in-city limits). */
  inService(zone, lat, lng) {
    const b = zone && zone.bounds;
    if (!b) return true;
    return lat >= b[0][0] && lat <= b[1][0] && lng >= b[0][1] && lng <= b[1][1];
  },
  inZone(zone, lat, lng) {
    const b = zone.bounds;
    if (b && (lat < b[0][0] || lat > b[1][0] || lng < b[0][1] || lng > b[1][1])) return false;
    const g = zone.geojson && zone.geojson.geometry;
    if (!g) return true;
    const polys = g.type === 'Polygon' ? [g.coordinates] : g.type === 'MultiPolygon' ? g.coordinates : null;
    if (!polys) return true;
    return polys.some((rings) => WG.geo.ring(rings[0], lat, lng) && !rings.slice(1).some((h) => WG.geo.ring(h, lat, lng)));
  },
});

/* Short alert sound (Web Audio, no audio file). Browsers only allow it after a first click or tap. */
WG.sound = (() => {
  let ctx = null, muted = localStorage.getItem('wg_mute') === '1';
  const unlock = () => { try { ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); if (ctx.state === 'suspended') ctx.resume(); } catch (e) { ctx = null; } };
  ['click', 'touchstart', 'keydown'].forEach((ev) => document.addEventListener(ev, unlock, { once: false, passive: true }));
  const tone = (freq, at, dur) => {
    const o = ctx.createOscillator(), g = ctx.createGain();
    o.type = 'sine'; o.frequency.value = freq; o.connect(g); g.connect(ctx.destination);
    g.gain.setValueAtTime(0.0001, ctx.currentTime + at);
    g.gain.exponentialRampToValueAtTime(0.35, ctx.currentTime + at + 0.02);
    g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + at + dur);
    o.start(ctx.currentTime + at); o.stop(ctx.currentTime + at + dur + 0.05);
  };
  return {
    isMuted: () => muted,
    setMuted(v) { muted = !!v; localStorage.setItem('wg_mute', muted ? '1' : '0'); },
    newRequest() {
      if (muted || !ctx || ctx.state !== 'running') return;
      [[880, 0, 0.18], [1174, 0.22, 0.18], [1568, 0.44, 0.3]].forEach(([f, a, d]) => tone(f, a, d));
      if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
    },
  };
})();

/* ------------------------------------------------------------------ *
 |  Motion layer: reveal on scroll, counting KPIs, a celebration when a
 |  trip completes. Pure enhancement: if anything fails, the page works
 |  and nothing stays hidden.
 * ------------------------------------------------------------------ */
(function () {
  const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;

  const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());

  ready(() => {
    // Retired: one reveal system is enough, and it lives on the landing page only.
    const targets = document.querySelectorAll('.wg-land [data-reveal-off]');
    if (targets.length && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          const el = entry.target;
          const idx = Number(el.dataset.revealIndex || 0);
          el.style.setProperty('--d', Math.min(idx, 6) * 70 + 'ms');
          el.classList.add('wg-reveal', 'in');
          io.unobserve(el);
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.06 });
      let i = 0;
      targets.forEach((el) => { el.dataset.revealIndex = String(i++ % 6); io.observe(el); });

      // Safety net: whatever the observer never sees is revealed anyway after 1.2s, so a
      // card can never stay scaled down or shifted (which also shrinks its tap targets).
      setTimeout(() => {
        targets.forEach((el) => { if (! el.classList.contains('in')) el.classList.add('wg-reveal', 'in'); });
      }, 1200);
    }

    const counters = document.querySelectorAll('.wg-kpi .value, [data-count]');
    const animateCount = (el) => {
      const raw = (el.dataset.count || el.textContent || '').trim();
      const num = parseFloat(raw.replace(/[^\d.-]/g, ''));
      if (!isFinite(num) || num === 0 || Math.abs(num) > 1000000) return;
      const decimals = (raw.split('.')[1] || '').replace(/[^\d]/g, '').length;
      const suffix = raw.replace(/^[\d.,-]+/, '');
      const start = performance.now();
      const step = (now) => {
        const p = Math.min(1, (now - start) / 720);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = (num * eased).toFixed(decimals) + suffix;
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    };
    if (counters.length && 'IntersectionObserver' in window) {
      const co = new IntersectionObserver((entries) => {
        entries.forEach((e) => { if (e.isIntersecting) { animateCount(e.target); co.unobserve(e.target); } });
      }, { threshold: 0.4 });
      counters.forEach((c) => co.observe(c));
    }
  });

  window.WG.celebrate = function (opts) {
    if (reduce || document.querySelector('.wg-celebrate')) return;
    const en = document.documentElement.lang === 'en';
    const o = opts || {};
    const wrap = document.createElement('div');
    wrap.className = 'wg-celebrate';
    wrap.innerHTML = '<div class="card-lite"><div class="tick"><i class="fa-solid fa-check"></i></div>'
      + '<h3>' + (o.title || (en ? 'Trip complete' : 'وصلت بالسلامة')) + '</h3>'
      + '<p>' + (o.text || (en ? 'Thanks for riding with WAYGO.' : 'شكراً لاستخدامك WAYGO. لا تنسَ تقييم الكابتن.')) + '</p>'
      + '<button type="button" class="wg-btn-primary">' + (en ? 'Done' : 'تم') + '</button></div>';
    document.body.appendChild(wrap);
    const colors = ['#e7bd72', '#1f6f5c', '#3ecfb2', '#f6f6f8', '#f5b942'];
    for (let i = 0; i < 34; i++) {
      const bit = document.createElement('span');
      bit.className = 'wg-confetti';
      bit.style.left = Math.random() * 100 + 'vw';
      bit.style.background = colors[i % colors.length];
      bit.style.setProperty('--dx', (Math.random() * 120 - 60) + 'px');
      bit.style.setProperty('--rot', (Math.random() * 720 - 360) + 'deg');
      bit.style.setProperty('--dur', (1.8 + Math.random() * 1.4) + 's');
      bit.style.animationDelay = (Math.random() * 0.35) + 's';
      document.body.appendChild(bit);
      setTimeout(() => bit.remove(), 3600);
    }
    const close = () => wrap.remove();
    wrap.querySelector('button').addEventListener('click', close);
    setTimeout(close, 9000);
  };

  /* ------------------------------------------------------------ place search */
  /** Search named places (shops, hospitals, hotels...) around the rider. */
  WG.places.search = async (q, bias) => {
    const url = (WG.routes.placesSearch || '/places/search') + '?q=' + encodeURIComponent(q)
      + (bias && bias.lat ? '&lat=' + bias.lat + '&lng=' + bias.lng : '');
    try {
      const r = await fetch(url, { headers: { Accept: 'application/json' } });
      const d = await r.json();
      return d.results || [];
    } catch (e) { return []; }
  };

  /** Nearest named place for a tapped point. */
  WG.places.reverse = async (lat, lng) => {
    const url = (WG.routes.placesReverse || '/places/reverse') + '?lat=' + lat + '&lng=' + lng;
    try {
      const r = await fetch(url, { headers: { Accept: 'application/json' } });
      return await r.json();
    } catch (e) { return { name: null }; }
  };

  /**
   * Autocomplete by place name on an input.
   * opts: { bias: () => ({lat,lng}), onPick(place), min: 2 }
   */
  WG.placePicker = (input, opts = {}) => {
    if (!input) return null;
    const box = document.createElement('div');
    box.className = 'wg-ac';
    box.setAttribute('role', 'listbox');
    input.insertAdjacentElement('afterend', box);
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('spellcheck', 'false');

    let items = [], idx = -1, timer = null, ctrl = null, seq = 0;

    const close = () => { box.innerHTML = ''; box.classList.remove('open'); items = []; idx = -1; };
    const render = () => {
      if (!items.length) { close(); return; }
      box.innerHTML = items.map((p, i) => '<button type="button" class="wg-ac-item' + (i === idx ? ' active' : '') + '" data-i="' + i + '" role="option">'
        + '<i class="fa-solid fa-location-dot"></i><span><b>' + WG.esc(p.name) + '</b>'
        + (p.subtitle ? '<small>' + WG.esc(p.subtitle) + '</small>' : '') + '</span></button>').join('');
      box.classList.add('open');
    };
    const pick = (p) => {
      if (!p) return;
      input.value = p.name;
      close();
      if (opts.onPick) opts.onPick(p);
    };

    const run = async () => {
      const q = input.value.trim();
      if (q.length < (opts.min || 2)) { close(); return; }
      const mine = ++seq;
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      const bias = opts.bias ? opts.bias() : null;
      const url = (WG.routes.placesSearch || '/places/search') + '?q=' + encodeURIComponent(q)
        + (bias && bias.lat ? '&lat=' + bias.lat + '&lng=' + bias.lng : '');
      try {
        const r = await fetch(url, { headers: { Accept: 'application/json' }, signal: ctrl.signal });
        const d = await r.json();
        if (mine !== seq) return;
        items = (d.results || []).slice(0, 7); idx = -1; render();
      } catch (e) { /* aborted */ }
    };

    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 380); });
    input.addEventListener('focus', () => { if (items.length) render(); });
    input.addEventListener('keydown', (e) => {
      if (!items.length) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); idx = (idx + 1) % items.length; render(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); idx = (idx - 1 + items.length) % items.length; render(); }
      else if (e.key === 'Enter' && idx >= 0) { e.preventDefault(); pick(items[idx]); }
      else if (e.key === 'Escape') close();
    });
    box.addEventListener('mousedown', (e) => {
      const b = e.target.closest('[data-i]');
      if (b) { e.preventDefault(); pick(items[+b.dataset.i]); }
    });
    input.addEventListener('blur', () => setTimeout(close, 180));

    return { close, pick, search: run };
  };

  /* ------------------------------------------------------- premium pointer fx */
  (() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fine = window.matchMedia('(pointer: fine)').matches;
    if (reduce || !fine) return;

    // soft light that follows the cursor (one element, one rAF, no layout reads)
    const glow = document.createElement('div');
    glow.className = 'wg-cursor-glow';
    glow.setAttribute('aria-hidden', 'true');
    document.body.appendChild(glow);
    let gx = window.innerWidth / 2, gy = window.innerHeight / 2, cx = gx, cy = gy, raf = 0, shown = false;
    const loop = () => {
      cx += (gx - cx) * 0.12; cy += (gy - cy) * 0.12;
      glow.style.transform = 'translate3d(' + cx.toFixed(1) + 'px,' + cy.toFixed(1) + 'px,0)';
      raf = (Math.abs(gx - cx) > 0.5 || Math.abs(gy - cy) > 0.5) ? requestAnimationFrame(loop) : 0;
    };
    window.addEventListener('pointermove', (e) => {
      gx = e.clientX; gy = e.clientY;
      if (!shown) { shown = true; glow.classList.add('on'); }
      if (!raf) raf = requestAnimationFrame(loop);
    }, { passive: true });
    document.addEventListener('mouseleave', () => { shown = false; glow.classList.remove('on'); });

    // magnetic buttons: a few pixels of pull towards the pointer, never more
    const magnet = (el) => {
      el.addEventListener('pointermove', (e) => {
        const r = el.getBoundingClientRect();
        const dx = (e.clientX - (r.left + r.width / 2)) / r.width;
        const dy = (e.clientY - (r.top + r.height / 2)) / r.height;
        el.style.transform = 'translate3d(' + (dx * 5).toFixed(1) + 'px,' + (dy * 4).toFixed(1) + 'px,0)';
      });
      el.addEventListener('pointerleave', () => { el.style.transform = ''; });
    };
    document.addEventListener('pointerover', (e) => {
      const el = e.target.closest('.wg-btn-primary, .wg-cta, .wg-magnetic');
      if (el && !el.dataset.magnetic) { el.dataset.magnetic = '1'; magnet(el); }
    });

    // gentle parallax on the landing hero glow
    const hero = document.querySelector('.wg-hero, .wg-auth-art');
    if (hero) {
      let pRaf = 0, px = 0, py = 0;
      window.addEventListener('pointermove', (e) => {
        px = (e.clientX / window.innerWidth - 0.5) * 12;
        py = (e.clientY / window.innerHeight - 0.5) * 8;
        if (!pRaf) pRaf = requestAnimationFrame(() => { hero.style.setProperty('--px', px.toFixed(1) + 'px'); hero.style.setProperty('--py', py.toFixed(1) + 'px'); pRaf = 0; });
      }, { passive: true });
    }
  })();

})();

/* UI moments: small, purposeful interactions (ripple on press, gentle reveal on scroll).
   Self-hosted, no library, reduced-motion aware. */
WG.moments = (() => {
  const reduce = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const init = () => {
    if (reduce()) return;
    document.addEventListener('pointerdown', (e) => {
      const el = e.target.closest('.btn, .wg-btn, .wg-type, .wg-pay, [data-ripple]');
      if (!el || el.disabled) return;
      const r = el.getBoundingClientRect();
      const d = Math.max(r.width, r.height) * 1.6;
      const s = document.createElement('span');
      s.className = 'wg-ripple';
      s.style.width = s.style.height = d + 'px';
      s.style.left = (e.clientX - r.left - d / 2) + 'px';
      s.style.top = (e.clientY - r.top - d / 2) + 'px';
      if (getComputedStyle(el).position === 'static') el.style.position = 'relative';
      el.appendChild(s);
      setTimeout(() => s.remove(), 620);
    }, { passive: true });

    const io = new IntersectionObserver((rows) => {
      rows.forEach((row) => { if (row.isIntersecting) { row.target.classList.add('wg-in'); io.unobserve(row.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    // Landing page only, like the main reveal: no other page animates in.
    document.querySelectorAll('.wg-land .card, .wg-land .wg-type, .wg-land .wg-stat').forEach((el, i) => {
      if (el.getBoundingClientRect().top < window.innerHeight * 0.9) return;
      el.classList.add('wg-reveal');
      el.style.transitionDelay = Math.min(i * 40, 240) + 'ms';
      io.observe(el);
    });

    // Safety net: a reveal that never fires must not leave content invisible. WebKit
    // inside the scaled phone mockup never fired this observer for the type chips.
    setTimeout(() => document.querySelectorAll('.wg-land .wg-reveal:not(.wg-in)').forEach((el) => el.classList.add('wg-in')), 1200);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  return { refresh: init };
})();

/* Zone outline on a Google map (Leaflet keeps its own path). */
WG.googleMap.outline = (map, zone, opts = {}) => {
  const color = opts.color || '#2f8f6f';
  const style = { strokeColor: color, strokeWeight: 1.5, strokeOpacity: .9, fillOpacity: 0, clickable: false };
  const layers = [];
  const g = zone.geojson && zone.geojson.geometry;
  if (g) {
    const polys = g.type === 'Polygon' ? [g.coordinates] : g.type === 'MultiPolygon' ? g.coordinates : [];
    polys.forEach((rings) => rings.forEach((ring) => layers.push(new google.maps.Polygon(Object.assign({ map, paths: ring.map(([lng, lat]) => ({ lat, lng })) }, style)))));
  } else if (zone.bounds) {
    const b = zone.bounds; // [[south, west], [north, east]]
    layers.push(new google.maps.Rectangle(Object.assign({ map, bounds: { south: b[0][0], west: b[0][1], north: b[1][0], east: b[1][1] } }, style)));
  }
  return layers;
};

/* ---------------------------------------------------------------- strong motion */
(() => {
  const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.dataset.motion === 'reduced';
  document.addEventListener('DOMContentLoaded', () => {
    // palm dividers between landing sections
    document.querySelectorAll('.wg-land-section').forEach((sec, i) => {
      if (i === 0) return;
      const d = document.createElement('div'); d.className = 'wg-palm-divider'; d.setAttribute('aria-hidden', 'true');
      d.innerHTML = '<svg><use href="#wg-palm"/></svg><svg class="d"><use href="#wg-date"/></svg><svg><use href="#wg-palm"/></svg>';
      sec.parentNode.insertBefore(d, sec);
    });
    document.querySelectorAll('.wg-land, .wg-auth, body > main').forEach((el) => el.classList.add('wg-pattern'));

    // scroll reveal
    // Landing page only: these selectors are scoped to .wg-land, so a booking page or the
    // intercity board never animates in. Motion is a light fade and a short rise.
    const landRoot = document.querySelector('.wg-land');
    const targets = landRoot ? landRoot.querySelectorAll('.wg-card, .wg-feature, .wg-step-card, .wg-kpi, .wg-land-section h2, .wg-land-section p.sub, .wg-land-cta, .wg-land-trust > *') : [];
    if (!reduced() && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: 0.08, rootMargin: '0px 0px -6% 0px' });
      const groups = new Map();
      targets.forEach((el) => {
        const g = el.parentElement; const n = groups.get(g) || 0; groups.set(g, n + 1);
        el.classList.add('wg-rv'); el.style.setProperty('--rv-d', Math.min(n, 6) * 90 + 'ms');
        const r = el.getBoundingClientRect();
        if (r.top < innerHeight && r.bottom > 0) requestAnimationFrame(() => el.classList.add('in')); else io.observe(el);
      });
      // never leave anything hidden if the observer is slow
      setTimeout(() => document.querySelectorAll('.wg-rv:not(.in)').forEach((el) => { const r = el.getBoundingClientRect(); if (r.top < innerHeight * 1.2) el.classList.add('in'); }), 1800);
    }

    // animated counters
    const num = (el) => {
      const txt = el.textContent.trim(); const m = txt.match(/^(\d[\d,.]*)(.*)$/); if (!m) return;
      const target = parseFloat(m[1].replace(/,/g, '')); if (!isFinite(target) || reduced()) return;
      const dec = (m[1].split('.')[1] || '').length, suffix = m[2], t0 = performance.now(), dur = 1400;
      const step = (t) => { const k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3); el.textContent = (target * e).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suffix; if (k < 1) requestAnimationFrame(step); else el.textContent = txt; };
      requestAnimationFrame(step);
    };
    const cio = 'IntersectionObserver' in window ? new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { num(e.target); cio.unobserve(e.target); } }), { threshold: 0.4 }) : null;
    document.querySelectorAll('[data-count], .wg-land-trust b, .wg-kpi .h3, .wg-kpi .wg-kpi-v, .wg-kpi b').forEach((el) => { if (/^\d/.test(el.textContent.trim()) && cio) cio.observe(el); });

    // hero pointer parallax
    const art = document.querySelector('.wg-land-art');
    if (art && !reduced() && matchMedia('(pointer: fine)').matches) {
      const phone = art.querySelector('.wg-phone'), glow = art.querySelector('.wg-glow');
      art.addEventListener('pointermove', (e) => { const r = art.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5; if (phone) phone.style.translate = (x * 26) + 'px ' + (y * 18) + 'px'; if (glow) glow.style.translate = (x * -50) + 'px ' + (y * -34) + 'px'; });
      art.addEventListener('pointerleave', () => { if (phone) phone.style.translate = ''; if (glow) glow.style.translate = ''; });
    }

    // page transition on internal navigation
    if (!reduced()) {
      const ld = document.createElement('div'); ld.className = 'wg-leave-loader'; ld.setAttribute('aria-hidden', 'true'); ld.innerHTML = '<svg><use href="#wg-palm"/></svg>'; document.body.appendChild(ld);
      document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]'); if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('download')) return;
        const u = new URL(a.href, location.href); if (u.origin !== location.origin || u.pathname === location.pathname && u.search === location.search || a.getAttribute('href').startsWith('#') || /logout|lang\//.test(u.pathname) || a.dataset.bsToggle) return;
        e.preventDefault(); document.body.classList.add('wg-leaving'); setTimeout(() => { location.href = a.href; }, 200);
      });
      window.addEventListener('pageshow', () => document.body.classList.remove('wg-leaving'));
    }
  });
})();


/* New Valley service area: every oasis polygon drawn on every map, one shared containment check, gentle bounds. */
WG.zones = (() => {
  let data = null, loading = null;
  const EXTRA = [
    { ar: 'بلاط', en: 'Balat', lat: 25.5544, lng: 29.2653 },
    { ar: 'باريس', en: 'Baris', lat: 24.6890, lng: 30.6040 },
    { ar: 'موط', en: 'Mut', lat: 25.4919, lng: 28.9867 },
    { ar: 'قصر الفرافرة', en: 'Qasr Farafra', lat: 27.0580, lng: 27.9700 },
  ];
  const label = (z) => (window.WG_LOCALE === 'en' ? z.name_en : z.name_ar);
  const load = () => loading || (loading = fetch(window.WG_ZONES_URL || '/geo/zones.json').then((r) => r.json()).then((j) => { data = j.features || []; return data; }).catch(() => (data = [])));
  const asZone = (f) => ({ bounds: f.properties.service_bounds, geojson: f });
  const contains = (lat, lng) => {
    if (!data || !data.length) return true;
    return data.some((f) => WG.geo.inZone(asZone(f), lat, lng) || WG.geo.inService(asZone(f), lat, lng));
  };
  const nameAt = (lat, lng) => { const f = (data || []).find((x) => WG.geo.inZone(asZone(x), lat, lng)); return f ? label(f.properties) : null; };
  const union = () => {
    let a = 90, b = 180, c = -90, d = -180;
    (data || []).forEach((f) => { const sb = f.properties.service_bounds; a = Math.min(a, sb[0][0]); b = Math.min(b, sb[0][1]); c = Math.max(c, sb[1][0]); d = Math.max(d, sb[1][1]); });
    return a > c ? null : [[a, b], [c, d]];
  };
  const message = () => 'خدمة WAYGO داخل الوادي الجديد بس: الخارجة، الداخلة، الفرافرة، باريس، بلاط وموط. اختار نقطة جوه حدود الخريطة.';
  const style = { color: '#e3cf98', weight: 1.6, opacity: .9, dashArray: '6 6', fillColor: '#3dbd98', fillOpacity: .06 };

  async function drawLeaflet(map) {
    await load();
    const layer = L.layerGroup().addTo(map);
    data.forEach((f) => {
      L.geoJSON(f, { style: () => style, interactive: false }).addTo(layer);
      const c = f.properties.center;
      L.marker(c, { interactive: false, icon: L.divIcon({ className: 'wg-zone-label', html: '<span>' + WG.esc(label(f.properties)) + '</span>', iconSize: [0, 0] }) }).addTo(layer);
    });
    fetch(window.WG_ROADS_URL || '/geo/roads.json').then((r) => r.json()).then((j) => { const roads = L.geoJSON(j, { style: () => ({ color: '#f3dd9c', weight: 3, opacity: .95, dashArray: '10 6' }), interactive: false }); const sync = () => { const on = map.getZoom() <= 10; if (on && !layer.hasLayer(roads)) layer.addLayer(roads); if (!on && layer.hasLayer(roads)) layer.removeLayer(roads); }; map.on('zoomend', sync); sync(); }).catch(() => {});
    const subs = [];
    EXTRA.forEach((e) => subs.push(L.marker([e.lat, e.lng], { interactive: false, icon: L.divIcon({ className: 'wg-zone-label sub', html: '<span>' + WG.esc(window.WG_LOCALE === 'en' ? e.en : e.ar) + '</span>', iconSize: [0, 0] }) })));
    const showSubs = () => { const on = map.getZoom() >= 10; subs.forEach((m) => { if (on && !layer.hasLayer(m)) layer.addLayer(m); if (!on && layer.hasLayer(m)) layer.removeLayer(m); }); };
    const lowZ = () => map.getContainer().classList.toggle('wg-lowzoom', map.getZoom() < 9);
    map.on('zoomend', () => { showSubs(); lowZ(); }); showSubs(); lowZ();
    const u = union();
    if (u) { map.setMaxBounds(L.latLngBounds(u).pad(2.5)); map.options.maxBoundsViscosity = 0.6; map.setMinZoom(6); }
    return layer;
  }
  async function drawGoogle(map) {
    await load();
    data.forEach((f) => {
      map.data.addGeoJson(f);
      new google.maps.Marker({ map, position: { lat: f.properties.center[0], lng: f.properties.center[1] }, clickable: false, label: { text: label(f.properties), color: '#f6efd8', fontWeight: '700', fontSize: '13px' }, icon: { path: 'M0,0', scale: 0 } });
    });
    try { map.data.loadGeoJson(window.WG_ROADS_URL || '/geo/roads.json'); } catch (e) { /* roads are decorative */ }
    map.data.setStyle({ strokeColor: '#e3cf98', strokeWeight: 1.6, strokeOpacity: .9, fillColor: '#3dbd98', fillOpacity: .06, clickable: false });
    const u = union();
    if (u) map.setOptions({ restriction: { latLngBounds: { south: u[0][0] - 0.8, west: u[0][1] - 0.8, north: u[1][0] + 0.8, east: u[1][1] + 0.8 }, strictBounds: false }, minZoom: 7 });
  }
  const chip = (a, b) => { const x = nameAt(a.lat, a.lng), y = nameAt(b.lat, b.lng); if (!x || !y) return ''; return x === y ? 'داخل ' + x + ' · تسعيرة داخل المركز' : x + ' ← ' + y + ' · تسعيرة بين المراكز'; };
  return { load, contains, nameAt, chip, message, drawLeaflet, drawGoogle, union: () => union(), all: () => data };
})();

/* Offline banner: a weak network on a phone drops without warning, and the browser's own
   error page is in English. This tells the rider in Arabic that the app cannot reach the
   server right now, and disappears as soon as the connection is back. */
(function () {
  if (window.__wgOffline) return;
  window.__wgOffline = true;
  var el = null;
  function ensure() {
    if (el) return el;
    el = document.createElement('div');
    el.className = 'wg-offline';
    el.setAttribute('role', 'status');
    el.textContent = (window.WG_I18N && window.WG_I18N['مفيش نت دلوقتي — بعض الحاجات مش هتشتغل']) || 'مفيش نت دلوقتي — بعض الحاجات مش هتشتغل';
    document.body.appendChild(el);
    return el;
  }
  function sync() {
    var bar = ensure();
    bar.classList.toggle('on', navigator.onLine === false);
  }
  window.addEventListener('online', sync);
  window.addEventListener('offline', sync);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', sync);
  } else {
    sync();
  }
})();
