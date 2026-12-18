/* WAYGO shared client library — maps, fleet markers, routes, API, toasts, notifications. */
(function () {
  'use strict';
  const WG = (window.WG = window.WG || {});
  WG.routes = window.WG_ROUTES || {};

  /* ---------------------------------------------------------------- helpers */
  /** Client-side phrase translator (dictionary injected by the layout when the site is in English). */
  WG.tr = (() => {
    // The dictionary is read on every call: the layout sets window.WG_I18N after this file loads.
    // Whole-string lookups only. Replacing single words inside a longer sentence leaves the sentence
    // half Arabic and half English, which is the mixed-language defect; a miss stays in one language.
    return (s) => {
      const key = String(s ?? '');
      const dict = window.WG_I18N || {};
      return Object.prototype.hasOwnProperty.call(dict, key) ? dict[key] : key;
    };
  })();
  /** Template lookup: WG.t('Destination: :place', { place: 'x' }) translates first, then fills :place. */
  WG.t = (s, vars) => Object.entries(vars || {}).reduce((out, [k, v]) => out.split(':' + k).join(String(v)), WG.tr(s));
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
    km: (n) => WG.fmt.digits(WG.prefs.val('units', 'km') === 'mi' ? (Number(n) * 0.621371).toFixed(1) + ' ' + WG.tr('ميل') : Number(n) + ' ' + WG.tr('كم')),
  };

  /* Every interface prints Latin digits (37.46), Arabic and English alike, so money and counts
     never disagree across screens. One place decides, and it keeps the value as it is. */
  WG.fmt = {
    digits: (v) => String(v ?? ''),
    egp: (n) => WG.fmt.digits(Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })),
    int: (n) => WG.fmt.digits(Number(n || 0).toLocaleString('en-US')),
    time: (d) => WG.fmt.digits((d instanceof Date ? d : new Date(d)).toLocaleTimeString('en-GB')),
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
    /* The same line twice, stacked, is noise: a screen that asks for the same answer when it opens
       and again when the button is pressed put two identical boxes on top of each other. One stays
       until it expires or is closed. */
    const key = title + '\n' + body;
    for (let n = box.firstElementChild; n; n = n.nextElementSibling) {
      if (n.dataset && n.dataset.k === key) return;
    }
    const el = document.createElement('div');
    el.className = 'wg-toast ' + type;
    el.dataset.k = key;
    el.innerHTML = '<div>' + WG.esc(title) + '</div>' + (body ? '<small>' + WG.esc(body) + '</small>' : '')
      + '<button type="button" class="wg-toast-x" aria-label="' + WG.esc(WG.tr('إغلاق')) + '">&times;</button>';
    box.appendChild(el);
    const timer = setTimeout(() => el.remove(), ms);
    el.querySelector('.wg-toast-x').addEventListener('click', () => { clearTimeout(timer); el.remove(); });
  };

  /** Inline confirm: no dialog, no overlay. The question appears inside the form (or under the
   *  control) that asked, with its own confirm / cancel buttons; the action fires from there.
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
      + '<div class="acts"><button type="button" data-no>' + WG.esc(opts.cancelText || WG.tr('إلغاء')) + '</button>'
      + '<button type="button" data-yes>' + WG.esc(opts.okText || WG.tr('تأكيد')) + '</button></div>';
    host.querySelectorAll('.wg-inline-confirm').forEach((n) => n.remove());
    host.appendChild(box);
    /* The question must be on screen: a sheet or a scroller can leave it below the fold,
       which reads as the button doing nothing. */
    try { box.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } catch (e) { /* ignore */ }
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
      okText: f.dataset.confirmOk || WG.tr('تأكيد'),
    }).then((ok) => {
      if (!ok) return;
      f.dataset.wgConfirmed = '1';
      if (f.requestSubmit) f.requestSubmit(); else f.submit();
    });
  }, true);
  /* The minified bundle carries its own copy of this listener; it bows out when this flag is set. */
  WG.confirmSubmitBound = true;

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

  /* The basemap that is actually drawing: the app's own Esri tiles, or Google on top of them.
     Every credit line and attribution reads this instead of assuming which one is on screen. */
  WG.map.providerOf = (map) => (map && map.__wgProvider) || 'esri';
  WG.map.providerName = (p) => (p === 'google' ? 'Google' : 'Esri');

  /* The app's own basemap is imagery, the way Google's hybrid map is: out here the street map is
     an empty beige field with nothing on it, and he could not tell where he was going. The names
     ride on top of the imagery, at full strength — a label layer at zero opacity is why the
     fallback map had no place names at all. */
  const BASE_URL = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
  const BASE_OPTS = { maxZoom: 19, maxNativeZoom: 19, attribution: 'Imagery &copy; Esri' };
  const LABELS_URL = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}';
  /* The names layer is not what caps the zoom: it stretches past its native zoom so the imagery
     can still be read at z18. A maxZoom of 14 here would pull the whole map back down to 14. */
  const LABELS_OPTS = { maxNativeZoom: 16, maxZoom: 19, pane: 'shadowPane', opacity: 0.95, interactive: false };

  /* Offline tiles: Kharga and Dakhla are pre-seeded at z10-z14 inside public/tiles and served by
     this app, so the map still draws on a LAN with no internet. Capped by bounds and zoom; the
     vector style takes over when someone switches to it and the network is there. */
  const LOCAL_URL = (window.WG_TILES_URL || '/tiles') + '/{z}/{x}/{y}.jpg';
  const LOCAL_LABELS_URL = (window.WG_TILES_LABELS_URL || '/tiles-labels') + '/{z}/{x}/{y}.png';
  /* Seeded tiles are z10-z14. minNativeZoom lets Leaflet use a z10 tile when zoomed further out and a z14 tile when zoomed in, scaled by the browser, so no zoom level is empty and no request goes out for a tile that is not on disk. */
  const LOCAL_OPTS = { minNativeZoom: 10, maxNativeZoom: 14, keepBuffer: 3, attribution: '' };
  /* Leaflet is often not loaded yet when this file is parsed, so the tile bounds resolve on first
     read instead of at load: calling L here threw "L is not defined" on every page. */
  Object.defineProperty(LOCAL_OPTS, 'bounds', { enumerable: true, get: () => L.latLngBounds([[25.29, 28.83], [25.64, 30.70]]) });

  /** Places (POI) shown by default, grouped by category. Data: OpenStreetMap via Overpass (loaded for the visible area). */
  WG.places = {
    CATS: [
      { k: 'health', label: WG.tr('صحة'), icon: 'fa-kit-medical', color: '#a8432f', tags: [['amenity', 'hospital|clinic|pharmacy|doctors|dentist']] },
      { k: 'edu', label: WG.tr('تعليم'), icon: 'fa-graduation-cap', color: '#a94a0e', tags: [['amenity', 'school|university|college|kindergarten']] },
      { k: 'food', label: WG.tr('مطاعم وكافيهات'), icon: 'fa-utensils', color: '#b9762a', tags: [['amenity', 'restaurant|cafe|fast_food']] },
      { k: 'shop', label: WG.tr('تسوق'), icon: 'fa-cart-shopping', color: '#f0873a', tags: [['shop', 'supermarket|mall|convenience|bakery|department_store'], ['amenity', 'marketplace']] },
      { k: 'fuel', label: WG.tr('بنزينة'), icon: 'fa-gas-pump', color: '#c9a227', tags: [['amenity', 'fuel']] },
      { k: 'bank', label: WG.tr('بنوك وبريد'), icon: 'fa-building-columns', color: '#4b6b7a', tags: [['amenity', 'bank|atm|post_office']] },
      { k: 'mosque', label: WG.tr('مساجد وكنائس'), icon: 'fa-place-of-worship', color: '#8a7a4a', tags: [['amenity', 'place_of_worship']] },
      { k: 'hotel', label: WG.tr('فنادق وسياحة'), icon: 'fa-hotel', color: '#9c6b2f', tags: [['tourism', 'hotel|guest_house|hostel|attraction|museum|viewpoint'], ['leisure', 'park']] },
      { k: 'gov', label: WG.tr('خدمات حكومية'), icon: 'fa-landmark', color: '#64748b', tags: [['amenity', 'police|townhall|courthouse|fire_station']] },
    ],
    /* Names come from public/geo/places.json, shipped with the app: the map draws its own places
       with the router unplugged, and no page asks a third party for anything. */
    LOCAL_URL: (window.WG_PLACES_URL || '/geo/places.json'),
    KIND_CAT: {
      hospital: 'health', clinic: 'health', pharmacy: 'health',
      school: 'edu', university: 'edu', college: 'edu', library: 'edu',
      restaurant: 'food', cafe: 'food', fast_food: 'food', bakery: 'food',
      supermarket: 'shop', convenience: 'shop', mall: 'shop', marketplace: 'shop',
      fuel: 'fuel', bank: 'bank', atm: 'bank', post_office: 'bank',
      place_of_worship: 'mosque',
      hotel: 'hotel', guest_house: 'hotel', motel: 'hotel', camp_site: 'hotel',
      attraction: 'hotel', museum: 'hotel', viewpoint: 'hotel', park: 'hotel', garden: 'hotel',
      police: 'gov', townhall: 'gov', fire_station: 'gov', community_centre: 'gov',
    },
    MIN_ZOOM: 12,
    classify(tags) {
      // Local dataset rows carry their category already; OSM-shaped tags still work as a fallback.
      if (tags.__cat) return this.CATS.find((c) => c.k === tags.__cat) || null;
      for (const c of this.CATS) for (const [k, re] of c.tags) if (tags[k] && new RegExp('^(' + re + ')$').test(tags[k])) return c;
      return null;
    },
    /** Places inside the visible box, read from the file on disk. Never a network call. */
    async fetchArea(b) {
      if (!this._local) {
        try {
          const r = await fetch(this.LOCAL_URL, { headers: { Accept: 'application/json' } });
          const j = await r.json();
          this._local = (j.features || []).map((f, i) => {
            const pr = f.properties || {};
            const c = f.geometry && f.geometry.coordinates;
            if (!c) return null;
            // Areas and cities are drawn by the localities layer, and stations have their own
            // markers on the intercity pages, so neither is drawn twice here.
            const cat = (pr.group === 'area' || pr.kind === 'station') ? null : (this.KIND_CAT[pr.kind] || null);
            return cat ? { type: 'local', id: i, lat: c[1], lon: c[0], tags: { name: pr.name, __cat: cat } } : null;
          }).filter(Boolean);
        } catch (e) { this._local = []; }
      }
      return this._local.filter((e) => b.contains([e.lat, e.lon]));
    },
    /** Adds the category panel (all ON by default) and keeps the markers in sync with the visible area. */
    attach(map) {
      const P = this;
      map.createPane('wgPoi').style.zIndex = 450;
      const groups = {}, on = {}, seen = new Set(), fetched = [], townMarkers = [];
      P.CATS.forEach((c) => { groups[c.k] = L.layerGroup(); on[c.k] = true; });
      groups.towns = L.layerGroup().addTo(map); on.towns = true;

      /* In a city centre the shops, pharmacies and fuel stations sit a few dozen metres apart, so at the
         zoom the rider starts on they stack on top of each other and bury the town and zone labels.
         Category markers wait until the map is close enough that each one is a tappable target. */
      const POI_MIN_ZOOM = 14;
      const syncPoiZoom = () => {
        const show = map.getZoom() >= POI_MIN_ZOOM;
        P.CATS.forEach((c) => {
          const g = groups[c.k];
          if (show && on[c.k]) { if (!map.hasLayer(g)) g.addTo(map); }
          else if (map.hasLayer(g)) map.removeLayer(g);
        });
      };
      map.on('zoomend', syncPoiZoom);

      const ctl = L.control({ position: 'topleft' });
      let statusEl;
      ctl.onAdd = () => {
        const d = L.DomUtil.create('div', 'wg-poi-panel closed');
        d.innerHTML = '<button type="button" class="head" aria-expanded="false"><i class="fa-solid fa-layer-group"></i> ' + WG.tr('الأماكن') + ' <i class="fa-solid fa-chevron-up chev"></i></button>'
          + '<div class="body">' + [{ k: 'towns', label: WG.tr('مدن وقرى'), icon: 'fa-city', color: '#f59e0b' }].concat(P.CATS).map((c) =>
            '<label class="cat" style="--c:' + c.color + '"><input type="checkbox" data-k="' + c.k + '" checked><span class="ic"><i class="fa-solid ' + c.icon + '"></i></span><span>' + c.label + '</span></label>').join('')
          + '<div class="st" data-st></div></div>';
        statusEl = d.querySelector('[data-st]');
        L.DomEvent.disableClickPropagation(d); L.DomEvent.disableScrollPropagation(d);
        d.querySelector('.head').addEventListener('click', (e) => { const open = d.classList.toggle('closed'); e.currentTarget.setAttribute('aria-expanded', String(!open)); });
        d.querySelectorAll('input[data-k]').forEach((cb) => cb.addEventListener('change', () => {
          on[cb.dataset.k] = cb.checked;
          if (cb.checked) { if (map.getZoom() >= POI_MIN_ZOOM) groups[cb.dataset.k].addTo(map); }
          else map.removeLayer(groups[cb.dataset.k]);
        }));
        return d;
      };
      // No category toggle: every category is always shown.
      const status = (t) => { if (statusEl) statusEl.textContent = WG.tr(t || ''); };

      // cities / villages (static file shipped with the app). Their names are remembered so the
      // POI layer never repeats a town name that is already on the map.
      const townNames = new Set();
      if (window.WG_GEO_URL) {
        fetch(window.WG_GEO_URL).then((r) => r.json()).then((geo) => {
          (geo.features || []).forEach((f) => {
            if (!f.geometry || f.geometry.type !== 'Point') return;
            const [lng, lat] = f.geometry.coordinates;
            [f.properties.name_ar, f.properties.name_en].forEach((n) => { if (n) townNames.add(n); });
            const tm = L.marker([lat, lng], { pane: 'wgPoi', keyboard: false, icon: L.divIcon({ className: 'wg-town-icon', html: '<span>' + WG.esc((WG_LOCALE_EN() ? (f.properties.name_en || f.properties.name_ar) : (f.properties.name_ar || f.properties.name_en)) || '') + '</span>', iconSize: [0, 0] }) }).addTo(groups.towns);
            townMarkers.push(tm);
          });
          if (townMarkers.length) WG.map.edgeLabels(map, townMarkers);
        }).catch(() => {});
      }

      const addElements = (els) => {
        els.forEach((el) => {
          const id = el.type + el.id; if (seen.has(id)) return;
          const tags = el.tags || {}, c = P.classify(tags); if (!c) return;
          const lat = el.lat ?? el.center?.lat, lng = el.lon ?? el.center?.lon; if (lat == null) return;
          seen.add(id);
          if (townNames.has(tags['name:ar']) || townNames.has(tags.name) || townNames.has(tags['name:en'])) return;
          const name = (WG_LOCALE_EN() ? (tags['name:en'] || tags.name || tags['name:ar']) : (tags['name:ar'] || tags.name || tags['name:en'])) || WG.tr(c.label);
          L.marker([lat, lng], { pane: 'wgPoi', keyboard: false, icon: L.divIcon({ className: 'wg-poi-icon', html: '<div class="wg-poi"></div>', iconSize: [9, 9], iconAnchor: [4.5, 4.5] }) })
            .bindTooltip(WG.esc(name), { direction: 'top', offset: [0, -10] })
            .bindPopup('<strong>' + WG.esc(name) + '</strong><br><span class="wg-muted">' + WG.tr(c.label) + '</span>')
            .addTo(groups[c.k]);
        });
      };

      let busy = false, timer = 0;
      const load = async () => {
        if (busy) return;
        if (map.getZoom() < P.MIN_ZOOM) { status(WG.tr('قرّب الخريطة لعرض الأماكن')); return; }
        const view = map.getBounds();
        if (fetched.some((f) => f.contains(view))) { status(seen.size + ' ' + WG.tr('مكان')); return; }
        const area = view.pad(0.3);
        busy = true; status(WG.tr('جارٍ تحميل الأماكن…'));
        const els = await P.fetchArea(area);
        busy = false;
        if (els) { fetched.push(area); addElements(els); status(seen.size ? seen.size + ' ' + WG.tr('مكان') : WG.tr('لا توجد أماكن مسجلة هنا')); }
        else status(WG.tr('تعذر تحميل الأماكن الآن'));
      };
      map.on('moveend', () => { clearTimeout(timer); timer = setTimeout(load, 500); });
      setTimeout(load, 400);
    },
  };

  /** Shared map factory: same tiles + same places panel everywhere. */
  WG.map.create = (id, opts = {}) => {
    const map = L.map(id, Object.assign({ minZoom: 5, maxZoom: 18, zoomSnap: 1, zoomDelta: 1, wheelPxPerZoomLevel: 90, zoomControl: true }, opts.leaflet || {}));
    /* Publish the live map once, here, so the page shell's zoom ceiling reaches every screen. */
    try { window.WG_MAP_INSTANCE = map; } catch (e) {}
    /* Credit line in our own words: the imagery on disk is Esri's, the names are OpenStreetMap's.
       Leaflet's default badge (flag + "Leaflet") is off; this replaces it and stays visible. */
    if (map.attributionControl) map.attributionControl.setPrefix('');
    const ESRI_CREDIT = '<span class="wg-credit">' + WG.tr('صور: Esri, Maxar · الأسماء:') + ' <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a></span>';
    /* Which basemap is drawing is a fact about this map, not a guess each screen makes: the credit
       line, the attribution and any other label read it from here. Google's own attribution and
       logo are added by Google's layer, so ours is taken away while Google draws instead of being
       left beside it. */
    const setProvider = (p) => {
      if (map.__wgProvider === p) { return; }
      map.__wgProvider = p;
      try {
        if (map.attributionControl) {
          if (p === 'google') { map.attributionControl.removeAttribution(ESRI_CREDIT); }
          else { map.attributionControl.addAttribution(ESRI_CREDIT); }
        }
      } catch (e) { /* the map still draws without the line */ }
      /* The wrap is the box that holds the map and the box that covers it while it loads, so it
         has to know who is drawing: Google brings its own logo and attribution, and the app's
         Esri credit line under Google's tiles would be a lie. It is also what tells the loading
         cover that a provider is drawing, so the "the map is not loading" message never appears
         over a map that is loading fine. */
      try {
        const wrap = map.getContainer().closest('.wg-map-wrap');
        if (wrap) { wrap.classList.toggle('is-google', p === 'google'); }
      } catch (e) { /* the map still draws */ }
      try { map.fire('providerchange', { provider: p }); } catch (e) {}
      try { map.getContainer().dispatchEvent(new CustomEvent('wg-map-provider', { bubbles: true, detail: { map: map, provider: p } })); } catch (e) {}
    };
    /* A map that is drawing must never sit under the loading cover. Google paints its own tiles,
       so there is nothing in Leaflet's tile pane to fire a tile event and the cover has to be
       told directly. */
    const dismissLoader = () => {
      try {
        const wrap = map.getContainer().closest('.wg-map-wrap');
        const el = wrap && wrap.querySelector('.wg-map-loading');
        if (el) { el.classList.add('is-done'); }
      } catch (e) { /* the cover is the page's to dismiss */ }
    };
    setProvider('esri');
    const base = L.tileLayer(BASE_URL, BASE_OPTS);
    const labels = L.tileLayer(LABELS_URL, LABELS_OPTS);
    const local = L.tileLayer(LOCAL_URL, LOCAL_OPTS);
    const localLabels = L.tileLayer(LOCAL_LABELS_URL, Object.assign({}, LOCAL_OPTS, { pane: 'shadowPane', opacity: 0.85, interactive: false }));
    /* A tile actually arriving is the honest signal that this map is drawing, and in this build of
       Leaflet that event is carried by the layer, not by the map, so the cover listens on each of
       our own layers. Google has no Leaflet tile event at all: its path dismisses the cover itself
       the moment it is the provider. */
    [base, labels, local, localLabels].forEach((l) => { try { l.on('tileload', dismissLoader); } catch (e) { /* the cover is the page's to dismiss */ } });
    /* Imagery is the only base layer: the seeded tiles on disk up to their native zoom, and Esri's
       imagery past it. There is no street basemap in any mode. */
    let esriDown = false;
    let lastKey = null;
    const applyMode = (force) => {
      const z0 = map.getZoom();
      /* Before the first setView the map has no zoom yet; adding a tile layer then throws and
         would abort the rest of the factory, so leave it to the call that runs after setView. */
      if (z0 === undefined) { return; }
      const online = !esriDown && navigator.onLine !== false;
      const key = (online ? 'net' : 'local') + (z0 >= 9.5 ? ':hi' : ':lo');
      /* Every pinch used to pull four tile layers off the map and put one back, on every zoom
         change, even though the answer only changes when the provider or the 9.5 threshold does. */
      if (force !== true && key === lastKey) {
        if (!online && z0 >= 9.5) { try { local.setOpacity(Math.min(1, Math.max(0.6, (z0 - 9.5) / 1.2))); } catch (e) {} }
        return;
      }
      lastKey = key;
      map.removeLayer(local); map.removeLayer(localLabels); map.removeLayer(base); map.removeLayer(labels);
      /* While Google is drawing it is the basemap: the Esri tiles stay off the map, so crossing a
         zoom band never paints them back over Google. */
      if (map.__wgProvider === 'google') { map.getContainer().classList.remove('wg-vector', 'wg-sat'); return; }
      const z = z0;
      /* The tiles on disk stop at z14. Online, past that the Esri imagery takes over, which is
         sharp to z18; offline the seeded tiles stay and the zoom is capped at their limit. */
      /* Same base layer as the rider map at every zoom: online imagery from the minimum zoom up.
         The seeded tiles on disk are the offline / Esri-unreachable answer, not the default. */
      if (!esriDown && navigator.onLine !== false) {
        base.addTo(map);
        /* The place and road names ride on top of the imagery in the same shadow pane; without
           this the online map drew imagery with no street names at any zoom. */
        labels.addTo(map);
        map.getContainer().classList.remove('wg-vector', 'wg-sat');
        return;
      }
      if (z >= 5) {
        /* The tiles on disk are the whole map when there is no network: they stay readable at every
           zoom they cover instead of fading into the land fill. */
        local.setOpacity(Math.min(1, Math.max(0.6, (z - 9.5) / 1.2)));
        local.addTo(map); localLabels.addTo(map);
      }
      map.getContainer().classList.remove('wg-vector', 'wg-sat');
    };
    /* Guaranteed base: a flat desert land fill under every tile layer, drawn by the browser with no
       network and no tile files. Whatever provider fails (key, quota, blocked host, no internet, zoom
       outside the pre-seeded tiles), the rider sees land, the governorate outlines and the roads
       instead of an empty void. */
    try {
      if (!map.getPane('wgLand')) { map.createPane('wgLand'); map.getPane('wgLand').style.zIndex = 150; map.getPane('wgLand').style.pointerEvents = 'none'; }
      L.rectangle([[18, 22], [32, 38]], { pane: 'wgLand', interactive: false, stroke: false, fillColor: 'var(--wg-land, #3b3a2c)', fillOpacity: 1, className: 'wg-land-fill' }).addTo(map);
    } catch (e) { /* the container background still shows */ }
    applyMode();
    // Google first: when the Maps key works, Google's own hybrid map replaces the Esri tiles (all markers and routes stay as they are).
    /* Google is the basemap on every screen that draws a map, online. A page that truly needs the
       offline tiles can still opt out with google: false; if Google's tiles do not arrive, the
       Esri layers stay exactly as they were. */
    if (opts.google !== false && navigator.onLine !== false) {
      const minZoomBefore = map.getMinZoom();
      WG.googleMap.ready().then((ok) => {
        if (!ok || map.__wgNoGoogle || !(L.gridLayer && L.gridLayer.googleMutant)) return;
        /* Google is a layer on top of the app's own map, never a second map: refusing costs one
           layer removal, in place, with nothing to reload and nothing to wait for. */
        let layer = null, satBtn = null, satPaint = null;
        const addLayer = (type) => {
          layer = L.gridLayer.googleMutant({ type, maxZoom: 19, colorScheme: 'LIGHT', styles: [] }).addTo(map).bringToBack();
          return layer;
        };
        try {
          addLayer(({ hybrid: 'hybrid', roadmap: 'roadmap', terrain: 'terrain' })[WG.prefs.val('mapType', 'roadmap')] || 'roadmap');
          map.removeLayer(base); map.removeLayer(labels); map.removeLayer(local); map.removeLayer(localLabels);
          if (map.getMinZoom() < 8) map.setMinZoom(8);
        } catch (e) { return; /* keep the Esri tiles */ }
        setProvider('google');
        dismissLoader();
        /* The satellite button the Google screens carried, on the map's own cluster: it flips the
           Google layer between the road map and satellite with place names. */
        if (opts.satellite === true) {
          try {
            const host = map.getContainer().parentElement;
            if (host) {
              let box = host.querySelector(':scope > .wg-map-ctls');
              if (!box) { box = document.createElement('div'); box.className = 'wg-map-ctls'; host.appendChild(box); }
              satBtn = document.createElement('button');
              satBtn.type = 'button'; satBtn.className = 'wg-map-btn';
              satBtn.title = WG.tr('قمر صناعي بأسماء الأماكن'); satBtn.setAttribute('aria-label', satBtn.title);
              satBtn.innerHTML = '<i class="fa-solid fa-satellite"></i>';
              satPaint = () => { const on = !!(layer && layer.options && layer.options.type === 'hybrid'); satBtn.classList.toggle('is-on', on); satBtn.setAttribute('aria-pressed', on ? 'true' : 'false'); };
              satBtn.addEventListener('click', (e) => {
                e.preventDefault(); e.stopPropagation();
                const next = (layer && layer.options && layer.options.type === 'hybrid') ? 'roadmap' : 'hybrid';
                try { if (layer) { map.removeLayer(layer); } addLayer(next); } catch (err) { /* the layer stays as it was */ }
                satPaint();
              });
              satBtn.addEventListener('pointerdown', (e) => e.stopPropagation());
              box.appendChild(satBtn);
              satPaint();
            }
          } catch (e) { /* no button is better than a broken map */ }
        }
        map.__wgGoogleSwap = (type) => {
          try { if (layer) { map.removeLayer(layer); } addLayer(type === 'hybrid' ? 'hybrid' : 'roadmap'); if (satPaint) { satPaint(); } return true; }
          catch (e) { return false; }
        };
        /* Back to the app's own tiles, in place: the Google layer goes and the Esri layers return,
           with the credit and the attribution following it. */
        const back = () => {
          if (map.__wgNoGoogle) { return; }
          map.__wgNoGoogle = true;
          delete map.__wgGoogleSwap;
          try { if (layer) { map.removeLayer(layer); } } catch (e) {}
          try { if (satBtn && satBtn.parentNode) { satBtn.parentNode.removeChild(satBtn); } } catch (e) {}
          esriDown = false; lastKey = null;
          if (map.getMinZoom() > minZoomBefore) { map.setMinZoom(minZoomBefore); }
          setProvider('esri');
          applyMode(true);
        };
        map.__wgGoogleBack = back;
        WG.googleMap.onRevert(back);
        /* A key Google refuses after the layer was built paints its own panel inside the box; the
           console hook and gm_authFailure catch most of that, this catches the rest. */
        let tries = 0;
        const watch = setInterval(() => {
          tries += 1;
          const el = map.getContainer();
          if (map.__wgNoGoogle || !el || tries > 16) { clearInterval(watch); return; }
          if (el.querySelector('.gm-err-container')) { clearInterval(watch); WG.googleMap.fallback(); }
        }, 250);
      });
    }
    map.on('zoomend', () => applyMode());
    let failed = 0;
    /* Raster base unreachable (LAN without internet): fall back to the tiles on disk, quietly. */
    base.on('tileerror', () => { failed += 1; if (failed === 6 && !esriDown) { esriDown = true; applyMode(); } });
    /* Only complain when there is a network to come back to; offline the land base and the outlines are the map. */
    /* No toast for a missing on-disk tile: the seeded band has holes, and the vector land fill is
       already the designed answer for them. A warning over a map that reads fine is just noise. */
    map.setView(opts.center || [25.44, 30.55], opts.zoom || 12);
    /* The first setView on a map that had no view yet does not fire zoomend, so the base layer was
       never chosen and every map opened on the bare land fill until the user zoomed once. Draw the
       base now, on the same rule the zoomend handler uses. */
    applyMode();
    map.on('load', applyMode);
    if (opts.places !== false) WG.places.attach(map);
    /* Past z15 the point-of-interest dots crowd the vehicles and sit on top of them, so the map
       keeps them at the wide views and drops them once the rider is looking at a street. */
    const poiPane = map.getPane('wgPoi');
    if (poiPane) {
      const syncPoi = () => { poiPane.style.display = map.getZoom() > 15 ? 'none' : ''; };
      map.on('zoomend', syncPoi);
      syncPoi();
    }
    /* A screen that has its own subject (the rider's city, the captain's street) must not be
       re-fitted to the whole governorate by the zones layer. */
    if (opts.zones !== false) WG.zones.drawLeaflet(map, { fit: opts.zonesFit !== false });
    // keep tiles filling the container when the layout settles after load (grid, fonts, panels)
    try {
      const el = map.getContainer();
      if (window.ResizeObserver) new ResizeObserver(() => map.invalidateSize({ animate: false })).observe(el);
      [250, 900, 2000].forEach((t) => setTimeout(() => map.invalidateSize({ animate: false }), t));
    } catch (e) { /* best effort */ }
    return map;
  };

  // Fleet markers: the vehicle itself, seen from above with the nose up, and nothing drawn behind it.
  // No badge, no disc: the body colour says which class it is, the CSS drop-shadow lifts it off the
  // map, and the rotation (on .wg-car-rot) points it the way it is travelling. The glyph is drawn big
  // inside the 40 box so it still reads at 20px, and every part has a hard edge: a light outline keeps
  // it visible on pale desert road tiles and on dark ones alike.
  const CAR_BODY = (body, dark) => '<svg viewBox="0 0 40 40" aria-hidden="true">'
    + '<rect x="7" y="11" width="4" height="6" rx="1.5" fill="' + dark + '"/><rect x="29" y="11" width="4" height="6" rx="1.5" fill="' + dark + '"/>'
    + '<rect x="7" y="25" width="4" height="6" rx="1.5" fill="' + dark + '"/><rect x="29" y="25" width="4" height="6" rx="1.5" fill="' + dark + '"/>'
    + '<path d="M11 10Q11 4 20 4Q29 4 29 10L30 29Q30 36 20 36Q10 36 10 29Z" fill="' + body + '" stroke="rgba(0,0,0,.4)" stroke-width=".8" stroke-linejoin="round"/>'
    + '<path d="M13 12Q20 9 27 12L26 18L14 18Z" fill="#14202a"/>'
    + '<rect x="14" y="19" width="12" height="7" rx="2" fill="rgba(255,255,255,.55)"/>'
    + '<path d="M14 27Q20 29 26 27L27 30Q20 33 13 30Z" fill="#14202a"/>'
    + '<rect x="13" y="5" width="5" height="2" rx="1" fill="#fff8c9"/><rect x="22" y="5" width="5" height="2" rx="1" fill="#fff8c9"/>'
    + '<rect x="13" y="33" width="4" height="2" rx="1" fill="#ff4a3d"/><rect x="23" y="33" width="4" height="2" rx="1" fill="#ff4a3d"/>'
    + '</svg>';
  // Scooter seen from above: rear wheel, orange body, a handlebar across the bars and the rider
  // sitting on top, then a narrower front wheel ahead. Bold shapes only: it has to read at 20px.
  const BIKE_BODY = (body) => '<svg viewBox="0 0 40 40" aria-hidden="true">'
    + '<rect x="14.6" y="27.6" width="10.8" height="9.4" rx="4.6" fill="#1e2a36"/>'
    + '<rect x="16.8" y="2.8" width="6.4" height="8.8" rx="3.2" fill="#1e2a36"/>'
    + '<path d="M12.8 11.8h14.4a2.6 2.6 0 0 1 0 5.2H12.8a2.6 2.6 0 0 1 0-5.2z" fill="#1e2a36"/>'
    + '<path d="M13.6 15.4Q20 12.8 26.4 15.4L27.2 25.6Q20 28.2 12.8 25.6Z" fill="' + body + '" stroke="rgba(0,0,0,.42)" stroke-width=".8" stroke-linejoin="round"/>'
    + '<circle cx="20" cy="21.4" r="4.4" fill="#1e2a36"/>'
    + '<circle cx="20" cy="21.4" r="2.3" fill="#f2f7fb"/>'
    + '<rect x="17.4" y="26" width="5.2" height="1.8" rx=".9" fill="#ff4a3d"/>'
    + '</svg>';
  const CAR_SVG = CAR_BODY('#f0873a', '#10161b');
  WG.carSvg = CAR_SVG;

  /** Vehicle classes: economy teal, comfort gold, XL graphite, scooter orange. */
  WG.carTypeOf = (d) => {
    const v = String((d && d.vehicle_type) || '').toLowerCase();
    if (v === 'scooter' || v === 'motorcycle') return 'scooter';
    return ['economy', 'comfort', 'xl'][Math.abs(Number(d && (d.id || d.driver_id) || 0)) % 3];
  };
  /* Nothing is drawn behind the car, so colour is what tells vehicles apart: a free captain keeps
     his class colour, the captain's own vehicle is teal (and glows, see the CSS), and the CSS mutes
     a car that is on a trip or off instead of painting a different body on it. */
  const carSvgFor = (type, state) => {
    const scooter = type === 'scooter';
    if (state === 'me') return scooter ? BIKE_BODY('#f0873a') : CAR_BODY('#f0873a', '#0b2b26');
    if (scooter) return BIKE_BODY('#f2762e');
    if (type === 'comfort') return CAR_BODY('#e7b84a', '#10161b');
    if (type === 'xl') return CAR_BODY('#3d4a56', '#0b0f13');
    return CAR_SVG;
  };
  WG.carSvgFor = carSvgFor;

  /** The car points UP (north) at rotation 0, so rotate(heading) is correct. */
  WG.map.carIcon = (state = 'online', type = 'economy') => L.divIcon({
    className: 'wg-car-icon',
    html: '<div class="wg-car is-' + state + ' t-' + type + '"><div class="wg-car-rot">' + carSvgFor(type, state) + '<span class="wg-car-nose"></span>' + '</div></div>',
    iconSize: [44, 44], iconAnchor: [22, 22], popupAnchor: [0, -18],
  });

  /** Passenger marker: a teardrop pin with the person inside, the tip on the exact spot. */
  WG.map.personIcon = (stage = 'searching') => L.divIcon({
    className: 'wg-person-icon wg-rider-pin',
    html: '<svg viewBox="0 0 32 32" width="16" height="16" xmlns="http://www.w3.org/2000/svg">'
      + '<ellipse cx="16" cy="29.4" rx="5.2" ry="1.7" fill="#000000" opacity="0.30"/>'
      + '<path d="M16 2.6c-5.6 0-9.6 4.1-9.6 9.4 0 6.8 9.6 17.2 9.6 17.2s9.6-10.4 9.6-17.2c0-5.3-4-9.4-9.6-9.4z" fill="#a94a0e" stroke="#ffffff" stroke-width="2"/>'
      + '<circle cx="16" cy="10.4" r="2.9" fill="#ffffff"/>'
      + '<path d="M10.9 18.2c0-2.7 2.3-4.4 5.1-4.4s5.1 1.7 5.1 4.4z" fill="#ffffff"/>'
      + '</svg>',
    iconSize: [16, 16], iconAnchor: [8, 15], popupAnchor: [0, -14],
  });

  /* The start and the destination are pins, not dots: the same teardrop the phone uses for a
     place, blue for the start and red for the destination, with the tip on the exact spot so a
     rider can see which corner he picked. */
  WG.map.pinSvg = (color, w, h) => '<svg viewBox="0 0 32 44" width="' + w + '" height="' + h + '" xmlns="http://www.w3.org/2000/svg">'
    + '<ellipse cx="16" cy="41.4" rx="6.2" ry="2.2" fill="#000" opacity=".30"/>'
    + '<path d="M16 1.4c-7.2 0-12.4 5.3-12.4 12.2 0 8.9 12.4 22.4 12.4 22.4s12.4-13.5 12.4-22.4C28.4 6.7 23.2 1.4 16 1.4z" fill="' + color + '" stroke="#ffffff" stroke-width="2.4"/>'
    + '<circle cx="16" cy="13.4" r="4.5" fill="#ffffff"/>'
    + '</svg>';
  WG.map.pin = (kind) => {
    const start = kind === 'pickup';
    const w = start ? 27 : 31, h = start ? 37 : 43;
    return L.divIcon({
      className: 'wg-pin-icon wg-pin-' + (start ? 'start' : 'end'),
      html: WG.map.pinSvg(start ? '#2563eb' : '#dc2626', w, h),
      iconSize: [w, h],
      iconAnchor: [w / 2, h - 1],
      popupAnchor: [0, -h + 4],
    });
  };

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
        const sizeByZoom = () => { const z = map.getZoom(); const c = map.getContainer(); c.classList.toggle('wg-zoom-far', z < 12); c.classList.toggle('wg-zoom-mid', z >= 12 && z < 15); c.classList.toggle('wg-zoom-near', z >= 15); };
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
    _state(e) { const c = this._node(e)?.querySelector('.wg-car'); if (c) { c.classList.remove('is-online', 'is-busy', 'is-offline', 'is-me'); c.classList.add('is-' + e.state); } }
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
    /** Captains that land on top of each other collapse into one disc with a count, so a cluster
        never reads as an unreadable pile. Recomputed on poll and on every view change. */
    declutter(radius = 26) {
      const pts = [];
      this.items.forEach((e, id) => {
        if (!this.group.hasLayer(e.marker)) return;
        const el = e.marker.getElement(); if (!el) return;
        const chip = el.querySelector('.wg-car');
        pts.push({ id, el, chip, p: this.map.latLngToContainerPoint(e.marker.getLatLng()) });
      });
      const used = new Set();
      pts.forEach((a) => {
        if (used.has(a.id)) return;
        used.add(a.id);
        let n = 1;
        pts.forEach((b) => {
          if (used.has(b.id)) return;
          if (Math.hypot(a.p.x - b.p.x, a.p.y - b.p.y) > radius) return;
          used.add(b.id); n += 1;
          b.el.classList.add('wg-car-merged');
          if (b.chip) b.chip.removeAttribute('data-n');
        });
        a.el.classList.remove('wg-car-merged');
        if (a.chip) { if (n > 1) a.chip.dataset.n = WG.fmt.digits(String(n)); else a.chip.removeAttribute('data-n'); }
      });
      /* A captain must not sit on a town name: lift the chip above the label it covers. */
      const labels = Array.from(document.querySelectorAll('.wg-town-icon span')).map((s) => s.getBoundingClientRect());
      pts.forEach((a) => {
        if (!a.chip) return;
        if (a.el.classList.contains('wg-car-merged') || !labels.length) { a.chip.style.transform = ''; return; }
        const r = a.chip.getBoundingClientRect();
        const hit = labels.some((l) => !(r.right < l.left || r.left > l.right || r.bottom < l.top || r.top > l.bottom));
        a.chip.style.transform = hit ? 'translateY(38px)' : '';
      });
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

  /* A place name is centred on its point, so a name whose point sits near the frame edge loses half
     its text to the clip. Near an edge the label flips to hang inside the map instead. */
  WG.map.edgeLabels = (map, markers) => {
    const flip = () => {
      const size = map.getSize();
      markers.forEach((m) => {
        const el = m.getElement(); if (!el) return;
        const p = map.latLngToContainerPoint(m.getLatLng());
        el.classList.toggle('wg-flip-r', p.x > size.x - 70);
        el.classList.toggle('wg-flip-l', p.x < 70);
        /* Same idea vertically: a point near the top or bottom edge hangs its name inside. */
        el.classList.toggle('wg-flip-t', p.y < 30);
        el.classList.toggle('wg-flip-b', p.y > size.y - 24);
        /* A name anchored outside the frame has nothing to point at; hide it rather than leave a
           clipped half-name on the edge. */
        el.classList.toggle('wg-label-off', p.x < -16 || p.x > size.x + 16 || p.y < -16 || p.y > size.y + 16);
      });
    };
    map.on('moveend', flip); map.on('zoomend', flip); setTimeout(flip, 60);
    return flip;
  };

  /* ----------------------------------------------------------------- routes */
  WG.route = {
    /** One colour for every route line. It exists nowhere on the basemap (roads are yellow, land green, water blue). */
    COLOR: '#17171a',
    CASING: '#ffffff',
    /** A pane above the basemap, the zone outlines and the road labels, below the markers. */
    pane(map) {
      if (!map.getPane('wgRoute')) { map.createPane('wgRoute'); const el = map.getPane('wgRoute'); el.style.zIndex = 590; el.style.pointerEvents = 'none'; }
      return 'wgRoute';
    },
    /** Draw an OSRM GeoJSON LineString. Returns null (draws NOTHING) when there is no road geometry. */
    /* A drawn line, not a band: the stroke is about the width of the carriageway it sits on, with a
       hairline casing so it stays legible over dark and light imagery. No shadow, no glow. */
    /* The stroke follows the zoom: a hair at street zoom, a readable line when the whole ride is
       on screen, because the same 1.5 px that suits one street disappears at town scale. */
    weightFor(zoom) { return Math.max(4, Math.min(7, 4 + (15 - zoom) * 0.9)); },
    draw(map, geometry, { color = WG.route.COLOR, weight = null } = {}) {
      if (!geometry || !Array.isArray(geometry.coordinates) || geometry.coordinates.length < 2) return null;
      if (window.google?.maps && map instanceof google.maps.Map) return WG.googleMap.route(map, geometry, color);
      const pts = geometry.coordinates.map(([lng, lat]) => [lat, lng]);
      const pane = WG.route.pane(map);
      /* smoothFactor 0 keeps every vertex the router returned: Leaflet simplifies polylines by
         default, which cuts corners and turns a bend into a join of straight pieces. */
      const w0 = weight || WG.route.weightFor(map.getZoom());
      /* Three strokes, the way a route reads on a printed map: a soft dark edge that separates the
         line from bright sand and pale blocks, a solid white casing, and the line itself on top.
         The casing is what keeps a 4px line visible on dark satellite imagery; without it the same
         line disappeared into the shadows on the fallback map while Google's copy of it read fine. */
      const halo = L.polyline(pts, { pane, color: '#040a10', weight: w0 + 6, opacity: 0.28, lineCap: 'round', lineJoin: 'round', smoothFactor: 0, interactive: false });
      const casing = L.polyline(pts, { pane, color: WG.route.CASING, weight: w0 + 3.2, opacity: 0.92, lineCap: 'round', lineJoin: 'round', smoothFactor: 0, interactive: false });
      const line = L.polyline(pts, { pane, color, weight: w0, opacity: 1, lineCap: 'round', lineJoin: 'round', smoothFactor: 0, interactive: false });
      const g = L.layerGroup([halo, casing, line]).addTo(map);
      const refit = () => {
        const w = weight || WG.route.weightFor(map.getZoom());
        line.setStyle({ weight: w });
        casing.setStyle({ weight: w + 3.2 });
        halo.setStyle({ weight: w + 6 });
      };
      map.on('zoomend', refit);
      g.on('remove', () => map.off('zoomend', refit));
      g.getBounds = () => line.getBounds();
      return g;
    },
    clear(map, layer) { if (layer) { if (typeof layer.setMap === 'function') layer.setMap(null); else map.removeLayer(layer); } return null; },
    /**
     * Frame the map on what was just drawn, the same way on both providers.
     *
     * Google's fitBounds takes one padding number; Leaflet's takes two corners, and it computes the
     * zoom from the box's size at the moment it runs. On a phone the box is still settling when the
     * route arrives (the sheet slides over the bottom of it), so the same route framed itself one
     * or two zoom levels off from Google's. The bottom padding is the sheet's overlap, so the line
     * is never framed behind it.
     */
    fit(map, layer, { pad = 0.03, maxZoom = 16, padding = null } = {}) {
      let b = null;
      try {
        if (layer && typeof layer.getBounds === 'function') { b = layer.getBounds(); }
        else if (Array.isArray(layer) && layer.length) { b = L.latLngBounds(layer); }
      } catch (e) { b = null; }
      if (!b || !b.isValid || !b.isValid()) { return false; }
      const phone = !!(window.matchMedia && window.matchMedia('(max-width: 1199.98px)').matches);
      /* The phone map is a short strip, and the sheet covers its bottom edge by about 30px. More
         padding than that costs a whole zoom step on a 227px box, which frames the ride as a
         small line in a lot of empty map. */
      const tl = padding || (phone ? [16, 22] : [36, 36]);
      const br = padding || (phone ? [16, 22] : [36, 36]);
      const frame = b.pad(pad);
      const google = !!(window.google && window.google.maps && map instanceof google.maps.Map);
      const box = () => { const el = google ? (map.getDiv && map.getDiv()) : (map.getContainer && map.getContainer()); return el ? (el.clientWidth + 'x' + el.clientHeight) : ''; };
      const run = () => {
        try {
          if (google) {
            const gb = new google.maps.LatLngBounds(
              { lat: frame.getSouth(), lng: frame.getWest() },
              { lat: frame.getNorth(), lng: frame.getEast() }
            );
            map.fitBounds(gb, { top: tl[1], left: tl[0], bottom: br[1], right: br[0] });
          } else {
            map.fitBounds(frame, { paddingTopLeft: tl, paddingBottomRight: br, maxZoom, animate: false });
          }
        } catch (e) { /* the map keeps whatever view it had */ }
      };
      const before = box();
      run();
      /* The box can settle just after the route is drawn. Fit again only when it really changed,
         so a rider's own pan is never undone a moment after he makes it. */
      setTimeout(() => { if (box() !== before) { run(); } }, 420);
      return true;
    },
    /* The class is part of the question: each class is priced from its own rate card, so the
       quote and the lines under it come back for the class the rider is looking at. */
    estimate(p, d, promo, rideType) {
      return WG.api(WG.routes.estimate, { method: 'POST', body: { pickup_lat: p.lat, pickup_lng: p.lng, dropoff_lat: d.lat, dropoff_lng: d.lng, promo_code: promo || null, ride_type: rideType || null } });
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
    /* Google is skipped for a short while after it has failed on this device, so the rider sees the
       app's own map straight away instead of Google's grey error panel on every page. The skip
       expires by itself: a key that has been repaired (billing enabled, an API switched on) is used
       again by the next page in the same tab, not only in a new tab. */
    ready: () => {
      if (WG.googleMap.off()) return Promise.resolve(false);
      return window.WG_GOOGLE_MAPS_READY || Promise.resolve(false);
    },
    /* How long one Google failure keeps the app on its own map: long enough not to reload a page
       every time, short enough that a fixed key is picked up without closing the tab. */
    skipFor: 2 * 60 * 1000,
    failedAt() {
      try { const v = sessionStorage.getItem('wg-nogoogle'); const t = v ? Number(v) : 0; return v && !isNaN(t) ? t : 0; } catch (e) { return 0; }
    },
    off() { const at = WG.googleMap.failedAt(); return !!at && Date.now() - at < WG.googleMap.skipFor; },
    /* Google drew a map with no error panel of its own: the key works, so the failure is forgotten. */
    worked() { try { sessionStorage.removeItem('wg-nogoogle'); } catch (e) { /* private mode */ } },
    /**
     * A Google map that was built and then failed still shows Google's own white panel inside the
     * box ("this page did not load Google Maps correctly"). Nothing on this app should ever show
     * that: watch the box for a moment and, if it is there, drop to the app's own map.
     */
    guard(map) {
      try {
        const div = map && map.getDiv && map.getDiv();
        if (!div) return;
        let tries = 0;
        const t = setInterval(() => {
          tries++;
          const bad = div.querySelector('.gm-err-container') || /Google Maps correctly|خرائط Google بشكل صحيح/.test(div.textContent || '');
          if (bad) { clearInterval(t); WG.googleMap.fallback(); return; }
          if (tries > 12) { clearInterval(t); WG.googleMap.worked(); }
        }, 250);
      } catch (e) { /* the map still works */ }
    },
    /* Google failed after the map was already built (quota, rejected key, an API that is not enabled):
       every map on this page drops back to the app's own tiles right now, in place, with no reload
       and nothing to wait for. The failure is remembered so the next page opens on the app's map
       instead of asking Google again; the mark expires by itself, so a repaired key is picked up. */
    fallback() {
      try { sessionStorage.setItem('wg-nogoogle', String(Date.now())); } catch (e) { /* private mode */ }
      WG.googleMap.revertAll();
    },
    /* Every map that can put Google away in place registers here. */
    reverts: [],
    onRevert(fn) { if (typeof fn === 'function') { WG.googleMap.reverts.push(fn); } return fn; },
    revertAll() {
      const list = WG.googleMap.reverts.slice();
      WG.googleMap.reverts.length = 0;
      list.forEach((fn) => { try { fn(); } catch (e) { /* the next map still goes back */ } });
      try { document.dispatchEvent(new CustomEvent('wg-google-failed')); } catch (e) {}
    },
    create(id, opts = {}) {
      const c = opts.center || [25.4411, 30.5428];
      const m = new google.maps.Map(document.getElementById(id), {
        center: { lat: Number(c[0]), lng: Number(c[1]) }, zoom: opts.zoom || 12,
        /* The app sets color-scheme for its own form controls, and Google follows the page: the
           map came out night-dark inside a light page. The map has its own answer. */
        colorScheme: 'LIGHT',
        mapTypeId: ({ hybrid: google.maps.MapTypeId.HYBRID, roadmap: google.maps.MapTypeId.ROADMAP, terrain: google.maps.MapTypeId.TERRAIN })[WG.prefs.val('mapType', 'roadmap')] || google.maps.MapTypeId.ROADMAP,
        /* No Google-drawn controls and no Google place cards: the app draws its own zoom and
           satellite buttons, and a tap on a shop sets the destination instead of opening a
           Google card over the map and hiding the route. */
        mapTypeControl: false, zoomControl: false, streetViewControl: false, fullscreenControl: false,
        clickableIcons: false, gestureHandling: 'greedy'
      });
      WG.zones.drawGoogle(m);
      if (opts.controls !== false) WG.googleMap.controls(m, Object.assign({ zoom: true, satellite: true }, opts.controls || {}));
      /* No error panel inside the box a few seconds later means Google is drawing with this key, so
         the skip left by an earlier failure is cleared and the rest of the session keeps Google. */
      setTimeout(() => {
        try { const d = m.getDiv && m.getDiv(); if (d && !d.querySelector('.gm-err-container')) WG.googleMap.worked(); } catch (e) { /* the guard still watches */ }
      }, 4000);
      /* A Google map that refuses is replaced by the app's own map in the same box, so the page
         keeps its size and place and nothing reloads. */
      WG.googleMap.onRevert(() => {
        const el = document.getElementById(id);
        if (!el) { return; }
        try { google.maps.event.clearInstanceListeners(m); } catch (e) {}
        try { el.innerHTML = ''; } catch (e) {}
        let leaf = null;
        try { leaf = WG.map.create(id, { zonesFit: false, places: opts.places !== false, center: opts.center, zoom: opts.zoom }); } catch (e) { /* the box stays empty rather than grey */ }
        try { el.dispatchEvent(new CustomEvent('wg-map-fallback', { bubbles: true, detail: { map: leaf } })); } catch (e) {}
      });
      return m;
    },
    /** Google marker icon for a car, rotated to the given heading (deg, 0 = north). */
    carIcon(state = 'online', rot = 0, type = 'economy') {
      const tint = state === 'offline' ? 'opacity=".55"' : '';
      const svg = carSvgFor(type, state).replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" ' + tint + ' ')
        .replace('<ellipse', '<g transform="rotate(' + Math.round(rot) + ' 20 20)"><ellipse')
        .replace('</svg>', '</g></svg>');
      // 44px tap target around a smaller car (28px on a phone, 34px on desktop, every class). The car is
      // drawn in a padded viewBox so the icon box stays 44px and the anchor is its exact centre.
      const S = 44, car = window.matchMedia && window.matchMedia('(max-width:575px)').matches ? 28 : 34;
      const pad = (S * 40 / car - 40) / 2;
      const sized = svg.replace(/viewBox="[^"]*"/, 'viewBox="' + (-pad).toFixed(2) + ' ' + (-pad).toFixed(2) + ' ' + (40 + 2 * pad).toFixed(2) + ' ' + (40 + 2 * pad).toFixed(2) + '"');
      return {
        url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(sized),
        scaledSize: new google.maps.Size(S, S),
        anchor: new google.maps.Point(S / 2, S / 2),
      };
    },
    marker(map, position, title, color = '#a94a0e', draggable = false) {
      const marker = new google.maps.Marker({ map, position, title: title || '', draggable, zIndex: 700,
        icon: { url: WG.googleMap.pinUrl(color), scaledSize: new google.maps.Size(31, 43), anchor: new google.maps.Point(15.5, 42) } });
      return marker;
    },
    polygon(map, paths, options = {}) {
      return new google.maps.Polygon({ map, paths, strokeColor: options.color || '#f0873a', strokeOpacity: .9,
        strokeWeight: options.weight || 2, fillColor: options.fillColor || '#f0873a', fillOpacity: options.fillOpacity ?? .08,
        clickable: false });
    },
    geoJson(map, geojson, options = {}) {
      if (!geojson) return;
      const data = typeof geojson === 'string' ? JSON.parse(geojson) : geojson;
      const features = data.type === 'FeatureCollection' ? data.features : [data.type === 'Feature' ? data : { type: 'Feature', properties: {}, geometry: data }];
      const layers = [];
      const addLine = (coords, style = {}) => layers.push(new google.maps.Polyline({ map, path: coords.map(([lng, lat]) => ({ lat, lng })), strokeColor: style.color || options.color || '#f0873a', strokeOpacity: .9, strokeWeight: style.weight || options.weight || 2 }));
      const addPoly = (rings, style = {}) => layers.push(new google.maps.Polygon({ map, paths: rings.map(r => r.map(([lng, lat]) => ({ lat, lng }))), strokeColor: style.color || options.color || '#f0873a', strokeOpacity: .9, strokeWeight: style.weight || options.weight || 2, fillColor: style.fillColor || options.fillColor || '#f0873a', fillOpacity: style.fillOpacity ?? options.fillOpacity ?? .08 }));
      features.forEach(f => { const g = f.geometry; if (!g) return; const t = g.type, c = g.coordinates; if (t === 'Polygon') addPoly(c); else if (t === 'MultiPolygon') c.forEach(addPoly); else if (t === 'LineString') addLine(c); else if (t === 'MultiLineString') c.forEach(addLine); else if (t === 'Point') { const m = WG.googleMap.marker(map, { lat: c[1], lng: c[0] }, f.properties?.name_ar || f.properties?.name_en || ''); layers.push(m); } });
      return { setMap(value) { layers.forEach(l => l.setMap(value)); } };
    },
    fit(map, points, padding = 60) { const b = new google.maps.LatLngBounds(); points.forEach(p => b.extend({ lat: Number(p.lat ?? p[0]), lng: Number(p.lng ?? p[1]) })); map.fitBounds(b, padding); },
    route(map, geometry, color = '#f5b942') {
      if (!geometry?.coordinates || geometry.coordinates.length < 2) return null;
      /* A line, not a band: four pixels reads as the road itself at every zoom, and the road
         under it stays visible. */
      return new google.maps.Polyline({ map, path: geometry.coordinates.map(([lng, lat]) => ({ lat, lng })), geodesic: false, strokeColor: color, strokeOpacity: .95, strokeWeight: 4, zIndex: 300 });
    },
    /** A teardrop pin as an image, the tip on the coordinate. pinSvg already carries the xmlns
        attribute; injecting a second one made the data URI invalid XML, and an invalid icon is a
        marker Google draws as nothing at all — the pins were there and invisible. */
    pinUrl(color) {
      /* pinSvg already carries its xmlns. Adding a second one made the data URL invalid XML, and
         every Google marker drew as the browser's broken-image box instead of a pin. */
      const svg = WG.map.pinSvg(color, 31, 43);
      const withNs = svg.indexOf('xmlns=') === -1 ? svg.replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" ') : svg;
      return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(withNs);
    },
    /* Zoom, satellite and locate as the app's own controls. Google's bundled zoom bar was drawn
       under the sheet and the floating dock, and its minus half was never on screen at all. */
    controls(map, { zoom = true, satellite = true, locate = false, locateLabel = WG.tr('موقعي'), onLocate = null } = {}) {
      const div = map.getDiv && map.getDiv();
      const host = div && div.parentElement;
      if (!host) return null;
      /* One set per map: create() draws them, and a screen that asks again gets the same box
         instead of a second row of identical buttons. */
      let box = host.querySelector(':scope > .wg-map-ctls');
      if (box && map.__wgCtlFor === box) return box;
      if (!box) { box = document.createElement('div'); box.className = 'wg-map-ctls'; host.appendChild(box); }
      box.innerHTML = '';
      map.__wgCtlFor = box;
      const mk = (html, title, fn) => {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'wg-map-btn'; b.title = title; b.setAttribute('aria-label', title); b.innerHTML = html;
        b.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); fn(b); });
        b.addEventListener('pointerdown', (e) => e.stopPropagation());
        box.appendChild(b); return b;
      };
      if (zoom) {
        mk('<b aria-hidden="true">+</b>', WG.tr('تكبير'), () => map.setZoom(Math.min(21, (map.getZoom() || 12) + 1)));
        mk('<b aria-hidden="true">−</b>', WG.tr('تصغير'), () => map.setZoom(Math.max(4, (map.getZoom() || 12) - 1)));
      }
      if (satellite) {
        const paint = (b) => { const on = map.getMapTypeId() === 'hybrid'; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); };
        const b = mk('<i class="fa-solid fa-satellite"></i>', WG.tr('قمر صناعي بأسماء الأماكن'), (btn) => { map.setMapTypeId(map.getMapTypeId() === 'hybrid' ? 'roadmap' : 'hybrid'); paint(btn); });
        paint(b);
      }
      if (locate) {
        mk('<i class="fa-solid fa-location-crosshairs"></i>', locateLabel, () => { if (onLocate) onLocate(); });
      }
      return box;
    }
  };

  WG.googleMap.Fleet = class {
    constructor(map, { popup, duration = 1500 } = {}) { this.map = map; this.items = new Map(); this.popup = popup || (d => WG.esc(d.name)); this.info = new google.maps.InfoWindow(); this.duration = duration; this.hiddenZone = null; }
    upsert(d) {
      if (d.lat == null || d.lng == null) return;
      const id = String(d.id), state = d.online ? (d.busy ? 'busy' : 'online') : 'offline'; let e = this.items.get(id);
      const color = state === 'busy' ? '#f5b942' : state === 'online' ? '#a94a0e' : '#7b8492';
      const pos = { lat: Number(d.lat), lng: Number(d.lng) };
      if (!e) {
        const marker = new google.maps.Marker({ map: this.hiddenZone === null || this.hiddenZone === d.zone ? this.map : null, position: pos, title: d.name, icon: WG.googleMap.carIcon(state, d.heading || 0, WG.carTypeOf(d)), zIndex: d.online ? 500 : 1 });
        e = { marker, data: d, state, iconKey: state + '|' + Math.round((d.heading || 0) / 5) + '|' + WG.carTypeOf(d) }; this.items.set(id, e);
        marker.addListener('click', () => { this.info.setContent(this.popup(e.data)); this.info.open(this.map, marker); });
        return;
      }
      e.data = d; e.state = state;
      const iconKey = state + '|' + Math.round((d.heading || 0) / 5) + '|' + WG.carTypeOf(d);
      // A new icon URL makes Google reload the image (a visible blink), so only swap it when something changed.
      if (e.iconKey !== iconKey) { e.iconKey = iconKey; e.marker.setIcon(WG.googleMap.carIcon(state, d.heading || 0, WG.carTypeOf(d))); }
      const cur = e.marker.getPosition();
      if (!cur || Math.abs(cur.lat() - pos.lat) > 1e-7 || Math.abs(cur.lng() - pos.lng) > 1e-7) e.marker.setPosition(pos);
      e.marker.setZIndex(d.online ? 500 : 1);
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
        : '<div class="wg-empty py-4"><div class="ico"><i class="fa-regular fa-bell"></i></div><b>' + WG.tr('لا توجد إشعارات') + '</b>' + WG.tr('ستظهر هنا أحداث رحلاتك المهمة.') + '</div>';
    };
    const pull = async () => {
      if (!WG.routes.notifications) return;
      const r = await WG.api(WG.routes.notifications);
      if (!r.ok) return;
      const { unread, items } = r.data;
      const d = dot();
      if (d) { d.textContent = unread > 9 ? WG.fmt.digits('9') + '+' : WG.fmt.digits(unread); d.classList.toggle('show', unread > 0); }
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
      /* waygo.js and the older bundle are both loaded on every page and both call init, so the bell
         got two click handlers, each with its own open/closed state: one opened the panel and the
         other closed it in the same click. The first init binds, the second sees the flag and stops. */
      if (b.dataset.wgBellBound) return;
      b.dataset.wgBellBound = '1';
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
      /* Two places remember the theme: this key and the prefs blob the settings page writes. The
         head script trusts the prefs blob first, so a toggle that only wrote this key came back
         light after a reload. Keep both in step. */
      try { localStorage.setItem('waygo-theme', t); } catch (e) { /* private mode */ }
      try {
        const p = JSON.parse(localStorage.getItem('waygo-prefs') || '{}');
        p.theme = t;
        localStorage.setItem('waygo-prefs', JSON.stringify(p));
      } catch (e) { /* private mode */ }
      if (logo) logo.src = t === 'dark' ? logo.dataset.dark : logo.dataset.light;
      /* The button's sun/moon pair is drawn by CSS from data-theme, so nothing is rewritten here:
         the right icon is already in the DOM on first paint, in either theme. */
    };
    /* The click belongs to shell.js, which owns the sun-and-moon reveal and writes both theme
       keys. This file only keeps the page in step on load: a second click listener here made one
       press flip the theme twice, so the page went light and straight back again. */
    set(document.documentElement.dataset.theme || 'dark');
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
    /* The payment tick. Synthesised, not an mp3: an audio file has to download first, which is why
       the old sound arrived long after the check mark had already drawn. */
    paid() {
      unlock();
      if (muted || !ctx || ctx.state !== 'running') return;
      [[784, 0, 0.14], [1046, 0.12, 0.16], [1568, 0.26, 0.34]].forEach(([f, a, d]) => tone(f, a, d));
      if (navigator.vibrate) navigator.vibrate([40, 40, 90]);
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
    /* The page prints Latin numbers everywhere (prices, distances, counters). The counter used to
           convert its output to Arabic-Indic digits, so one KPI card read 78.20 EGP next to 0.00 in
           Latin on the row below, and the thousand separator was thrown away. Keep Latin digits,
           keep the grouping, and keep a space before the currency. */
    const wgLatin = (s) => s.replace(/[\u0660-\u0669]/g, (d) => String('\u0660\u0661\u0662\u0663\u0664\u0665\u0666\u0667\u0668\u0669'.indexOf(d)));
    const wgDigits = (s) => s;
    const animateCount = (el) => {
      const raw = wgLatin((el.dataset.count || el.textContent || '').trim());
      const num = parseFloat(raw.replace(/[^\d.-]/g, ''));
      if (!isFinite(num) || num === 0 || Math.abs(num) > 1000000) return;
      const decimals = (raw.split('.')[1] || '').replace(/[^\d]/g, '').length;
      const suffix = raw.replace(/^[\d.,\-\s]+/, '');
      const start = performance.now();
      const step = (now) => {
        const p = Math.min(1, (now - start) / 720);
        const eased = 1 - Math.pow(1 - p, 3);
        const shown = (num * eased).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        el.textContent = wgDigits(shown + (suffix ? ' ' + suffix : ''));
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
      + '<h3>' + (o.title || (en ? 'Trip complete' : WG.tr('وصلت بالسلامة'))) + '</h3>'
      + '<p>' + (o.text || (en ? 'Thanks for riding with WAYGO.' : WG.tr('شكراً لاستخدامك WAYGO. لا تنسَ تقييم الكابتن.'))) + '</p>'
      + '<button type="button" class="wg-btn-primary">' + (en ? 'Done' : WG.tr('تم')) + '</button></div>';
    document.body.appendChild(wrap);
    const colors = ['#e7bd72', '#a94a0e', '#ffa877', '#f6f6f8', '#f5b942'];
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

    let items = [], idx = -1, timer = null, ctrl = null, seq = 0, mode = 'search';

    const close = () => { box.innerHTML = ''; box.classList.remove('open'); items = []; idx = -1; };
    const render = () => {
      if (!items.length) { close(); return; }
      const head = mode === 'nearby' ? '<div class="wg-ac-head">' + WG.tr('أماكن قريبة منك') + '</div>' : '';
      box.classList.toggle('has-head', mode === 'nearby');
      box.innerHTML = head + items.map((p, i) => '<button type="button" class="wg-ac-item' + (i === idx ? ' active' : '') + '" data-i="' + i + '" role="option">'
        + '<i class="fa-solid ' + WG.esc(p.icon || 'fa-location-dot') + '"></i><span><b>' + WG.esc(p.name) + '</b>'
        + (p.subtitle ? '<small>' + WG.esc(p.subtitle) + '</small>' : '') + '</span></button>').join('');
      box.classList.add('open');
      // Size the panel to a whole number of rows, measured, so a name is never sliced at the edge.
      const first = box.querySelector('.wg-ac-item');
      if (first) {
        const headEl = box.querySelector('.wg-ac-head');
        const rows = Math.min(items.length, window.innerWidth < 576 ? 3 : 4);
        box.style.maxHeight = ((headEl ? headEl.offsetHeight : 0) + rows * first.offsetHeight + 16) + 'px';
      }
    };
    const pick = (p) => {
      if (!p) return;
      input.value = p.name;
      close();
      if (opts.onPick) opts.onPick(p);
    };

    // Nothing typed yet: show the local names around the rider so a pick never needs a keystroke.
    const runNearby = async () => {
      if (!opts.nearby) { close(); return; }
      const bias = opts.bias ? opts.bias() : null;
      const mine = ++seq;
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      const url = (WG.routes.placesNearby || '/places/nearby')
        + (bias && bias.lat ? '?lat=' + bias.lat + '&lng=' + bias.lng : '');
      try {
        const r = await fetch(url, { headers: { Accept: 'application/json' }, signal: ctrl.signal });
        const d = await r.json();
        if (mine !== seq) return;
        mode = 'nearby'; items = (d.results || []).slice(0, 8); idx = -1; render();
      } catch (e) { /* aborted */ }
    };

    const run = async () => {
      const q = input.value.trim();
      if (q.length < (opts.min || 2)) { runNearby(); return; }
      mode = 'search';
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
        items = (d.results || []).slice(0, 7); idx = -1; mode = 'search'; render();
      } catch (e) { /* aborted */ }
    };

    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 380); });
    input.addEventListener('focus', () => { if (items.length) render(); else if (!input.value.trim()) runNearby(); });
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
  const color = opts.color || '#f0873a';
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
    /* The pattern goes on the body, not on the containers: painted on .wg-land or main it
       started below the floating header and stopped at the container edge, which left a flat
       strip behind the bar and a seam down both sides of every page. */
    document.body.classList.add('wg-pattern');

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
  /* Only places the places layer does not name itself; the rest were drawn twice. */
  const EXTRA = [
    { ar: 'بلاط', en: 'Balat', lat: 25.5544, lng: 29.2653 },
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
  const message = () => WG.tr('خدمة WAYGO داخل الوادي الجديد بس: الخارجة، الداخلة، الفرافرة، باريس، بلاط وموط. اختار نقطة جوه حدود الخريطة.');
  const style = { color: '#e3cf98', weight: 1.6, opacity: .9, dashArray: '6 6', fillColor: '#f0873a', fillOpacity: .06 };

  // Draws the zone overlay on a Leaflet map.
  async function drawLeaflet(map, opts = {}) {
    await load();
    const layer = L.layerGroup().addTo(map);
    /* No label per zone: the places layer already names every oasis town at its own point, and two
       copies of the same name landed on top of each other (one flipped at the edge, one clipped). */
    const labels = [];
    data.forEach((f) => {
      L.geoJSON(f, { style: () => style, interactive: false }).addTo(layer);
    });
    /* roads.json is hub-and-spoke route geometry for the landing story, not a street network:
       drawing it on a city map threw a yellow star over the whole view. The basemap has roads. */
    // Town streets the demo cars drive on, so simulated motion is visibly on a road.
    if (window.WG_DEMO_LANES !== false) fetch('/geo/demo-lanes.json').then((r) => r.json()).then((j) => { const g = L.layerGroup((j.lanes || []).map((l) => L.polyline(l.coords.map((c) => [c[1], c[0]]), { color: '#f3dd9c', weight: 2.5, opacity: .6, interactive: false }))); layer.addLayer(g); }).catch(() => {});
    const subs = [];
    EXTRA.forEach((e) => { const m = L.marker([e.lat, e.lng], { interactive: false, icon: L.divIcon({ className: 'wg-zone-label sub', html: '<span>' + WG.esc(window.WG_LOCALE === 'en' ? e.en : e.ar) + '</span>', iconSize: [0, 0] }) }); subs.push(m); labels.push(m); });

    if (labels.length) WG.map.edgeLabels(map, labels);
    const showSubs = () => { const on = map.getZoom() < 9; subs.forEach((m) => { if (on && !layer.hasLayer(m)) layer.addLayer(m); if (!on && layer.hasLayer(m)) layer.removeLayer(m); }); };
    const lowZ = () => map.getContainer().classList.toggle('wg-lowzoom', map.getZoom() < 9);
    map.on('zoomend', () => { showSubs(); lowZ(); }); showSubs(); lowZ();
    const u = opts.fit === false ? null : union();
    if (u) {
      map.setMaxBounds(L.latLngBounds(u).pad(2.5)); map.options.maxBoundsViscosity = 0.6; map.setMinZoom(6);
      /* Fill the box with the region instead of opening on a small shape in empty space; the container
         size settles after fonts and the grid, so fit again once it is final. */
      const fit = () => { try { map.invalidateSize({ animate: false }); map.fitBounds(L.latLngBounds(u), { padding: [16, 16], animate: false }); } catch (e) { /* keep the view */ } };
      fit();
      [300, 1200].forEach((t) => setTimeout(fit, t));
    }
    return layer;
  }
  // Draws the zone overlay on a Google map.
  async function drawGoogle(map) {
    await load();
    data.forEach((f) => {
      map.data.addGeoJson(f);
    });
    fetch('/geo/demo-lanes.json').then((r) => r.json()).then((j) => (j.lanes || []).forEach((l) => new google.maps.Polyline({ map, path: l.coords.map((c) => ({ lat: c[1], lng: c[0] })), strokeColor: '#f3dd9c', strokeOpacity: .6, strokeWeight: 2.5, clickable: false }))).catch(() => {});
    map.data.setStyle({ strokeColor: '#e3cf98', strokeWeight: 1.6, strokeOpacity: .9, fillColor: '#f0873a', fillOpacity: .06, clickable: false });
    const u = union();
    if (u) map.setOptions({ restriction: { latLngBounds: { south: u[0][0] - 0.8, west: u[0][1] - 0.8, north: u[1][0] + 0.8, east: u[1][1] + 0.8 }, strictBounds: false }, minZoom: 7 });
  }
  const chip = (a, b) => { const x = nameAt(a.lat, a.lng), y = nameAt(b.lat, b.lng); if (!x || !y) return ''; return x === y ? WG.t('داخل :place', { place: x }) + ' · ' + WG.tr('تسعيرة داخل المركز') : x + ' ← ' + y + ' · ' + WG.tr('تسعيرة بين المراكز'); };
  return { load, contains, nameAt, chip, message, drawLeaflet, drawGoogle, union: () => union(), all: () => data };
})();

