/* Accessibility settings: applied in <head>, before the page is drawn, so nothing flashes.
   The menu itself is in accessibility.js. Settings live in localStorage only. */
(function () {
  'use strict';
  var KEY = 'expo_a11y';
  var TOGGLES = ['contrast', 'gray', 'links', 'still'];
  var root = document.documentElement;
  var state = { size: 0 };

  function clean(raw) {
    var s = { size: Math.min(3, Math.max(0, parseInt(raw && raw.size, 10) || 0)) };
    TOGGLES.forEach(function (k) { s[k] = !!(raw && raw[k] === true); });
    return s;
  }
  function apply() {
    [1, 2, 3].forEach(function (n) { root.classList.toggle('a11y-size-' + n, state.size === n); });
    TOGGLES.forEach(function (k) { root.classList.toggle('a11y-' + k, state[k]); });
  }
  try { state = clean(JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) { state = clean(null); }
  apply();

  window.expoA11y = {
    get: function () { return clean(state); },
    set: function (next) {
      state = clean(next);
      apply();
      try {
        if (state.size || TOGGLES.some(function (k) { return state[k]; })) localStorage.setItem(KEY, JSON.stringify(state));
        else localStorage.removeItem(KEY);
      } catch (e) { /* private mode: works for this page only */ }
      document.dispatchEvent(new CustomEvent('expo:a11y'));
      window.dispatchEvent(new Event('resize')); // the header re-checks whether the menu still fits
    },
    /* true = the visitor turned animations off here or in the operating system */
    still: function () {
      return root.classList.contains('a11y-still')
        || !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }
  };
})();
