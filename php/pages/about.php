<?php
declare(strict_types=1);

$info = event_info();
$heads = $info['heads'];
// บล็อกที่แสดง: หัวข้อต้องตั้งเป็น "แสดง" และมีเนื้อหาหรือรูปอย่างน้อย 1 อย่าง
$ov = $heads['intro'] ?? null;
$show = static fn (string $code, bool $hasContent): bool => isset($heads[$code]) && ($hasContent || $heads[$code]['img'] !== '');
// รูปที่แอดมินใส่ให้หัวข้อหรือรายการ (ไม่มีรูป = ไม่แสดงอะไร)
$picture = static fn (?array $x, string $class = 'about-text-img'): string => ($x['img'] ?? '') !== ''
    ? render_img($x['img'], $x['alt'] ?: tr($x['title']), $class) : '';
$hasImg = static fn (array $x): string => $x['img'] !== '' ? ' ei-has-img' : '';

$showVenues = $show('venues', $info['venues'] !== []);
$showFlow = $show('flow', $info['steps'] !== []);
$showConnect = $show('connect', $info['connect'] !== []);
$showPavilions = $show('pavilions', $info['pavilions'] !== []);
$showHall = $show('hall', $info['capacity'] !== [] || $info['zones'] !== [] || ($heads['hall']['img'] ?? '') !== '');
$showSpecial = $show('special', $info['special'] !== []);
$showBooths = $show('booths', $info['booths'] !== [] || ($heads['booths']['img'] ?? '') !== '') || $showSpecial;
$showEntrances = $show('entrances', $info['entrances'] !== []);
$showCentral = $show('central', $info['parts'] !== [] || $showEntrances);
$showSpots = $show('spots', $info['spots'] !== []);
$showMarkets = $show('markets', $info['markets'] !== []);
$showMonument = $show('monument', ($heads['monument']['img'] ?? '') !== '' || $showSpots || $showMarkets);
$showExample = $show('example', $info['example'] !== []);
$showResearch = $show('research', $info['research'] !== [] || $showExample);
$showTeachers = $show('teachers', $info['teachers'] !== []);
$showExtras = $show('extras', $info['extras'] !== []);

echo render_page_start('about', $ov ? tr($ov['subtitle']) : '');
?>

<!-- หัวข้อและเนื้อหาที่เพิ่มได้จากหลังบ้าน (เมนู "เกี่ยวกับงาน") -->
<?php foreach ($info['texts'] as $idx => $x): ?>
<section id="about-text-<?= $idx + 1 ?>" class="about-text about-section">
  <div class="<?= PANEL_CLASS ?> about-editorial-card">
    <div class="about-editorial-accent" aria-hidden="true"></div>
    <div class="about-editorial-head">
      <div class="about-editorial-kicker">
        <span class="text-gold-champagne"><?= render_diamond(14) ?></span>
        <span>Rajabhat Expo 2027</span>
      </div>
      <h2 class="about-editorial-title"><?= e(tr($x['title'])) ?></h2>
      <span class="about-editorial-rule" aria-hidden="true"></span>
    </div>
    <?php if ($x['img'] !== ''): ?>
      <figure class="about-editorial-media">
        <?= render_img($x['img'], $x['alt'] ?: tr($x['title']), 'about-text-img') ?>
      </figure>
    <?php endif; ?>
    <?php if (tr($x['desc']) !== ''): ?>
      <div class="rich-body about-editorial-body"><?= preg_replace('~(<p\b[^>]*>)(?:&nbsp;|[\s\x{00A0}])+~u', '$1', render_rich_body(tr($x['desc']), tr($x['title']))) /* ตัดเว้นวรรคที่พิมพ์ไว้หน้าย่อหน้า ให้ CSS เยื้องเท่ากันทุกย่อหน้า */ ?></div>
    <?php endif; ?>
  </div>
</section>
<?php endforeach; ?>

