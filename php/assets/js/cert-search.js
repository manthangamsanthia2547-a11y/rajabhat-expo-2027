/* Certificate search: show the result on the same page without reloading.
   Fetches the normal search URL, then swaps in the server's [data-cert-result] block.
   Without JavaScript the form still works as a plain GET. */
(function () {
  'use strict';
  var form = document.querySelector('form[data-cert-search]');
  var box = document.querySelector('[data-cert-result]');
  if (!form || !box || !window.fetch || !window.DOMParser) return;
  var btn = form.querySelector('button[type="submit"]');
  var input = form.querySelector('input[name="name"]');

  form.addEventListener('submit', function (e) {
    if (input && input.value.trim() === '') return; // let the browser show "required"
    e.preventDefault();
    var url = form.action + '?' + new URLSearchParams(new FormData(form)).toString();
    if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
    box.classList.add('is-loading');
    fetch(url, { headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.querySelector('[data-cert-result]');
        box.innerHTML = fresh ? fresh.innerHTML : '';
        history.replaceState(null, '', url);
        var res = box.firstElementChild;
        if (res) res.classList.add('cert-result-in');
      })
      .catch(function () { form.submit(); }) // fall back to a normal page load
      .then(function () {
        if (btn) { btn.disabled = false; btn.classList.remove('is-loading'); }
        box.classList.remove('is-loading');
      });
  });
})();
