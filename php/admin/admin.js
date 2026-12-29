/* สคริปต์เสริมของแอดมิน (ไฟล์แยก ไม่ใช้ inline script ตาม CSP script-src 'self'):
   ดูตัวอย่างรูปก่อนอัปโหลด, คัดลอกลิงก์, กล่องยืนยันการลบ, สถานะกำลังบันทึก */
(function () {
  'use strict';

  // ปุ่มสลับโหมดสีดำ/สีขาว: จำไว้ในคุกกี้ 1 ปี หน้าถัดไปเซิร์ฟเวอร์จึงแสดงสีเดิมทันที
  var themeBtn = document.querySelector('[data-theme-toggle]');
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      var dark = document.body.classList.toggle('dark');
      themeBtn.setAttribute('aria-pressed', dark ? 'true' : 'false');
      document.cookie = 'admin_theme=' + (dark ? 'dark' : 'light') + '; path=' + location.pathname.replace(/[^/]*$/, '')
        + '; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    });
  }

  // ลิงก์มาที่หมวดในหน้าตั้งค่า (#contact ฯลฯ): เปิดหมวดที่พับอยู่ให้
  var target = location.hash.length > 1 && document.getElementById(location.hash.slice(1));
  if (target && target.tagName === 'DETAILS') { target.open = true; target.scrollIntoView(); }
  // แถบเลือกส่วนบนมือถือ: เลื่อนให้เห็นส่วนที่เลือกอยู่
  var part = document.querySelector('.seg-parts [aria-current]');
  if (part) { part.parentNode.scrollLeft = part.offsetLeft - 20; }

  // ย่อรูปในเบราว์เซอร์ก่อนอัปโหลด: ด้านยาวไม่เกิน 1920 px เป็น WebP · ย่อไม่ได้หรือไม่เล็กลงใช้ไฟล์เดิม
  var SHRINK_SIDE = 1920;
  var shrinking = [];
  var shrink = function (file) {
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) < 0 || file.size < 200 * 1024 || !window.createImageBitmap) { return Promise.resolve(file); }
    return createImageBitmap(file).then(function (bmp) {
      var k = Math.min(1, SHRINK_SIDE / Math.max(bmp.width, bmp.height));
      var c = document.createElement('canvas');
      c.width = Math.round(bmp.width * k);
      c.height = Math.round(bmp.height * k);
      c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
      return new Promise(function (done) { c.toBlob(done, 'image/webp', 0.82); });
    }).then(function (blob) {
      // บางเบราว์เซอร์ทำ WebP ไม่ได้และคืน PNG มาแทน
      if (!blob || blob.type !== 'image/webp' || blob.size >= file.size) { return file; }
      return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp' });
    }).catch(function () { return file; });
  };
  document.addEventListener('change', function (ev) {
    var input = ev.target;
    if (ev.shrunk || !input.matches || !input.matches('input[type=file][data-preview],input[type=file][name$="__files[]"]') || !input.files.length) { return; }
    ev.stopImmediatePropagation();
    input.setCustomValidity('');
    var picked = input.files;
    var job = Promise.all(Array.prototype.map.call(picked, shrink)).then(function (files) {
      shrinking.splice(shrinking.indexOf(job), 1);
      if (input.files !== picked) { return; }   // เลือกรูปใหม่ระหว่างย่อ
      var dt = new DataTransfer();
      files.forEach(function (f) { dt.items.add(f); });
      input.files = dt.files;
      var again = new Event('change', { bubbles: true });
      again.shrunk = true;
      input.dispatchEvent(again);
    });
    shrinking.push(job);
  });
  // กดบันทึกระหว่างย่อ: รอให้เสร็จแล้วส่งต่อให้เอง
  document.addEventListener('submit', function (ev) {
    if (!shrinking.length) { return; }
    ev.preventDefault();
    ev.stopImmediatePropagation();
    var form = ev.target, by = ev.submitter;
    Promise.all(shrinking).then(function () { form.requestSubmit(by || undefined); });
  }, true);

  // ตัวอย่างรูปทันทีที่เลือกไฟล์
  document.addEventListener('change', function (ev) {
    var input = ev.target;
    if (!input.matches || !input.matches('input[type=file][data-preview]')) { return; }
    var file = input.files && input.files[0];
    var imgs = document.querySelectorAll('img[data-prev-for="' + input.getAttribute('data-preview') + '"]');
    // รูปผิดชนิดหรือใหญ่เกิน: บอกทันทีและไม่ให้ส่งฟอร์ม (เซิร์ฟเวอร์ตรวจซ้ำอีกครั้ง)
    var max = Number(input.getAttribute('data-max'));
    var bad = '';
    if (file && max) {
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) < 0) { bad = 'ใช้ได้เฉพาะรูป JPG, PNG หรือ WebP'; }
      else if (file.size > max) { bad = 'รูปใหญ่เกินไป ต้องไม่เกิน ' + Math.floor(max / 1048576) + ' MB'; }
    }
    input.setCustomValidity(bad);
    if (bad) { input.reportValidity(); return; }
    if (!file || !imgs.length || !/^image\//.test(file.type)) { return; }
    var reader = new FileReader();
    reader.onload = function () {
      imgs.forEach(function (img) {
        img.src = String(reader.result);
        img.classList.remove('empty');
      });
    };
    reader.readAsDataURL(file);
  });

  // ลากไฟล์มาวางในช่องเลือกไฟล์ (ทำงานเหมือนกดเลือกไฟล์ จึงใช้ตัวอย่างและการตรวจเดียวกัน)
  var hasFiles = function (ev) { return ev.dataTransfer && Array.prototype.indexOf.call(ev.dataTransfer.types, 'Files') >= 0; };
  document.querySelectorAll('[data-dropz]').forEach(function (zone) {
    var input = zone.querySelector('input[type=file]');
    zone.addEventListener('dragover', function (ev) {
      if (!hasFiles(ev)) { return; }
      ev.preventDefault();
      ev.dataTransfer.dropEffect = 'copy';
      zone.classList.add('over');
    });
    zone.addEventListener('dragleave', function (ev) {
      if (!zone.contains(ev.relatedTarget)) { zone.classList.remove('over'); }
    });
    zone.addEventListener('drop', function (ev) {
      zone.classList.remove('over');
      if (!hasFiles(ev) || !ev.dataTransfer.files.length) { return; }
      ev.preventDefault();
      var dt = new DataTransfer();
      dt.items.add(ev.dataTransfer.files[0]);
      input.files = dt.files;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
  // วางไฟล์พลาดนอกช่อง: ไม่ให้เบราว์เซอร์เปิดไฟล์แทนหน้านี้ (ข้อมูลที่กรอกไว้จะหาย)
  if (document.querySelector('[data-dropz]')) {
    ['dragover', 'drop'].forEach(function (type) {
      document.addEventListener(type, function (ev) {
        if (hasFiles(ev) && !ev.defaultPrevented && !(ev.target.closest && ev.target.closest('.rte-area'))) { ev.preventDefault(); }
      });
    });
  }

  // ตัวอย่างลิงก์วิดีโอตามแพลตฟอร์มที่เลือก
  document.querySelectorAll('input[data-ph-from]').forEach(function (input) {
    var sel = document.getElementById(input.getAttribute('data-ph-from'));
    if (!sel) { return; }
    var map = JSON.parse(input.getAttribute('data-ph'));
    sel.addEventListener('change', function () { input.placeholder = map[sel.value] || ''; });
  });

  // dropdown เลือกส่วนของหน้า: เลือกแล้วเปิดเลย (ไม่ต้องมีปุ่ม)
  document.querySelectorAll('select[data-autosubmit]').forEach(function (sel) {
    var btn = sel.form.querySelector('button[type=submit]');
    if (btn) { btn.hidden = true; }
    sel.addEventListener('change', function () { sel.form.submit(); });
  });

  // เมนูเว็บไซต์: ช่องลิงก์แสดงเฉพาะเมื่อเลือก "ลิงก์อื่น"
  var menuPage = document.getElementById('f_page');
  var menuUrl = document.getElementById('f_url');
  if (menuPage && menuUrl) {
    var menuSync = function () {
      var on = menuPage.value === 'url';
      menuUrl.closest('.frow').hidden = !on;
      menuUrl.required = on;
    };
    menuPage.addEventListener('change', menuSync);
    menuSync();
  }

  // ปรับขนาดมาสคอต: − / + พร้อมตัวอย่างเท่าขนาดบนเว็บ (จอคอมพิวเตอร์)
  var ms = document.querySelector('[data-mascot-size]');
  if (ms) {
    var msIn = ms.querySelector('input');
    var msSync = function () {
      var v = Math.min(Number(msIn.max), Math.max(Number(msIn.min), Number(msIn.value) || 100));
      var img = ms.querySelector('img');
      img.style.width = (104 * v / 100) + 'px';
      img.style.maxHeight = (170 * v / 100) + 'px';
      ms.querySelector('[data-step="-10"]').disabled = v <= Number(msIn.min);
      ms.querySelector('[data-step="10"]').disabled = v >= Number(msIn.max);
      return v;
    };
    ms.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-step]');
      if (!b) { return; }
      var step = Number(b.getAttribute('data-step'));
      msIn.value = String(step === 0 ? 100 : Math.min(Number(msIn.max), Math.max(Number(msIn.min), msSync() + step)));
      msSync();
    });
    msIn.addEventListener('input', msSync);
    msSync();
  }

  // เพิ่ม/ลบสถานที่จัดงานในหน้าตั้งค่า (มีผลเมื่อกดบันทึก)
  var venues = document.querySelector('[data-venues]');
  var venueAdd = document.querySelector('[data-venue-add]');
  if (venues && venueAdd) {
    var venueNext = venues.children.length;
    var venueSync = function () {
      var cards = venues.querySelectorAll('[data-venue]');
      cards.forEach(function (c, i) { c.querySelector('[data-venue-no]').textContent = 'สถานที่ ' + (i + 1); });
      document.querySelector('[data-venue-count]').textContent = cards.length + ' แห่ง';
      venueAdd.disabled = cards.length >= Number(venues.getAttribute('data-max'));
    };
    venueAdd.addEventListener('click', function () {
      venues.insertAdjacentHTML('beforeend', document.getElementById('venue-tpl').innerHTML.replace(/__i__/g, String(venueNext++)));
      venueSync();
      venues.lastElementChild.querySelector('input').focus();
    });
    venues.addEventListener('click', function (ev) {
      var del = ev.target.closest('[data-venue-del]');
      if (!del) { return; }
      del.closest('[data-venue]').remove();
      venueSync();
      venueAdd.focus();
    });
    venueSync();
  }

  // คัดลอกลิงก์ไฟล์ในหน้าคลังไฟล์
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest ? ev.target.closest('[data-copy],[data-copy-text]') : null;
    if (!btn) { return; }
    var plain = btn.getAttribute('data-copy-text');
    var url = plain !== null ? plain : new URL('../' + btn.getAttribute('data-copy'), window.location.href).href;
    var done = function () {
      var old = btn.innerHTML;
      btn.classList.add('copied');
      btn.textContent = plain !== null ? 'คัดลอกแล้ว' : 'คัดลอกลิงก์แล้ว';
      setTimeout(function () { btn.classList.remove('copied'); btn.innerHTML = old; }, 1600);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(url).then(done, function () { fallback(url, done); });
    } else {
      fallback(url, done);
    }
  });

  // ---------- กล่องยืนยันการลบ ----------
  // ลิงก์ลบมี href ไปหน้ายืนยัน (ใช้ได้แม้ไม่มี JS) และ data-del = URL ของคำสั่งลบ (POST + CSRF ในฟอร์มของกล่อง)
  var dlg = document.getElementById('del-dlg');
  var lastTrigger = null;
  if (dlg && typeof dlg.showModal === 'function') {
    document.addEventListener('click', function (ev) {
      var link = ev.target.closest ? ev.target.closest('a[data-del]') : null;
      if (!link) { return; }
      var url = new URL(link.getAttribute('data-del'), window.location.href);
      if (url.origin !== window.location.origin || url.searchParams.get('a') !== 'delete_do') { return; }
      ev.preventDefault();
      lastTrigger = link;
      document.getElementById('del-form').setAttribute('action', url.pathname + url.search);
      document.getElementById('del-label').textContent = link.getAttribute('data-label') || 'รายการนี้';
      document.getElementById('del-note').textContent = link.hasAttribute('data-undo')
        ? 'กู้คืนได้ที่ ตั้งค่า › ประวัติการแก้ไข' : 'เมื่อลบแล้วจะไม่สามารถกู้คืนได้';
      resetBusy(dlg);
      dlg.showModal();
      var cancel = dlg.querySelector('.dlg-act [data-close]');
      if (cancel) { cancel.focus(); }   // โฟกัสที่ "ยกเลิก" กันกดลบโดยไม่ตั้งใจ
    });
    dlg.addEventListener('click', function (ev) {
      if (ev.target.closest && ev.target.closest('[data-close]')) { dlg.close(); return; }
      if (ev.target === dlg) { dlg.close(); }   // คลิกพื้นหลังนอกกล่อง
    });
    dlg.addEventListener('close', function () {
      if (lastTrigger) { lastTrigger.focus(); lastTrigger = null; }
    });
  }

  // ---------- สถานะกำลังบันทึก: กันกดซ้ำและบอกผู้ใช้ว่ากำลังทำงาน ----------
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (ev.defaultPrevented || !form.querySelector) { return; }
    if (form.getAttribute('data-sending') === '1') { ev.preventDefault(); return; }
    var btn = form.querySelector('button[type=submit][data-busy]');
    if (!btn) { return; }
    form.setAttribute('data-sending', '1');
    form.setAttribute('aria-busy', 'true');
    btn.setAttribute('data-label', btn.innerHTML);
    var spin = document.createElement('span');
    spin.className = 'spin';
    spin.setAttribute('aria-hidden', 'true');
    btn.textContent = '';
    btn.appendChild(spin);
    btn.appendChild(document.createTextNode(btn.getAttribute('data-busy')));
    window.setTimeout(function () { btn.disabled = true; }, 0);   // ปิดหลังส่งแล้ว เพื่อไม่ให้ยกเลิกการส่ง
  });

  // กลับมาหน้านี้ด้วยปุ่มย้อนกลับของเบราว์เซอร์ → คืนปุ่มให้ใช้ได้
  window.addEventListener('pageshow', function () { resetBusy(document); });

  function resetBusy(root) {
    var forms = root.querySelectorAll('form[data-sending]');
    for (var i = 0; i < forms.length; i++) {
      forms[i].removeAttribute('data-sending');
      forms[i].removeAttribute('aria-busy');
      var b = forms[i].querySelector('button[data-label]');
      if (b) { b.innerHTML = b.getAttribute('data-label'); b.removeAttribute('data-label'); b.disabled = false; }
    }
  }

  function fallback(text, done) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.className = 'copy-tmp';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); done(); } catch (e) { /* ignore */ }
    document.body.removeChild(ta);
  }

  document.addEventListener('click', function (ev) {
    if (!ev.target) return;
    if (ev.target.closest && ev.target.closest('[data-print-page]')) {
      window.print();
      return;
    }
    var openBtn = ev.target.closest && ev.target.closest('[data-modal-open]');
    if (openBtn) {
      var dlg = document.getElementById(openBtn.getAttribute('data-modal-open') || '');
      if (dlg && typeof dlg.showModal === 'function') {
        dlg.showModal();
        var first = dlg.querySelector('input:not([type="hidden"])');
        if (first) first.focus();
      }
      return;
    }
    var closeBtn = ev.target.closest && ev.target.closest('[data-modal-close]');
    if (closeBtn) {
      var parentDlg = closeBtn.closest('dialog');
      if (parentDlg) parentDlg.close();
      return;
    }
    if (ev.target.tagName === 'DIALOG' && ev.target.classList.contains('adm-modal')) {
      ev.target.close();
    }
  });

  // ดาวน์โหลดป้าย QR แบบ PNG พร้อมชื่อกิจกรรมภาษาไทย (วาดจาก SVG Poster ลง Canvas 2x คมชัด)
  var qrDlForm = document.querySelector('[data-qr-dl-form]');
  if (qrDlForm) {
    qrDlForm.addEventListener('submit', function (ev) {
      var fmtSel = qrDlForm.querySelector('select[name="fmt"]');
      if (!fmtSel || fmtSel.value !== 'png') { return; }
      var posterImg = document.querySelector('[data-qr-poster-img]');
      if (!posterImg || !posterImg.src) { return; }
      ev.preventDefault();
      var baseName = qrDlForm.getAttribute('data-qr-filename') || 'activity-qr';
      var render = function (imgEl) {
        try {
          var canvas = document.createElement('canvas');
          canvas.width = 1200;
          canvas.height = 1600;
          var ctx = canvas.getContext('2d');
          ctx.fillStyle = '#ffffff';
          ctx.fillRect(0, 0, canvas.width, canvas.height);
          ctx.drawImage(imgEl, 0, 0, canvas.width, canvas.height);
          canvas.toBlob(function (blob) {
            if (!blob) { qrDlForm.submit(); return; }
            var objUrl = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = objUrl;
            a.download = baseName + '.png';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(function () { URL.revokeObjectURL(objUrl); }, 2000);
          }, 'image/png');
        } catch (e) {
          qrDlForm.submit();
        }
      };
      if (posterImg.complete && posterImg.naturalWidth > 0) {
        render(posterImg);
      } else {
        var tmp = new Image();
        tmp.onload = function () { render(tmp); };
        tmp.onerror = function () { qrDlForm.submit(); };
        tmp.src = posterImg.src;
      }
    });
  }
})();

