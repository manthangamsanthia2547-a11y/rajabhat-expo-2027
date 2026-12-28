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
    'schedule'   => t('กำหนดการกิจกรรมตลอดการจัดงาน · 13–16 กุมภาพันธ์ 2570', 'The full programme · 13–16 February 2027'),
    'conference' => t('เวทีเสวนาวิชาการโดยผู้ทรงคุณวุฒิระดับประเทศ', 'Conference and seminar sessions'),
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
      <?php foreach (empty($all) ? [] : $dayOptions as $d): ?>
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
  <?= render_empty_state(empty($all)) ?>
<?php else: ?>
  <?php
  // dated days first, then the "all three days" group last
  $groupDays = array_values(array_filter($dayOptions, fn ($d) => $d > 0));
  $groupDays[] = 0;
  ?>
  <?php foreach ($groupDays as $groupDay): ?>
    <?php
    $rows = array_values(array_filter($filtered, fn ($x) => (int) ($x['day'] ?? 0) === $groupDay));
    if (empty($rows)) continue;
    ?>
    <section class="event-day-group">
      <h2 class="text-imperial event-day-heading text-xl font-extrabold">
        <span class="event-day-icon"><?= render_icon('cal', 18) ?></span>
        <span><?= e(day_label($groupDay)) ?></span>
        <span class="event-day-badge"><?= count($rows) ?> <?= e(t('รายการ', 'items')) ?></span>
        <span class="event-day-rule" aria-hidden="true"></span>
      </h2>
      <div class="<?= $page === 'exhibition' ? 'exhibition-grid' : 'timeline-track timeline-list sm:pl-8' ?>">
        <?php foreach ($rows as $item): ?>
          <?php
          $rawCat = (string) ($item['cat'] ?? 'ทั่วไป');
          $hasTitle = trim((string) ($item['title'] ?? '')) !== '';
          // แอดมินใส่แค่รูป: แสดงรูปเต็มใบ กดเพื่อเปิดดูขนาดจริง
          $imageOnly = !empty($item['img']) && trim(($item['title'] ?? '') . ($item['time'] ?? '') . ($item['venue'] ?? '') . ($item['host'] ?? '') . ($item['desc'] ?? '')) === '';
          $imgAlt = (string) ($item['alt'] ?? '') ?: (string) ($item['title'] ?? '') ?: t('รูปกิจกรรม', 'Event image');
          ?>
          <div class="<?= $page === 'exhibition' ? '' : 'timeline-item' ?>">
            <?php if ($page !== 'exhibition'): ?><span class="timeline-dot" aria-hidden="true"></span><?php endif; ?>
            <?php if ($imageOnly): ?>
            <a class="<?= PANEL_CLASS ?> card-soft-hover event-card-image" href="<?= e(resolve_media($item['img'])) ?>" target="_blank" rel="noopener"><?= render_img($item['img'], $imgAlt) ?></a>
            <?php else: ?>
            <article class="<?= PANEL_CLASS ?> card-soft-hover overflow-hidden <?= $page === 'exhibition' ? 'event-card-exhibition' : 'event-card-timeline' ?>">
              <?php if ((string) ($item['time'] ?? '') !== '' || $hasTitle): ?>
              <div class="event-card-time">
                <span class="event-time-pill">
                  <span class="event-time-dot" aria-hidden="true"></span>
                  <?= e($item['time'] ?? '') ?>
                </span>
              </div>
              <?php endif; ?>
              <div class="event-card-body">
                <?php if (!empty($item['img'])): ?>
                  <?= render_img($item['img'], $imgAlt, 'event-card-photo') ?>
                <?php endif; ?>
                <span class="event-cat-badge" data-cat="<?= e($rawCat) ?>">
                  <?= e(cat_label($rawCat)) ?>
                </span>
                <?php if ($hasTitle): ?><h3 class="text-royal-ink event-card-title text-lg font-bold"><?= e($item['title']) ?></h3><?php endif; ?>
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
                  <p class="text-muted-plum event-details-body text-sm whitespace-pre-line"><?= e($item['desc']) ?></p>
                <?php endif; ?>
              </div>
            </article>
            <?php endif; ?>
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
