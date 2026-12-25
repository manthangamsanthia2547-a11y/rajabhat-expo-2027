/* Registration form: friendly validation + "is everything correct?" confirm dialog.
   Messages come from data-* attributes on the form (TH / EN set by PHP). */
(function () {
  'use strict';

  function labelOf(field) {
    var wrap = field.closest('.service-field');
    var lab = wrap && wrap.querySelector('.service-field-label');
    var text = lab ? lab.textContent : (field.getAttribute('aria-label') || field.name);
    return text.replace('*', '').trim();
  }

  function fieldError(field, msg) {
    var wrap = field.closest('.service-field') || field.parentNode;
    var err = wrap.querySelector('.reg-field-error');
    if (msg) {
      if (!err) {
        err = document.createElement('p');
        err.className = 'reg-field-error';
        err.setAttribute('role', 'alert');
        wrap.appendChild(err);
      }
      err.textContent = msg;
      field.classList.add('is-invalid');
      field.setAttribute('aria-invalid', 'true');
    } else {
      if (err) err.remove();
      field.classList.remove('is-invalid');
      field.removeAttribute('aria-invalid');
    }
  }

  function checkField(field, d) {
    if (field.type === 'checkbox') return field.required && !field.checked ? d.msgAck : '';
    var v = field.type === 'password' ? (field.value || '') : (field.value || '').trim();
    if (field.required && v === '') {
      return (field.tagName === 'SELECT' ? d.msgSelect : d.msgRequired).replace('{field}', labelOf(field));
    }
    if (v !== '' && field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return d.msgEmail;
    if (v !== '' && field.type === 'tel') {
      var digits = v.replace(/\D/g, '');
      if (digits.length < 9 || digits.length > 12 || !/^[0-9+() .-]+$/.test(v)) return d.msgPhone;
    }
    if (field.type === 'password' && v !== '') {
      if (field.name === 'password' && (v.length < 12 || new TextEncoder().encode(v).length > 72)) return d.msgPassword;
      if (field.name === 'password_confirm') {
        var password = formPassword(field.form);
        if (password && v !== password.value) return d.msgPasswordMatch;
      }
    }
    return '';
  }

  function formPassword(form) {
    return form ? form.querySelector('input[name="password"]') : null;
  }

  function showSummary(form, d, count) {
    var box = form.querySelector('.reg-form-alert');
    if (!count) { if (box) box.remove(); return; }
    if (!box) {
      box = document.createElement('div');
      box.className = 'reg-form-alert';
      box.setAttribute('role', 'alert');
      form.insertBefore(box, form.firstElementChild);
    }
    box.textContent = d.msgSummary.replace('{n}', count);
  }

  function rowsForConfirm(form) {
    var rows = [];
    form.querySelectorAll('.service-field').forEach(function (wrap) {
      var f = wrap.querySelector('input, select, textarea');
      if (!f || f.type === 'hidden' || f.type === 'password' || f.type === 'checkbox') return;
      var v = (f.value || '').trim();
      if (v !== '') rows.push([labelOf(f), v]);
    });
    var members = [];
    form.querySelectorAll('.reg-member-row').forEach(function (r) {
      var parts = [];
      r.querySelectorAll('input, select').forEach(function (f) { if (f.value.trim()) parts.push(f.value.trim()); });
      if (parts.length) members.push(parts.join(' '));
    });
    return { rows: rows, members: members };
  }

  function openConfirm(form, d) {
    var data = rowsForConfirm(form);
    var dlg = document.createElement('dialog');
    dlg.className = 'reg-confirm';
    dlg.setAttribute('aria-labelledby', 'reg-confirm-title');
    var html = '<div class="reg-confirm-icon" aria-hidden="true">?</div>'
      + '<h2 id="reg-confirm-title" class="reg-confirm-title"></h2>'
      + '<p class="reg-confirm-desc"></p><dl class="reg-confirm-list"></dl>'
      + '<div class="reg-confirm-actions"><button type="button" class="reg-confirm-edit"></button>'
      + '<button type="button" class="reg-confirm-ok"></button></div>';
    dlg.innerHTML = html;
    dlg.querySelector('.reg-confirm-title').textContent = d.confirmTitle;
    dlg.querySelector('.reg-confirm-desc').textContent = d.confirmDesc;
    dlg.querySelector('.reg-confirm-edit').textContent = d.confirmEdit;
    dlg.querySelector('.reg-confirm-ok').textContent = d.confirmOk;
    var dl = dlg.querySelector('.reg-confirm-list');
    data.rows.forEach(function (r) {
      var dt = document.createElement('dt'); dt.textContent = r[0];
      var dd = document.createElement('dd'); dd.textContent = r[1];
      dl.appendChild(dt); dl.appendChild(dd);
    });
    if (data.members.length) {
      var dt = document.createElement('dt'); dt.textContent = d.membersLabel + ' (' + data.members.length + ')';
      var dd = document.createElement('dd'); dd.textContent = data.members.map(function (m, i) { return (i + 1) + '. ' + m; }).join('\n');
      dd.className = 'is-multiline';
      dl.appendChild(dt); dl.appendChild(dd);
    }
    document.body.appendChild(dlg);
    function close() { dlg.close(); dlg.remove(); }
    dlg.querySelector('.reg-confirm-edit').addEventListener('click', close);
    dlg.addEventListener('cancel', function (e) { e.preventDefault(); close(); });
    dlg.querySelector('.reg-confirm-ok').addEventListener('click', function () {
      this.disabled = true;
      form.dataset.confirmed = '1';
      form.submit();
    });
    dlg.showModal();
    dlg.querySelector('.reg-confirm-ok').focus();
  }

  document.querySelectorAll('form.reg-form[data-reg-validate]').forEach(function (form) {
    var d = form.dataset;
    form.setAttribute('novalidate', '');

    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === '1') return;
      e.preventDefault();
      var bad = [];
      form.querySelectorAll('input, select, textarea').forEach(function (f) {
        if (f.type === 'hidden' || f.closest('template') || f.closest('.reg-member-row')) return;
        var msg = checkField(f, d);
        fieldError(f, msg);
        if (msg) bad.push(f);
      });
      // group form: at least one member name
      var memberInputs = form.querySelectorAll('.reg-member-row input[name="member_name[]"]');
      if (memberInputs.length) {
        var anyName = Array.prototype.some.call(memberInputs, function (i) { return i.value.trim() !== ''; });
        var first = memberInputs[0];
        var list = first.closest('.reg-members');
        var err = list.querySelector('.reg-members-error');
        if (!anyName) {
          if (!err) {
            err = document.createElement('p');
            err.className = 'reg-field-error reg-members-error';
            err.setAttribute('role', 'alert');
            list.querySelector('.reg-member-list').after(err);
          }
          err.textContent = d.msgMembers;
          first.classList.add('is-invalid');
          bad.push(first);
        } else if (err) {
          err.remove();
          first.classList.remove('is-invalid');
        }
      }
      showSummary(form, d, bad.length);
      if (bad.length) {
        bad[0].focus();
        bad[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
      // forms without a confirm text (profile edit) are sent right away
      if (!d.confirmTitle) { form.dataset.confirmed = '1'; form.submit(); return; }
      openConfirm(form, d);
    });

    // clear a field's warning as soon as it is fixed
    form.addEventListener('input', onFix);
    form.addEventListener('change', onFix);
    function onFix(e) {
      var f = e.target;
      if (!f.classList || !f.classList.contains('is-invalid')) return;
      if (f.name === 'member_name[]') {
        if (f.value.trim()) {
          f.classList.remove('is-invalid');
          var er = form.querySelector('.reg-members-error'); if (er) er.remove();
        }
      } else if (!checkField(f, d)) {
        fieldError(f, '');
      }
      if (!form.querySelector('.is-invalid')) showSummary(form, d, 0);
    }
    form.addEventListener('reset', function () {
      form.querySelectorAll('.is-invalid').forEach(function (f) { fieldError(f, ''); });
      form.querySelectorAll('.reg-field-error').forEach(function (n) { n.remove(); });
      showSummary(form, d, 0);
    });
  });
})();
