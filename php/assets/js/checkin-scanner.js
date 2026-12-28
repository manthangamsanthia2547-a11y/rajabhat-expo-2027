(function () {
  'use strict';

  var root = document.querySelector('[data-qr-scanner]');
  if (!root) return;

  var startBtn = root.querySelector('[data-qr-start]');
  var stopBtn = root.querySelector('[data-qr-stop]');
  var videoWrap = root.querySelector('[data-qr-video-wrap]');
  var video = root.querySelector('[data-qr-video]');
  var statusEl = root.querySelector('[data-qr-status]');
  var form = root.querySelector('[data-qr-form]');
  var codeInput = form ? form.querySelector('input[name="code"]') : null;
  var methodInput = form ? form.querySelector('input[name="method"]') : null;

  var stream = null;
  var rafId = 0;
  var scanning = false;

  function setStatus(msg) {
    if (statusEl) {
      statusEl.textContent = msg;
    }
  }

  function stopCamera() {
    scanning = false;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = 0;
    }
    if (stream) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null;
    }
    if (video) {
      video.srcObject = null;
    }
    if (videoWrap) {
      videoWrap.hidden = true;
    }
    if (startBtn) startBtn.hidden = false;
    if (stopBtn) stopBtn.hidden = true;
  }

  function extractCode(raw) {
    var text = String(raw || '').trim();
    if (!text) return '';
    try {
      var u = new URL(text);
      var c = u.searchParams.get('code');
      if (c && c.trim()) return c.trim();
    } catch (e) {
      // Not a full URL; treat as raw activity code
    }
    return text;
  }

  function submitCode(code) {
    if (!form || !codeInput) return;
    codeInput.value = code;
    if (methodInput) methodInput.value = 'qr';
    stopCamera();
    setStatus(root.getAttribute('data-msg-found') || 'ตรวจพบ QR Code กำลังบันทึกการเช็กอิน...');
    form.submit();
  }

  function startCamera() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setStatus(root.getAttribute('data-msg-no-camera') || 'เบราว์เซอร์นี้ไม่รองรับการเปิดกล้อง กรุณาใช้กล้องมือถือสแกนป้าย QR โดยตรง หรือกรอกรหัสกิจกรรมด้านล่าง');
      return;
    }
    if (typeof window.BarcodeDetector !== 'function') {
      setStatus(root.getAttribute('data-msg-no-detector') || 'เบราว์เซอร์นี้ไม่รองรับตัวอ่าน QR ในหน้าเว็บ กรุณาเปิดกล้องมือถือสแกนป้าย QR โดยตรง หรือกรอกรหัสสั้น 6 หลักด้านล่าง');
      return;
    }

    var detector = new window.BarcodeDetector({ formats: ['qr_code'] });
    setStatus(root.getAttribute('data-msg-opening') || 'กำลังเปิดกล้อง...');

    navigator.mediaDevices.getUserMedia({
      video: { facingMode: { ideal: 'environment' } },
      audio: false
    }).then(function (mediaStream) {
      stream = mediaStream;
      if (video) {
        video.srcObject = stream;
        video.setAttribute('playsinline', 'true');
        video.play();
      }
      if (videoWrap) videoWrap.hidden = false;
      if (startBtn) startBtn.hidden = true;
      if (stopBtn) stopBtn.hidden = false;
      scanning = true;
      setStatus(root.getAttribute('data-msg-scanning') || 'เล็งกล้องไปที่ป้าย QR Code ของกิจกรรม...');

      function tick() {
        if (!scanning || !video) return;
        if (video.readyState >= 2) {
          detector.detect(video).then(function (barcodes) {
            if (!scanning) return;
            if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
              var code = extractCode(barcodes[0].rawValue);
              if (code) {
                submitCode(code);
                return;
              }
            }
            rafId = requestAnimationFrame(tick);
          }).catch(function () {
            if (scanning) rafId = requestAnimationFrame(tick);
          });
        } else {
          rafId = requestAnimationFrame(tick);
        }
      }
      rafId = requestAnimationFrame(tick);
    }).catch(function () {
      stopCamera();
      setStatus(root.getAttribute('data-msg-denied') || 'ไม่สามารถเปิดกล้องได้ (ไม่ได้รับอนุญาตหรือไม่มีกล้อง) กรุณากรอกรหัสกิจกรรมด้านล่างแทน');
    });
  }

  if (startBtn) {
    startBtn.addEventListener('click', startCamera);
  }
  if (stopBtn) {
    stopBtn.addEventListener('click', function () {
      stopCamera();
      setStatus('');
    });
  }
  window.addEventListener('pagehide', stopCamera);
})();
