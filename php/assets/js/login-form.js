/* Sign-in form: submit in the background and show the result above the button
   without reloading the page. Without JavaScript the form still posts normally. */
(function () {
  'use strict';
  var form = document.querySelector('form[data-login-form]');
  var box = form && form.querySelector('[data-login-result]');
  if (!form || !box || !window.fetch || !window.DOMParser) return;
  var btn = form.querySelector('button[type="submit"]');
  var pass = form.querySelector('input[name="phone"]');

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
    fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) {
        if (r.redirected) { window.location.href = r.url; return null; } // real sign-in later: follow redirect
        if (!r.ok) throw new Error(r.status);
        return r.text();
      })
      .then(function (html) {
        if (html === null) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.querySelector('[data-login-result]');
        box.innerHTML = fresh ? fresh.innerHTML : '';
        var res = box.querySelector('.cert-result');
        if (res) {
          res.classList.add('cert-result-in');
          if (pass) { pass.value = ''; pass.focus(); }
        }
      })
      .catch(function () { form.submit(); })
      .then(function () {
        if (btn) { btn.disabled = false; btn.classList.remove('is-loading'); }
      });
  });
})();
