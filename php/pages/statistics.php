<?php
declare(strict_types=1);

$data = expo_data();
$stats = $data['stats'] ?? [];
$statGroups = $data['statGroups'] ?? [];
$statEN = ['Total registrations', 'Research presentations', 'Attendees', 'Approved submissions'];
$groupEN = ['Research by theme', 'Attendees by type', 'Presentation format', 'Attendance by date'];
$statIcons = ['people', 'flask', 'grad', 'trophy'];
$groupIcons = ['flask', 'people', 'mic', 'cal'];

/** "3407 ราย" -> 3407 */
$toInt = static fn ($v): int => (int) preg_replace('/[^0-9]/', '', (string) $v);
/** strip a leading emoji / symbol from a group title */
$cleanTitle = static fn (string $s): string => trim((string) preg_replace('/^[^\p{L}\p{N}]+/u', '', $s));

echo render_page_start('statistics');
if (empty($stats) && empty($statGroups)) {
    echo '<div class="stx-kpis">' . render_empty_state(true) . '</div>';
    echo render_page_end();
    return;
}
?>
<div class="stx-kpis">
  <?php foreach ($stats as $i => $x): ?>
    <div class="<?= PANEL_CLASS ?> stx-kpi<?= $i === 0 ? ' is-primary' : '' ?>">
      <span class="stx-kpi-icon"><?= render_icon($statIcons[$i % count($statIcons)], 22) ?></span>
      <div class="min-w-0">
        <p class="stx-kpi-value font-display text-3xl"><?= e($x['value'] ?? '') ?></p>
        <p class="stx-kpi-label"><?= e(t($x['label'] ?? '', $statEN[$i] ?? ($x['label'] ?? ''))) ?></p>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="stx-groups page-section-gap">
  <?php foreach ($statGroups as $i => $group): ?>
    <?php
    $rows = $group['rows'] ?? [];
    $max = 1;
    $total = 0;
    foreach ($rows as $row) {
        $v = $toInt($row[1] ?? 0);
        $total += $v;
        if ($v > $max) $max = $v;
    }
    $title = $cleanTitle((string) ($group['title'] ?? ''));
    ?>
    <section class="<?= PANEL_CLASS ?> stx-group">
      <header class="stx-group-head">
        <span class="stx-group-icon"><?= render_icon($groupIcons[$i % count($groupIcons)], 18) ?></span>
        <h2 class="stx-group-title"><?= e(t($title, $groupEN[$i] ?? $title)) ?></h2>
        <span class="stx-group-total"><?= e(t('รวม ', 'Total ') . number_format($total)) ?></span>
      </header>
      <ol class="stx-rows">
        <?php foreach ($rows as $r => $row):
          $num = $toInt($row[1] ?? 0);
          $pct = round(($num / $max) * 100);
          $sharePct = $total > 0 ? ($num / $total) * 100 : 0;
          $share = ($sharePct > 0 && $sharePct < 1) ? '<1' : (string) round($sharePct);
        ?>
          <li class="stx-row<?= $num === $max ? ' is-top' : '' ?>">
            <div class="stx-row-line">
              <span class="stx-row-label"><?= e((string) ($row[0] ?? '')) ?></span>
              <span class="stx-row-value"><?= e(number_format($num)) ?><small><?= e(t(' ราย', '')) ?> · <?= e($share) ?>%</small></span>
            </div>
            <div class="stx-bar" role="presentation"><span style="width: <?= $pct ?>%"></span></div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  <?php endforeach; ?>
</div>
<?php
echo render_page_end();