/* แก้หน้าเว็บ: แถวข้อความโชว์ข้อความที่กำลังพิมพ์ และบอกว่ายังไม่ได้บันทึก */
(function () {
  document.querySelectorAll('details.tx').forEach(function (row) {
    var small = row.querySelector('summary small'), tag = row.querySelector('summary u'), th = row.querySelector('.lt input,.lt textarea');
    var fields = Array.prototype.slice.call(row.querySelectorAll('.lt input,.lt textarea'));
    var draw = function () {
      var changed = fields.some(function (i) { return i.value !== i.defaultValue; });
      small.textContent = th.value.trim() || small.dataset.empty;
      row.classList.toggle('changed', changed);
      tag.textContent = changed ? 'ยังไม่บันทึก' : (row.open ? 'ปิด' : 'แก้ไข');
    };
    row.addEventListener('input', draw);
    row.addEventListener('toggle', function () { draw(); if (row.open) { th.focus({ preventScroll: true }); } });
    row.addEventListener('invalid', function () { row.open = true; row.closest('.txbox').open = true; }, true);
    draw();
  });
})();

/* จอมือถือ: ตารางรายการแสดงเป็นการ์ด (หัวคอลัมน์ไปอยู่หน้าค่าแต่ละช่อง) */
(function () {
  document.querySelectorAll('.grid-table').forEach(function (table) {
    var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
    if (!heads.length) { return; }
    table.querySelectorAll('tbody tr').forEach(function (tr) {
      if (tr.cells.length !== heads.length) { return; }
      var main = tr.querySelector('.row-t');
      main = main ? main.closest('td') : (tr.cells[heads.indexOf('หัวข้อ')] || null);
      Array.prototype.forEach.call(tr.cells, function (td, i) {
        td.setAttribute('data-label', heads[i]);
        var text = td.textContent.trim();
        if (heads[i] === '#' || heads[i] === 'อัปเดต' || heads[i] === 'เข้าชม' || ((text === '' || text === '—') && !td.querySelector('img,button,a'))) { td.classList.add('tc-skip'); return; }
        if (!main && !td.classList.contains('act') && !td.querySelector('img')&& !td.querySelector('button')) { main = td; }
      });
      if (main) { main.classList.add('tc-main'); }
      Array.prototype.forEach.call(tr.cells, function (td) {   // ห่อเนื้อหาไว้ก้อนเดียว ป้ายอยู่ซ้าย ค่าอยู่ขวา
        if (td === main || td.classList.contains('act') || td.classList.contains('tc-skip')) { return; }
        var box = document.createElement('span');
        while (td.firstChild) { box.appendChild(td.firstChild); }
        td.appendChild(box);
      });
    });
    table.classList.add('tcards');
  });
})();

// ช่องลิงก์: เลือกหน้าในเว็บจากรายการ · "ลิงก์อื่น" = เปิดช่องให้วางลิงก์เอง (ปิด JavaScript = ใช้ช่องพิมพ์ตามเดิม)
document.querySelectorAll('select[data-link-for]').forEach(function (sel) {
  var input = document.getElementById(sel.getAttribute('data-link-for'));
  if (!input) { return; }
  var gap = input.style.marginTop;
  function sync() {
    input.hidden = sel.value !== 'other';
    input.style.display = input.hidden ? 'none' : '';
    input.style.marginTop = input.hidden ? gap : '8px';
  }
  sel.hidden = false;
  sel.addEventListener('change', function () {
    input.value = sel.value === 'other' ? '' : sel.value;
    sync();
    input.dispatchEvent(new Event('input', { bubbles: true }));
    if (sel.value === 'other') { input.focus(); }
  });
  if (sel.form) { sel.form.addEventListener('reset', function () { setTimeout(sync, 0); }); }
  sync();
});
