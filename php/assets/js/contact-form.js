/* Contact form: warn under each field that needs fixing, send in the background
   and show the result just above the send button, without reloading the page.
   Without JavaScript the form still posts normally (server validates). */
(function () {
  'use strict';
  var form = document.querySelector('form[data-contact-form]');
  var box = form && form.querySelector('[data-contact-result]');
  if (!form || !box || !window.fetch || !window.DOMParser) return;
  var btn = form.querySelector('button[type="submit"]');
  var th = document.documentElement.lang !== 'en';
  var T = th
    ? { title: 'ส่งข้อความไม่สำเร็จ', summary: 'กรอกข้อมูลยังไม่ครบหรือไม่ถูกต้อง {n} ช่อง', need: 'กรุณากรอก', email: 'รูปแบบอีเมลไม่ถูกต้อง เช่น name@example.com', short: 'กรุณากรอกข้อความอย่างน้อย 10 ตัวอักษร', net: 'ส่งไม่สำเร็จ กรุณาลองใหม่อีกครั้ง' }
    : { title: 'Message not sent', summary: '{n} field(s) are missing or invalid', need: 'Please enter ', email: 'Invalid email, e.g. name@example.com', short: 'Please write at least 10 characters', net: 'Could not send. Please try again.' };

  function labelOf(f) {
    var l = f.closest('.service-field');
    l = l && l.querySelector('.service-field-label');
    return l ? l.firstChild.textContent.trim() : f.name;
  }
  function problemOf(f) {
    var v = f.value.trim();
    if (f.required && v === '') return T.need + labelOf(f);
    if (f.type === 'email' && v !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return T.email;
    if (f.name === 'message' && v !== '' && v.length < 10) return T.short;
    return '';
  }
  function mark(f, msg) {
    var wrap = f.closest('.service-field');
    var err = wrap && wrap.querySelector('.reg-field-error');
    if (msg) {
      if (!err && wrap) { err = document.createElement('p'); err.className = 'reg-field-error'; wrap.appendChild(err); }
      if (err) err.textContent = msg;
      f.classList.add('is-invalid');
      f.setAttribute('aria-invalid', 'true');
    } else {
      if (err) err.remove();
      f.classList.remove('is-invalid');
      f.removeAttribute('aria-invalid');
    }
  }
  function showBox(title, lines) {
    box.innerHTML = '<div class="contact-alert is-error" role="alert"><span class="contact-alert-icon" aria-hidden="true">!</span><div><p class="contact-alert-title"></p></div></div>';
    box.querySelector('.contact-alert-title').textContent = title;
    if (lines && lines.length) {
      var p = document.createElement('p');
      p.className = 'contact-alert-desc';
      p.textContent = lines.join(' · ');
      box.querySelector('.contact-alert > div').appendChild(p);
    }
    box.firstElementChild.classList.add('cert-result-in');
  }
  function fields() { return form.querySelectorAll('input[name="name"], input[name="email"], textarea[name="message"]'); }

  // fix-as-you-type: a field's warning goes away once it is valid
  form.addEventListener('input', function (e) {
    var f = e.target;
    if (!f.classList || !f.classList.contains('is-invalid')) return;
    if (!problemOf(f)) mark(f, '');
    if (!form.querySelector('.is-invalid') && box.querySelector('[data-local]')) box.innerHTML = '';
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var bad = [];
    fields().forEach(function (f) { var m = problemOf(f); mark(f, m); if (m) bad.push(f); });
    if (bad.length) {
      showBox(T.summary.replace('{n}', bad.length));
      box.firstElementChild.setAttribute('data-local', '');
      bad[0].focus();
      return;
    }
    if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
    fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text().then(function (h) { return { html: h, sent: r.redirected }; }); })
      .then(function (res) {
        var doc = new DOMParser().parseFromString(res.html, 'text/html');
        var fresh = doc.querySelector('[data-contact-result]');
        box.innerHTML = fresh ? fresh.innerHTML : '';
        var alert = box.firstElementChild;
        if (alert) alert.classList.add('cert-result-in');
        var token = doc.querySelector('input[name="_csrf"]');
        var mine = form.querySelector('input[name="_csrf"]');
        if (token && mine) mine.value = token.value;
        if (res.sent) form.reset();
      })
      .catch(function () { showBox(T.title, [T.net]); })
      .then(function () { if (btn) { btn.disabled = false; btn.classList.remove('is-loading'); } });
  });
})();
