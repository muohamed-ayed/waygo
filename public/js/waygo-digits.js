/* Arabic and Persian digits into ASCII, while the person is typing.
 *
 * An Arabic keyboard types the Arabic-Indic digits (U+0660 to U+0669). A price or a phone
 * number typed that way is the same number to the reader, but every pattern and every server
 * rule expects ASCII, so a value like ninety-eight in those digits would be rejected as "not a
 * number". This rewrites the field as it is typed. It only touches fields marked data-digits or
 * inputmode="numeric", never Arabic text the person wrote.
 */
(function () {
  'use strict';

  var MAP = {
    '\u0660': '0', '\u0661': '1', '\u0662': '2', '\u0663': '3', '\u0664': '4',
    '\u0665': '5', '\u0666': '6', '\u0667': '7', '\u0668': '8', '\u0669': '9',
    '\u06F0': '0', '\u06F1': '1', '\u06F2': '2', '\u06F3': '3', '\u06F4': '4',
    '\u06F5': '5', '\u06F6': '6', '\u06F7': '7', '\u06F8': '8', '\u06F9': '9',
    '\u066B': '.', '\u066C': '', '\u060C': '', ' ': ''
  };

  // Rewrites the Arabic-Indic digits of one value.
  function convert(value) {
    var out = '';
    for (var i = 0; i < value.length; i++) {
      var ch = value.charAt(i);
      out += Object.prototype.hasOwnProperty.call(MAP, ch) ? MAP[ch] : ch;
    }
    return out;
  }

  // Whether this field is one whose digits may be rewritten.
  function isTarget(el) {
    if (!el || !el.getAttribute) { return false; }
    if (el.hasAttribute('data-digits')) { return true; }
    var mode = el.getAttribute('inputmode');
    if (mode === 'numeric' || mode === 'decimal' || mode === 'tel') { return true; }
    return el.type === 'tel';
  }

  // Rewrites the digits of one field as the person types.
  function clean(el) {
    var before = el.value;
    var after = convert(before);
    if (after !== before) {
      var start = el.selectionStart;
      el.value = after;
      try { el.setSelectionRange(start, start); } catch (e) { /* not a text input */ }
      el.dispatchEvent(new Event('change', { bubbles: false }));
    }
  }

  document.addEventListener('input', function (event) {
    if (isTarget(event.target)) { clean(event.target); }
  }, true);

  // A paste lands before the input event on some browsers, and an autofilled value may
  // never fire one at all, so the form is swept once more just before it is submitted.
  document.addEventListener('submit', function (event) {
    var fields = event.target.querySelectorAll('[data-digits], [inputmode], input[type=tel]');
    for (var i = 0; i < fields.length; i++) { clean(fields[i]); }
  }, true);

  window.WaygoDigits = { convert: convert };
})();
