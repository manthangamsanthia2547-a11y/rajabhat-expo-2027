<?php
declare(strict_types=1);

$data = expo_data();
$stats = $data['stats'] ?? [];
$statGroups = $data['statGroups'] ?? [];
$statEN = ['Total registrations', 'Research presentations', 'Attendees', 'Approved submissions'];
$groupEN = ['Research by theme', 'Attendees by type', 'Presentation format', 'Attendance by date'];

echo render_page_start('statistics', t('ข้อมูลสถิติที่เผยแพร่บนเว็บไซต์ทางการ regionalresearchexpo14.nrru.ac.th', 'Published official statistics snapshot.'));
?>
<div class="stats-grid">
  <?php foreach ($stats as $i => $x): ?>
    <div class="<?= PANEL_CLASS ?> p-5">
      <p class="font-display text-imperial text-3xl font-bold"><?= e($x['value'] ?? '') ?></p>
      <p class="text-muted-plum mt-2 text-sm"><?= e(t($x['label'] ?? '', $statEN[$i] ?? ($x['label'] ?? ''))) ?></p>
    </div>
  <?php endforeach; ?>
</div>

<div class="stats-charts-grid page-section-gap">
  <?php foreach ($statGroups as $i => $group): ?>
    <?php
    $rows = $group['rows'] ?? [];
    $max = 1;
    foreach ($rows as $row) {
        $v = (int) preg_replace('/[^0-9]/', '', (string) ($row[1] ?? '0'));
        if ($v > $max) $max = $v;
    }
    ?>
    <section class="<?= PANEL_CLASS ?> p-6">
      <h2 class="text-royal-ink mb-4 text-lg font-extrabold"><?= e(t($group['title'] ?? '', $groupEN[$i] ?? ($group['title'] ?? ''))) ?></h2>
      <?php foreach ($rows as $row):
        $label = (string) ($row[0] ?? '');
        $rawNum = (string) ($row[1] ?? '0');
        $num = (int) preg_replace('/[^0-9]/', '', $rawNum);
        $pct = round(($num / $max) * 100);
      ?>
        <div class="mb-3.5">
          <div class="mb-1.5 flex justify-between gap-2 text-sm">
            <span class="text-royal-ink"><?= e($label) ?></span>
            <span class="text-imperial shrink-0 font-bold"><?= e($rawNum) ?></span>
          </div>
          <div class="bg-pearl h-2.5 rounded-full">
            <div class="progress-royal h-full rounded-full" style="width: <?= $pct ?>%"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
</div>
<?php
echo render_page_end();
