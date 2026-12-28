<?php
declare(strict_types=1);

$info = event_info();
$heads = $info['heads'];
// บล็อกที่แสดง: หัวข้อต้องตั้งเป็น "แสดง" และมีเนื้อหาอย่างน้อย 1 อย่าง
$ov = $heads['intro'] ?? null;
$show = static fn (string $code, bool $hasContent): bool => isset($heads[$code]) && $hasContent;
$showFlow = $show('flow', $info['steps'] !== []);
$showConnect = $show('connect', $info['connect'] !== []);
$showHall = $show('hall', $info['capacity'] !== [] || $info['zones'] !== [] || ($heads['hall']['img'] ?? '') !== '');
$showSpecial = $show('special', $info['special'] !== []);
$showBooths = $show('booths', $info['booths'] !== [] || ($heads['booths']['img'] ?? '') !== '') || $showSpecial;
$showEntrances = $show('entrances', $info['entrances'] !== []);
$showSpots = $show('spots', $info['spots'] !== []);
$showMarkets = $show('markets', $info['markets'] !== []);
$showExample = $show('example', $info['example'] !== []);

echo render_page_start('about', $ov ? tr($ov['subtitle']) : '');
?>

<!-- หัวข้อและเนื้อหาที่เพิ่มได้จากหลังบ้าน (เมนู "เกี่ยวกับงาน") -->
<?php foreach ($info['texts'] as $x): ?>
<section class="about-text">
  <?= render_section_head(tr($x['title']), 'Rajabhat Expo 2027') ?>
  <?php if ($x['img'] !== ''): ?>
    <?= render_img($x['img'], $x['alt'] ?: tr($x['title']), 'about-text-img') ?>
  <?php endif; ?>
  <?php if (tr($x['desc']) !== ''): ?><div class="rich-body highlight-desc"><?= render_rich_body(tr($x['desc']), tr($x['title'])) ?></div><?php endif; ?>
</section>
<?php endforeach; ?>

<!-- 1. ภาพรวมงาน -->
<?php if ($ov): ?>
<div class="about-hero-grid">
  <div>
    <?= render_section_head(tr($ov['title']), 'Rajabhat Expo 2027') ?>
    <?php if (tr($ov['theme']) !== ''): ?><p class="ei-tagline"><?= e(tr($ov['theme'])) ?></p><?php endif; ?>
    <p class="highlight-desc whitespace-pre-line leading-[1.85]"><?= e(tr($ov['desc'])) ?></p>
    <?php if (tr($ov['note']) !== ''): ?><p class="ei-motto"><?= render_diamond(14) ?> <?= e(tr($ov['note'])) ?></p><?php endif; ?>
  </div>
  <?php if ($ov['img'] !== ''): ?>
  <div class="media-zoom-frame rounded-[22px] shadow-[0_12px_30px_-8px_rgba(11, 38, 100,0.16)]">
    <?= render_img($ov['img'], $ov['alt'] ?: tr(['3 พื้นที่จัดงาน Rajabhat Expo 2027', 'The three Rajabhat Expo 2027 venues']), 'block w-full object-cover') ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($info['facts']): ?>
<div class="stats-grid ei-facts page-section-gap">
  <?php foreach ($info['facts'] as $f): ?>
    <div class="<?= PANEL_CLASS ?> p-5">
      <p class="font-display text-imperial text-3xl font-bold"><?= e(tr($f['value'])) ?></p>
      <p class="text-muted-plum mt-2 text-sm"><?= e(tr($f['title'])) ?></p>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- 2. พื้นที่จัดงาน -->
<?php if ($show('venues', $info['venues'] !== [])): ?>
<div class="page-section-gap">
  <?= render_section_head(tr($heads['venues']['title']), 'Venues') ?>
  <div class="ei-venues">
    <?php foreach ($info['venues'] as $v): ?>
      <article class="<?= PANEL_CLASS ?> ei-venue ei-tone-<?= e($v['tone']) ?>">
        <header class="ei-venue-head">
          <span class="ei-venue-no"><?= e($v['no']) ?></span>
          <div class="min-w-0">
            <h3 class="ei-venue-name"><?= e(tr($v['name'])) ?></h3>
            <p class="ei-venue-role"><?= e(tr($v['role'])) ?></p>
          </div>
        </header>
        <?php if (tr($v['hours']) !== ''): ?>
        <div class="ei-venue-hours">
          <?= render_icon('cal', 18) ?>
          <span><?= e(tr(['เวลาเปิดงาน', 'Opening hours'])) ?></span>
          <strong><?= e(tr($v['hours'])) ?></strong>
        </div>
        <?php endif; ?>
        <p class="ei-venue-theme"><?= e(tr($v['theme'])) ?></p>
        <p class="highlight-desc"><?= e(tr($v['desc'])) ?></p>
        <?php if ($v['activities']): ?>
        <p class="ei-venue-sub"><?= e(tr(['กิจกรรมที่แนะนำ', 'Recommended activities'])) ?></p>
        <ul class="ei-checklist">
          <?php foreach ($v['activities'] as $a): ?>
            <li><?= e(tr($a)) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if (tr($v['note']) !== ''): ?><p class="ei-venue-note"><?= e(tr($v['note'])) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- 3. การเดินทางระหว่างพื้นที่ -->
