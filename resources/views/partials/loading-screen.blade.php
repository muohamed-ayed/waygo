{{-- The app's own loading screen: the reference splash, in CSS and inline SVG.
     A deep green page, a white palm that grows out of the ground, then "Way Go" arriving under it.
     It sits at the top of the body so it paints before anything else, and it leaves the moment the
     page is ready, or after 1.4s at the latest. An in-app navigation or a form submit brings it
     back, so a slow page never looks like a dead click. A page that should never show it opts out
     with @section('no-loader').

     The palm is one traced outline, not a drawing of strokes: at 20px it still reads as a palm and
     at 300px it is sharp, because it is vector, and it costs no request because it is inline. --}}
<style id="wg-loader-css">
/* The screen follows the theme it opens in: the head script has already put data-theme
   on <html> before this paints, so a light session never gets a dark flash.
   Dark is the reference: deep green top to a lighter green at the foot of the palm.
   Light is the same screen on the app's own paper, so it does not read as a dark slab. */
.wg-loader{position:fixed;inset:0;z-index:99999;display:grid;place-items:center;
  background:linear-gradient(180deg,#08241D 0%,#0D3A2E 52%,#1A6352 100%);
  color:#fff;opacity:1;visibility:visible;
  transition:opacity .26s ease,visibility .26s ease}
html[data-theme="light"] .wg-loader{
  background:linear-gradient(180deg,#FBF8F1 0%,#EFF2E8 55%,#DCEBE1 100%);
  color:#123A30}
.wg-loader.is-done{opacity:0;visibility:hidden;pointer-events:none}
.wg-loader.is-back{transition:none}

.wg-loader-in{display:flex;flex-direction:column;align-items:center}
/* The palm keeps the reference's proportions: 439 x 477 traced from the frame, so the
   crown sits over the trunk exactly as it does in the video at any size. */
.wg-loader-palm{width:clamp(150px,46vw,220px);height:auto;display:block;
  fill:currentColor;overflow:visible}
/* The trunk grows out of the ground: it is scaled from its own base, not faded in. */
.wg-loader-trunk{transform-box:fill-box;transform-origin:50% 100%;transform:scaleY(.05)}
/* The crown opens after the trunk has some height, so it never floats on nothing. */
.wg-loader-crown{transform-box:fill-box;transform-origin:50% 100%;transform:scale(.30);opacity:0}
/* "Way Go" waits below the palm with its space already reserved: nothing on the screen moves
   when it arrives, it only comes up into the place it was always going to take. */
.wg-loader-name{margin-top:.55em;font-family:'Cairo',system-ui,-apple-system,'Segoe UI',sans-serif;
  font-weight:600;font-size:clamp(30px,9.6vw,44px);line-height:1.1;letter-spacing:.005em;
  color:currentColor;opacity:0;transform:translateY(.28em);direction:ltr;unicode-bidi:isolate}

/* The beats, in order. Everything is transform and opacity only, so it runs on the compositor
   and never fights the page for the main thread while the page it is covering is loading.
   0.00s trunk grows (460ms) · 0.16s crown opens (500ms, lands at 0.66s) · 0.74s the palm
   settles 4px up and "Way Go" rises into place (lands at 1.08s). Under the 1.4s cap with
   room to spare, and if the page is ready first the screen fades from wherever it got to. */
.wg-loader.is-live .wg-loader-trunk{animation:wg-loader-grow .46s cubic-bezier(.22,.68,.16,1) both}
.wg-loader.is-live .wg-loader-crown{animation:wg-loader-open .50s cubic-bezier(.18,.72,.24,1) .16s both}
.wg-loader.is-live .wg-loader-palm{animation:wg-loader-lift .46s cubic-bezier(.22,.68,.16,1) .74s both}
.wg-loader.is-live .wg-loader-name{animation:wg-loader-name .34s cubic-bezier(.2,.7,.2,1) .74s both}
@keyframes wg-loader-grow{from{transform:scaleY(.05)}to{transform:scaleY(1)}}
@keyframes wg-loader-open{
  from{opacity:0;transform:scale(.30)}
  14%{opacity:1}
  to{opacity:1;transform:scale(1)}}
@keyframes wg-loader-lift{from{transform:translateY(0)}to{transform:translateY(-4px)}}
@keyframes wg-loader-name{from{opacity:0;transform:translateY(.28em)}to{opacity:1;transform:translateY(0)}}

/* Motion off, or a browser that prefers less of it: the palm is already grown, "Way Go" is
   already there, and nothing moves. The screen still leaves on time. */
@media (prefers-reduced-motion: reduce){
  .wg-loader-trunk,.wg-loader-crown,.wg-loader-palm,.wg-loader-name{animation:none!important;transform:none}
  .wg-loader-crown,.wg-loader-name{opacity:1}
}
html[data-motion="reduced"] .wg-loader-trunk,
html[data-motion="reduced"] .wg-loader-crown,
html[data-motion="reduced"] .wg-loader-palm,
html[data-motion="reduced"] .wg-loader-name{animation:none!important;transform:none}
html[data-motion="reduced"] .wg-loader-crown,
html[data-motion="reduced"] .wg-loader-name{opacity:1}
</style>
<div class="wg-loader is-done" id="wgLoader" role="status" aria-live="polite" aria-label="{{ __('بيتحمّل') }}">
  <div class="wg-loader-in">
    {{-- Traced from the reference video: one outline for the crown and one for the trunk, so the
         fronds keep their real shape and the ring gaps in the trunk stay open (evenodd). --}}
    <svg class="wg-loader-palm" viewBox="0 0 439 477" aria-hidden="true" focusable="false">
      <g class="wg-loader-crown"><path fill-rule="evenodd" d="M216 0L222 0L220 4L221 8L226 4L224 11L222 12L220 12L221 16L230 8L226 17L222 22L222 24L231 18L234 17L232 22L224 30L234 23L230 32L226 39L227 40L234 34L240 31L236 37L226 48L244 36L240 41L242 43L234 55L242 50L242 51L240 55L244 52L244 54L240 66L234 76L244 68L246 68L242 77L234 88L247 78L248 78L246 80L248 82L242 91L244 90L244 93L242 98L242 100L244 99L244 101L240 107L241 112L244 110L248 87L248 87L248 91L250 92L252 77L254 77L254 82L258 103L259 104L262 83L264 79L268 65L268 65L268 78L270 86L276 64L278 62L278 79L279 88L286 68L293 52L292 78L300 59L306 50L306 55L304 68L304 72L310 61L321 46L322 48L320 52L319 58L328 46L330 46L324 61L325 64L330 55L339 42L340 45L336 52L334 64L342 51L349 44L350 45L343 64L359 42L360 43L352 62L353 64L356 62L364 51L372 44L372 46L364 61L365 62L384 48L384 50L376 62L375 64L378 64L376 62L387 52L388 53L384 62L384 64L389 64L399 54L400 55L394 63L401 64L404 60L406 61L404 63L404 65L406 67L406 68L401 64L396 66L401 72L392 70L390 66L386 67L395 76L392 76L379 72L378 68L374 70L387 82L380 80L370 74L369 76L379 82L380 84L371 82L358 78L360 80L376 91L372 92L365 90L360 86L352 84L366 92L369 96L348 94L349 96L357 98L355 100L336 102L325 102L325 104L342 108L333 108L330 113L330 114L326 117L318 130L318 132L330 120L342 112L344 113L332 128L326 138L344 126L363 116L344 138L358 130L376 126L374 128L356 142L358 142L376 136L391 134L391 136L376 144L378 144L391 142L398 142L381 150L380 152L391 150L408 149L385 160L385 162L403 158L414 158L414 158L399 164L393 168L411 166L424 166L400 174L398 177L399 178L401 176L402 178L423 178L430 180L412 184L414 186L420 188L434 193L420 194L421 196L431 196L436 199L422 201L422 203L425 206L427 206L438 210L438 212L437 210L428 211L432 218L434 218L436 220L434 220L433 222L432 222L430 224L430 220L430 219L427 214L426 215L424 223L424 223L420 212L422 209L420 206L418 207L418 218L416 221L414 207L412 203L414 200L410 196L408 217L407 218L404 204L404 204L404 212L402 212L393 190L394 204L394 205L394 214L388 200L388 200L388 202L390 206L388 207L389 212L382 199L377 194L379 202L368 192L363 192L363 194L358 194L342 198L344 200L360 200L375 204L374 206L365 206L352 209L368 214L383 220L383 222L362 221L371 224L385 230L385 232L370 230L369 230L364 230L376 234L390 242L364 239L364 240L381 248L388 254L386 254L368 250L364 250L382 260L388 265L386 266L364 259L365 262L367 262L381 274L388 281L386 282L368 272L366 272L366 274L370 274L380 292L379 294L368 284L366 284L366 286L369 286L380 299L378 300L368 292L366 294L366 298L368 300L374 310L365 304L364 311L366 312L366 316L363 314L362 314L361 312L358 313L362 310L362 305L361 304L357 308L356 308L356 306L360 299L362 298L362 294L352 304L352 302L358 289L362 286L362 283L361 282L348 295L348 293L352 285L348 290L348 286L354 268L342 284L342 277L340 279L340 273L342 266L340 266L340 268L338 268L338 267L334 250L332 249L332 254L330 254L326 242L324 242L326 243L326 248L324 248L324 244L314 226L303 214L292 208L287 204L288 206L294 215L293 216L278 204L267 200L259 198L255 194L241 188L232 191L232 200L230 206L223 204L205 206L206 191L204 190L195 188L179 198L171 200L167 200L159 204L143 216L130 230L130 229L132 225L128 228L120 242L121 224L114 241L108 250L108 252L106 250L102 257L100 267L100 267L99 264L98 266L96 283L88 271L86 270L90 279L92 291L90 290L86 282L82 280L86 289L88 298L86 298L86 300L79 294L76 294L76 298L80 300L84 307L82 308L76 304L76 311L78 310L80 314L77 314L76 314L75 314L73 316L72 313L74 311L73 304L66 310L68 302L72 297L72 294L69 294L60 302L62 297L68 287L72 286L72 282L54 292L58 286L72 272L71 272L53 282L52 280L71 260L73 262L74 259L49 266L46 266L54 260L74 250L70 248L52 252L46 252L56 246L66 244L72 240L53 244L48 243L74 230L55 232L54 232L52 232L52 232L65 224L76 221L54 221L70 214L92 208L91 206L70 204L65 202L65 202L79 198L104 198L100 196L84 190L78 192L79 188L72 194L70 192L60 202L62 194L52 204L52 202L46 208L44 212L45 190L44 191L40 206L35 216L35 198L26 217L26 217L26 211L24 212L24 217L23 220L20 204L16 209L18 211L16 224L13 214L8 219L10 221L8 226L5 220L0 220L4 218L6 218L10 214L9 212L2 211L10 206L13 206L16 202L0 201L8 198L16 196L19 194L22 196L24 193L4 189L17 186L26 186L28 185L27 184L10 180L19 178L35 178L36 176L35 174L16 166L28 166L46 169L46 166L21 154L21 154L36 156L48 160L47 158L28 149L44 150L57 152L57 152L38 142L54 142L63 146L62 144L49 136L48 134L65 136L78 142L86 143L71 130L66 124L80 128L101 140L102 139L84 117L85 116L95 122L88 115L90 114L105 122L115 130L114 126L104 114L114 120L122 118L118 112L102 110L105 108L110 108L108 106L95 104L95 104L100 104L102 102L83 100L85 98L92 96L93 94L92 94L76 94L80 92L70 92L75 88L65 90L66 88L80 80L81 78L66 84L55 86L56 84L70 75L48 80L58 72L57 72L50 76L45 78L54 68L49 66L48 68L37 74L44 66L36 64L34 68L32 68L34 65L32 60L36 62L37 64L42 64L42 62L38 56L39 56L47 60L49 64L53 64L52 60L46 52L48 50L62 62L61 64L65 66L66 64L58 49L59 48L73 62L66 47L67 46L85 64L86 61L78 42L79 40L86 50L96 68L96 64L90 40L92 42L101 56L98 46L96 43L98 42L108 54L113 64L108 45L118 57L120 60L120 58L118 51L117 46L128 60L137 76L138 69L136 57L136 52L136 52L144 68L150 84L152 58L152 58L154 63L155 64L155 58L164 76L164 79L166 80L164 74L164 69L166 69L175 92L176 78L176 78L182 94L184 105L186 106L188 100L188 91L189 90L190 92L194 94L190 88L191 86L204 95L196 85L190 72L200 80L192 63L202 70L196 57L196 55L198 55L196 50L204 56L196 44L197 42L203 48L206 50L202 44L198 37L208 43L198 31L200 30L207 36L214 40L206 29L202 22L214 30L208 20L208 15L210 16L208 13L210 12L216 16L218 16L218 12L216 12L212 6L213 4L217 8L218 8L218 3ZM215 40L214 42L216 42ZM223 40L222 42L224 42ZM74 64L74 66L75 66L76 65ZM364 64L362 65L364 66L366 65ZM86 66L86 68L87 68ZM352 66L350 68L352 68L354 68ZM61 68L60 70L61 70L62 69ZM72 72L72 73L72 73L74 72ZM365 72L366 74L366 72ZM84 74L83 76L84 76ZM191 96L194 107L196 110L198 110L198 107L196 104ZM317 110L317 110L323 112L328 112L329 110ZM243 112L242 114L242 116L244 115ZM121 114L125 118L133 116L135 114ZM316 118L305 122L302 125L298 136L298 138L300 136L320 118ZM122 124L129 130L128 127L125 124ZM139 126L140 128L144 128L144 126ZM49 168L48 170L51 170ZM38 176L38 178L40 178L42 177ZM102 178L98 180L100 180L104 179ZM326 178L322 181L324 182L328 180L328 178ZM346 182L348 185L351 188L353 188ZM357 182L356 184L358 187L361 190L364 190ZM410 184L406 185L408 187L410 185ZM29 184L31 186L32 185ZM337 184L328 189L337 190L346 188L340 184ZM416 194L416 195L418 196L418 194ZM26 198L25 200L26 200ZM403 200L402 202L404 202L404 201ZM76 248L74 249L76 250L78 249ZM78 274L79 276L80 274Z"/></g>
      <g class="wg-loader-trunk"><path fill-rule="evenodd" d="M214 207L221 206L230 208L230 229L228 230L218 228L204 230L202 231L204 223L204 210L205 208ZM212 231L219 230L228 232L228 254L218 252L200 254L202 252L202 234L203 232ZM210 255L218 254L228 256L226 278L218 276L200 277L200 256ZM208 279L217 278L226 280L226 302L216 300L198 302L200 280ZM208 303L216 302L226 304L226 326L216 324L196 325L198 304ZM206 327L215 326L226 328L226 349L202 348L196 350L196 351L217 350L218 352L225 352L226 356L226 374L220 372L194 373L194 366L194 359L194 358L194 357L196 328ZM202 375L218 374L219 376L226 376L228 377L228 395L228 397L222 398L221 396L220 398L219 396L192 397L194 376ZM192 399L219 398L220 400L228 400L230 402L228 403L230 405L228 407L230 409L230 421L198 420L191 422ZM200 423L220 422L230 424L232 445L221 444L188 445L190 424ZM200 447L221 446L222 448L234 448L238 476L224 476L186 476L188 463L188 452L188 451L188 450L189 448Z"/></g>
    </svg>
    <div class="wg-loader-name">Way Go</div>
  </div>
</div>
<script>(function(){
  /* The screen is only for a wait that actually happens.
     A page that has already been drawn by the server is not loading anything: it used to be
     covered for the best part of a second on every open, on every link, and on logout, which is
     the one press that leaves the app instead of fetching something. Now the screen appears only
     when a navigation is still pending after 400 ms, so a normal page never shows it at all. */
  var el=document.getElementById('wgLoader');
  if(!el){return;}
  var DELAY=400;
  /* The splash is a moment, not a wait: after this it leaves on its own even if the page it is
     covering is still loading, because a screen that outstays its welcome is worse than none. */
  var CAP=1400;
  var delayTimer=null,capTimer=null,resetTimer=null;

  function show(){
    if(!el.parentNode||document.visibilityState!=='visible'){return;}
    clearTimeout(resetTimer);
    el.classList.add('is-back');
    el.classList.remove('is-done');
    /* Restart the animation from the first frame every time, not from wherever it stopped. */
    el.classList.remove('is-live');
    void el.offsetWidth;
    el.classList.add('is-live');
    /* The screen is there at full opacity straight away; the no-transition class goes as soon as
       that has been painted, so the way out can still fade. */
    el.classList.remove('is-back');
    clearTimeout(capTimer);
    capTimer=setTimeout(hide,CAP);
  }
  function hide(){
    clearTimeout(delayTimer); clearTimeout(capTimer);
    el.classList.add('is-done');
    /* The animation is only dropped once the fade is over, so the palm never blinks out of a
       half-finished screen: it fades out of the page as it is. */
    clearTimeout(resetTimer);
    resetTimer=setTimeout(function(){ el.classList.remove('is-live'); },340);
  }
  function maybe(){
    clearTimeout(delayTimer);
    delayTimer=setTimeout(show,DELAY);
  }

  /* A page restored from the back-forward cache is already rendered: never cover it. */
  window.addEventListener('pageshow', function(e){ if(e.persisted){ hide(); } });
  window.addEventListener('pagehide', hide);

  document.addEventListener('click', function(e){
    if(e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey){return;}
    var a=e.target&&e.target.closest?e.target.closest('a[href]'):null;
    if(!a||a.hasAttribute('download')||a.hasAttribute('data-no-loader')||(a.target&&a.target!=='_self')){return;}
    var href=a.getAttribute('href')||'';
    if(!href||href.charAt(0)==='#'||href.indexOf('javascript:')===0||href.indexOf('mailto:')===0||href.indexOf('tel:')===0){return;}
    if(a.host&&a.host!==location.host){return;}
    var next=document.createElement('a'); next.href=href;
    if(next.pathname===location.pathname&&next.search===location.search){return;}
    maybe();
  });

  /* After the browser's own validation, and after a page script that handles the form itself had
     its say: a form posted with fetch keeps its page, so it never sees this screen. */
  document.addEventListener('submit', function(e){
    if(e.defaultPrevented){return;}
    var f=e.target;
    if(!f||(f.target&&f.target!=='_self')){return;}
    if(f.hasAttribute('data-no-loader')){return;}
    /* Logout ends the session and goes back to the landing: nothing is being loaded for him, so
       the app does not cover the screen on the way out. */
    var action=f.getAttribute('action')||'';
    if(/\/logout$/.test(action)){return;}
    maybe();
  });

  window.WGLoader={show:show,hide:hide};
})();</script>
