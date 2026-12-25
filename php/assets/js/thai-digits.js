/* แปลงเลขไทย ๐-๙ เป็นเลขอารบิก 0-9 ทันทีที่พิมพ์หรือวาง ใช้ร่วมกันทั้งหน้าเว็บและหลังบ้าน
   ยกเว้นช่องรหัสผ่านและไฟล์ · เซิร์ฟเวอร์แปลงซ้ำใน thai_digits() (lib/security.php) */
(function () {
  'use strict';

  var THAI = /[\u0E50-\u0E59]/;
  var SKIP = ['password', 'file', 'hidden', 'checkbox', 'radio', 'submit', 'button', 'reset', 'image', 'range', 'color'];

  function convert(s) {
    return s.replace(/[\u0E50-\u0E59]/g, function (c) { return String(c.charCodeAt(0) - 0x0E50); });
  }

  // ช่องรหัสผ่านที่กด "แสดงรหัสผ่าน" จะกลายเป็น type=text จึงดูชื่อช่องและ autocomplete ด้วย
  function skip(el) {
    return SKIP.indexOf(el.type) >= 0 || /pass/i.test(el.name + ' ' + el.id + ' ' + (el.getAttribute('autocomplete') || ''));
  }

  function fixField(el) {
    if (skip(el) || !THAI.test(el.value)) { return; }
    var start = null;
    var end = null;
    try { start = el.selectionStart; end = el.selectionEnd; } catch (e) { /* บางชนิดไม่มีเคอร์เซอร์ให้อ่าน */ }
    el.value = convert(el.value);
    if (start !== null) {
      try { el.setSelectionRange(start, end); } catch (e) { /* เช่น type=email */ }
    }
  }

  // กล่องเขียนเนื้อหา (contenteditable): แก้ทีละข้อความ แล้วคืนตำแหน่งเคอร์เซอร์
  function fixEditable(root) {
    if (!THAI.test(root.textContent)) { return; }
    var sel = window.getSelection();
    var pos = sel && sel.rangeCount ? [sel.anchorNode, sel.anchorOffset, sel.focusNode, sel.focusOffset] : null;
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
      if (THAI.test(walker.currentNode.nodeValue)) { walker.currentNode.nodeValue = convert(walker.currentNode.nodeValue); }
    }
    if (pos && root.contains(pos[0]) && root.contains(pos[2])) { sel.setBaseAndExtent(pos[0], pos[1], pos[2], pos[3]); }
  }

  function handle(ev) {
    var el = ev.target;
    if (ev.isComposing || !el || !el.matches) { return; }
    if (el.matches('input, textarea')) { fixField(el); } else if (el.isContentEditable) { fixEditable(el); }
  }

  // ช่อง type=number ไม่รับเลขไทยเลย จึงต้องแปลงก่อนเบราว์เซอร์ทิ้งตัวอักษร
  function insertNumber(ev, text) {
    if (ev.target.type !== 'number' || !text || !THAI.test(text)) { return; }
    ev.preventDefault();
    document.execCommand('insertText', false, convert(text));
  }

  // capture: แปลงก่อนสคริปต์อื่นของหน้าอ่านค่า
  document.addEventListener('input', handle, true);
  document.addEventListener('compositionend', handle, true);
  document.addEventListener('change', handle, true);
  document.addEventListener('beforeinput', function (ev) { insertNumber(ev, ev.data); }, true);
  document.addEventListener('paste', function (ev) {
    insertNumber(ev, ev.clipboardData ? ev.clipboardData.getData('text') : '');
  }, true);
})();
