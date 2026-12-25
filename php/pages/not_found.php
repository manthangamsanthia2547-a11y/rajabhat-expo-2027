<?php
declare(strict_types=1);

$links = [
    ['schedule', t('กำหนดการ', 'Schedule'),       'cal'],
    ['register', t('ลงทะเบียน', 'Register'),      'people'],
    ['news',     t('ข่าวสาร', 'News'),            'file'],
    ['contact',  t('ติดต่อทีมงาน', 'Contact us'), 'mic'],
];
?>
<section class="nf-stage bg-pearl relative overflow-hidden">
  <?= render_silk_wave_bg() ?>
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> nf-wrap relative z-10">
    <div class="nf-figure" aria-hidden="true">
      <span class="nf-glow"></span>
      <span class="nf-bubble"><?= e(t('หาไม่เจอครับ…', 'Can’t find it…')) ?> 🔍</span>
      <img src="<?= e(asset_url(($mascot = site_mascot())['src'])) ?>" alt="<?= e(t('มาสคอตงาน Rajabhat Expo 2027', 'Rajabhat Expo 2027 mascot')) ?>" width="<?= $mascot['w'] ?>" height="<?= $mascot['h'] ?>" decoding="async">
      <span class="nf-shadow"></span>
    </div>
    <div class="nf-text">
      <p class="nf-kicker"><?= render_diamond(14) ?> Error 404</p>
      <p class="nf-code" aria-hidden="true">4<span>0</span>4</p>
      <h1 class="nf-title"><?= e(t('ไม่พบหน้าที่ต้องการ', 'Page not found')) ?></h1>
      <p class="nf-desc"><?= e(t('ลิงก์นี้อาจพิมพ์ผิด หรือหน้านี้ถูกย้ายไปแล้ว ลองกลับไปหน้าแรก หรือเลือกหน้าที่ต้องการด้านล่างได้เลยครับ', 'The link may be mistyped, or the page has moved. Head back home, or pick a page below.')) ?></p>
      <div class="nf-actions">
        <?= render_btn(page_url(''), t('กลับหน้าแรก', 'Back to home'), 'gold', 'arrow', 'lg') ?>
      </div>
      <nav class="nf-links" aria-label="<?= e(t('หน้าที่แนะนำ', 'Suggested pages')) ?>">
        <?php foreach ($links as [$id, $label, $icon]): ?>
          <a href="<?= e(page_url($id)) ?>" class="nf-link"><?= render_icon($icon, 16) ?><span><?= e($label) ?></span></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>
</section>
