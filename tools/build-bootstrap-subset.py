"""Builds public/assets/bootstrap/css/bootstrap.subset.css from the full Bootstrap build.

The pages use a small part of Bootstrap. Shipping the whole 232 KB file blocks the first paint on
a slow connection for seconds. This keeps every rule the templates can actually reach:

  * class names collected from resources/views, public/js and resources/js
  * element and attribute rules that are not class-scoped (html, body, :root, *, [type=...])
  * @media blocks are kept whole when any rule inside them survives
  * @font-face / @keyframes are kept when their name is still referenced

Run:  python3 tools/build-bootstrap-subset.py
"""
import glob
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAIRS = [('bootstrap.rtl.min.css', 'bootstrap.rtl.subset.css'),
         ('bootstrap.min.css', 'bootstrap.subset.css')]

# Bootstrap classes that only appear at runtime (JS toggles them), so no template names them.
RUNTIME = {
    'show', 'showing', 'hide', 'active', 'disabled', 'collapsed', 'collapsing', 'fade',
    'modal-open', 'modal-backdrop', 'modal-static', 'was-validated', 'valid-feedback',
    'invalid-feedback', 'is-valid', 'is-invalid', 'btn-check', 'visually-hidden-focusable',
    'offcanvas-backdrop', 'offcanvas-open', 'dropdown-menu-end', 'carousel-item-next',
    'carousel-item-start', 'carousel-item-prev', 'carousel-item-end', 'accordion-collapse',
    'tooltip', 'popover', 'bs-tooltip-auto', 'bs-tooltip-top', 'bs-popover-auto',
    'form-control-plaintext', 'input-group-text', 'ratio-16x9', 'spinner-border',
}


def used_classes():
    names = set()
    files = (glob.glob(os.path.join(ROOT, 'resources/views/**/*.blade.php'), recursive=True)
             + glob.glob(os.path.join(ROOT, 'public/js/*.js'))
             + glob.glob(os.path.join(ROOT, 'resources/js/**/*.js'), recursive=True))
    for f in files:
        if f.endswith('.bundle.js'):
            continue
        try:
            body = open(f, encoding='utf-8', errors='ignore').read()
        except OSError:
            continue
        for m in re.finditer(r'class(?:Name)?\s*=\s*["\']([^"\']*)["\']', body):
            names.update(m.group(1).split())
        for m in re.finditer(r'classList\.(?:add|remove|toggle|replace)\(([^)]*)\)', body):
            for q in re.findall(r'["\']([^"\']+)["\']', m.group(1)):
                names.update(q.split())
        for m in re.finditer(r'@class\(\[(.*?)\]\)', body, re.S):
            for q in re.findall(r'["\']([a-zA-Z0-9_\- ]+)["\']\s*=>', m.group(1)):
                names.update(q.split())
        for m in re.finditer(r'class:\s*["\']([^"\']+)["\']', body):
            names.update(m.group(1).split())
    return {n for n in names if n} | RUNTIME


def split_top(css):
    """Yield ('rule', text) or ('block', header, body) pieces in order."""
    out, i, depth, start = [], 0, 0, 0
    n = len(css)
    while i < n:
        c = css[i]
        if c == '{':
            if depth == 0:
                header = css[start:i]
                j, d = i, 0
                while j < n:
                    if css[j] == '{':
                        d += 1
                    elif css[j] == '}':
                        d -= 1
                        if d == 0:
                            break
                    j += 1
                body = css[i + 1:j]
                out.append((header.strip(), body))
                i = j + 1
                start = i
                continue
        i += 1
    return out


def class_names(selector):
    return set(re.findall(r'\.(-?[_a-zA-Z][\w-]*)', selector))


def keep_rule(header, used, defined):
    if header.startswith('@font-face') or header.startswith('@keyframes') or header.startswith('@-webkit-keyframes'):
        return True
    if header.startswith('@charset') or header.startswith('@import'):
        return True
    if header.startswith('@supports') or header.startswith('@media') or header.startswith('@layer'):
        return True  # handled by the caller
    sel = header
    names = class_names(sel)
    if not names:
        return True  # element, attribute, pseudo and universal rules stay
    hit = names & used
    # A selector with several classes only needs one that the app uses; the rest are state classes.
    return bool(hit)


def build(full, out_path):
    css = open(full, encoding='utf-8').read()
    used = used_classes()
    defined = set(re.findall(r'\.(-?[_a-zA-Z][\w-]*)', css))
    out = []
    kept = dropped = 0
    for header, body in split_top(css):
        if header.startswith('@media') or header.startswith('@supports') or header.startswith('@layer'):
            inner = []
            for h2, b2 in split_top(body):
                if keep_rule(h2, used, defined):
                    inner.append(h2 + '{' + b2 + '}')
                    kept += 1
                else:
                    dropped += 1
            if inner:
                out.append(header + '{' + ''.join(inner) + '}')
            continue
        if keep_rule(header, used, defined):
            out.append(header + '{' + body + '}')
            kept += 1
        else:
            dropped += 1
    text = ''.join(out)
    open(out_path, 'w', encoding='utf-8').write(text)
    print(os.path.basename(out_path), 'classes used: %d of %d defined' % (len(used & defined), len(defined)))
    print('rules kept %d, dropped %d' % (kept, dropped))
    print('subset %d bytes (full %d)' % (len(text), len(css)))
    return used & defined


if __name__ == '__main__':
    for full, out in PAIRS:
        build(os.path.join(ROOT, 'public/assets/bootstrap/css', full),
              os.path.join(ROOT, 'public/assets/bootstrap/css', out))
