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
      <svg aria-hidden="true" width="30" height="30" viewBox="0 0 24 24" fill="currentColor"><circle cx="18" cy="4.54" r="2"/><path d="M15 17h-2c0 1.65-1.35 3-3 3s-3-1.35-3-3 1.35-3 3-3v-2c-2.76 0-5 2.24-5 5s2.24 5 5 5 5-2.24 5-5zm3-3.5h-1.86l1.67-3.67C18.42 8.5 17.44 7 15.96 7h-5.2c-.81 0-1.54.47-1.87 1.2L8.22 10l1.92.53.65-1.53H13l-1.83 4.1c-.6 1.33.39 2.9 1.85 2.9H18v5h2v-5.5c0-1.1-.9-2-2-2z"/></svg>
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
