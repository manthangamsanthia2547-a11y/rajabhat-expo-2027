<?php
declare(strict_types=1);
// เมนูช่วยการเข้าถึง — ทำงานร่วมกับ assets/js/a11y-init.js (ใส่ค่าที่จำไว้ก่อนวาดหน้า) และ accessibility.js (ปุ่มและ tooltip)
$a11yToggles = [
    'contrast' => t('ความต่างสีสูง', 'High contrast'),
    'gray'     => t('โหมดขาวดำ', 'Black and white'),
    'links'    => t('ขีดเส้นใต้ลิงก์', 'Underline links'),
    'still'    => t('หยุดภาพเคลื่อนไหว', 'Stop animations'),
];
?>
  <div id="a11y" class="a11y" hidden>
    <button type="button" id="a11y-btn" class="a11y-btn" aria-expanded="false" aria-controls="a11y-panel" aria-label="<?= e(t('เมนูช่วยการเข้าถึง', 'Accessibility menu')) ?>">
      <svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="4.2" r="1.7" fill="currentColor" stroke="none"/><path d="M4.5 8.5c2.4.8 5 1.2 7.500 1.200s5.100-.4 7.500-1.200M12 9.700v4.800M12 14.500l-3 6M12 14.500l3 6"/></svg>
    </button>
    <div id="a11y-panel" class="a11y-panel" role="dialog" aria-labelledby="a11y-title" hidden>
      <div class="a11y-head">
        <h2 id="a11y-title"><?= e(t('ช่วยการเข้าถึง', 'Accessibility')) ?></h2>
        <button type="button" class="a11y-x" data-a11y-close aria-label="<?= e(t('ปิดเมนู', 'Close menu')) ?>">&times;</button>
      </div>
      <div class="a11y-size" role="group" aria-label="<?= e(t('ขนาดตัวอักษร', 'Text size')) ?>">
        <button type="button" data-a11y-size="-1" aria-label="<?= e(t('ลดขนาดตัวอักษร', 'Smaller text')) ?>">A−</button>
        <span id="a11y-size-now" role="status" data-names="<?= e(t('ปกติ|ใหญ่|ใหญ่มาก|ใหญ่ที่สุด', 'Normal|Large|Larger|Largest')) ?>"></span>
        <button type="button" data-a11y-size="1" aria-label="<?= e(t('เพิ่มขนาดตัวอักษร', 'Larger text')) ?>">A+</button>
      </div>
      <?php foreach ($a11yToggles as $k => $label): ?>
      <button type="button" class="a11y-opt" role="switch" aria-checked="false" data-a11y-toggle="<?= e($k) ?>"><span><?= e($label) ?></span><i aria-hidden="true"></i></button>
      <?php endforeach; ?>
      <button type="button" class="a11y-reset" data-a11y-reset><?= e(t('คืนค่าเดิม', 'Reset')) ?></button>
    </div>
  </div>