<!-- 1. ภาพรวมงาน + ตัวเลขสำคัญ -->
<?php if ($ov || $info['facts']): ?>
<section id="about-overview" class="about-section page-section-gap">
  <?php if ($ov): ?>
  <div class="<?= PANEL_CLASS ?> about-overview-card">
    <div class="about-hero-grid<?= $ov['img'] === '' ? ' about-hero-grid-single' : '' ?>">
      <div class="about-overview-copy">
        <div class="about-editorial-kicker">
          <span class="text-gold-champagne"><?= render_diamond(14) ?></span>
          <span>Rajabhat Expo 2027 · Overview</span>
        </div>
        <h2 class="about-overview-title"><?= e(tr($ov['title'])) ?></h2>
        <?php if (tr($ov['theme']) !== ''): ?>
          <p class="ei-tagline"><?= e(tr($ov['theme'])) ?></p>
        <?php endif; ?>
        <p class="about-overview-desc"><?= e(tr($ov['desc'])) ?></p>
        <?php if (tr($ov['note']) !== ''): ?>
          <p class="ei-motto"><?= render_diamond(15) ?><span><?= e(tr($ov['note'])) ?></span></p>
        <?php endif; ?>
      </div>
      <?php if ($ov['img'] !== ''): ?>
      <div class="about-overview-media">
        <div class="media-zoom-frame about-overview-frame">
          <?= render_img($ov['img'], $ov['alt'] ?: tr(['3 พื้นที่จัดงาน Rajabhat Expo 2027', 'The three Rajabhat Expo 2027 venues']), 'block w-full object-cover') ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($info['facts']): ?>
  <div class="about-stats-band bg-royal-band relative overflow-hidden">
    <?= render_weave('right-0 bottom-0 w-[300px] text-gold-champagne opacity-15') ?>
    <div class="about-stats-grid relative z-10">
      <?php foreach ($info['facts'] as $f): ?>
        <div class="stat-glass-card about-stat-item">
          <p class="font-display"><?= e(tr($f['value'])) ?></p>
          <p class="mt-2 text-sm"><?= e(tr($f['title'])) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- 2. พื้นที่จัดงาน -->
<?php if ($showVenues): ?>
<section id="about-venues" class="about-section page-section-gap">
  <?= render_section_head(tr($heads['venues']['title']), 'Three Connected Venues') ?>
  <?= $picture($heads['venues'] ?? null) ?>
  <div class="ei-venues">
    <?php foreach ($info['venues'] as $v): ?>
      <article class="<?= PANEL_CLASS ?> ei-venue ei-tone-<?= e($v['tone']) ?>">
        <header class="ei-venue-head">
          <span class="ei-venue-no"><?= e(str_pad((string) $v['no'], 2, '0', STR_PAD_LEFT)) ?></span>
          <div class="min-w-0">
            <h3 class="ei-venue-name"><?= e(tr($v['name'])) ?></h3>
            <p class="ei-venue-role"><?= e(tr($v['role'])) ?></p>
          </div>
        </header>
        <div class="ei-venue-body">
          <?= $picture($v, 'ei-card-img') ?>
          <?php if (tr($v['hours']) !== ''): ?>
          <div class="ei-venue-hours">
            <span class="ei-venue-hours-label">
              <?= render_icon('cal', 17) ?>
              <span><?= e(tr(['เวลาเปิดงาน', 'Opening hours'])) ?></span>
            </span>
            <strong><?= e(tr($v['hours'])) ?></strong>
          </div>
          <?php endif; ?>
          <?php if (tr($v['theme']) !== ''): ?>
            <p class="ei-venue-theme"><?= render_diamond(12) ?><span><?= e(tr($v['theme'])) ?></span></p>
          <?php endif; ?>
          <p class="highlight-desc"><?= e(tr($v['desc'])) ?></p>
          <?php if ($v['activities']): ?>
          <div class="ei-venue-list-box">
            <p class="ei-venue-sub"><?= e(tr(['กิจกรรมที่แนะนำ', 'Recommended activities'])) ?></p>
            <ul class="ei-checklist">
              <?php foreach ($v['activities'] as $a): ?>
                <li><?= e(tr($a)) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>
          <?php if (tr($v['note']) !== ''): ?>
            <p class="ei-venue-note"><?= e(tr($v['note'])) ?></p>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 3. การเดินทางระหว่างพื้นที่ -->