/* Offline banner: a weak network on a phone drops without warning, and the browser's own
   error page is in English. This tells the rider in Arabic that the app cannot reach the
   server right now, and disappears as soon as the connection is back. */
(function () {
  if (window.__wgOffline) return;
  window.__wgOffline = true;
  var el = null;
  // Loads the zones the first time they are needed.
  function ensure() {
    if (el) return el;
    el = document.createElement('div');
    el.className = 'wg-offline';
    el.setAttribute('role', 'status');
    el.textContent = WG.tr('مفيش نت دلوقتي — بعض الحاجات مش هتشتغل');
    document.body.appendChild(el);
    return el;
  }
  /* navigator.onLine lies on a phone: a captive portal or one blocked request flips it.
     The app's own health route decides, and a failed probe only shows the notice when it
     also fails on the retry. */
  // Redraws the zone overlay for the current map.
  function sync() {
    var bar = ensure();
    var ctrl = window.AbortController ? new AbortController() : null;
    var done = false;
    var settle = function (ok) {
      if (done) return; done = true;
      bar.classList.toggle('on', !ok);
      /* The page marks itself reachable on load and nothing took the mark back, so the notice
         stayed hidden under `body.wg-net-ok` no matter what happened to the connection. */
      document.body.classList.toggle('wg-net-ok', !!ok);
    };
    /* A slow server is not an offline phone. The probe waits longer, and a timeout on its own
       never raises the notice: only a request that actually fails does. */
    var t = setTimeout(function () { if (ctrl) { try { ctrl.abort(); } catch (e) {} } settle(navigator.onLine !== false); }, 9000);
    fetch((WG.routes && WG.routes.up) || '/up', { cache: 'no-store', credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined })
      .then(function (r) { clearTimeout(t); settle(!!r && r.ok); })
      .catch(function () { clearTimeout(t); settle(false); });
  }
  /* While the server is unreachable a form submit would go nowhere: the browser shows its own
     English error page or nothing at all. Say it in Arabic and keep the page he was on. */
  document.addEventListener('submit', function (e) {
    if (!el || !el.classList.contains('on')) return;
    e.preventDefault();
    el.textContent = WG.tr('مفيش نت دلوقتي — جرّب تاني لما الشبكة ترجع');
    el.classList.add('on');
  }, true);
  window.addEventListener('online', sync);
  window.addEventListener('offline', sync);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', sync);
  } else {
    sync();
  }
})();

