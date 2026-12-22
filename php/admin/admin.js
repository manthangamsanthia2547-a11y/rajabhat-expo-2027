/* สคริปต์เสริมของแอดมิน: ดูตัวอย่างรูปก่อนอัปโหลด + ปุ่มคัดลอกลิงก์ (ไม่ใช้ inline script ตาม CSP) */
(function () {
  'use strict';

  // ตัวอย่างรูปทันทีที่เลือกไฟล์
  document.addEventListener('change', function (ev) {
    var input = ev.target;
    if (!input.matches || !input.matches('input[type=file][data-preview]')) { return; }
    var file = input.files && input.files[0];
    var img = document.querySelector('img[data-prev-for="' + input.getAttribute('data-preview') + '"]');
    if (!file || !img || !/^image\//.test(file.type)) { return; }
    var reader = new FileReader();
    reader.onload = function () {
      img.src = String(reader.result);
      img.classList.remove('empty');
    };
    reader.readAsDataURL(file);
  });

  // คัดลอกลิงก์ไฟล์ในหน้าคลังไฟล์
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest ? ev.target.closest('[data-copy]') : null;
    if (!btn) { return; }
    var url = new URL('../' + btn.getAttribute('data-copy'), window.location.href).href;
    var done = function () {
      var old = btn.innerHTML;
      btn.classList.add('copied');
      btn.textContent = 'คัดลอกแล้ว ✓';
      setTimeout(function () { btn.classList.remove('copied'); btn.innerHTML = old; }, 1600);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(url).then(done, function () { fallback(url, done); });
    } else {
      fallback(url, done);
    }
  });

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
})();