<?php if ($showFlow || $showConnect): ?>
<div class="page-section-gap">
  <?php if ($showFlow): ?>
  <?= render_section_head(tr($heads['flow']['title']), 'One Journey · Many Experiences') ?>
  <div class="<?= PANEL_CLASS ?> ei-flow">
    <p class="highlight-desc"><?= e(tr($heads['flow']['desc'])) ?></p>
    <ol class="ei-flow-steps">
      <?php foreach ($info['steps'] as $i => $s): ?>
        <li>
          <span class="ei-flow-dot"><?= $i + 1 ?></span>
          <strong><?= e(tr($s['title'])) ?></strong>
          <span><?= e(tr($s['value'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
  <?php endif; ?>

  <?php if ($showConnect): ?>
  <h3 class="ei-subhead"><?= e(tr($heads['connect']['title'])) ?></h3>
  <div class="ei-connect">
    <?php foreach ($info['connect'] as $c): ?>
      <div class="<?= PANEL_CLASS ?> card-soft-hover ei-connect-card">
        <span class="highlight-medallion highlight-medallion-sm"><?= render_icon($c['style'], 20) ?></span>
        <div>
          <h4 class="text-royal-ink font-bold"><?= e(tr($c['title'])) ?></h4>
          <p class="text-muted-plum mt-1 text-sm"><?= e(tr($c['desc'])) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- 4. Pavilion -->
<?php if ($show('pavilions', $info['pavilions'] !== [])): ?>
<div class="page-section-gap">
  <?= render_section_head(tr($heads['pavilions']['title']), 'Pavilions') ?>
  <div class="ei-pavilions">
    <?php foreach ($info['pavilions'] as $i => $p): ?>
      <div class="<?= PANEL_CLASS ?> card-soft-hover ei-pavilion">
        <span class="ei-pavilion-no"><?= $i + 1 ?></span>
        <p class="text-royal-ink font-bold"><?= e(tr($p['title'])) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- 5. ผังนิทรรศการ NRRU -->
<?php if ($showHall || $showBooths): ?>
<div class="page-section-gap">
  <?php if ($showHall): ?>
  <?= render_section_head(tr($heads['hall']['title']), 'Floor Plan') ?>

  <?php if (tr($heads['hall']['value']) !== ''): ?>
    <p class="text-royal-ink mb-5 inline-flex items-center gap-2 text-sm font-bold"><?= render_icon('cal', 16) ?><span><?= e(tr($heads['hall']['value'])) ?></span></p>
  <?php endif; ?>

  <?php if ($info['capacity']): ?>
  <div class="stats-grid">
    <?php foreach ($info['capacity'] as $c): ?>
      <div class="<?= PANEL_CLASS ?> p-5">
        <p class="font-display text-imperial text-2xl font-bold"><?= e(tr($c['value'])) ?></p>
        <p class="text-muted-plum mt-2 text-sm"><?= e(tr($c['title'])) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="ei-plan-grid">
    <?php if ($heads['hall']['img'] !== ''): ?>
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($heads['hall']['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame block">
        <?= render_img($heads['hall']['img'], $heads['hall']['alt'] ?: tr(['แผนผังการจัดนิทรรศการ หอประชุมราชภัฏรังสฤษฏ์', 'Exhibition floor plan of Rajabhat Rangsarit Auditorium']), 'block w-full') ?>
      </a>
      <figcaption><?= e(tr(['แผนผังโซนนิทรรศการ (คลิกเพื่อดูภาพขยาย)', 'Exhibition zones (click to enlarge)'])) ?></figcaption>
    </figure>
    <?php endif; ?>

    <?php if ($info['zones']): ?>
    <div class="<?= PANEL_CLASS ?> ei-table-card">
      <table class="ei-table">
        <thead>
          <tr>
            <th><?= e(tr(['โซนนิทรรศการ', 'Zone'])) ?></th>
            <th><?= e(tr(['ขนาด (ม.)', 'Size (m)'])) ?></th>
            <th><?= e(tr(['พื้นที่ (ตร.ม.)', 'Area (m²)'])) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($info['zones'] as $i => $z): ?>
            <tr>
              <td><span class="ei-swatch" style="background: <?= e($z['style']) ?>"></span><?= $i + 1 ?>. <?= e(tr($z['title'])) ?></td>
              <td><?= e(tr($z['value'])) ?></td>
              <td><?= number_format($z['amount']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="2"><?= e(tr(['พื้นที่นิทรรศการรวม', 'Total exhibition area'])) ?></td>
            <td><?= number_format(array_sum(array_column($info['zones'], 'amount'))) ?></td>
          </tr>
        </tfoot>
      </table>
      <?php if (tr($heads['hall']['note']) !== ''): ?><p class="text-muted-plum mt-3 text-sm"><?= e(tr($heads['hall']['note'])) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($showBooths): ?>
  <?php if (isset($heads['booths'])): ?><h3 class="ei-subhead"><?= e(tr($heads['booths']['title'])) ?></h3><?php endif; ?>
  <div class="ei-plan-grid ei-plan-grid-reverse">
    <div>
      <?php if (isset($heads['booths']) && $info['booths']): ?>
      <div class="ei-booths">
        <?php foreach ($info['booths'] as $b): ?>
          <div class="<?= PANEL_CLASS ?> card-soft-hover ei-booth">
            <span class="ei-booth-code"><?= e(tr($b['value'])) ?></span>
            <div class="min-w-0">
              <p class="text-royal-ink font-bold"><?= e(tr($b['title'])) ?></p>
              <p class="text-muted-plum text-sm"><?= e(tr($b['subtitle'])) ?> · <?= number_format($b['amount']) ?> <?= e(tr(['บูธ', 'booths'])) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if ($showSpecial): ?>
      <p class="ei-venue-sub mt-5"><?= e(tr($heads['special']['title'])) ?></p>
      <ul class="ei-checklist">
        <?php foreach ($info['special'] as $s): ?>
          <li><?= e(tr($s['title'])) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if (tr($heads['booths']['note'] ?? []) !== ''): ?><p class="ei-venue-note"><?= e(tr($heads['booths']['note'])) ?></p><?php endif; ?>
    </div>
    <?php if (($heads['booths']['img'] ?? '') !== ''): ?>
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($heads['booths']['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame block">
        <?= render_img($heads['booths']['img'], $heads['booths']['alt'] ?: tr(['ผังบูธนิทรรศการ โซน A–F', 'Booth layout, zones A–F']), 'block w-full') ?>
      </a>
      <figcaption><?= e(tr(['ผังบูธและมุมมองภายในหอประชุม (คลิกเพื่อดูภาพขยาย)', 'Booth layout and hall views (click to enlarge)'])) ?></figcaption>
    </figure>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- 6. เซ็นทรัล โคราช -->
<?php if ($show('central', $info['parts'] !== [] || $showEntrances)): ?>
<div class="page-section-gap">
  <?= render_section_head(tr($heads['central']['title']), 'Central Korat') ?>
  <div class="ei-two-col">
    <?php foreach ($info['parts'] as $p): ?>
      <article class="<?= PANEL_CLASS ?> ei-part">
        <?php if ($p['img'] !== ''): ?>
        <a href="<?= e($p['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame block">
          <?= render_img($p['img'], $p['alt'] ?: tr($p['title']), 'block w-full') ?>
        </a>
        <?php endif; ?>
        <div class="ei-part-body">
          <div class="ei-part-head">
            <h3 class="text-royal-ink text-lg font-bold"><?= e(tr($p['title'])) ?></h3>
            <?php if (tr($p['value']) !== ''): ?><span class="badge-gold-soft inline-block rounded-full px-3 py-1 text-xs font-bold"><?= e(tr($p['value'])) ?></span><?php endif; ?>
          </div>
          <p class="highlight-desc mt-2"><?= e(tr($p['desc'])) ?></p>
          <ul class="ei-checklist mt-3">
            <?php foreach ($p['items'] as $tg): ?>
              <li><?= e(tr($tg)) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if ($showEntrances): ?>
  <div class="<?= PANEL_CLASS ?> ei-inline-list">
    <p class="ei-venue-sub"><?= e(tr($heads['entrances']['title'])) ?></p>
    <div class="ei-chips">
      <?php foreach ($info['entrances'] as $en): ?>
        <span class="ei-chip"><?= render_icon('pin', 14) ?><?= e(tr($en['title'])) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- 7. ลานอนุสาวรีย์ท้าวสุรนารี -->
<?php if ($show('monument', ($heads['monument']['img'] ?? '') !== '' || $showSpots || $showMarkets)): ?>
<div class="page-section-gap">
  <?= render_section_head(tr($heads['monument']['title']), 'Monument Square') ?>
  <div class="ei-plan-grid">
    <?php if ($heads['monument']['img'] !== ''): ?>
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($heads['monument']['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame block">
        <?= render_img($heads['monument']['img'], $heads['monument']['alt'] ?: tr(['แผนที่พื้นที่ลานอนุสาวรีย์ท้าวสุรนารี', 'Map of the Thao Suranari Monument area']), 'block w-full') ?>
      </a>
      <figcaption><?= e(tr(['ภาพมุมสูงพื้นที่จัดงาน (คลิกเพื่อดูภาพขยาย)', 'Aerial view of the area (click to enlarge)'])) ?></figcaption>
    </figure>
    <?php endif; ?>
    <?php if ($showSpots || $showMarkets): ?>
    <div class="<?= PANEL_CLASS ?> ei-table-card">
      <?php if ($showSpots): ?>
      <p class="ei-venue-sub"><?= e(tr($heads['spots']['title'])) ?></p>
      <ul class="ei-checklist">
        <?php foreach ($info['spots'] as $s): ?>
          <li><?= e(tr($s['title'])) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if ($showMarkets): ?>
      <p class="ei-venue-sub mt-5"><?= e(tr($heads['markets']['title'])) ?></p>
      <ul class="ei-checklist">
        <?php foreach ($info['markets'] as $m): ?>
          <li><?= e(tr($m['title'])) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- 8. แผนที่ราชภัฏวิจัย -->
<?php if ($show('research', $info['research'] !== [] || $showExample)): ?>
<div class="page-section-gap">
  <?= render_section_head(tr($heads['research']['title']), 'Research Map') ?>
  <p class="highlight-desc mb-5"><?= e(tr($heads['research']['desc'])) ?></p>
  <?php if ($info['research']): ?>
  <div class="<?= PANEL_CLASS ?> divide-gold-soft">
    <?php foreach ($info['research'] as $i => $th): ?>
      <article class="ei-theme-row">
        <span class="font-display text-gold-champagne text-xl font-bold"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <div class="min-w-0">
          <h3 class="text-royal-ink font-bold"><?= e(tr($th['title'])) ?></h3>
          <p class="text-muted-plum mt-1 text-sm"><?= e(tr($th['desc'])) ?></p>
        </div>
        <?php if (tr($th['note']) !== ''): ?><p class="ei-theme-result"><?= render_icon('arrow', 15) ?><span><?= e(tr($th['note'])) ?></span></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($showExample): ?>
  <div class="<?= PANEL_CLASS ?> ei-flow mt-5">
    <p class="ei-venue-sub"><?= e(tr($heads['example']['title'])) ?></p>
    <ol class="ei-flow-steps ei-flow-steps-5">
      <?php foreach ($info['example'] as $i => $s): ?>
        <li>
          <span class="ei-flow-dot"><?= $i + 1 ?></span>
          <strong><?= e(tr($s['title'])) ?></strong>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- 9. ครูของแผ่นดิน -->
<?php if ($show('teachers', $info['teachers'] !== [])): ?>
<div class="page-section-gap">
  <?= render_section_head(tr($heads['teachers']['title']), 'Teachers of the Land') ?>
  <p class="highlight-desc mb-5"><?= e(tr($heads['teachers']['desc'])) ?></p>
  <div class="ei-two-col">
    <?php foreach ($info['teachers'] as $i => $it): ?>
      <div class="<?= PANEL_CLASS ?> card-soft-hover ei-pavilion ei-teacher">
        <span class="ei-pavilion-no"><?= $i + 1 ?></span>
        <div>
          <p class="text-royal-ink font-bold"><?= e(tr($it['title'])) ?></p>
          <p class="highlight-desc mt-1.5"><?= e(tr($it['desc'])) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- 10. กิจกรรมเพิ่มเติม -->
<?php if ($show('extras', $info['extras'] !== [])): ?>
<div class="page-section-gap">
  <?= render_section_head(tr($heads['extras']['title']), 'Special Events') ?>
  <div class="<?= PANEL_CLASS ?> divide-gold-soft">
    <?php foreach ($info['extras'] as $x): ?>
      <article class="ei-extra-row">
        <div class="ei-extra-date">
          <strong><?= e(tr($x['value'])) ?></strong>
          <?php if (tr($x['theme']) !== ''): ?><span><?= e(tr($x['theme'])) ?></span><?php endif; ?>
        </div>
        <div class="min-w-0">
          <h3 class="text-royal-ink font-bold"><?= e(tr($x['title'])) ?></h3>
          <?php if (tr($x['subtitle']) !== ''): ?><p class="text-muted-plum mt-1 flex gap-1.5 text-sm"><span class="ei-extra-pin"><?= render_icon('pin', 15) ?></span><span><?= e(tr($x['subtitle'])) ?></span></p><?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php
echo render_page_end();
