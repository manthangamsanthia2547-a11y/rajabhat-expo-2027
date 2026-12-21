<?php
declare(strict_types=1);

$data = expo_data();
$speakers = $data['speakers'] ?? [];
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$spId = isset($_GET['id']) && $_GET['id'] !== '' ? (int) $_GET['id'] : null;

if ($spId !== null && isset($speakers[$spId])) {
    $sp = $speakers[$spId];
    echo render_page_start('speakers', t('ประวัติและหัวข้อบรรยายของวิทยากรผู้ทรงคุณวุฒิ', 'Speaker biography and session topic.'));
    ?>
    <article class="<?= PANEL_CLASS ?> speaker-detail-card mx-auto max-w-4xl overflow-hidden">
      <?= render_img($sp['img'] ?? '', $sp['name'] ?? '', 'aspect-[1.15] h-full w-full bg-[#f4edf7] object-cover object-[center_20%]') ?>
      <div class="speaker-detail-body">
        <span class="badge-gold-soft mb-3 inline-block rounded-full px-3 py-1 text-xs font-bold">
          <?= e(t('วิทยากรผู้ทรงคุณวุฒิ', 'Keynote Speaker')) ?>
        </span>
        <h2 class="text-royal-ink text-2xl font-extrabold"><?= e($sp['name'] ?? '') ?></h2>
        <p class="text-muted-plum mt-2 text-sm"><?= e($sp['pos'] ?? '') ?></p>
        <p class="text-imperial mt-0.5 text-sm font-semibold"><?= e($sp['org'] ?? '') ?></p>
        <p class="border-gold-soft text-royal-ink mt-4 border-t pt-4 text-base font-bold">
          “<?= e($sp['topic'] ?? '') ?>”
        </p>
        <?php if (!empty($sp['bio'])): ?>
          <p class="highlight-desc mt-3 whitespace-pre-line"><?= e($sp['bio']) ?></p>
        <?php endif; ?>
        <div class="mt-6">
          <?= render_btn(page_url('speakers'), t('กลับหน้าวิทยากรทั้งหมด', 'All speakers'), 'outline', 'left') ?>
        </div>
      </div>
    </article>
    <?php
    echo render_page_end();
    return;
}

$filtered = [];
foreach ($speakers as $idx => $sp) {
    if (matches_query($q, $sp['name'] ?? '', $sp['org'] ?? '', $sp['pos'] ?? '', $sp['topic'] ?? '', $sp['bio'] ?? '')) {
        $filtered[$idx] = $sp;
    }
}

echo render_page_start('speakers', t('ผู้ทรงคุณวุฒิและวิทยากรในงานมหกรรมวิจัย · 17 ท่าน', 'Official speaker directory · 17 distinguished speakers.'));
?>
<form method="get" action="index.php" class="<?= PANEL_CLASS ?> filter-form-card">
  <input type="hidden" name="page" value="speakers">
  <?php if ($isEn): ?><input type="hidden" name="lang" value="en"><?php endif; ?>
  <?= render_search_field($q) ?>
</form>

<?php if (empty($filtered)): ?>
  <?= render_empty_state() ?>
<?php else: ?>
  <div class="speakers-grid">
    <?php foreach ($filtered as $idx => $sp): ?>
      <article class="<?= PANEL_CLASS ?> card-soft-hover flex flex-col overflow-hidden">
        <a href="<?= e(page_url('speakers', ['id' => $idx])) ?>" class="media-zoom-frame block bg-[#f4edf7]">
          <?= render_img($sp['img'] ?? '', $sp['name'] ?? '', 'aspect-[1.18] w-full object-cover object-[center_22%]') ?>
        </a>
        <div class="flex flex-1 flex-col p-5">
          <h2 class="text-royal-ink text-lg font-bold"><?= e($sp['name'] ?? '') ?></h2>
          <p class="text-muted-plum mt-1 text-xs leading-relaxed"><?= e($sp['pos'] ?? '') ?></p>
          <p class="text-imperial mt-0.5 text-xs font-semibold"><?= e($sp['org'] ?? '') ?></p>
          <p class="border-gold-soft text-royal-ink mt-3 border-t pt-3 text-sm leading-relaxed font-semibold">
            <?= e($sp['topic'] ?? '') ?>
          </p>
          <div class="mt-auto pt-3">
            <a href="<?= e(page_url('speakers', ['id' => $idx])) ?>" class="text-imperial inline-flex min-h-10 items-center gap-1.5 text-sm font-bold hover:underline">
              <?= e(t('ดูรายละเอียด', 'View profile')) ?> <?= render_icon('arrow', 15) ?>
            </a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php
echo render_page_end();
