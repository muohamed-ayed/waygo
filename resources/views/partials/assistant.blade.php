{{-- Floating chat assistant (passenger and captain pages). --}}
<button type="button" class="wg-assist-fab" id="assistFab" aria-label="{{ __('مساعد WAYGO') }}"><i class="fa-solid fa-message"></i></button>
<div class="wg-assist d-none" id="assistPanel" role="dialog" aria-label="WAYGO assistant">
  <div class="wg-assist-head"><div><span class="wg-assist-av"><i class="fa-solid fa-wand-magic-sparkles"></i></span><div><b>{{ __('مساعد WAYGO') }}</b><small class="d-block wg-muted"><span class="wg-live"></span> يعرف الوادي الجديد · عربي وإنجليزي</small></div></div><button type="button" class="btn-close" id="assistClose" aria-label="Close"></button></div>
  <div class="wg-assist-log" id="assistLog"></div>
  <div class="wg-assist-chips" id="assistChips">
    @if(auth()->user()->role === 'driver')
      <button type="button">{{ __('كيف أرفع أرباحي؟') }}</button><button type="button">{{ __('أقرب محطة وقود') }}</button><button type="button">{{ __('أقرب صيدلية') }}</button><button type="button">{{ __('أرقام الطوارئ') }}</button>
    @else
      {{-- The four the empty state starts with: each one has a real answer behind it. --}}
      <button type="button">عايز آكل</button><button type="button">مستشفى قريب</button><button type="button">أقرب بنزينة</button><button type="button">الأجرة للخارجة</button>
    @endif
  </div>
  <form class="wg-assist-form" id="assistForm" autocomplete="off">
    <input id="assistInput" class="form-control" maxlength="600" placeholder="اكتب سؤالك...">
    <button class="wg-btn-primary" type="submit"><i class="fa-solid fa-paper-plane"></i></button>
  </form>
