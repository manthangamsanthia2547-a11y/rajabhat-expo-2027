<?php
declare(strict_types=1);

$data = expo_data();
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$cat = isset($_GET['cat']) ? trim((string) $_GET['cat']) : '';

$extras = [];
foreach ($data['news'] ?? [] as $n) {
    if (in_array((string) ($n['id'] ?? ''), ['31', '32', '33'], true)) {
        preg_match('/https?:\/\/[^\s<>]+/', (string) ($n['body'] ?? ''), $m);
        $extras[] = [
            'title'    => $n['title'] ?? '',
            'desc'     => $n['desc'] ?? '',
            'cat'      => 'ข้อมูลการจัดงาน',
            'meta'     => $n['date'] ?? '',
            'url'      => $m[0] ?? ($n['url'] ?? '#'),
            'download' => false,
        ];
    }
}

$docs = $extras;
foreach ($data['docs'] ?? [] as $d) {
    $d['download'] = true;
    $docs[] = $d;
}

$allCats = array_values(array_unique(array_filter(array_map(fn ($x) => (string) ($x['cat'] ?? ''), $docs))));
$filtered = array_values(array_filter($docs, function (array $doc) use ($cat, $q): bool {
    if ($cat !== '' && ($doc['cat'] ?? '') !== $cat) {
        return false;
    }
    return matches_query($q, $doc['title'] ?? '', $doc['desc'] ?? '', $doc['meta'] ?? '');
}));

echo render_page_start('documents', t('เอกสาร แบบฟอร์ม และประกาศที่เกี่ยวข้องกับการจัดงาน', 'Programme, maps, notices, forms and official downloads.'));
?>
<form method="get" action="index.php" class="<?= PANEL_CLASS ?> filter-form-card flex flex-col gap-4 sm:flex-row">
  <input type="hidden" name="page" value="documents">
  <?php if ($isEn): ?><input type="hidden" name="lang" value="en"><?php endif; ?>
  <?= render_search_field($q) ?>
  <?= render_select_field($allCats, $cat) ?>
</form>

<?php if (empty($filtered)): ?>
  <?= render_empty_state() ?>
<?php else: ?>
  <ul class="<?= PANEL_CLASS ?> divide-gold-soft">
    <?php foreach ($filtered as $doc): ?>
      <li class="flex flex-wrap items-center gap-4 p-5">
        <span class="highlight-medallion highlight-medallion-sm shrink-0">
          <?= render_icon('file', 20) ?>
        </span>
        <div class="min-w-[180px] flex-1">
          <p class="text-muted-plum text-xs font-medium"><?= e(cat_label((string) ($doc['cat'] ?? ''))) ?> · <?= e((string) ($doc['meta'] ?? '')) ?></p>
          <h2 class="text-royal-ink mt-1 font-bold"><?= e((string) ($doc['title'] ?? '')) ?></h2>
          <p class="text-muted-plum mt-1 text-sm"><?= e((string) ($doc['desc'] ?? '')) ?></p>
        </div>
        <div class="flex flex-wrap gap-2.5">
          <?= render_btn((string) ($doc['url'] ?? '#'), t('เปิดดู', 'Open'), 'outline', 'external') ?>
          <?php if (!empty($doc['download'])): ?>
            <?= render_btn((string) ($doc['url'] ?? '#'), t('ดาวน์โหลด', 'Download'), 'primary', 'down') ?>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php
echo render_page_end();
