/* ตัวแก้ไขข้อความ (rich text) แบบเบา ไม่พึ่งไลบรารีภายนอก
 * - เนื้อหาถูกกรองซ้ำที่ฝั่งเซิร์ฟเวอร์ (lib/richtext.php) ก่อนบันทึกเสมอ
 * - ไม่ใช้ inline style: สี/จัดแนวใช้ <font color> และ align ซึ่ง CSP ของแอดมินอนุญาต */
(function () {
  'use strict';

  function init(root) {
    var bar = root.querySelector('.rte-bar');
    var area = root.querySelector('.rte-area');
    var source = root.querySelector('.rte-source');
    var linkbar = root.querySelector('.rte-linkbar');
    var urlInput = root.querySelector('.rte-url');
    var blockSel = root.querySelector('[data-block]');
    var colorMenu = root.querySelector('.rte-color');
    var form = source.form;
    var codeMode = false;
    var savedRange = null;
    var pending = null; // 'link' | 'image'

    area.innerHTML = source.value;
    source.required = false; // ช่องที่ซ่อนอยู่ใช้ required ไม่ได้ (ฝั่งเซิร์ฟเวอร์ตรวจให้)
    source.hidden = true;
    area.hidden = false;
    root.classList.add('rte-ready');

    try { document.execCommand('styleWithCSS', false, false); } catch (e) { /* ignore */ }
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* ignore */ }

    function saveRange() {
      var sel = window.getSelection();
      if (sel && sel.rangeCount && area.contains(sel.anchorNode)) {
        savedRange = sel.getRangeAt(0).cloneRange();
      }
    }
    function restoreRange() {
      area.focus();
      if (savedRange) {
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(savedRange);
      }
    }
    function exec(cmd, val) {
      area.focus();
      document.execCommand(cmd, false, val === undefined ? null : val);
      syncState();
    }
    function esc(s) {
      return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function openLinkbar(kind) {
      saveRange();
      pending = kind;
      urlInput.value = '';
      urlInput.placeholder = kind === 'image' ? 'https://… ที่อยู่รูปภาพ' : 'https://… ที่อยู่ลิงก์';
      linkbar.hidden = false;
      urlInput.focus();
    }
    function closeLinkbar() {
      linkbar.hidden = true;
      pending = null;
      restoreRange();
    }
    function applyLinkbar() {
      var url = urlInput.value.trim();
      var kind = pending;
      linkbar.hidden = true;
      pending = null;
      restoreRange();
      if (!url) { return; }
      if (kind === 'image') {
        exec('insertImage', url);
      } else {
        var sel = window.getSelection();
        if (sel && sel.isCollapsed) {
          exec('insertHTML', '<a href="' + esc(url) + '">' + esc(url) + '</a>');
        } else {
          exec('createLink', url);
        }
      }
    }

    // แทรกรูป: เลือกไฟล์จากเครื่อง → อัปโหลด → วางรูปตรงตำแหน่งเคอร์เซอร์
    var uploadUrl = root.getAttribute('data-upload');
    var picker = document.createElement('input');
    picker.type = 'file';
    picker.accept = root.getAttribute('data-accept') || 'image/*';
    picker.multiple = true;
    picker.hidden = true;
    root.appendChild(picker);
    var msg = document.createElement('div');
    msg.className = 'rte-msg';
    msg.hidden = true;
    bar.insertAdjacentElement('afterend', msg);

    // คำอธิบายรูป (alt): เปิดเองหลังอัปรูป หรือเมื่อคลิกรูปในเนื้อหา · พิมพ์แล้วบันทึกลงรูปทันที
    var altbar = document.createElement('div');
    altbar.className = 'rte-linkbar rte-altbar';
    altbar.hidden = true;
    altbar.innerHTML = '<label>คำอธิบายรูป<input type="text" maxlength="200" placeholder="บอกสั้นๆ ว่าในรูปมีอะไร · เว้นว่างได้ ระบบใช้ชื่อข่าวแทน"></label><button type="button" class="mini gold">เสร็จ</button>';
    msg.insertAdjacentElement('afterend', altbar);
    var altInput = altbar.querySelector('input');
    var altImg = null;
    function openAlt(img, focus) {
      altImg = img;
      altInput.value = img.getAttribute('alt') || '';
      altbar.hidden = false;
      if (focus) { altInput.focus(); }
    }
    function closeAlt() { altbar.hidden = true; altImg = null; }
    altInput.addEventListener('input', function () { if (altImg) { altImg.setAttribute('alt', altInput.value.trim()); } });
    altInput.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); closeAlt(); restoreRange(); }
    });
    altbar.querySelector('button').addEventListener('click', function () { closeAlt(); restoreRange(); });
    area.addEventListener('click', function (ev) {
      if (ev.target.tagName === 'IMG') { openAlt(ev.target, false); } else { closeAlt(); }
    });

    function showMsg(text, kind) {
      msg.textContent = text;
      msg.className = 'rte-msg ' + (kind || '');
      msg.hidden = !text;
    }
    function pickImage() {
      saveRange();
      picker.value = '';
      picker.click();
    }
    function uploadOne(file) {
      var fd = new FormData();
      var tok = form ? form.querySelector('input[name="_csrf"]') : null;
      fd.append('_csrf', tok ? tok.value : '');
      fd.append('image', file);
      return fetch(uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'เซสชันหมดอายุ กรุณาโหลดหน้าใหม่' }; }); });
    }
    picker.addEventListener('change', function () {
      var files = Array.prototype.slice.call(picker.files || []);
      if (!files.length || !uploadUrl) { return; }
      root.classList.add('rte-busy');
      showMsg('กำลังอัปโหลดรูป ' + files.length + ' ไฟล์…', 'busy');
      var errors = [];
      var lastUrl = '';
      var chain = Promise.resolve();
      files.forEach(function (file) {
        chain = chain.then(function () {
          return uploadOne(file).then(function (res) {
            if (res && res.ok && res.url) {
              restoreRange();
              exec('insertHTML', '<img src="' + esc(res.url) + '" alt=""><p><br></p>');
              saveRange();
              lastUrl = res.url;
            } else {
              errors.push(file.name + ': ' + ((res && res.error) || 'อัปโหลดไม่สำเร็จ'));
            }
          }, function () { errors.push(file.name + ': เชื่อมต่อไม่ได้'); });
        });
      });
      chain.then(function () {
        root.classList.remove('rte-busy');
        if (errors.length) { showMsg(errors.join(' / '), 'error'); } else { showMsg('', ''); }
        var added = Array.prototype.filter.call(area.querySelectorAll('img'), function (im) { return lastUrl && im.getAttribute('src') === lastUrl; }).pop();
        if (added) { openAlt(added, true); }
      });
    });

    function setCodeMode(on) {
      if (on === codeMode) { return; }
      closeAlt();
      if (on) {
        source.value = area.innerHTML;
        area.hidden = true;
        source.hidden = false;
      } else {
        area.innerHTML = source.value;
        source.hidden = true;
        area.hidden = false;
      }
      codeMode = on;
      root.classList.toggle('rte-code', on);
      var b = bar.querySelector('[data-cmd="code"]');
      if (b) { b.classList.toggle('on', on); }
    }

    function tableHtml() {
      var cell = function (t) { return '<' + t + '><br></' + t + '>'; };
      var row = function (t) { return '<tr>' + cell(t) + cell(t) + cell(t) + '</tr>'; };
      return '<table><thead>' + row('th') + '</thead><tbody>' + row('td') + row('td') + '</tbody></table><p><br></p>';
    }

    function syncState() {
      if (codeMode) { return; }
      ['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList',
        'justifyLeft', 'justifyCenter', 'justifyRight', 'justifyFull'].forEach(function (c) {
        var b = bar.querySelector('[data-cmd="' + c + '"]');
        if (b) {
          var on = false;
          try { on = document.queryCommandState(c); } catch (e) { /* ignore */ }
          b.classList.toggle('on', on);
        }
      });
      try {
        var blk = (document.queryCommandValue('formatBlock') || '').toLowerCase().replace(/[<>]/g, '');
        blockSel.value = ['h2', 'h3', 'h4', 'blockquote'].indexOf(blk) >= 0 ? blk : 'p';
      } catch (e) { /* ignore */ }
    }

    // ปุ่มบนแถบเครื่องมือ: ใช้ mousedown + preventDefault เพื่อไม่ให้เสียตำแหน่งเคอร์เซอร์
    bar.addEventListener('mousedown', function (ev) {
      var t = ev.target;
      if (t.closest('select, summary, input')) { return; }
      if (t.closest('button')) { ev.preventDefault(); }
    });

    bar.addEventListener('click', function (ev) {
      var colorBtn = ev.target.closest('[data-color]');
      if (colorBtn) {
        restoreRange();
        exec('foreColor', colorBtn.getAttribute('data-color'));
        colorMenu.open = false;
        return;
      }
      var btn = ev.target.closest('[data-cmd]');
      if (!btn) { return; }
      var cmd = btn.getAttribute('data-cmd');
      if (cmd === 'code') { setCodeMode(!codeMode); return; }
      if (cmd === 'fullscreen') {
        root.classList.toggle('rte-full');
        document.body.classList.toggle('rte-lock', root.classList.contains('rte-full'));
        btn.classList.toggle('on', root.classList.contains('rte-full'));
        return;
      }
      if (codeMode) { return; }
      switch (cmd) {
        case 'link': openLinkbar('link'); break;
        case 'image': pickImage(); break;
        case 'table': exec('insertHTML', tableHtml()); break;
        case 'hr': exec('insertHorizontalRule'); break;
        default: exec(cmd);
      }
    });

    blockSel.addEventListener('change', function () {
      if (codeMode) { return; }
      restoreRange();
      exec('formatBlock', '<' + blockSel.value + '>');
    });

    colorMenu.addEventListener('toggle', function () { if (colorMenu.open) { saveRange(); } });

    root.querySelector('.rte-ok').addEventListener('click', applyLinkbar);
    root.querySelector('.rte-cancel').addEventListener('click', closeLinkbar);
    urlInput.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter') { ev.preventDefault(); applyLinkbar(); }
      if (ev.key === 'Escape') { ev.preventDefault(); closeLinkbar(); }
    });

    area.addEventListener('keyup', function () { saveRange(); syncState(); });
    area.addEventListener('mouseup', function () { saveRange(); syncState(); });
    area.addEventListener('blur', saveRange);
    area.addEventListener('keydown', function (ev) {
      if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') { ev.preventDefault(); openLinkbar('link'); }
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && root.classList.contains('rte-full') && linkbar.hidden) {
        root.classList.remove('rte-full');
        document.body.classList.remove('rte-lock');
      }
    });

    // วางข้อความ: รับเฉพาะข้อความธรรมดา (กัน style แปลกๆ จาก Word/เว็บอื่น)
    area.addEventListener('paste', function (ev) {
      var cd = ev.clipboardData;
      if (!cd) { return; }
      ev.preventDefault();
      var text = cd.getData('text/plain');
      exec('insertText', text);
    });

    if (form) {
      form.addEventListener('submit', function () {
        if (!codeMode) { source.value = area.innerHTML; }
      });
      form.addEventListener('reset', function () {
        setTimeout(function () {
          if (codeMode) { setCodeMode(false); }
          area.innerHTML = source.value;
        }, 0);
      });
    }
  }

  var roots = document.querySelectorAll('[data-rte]');
  for (var i = 0; i < roots.length; i++) { init(roots[i]); }
})();
