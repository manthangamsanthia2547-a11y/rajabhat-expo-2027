/* Cookie banner. Stores the choice in the cookie expo_consent ("1.a1" / "1.a0"); lib/consent.php reads it.
   To add an analytics script later: load it only from a listener on "expo:consent" when detail.analytics is true. */
(function () {
  'use strict';
  var bar = document.getElementById('cookie-bar');
  if (!bar) return;
  var panel = document.getElementById('ck-panel');
  var box = document.getElementById('ck-analytics');
  var settings = bar.querySelector('[data-ck="settings"]');
  var save = bar.querySelector('[data-ck="save"]');
  var opener = null;

  function choice() {
    var m = document.cookie.match(/(?:^|;\s*)expo_consent=1\.a([01])(?:;|$)/);
    return m ? m[1] === '1' : null;
  }
  function tell() { document.dispatchEvent(new CustomEvent('expo:consent', { detail: { analytics: choice() === true } })); }
  function measure() {
    document.documentElement.style.setProperty('--ck-h', bar.hidden ? '0px' : bar.offsetHeight + 'px');
  }
  function expand(on) {
    panel.hidden = !on;
    save.hidden = !on;
    settings.hidden = on;
    settings.setAttribute('aria-expanded', on ? 'true' : 'false');
    measure();
  }
  function open(withSettings) {
    box.checked = choice() === true;
    bar.hidden = false;
    document.body.classList.add('has-cookie-bar');
    expand(withSettings);
  }
  function close() {
    bar.hidden = true;
    document.body.classList.remove('has-cookie-bar');
    measure();
    if (opener) opener.focus();
    opener = null;
  }
  function store(analytics) {
    document.cookie = 'expo_consent=1.a' + (analytics ? '1' : '0') + '; Max-Age=15552000; Path=/; SameSite=Lax'
      + (location.protocol === 'https:' ? '; Secure' : '');
    close();
    tell();
  }
  bar.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ck]');
    if (!b) return;
    var act = b.getAttribute('data-ck');
    if (act === 'all') store(true);
    else if (act === 'none') store(false);
    else if (act === 'save') store(box.checked);
    else { expand(true); box.focus(); }
  });
  document.querySelectorAll('[data-cookie-settings]').forEach(function (b) {
    b.hidden = false;
    b.addEventListener('click', function () {
      open(true);
      opener = b;
      bar.focus();
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !bar.hidden && choice() !== null && bar.contains(document.activeElement)) close(); // no choice yet: stays open
  });
  window.addEventListener('resize', measure);
  if (choice() === null) open(false);
  else tell();
})();
