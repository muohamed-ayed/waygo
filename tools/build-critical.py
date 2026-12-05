"""Rebuild resources/css/critical-landing.css: the CSS rules the landing hero needs
to paint at 390x844, so the first screen no longer waits for the three big sheets.

Usage: start the app, then
    python3 tools/build-critical.py http://127.0.0.1:8000

A rule is kept when one of its selectors matches an element inside (or just above)
the first viewport. Media blocks are kept only when they match at this size; the
full sheets still load right after the first paint, so nothing is lost when the
window changes. Re-run this after changing the landing markup or its styles.
"""
import sys
from playwright.sync_api import sync_playwright

BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8000'
OUT = 'resources/css/critical-landing.css'

COLLECT = r"""() => {
  const vh = window.innerHeight;
  const inView = new Set();
  document.querySelectorAll('body *').forEach(el => {
    const r = el.getBoundingClientRect();
    if (r.width && r.height && r.bottom > -80 && r.top < vh + 80) inView.add(el);
  });
  const keep = [], seen = new Set();
  const walk = (rules, media) => {
    for (const rule of rules) {
      if (rule.type === 1) {
        let hit = false;
        for (const sel of rule.selectorText.split(',')) {
          const s = sel.trim();
          if (!s || seen.has(media + '|' + s)) continue;
          try { for (const el of inView) { if (el.matches && el.matches(s)) { hit = true; break; } } } catch (e) { continue; }
          if (hit) { seen.add(media + '|' + s); break; }
        }
        if (hit) keep.push(media ? '@media ' + media + '{' + rule.cssText + '}' : rule.cssText);
      } else if (rule.type === 4) {
        const cond = rule.conditionText || rule.media.mediaText;
        if (window.matchMedia(cond).matches) walk(rule.cssRules, media ? media + ' and ' + cond : cond);
      } else if (rule.cssRules) { walk(rule.cssRules, media); }
    }
  };
  for (const sheet of document.styleSheets) {
    if (!sheet.href || sheet.href.indexOf(location.origin) !== 0) continue;
    let rules; try { rules = sheet.cssRules; } catch (e) { continue; }
    walk(rules, '');
  }
  return keep;
}"""

with sync_playwright() as p:
    br = p.chromium.launch(executable_path='/usr/bin/google-chrome')
    ctx = br.new_context(viewport={'width': 390, 'height': 844}, locale='ar-EG', is_mobile=True, has_touch=True)
    pg = ctx.new_page()
    pg.goto(BASE + '/', wait_until='load')
    # The page defers its sheets once this file exists; force them on so the rules are readable.
    pg.evaluate("() => document.querySelectorAll('link[rel=stylesheet]').forEach(l => l.media = 'all')")
    pg.wait_for_timeout(1200)
    rules = pg.evaluate(COLLECT)
    br.close()

css = '\n'.join(rules) + '\n'
open(OUT, 'w', encoding='utf-8').write(css)
print(f'{OUT}: {len(rules)} rules, {len(css.encode())} bytes')
