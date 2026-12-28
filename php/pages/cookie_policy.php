<?php
declare(strict_types=1);

$heads = [t('ชื่อ', 'Name'), t('ใช้ทำอะไร', 'Purpose'), t('เก็บไว้นาน', 'Kept for')];
$groups = [
    'necessary' => [
        pt('cookie_need_title'),
        pt('cookie_need'),
    ],
    'analytics' => [
        pt('cookie_stat_title'),
        pt('cookie_stat'),
    ],
];
echo render_page_start(
    'cookie-policy',
    pt('cookie_desc'),
    [t('นโยบายคุกกี้', 'Cookie Policy'), 'Cookie Policy']
);
?>
<article class="ck-policy">
  <section>
    <h2><?= e(pt('cookie_what_title')) ?></h2>
    <p><?= e(pt('cookie_what')) ?></p>
  </section>
  <?php foreach (consent_storage_list() as $key => $rows): ?>
  <section>
    <h2><?= e($groups[$key][0]) ?></h2>
    <p><?= e($groups[$key][1]) ?></p>
    <table>
      <thead><tr><?php foreach ($heads as $h): ?><th scope="col"><?= e($h) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach ($rows as [$name, $purpose, $kept]): ?>
        <tr><th scope="row"><code><?= e($name) ?></code></th><td data-h="<?= e($heads[1]) ?>"><?= e($purpose) ?></td><td data-h="<?= e($heads[2]) ?>"><?= e($kept) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php endforeach; ?>
  <section>
    <h2><?= e(pt('cookie_count_title')) ?></h2>
    <p><?= e(pt('cookie_count')) ?></p>
  </section>
  <section>
    <h2><?= e(pt('cookie_ext_title')) ?></h2>
    <p><?= e(pt('cookie_ext')) ?></p>
  </section>
  <section>
    <h2><?= e(pt('cookie_change_title')) ?></h2>
    <p><?= e(pt('cookie_change')) ?></p>
    <button type="button" class="ck-btn" data-cookie-settings hidden><?= e(t('ตั้งค่าคุกกี้', 'Cookie settings')) ?></button>
    <p><?= e(t('มีคำถาม?', 'Questions?')) ?> <a href="<?= e(page_url('contact')) ?>"><?= e(t('ติดต่อทีมงาน', 'Contact the team')) ?></a></p>
  </section>
</article>
<?= render_page_end() ?>