</div>
<style>
  /* The tier row inside the conversation: three prices he can compare, then one way forward. */
  .wg-assist-tiers { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .5rem; }
  .wg-assist-tier { flex: 1 1 30%; min-width: 96px; border: 1px solid var(--line, #2a3a33); background: transparent; border-radius: 12px; padding: .45rem .5rem; text-align: center; color: inherit; }
  .wg-assist-tier b { display: block; font-size: .82rem; }
  .wg-assist-tier span { display: block; font-size: .78rem; opacity: .8; margin-top: .1rem; }
  .wg-assist-tier.on { border-color: #c9a227; box-shadow: inset 0 0 0 1px #c9a227; }
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const fab = document.getElementById('assistFab'), panel = document.getElementById('assistPanel'), log = document.getElementById('assistLog'), input = document.getElementById('assistInput');
  const history = [];
  const scroll = () => { log.scrollTop = log.scrollHeight; };
  const fmt = (el, t) => { t.replace(/^\s*[-*] /gm, '• ').split(/\*\*(.+?)\*\*/g).forEach((part, i) => { if (!part) return; if (i % 2) { const b = document.createElement('strong'); b.textContent = part; el.appendChild(b); } else { el.appendChild(document.createTextNode(part.replace(/\*\*/g, ''))); } }); };
  const bubble = (text, who) => { const d = document.createElement('div'); d.className = 'wg-assist-msg ' + who; fmt(d, String(text)); log.appendChild(d); scroll(); return d; };
  const typing = () => { const d = document.createElement('div'); d.className = 'wg-assist-msg bot wait'; d.innerHTML = '<span class="wg-typing"><i></i><i></i><i></i></span>'; log.appendChild(d); scroll(); return d; };
  // A place card draws the route inside the panel. Nothing hands him off to another app or
  // another page: the map, the line and the distance all stay in the conversation.
  let rmap = null, rline = null, rhere = null, rmarks = [];
  const here = () => new Promise((res) => {
    if (window.WG_HERE) return res(window.WG_HERE);
    if (!navigator.geolocation) return res(null);
    navigator.geolocation.getCurrentPosition((g) => res({ lat: g.coords.latitude, lng: g.coords.longitude }), () => res(null), { timeout: 7000 });
  });
  const pin = (ll, label, color) => {
    const m = L.circleMarker([ll.lat, ll.lng], { radius: 6, color: color, fillColor: color, fillOpacity: 1, weight: 2 }).addTo(rmap);
    if (label) m.bindPopup(label);
    return m;
  };
  /* Handing a place over: the three cars he named, priced from the same quote the map used,
     then the normal booking screen with that destination and that car already chosen. The chat
     itself never books anything. */
  const BOOK = @json(route('rides.index'));
  const TIERS = [['economy', @json(__('اقتصادي'))], ['comfort', @json(__('مريح'))], ['motorcycle', @json(__('سكوتر'))]];
  const showTiers = (box, p, fares) => {
    const old = box.querySelector('.wg-assist-tiers'); if (old) old.remove();
    const wrap = document.createElement('div'); wrap.className = 'wg-assist-tiers';
    let picked = 'economy';
    const go = document.createElement('a'); go.className = 'wg-btn-primary w-100 mt-2'; go.textContent = @json(__('كمّل الحجز'));
    const sync = () => { go.href = BOOK + '?dest=' + encodeURIComponent(p.lat + ',' + p.lng + ',' + p.name) + '&type=' + picked; };
    TIERS.forEach(([key, label]) => {
      if (fares[key] == null) return;
      const b = document.createElement('button'); b.type = 'button';
      b.className = 'wg-assist-tier' + (key === 'economy' ? ' on' : '');
      const n = document.createElement('b'); n.textContent = label;
      const v = document.createElement('span'); v.textContent = WG.fmt.egp(fares[key]) + ' ' + @json(__('ج.م'));
      b.appendChild(n); b.appendChild(v);
      b.addEventListener('click', () => { picked = key; wrap.querySelectorAll('.wg-assist-tier').forEach((x) => x.classList.toggle('on', x === b)); sync(); });
      wrap.appendChild(b);
    });
    wrap.appendChild(go); sync();
    box.appendChild(wrap); scroll();
  };
  const showRoute = async (p, card) => {
    let box = log.querySelector('.wg-assist-route');
    if (!box) {
      box = document.createElement('div'); box.className = 'wg-assist-route';
      box.innerHTML = '<div class="wg-assist-map" id="assistRouteMap"></div><div class="small wg-muted mt-1" id="assistRouteNote"></div>';
      log.appendChild(box);
    }
    log.querySelectorAll('.wg-assist-place.on').forEach((c) => c.classList.remove('on'));
    card.classList.add('on');
    const note = box.querySelector('#assistRouteNote');
    note.textContent = @json(__('بجيب الطريق…'));
    scroll();
    if (!rhere) rhere = await here();
    if (!rmap) rmap = WG.map.create('assistRouteMap', { zoom: 12 });
    setTimeout(() => rmap.invalidateSize(), 80);
    if (rline) { rline = WG.route.clear(rmap, rline); rline = null; }
    rmarks.forEach((m) => rmap.removeLayer(m)); rmarks = [];
    const target = { lat: p.lat, lng: p.lng };
    if (!rhere) {
      rmap.setView([p.lat, p.lng], 14);
      rmarks.push(pin(target, p.name, '#c9a227'));
      note.textContent = @json(__('موقعك مش متاح دلوقتي، دي خريطة المكان نفسه.'));
      return;
    }
    rmarks.push(pin(rhere, @json(__('موقعك')), '#2f6f4f'));
    rmarks.push(pin(target, p.name, '#c9a227'));
    let est = {};
    try {
      const r = await WG.route.estimate(rhere, target);
      const d = (r && r.data) || {};
      est = d;
      if (r.ok && d.geometry) {
        rline = WG.route.draw(rmap, d.geometry);
        rmap.fitBounds(rline.getBounds().pad(0.2));
        note.textContent = WG.units.km(d.distance_km) + (d.duration_min ? ' · ≈ ' + Math.round(d.duration_min) + ' ' + @json(__('دقيقة')) : '') + ' · ' + @json(__('من موقعك')) + ' · ' + p.name;
      } else {
        rmap.fitBounds([[rhere.lat, rhere.lng], [p.lat, p.lng]], { padding: [28, 28] });
        note.textContent = @json(__('تعذر رسم الطريق دلوقتي، بس المسافة بينك وبين المكان على الخريطة.'));
      }
    } catch (e) {
      rmap.fitBounds([[rhere.lat, rhere.lng], [p.lat, p.lng]], { padding: [28, 28] });
      note.textContent = @json(__('تعذر رسم الطريق دلوقتي، بس المسافة بينك وبين المكان على الخريطة.'));
    }
    if (est.fares) showTiers(box, p, est.fares);
    scroll();
  };
  const cards = (places) => {
    const box = document.createElement('div'); box.className = 'wg-assist-places';
    places.forEach((p) => {
      const dist = p.distance_m < 1000 ? p.distance_m + ' ' + @json(app()->getLocale() === 'en' ? 'm' : 'م') : (p.distance_m / 1000).toFixed(1) + ' ' + @json(__('كم'));
      const a = document.createElement('button'); a.type = 'button'; a.className = 'wg-assist-place';
      a.innerHTML = '<span class="ic"><i class="fa-solid fa-location-dot"></i></span><span class="tx"><b></b><small></small></span><span class="go"><i class="fa-solid fa-route"></i></span>';
      a.querySelector('b').textContent = p.name;
      a.querySelector('small').textContent = dist + (p.open === true ? ' · ' + @json(__('مفتوح الآن')) : p.open === false ? ' · ' + @json(__('مغلق الآن')) : '') + (p.rating ? ' · ★ ' + p.rating : '');
      a.addEventListener('click', () => showRoute(p, a));
      box.appendChild(a);
    });
    log.appendChild(box); scroll();
  };
  const ask = async (text) => {
    text = (text || '').trim(); if (!text) return;
    bubble(text, 'me'); input.value = '';
    const wait = typing();
    const body = { message: text, history: history.slice(-6) };
    if (window.WG_HERE) { body.lat = window.WG_HERE.lat; body.lng = window.WG_HERE.lng; }
    const r = await WG.api(@json(route('assistant.ask')), { method: 'POST', body });
    wait.remove();
    if (!r.ok) { bubble(@json(__('تعذر الوصول للمساعد الآن، حاول مرة أخرى.')), 'bot'); return; }
    const reply = (r.data.places && r.data.places.length) ? r.data.reply.split('\n')[0] : r.data.reply;
    bubble(reply, 'bot');
    if (r.data.places && r.data.places.length) cards(r.data.places);
    history.push({ role: 'user', text }, { role: 'assistant', text: r.data.reply });
  };
  /* The record: on the first open the panel asks for the conversation so far and rebuilds it,
     so closing the app does not lose what he asked. */
  let loaded = false;
  const restore = async () => {
    if (loaded) return; loaded = true;
    try {
      const r = await WG.api(@json(route('assistant.history')));
      const msgs = (r.ok && r.data.messages) ? r.data.messages : [];
      if (!msgs.length) return false;
      msgs.forEach((m) => {
        bubble(m.text, m.role === 'user' ? 'me' : 'bot');
        if (m.role === 'assistant' && m.places && m.places.length) cards(m.places);
      });
      msgs.slice(-6).forEach((m) => history.push({ role: m.role, text: m.text }));
      return true;
    } catch (e) { return false; }
  };
  fab.addEventListener('click', async () => {
    panel.classList.toggle('d-none');
    if (panel.classList.contains('d-none')) return;
    if (!log.children.length) {
      const had = await restore();
      if (!had) bubble(@json(app()->getLocale() === 'en' ? 'Hi! Ask me about New Valley, places near you, fares or safety.' : 'أهلاً بيك! اسألني عن الوادي الجديد، أقرب صيدلية أو مطعم، الأجرة، أو أي حاجة في رحلتك.'), 'bot');
    }
    input.focus();
  });
  document.getElementById('assistClose').addEventListener('click', () => panel.classList.add('d-none'));
  document.getElementById('assistForm').addEventListener('submit', (e) => { e.preventDefault(); ask(input.value); });
  document.getElementById('assistChips').addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) ask(b.textContent); });
});
</script>
