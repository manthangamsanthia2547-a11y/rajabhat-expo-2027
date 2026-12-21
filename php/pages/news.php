<?php
declare(strict_types=1);

$newsList = expo_data()['news'] ?? [];
$newsId = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$cat = isset($_GET['cat']) ? trim((string) $_GET['cat']) : '';
$p = max(1, isset($_GET['p']) ? (int) $_GET['p'] : 1);

if ($newsId !== '') {
    $current = null;
    foreach ($newsList as $item) {
        if ((string) ($item['id'] ?? '') === $newsId) {
            $current = $item;
            break;
        }
    }
    if ($current !== null) {
        echo render_page_start('news');
        $imgSrc = resolve_media($current['img'] ?? '') ?: MEDIA['heroBanner'];
        ?>
        <article class="<?= PANEL_CLASS ?> mx-auto max-w-4xl overflow-hidden">
          <?= render_img($imgSrc, (string) ($current['title'] ?? ''), 'max-h-[540px] w-full bg-[#f4edf7] object-contain') ?>
          <div class="p-6 sm:p-8">
            <p class="text-muted-plum text-sm font-bold">
              <?= e(cat_label((string) ($current['cat'] ?? ''))) ?> · <?= e((string) ($current['date'] ?? '')) ?> · <?= number_format((int) ($current['views'] ?? 0)) ?> <?= e(t('ครั้ง', 'views')) ?>
            </p>
            <h2 class="text-royal-ink mt-3 text-2xl leading-tight font-extrabold sm:text-3xl">
              <?= e((string) ($current['title'] ?? '')) ?>
            </h2>
            <p class="text-muted-plum mt-4 text-base leading-relaxed font-medium">
              <?= e((string) ($current['desc'] ?? '')) ?>
            </p>
            <div class="highlight-desc mt-5 whitespace-pre-line [overflow-wrap:anywhere]">
              <?= nl2br(e((string) ($current['body'] ?? ''))) ?>
            </div>
            <?php foreach ($current['links'] ?? [] as $lnk): ?>
              <a href="<?= e($lnk['url'] ?? '#') ?>" target="_blank" rel="noopener" class="text-imperial mt-3 block break-all text-sm font-semibold underline">
                <?= e(($lnk['label'] ?? '') !== '' ? $lnk['label'] : ($lnk['url'] ?? '')) ?>
              </a>
            <?php endforeach; ?>
            <?php foreach ($current['images'] ?? [] as $extraImg): ?>
              <?= render_img($extraImg, '', 'mt-4 w-full rounded-[18px]') ?>
            <?php endforeach; ?>
            <div class="mt-7 flex flex-wrap gap-3">
              <?= render_btn(page_url('news'), t('กลับหน้าข่าวสาร', 'Back to news'), 'outline', 'left') ?>
              <?php if (!empty($current['url'])): ?>
                <?= render_btn($current['url'], t('ข่าวบนเว็บไซต์ทางการ', 'Official article'), 'primary', 'external') ?>
              <?php endif; ?>
            </div>
          </div>
        </article>
        <?php
        echo render_page_end();
        return;
    }
}

$allCats = array_values(array_unique(array_filter(array_map(fn ($x) => (string) ($x['cat'] ?? ''), $newsList))));
$filtered = array_values(array_filter($newsList, function (array $item) use ($cat, $q): bool {
    if ($cat !== '' && ($item['cat'] ?? '') !== $cat) {
        return false;
    }
    return matches_query($q, $item['title'] ?? '', $item['desc'] ?? '', $item['body'] ?? '');
}));

$perPage = 9;
$totalPages = max(1, (int) ceil(count($filtered) / $perPage));
$p = min($p, $totalPages);
$slice = array_slice($filtered, ($p - 1) * $perPage, $perPage);

echo render_page_start('news', t('ติดตามข่าวสาร ประกาศ และความเคลื่อนไหวจากงานมหกรรม', 'Official announcements and event updates.'));
?>
<form method="get" action="index.php" class="<?= PANEL_CLASS ?> filter-form-card flex flex-col gap-4 sm:flex-row">
  <input type="hidden" name="page" value="news">
  <?php if ($isEn): ?><input type="hidden" name="lang" value="en"><?php endif; ?>
  <?= render_search_field($q) ?>
  <?= render_select_field($allCats, $cat) ?>
</form>

<div class="filter-pills-row">
  <?= render_btn(page_url('news', ['id' => '33']), t('ข่าวล่าสุด: สูจิบัตร', 'Latest: Expo programme'), 'outline', 'arrow', 'sm', true) ?>
  <?= render_btn(page_url('news', ['id' => '32']), t('ข่าวแนะนำ: แผนผังบูธ', 'Featured: Booth directory'), 'outline', 'arrow', 'sm', true) ?>
</div>

<p class="events-count-label"><?= count($filtered) ?> <?= e(t('ข่าว', 'articles')) ?></p>

<?php if (empty($slice)): ?>
  <?= render_empty_state() ?>
<?php else: ?>
  <div class="news-grid">
    <?php foreach ($slice as $item): ?>
      <?= render_news_card($item) ?>
    <?php endforeach; ?>
  </div>

  <?php if ($totalPages > 1): ?>
    <nav aria-label="<?= e(t('หน้าข่าว', 'News pages')) ?>" class="news-pagination">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a
          href="<?= e(page_url('news', ['p' => $i, 'q' => $q, 'cat' => $cat])) ?>"
          aria-current="<?= $p === $i ? 'page' : 'false' ?>"
          class="btn-soft size-11 rounded-[14px] text-sm <?= $p === $i ? 'btn-primary' : 'btn-outline' ?>"
        >
          <?= $i ?>
        </a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php
echo render_page_end();
