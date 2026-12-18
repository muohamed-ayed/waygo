/* Live tracking — one renderer for the rider's tracking screen (rides/live) and the public
   share page (/track/{token}).

   Both screens get the same payload from the server (App\Support\RideTrack): the stage, one line
   of state, an ETA, the booking and the ordered steps. This file only decides how that payload
   looks: the route under the car, the chip on the map, and the sheet below it. The ETA comes from
   the payload and never from a fresh router call, so the numbers and the drawn road agree. */
window.LiveTrack = (function () {
  'use strict';

  function $(id) { return document.getElementById(id); }

  /* Labels this file writes itself. The layout injects the dictionary when the site is English,
     so the same code serves both languages and an English page never shows an Arabic label. */
  // Translates one phrase for the page's language.
  function tr(s) {
    var d = window.WG_I18N || {};
    if (Object.prototype.hasOwnProperty.call(d, s)) { return d[s]; }
    return window.WG && WG.tr ? WG.tr(s) : s;
  }
  // Fills :name placeholders in a translated phrase.
  function tpl(s, vars) {
    return Object.entries(vars || {}).reduce(function (out, kv) { return out.split(':' + kv[0]).join(String(kv[1])); }, tr(s));
  }

  // A number of minutes in words.
  function minutes(min) {
    if (min === null || min === undefined || !isFinite(min)) { return ''; }
    if (min < 1) { return tr('أقل من دقيقة'); }
    var n = Math.round(min);
    /* English counts the noun ("1 min", "2 minutes"). Arabic keeps the single form it always
       printed here, so the Arabic page reads exactly as it did. */
    var unit = window.WG_LOCALE === 'en' ? tr(n === 1 ? 'دقيقة' : 'دقائق') : tr('دقيقة');
    return n + ' ' + unit;
  }

  // A distance in metres or kilometres, in words.
  function km(v) {
    if (v === null || v === undefined || !isFinite(v)) { return ''; }
    if (v < 1) { return Math.max(10, Math.round(v * 1000 / 10) * 10) + ' ' + tr('متر'); }
    return v.toFixed(1) + ' ' + tr('كم');
  }

  /* The one line the chip carries: where the ride stands, then how long and how far. */
  // The one line the chip carries: where the ride stands, then how long and how far.
  function chipMeta(p) {
    if (p.stage === 'searching') {
      var waited = Number(p.pending_minutes || 0);
      return waited >= 1 ? tpl('بقالك :n دقيقة مستني', { n: waited }) : tr('بنبعت الطلب لأقرب كباتن');
    }
    if (p.stage === 'completed') { return tpl('الحساب :amount', { amount: Number(p.ride.fare_egp || 0).toFixed(2) + ' ' + tr('ج.م') }); }
    if (p.stage === 'cancelled') { return ''; }
    var eta = p.eta;
    if (!eta) { return ''; }
    if (eta.at_target) { return tr('الكابتن عند نقطة الالتقاط'); }
    if (!eta.known) { return tr('بنحدّث موقع الكابتن'); }
    var out = [];
    if (eta.duration_min !== null && eta.duration_min !== undefined) { out.push(minutes(eta.duration_min)); }
    if (eta.distance_km !== null && eta.distance_km !== undefined) { out.push(km(eta.distance_km)); }
    return out.join(' · ');
  }

  // A colour from the page's own theme variables.
  function themeColor(name, fallback) {
    var page = document.querySelector('.lt-page');
    if (!page) { return fallback; }
    var v = getComputedStyle(page).getPropertyValue(name).trim();
    return v || fallback;
  }

  /* ------------------------------------------------------------------ maps */

  /* Google, the app's own Leaflet map, and the share page's ShareMap all end up behind this
     small interface, so the polling code below never asks which one is running. */
  // The map inside the app: Google when it loads, Leaflet otherwise.
  function appMap(cfg) {
    var WG = window.WG;
    var googleReady = WG && WG.googleMap ? WG.googleMap.ready().catch(function () { return false; }) : Promise.resolve(false);

    return googleReady.then(function (google) {
      var map = google
        ? WG.googleMap.create(cfg.mapId, { center: cfg.center, zoom: cfg.zoom })
        : WG.map.create(cfg.mapId, { zonesFit: false, center: cfg.center, zoom: cfg.zoom });
      /* A Google box that refuses to draw goes back to the app's own map, never Google's panel. */
      if (google && WG.googleMap.guard) { WG.googleMap.guard(map); }

      if (google && map.setOptions) {
        map.setOptions({
          /* Map type from the user's settings: a road map, or satellite with place names. */
          mapTypeId: (WG && WG.prefs ? WG.prefs.val('mapType', 'roadmap') : 'roadmap'),
          /* One map for the whole app: the daytime road map, light in both themes. */
          styles: [],
          mapTypeControl: false,
          fullscreenControl: false,
          streetViewControl: false,
          zoomControl: false,
          clickableIcons: false,
          gestureHandling: 'greedy',
        });
        /* The app's own zoom and satellite buttons: Google's bar was drawn under the sheet and
           its minus half was never on screen. */
        if (WG && WG.googleMap && WG.googleMap.controls) { WG.googleMap.controls(map, { zoom: true, satellite: true }); }
        var wrap = map.getDiv && map.getDiv().closest('.lt-stage');
        if (wrap) { wrap.classList.add('lt-stage--google'); }
      }

      /* The zoom buttons sit bottom-right, so the top of the map belongs to the chip. */
      if (!google && map.zoomControl) { map.zoomControl.setPosition('bottomright'); }

      /* The map is built before the sheet beside it has taken its width, so the first frame is
         measured against a container that is still growing. Re-measure, and fit again once the
         real size is in: without it a wide screen draws the city in a corner. */
      var remeasure = function () { try { map.invalidateSize(); } catch (e) {} };
      [150, 600, 1400, 2600].forEach(function (t) { setTimeout(remeasure, t); });
      window.addEventListener('load', remeasure);

      return adapter(map, google, cfg);
    });
  }

  // One interface over Google Maps and Leaflet.
  function adapter(map, google, cfg) {
    var route = null, pickupMark = null, dropoffMark = null, carMark = null, lastPts = null, lastFit = null;

    // A point as a latitude and a longitude.
    function ll(p) { return { lat: p[0], lng: p[1] }; }
    // A round map marker of one colour.
    function circle(fill, scale) {
      return {
        path: google.maps.SymbolPath.CIRCLE,
        scale: scale,
        fillColor: fill,
        fillOpacity: 1,
        strokeColor: '#ffffff',
        strokeWeight: 3,
      };
    }

    var api = {
      provider: google ? 'google' : 'leaflet',

      setRoute: function (pts) {
        lastPts = pts;
        if (route) { if (typeof route.setMap === 'function') { route.setMap(null); } else { map.removeLayer(route); } route = null; }
        if (!pts || pts.length < 2) { return; }
        var color = themeColor('--lt-primary', '#2fbfa0');
        if (google) {
          route = new google.maps.Polyline({ map: map, path: pts.map(ll), strokeColor: color, strokeWeight: 4, strokeOpacity: .95, zIndex: 300 });
        } else {
          route = L.polyline(pts, { color: color, weight: 4, opacity: .95, lineCap: 'round', smoothFactor: 0 }).addTo(map);
        }
      },

      /* The two ends of the trip are pins, like the ones on the request screen: blue where he
         gets in, red where he gets out. A dot over a photo of the desert says nothing. */
      setPickup: function (p) {
        var WG = window.WG || {};
        if (google) {
          var icon = WG.googleMap && WG.googleMap.pinUrl
            ? { url: WG.googleMap.pinUrl('#2563eb'), scaledSize: new google.maps.Size(31, 43), anchor: new google.maps.Point(15.5, 42) }
            : circle(themeColor('--lt-ok', '#34d399'), 8);
          pickupMark = pickupMark || new google.maps.Marker({ map: map, zIndex: 700, icon: icon });
          pickupMark.setPosition(ll(p));
        } else {
          pickupMark = pickupMark || L.marker(p, { icon: WG.map && WG.map.pin ? WG.map.pin('pickup', 'A') : L.divIcon({ className: '' }) }).addTo(map);
          pickupMark.setLatLng(p);
        }
      },

      setDropoff: function (p) {
        var WG = window.WG || {};
        if (google) {
          var icon = WG.googleMap && WG.googleMap.pinUrl
            ? { url: WG.googleMap.pinUrl('#dc2626'), scaledSize: new google.maps.Size(31, 43), anchor: new google.maps.Point(15.5, 42) }
            : circle(themeColor('--lt-danger', '#f87171'), 8);
          dropoffMark = dropoffMark || new google.maps.Marker({ map: map, zIndex: 700, icon: icon });
          dropoffMark.setPosition(ll(p));
        } else {
          dropoffMark = dropoffMark || L.marker(p, { icon: WG.map && WG.map.pin ? WG.map.pin('dropoff', 'B') : L.divIcon({ className: '' }) }).addTo(map);
          dropoffMark.setLatLng(p);
        }
      },

      setCar: function (p, heading) {
        var WG = window.WG || {};
        var icon = null;
        if (google) {
          icon = WG.googleMap && WG.googleMap.carIcon ? WG.googleMap.carIcon('online', heading || 0, cfg.carType || 'economy') : circle(themeColor('--lt-accent', '#f5b942'), 9);
          if (!carMark) {
            carMark = new google.maps.Marker({ map: map, zIndex: 800, icon: icon });
          }
          carMark.setPosition(ll(p));
          carMark.setIcon(icon);
        } else {
          icon = WG.map && WG.map.carIcon ? WG.map.carIcon('online', cfg.carType || 'economy') : null;
          if (!carMark) {
            carMark = icon
              ? L.marker(p, { icon: icon, keyboard: false, zIndexOffset: 800 }).addTo(map)
              : L.circleMarker(p, { radius: 9, color: '#fff', weight: 3, fillColor: themeColor('--lt-accent', '#f5b942'), fillOpacity: 1 }).addTo(map);
          }
          carMark.setLatLng(p);
        }
      },

      fit: function (pts) {
        if (!pts || !pts.length) { return; }
        lastFit = pts;
        var run = function () {
          if (google) {
            var b = new google.maps.LatLngBounds();
            lastFit.forEach(function (p) { b.extend(ll(p)); });
            map.fitBounds(b, 56);
          } else {
            try { map.invalidateSize(); } catch (e) {}
            map.fitBounds(lastFit, { padding: [56, 56] });
          }
        };
        run();
        setTimeout(run, 500);
        setTimeout(run, 1600);
      },

      /* The theme can flip while the map is open: restyle it and redraw the road in the new ink. */
      restyle: function () {
        if (google && map.setOptions) { map.setOptions({ styles: [] }); }
        if (lastPts) { api.setRoute(lastPts); }
      },

      center: function (p) {
        if (google) { map.setCenter(ll(p)); } else { map.setView(p); }
      },
    };

    return api;
  }

  // The map on the public share page.
  function publicMap(cfg) {
    var el = $(cfg.mapId);
    return window.ShareMap.init(el, { key: cfg.googleKey || '', center: cfg.center, zoom: cfg.zoom, basemap: (window.WG && WG.prefs && WG.prefs.val('mapType', 'roadmap') === 'hybrid') ? 'sat' : 'road' }).then(function (map) {
      var drew = false, car = null, from = null, to = null;
      return {
        provider: map.provider,
        setRoute: function (pts) {
          if (drew || !pts || pts.length < 2) { return; }
          drew = true;
          map.line(pts, { color: themeColor('--lt-primary', '#2fbfa0'), weight: 5 });
        },
        setPickup: function (p) {
          if (!from) { from = map.pin ? map.pin(p, { fill: '#2563eb' }) : map.dot(p, { fill: themeColor('--lt-ok', '#34d399'), radius: 9 }); }
        },
        setDropoff: function (p) {
          if (!to) { to = map.pin ? map.pin(p, { fill: '#dc2626' }) : map.dot(p, { fill: themeColor('--lt-danger', '#f87171'), radius: 9 }); }
        },
        setCar: function (p, heading) {
          if (map.car) {
            if (!car) { car = map.car(p, heading); return; }
            car.set(p, heading);
            return;
          }
          if (!car) { car = map.dot(p, { fill: themeColor('--lt-accent', '#f5b942'), stroke: '#0f1419', radius: 8 }); return; }
          car.set(p);
        },
        fit: function (pts) { map.fit(pts); },
        restyle: function () {},
        center: function () {},
      };
    });
  }

  /* The night road map the rider's booking screen uses, so tracking does not open on a bright hole. */
  // The dark style for the Google map.
  function darkStyles() {
    return [
      { elementType: 'geometry', stylers: [{ color: '#1b2a25' }] },
      { elementType: 'labels.text.fill', stylers: [{ color: '#c6d6cc' }] },
      { elementType: 'labels.text.stroke', stylers: [{ color: '#0c1714' }] },
      { featureType: 'administrative', elementType: 'geometry', stylers: [{ color: '#2a4a42' }] },
      { featureType: 'landscape.natural', elementType: 'geometry', stylers: [{ color: '#17251f' }] },
      { featureType: 'poi', elementType: 'geometry', stylers: [{ color: '#1c2f26' }] },
      { featureType: 'poi', elementType: 'labels.text.fill', stylers: [{ color: '#8fa89b' }] },
      { featureType: 'poi.park', elementType: 'geometry', stylers: [{ color: '#1b3625' }] },
      { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#3d4d47' }] },
      { featureType: 'road.arterial', elementType: 'geometry', stylers: [{ color: '#4c5d54' }] },
      { featureType: 'road.highway', elementType: 'geometry', stylers: [{ color: '#6d7d6a' }] },
      { featureType: 'road', elementType: 'labels.text.fill', stylers: [{ color: '#b7c8bd' }] },
      { featureType: 'transit', elementType: 'geometry', stylers: [{ color: '#22332d' }] },
      { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#132c34' }] },
      { featureType: 'water', elementType: 'labels.text.fill', stylers: [{ color: '#7ea4ad' }] },
    ];
  }

  /* --------------------------------------------------------------- drawing */

  // Paints the chip above the map.
  function paintChip(p) {
    var chip = $('ltChip');
    if (!chip) { return; }
    chip.dataset.state = p.stage;
    var state = $('ltChipState');
    var meta = $('ltChipMeta');
    if (state) { state.textContent = p.stage_label; }
    if (meta) { meta.textContent = chipMeta(p); }
  }

  // Paints the status line.
  function paintStatus(p) {
    var pill = $('ltStage');
    if (pill) { pill.textContent = p.stage_label; pill.dataset.s = p.stage; }

    var note = $('ltNote');
    if (note) {
      var text = p.stage_note || '';
      /* A rider sitting alone with no captain should hear how long, and that cancelling is free. */
      if (p.stage === 'searching' && Number(p.pending_minutes) >= 4) {
        text = tpl('مفيش كابتن قبل لحد دلوقتي، وبقالك :n دقيقة مستني. تقدر تلغي مجانًا وتجرب تاني.', { n: Number(p.pending_minutes) });
        note.classList.remove('lt-note--wait');
      } else {
        note.classList.toggle('lt-note--wait', p.stage === 'searching');
      }
      note.textContent = text;
    }
  }

  // Paints the captain's marker.
  function paintDriver(p) {
    var d = p.driver;
    var name = $('ltDriverName');
    var meta = $('ltDriverMeta');
    var call = $('ltCall');
    var initial = $('ltDriverInitial');

    if (!d) {
      if (name) { name.textContent = tr('بندوّر على كابتن'); }
      if (meta) { meta.textContent = tr('أول ما كابتن يقبل، بياناته تظهر هنا'); }
      if (call) { call.setAttribute('hidden', 'hidden'); }
      return;
    }

    if (name) { name.textContent = d.name || tr('الكابتن'); }
    if (initial) { initial.textContent = (d.name || '؟').trim().charAt(0); }
    if (meta) {
      var bits = [];
      if (d.vehicle) { bits.push(d.vehicle); }
      bits.push(d.live ? tr('موقعه متحدّث دلوقتي') : tr('موقع قديم'));
      meta.textContent = bits.join(' · ');
    }
    if (call) {
      if (d.phone) { call.setAttribute('href', 'tel:' + d.phone); call.removeAttribute('hidden'); }
      else { call.setAttribute('hidden', 'hidden'); }
    }
  }

  // Paints the pickup and destination markers.
  function paintBooking(p) {
    var r = p.ride;
    var set = function (id, value) { var el = $(id); if (el && value !== undefined && value !== null) { el.textContent = value; } };
    set('ltPickupName', r.pickup && r.pickup.name);
    set('ltDropoffName', r.dropoff && r.dropoff.name);
    set('ltCity', r.city_label);
    set('ltDistance', r.distance_km ? km(Number(r.distance_km)) : '—');
    set('ltFare', Number(r.fare_egp || 0).toFixed(2) + ' ' + tr('ج.م'));
    set('ltPayment', r.payment_label);
    set('ltType', r.type_label);
  }

  // Paints the steps of the ride.
  function paintSteps(p) {
    var list = $('ltSteps');
    if (!list || !p.steps) { return; }
    var html = '';
    p.steps.forEach(function (s) {
      html += '<li class="lt-step" data-state="' + s.state + '">'
        + '<span class="lt-step__dot" aria-hidden="true"></span>'
        + '<span class="lt-step__label">' + s.label + '</span>'
        + '<span class="lt-step__time">' + (s.time || '') + '</span>'
        + '</li>';
    });
    list.innerHTML = html;
  }

  // Paints every part of the map from the state.
  function paint(p, state) {
    paintChip(p);
    paintStatus(p);
    paintDriver(p);
    paintBooking(p);
    paintSteps(p);

    var stage = $('ltStageWrap');
    if (stage) { stage.dataset.state = p.stage; }

    var map = state.map;
    if (map && p.ride) {
      if (p.ride.pickup && p.ride.pickup.lat !== null) { map.setPickup([p.ride.pickup.lat, p.ride.pickup.lng]); }
      if (p.ride.dropoff && p.ride.dropoff.lat !== null) { map.setDropoff([p.ride.dropoff.lat, p.ride.dropoff.lng]); }
      if (p.driver && p.driver.lat !== null && p.driver.lat !== undefined) { map.setCar([p.driver.lat, p.driver.lng], p.driver.heading); }

      if (!state.fitted && p.ride.pickup && p.ride.pickup.lat !== null && p.ride.dropoff && p.ride.dropoff.lat !== null) {
        var pts = [[p.ride.pickup.lat, p.ride.pickup.lng], [p.ride.dropoff.lat, p.ride.dropoff.lng]];
        if (p.driver && p.driver.lat !== null && p.driver.lat !== undefined) { pts.push([p.driver.lat, p.driver.lng]); }
        map.fit(pts);
        state.fitted = true;
      }
    }

    /* The share page carries the whole trip's road in the payload; the rider's screen asks the
       leg endpoint, because his line follows the captain rather than the whole trip. */
    if (map && p.route) { map.setRoute(p.route); }
  }

  /* ------------------------------------------------------------------ init */
  // Starts the map and the refresh loop.
  function init(cfg) {
    var el = $(cfg.mapId);
    if (!el) { return; }

    var state = { map: null, payload: null, fitted: false, timer: null, leg: null, stopped: !!cfg.done, reloaded: false };

    var build = cfg.mode === 'public' ? publicMap(cfg) : appMap(cfg);

    build.then(function (map) {
      state.map = map;
      /* The credit line names the map that actually drew: it read «Esri» over a Google map. */
      var credit = $('ltCredit');
      if (credit) {
        var name = map && map.provider === 'google' ? 'Google' : (map && map.provider === 'esri' ? 'Esri' : '');
        if (name) { credit.textContent = (credit.textContent.indexOf(':') > -1 ? credit.textContent.split(':')[0] + ':' : '') + ' ' + name; }
      }
      if (cfg.initial) { paint(cfg.initial, state); }

      new MutationObserver(function () { map.restyle(); })
        .observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

      if (state.stopped) { return; }

      tick();
      state.timer = setInterval(tick, cfg.pollMs || 5000);
      document.addEventListener('visibilitychange', function () { if (!document.hidden) { tick(); } });
    }).catch(function (err) {
      try { console.error('[WayGo] live tracking map failed', err); } catch (e) {}
    });

    // Fetches JSON and never throws.
    function fetchJson(url) {
      return fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .catch(function () { return null; });
    }

    // The refresh loop: fetches the state and repaints.
    function tick() {
      if (document.hidden) { return; }
      fetchJson(cfg.dataUrl).then(function (p) {
        if (!p || !p.stage) { return; }
        state.payload = p;
        paint(p, state);

        if (p.stage === 'completed' || p.stage === 'cancelled') {
          if (state.timer) { clearInterval(state.timer); state.timer = null; }
          state.stopped = true;
          /* The rider's screen is server-rendered for the finished state (rating, receipt); the
             share page just keeps showing the last thing that happened. */
          if (cfg.reloadOnDone && !state.reloaded) {
            state.reloaded = true;
            setTimeout(function () { location.reload(); }, 1200);
          }
          return;
        }

        if (cfg.legUrl) { legTick(p); }
      });
    }

    /* The road under the car: re-ask when the captain has actually moved, not on every poll. */
    // Fetches the road of the current leg once the car has moved.
    function legTick(p) {
      var d = p.driver;
      var moved = 9999;
      if (d && d.lat !== null && d.lat !== undefined && state.leg && state.leg.lat !== null) {
        var R = Math.PI / 180;
        var dl = (d.lat - state.leg.lat) * R, dg = (d.lng - state.leg.lng) * R;
        var a = Math.sin(dl / 2) ** 2 + Math.cos(state.leg.lat * R) * Math.cos(d.lat * R) * Math.sin(dg / 2) ** 2;
        moved = 12742000 * Math.asin(Math.sqrt(a));
      }
      if (state.leg && moved < 150 && Date.now() - state.leg.t < 60000) { return; }

      fetchJson(cfg.legUrl).then(function (r) {
        state.leg = { t: Date.now(), lat: d && d.lat !== null ? d.lat : null, lng: d && d.lng !== null ? d.lng : null };
        if (!r || !r.ok || !r.geometry || !r.geometry.coordinates) { return; }
        /* GeoJSON is [lng, lat]; the map adapter takes [lat, lng]. */
        var pts = r.geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
        state.map.setRoute(pts);
      });
    }
  }

  return { init: init, chipMeta: chipMeta };
})();