/* ------------------------------------------------------------------ file inputs
   The browser draws its own file control, and it speaks English whatever the page says.
   Every file input becomes a button plus the chosen file's name, in the page's language. */
(function () {
  var dress = function () {
    document.querySelectorAll('input[type=file]').forEach(function (input) {
      if (input.dataset.wgFile === '1') return;
      /* The upload tile on the vehicle page already draws its own button and file name; dressing
         its input again puts a second button inside the label and pushes the row off the card. */
      if (input.closest('.wg-upload')) return;
      input.dataset.wgFile = '1';
      var wrap = document.createElement('div');
      wrap.className = 'wg-file';
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'wg-btn-soft';
      btn.innerHTML = '<i class="fa-solid fa-paperclip"></i>' + WG.tr('اختر ملف');
      var name = document.createElement('span');
      name.className = 'wg-file-name';
      /* A field that already holds a file is not empty: saying "no file chosen" over a saved photo
               read as if nothing had been uploaded. It says what is there, and what a pick will do. */
      var saved = input.hasAttribute('data-has-file');
      var emptyText = saved ? WG.tr('ملف محفوظ — اختار ملف جديد لو عايز تغيّره') : WG.tr('مفيش ملف مختار');
      name.textContent = emptyText;
      input.parentNode.insertBefore(wrap, input);
      wrap.appendChild(input);
      wrap.appendChild(btn);
      wrap.appendChild(name);
      btn.addEventListener('click', function () { input.click(); });
      input.addEventListener('change', function () {
        name.textContent = input.files && input.files[0] ? input.files[0].name : emptyText;
      });
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', dress);
  else dress();
})();
