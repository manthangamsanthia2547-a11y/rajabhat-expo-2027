(function () {
  'use strict';

  var EYE_OPEN = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a21.8 21.8 0 0 1 5.06-5.94"/><path d="M9.9 4.24A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a21.8 21.8 0 0 1-3.17 4.35"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M2 2l20 20"/></svg>';

  var isEn = (document.documentElement.lang || '').toLowerCase().indexOf('en') === 0;
  var labelShow = isEn ? 'Show password' : 'แสดงรหัสผ่าน';
  var labelHide = isEn ? 'Hide password' : 'ซ่อนรหัสผ่าน';

  function enhance(input) {
    if (!input || input.dataset.pwEnhanced === '1') return;
    input.dataset.pwEnhanced = '1';

    var wrap = document.createElement('span');
    wrap.className = 'pw-field-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-toggle-btn';
    btn.setAttribute('aria-label', labelShow);
    btn.setAttribute('aria-pressed', 'false');
    btn.title = labelShow;
    btn.innerHTML = EYE_OPEN;

    btn.addEventListener('click', function () {
      var showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
      btn.setAttribute('aria-label', showing ? labelShow : labelHide);
      btn.title = showing ? labelShow : labelHide;
      btn.innerHTML = showing ? EYE_OPEN : EYE_OFF;
      input.focus();
    });

    wrap.appendChild(btn);
  }

  var inputs = document.querySelectorAll('.service-login-form input[type="password"], .reg-form input[type="password"], input[type="password"][data-pw-toggle]');
  for (var i = 0; i < inputs.length; i++) {
    enhance(inputs[i]);
  }
})();
