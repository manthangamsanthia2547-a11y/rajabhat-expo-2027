<?php
declare(strict_types=1);

$steps = [
    ['people', pt('register_step1'), pt('register_step1_desc')],
    ['file',   pt('register_step2'), pt('register_step2_desc')],
    ['cal',    pt('register_step3'), pt('register_step3_desc')],
];

$notice = $_SESSION['registration_notice'] ?? null;
unset($_SESSION['registration_notice']);
$noticeText = is_array($notice) && is_string($notice[1] ?? null) ? $notice[1] : '';

echo render_page_start(
    'register',
    pt('register_desc')
);
?>
<?php if ($noticeText !== ''): ?>
  <div class="reg-form-alert mb-5" role="alert"><?= e($noticeText) ?></div>
<?php endif; ?>
<div class="reg-section-head">
  <p class="kicker-gold"><?= e(pt('register_kicker')) ?></p>
  <h2 class="reg-section-title"><?= e(pt('register_title')) ?></h2>
</div>
<?= render_registration_grid() ?>

<section class="reg-steps-panel">
  <div class="reg-steps-head">
    <p class="kicker-gold"><?= e(pt('register_steps_kicker')) ?></p>
    <h2 class="reg-steps-title"><?= e(pt('register_steps_title')) ?></h2>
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