<?php if ($showFlow || $showConnect): ?>
<section id="about-journey" class="about-section page-section-gap">
  <?php if ($showFlow): ?>
  <?= render_section_head(tr($heads['flow']['title']), 'One Journey · Many Experiences') ?>
  <?= $picture($heads['flow'] ?? null) ?>
  <div class="<?= PANEL_CLASS ?> ei-flow">
    <p class="ei-flow-lead"><?= e(tr($heads['flow']['desc'])) ?></p>
    <ol class="ei-flow-steps">
      <?php foreach ($info['steps'] as $i => $s): ?>
        <li>
          <span class="ei-flow-dot"><?= $i + 1 ?></span>
          <strong><?= e(tr($s['title'])) ?></strong>
          <?php if (tr($s['value']) !== ''): ?>
            <span class="ei-flow-time"><?= e(tr($s['value'])) ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
  <?php endif; ?>

  <?php if ($showConnect): ?>
  <h3 class="ei-subhead"><?= render_diamond(13) ?><span><?= e(tr($heads['connect']['title'])) ?></span></h3>
  <?= $picture($heads['connect'] ?? null) ?>
  <div class="ei-connect">
    <?php foreach ($info['connect'] as $c): ?>
      <div class="<?= PANEL_CLASS ?> card-soft-hover ei-connect-card<?= $hasImg($c) ?>">
        <?= $picture($c, 'ei-card-img') ?>
        <span class="highlight-medallion highlight-medallion-sm"><?= render_icon($c['style'], 20) ?></span>
        <div class="min-w-0">
          <h4 class="text-royal-ink font-bold"><?= e(tr($c['title'])) ?></h4>
          <p class="text-muted-plum mt-1.5 text-sm leading-relaxed"><?= e(tr($c['desc'])) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- 4. Pavilion -->
<?php if ($showPavilions): ?>
<section id="about-pavilions" class="about-section page-section-gap">
  <?= render_section_head(tr($heads['pavilions']['title']), 'Exhibition Pavilions') ?>
  <?= $picture($heads['pavilions'] ?? null) ?>
  <div class="ei-pavilions">
    <?php foreach ($info['pavilions'] as $i => $p): ?>
      <div class="<?= PANEL_CLASS ?> card-soft-hover ei-pavilion<?= $i === 0 ? ' ei-pavilion-featured' : '' ?><?= $hasImg($p) ?>">
        <?= $picture($p, 'ei-card-img') ?>
        <span class="ei-pavilion-no"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <div class="min-w-0">
          <span class="ei-pavilion-label">Pavilion <?= $i + 1 ?></span>
          <p class="ei-pavilion-title"><?= e(tr($p['title'])) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 5. ผังนิทรรศการ NRRU -->
