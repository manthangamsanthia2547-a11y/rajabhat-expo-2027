<?php
declare(strict_types=1);

/** @var array<string, mixed> $checkinAccount ถูกยืนยันตัวตนใน index.php ก่อน include หน้านี้ */
$result = is_array($_SESSION['checkin_result'] ?? null) ? $_SESSION['checkin_result'] : null;
unset($_SESSION['checkin_result']);

$progress = checkin_member_progress($checkinAccount);
$typeLabel = registration_type_label((string) ($checkinAccount['participant_type'] ?? ''));

echo render_page_start(
    'checkin',
    t('สแกน QR Code ประจำจุดกิจกรรม หรือกรอกรหัสสั้นเพื่อสะสมการเข้าร่วมงาน', 'Scan an activity QR code or enter its short code to record your attendance.'),
    [t('เช็กอินกิจกรรม', 'Activity Check-in'), 'ACTIVITY CHECK-IN']
);
?>
<div class="service-layout">
  <section class="<?= PANEL_CLASS ?> border-gradient-gold service-card" aria-labelledby="checkin-heading"
    data-qr-scanner
    data-msg-opening="<?= e(t('กำลังเปิดกล้อง...', 'Opening camera...')) ?>"
    data-msg-scanning="<?= e(t('เล็งกล้องไปที่ป้าย QR Code ของกิจกรรม...', 'Point the camera at the activity QR code...')) ?>"
    data-msg-found="<?= e(t('ตรวจพบ QR Code กำลังบันทึกการเช็กอิน...', 'QR code detected, recording check-in...')) ?>"
    data-msg-no-camera="<?= e(t('เบราว์เซอร์นี้ไม่รองรับการเปิดกล้อง กรุณาใช้กล้องมือถือสแกนป้าย QR โดยตรง หรือกรอกรหัสกิจกรรมด้านล่าง', 'Camera access is not available here. Scan the QR sign with your phone camera or enter the short code below.')) ?>"
    data-msg-no-detector="<?= e(t('เบราว์เซอร์นี้ไม่รองรับตัวอ่าน QR ในหน้าเว็บ กรุณาเปิดกล้องมือถือสแกนป้าย QR โดยตรง หรือกรอกรหัสสั้น 6 หลักด้านล่าง', 'In-browser QR scanning is not supported on this browser. Use your phone camera on the QR sign or enter the short code below.')) ?>"
    data-msg-denied="<?= e(t('ไม่สามารถเปิดกล้องได้ กรุณาอนุญาตการใช้กล้องหรือกรอกรหัสกิจกรรมด้านล่างแทน', 'Unable to open camera. Please allow camera permission or enter the code below.')) ?>">
    <div class="highlight-medallion service-card-medallion">
      <?= render_icon('search', 24) ?>
    </div>
    <h2 id="checkin-heading" class="text-royal-ink service-card-title text-xl font-bold">
      <?= e(t('บันทึกการเข้าร่วมกิจกรรม', 'Record activity attendance')) ?>
    </h2>
    <p class="highlight-desc service-card-desc">
      <?= e(t('ประเภทผู้เข้าร่วมของคุณ:', 'Your participant type:')) ?> <strong><?= e($typeLabel) ?></strong>
    </p>

    <?php if ($result !== null): ?>
      <?php $isOk = !empty($result['ok']); ?>
      <div class="cert-result <?= $isOk ? 'cert-result-in cert-result-ok' : '' ?>" role="<?= $isOk ? 'status' : 'alert' ?>">
        <span class="cert-result-icon"><?= render_icon($isOk ? 'star' : 'close', 16) ?></span>
        <div>
          <p class="cert-result-title"><?= e((string) ($result['message'] ?? '')) ?></p>
          <?php if (is_array($result['activity'] ?? null)): ?>
            <p class="cert-result-desc">
              <?= e((string) ($result['activity']['title'] ?? '')) ?>
              <?php if (trim((string) ($result['activity']['location'] ?? '')) !== ''): ?>
                · <?= e((string) $result['activity']['location']) ?>
              <?php endif; ?>
            </p>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!$progress['supported']): ?>
      <div class="cert-result" role="status">
        <span class="cert-result-icon"><?= render_icon('people', 16) ?></span>
        <div>
          <p class="cert-result-title"><?= e(t('ประเภทการลงทะเบียนนี้ไม่เข้าร่วมระบบสะสมกิจกรรม', 'This registration type does not use activity check-in')) ?></p>
          <p class="cert-result-desc"><?= e(t('ระบบเช็กอินด้วย QR รองรับผู้เข้าร่วมรายบุคคล ผู้นำเสนอผลงาน และผู้จัดบูธ', 'QR check-in is available for individual participants, presenters, and booth exhibitors.')) ?></p>
        </div>
      </div>
    <?php else: ?>
      <div class="mt-4">
        <div class="service-card-actions">
          <button type="button" class="service-login-submit" data-qr-start>
            <span><?= e(t('เปิดกล้องสแกน QR Code', 'Open camera to scan QR')) ?></span>
            <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
          </button>
          <button type="button" class="reg-reset" data-qr-stop hidden><?= e(t('ปิดกล้อง', 'Stop camera')) ?></button>
        </div>
        <p class="highlight-desc mt-2" data-qr-status aria-live="polite"></p>
        <div class="mt-3" data-qr-video-wrap hidden>
          <video class="w-full rounded-2xl border border-gold-champagne/40 bg-black" data-qr-video muted playsinline></video>
        </div>
      </div>

      <form action="<?= e(page_url('checkin')) ?>" method="post" class="service-login-form mt-5" data-qr-form>
        <?= csrf_field() ?>
        <input type="hidden" name="method" value="manual">
        <label class="service-field">
          <span class="service-field-label"><?= e(t('หรือกรอกรหัสกิจกรรม (รหัสสั้น 6 หลัก / รหัส QR)', 'Or enter activity code (6-character short code / QR code)')) ?></span>
          <input type="text" name="code" required maxlength="64" autocomplete="off" placeholder="<?= e(t('เช่น AB12CD หรือ ACT-...', 'e.g. AB12CD or ACT-...')) ?>" class="<?= FIELD_CLASS ?>">
        </label>
        <div class="service-card-actions">
          <button type="submit" class="service-login-submit">
            <span><?= e(t('ยืนยันการเช็กอิน', 'Confirm check-in')) ?></span>
            <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
          </button>
          <a href="<?= e(page_url('profile')) ?>" class="reg-reset"><?= e(t('กลับหน้าโปรไฟล์', 'Back to profile')) ?></a>
        </div>
      </form>
    <?php endif; ?>
  </section>

  <aside class="service-aside">
    <p class="kicker-gold service-aside-kicker"><?= e(t('ความคืบหน้าการเข้าร่วมงาน', 'ATTENDANCE PROGRESS')) ?></p>
    <h2 class="service-aside-title">
      <?= $progress['passed']
          ? e(t('ผ่านเกณฑ์รับเกียรติบัตรแล้ว!', 'Certificate criteria completed!'))
          : e(t('สะสมกิจกรรมเพื่อรับเกียรติบัตร', 'Collect activities for your certificate')) ?>
    </h2>

    <?php if ($progress['supported']): ?>
      <div class="cert-result <?= $progress['passed'] ? 'cert-result-in cert-result-ok' : 'cert-result-info' ?> mb-4" role="status">
        <span class="cert-result-icon"><?= render_icon($progress['passed'] ? 'trophy' : 'file', 16) ?></span>
        <div>
          <p class="cert-result-title">
            <?= e(t('เข้าร่วมแล้ว', 'Completed')) ?> <?= (int) $progress['completed_count'] ?> / <?= (int) $progress['min_required'] ?> <?= e(t('กิจกรรม', 'activities')) ?>
          </p>
          <p class="cert-result-desc">
            <?php if ((int) $progress['mandatory_total'] > 0): ?>
              <?= e(t('กิจกรรมบังคับ:', 'Mandatory:')) ?> <?= (int) $progress['mandatory_completed'] ?> / <?= (int) $progress['mandatory_total'] ?> ·
            <?php endif; ?>
            <?= $progress['passed']
                ? e(t('คุณผ่านเกณฑ์การเข้าร่วมงานและมีสิทธิ์รับเกียรติบัตรแล้ว', 'You have met all requirements for the event certificate.'))
                : e(t('สแกน QR กิจกรรมให้ครบตามเกณฑ์เพื่อปลดล็อกสิทธิ์รับเกียรติบัตร', 'Complete the required activities to unlock your certificate.')) ?>
          </p>
        </div>
      </div>

      <?php if ($progress['passed']): ?>
        <div class="mb-5">
          <a href="<?= e(page_url('certificates')) ?>" class="service-login-submit">
            <span><?= e(t('ไปยังหน้าใบประกาศนียบัตร', 'Go to certificates')) ?></span>
            <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
          </a>
        </div>
      <?php endif; ?>

      <?php if ($progress['activities'] !== []): ?>
        <ol class="service-steps">
          <?php foreach ($progress['activities'] as $i => $act): ?>
            <li class="service-step">
              <span class="service-step-num"><?= $act['checked_in'] ? '✓' : ($i + 1) ?></span>
              <div>
                <p class="service-step-title">
                  <?= e($act['title']) ?>
                  <?php if ($act['is_mandatory']): ?>
                    <strong>[<?= e(t('บังคับ', 'Required')) ?>]</strong>
                  <?php endif; ?>
                </p>
                <p class="service-step-desc">
                  <?php if ($act['checked_in']): ?>
                    <?= e(t('เช็กอินแล้วเมื่อ ', 'Checked in at ') . checkin_format_datetime((string) $act['checked_in_at'])) ?>
                  <?php else: ?>
                    <?= e(t('ยังไม่เช็กอิน', 'Not checked in yet')) ?>
                    <?php if ($act['location'] !== ''): ?> · <?= e($act['location']) ?><?php endif; ?>
                  <?php endif; ?>
                </p>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?>
        <p class="highlight-desc"><?= e(t('ยังไม่มีกิจกรรมที่เปิดให้เช็กอินในขณะนี้', 'No check-in activities are open yet.')) ?></p>
      <?php endif; ?>
    <?php endif; ?>
  </aside>
</div>
<script defer src="<?= e(asset_url('assets/js/jsQR.js')) ?>"></script>
<script defer src="<?= e(asset_url('assets/js/checkin-scanner.js')) ?>"></script>
<?php
echo render_page_end();
