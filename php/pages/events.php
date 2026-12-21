<?php
declare(strict_types=1);

$data = expo_data();
$activeDay = isset($_GET['day']) ? (int) $_GET['day'] : -1;
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$cat = isset($_GET['cat']) ? trim((string) $_GET['cat']) : '';

$all = $data[$page] ?? [];
if ($page === 'conference') {
    foreach ($data['schedule'] ?? [] as $s) {
        if (str_contains($s['title'] ?? '', '(หัวข้อ 11)')) {
            $all[] = $s;
            break;
        }
    }
    usort($all, function ($a, $b) {
        preg_match('/\d+/', $a['title'] ?? '', $ma);
        preg_match('/\d+/', $b['title'] ?? '', $mb);
        return ((int) ($ma[0] ?? 999)) <=> ((int) ($mb[0] ?? 999));
    });
}

$dayOptions = [-1, 20, 21, 22];
if ($page === 'schedule') {
    $dayOptions[] = 0;
}

$allCats = array_values(array_unique(array_filter(array_map(fn ($x) => (string) ($x['cat'] ?? ''), $all))));

$filtered = array_values(array_filter($all, function (array $item) use ($activeDay, $cat, $q): bool {
    $itemDay = (int) ($item['day'] ?? 0);
    if ($activeDay !== -1 && $itemDay !== $activeDay && !($activeDay > 0 && $itemDay === 0)) {
        return false;
    }
    if ($cat !== '' && ($item['cat'] ?? '') !== $cat) {
        return false;
    }
    return matches_query($q, $item['title'] ?? '', $item['desc'] ?? '', $item['venue'] ?? '', $item['host'] ?? '');
}));

$descMap = [
    'schedule'   => t('กำหนดการกิจกรรมตลอดการจัดงาน · 20–22 สิงหาคม 2569', 'Explore the full three-day programme'),
    'conference' => t('เวทีเสวนาวิชาการโดยผู้ทรงคุณวุฒิระดับประเทศ · 15 หัวข้อ', '15 conference and seminar sessions'),
    'exhibition' => t('นิทรรศการผลงานวิจัยและนวัตกรรมจากทั่วภาคอีสาน', 'Research and innovation from across Isan'),
];

echo render_page_start($page, $descMap[$page] ?? '');
?>
<div class="filter-pills-row" aria-label="<?= e(t('เลือกวันจัดงาน', 'Select event day')) ?>">
  <?php foreach ($dayOptions as $d): ?>
    <a
      href="<?= e(page_url($page, ['day' => $d, 'q' => $q, 'cat' => $cat])) ?>"
      aria-current="<?= $activeDay === $d ? 'true' : 'false' ?>"
      class="btn-soft min-h-11 rounded-full px-5 text-sm <?= $activeDay === $d ? 'btn-primary' : 'btn-outline' ?>"
    >
      <?= e($d < 0 ? t('ทุกวันที่จัดงาน', 'All dates') : day_label($d)) ?>
    </a>
  <?php endforeach; ?>
</div>

<form method="get" action="index.php" class="<?= PANEL_CLASS ?> filter-form-card flex flex-col gap-4 sm:flex-row">
  <input type="hidden" name="page" value="<?= e($page) ?>">
  <?php if ($isEn): ?><input type="hidden" name="lang" value="en"><?php endif; ?>
  <?php if ($activeDay !== -1): ?><input type="hidden" name="day" value="<?= $activeDay ?>"><?php endif; ?>
  <?= render_search_field($q) ?>
  <?= render_select_field($allCats, $cat) ?>
</form>

<p class="events-count-label"><?= count($filtered) ?> <?= e(t('กิจกรรม', 'events')) ?></p>

<?php if (empty($filtered)): ?>
  <?= render_empty_state() ?>
<?php else: ?>
  <?php foreach ([0, 20, 21, 22] as $groupDay): ?>
    <?php
    $rows = array_values(array_filter($filtered, fn ($x) => (int) ($x['day'] ?? 0) === $groupDay));
    if (empty($rows)) continue;
    ?>
    <section class="event-day-group">
      <h2 class="text-imperial event-day-heading text-xl font-extrabold">
        <span class="text-gold-champagne"><?= render_icon('cal', 20) ?></span>
        <?= e(day_label($groupDay)) ?>
      </h2>
      <div class="<?= $page === 'exhibition' ? 'exhibition-grid' : 'timeline-track timeline-list sm:pl-8' ?>">
        <?php foreach ($rows as $item): ?>
          <div class="<?= $page === 'exhibition' ? '' : 'timeline-item' ?>">
            <?php if ($page !== 'exhibition'): ?><span class="timeline-dot" aria-hidden="true"></span><?php endif; ?>
            <article class="<?= PANEL_CLASS ?> card-soft-hover overflow-hidden <?= $page === 'exhibition' ? 'event-card-exhibition' : 'event-card-timeline' ?>">
              <div class="event-card-time">
                <?= e($item['time'] ?? '') ?>
              </div>
              <div class="event-card-body">
                <span class="badge-gold-soft inline-block rounded-full px-3 py-1 text-xs font-bold">
                  <?= e(cat_label((string) ($item['cat'] ?? 'ทั่วไป'))) ?>
                </span>
                <h3 class="text-royal-ink event-card-title text-lg font-bold"><?= e($item['title'] ?? '') ?></h3>
                <?php if (!empty($item['venue']) || !empty($item['host'])): ?>
                  <div class="event-meta-list">
                    <?php if (!empty($item['venue'])): ?>
                      <p class="event-meta-row"><?= render_icon('pin', 17) ?><span><?= e($item['venue']) ?></span></p>
                    <?php endif; ?>
                    <?php if (!empty($item['host'])): ?>
                      <p class="event-meta-row"><?= render_icon('mic', 17) ?><span><?= e($item['host']) ?></span></p>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <?php if (!empty($item['desc'])): ?>
                  <details class="event-details">
                    <summary class="text-imperial text-sm font-bold"><?= e(t('ดูรายละเอียดกิจกรรม', 'Session details')) ?></summary>
                    <p class="text-muted-plum event-details-body text-sm whitespace-pre-line"><?= e($item['desc']) ?></p>
                  </details>
                <?php endif; ?>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ($page === 'exhibition' && !empty($data['themes'])): ?>
  <div class="page-section-gap">
    <?= render_section_head(t('5 กลุ่มประเด็นวิจัย', 'Five Research Themes'), 'Research Themes') ?>
    <?= render_content_list($data['themes']) ?>
    <div class="mt-5">
      <?= render_btn(page_url('news', ['id' => '32']), t('แผนผังบูธนิทรรศการ', 'Exhibition booth directory'), 'outline') ?>
    </div>
  </div>
<?php endif; ?>
<?php
echo render_page_end();