<?php if ($showHall || $showBooths): ?>
<section id="about-hall" class="about-section page-section-gap">
  <?php if ($showHall): ?>
  <?= render_section_head(tr($heads['hall']['title']), 'NRRU Floor Plan') ?>

  <?php if (tr($heads['hall']['value']) !== ''): ?>
    <p class="ei-date-pill"><?= render_icon('cal', 16) ?><span><?= e(tr($heads['hall']['value'])) ?></span></p>
  <?php endif; ?>

  <?php if ($info['capacity']): ?>
  <div class="stats-grid ei-capacity-grid">
    <?php foreach ($info['capacity'] as $c): ?>
      <div class="<?= PANEL_CLASS ?> ei-metric-card">
        <p class="font-display ei-metric-value"><?= e(tr($c['value'])) ?></p>
        <p class="text-muted-plum mt-1.5 text-sm"><?= e(tr($c['title'])) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="ei-plan-grid">
    <?php if ($heads['hall']['img'] !== ''): ?>
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($heads['hall']['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame ei-figure-link block">
        <?= render_img($heads['hall']['img'], $heads['hall']['alt'] ?: tr(['แผนผังการจัดนิทรรศการ หอประชุมราชภัฏรังสฤษฏ์', 'Exhibition floor plan of Rajabhat Rangsarit Auditorium']), 'block w-full') ?>
        <span class="ei-zoom-badge" aria-hidden="true"><?= render_icon('search', 14) ?><span><?= e(tr(['คลิกขยาย', 'Enlarge'])) ?></span></span>
      </a>
      <figcaption><?= e(tr(['แผนผังโซนนิทรรศการ (คลิกเพื่อดูภาพขยาย)', 'Exhibition zones (click to enlarge)'])) ?></figcaption>
    </figure>
    <?php endif; ?>

    <?php if ($info['zones']): ?>
    <div class="<?= PANEL_CLASS ?> ei-table-card">
      <div class="ei-table-scroll">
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
      </div>
      <?php if (tr($heads['hall']['note']) !== ''): ?><p class="ei-table-note"><?= e(tr($heads['hall']['note'])) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($showBooths): ?>
  <?php if (isset($heads['booths'])): ?><h3 class="ei-subhead"><?= render_diamond(13) ?><span><?= e(tr($heads['booths']['title'])) ?></span></h3><?php endif; ?>
  <div class="ei-plan-grid ei-plan-grid-reverse">
    <div class="ei-booths-col">
      <?php if (isset($heads['booths']) && $info['booths']): ?>
      <div class="ei-booths">
        <?php foreach ($info['booths'] as $b): ?>
          <div class="<?= PANEL_CLASS ?> card-soft-hover ei-booth<?= $hasImg($b) ?>">
            <?= $picture($b, 'ei-card-img') ?>
            <span class="ei-booth-code"><?= e(tr($b['value'])) ?></span>
            <div class="min-w-0 flex-1">
              <p class="text-royal-ink font-bold leading-snug"><?= e(tr($b['title'])) ?></p>
              <p class="ei-booth-meta">
                <span><?= e(tr($b['subtitle'])) ?></span>
                <span class="ei-booth-count"><?= number_format($b['amount']) ?> <?= e(tr(['บูธ', 'booths'])) ?></span>
              </p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if ($showSpecial): ?>
      <div class="<?= PANEL_CLASS ?> ei-special-box">
        <p class="ei-venue-sub"><?= e(tr($heads['special']['title'])) ?></p>
        <?= $picture($heads['special'] ?? null) ?>
        <ul class="ei-checklist">
          <?php foreach ($info['special'] as $s): ?>
            <li><?= e(tr($s['title'])) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
      <?php if (tr($heads['booths']['note'] ?? []) !== ''): ?><p class="ei-venue-note mt-4"><?= e(tr($heads['booths']['note'])) ?></p><?php endif; ?>
    </div>
    <?php if (($heads['booths']['img'] ?? '') !== ''): ?>
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($heads['booths']['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame ei-figure-link block">
        <?= render_img($heads['booths']['img'], $heads['booths']['alt'] ?: tr(['ผังบูธนิทรรศการ โซน A–F', 'Booth layout, zones A–F']), 'block w-full') ?>
        <span class="ei-zoom-badge" aria-hidden="true"><?= render_icon('search', 14) ?><span><?= e(tr(['คลิกขยาย', 'Enlarge'])) ?></span></span>
      </a>
      <figcaption><?= e(tr(['ผังบูธและมุมมองภายในหอประชุม (คลิกเพื่อดูภาพขยาย)', 'Booth layout and hall views (click to enlarge)'])) ?></figcaption>
    </figure>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- 6. เซ็นทรัล โคราช -->
<?php if ($showCentral): ?>
<section id="about-central" class="about-section page-section-gap">
  <?= render_section_head(tr($heads['central']['title']), 'Central Korat') ?>
  <?= $picture($heads['central'] ?? null) ?>
  <div class="ei-two-col">
    <?php foreach ($info['parts'] as $p): ?>
      <article class="<?= PANEL_CLASS ?> card-soft-hover ei-part">
        <?php if ($p['img'] !== ''): ?>
        <a href="<?= e($p['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame ei-figure-link block">
          <?= render_img($p['img'], $p['alt'] ?: tr($p['title']), 'block w-full') ?>
          <span class="ei-zoom-badge" aria-hidden="true"><?= render_icon('search', 14) ?><span><?= e(tr(['คลิกขยาย', 'Enlarge'])) ?></span></span>
        </a>
        <?php endif; ?>
        <div class="ei-part-body">
          <div class="ei-part-head">
            <h3 class="text-royal-ink text-lg font-bold"><?= e(tr($p['title'])) ?></h3>
            <?php if (tr($p['value']) !== ''): ?><span class="badge-gold-soft inline-block rounded-full px-3.5 py-1 text-xs font-bold"><?= e(tr($p['value'])) ?></span><?php endif; ?>
          </div>
          <p class="highlight-desc mt-2.5"><?= e(tr($p['desc'])) ?></p>
          <ul class="ei-checklist mt-4">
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
    <?= $picture($heads['entrances'] ?? null) ?>
    <div class="ei-chips">
      <?php foreach ($info['entrances'] as $en): ?>
        <span class="ei-chip"><?= render_icon('pin', 14) ?><span><?= e(tr($en['title'])) ?></span></span>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- 7. ลานอนุสาวรีย์ท้าวสุรนารี -->
<?php if ($showMonument): ?>
<section id="about-monument" class="about-section page-section-gap">
  <?= render_section_head(tr($heads['monument']['title']), 'Monument Square') ?>
  <div class="ei-plan-grid">
    <?php if ($heads['monument']['img'] !== ''): ?>
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($heads['monument']['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame ei-figure-link block">
        <?= render_img($heads['monument']['img'], $heads['monument']['alt'] ?: tr(['แผนที่พื้นที่ลานอนุสาวรีย์ท้าวสุรนารี', 'Map of the Thao Suranari Monument area']), 'block w-full') ?>
        <span class="ei-zoom-badge" aria-hidden="true"><?= render_icon('search', 14) ?><span><?= e(tr(['คลิกขยาย', 'Enlarge'])) ?></span></span>
      </a>
      <figcaption><?= e(tr(['ภาพมุมสูงพื้นที่จัดงาน (คลิกเพื่อดูภาพขยาย)', 'Aerial view of the area (click to enlarge)'])) ?></figcaption>
    </figure>
    <?php endif; ?>
    <?php if ($showSpots || $showMarkets): ?>
    <div class="<?= PANEL_CLASS ?> ei-table-card ei-monument-card">
      <?php if ($showSpots): ?>
      <div class="ei-monument-group">
        <p class="ei-venue-sub"><?= e(tr($heads['spots']['title'])) ?></p>
        <?= $picture($heads['spots'] ?? null) ?>
        <ul class="ei-checklist">
          <?php foreach ($info['spots'] as $s): ?>
            <li><?= e(tr($s['title'])) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
      <?php if ($showMarkets): ?>
      <div class="ei-monument-group ei-monument-group-market">
        <p class="ei-venue-sub"><?= e(tr($heads['markets']['title'])) ?></p>
        <?= $picture($heads['markets'] ?? null) ?>
        <ul class="ei-checklist">
          <?php foreach ($info['markets'] as $m): ?>
            <li><?= e(tr($m['title'])) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- 8. แผนที่ราชภัฏวิจัย -->
<?php if ($showResearch): ?>
<section id="about-research" class="about-section page-section-gap">
  <?= render_section_head(tr($heads['research']['title']), 'Research Map') ?>
  <?= $picture($heads['research'] ?? null) ?>
  <p class="ei-section-lead"><?= e(tr($heads['research']['desc'])) ?></p>
  <?php if ($info['research']): ?>
  <div class="<?= PANEL_CLASS ?> ei-research-list divide-gold-soft">
    <?php foreach ($info['research'] as $i => $th): ?>
      <article class="ei-theme-row">
        <span class="ei-theme-no font-display"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <div class="min-w-0">
          <h3 class="text-royal-ink text-[1.02rem] font-bold"><?= e(tr($th['title'])) ?></h3>
          <p class="text-muted-plum mt-1 text-sm leading-relaxed"><?= e(tr($th['desc'])) ?></p>
          <?= $picture($th, 'ei-row-img') ?>
        </div>
        <?php if (tr($th['note']) !== ''): ?><p class="ei-theme-result"><?= render_icon('arrow', 15) ?><span><?= e(tr($th['note'])) ?></span></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($showExample): ?>
  <div class="<?= PANEL_CLASS ?> ei-flow ei-example-flow mt-5">
    <p class="ei-venue-sub"><?= e(tr($heads['example']['title'])) ?></p>
    <?= $picture($heads['example'] ?? null) ?>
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
</section>
<?php endif; ?>

<!-- 9. ครูของแผ่นดิน -->
<?php if ($showTeachers): ?>
<section id="about-teachers" class="about-section page-section-gap">
  <?= render_section_head(tr($heads['teachers']['title']), 'Teachers of the Land') ?>
  <?= $picture($heads['teachers'] ?? null) ?>
  <p class="ei-section-lead"><?= e(tr($heads['teachers']['desc'])) ?></p>
  <div class="ei-two-col">
    <?php foreach ($info['teachers'] as $i => $it): ?>
      <div class="<?= PANEL_CLASS ?> card-soft-hover ei-pavilion ei-teacher<?= $hasImg($it) ?>">
        <?= $picture($it, 'ei-card-img') ?>
        <span class="ei-pavilion-no"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <div class="min-w-0">
          <p class="text-royal-ink text-[1.02rem] font-bold"><?= e(tr($it['title'])) ?></p>
          <p class="highlight-desc mt-1.5"><?= e(tr($it['desc'])) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 10. กิจกรรมเพิ่มเติม -->
<?php if ($showExtras): ?>
<section id="about-extras" class="about-section page-section-gap">
  <?= render_section_head(tr($heads['extras']['title']), 'Special Events') ?>
  <?= $picture($heads['extras'] ?? null) ?>
  <div class="<?= PANEL_CLASS ?> ei-extras-card divide-gold-soft">
    <?php foreach ($info['extras'] as $x): ?>
      <article class="ei-extra-row">
        <div class="ei-extra-date">
          <strong><?= e(tr($x['value'])) ?></strong>
          <?php if (tr($x['theme']) !== ''): ?><span><?= e(tr($x['theme'])) ?></span><?php endif; ?>
        </div>
        <div class="min-w-0">
          <h3 class="text-royal-ink text-[1.02rem] font-bold"><?= e(tr($x['title'])) ?></h3>
          <?php if (tr($x['subtitle']) !== ''): ?><p class="text-muted-plum mt-1.5 flex items-start gap-1.5 text-sm"><span class="ei-extra-pin"><?= render_icon('pin', 15) ?></span><span><?= e(tr($x['subtitle'])) ?></span></p><?php endif; ?>
          <?= $picture($x, 'ei-row-img') ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php
echo render_page_end();
