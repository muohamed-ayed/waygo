{{-- Floating chat assistant (passenger and captain pages). --}}
<button type="button" class="wg-assist-fab" id="assistFab" aria-label="{{ __('مساعد WAYGO') }}"><i class="fa-solid fa-message"></i></button>
<div class="wg-assist d-none" id="assistPanel" role="dialog" aria-label="مساعد WAYGO">
  <div class="wg-assist-head"><div><span class="wg-assist-av"><i class="fa-solid fa-wand-magic-sparkles"></i></span><div><b>{{ __('مساعد WAYGO') }}</b><small class="d-block wg-muted"><span class="wg-live"></span> يعرف الوادي الجديد · عربي وإنجليزي</small></div></div><button type="button" class="btn-close" id="assistClose" aria-label="إغلاق"></button></div>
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
    <button class="wg-assist-cam" id="assistCam" type="button" aria-label="{{ __('صورة من الكاميرا') }}" title="{{ __('صورة من الكاميرا') }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 8.5h2.6l1.4-2h8l1.4 2H20a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.4"/></svg></button>
    <input class="wg-assist-file" id="assistShot" type="file" accept="image/*" capture="environment" tabindex="-1" aria-hidden="true">
    <button class="wg-assist-mic" id="assistMic" type="button" aria-label="{{ __('تسجيل صوتي') }}" title="{{ __('تسجيل صوتي') }}"><svg class="i-mic" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11.5a6.5 6.5 0 0 0 13 0"/><path d="M12 18.5v2.5"/></svg><svg class="i-stop" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="7" y="7" width="10" height="10" rx="2.5" fill="currentColor"/></svg></button>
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
  .wg-assist-cam { flex: 0 0 44px; width: 44px; height: 44px; border-radius: 12px; border: 1px solid var(--line, #2a3a33); background: transparent; color: inherit; display: grid; place-items: center; padding: 0; }
  .wg-assist-file { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
  .wg-assist-place b { white-space: normal; overflow: visible; line-height: 1.35; }
  .wg-assist-place { align-items: flex-start; }
  .wg-assist-filed { display: flex; flex-direction: column; align-items: flex-start; gap: .45rem; }
  .wg-assist-filed-tag { display: inline-flex; align-items: center; gap: .3rem; padding: .12rem .5rem; border-radius: 999px; background: var(--surface-3); font-size: .74rem; color: var(--muted); }
  .wg-assist-photo { display: block; max-width: 100%; max-height: 240px; width: auto; border-radius: 12px; margin-top: .45rem; }
  .wg-assist-mic { flex: 0 0 44px; width: 44px; height: 44px; border-radius: 12px; border: 1px solid var(--line, #2a3a33); background: transparent; color: inherit; display: grid; place-items: center; padding: 0; }
  .wg-assist-mic svg { grid-area: 1 / 1; }
  .wg-assist-mic .i-stop { display: none; }
  .wg-assist-mic.rec .i-mic { display: none; }
  .wg-assist-mic.rec .i-stop { display: block; }
  .wg-assist-mic.rec { border-color: #d64545; color: #d64545; animation: wgMicPulse 1.1s ease-out infinite; }
  @keyframes wgMicPulse { 0% { box-shadow: 0 0 0 0 rgba(214,69,69,.45); } 70% { box-shadow: 0 0 0 8px rgba(214,69,69,0); } 100% { box-shadow: 0 0 0 0 rgba(214,69,69,0); } }
  .wg-assist-audio { display: block; width: 100%; height: 34px; margin-top: .45rem; }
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
  /* One position for the whole panel. The distance printed on a card and the distance on the route
     drawn under it are the same trip, so they must be measured from the same point: two different
     origins made the card read 2.0 km and the route 1.65 km for one station. */
  let hereCache = null, hereTried = false;
  const here = () => new Promise((res) => {
    if (window.WG_HERE) return res(window.WG_HERE);
    if (typeof window.__wgHere === 'function') { const live = window.__wgHere(); if (live) return res(live); }
    if (hereCache) return res(hereCache);
    if (!navigator.geolocation || hereTried) return res(null);
    hereTried = true;
    navigator.geolocation.getCurrentPosition((g) => { hereCache = { lat: g.coords.latitude, lng: g.coords.longitude }; res(hereCache); }, () => res(null), { timeout: 7000, maximumAge: 60000 });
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
      box.innerHTML = '<div class="wg-assist-map" id="assistRouteMap" data-map="google"></div><div class="small wg-muted mt-1" id="assistRouteNote"></div>';
      log.appendChild(box);
    }
    log.querySelectorAll('.wg-assist-place.on').forEach((c) => c.classList.remove('on'));
    card.classList.add('on');
    const note = box.querySelector('#assistRouteNote');
    note.textContent = @json(__('بجيب الطريق…'));
    scroll();
    if (!rhere) rhere = await here();
    /* No governorate fit and no place dots in a preview: the map must open where the route is.
       The zones layer fits the whole governorate on creation, which left the preview as a wide
       dark sketch with no imagery and the route as a speck. */
    if (!rmap) rmap = WG.map.create('assistRouteMap', { zoom: 14, zones: false, places: false });
    /* The card is laid out a frame after it is appended, so on the first pass Leaflet measures a
       box with no height and asks for no tiles: the preview came out as bare land and a line.
       Measure again once the box has its height, then ask every layer to redraw. */
    const fit = () => { try { rmap.invalidateSize(); rmap.eachLayer((l) => { if (typeof l.redraw === 'function') l.redraw(); }); } catch (e) {} };
    setTimeout(fit, 80); setTimeout(fit, 320);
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
        /* The seeded photographs stop at z14 and Esri's ground at z14 is soft, which reads as a
           blurred map. Online the preview opens at z16, where the imagery actually resolves; offline
           it stays on the photographs we ship, at their own limit. */
        const floor = navigator.onLine === false ? 13 : 16;
        if (rmap.getZoom() < floor) rmap.setZoom(floor);
        note.textContent = WG.units.km(d.distance_km) + (d.duration_min ? ' · ≈ ' + WG.fmt.digits(Math.round(d.duration_min)) + ' ' + @json(__('دقيقة')) : '') + ' · ' + @json(__('من موقعك')) + ' · ' + p.name;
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
      const dist = p.distance_m == null ? @json(__('نقطة على الخط'))
        : (p.distance_m < 1000 ? WG.fmt.digits(p.distance_m) + ' ' + @json(app()->getLocale() === 'en' ? 'm' : 'م') : WG.fmt.digits((p.distance_m / 1000).toFixed(1)) + ' ' + @json(__('كم')));
      const a = document.createElement('button'); a.type = 'button'; a.className = 'wg-assist-place';
      a.innerHTML = '<span class="ic"><i class="fa-solid fa-location-dot"></i></span><span class="tx"><b></b><small></small></span><span class="go"><i class="fa-solid fa-route"></i></span>';
      a.querySelector('b').textContent = p.name;
      a.querySelector('small').textContent = dist + (p.open === true ? ' · ' + @json(__('مفتوح الآن')) : p.open === false ? ' · ' + @json(__('مغلق الآن')) : '') + (p.rating ? ' · ★ ' + WG.fmt.digits(p.rating) : '');
      a.addEventListener('click', () => showRoute(p, a));
      box.appendChild(a);
    });
    log.appendChild(box); scroll();
  };
  /* When the assistant does not cover what he asked, the answer ends with one button that takes
     the question itself into the Support form, so nothing has to be retyped and a human reads
     his own words. */
  const SUPPORT = @json(route('support.index'));
  /* A complaint is filed here, inside the conversation. The assistant keeps his own words and the
     photo he already sent, and binds the report to the ride that is running, so admin opens a
     report with the trip and the captain on it instead of a loose message. */
  const RIDE_ID = @json($rideJs['id'] ?? null);
  let lastPhoto = null;
  const COMPLAINT = /(شكو|بلاغ|ببلّغ|ببلغ|أشتكي|اشتكي|بشتكي|شاكي|مشكلة|مشكله|عطل|عطلان|مكسور|مكسورة|كاوتش|إطار|اطار|عجلة|ريحة|قذر|وسخ|مش نظيف|غلط في الحساب|خصم|زود علي|زود على|سحب مني|اتأخر|اتاخر|مش محترم|بيتكلم|تحرش|ضايقني|مضايق|زعق|دخن|سواقة|بسرعة|عكس الاتجاه|العداد|مش شغال|واقف يستنى)/;
  const supportButton = (box, question) => {
    const a = document.createElement('a');
    a.className = 'wg-btn-soft w-100 mt-2';
    a.href = SUPPORT + '?category=app&subject=' + encodeURIComponent(question.slice(0, 110)) + '&message=' + encodeURIComponent(question);
    a.textContent = @json(__('كلّم الدعم'));
    box.appendChild(a);
    scroll();
  };
  /* Which category the words point at. The server keeps the same keys, so a human sorts the queue
     by what actually happened rather than by a default. */
  const categoryOf = (t) => {
    if (/(حساب|أجرة|اجرة|دفع|دفعت|فلوس|خصم|زود|سحب|كاش|فكة)/.test(t)) return 'fare';
    if (/(كابتن|سواق|سواقة|عربية|توك توك|ميكروباص|بيتكلم|زعق|دخن|تحرش|ضايقني|مضايق)/.test(t)) return 'captain';
    if (/(ضاعت|نسيت|تليفوني|موبايلي|شنطة|حاجتي|ساب|فات|مش لاقي)/.test(t)) return 'lost';
    if (/(تطبيق|برنامج|الموقع|الصفحة|مش شغال|بيقفل|بيهنج|الخريطة)/.test(t)) return 'app';
    return 'other';
  };
  /* Filing it: one line back with its number, and whether it could be tied to a ride. */
  const fileComplaint = async (text) => {
    const wait = typing();
    const body = { message: text, category: categoryOf(text) };
    if (RIDE_ID) body.ride_id = RIDE_ID;
    if (lastPhoto) body.photo = lastPhoto;
    const r = await WG.api(@json(route('assistant.complaint')), { method: 'POST', body });
    wait.remove();
    const msg = document.createElement('div');
    msg.className = 'wg-assist-msg bot';
    const card = document.createElement('div');
    card.className = 'wg-assist-filed';
    if (!r.ok) {
      card.textContent = (r.data && r.data.message) || @json(__('تعذر تسجيل البلاغ دلوقتي، حاول تاني بعد شوية.'));
      msg.appendChild(card); log.appendChild(msg); scroll(); return;
    }
    const n = WG.fmt.digits(String(r.data.number));
    card.textContent = r.data.ride
      ? @json(__('سجّلت بلاغك رقم ')) + '#' + n + @json(__(' على رحلتك الجارية')) + (r.data.captain ? @json(__(' مع الكابتن ')) + r.data.captain : '') + @json(__('. الإدارة هتراجعه وترد عليك هنا.'))
      : @json(__('سجّلت بلاغك رقم ')) + '#' + n + @json(__(' من غير ربطه برحلة، لأن مفيش رحلة جارية على حسابك. الإدارة هتراجعه وترد عليك هنا.'));
    if (r.data.photo) {
      const tag = document.createElement('span');
      tag.className = 'wg-assist-filed-tag';
      tag.textContent = @json(__('معاها الصورة اللي بعتها'));
      card.appendChild(tag);
    }
    msg.appendChild(card); log.appendChild(msg); scroll();
  };
  /* The line's own page, as a button: the address never appears in the conversation. */
  const lineButton = (box, url) => {
    const a = document.createElement('a');
    a.className = 'wg-btn-primary w-100 mt-2';
    a.href = url;
    a.textContent = @json(__('افتح الخط وأحجز'));
    box.appendChild(a);
    scroll();
  };
  const ask = async (text) => {
    text = (text || '').trim(); if (!text) return;
    bubble(text, 'me'); input.value = '';
    const wait = typing();
    const body = { message: text, history: history.slice(-6) };
    /* The rider's own position, from the same source the route uses, so the card and the route
       under it are measured from one point instead of two. */
    const at = await here();
    if (at && at.lat != null && at.lng != null) { body.lat = at.lat; body.lng = at.lng; }
    const r = await WG.api(@json(route('assistant.ask')), { method: 'POST', body });
    wait.remove();
    if (!r.ok) { bubble((r.data && r.data.reply) || r.message || @json(__('تعذر الوصول للمساعد الآن، حاول مرة أخرى.')), 'bot'); return; }
    const reply = (r.data.places && r.data.places.length) ? r.data.reply.split('\n')[0] : r.data.reply;
    /* A complaint is answered by filing it. When the assistant has nothing of its own to add, the
       "I do not know" line is not printed at all: a rider who just reported a broken car should not
       be told the question was not understood. */
    const complaint = COMPLAINT.test(text);
    const said = (complaint && r.data.no_answer) ? null : bubble(reply, 'bot');
    if (complaint) fileComplaint(text);
    else if (r.data.no_answer) supportButton(said, text);
    if (said && r.data.link) lineButton(said, r.data.link);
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
        const b = bubble(m.text, m.role === 'user' ? 'me' : 'bot');
        if (m.media && m.media.url) {
          if (m.media.kind === 'audio') {
            const a = document.createElement('audio');
            a.controls = true; a.preload = 'metadata'; a.className = 'wg-assist-audio'; a.src = m.media.url;
            b.appendChild(a);
          } else {
            const im = document.createElement('img');
            im.className = 'wg-assist-photo'; im.src = m.media.url; im.alt = '';
            b.appendChild(im);
          }
        }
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

  /* Voice: the browser's own speech recognition turns what he says into the question, and the
     transcript goes through the same ask() as typing. When the device cannot transcribe (no
     permission, no speech service, no support), the recording itself is uploaded and kept with
     the conversation instead of being thrown away. */
  const mic = document.getElementById('assistMic');
  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  const VOICE_LANG = @json(app()->getLocale() === 'en' ? 'en-US' : 'ar-EG');
  let recog = null, rec = null, chunks = [], recTimer = null, recStart = 0, falling = false;
  const micSet = (state) => {
    mic.classList.toggle('rec', state === 'rec');
    mic.setAttribute('aria-label', state === 'rec' ? @json(__('إيقاف التسجيل')) : @json(__('تسجيل صوتي')));
  };
  const stopRecog = () => { if (recog) { try { recog.abort(); } catch (e) {} recog = null; } micSet('idle'); };

  const listen = () => {
    falling = false;
    let said = '';
    recog = new SR();
    recog.lang = VOICE_LANG;
    recog.interimResults = true;
    recog.continuous = false;
    recog.maxAlternatives = 1;
    recog.onresult = (ev) => {
      let live = '';
      for (let i = ev.resultIndex; i < ev.results.length; i++) {
        const t = ev.results[i][0].transcript;
        if (ev.results[i].isFinal) said += t + ' '; else live += t;
      }
      input.value = (said + live).trim();
    };
    recog.onerror = (ev) => {
      micSet('idle');
      if (ev.error === 'no-speech') { bubble(@json(__('مس معايا صوت. اضغط المايك واتكلم تاني.')), 'bot'); return; }
      if (ev.error === 'aborted') return;
      falling = true;
      record();
    };
    recog.onend = () => {
      micSet('idle');
      recog = null;
      if (falling) return;
      const text = input.value.trim();
      if (text) ask(text);
    };
    micSet('rec');
    try { recog.start(); } catch (e) { micSet('idle'); record(); }
  };

  const sendVoice = async (blob, secs) => {
    const ext = blob.type.indexOf('ogg') >= 0 ? 'ogg' : (blob.type.indexOf('mp4') >= 0 ? 'm4a' : 'webm');
    const fd = new FormData();
    fd.append('audio', blob, 'voice.' + ext);
    fd.append('seconds', String(secs));
    const mine = bubble(@json(__('رسالة صوتية')) + ' · ' + WG.fmt.digits(secs) + ' ' + @json(__('ثانية')), 'me');
    const wait = typing();
    let res, data = null;
    try {
      res = await fetch(@json(route('assistant.voice')), { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': WG.csrf() }, body: fd });
      data = await res.json();
    } catch (e) { res = null; }
    wait.remove();
    if (!res || !res.ok || !data) {
      bubble((data && data.reply) || @json(__('تعذر رفع التسجيل، جرّب تاني.')), 'bot');
      return;
    }
    const player = document.createElement('audio');
    player.controls = true;
    player.className = 'wg-assist-audio';
    player.src = data.audio.url;
    mine.appendChild(player);
    scroll();
    bubble(data.reply, 'bot');
  };

  const record = async () => {
    if (!navigator.mediaDevices || !window.MediaRecorder) {
      bubble(@json(__('المتصفح ده مش بيدعم تسجيل الصوت. اكتب سؤالك وأنا أجاوبك.')), 'bot');
      return;
    }
    let stream;
    try { stream = await navigator.mediaDevices.getUserMedia({ audio: true }); }
    catch (e) { bubble(@json(__('محتاج إذن المايك عشان أسجل صوتك. اسمح بالمايك من إعدادات المتصفح وجرّب تاني.')), 'bot'); return; }
    chunks = [];
    rec = new MediaRecorder(stream);
    rec.ondataavailable = (ev) => { if (ev.data && ev.data.size) chunks.push(ev.data); };
    rec.onstop = async () => {
      stream.getTracks().forEach((t) => t.stop());
      clearTimeout(recTimer);
      micSet('idle');
      const secs = Math.max(1, Math.round((Date.now() - recStart) / 1000));
      const blob = new Blob(chunks, { type: rec.mimeType || 'audio/webm' });
      rec = null;
      await sendVoice(blob, secs);
    };
    rec.start();
    recStart = Date.now();
    micSet('rec');
    recTimer = setTimeout(() => { if (rec && rec.state === 'recording') rec.stop(); }, 60000);
  };

  /* Camera: a photo goes up the same way a voice note does and stays in the conversation. No
     image understanding is pretended: the reply says what it can and cannot do with it. */
  const cam = document.getElementById('assistCam');
  const shot = document.getElementById('assistShot');
  cam.addEventListener('click', () => { shot.value = ''; shot.click(); });
  shot.addEventListener('change', async () => {
    const file = shot.files && shot.files[0];
    if (!file) return;
    const mine = bubble(@json(__('صورة')), 'me');
    const thumb = document.createElement('img');
    thumb.className = 'wg-assist-photo';
    thumb.src = URL.createObjectURL(file);
    mine.appendChild(thumb);
    scroll();
    const fd = new FormData();
    fd.append('photo', file, file.name || 'photo.jpg');
    const wait = typing();
    let res, data = null;
    try {
      res = await fetch(@json(route('assistant.photo')), { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': WG.csrf() }, body: fd });
      data = await res.json();
    } catch (e) { res = null; }
    wait.remove();
    if (!res || !res.ok || !data) { bubble((data && data.reply) || @json(__('تعذر رفع الصورة، جرّب تاني.')), 'bot'); return; }
    if (data.photo && data.photo.url) lastPhoto = decodeURIComponent(String(data.photo.url).split('/').pop());
    bubble(data.reply, 'bot');
  });

  mic.addEventListener('click', () => {
    if (rec && rec.state === 'recording') { rec.stop(); return; }
    if (recog) { stopRecog(); return; }
    if (SR) listen(); else record();
  });
});
</script>
