<?php
declare(strict_types=1);

$info  = event_info();
$facts = $info['facts'] ?? [];
$steps = [
    ['people', t('เลือกประเภทการลงทะเบียน', 'Choose a registration type'), t('ดูรายละเอียดแต่ละประเภท แล้วเลือกประเภทที่ตรงกับคุณ', 'Review the types and pick the one that fits you.')],
    ['file',   t('กรอกแบบฟอร์มลงทะเบียน', 'Fill in the form'), t('กรอกข้อมูลในแบบฟอร์ม แล้วกดยืนยันการลงทะเบียน', 'Complete the form and confirm your registration.')],
    ['cal',    t('ตรวจสอบและเข้าร่วมงาน', 'Check and attend'), t('เข้าสู่ระบบสมาชิกเพื่อตรวจสอบสถานะ แล้วมาร่วมงานตามวันที่กำหนด', 'Sign in to the member portal to check your status, then join us on the event days.')],
];

echo render_page_start(
    'register',
    t('เลือกประเภทการเข้าร่วมงาน แล้วกดไปยังแบบฟอร์มลงทะเบียน', 'Choose how you want to take part, then open the registration form.')
);
?>
<?php if (!empty($facts)): ?>
  <div class="reg-facts">
    <?php $factIcons = ['cal', 'pin', 'grad', 'flask']; ?>
    <?php foreach ($facts as $fi => $f): ?>
      <div class="reg-fact">
        <span class="reg-fact-icon" aria-hidden="true"><?= render_icon($factIcons[$fi] ?? 'star', 22) ?></span>
        <span class="reg-fact-text">
          <span class="reg-fact-value"><?= e(tr($f['value'])) ?></span>
          <span class="reg-fact-label"><?= e(tr($f['label'])) ?></span>
        </span>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="reg-section-head">
  <p class="kicker-gold"><?= e(t('ประเภทการลงทะเบียน', 'Registration types')) ?></p>
  <h2 class="reg-section-title"><?= e(t('รูปแบบการเข้าร่วมงาน', 'Ways to take part')) ?></h2>
</div>
<?= render_registration_grid() ?>

<section class="reg-steps-panel">
  <div class="reg-steps-head">
    <p class="kicker-gold"><?= e(t('ขั้นตอนการลงทะเบียน', 'How to register')) ?></p>
    <h2 class="reg-steps-title"><?= e(t('ลงทะเบียนง่าย ๆ ใน 3 ขั้นตอน', 'Register in 3 easy steps')) ?></h2>
  </div>
  <ol class="reg-steps">
    <?php foreach ($steps as $i => [$icon, $title, $desc]): ?>
      <li class="reg-step">
        <span class="service-step-num"><?= $i + 1 ?></span>
        <p class="service-step-title"><?= render_icon($icon, 16) ?> <?= e($title) ?></p>
        <p class="service-step-desc"><?= e($desc) ?></p>
      </li>
    <?php endforeach; ?>
  </ol>
</section>
<?php
echo render_page_end();
