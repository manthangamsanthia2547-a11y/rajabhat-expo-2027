/* Accessibility menu + tooltips for buttons and icons */
(function () {
  'use strict';
  var A = window.expoA11y;
  var box = document.getElementById('a11y');
  if (!A || !box) return;

  var btn = document.getElementById('a11y-btn');
  var panel = document.getElementById('a11y-panel');
  var now = document.getElementById('a11y-size-now');
  var names = now.getAttribute('data-names').split('|');
  box.hidden = false;

  function draw() {
    var s = A.get();
    if (now.textContent !== names[s.size]) now.textContent = names[s.size];
    panel.querySelectorAll('[data-a11y-size]').forEach(function (b) {
      var off = b.getAttribute('data-a11y-size') === '1' ? s.size === 3 : s.size === 0;
      b.setAttribute('aria-disabled', off ? 'true' : 'false'); // not "disabled": keyboard focus must stay
    });
    panel.querySelectorAll('[data-a11y-toggle]').forEach(function (b) {
      b.setAttribute('aria-checked', s[b.getAttribute('data-a11y-toggle')] ? 'true' : 'false');
    });
  }
  function open(on, keepFocus) {
    panel.hidden = !on;
    btn.setAttribute('aria-expanded', on ? 'true' : 'false');
    if (on) panel.querySelector('[data-a11y-size="1"]').focus();
    else if (!keepFocus) btn.focus();
  }
  btn.addEventListener('click', function () { open(panel.hidden); });
  panel.addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    var s = A.get();
    if (b.hasAttribute('data-a11y-close')) { open(false); return; }
    if (b.hasAttribute('data-a11y-reset')) s = {};
    else if (b.hasAttribute('data-a11y-size')) s.size += Number(b.getAttribute('data-a11y-size'));
    else if (b.hasAttribute('data-a11y-toggle')) { var k = b.getAttribute('data-a11y-toggle'); s[k] = !s[k]; }
    A.set(s);
    draw();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.hidden && !document.querySelector('dialog[open]')) open(false);
  });
  document.addEventListener('click', function (e) {
    if (!panel.hidden && !box.contains(e.target)) open(false, true);
  });
  box.addEventListener('focusout', function (e) {
    if (!panel.hidden && e.relatedTarget && !box.contains(e.relatedTarget)) open(false, true);
  });
  document.addEventListener('expo:a11y', draw);
  var lastY = window.scrollY;
  window.addEventListener('scroll', function () {
    var y = window.scrollY;
    if (Math.abs(y - lastY) < 8) return;
    box.classList.toggle('is-tucked', panel.hidden && y > lastY && y > 40); // CSS uses it on phones only
    lastY = y;
  }, { passive: true });
  draw();

  /* ---------- Tooltips: shown on hover and on keyboard focus, Esc hides them ---------- */
  var tip = document.createElement('div');
  tip.id = 'tip';
  tip.className = 'tip';
  tip.setAttribute('role', 'tooltip');
  tip.hidden = true;
  document.body.appendChild(tip);
  var host = null;
  var timer = 0;

  /* The text comes from title="", or from aria-label when the button shows only an icon */
  function textFor(el) {
    var title = el.getAttribute('title');
    if (title) { // replaces the browser's own tooltip, which never appears on keyboard focus
      el.setAttribute('data-tip', title);
      el.removeAttribute('title');
      if (!el.getAttribute('aria-label') && !el.textContent.trim() && !el.querySelector('img[alt]:not([alt=""])')) el.setAttribute('aria-label', title);
    }
    if (el.getAttribute('data-tip')) return el.getAttribute('data-tip');
    var label = el.getAttribute('aria-label');
    var shown = (el.innerText || '').trim();
    return label && shown.length <= 2 ? label : '';
  }
  function find(node) {
    var el = node && node.closest ? node.closest('a, button, summary, [role="button"], [title], [data-tip]') : null;
    if (!el || el.tagName === 'IFRAME' || el.classList.contains('mascot-figure')) return null; // the mascot has its own speech bubble
    return el;
  }
  function place() {
    var z = tip.currentCSSZoom || 1;
    var r = host.getBoundingClientRect();
    var w = tip.offsetWidth * z, h = tip.offsetHeight * z, gap = 8;
    var vw = document.documentElement.clientWidth;
    var top = r.top - h - gap;
    if (top < 4) top = Math.min(r.bottom + gap, window.innerHeight - h - 4);
    var left = Math.min(vw - w - 6, Math.max(6, r.left + r.width / 2 - w / 2));
    tip.style.left = left / z + 'px';
    tip.style.top = top / z + 'px';
  }
  function hide() {
    clearTimeout(timer);
    if (host && host.getAttribute('aria-describedby') === 'tip') host.removeAttribute('aria-describedby');
    host = null;
    tip.hidden = true;
  }
  function show(el) {
    clearTimeout(timer);
    if (el === host) return;
    var text = textFor(el);
    hide();
    if (!text) return;
    host = el;
    tip.textContent = text;
    (el.closest('dialog[open]') || document.body).appendChild(tip);
    tip.hidden = false;
    if (el.getAttribute('aria-label') !== text) el.setAttribute('aria-describedby', 'tip');
    place();
  }
  document.addEventListener('pointerover', function (e) {
    if (e.pointerType === 'touch') return;
    if (e.target === tip) { clearTimeout(timer); return; }
    var el = find(e.target);
    if (el) show(el);
    else if (host) { clearTimeout(timer); timer = setTimeout(hide, 150); } // time to move onto the tooltip itself
  });
  document.addEventListener('focusin', function (e) {
    var el = find(e.target);
    if (el && el === e.target && el.matches(':focus-visible')) show(el); else hide();
  });
  document.addEventListener('focusout', hide);
  document.addEventListener('pointerdown', hide);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hide(); });
  window.addEventListener('scroll', function () { if (host) hide(); }, { passive: true });
})();
