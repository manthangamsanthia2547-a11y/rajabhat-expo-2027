<?php
declare(strict_types=1);

$q = query_str('q');
$cat = query_str('cat');

$docs = documents_all();
$allCats = unique_cats($docs);
$filtered = filter_documents($docs, $cat, $q);

echo render_page_start('documents', t('เอกสาร แบบฟอร์ม และประกาศที่เกี่ยวข้องกับการจัดงาน', 'Programme, maps, notices, forms and official downloads.'));
?>
<div class="inner-control-dock">
  <div class="dock-header-row">
    <p class="text-royal-ink text-sm font-bold"><?= e(t('ดาวน์โหลดเอกสาร แบบฟอร์ม และประกาศทางการ', 'Official documents, forms, and announcements')) ?></p>
    <span class="dock-count-badge">
      <span class="dock-count-dot" aria-hidden="true"></span>
      <?= count($filtered) ?> <?= e(t('เอกสาร', 'documents')) ?>
    </span>
  </div>
  <form method="get" action="index.php" class="<?= PANEL_CLASS ?> filter-form-card flex flex-col gap-4 sm:flex-row">
    <input type="hidden" name="page" value="documents">
    <?php if ($isEn): ?><input type="hidden" name="lang" value="en"><?php endif; ?>
    <?= render_search_field($q) ?>
    <?= render_select_field($allCats, $cat) ?>
  </form>
</div>

<?php if (empty($filtered)): ?>
  <?= render_empty_state(empty($docs)) ?>
<?php else: ?>
  <ul class="<?= PANEL_CLASS ?> divide-gold-soft overflow-hidden">
    <?php foreach ($filtered as $doc): ?>
      <li class="doc-list-item flex flex-wrap items-center gap-4 p-5">
        <span class="highlight-medallion highlight-medallion-sm shrink-0">
          <?= render_icon('file', 20) ?>
        </span>
        <div class="min-w-[180px] flex-1">
          <div class="mb-1 flex flex-wrap items-center gap-2">
            <span class="event-cat-badge" data-cat="<?= e((string) ($doc['cat'] ?? '')) ?>"><?= e(cat_label((string) ($doc['cat'] ?? ''))) ?></span>
            <?php if (!empty($doc['meta'])): ?>
              <span class="text-muted-plum text-xs font-medium"><?= e((string) ($doc['meta'] ?? '')) ?></span>
            <?php endif; ?>
          </div>
          <h2 class="text-royal-ink mt-1 font-bold"><?= e((string) ($doc['title'] ?? '')) ?></h2>
          <p class="text-muted-plum mt-1 text-sm"><?= e((string) ($doc['desc'] ?? '')) ?></p>
        </div>
        <div class="flex flex-wrap gap-2.5">
          <?php $docUrl = trim((string) ($doc['url'] ?? '')); ?>
          <?php if ($docUrl === '' || $docUrl === '#' || is_legacy_url($docUrl)): ?>
            <span class="doc-pending"><?= render_icon('cal', 15) ?><?= e(t('เปิดให้ดาวน์โหลดเร็ว ๆ นี้', 'Coming soon')) ?></span>
          <?php else: ?>
            <?= render_btn($docUrl, t('เปิดดู', 'Open'), 'outline', 'external') ?>
            <?php if (!empty($doc['download'])): ?>
              <?= render_btn($docUrl, t('ดาวน์โหลด', 'Download'), 'primary', 'down') ?>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php
echo render_page_end();
