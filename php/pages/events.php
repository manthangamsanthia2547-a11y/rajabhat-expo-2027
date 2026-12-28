<?php
declare(strict_types=1);

$activeDay = query_int('day', -1);
$q = query_str('q');
$cat = query_str('cat');

$all = events_for_page($page);
$dayOptions = event_day_options($page);
$allCats = unique_cats($all);
$filtered = filter_events($all, $activeDay, $cat, $q);

$descMap = [
    'schedule'   => trim(pt('schedule_desc') . ' · ' . t(SITE['dateTH'], SITE['dateEN']), ' ·'),
    'conference' => pt('conference_desc'),
    'exhibition' => pt('exhibition_desc'),
];

echo render_page_start($page, $descMap[$page] ?? '');

// หน้านิทรรศการ: รูปจากแอดมิน (กิจกรรม › นิทรรศการ) เป็นโปสเตอร์ รายการที่มีชื่อหรือสถานที่อยู่ในกล่องข้อมูล
if ($page === 'exhibition') {
    $posters = array_filter($all, static fn (array $x): bool => ($x['img'] ?? '') !== '');
    $visits = array_filter($all, static fn (array $x): bool => ($x['title'] ?? '') . ($x['venue'] ?? '') !== '');
    $boothMap = setting('booth_map_url');
    if ($all === []) {
        echo render_empty_state(true) . render_page_end();
        return;
    }
    ?>
<div class="exhibition-hero-strip" role="region" aria-label="<?= e(t('สรุปข้อมูลนิทรรศการ', 'Exhibition summary')) ?>">
  <div class="exhibition-strip-item">
    <span class="exhibition-strip-icon"><?= render_icon('cal', 18) ?></span>
    <div>
      <span class="exhibition-strip-label"><?= e(t('วันที่จัดงาน', 'Event dates')) ?></span>
      <strong class="exhibition-strip-value"><?= e(t(SITE['dateTH'], SITE['dateEN'])) ?></strong>
    </div>
  </div>
  <?php if ($visits !== []): ?>
  <div class="exhibition-strip-item">
    <span class="exhibition-strip-icon"><?= render_icon('pin', 18) ?></span>
    <div>
      <span class="exhibition-strip-label"><?= e(t('พื้นที่จัดแสดง', 'Exhibition venues')) ?></span>
      <strong class="exhibition-strip-value"><?= count($visits) ?> <?= e(t('พื้นที่หลัก', 'main venues')) ?></strong>
    </div>
  </div>
  <?php endif; ?>
  <div class="exhibition-strip-badge">
    <span class="badge-gold-soft badge-open inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-bold"><?= e(t('เปิดให้เข้าชมฟรี', 'Free admission')) ?></span>
  </div>
</div>

<div class="exhibition-layout<?= $posters === [] ? ' exhibition-no-poster' : '' ?>">
  <aside class="<?= PANEL_CLASS ?> exhibition-info" aria-labelledby="exhibition-info-title">
    <header class="exhibition-info-head">
      <p class="exhibition-info-kicker"><?= render_diamond(13) ?><span><?= e(t('VISITOR GUIDE', 'VISITOR GUIDE')) ?></span></p>
      <h2 id="exhibition-info-title" class="exhibition-info-title"><?= e(pt('exhibition_info')) ?></h2>
      <p class="exhibition-info-date"><?= render_icon('cal', 18) ?><span><?= e(t(SITE['dateTH'], SITE['dateEN'])) ?></span></p>
    </header>
    <div class="exhibition-info-body">
      <?php if ($visits !== []): ?>
      <ul class="exhibition-info-list">
        <?php foreach ($visits as $x): ?>
          <?php
          $venue = (string) ($x['venue'] ?? '');
          $title = (string) ($x['title'] ?? '');
          $day = (int) ($x['day'] ?? 0);
          $when = implode(' · ', array_filter([$day > 0 ? t("วันที่ $day ก.พ.", "$day Feb") : '', (string) ($x['time'] ?? '')]));
          ?>
          <li class="exhibition-venue-card">
            <span class="exhibition-venue-icon"><?= render_icon('pin', 18) ?></span>
            <div class="min-w-0 flex-1">
              <p class="exhibition-info-place"><?= e($venue !== '' ? $venue : $title) ?></p>
              <?php if ($when !== ''): ?><p class="exhibition-info-hours"><?= e($when) ?></p><?php endif; ?>
              <?php if ($venue !== '' && $title !== ''): ?><p class="exhibition-info-what"><?= e($title) ?></p><?php endif; ?>
              <?php if (($x['desc'] ?? '') !== ''): ?><p class="exhibition-info-what"><?= nl2br(e($x['desc'])) ?></p><?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <div class="exhibition-info-actions">
        <?= render_btn(page_url('register'), pt('exhibition_btn_register'), 'gold') ?>
        <?= render_btn(page_url('schedule'), pt('exhibition_btn_schedule'), 'outline') ?>
        <?= $boothMap !== '' ? render_btn($boothMap, t('แผนผังบูธนิทรรศการ', 'Booth map'), 'outline') : '' ?>
      </div>
    </div>
  </aside>
  <?php if ($posters !== []): ?>
  <div class="exhibition-posters">
    <?php foreach ($posters as $x): ?>
      <figure class="exhibition-poster-frame">
        <a class="exhibition-poster media-zoom-frame" href="<?= e(resolve_media($x['img'])) ?>" target="_blank" rel="noopener">
          <?= render_img($x['img'], ($x['alt'] ?? '') !== '' ? $x['alt'] : (string) ($x['title'] ?? ''), '', true) ?>
          <span class="exhibition-poster-zoom" aria-hidden="true"><?= render_icon('search', 15) ?><span><?= e(t('คลิกเพื่อดูภาพขนาดเต็ม', 'Click to view full size')) ?></span></span>
        </a>
      </figure>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php
    echo render_page_end();
    return;
}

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
                  <?= e((string) ($item['time'] ?? '') !== '' ? $item['time'] : t('ตามกำหนดการ', 'As scheduled')) ?>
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

<?php
echo render_page_end();
