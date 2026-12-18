{{-- The app's own loading screen: a black page, the palm drawn stroke by stroke, then the name.
     It sits at the top of the body so it paints before anything else, and it leaves the moment the
     page is ready. An in-app navigation or a form submit brings it back, so a slow page never looks
     like a dead click. A page that should never show it opts out with @section('no-loader'). --}}
<style id="wg-loader-css">
.wg-loader{position:fixed;inset:0;z-index:99999;background:#08080A;display:grid;place-items:center;
  transition:opacity .42s ease,visibility .42s ease}
.wg-loader.is-done{opacity:0;visibility:hidden;pointer-events:none}
.wg-loader.is-back{transition:none}
.wg-loader-in{display:flex;flex-direction:column;align-items:center}
.wg-loader-palm{width:92px;height:154px;color:#E9DFCC;overflow:visible}
.wg-loader-palm path{fill:none;stroke:currentColor;stroke-linecap:round;stroke-linejoin:round;
  stroke-dasharray:1;stroke-dashoffset:1;animation:wg-loader-draw .5s cubic-bezier(.35,0,.25,1) forwards}
.wg-loader-palm g:nth-of-type(1) path{animation-delay:.05s}
.wg-loader-palm g:nth-of-type(2) path:nth-child(1){animation-delay:.3s}
.wg-loader-palm g:nth-of-type(2) path:nth-child(2){animation-delay:.38s}
.wg-loader-palm g:nth-of-type(2) path:nth-child(3){animation-delay:.46s}
.wg-loader-palm g:nth-of-type(2) path:nth-child(4){animation-delay:.54s}
.wg-loader-palm g:nth-of-type(2) path:nth-child(5){animation-delay:.62s}
.wg-loader-palm g:nth-of-type(2) path:nth-child(6){animation-delay:.7s}
.wg-loader-palm g:nth-of-type(2) path:nth-child(7){animation-delay:.78s}
.wg-loader-palm ellipse{fill:#C9A227;opacity:0;animation:wg-loader-pop .4s ease forwards;animation-delay:1s}
.wg-loader-name{margin-top:6px;font-weight:900;font-size:23px;letter-spacing:.24em;color:#F4EFE4;
  opacity:0;animation:wg-loader-name .55s ease forwards;animation-delay:1.02s}
.wg-loader-name span{color:#C9A227}
.wg-loader-bar{width:96px;height:2px;margin-top:16px;border-radius:2px;background:rgba(233,223,204,.16);overflow:hidden}
.wg-loader-bar i{display:block;height:100%;width:100%;background:#C9A227;transform-origin:right center;
  animation:wg-loader-bar 1.5s cubic-bezier(.4,0,.3,1) forwards;opacity:.9}
html[dir="ltr"] .wg-loader-bar i{transform-origin:left center}
@keyframes wg-loader-draw{to{stroke-dashoffset:0}}
@keyframes wg-loader-pop{to{opacity:1}}
@keyframes wg-loader-name{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
@keyframes wg-loader-bar{0%{transform:scaleX(.04)}60%{transform:scaleX(.72)}100%{transform:scaleX(.94)}}
/* Motion off, or a browser that prefers less of it: the mark is already drawn, only the name
   fades in. Nothing draws, nothing moves, the screen still leaves on time. */
@media (prefers-reduced-motion: reduce){
  .wg-loader-palm path{animation:none;stroke-dashoffset:0}
  .wg-loader-palm ellipse{animation:none;opacity:1}
  .wg-loader-name{animation:none;opacity:1}
  .wg-loader-bar i{animation:none;transform:scaleX(.94)}
}
html[data-motion="reduced"] .wg-loader-palm path{animation:none;stroke-dashoffset:0}
html[data-motion="reduced"] .wg-loader-palm ellipse{animation:none;opacity:1}
html[data-motion="reduced"] .wg-loader-name{animation:none;opacity:1}
html[data-motion="reduced"] .wg-loader-bar i{animation:none;transform:scaleX(.94)}
</style>
<div class="wg-loader is-done" id="wgLoader" role="status" aria-live="polite" aria-label="{{ __('بيتحمّل') }}">
  <div class="wg-loader-in">
    {{-- The same palm the footer and the landing use, drawn here path by path. --}}
    <svg class="wg-loader-palm" viewBox="0 0 120 200" aria-hidden="true" focusable="false">
      <g>
        <path pathLength="1" d="M62 198C60 160 66 126 58 84" stroke-width="7"/>
        <path pathLength="1" d="M60 170h5M60 150h5M61 130h5M60 110h5" stroke-width="2.4" opacity=".5"/>
      </g>
      <g>
        <path pathLength="1" d="M58 84C44 70 24 66 6 74" stroke-width="4.5"/>
        <path pathLength="1" d="M58 84C48 62 30 50 14 50" stroke-width="4.5"/>
        <path pathLength="1" d="M58 84C56 60 52 40 40 26" stroke-width="4.5"/>
        <path pathLength="1" d="M58 84C66 58 78 40 94 30" stroke-width="4.5"/>
        <path pathLength="1" d="M58 84C72 66 92 56 112 62" stroke-width="4.5"/>
        <path pathLength="1" d="M58 84C74 78 96 80 114 94" stroke-width="4.5"/>
        <path pathLength="1" d="M58 84C42 80 22 84 8 98" stroke-width="4.5"/>
      </g>
      <g>
        <ellipse cx="52" cy="92" rx="4" ry="6"/><ellipse cx="60" cy="96" rx="4" ry="6"/>
        <ellipse cx="67" cy="91" rx="4" ry="6"/><ellipse cx="57" cy="103" rx="3.6" ry="5.4"/>
      </g>
    </svg>
    <div class="wg-loader-name">WAY<span>GO</span></div>
    <div class="wg-loader-bar"><i></i></div>
  </div>
</div>
<script>(function(){
  /* The screen is only for a wait that actually happens.
     A page that has already been drawn by the server is not loading anything: it used to be
     covered for the best part of a second on every open, on every link, and on «خروج» — which is
     the one press that leaves the app instead of fetching something. Now the screen appears only
     when a navigation is still pending after 400 ms, so a normal page never shows it at all. */
  var el=document.getElementById('wgLoader');
  if(!el){return;}
  var DELAY=400, timer=null;

  function show(){
    if(!el.parentNode||document.visibilityState!=='visible'){return;}
    el.classList.add('is-back');
    el.classList.remove('is-done');
  }
  function hide(){ clearTimeout(timer); el.classList.add('is-done'); }
  function maybe(){
    clearTimeout(timer);
    timer=setTimeout(show, DELAY);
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
    /* «خروج» ends the session and goes back to the landing: nothing is being loaded for him, so
       the app does not cover the screen on the way out. */
    var action=f.getAttribute('action')||'';
    if(/\/logout$/.test(action)){return;}
    maybe();
  });

  window.WGLoader={show:show,hide:hide};
})();</script>
