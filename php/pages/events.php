<?php
declare(strict_types=1);

$data = expo_data();
$activeDay = query_int('day', -1);
$q = query_str('q');
$cat = query_str('cat');

$all = events_for_page($page);
$dayOptions = event_day_options($page);
$allCats = unique_cats($all);
$filtered = filter_events($all, $activeDay, $cat, $q);

$descMap = [
    'schedule'   => t('กำหนดการกิจกรรมตลอดการจัดงาน · 20–22 สิงหาคม 2569', 'Explore the full three-day programme'),
    'conference' => t('เวทีเสวนาวิชาการโดยผู้ทรงคุณวุฒิระดับประเทศ · 15 หัวข้อ', '15 conference and seminar sessions'),
    'exhibition' => t('นิทรรศการผลงานวิจัยและนวัตกรรมจากทั่วภาคอีสาน', 'Research and innovation from across Isan'),
];

echo render_page_start($page, $descMap[$page] ?? '');

$dayCounts = [];
foreach ($dayOptions as $dOpt) {
    $dayCounts[$dOpt] = $dOpt < 0
        ? count($all)
        : count(array_filter($all, fn ($x) => (int) ($x['day'] ?? 0) === $dOpt || ($dOpt > 0 && (int) ($x['day'] ?? 0) === 0)));
}
?>
<div class="inner-control-dock">
  <div class="dock-header-row">
    <div class="dock-tabs-group" aria-label="<?= e(t('เลือกวันจัดงาน', 'Select event day')) ?>">
      <?php foreach ($dayOptions as $d): ?>
        <a
          href="<?= e(page_url($page, ['day' => $d, 'q' => $q, 'cat' => $cat])) ?>"
          aria-current="<?= $activeDay === $d ? 'true' : 'false' ?>"
          class="btn-soft dock-day-pill <?= $activeDay === $d ? 'btn-primary' : 'btn-outline' ?>"
        >
          <span><?= e($d < 0 ? t('ทุกวันที่จัดงาน', 'All dates') : day_label($d)) ?></span>
          <span class="dock-day-count"><?= $dayCounts[$d] ?? 0 ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <span class="dock-count-badge">
      <span class="dock-count-dot" aria-hidden="true"></span>
      <?= count($filtered) ?> <?= e(t('กิจกรรม', 'events')) ?>
    </span>
  </div>

  <form method="get" action="index.php" class="<?= PANEL_CLASS ?> filter-form-card flex flex-col gap-4 sm:flex-row">
    <input type="hidden" name="page" value="<?= e($page) ?>">
    <?php if ($isEn): ?><input type="hidden" name="lang" value="en"><?php endif; ?>
    <?php if ($activeDay !== -1): ?><input type="hidden" name="day" value="<?= $activeDay ?>"><?php endif; ?>
    <?= render_search_field($q) ?>
    <?= render_select_field($allCats, $cat) ?>
  </form>
</div>

<?php if (empty($filtered)): ?>
  <?= render_empty_state() ?>
<?php else: ?>
  <?php foreach ([0, 20, 21, 22] as $groupDay): ?>
    <?php
    $rows = array_values(array_filter($filtered, fn ($x) => (int) ($x['day'] ?? 0) === $groupDay));
    if (empty($rows)) continue;
    ?>
    <?php if ($page === 'exhibition'): ?>
      <section class="event-day-group">
        <h2 class="text-imperial event-day-heading text-xl font-extrabold">
          <span class="event-day-icon"><?= render_icon('cal', 18) ?></span>
          <span><?= e(day_label($groupDay)) ?></span>
          <span class="event-day-badge"><?= count($rows) ?> <?= e(t('รายการ', 'items')) ?></span>
          <span class="event-day-rule" aria-hidden="true"></span>
        </h2>
        <div class="exhibition-grid">
          <?php foreach ($rows as $item): ?>
            <?php $rawCat = (string) ($item['cat'] ?? 'ทั่วไป'); ?>
            <article class="<?= PANEL_CLASS ?> card-soft-hover event-card-exhibition overflow-hidden">
              <div class="event-card-time">
                <span class="event-time-pill">
                  <span class="event-time-dot" aria-hidden="true"></span>
                  <?= e($item['time'] ?? '') ?>
                </span>
              </div>
              <div class="event-card-body">
                <span class="event-cat-badge" data-cat="<?= e($rawCat) ?>"><?= e(cat_label($rawCat)) ?></span>
                <h3 class="text-royal-ink event-card-title text-lg font-bold"><?= e($item['title'] ?? '') ?></h3>
                <?php if (!empty($item['venue']) || !empty($item['host'])): ?>
                  <div class="event-meta-list">
                    <?php if (!empty($item['venue'])): ?>
                      <p class="event-meta-row"><?= render_icon('pin', 15) ?><span><?= e($item['venue']) ?></span></p>
                    <?php endif; ?>
                    <?php if (!empty($item['host'])): ?>
                      <p class="event-meta-row"><?= render_icon('mic', 15) ?><span><?= e($item['host']) ?></span></p>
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
          <?php endforeach; ?>
        </div>
      </section>
    <?php else: ?>
      <section class="agenda-day-card">
        <header class="agenda-day-bar">
          <div class="agenda-day-bar-left">
            <span class="event-day-icon"><?= render_icon('cal', 17) ?></span>
            <h2 class="agenda-day-title"><?= e(day_label($groupDay)) ?></h2>
          </div>
          <span class="agenda-day-count"><?= count($rows) ?> <?= e(t('กิจกรรม', 'events')) ?></span>
        </header>
        <div class="agenda-list">
          <?php foreach ($rows as $item): ?>
            <?php $rawCat = (string) ($item['cat'] ?? 'ทั่วไป'); ?>
            <article class="agenda-row">
              <div class="agenda-time">
                <span class="agenda-time-dot" aria-hidden="true"></span>
                <span><?= e($item['time'] ?? '') ?></span>
              </div>
              <div class="agenda-main">
                <h3 class="agenda-title"><?= e($item['title'] ?? '') ?></h3>
                <?php if (!empty($item['venue']) || !empty($item['host'])): ?>
                  <div class="agenda-meta">
                    <?php if (!empty($item['venue'])): ?>
                      <span class="agenda-meta-item"><?= render_icon('pin', 14) ?><span><?= e($item['venue']) ?></span></span>
                    <?php endif; ?>
                    <?php if (!empty($item['host'])): ?>
                      <span class="agenda-meta-item"><?= render_icon('mic', 14) ?><span><?= e($item['host']) ?></span></span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <?php if (!empty($item['desc'])): ?>
                  <details class="agenda-details">
                    <summary><?= e(t('รายละเอียดเพิ่มเติม', 'More details')) ?></summary>
                    <p class="agenda-details-text"><?= e($item['desc']) ?></p>
                  </details>
                <?php endif; ?>
              </div>
              <div class="agenda-cat-col">
                <span class="event-cat-badge" data-cat="<?= e($rawCat) ?>"><?= e(cat_label($rawCat)) ?></span>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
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
