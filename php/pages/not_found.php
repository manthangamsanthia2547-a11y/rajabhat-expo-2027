<?php
declare(strict_types=1);

$links = [
    ['',         t('หน้าแรก', 'Home'),             'star'],
    ['schedule', t('กำหนดการ', 'Schedule'),         'cal'],
    ['register', t('ลงทะเบียน', 'Register'),        'people'],
    ['contact',  t('ติดต่อทีมงาน', 'Contact us'),   'mic'],
];

echo render_page_start(
    'not-found',
    t('ลิงก์นี้อาจพิมพ์ผิด หรือหน้านี้ถูกย้ายไปแล้ว', 'The link may be mistyped, or the page has moved.'),
    [t('ไม่พบหน้าที่ต้องการ', 'Page not found'), 'Error 404']
);
?>
<section class="<?= PANEL_CLASS ?> not-found-card">
  <span class="highlight-medallion"><?= render_icon('search', 22) ?></span>
  <p class="not-found-code" aria-hidden="true">404</p>
  <h2 class="not-found-title"><?= e(t('ขออภัย ไม่พบหน้าที่คุณกำลังค้นหา', 'Sorry, we could not find that page')) ?></h2>
  <p class="not-found-desc"><?= e(t('ลองกลับไปหน้าแรก หรือเลือกหน้าที่ต้องการด้านล่าง', 'Go back to the home page, or pick a page below.')) ?></p>
  <nav class="not-found-links" aria-label="<?= e(t('หน้าที่แนะนำ', 'Suggested pages')) ?>">
    <?php foreach ($links as [$id, $label, $icon]): ?>
      <a href="<?= e(page_url($id)) ?>" class="not-found-link"><?= render_icon($icon, 17) ?><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
</section>
<?php
echo render_page_end();
