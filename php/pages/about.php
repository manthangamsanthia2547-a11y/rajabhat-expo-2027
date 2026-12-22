<?php
declare(strict_types=1);

$info = event_info();
$ov = $info['overview'];

echo render_page_start('about', tr($ov['concept']));
?>

<!-- 1. ภาพรวมงาน -->
<div class="about-hero-grid">
  <div>
    <?= render_section_head(tr(['ภาพรวมการจัดงาน', 'Event Overview']), 'Rajabhat Expo 2027') ?>
    <p class="ei-tagline"><?= e(tr($ov['tagline'])) ?></p>
    <p class="highlight-desc whitespace-pre-line leading-[1.85]"><?= e(tr($ov['desc'])) ?></p>
    <p class="ei-motto"><?= render_diamond(14) ?> <?= e(tr($ov['motto'])) ?></p>
  </div>
  <div class="media-zoom-frame rounded-[22px] shadow-[0_12px_30px_-8px_rgba(11, 38, 100,0.16)]">
    <?= render_img($info['images']['overview'], tr(['3 พื้นที่จัดงาน Rajabhat Expo 2027', 'The three Rajabhat Expo 2027 venues']), 'block w-full object-cover') ?>
  </div>
</div>

<div class="stats-grid ei-facts page-section-gap">
  <?php foreach ($info['facts'] as $f): ?>
    <div class="<?= PANEL_CLASS ?> p-5">
      <p class="font-display text-imperial text-3xl font-bold"><?= e(tr($f['value'])) ?></p>
      <p class="text-muted-plum mt-2 text-sm"><?= e(tr($f['label'])) ?></p>
    </div>
  <?php endforeach; ?>
</div>

<!-- 2. 3 พื้นที่จัดงาน -->
<div class="page-section-gap">
  <?= render_section_head(tr(['3 พื้นที่จัดงาน', 'Three Venues']), 'Venues') ?>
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
        <div class="ei-venue-hours">
          <?= render_icon('cal', 18) ?>
          <span><?= e(tr(['เวลาเปิดงาน', 'Opening hours'])) ?></span>
          <strong><?= e(tr($v['hours'])) ?></strong>
        </div>
        <p class="ei-venue-theme"><?= e(tr($v['theme'])) ?></p>
        <p class="highlight-desc"><?= e(tr($v['desc'])) ?></p>
        <p class="ei-venue-sub"><?= e(tr(['กิจกรรมที่แนะนำ', 'Recommended activities'])) ?></p>
        <ul class="ei-checklist">
          <?php foreach ($v['activities'] as $a): ?>
            <li><?= e(tr($a)) ?></li>
          <?php endforeach; ?>
        </ul>
        <p class="ei-venue-note"><?= e(tr($v['note'])) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</div>

<!-- 3. การเดินทางระหว่าง 3 พื้นที่ -->
<div class="page-section-gap">
  <?= render_section_head(tr($info['flow']['title']), 'One Journey · Many Experiences') ?>
  <div class="<?= PANEL_CLASS ?> ei-flow">
    <p class="highlight-desc"><?= e(tr($info['flow']['desc'])) ?></p>
    <ol class="ei-flow-steps">
      <?php foreach ($info['flow']['steps'] as $i => $s): ?>
        <li>
          <span class="ei-flow-dot"><?= $i + 1 ?></span>
          <strong><?= e($s[0]) ?></strong>
          <span><?= e($s[1]) ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>

  <h3 class="ei-subhead"><?= e(tr(['ระบบเชื่อมทั้ง 3 พื้นที่', 'Connecting all three venues'])) ?></h3>
  <div class="ei-connect">
    <?php foreach ($info['connect'] as $c): ?>
      <div class="<?= PANEL_CLASS ?> card-soft-hover ei-connect-card">
        <span class="highlight-medallion highlight-medallion-sm"><?= render_icon($c['icon'], 20) ?></span>
        <div>
          <h4 class="text-royal-ink font-bold"><?= e(tr($c['title'])) ?></h4>
          <p class="text-muted-plum mt-1 text-sm"><?= e(tr($c['desc'])) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- 4. 7 Pavilion -->
<div class="page-section-gap">
  <?= render_section_head(tr(['7 Pavilion ที่ควรอยู่ครบ ณ NRRU', 'The 7 Pavilions at NRRU']), 'Pavilions') ?>
  <div class="ei-pavilions">
    <?php foreach ($info['pavilions'] as $i => $p): ?>
      <div class="<?= PANEL_CLASS ?> card-soft-hover ei-pavilion">
        <span class="ei-pavilion-no"><?= $i + 1 ?></span>
        <p class="text-royal-ink font-bold"><?= e(tr($p)) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- 5. ผังนิทรรศการ NRRU -->
<div class="page-section-gap">
  <?= render_section_head(tr(['ผังการจัดนิทรรศการ ณ หอประชุมราชภัฏรังสฤษฏ์', 'Exhibition Layout — Rajabhat Rangsarit Auditorium']), 'Floor Plan') ?>

  <?php if (!empty($info['hall']['dates'])): ?>
    <p class="text-royal-ink mb-5 inline-flex items-center gap-2 text-sm font-bold"><?= render_icon('cal', 16) ?><span><?= e(tr($info['hall']['dates'])) ?></span></p>
  <?php endif; ?>

  <div class="stats-grid">
    <?php foreach ($info['hall']['capacity'] as $c): ?>
      <div class="<?= PANEL_CLASS ?> p-5">
        <p class="font-display text-imperial text-2xl font-bold"><?= e(tr($c['value'])) ?></p>
        <p class="text-muted-plum mt-2 text-sm"><?= e(tr($c['label'])) ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="ei-plan-grid">
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($info['images']['floorPlan']) ?>" target="_blank" rel="noopener" class="media-zoom-frame block">
        <?= render_img($info['images']['floorPlan'], tr(['แผนผังการจัดนิทรรศการ หอประชุมราชภัฏรังสฤษฏ์', 'Exhibition floor plan of Rajabhat Rangsarit Auditorium']), 'block w-full') ?>
      </a>
      <figcaption><?= e(tr(['แผนผังโซนนิทรรศการ (คลิกเพื่อดูภาพขยาย)', 'Exhibition zones (click to enlarge)'])) ?></figcaption>
    </figure>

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
          <?php foreach ($info['hall']['zones'] as $i => $z): ?>
            <tr>
              <td><span class="ei-swatch" style="background: <?= e($z['color']) ?>"></span><?= $i + 1 ?>. <?= e(tr($z['name'])) ?></td>
              <td><?= e($z['size']) ?></td>
              <td><?= e($z['area']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="2"><?= e(tr(['พื้นที่นิทรรศการรวม', 'Total exhibition area'])) ?></td>
            <td>1,300</td>
          </tr>
        </tfoot>
      </table>
      <p class="text-muted-plum mt-3 text-sm"><?= e(tr($info['hall']['walkways'][0])) ?></p>
    </div>
  </div>

  <h3 class="ei-subhead"><?= e(tr(['บูธนิทรรศการ (รวมบูธมาตรฐาน 80 บูธ + พื้นที่พิเศษ)', 'Exhibition booths (80 standard booths + special areas)'])) ?></h3>
  <div class="ei-plan-grid ei-plan-grid-reverse">
    <div>
      <div class="ei-booths">
        <?php foreach ($info['hall']['booths'] as $b): ?>
          <div class="<?= PANEL_CLASS ?> card-soft-hover ei-booth">
            <span class="ei-booth-code"><?= e($b['code']) ?></span>
            <div class="min-w-0">
              <p class="text-royal-ink font-bold"><?= e(tr($b['name'])) ?></p>
              <p class="text-muted-plum text-sm"><?= e($b['range']) ?> · <?= e($b['count']) ?> <?= e(tr(['บูธ', 'booths'])) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="ei-venue-sub mt-5"><?= e(tr(['พื้นที่พิเศษ', 'Special areas'])) ?></p>
      <ul class="ei-checklist">
        <?php foreach ($info['hall']['special'] as $s): ?>
          <li><?= e(tr($s)) ?></li>
        <?php endforeach; ?>
      </ul>
      <p class="ei-venue-note"><?= e(tr($info['hall']['note'])) ?></p>
    </div>
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($info['images']['boothPlan']) ?>" target="_blank" rel="noopener" class="media-zoom-frame block">
        <?= render_img($info['images']['boothPlan'], tr(['ผังบูธนิทรรศการ โซน A–F', 'Booth layout, zones A–F']), 'block w-full') ?>
      </a>
      <figcaption><?= e(tr(['ผังบูธและมุมมองภายในหอประชุม (คลิกเพื่อดูภาพขยาย)', 'Booth layout and hall views (click to enlarge)'])) ?></figcaption>
    </figure>
  </div>
</div>

<!-- 6. เซ็นทรัล โคราช -->
<div class="page-section-gap">
  <?= render_section_head(tr(['พื้นที่จัดงาน ณ เซ็นทรัล โคราช', 'Central Korat Areas']), 'Central Korat') ?>
  <div class="ei-two-col">
    <?php foreach ($info['central']['parts'] as $p): ?>
      <article class="<?= PANEL_CLASS ?> ei-part">
        <a href="<?= e($p['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame block">
          <?= render_img($p['img'], tr($p['title']), 'block w-full') ?>
        </a>
        <div class="ei-part-body">
          <div class="ei-part-head">
            <h3 class="text-royal-ink text-lg font-bold"><?= e(tr($p['title'])) ?></h3>
            <span class="badge-gold-soft inline-block rounded-full px-3 py-1 text-xs font-bold"><?= e(tr($p['area'])) ?></span>
          </div>
          <p class="highlight-desc mt-2"><?= e(tr($p['desc'])) ?></p>
          <ul class="ei-checklist mt-3">
            <?php foreach ($p['tags'] as $tg): ?>
              <li><?= e(tr($tg)) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <div class="<?= PANEL_CLASS ?> ei-inline-list">
    <p class="ei-venue-sub"><?= e(tr(['ทางเข้า–ออก ศูนย์การค้าเซ็นทรัล โคราช', 'Central Korat entrances'])) ?></p>
    <div class="ei-chips">
      <?php foreach ($info['central']['entrances'] as $en): ?>
        <span class="ei-chip"><?= render_icon('pin', 14) ?><?= e(tr($en)) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- 7. ลานอนุสาวรีย์ท้าวสุรนารี -->
<div class="page-section-gap">
  <?= render_section_head(tr(['พื้นที่จัดการแสดงศิลปวัฒนธรรม ลานอนุสาวรีย์ท้าวสุรนารี', 'Cultural Performance Area — Thao Suranari Monument']), 'Monument Square') ?>
  <div class="ei-plan-grid">
    <figure class="<?= PANEL_CLASS ?> ei-figure">
      <a href="<?= e($info['monument']['img']) ?>" target="_blank" rel="noopener" class="media-zoom-frame block">
        <?= render_img($info['monument']['img'], tr(['แผนที่พื้นที่ลานอนุสาวรีย์ท้าวสุรนารี', 'Map of the Thao Suranari Monument area']), 'block w-full') ?>
      </a>
      <figcaption><?= e(tr(['ภาพมุมสูงพื้นที่จัดงาน (คลิกเพื่อดูภาพขยาย)', 'Aerial view of the area (click to enlarge)'])) ?></figcaption>
    </figure>
    <div class="<?= PANEL_CLASS ?> ei-table-card">
      <p class="ei-venue-sub"><?= e(tr(['จุดสำคัญในพื้นที่', 'Key spots'])) ?></p>
      <ul class="ei-checklist">
        <?php foreach ($info['monument']['spots'] as $s): ?>
          <li><?= e(tr($s)) ?></li>
        <?php endforeach; ?>
      </ul>
      <p class="ei-venue-sub mt-5"><?= e(tr(['ตลาดเดินเดิ่น', 'Doen Doen walking market'])) ?></p>
      <ul class="ei-checklist">
        <?php foreach ($info['monument']['markets'] as $m): ?>
          <li><?= e(tr($m)) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<!-- 8. แผนที่ราชภัฏวิจัย -->
<div class="page-section-gap">
  <?= render_section_head(tr($info['researchMap']['title']), 'Research Map') ?>
  <p class="highlight-desc mb-5"><?= e(tr($info['researchMap']['tagline'])) ?></p>
  <div class="<?= PANEL_CLASS ?> divide-gold-soft">
    <?php foreach ($info['researchMap']['themes'] as $i => $th): ?>
      <article class="ei-theme-row">
        <span class="font-display text-gold-champagne text-xl font-bold"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <div class="min-w-0">
          <h3 class="text-royal-ink font-bold"><?= e(tr($th['name'])) ?></h3>
          <p class="text-muted-plum mt-1 text-sm"><?= e(tr($th['keys'])) ?></p>
        </div>
        <p class="ei-theme-result"><?= render_icon('arrow', 15) ?><span><?= e(tr($th['result'])) ?></span></p>
      </article>
    <?php endforeach; ?>
  </div>
  <div class="<?= PANEL_CLASS ?> ei-flow mt-5">
    <p class="ei-venue-sub"><?= e(tr($info['researchMap']['example']['title'])) ?></p>
    <ol class="ei-flow-steps ei-flow-steps-5">
      <?php foreach ($info['researchMap']['example']['steps'] as $i => $s): ?>
        <li>
          <span class="ei-flow-dot"><?= $i + 1 ?></span>
          <strong><?= e(tr($s)) ?></strong>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</div>

<!-- 9. ครูของแผ่นดิน -->
<div class="page-section-gap">
  <?= render_section_head(tr($info['teachers']['title']), 'Teachers of the Land') ?>
  <p class="highlight-desc mb-5"><?= e(tr($info['teachers']['desc'])) ?></p>
  <div class="ei-two-col">
    <?php foreach ($info['teachers']['items'] as $i => $it): ?>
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

<!-- 10. กิจกรรมเพิ่มเติม -->
<div class="page-section-gap">
  <?= render_section_head(tr(['กิจกรรมเพิ่มเติม', 'Additional Events']), 'Special Events') ?>
  <div class="<?= PANEL_CLASS ?> divide-gold-soft">
    <?php foreach ($info['extras'] as $x): ?>
      <article class="ei-extra-row">
        <div class="ei-extra-date">
          <strong><?= e(tr($x['date'])) ?></strong>
          <?php if (tr($x['time']) !== ''): ?><span><?= e(tr($x['time'])) ?></span><?php endif; ?>
        </div>
        <div class="min-w-0">
          <h3 class="text-royal-ink font-bold"><?= e(tr($x['title'])) ?></h3>
          <p class="text-muted-plum mt-1 flex gap-1.5 text-sm"><span class="ei-extra-pin"><?= render_icon('pin', 15) ?></span><span><?= e(tr($x['place'])) ?></span></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>

<?php
echo render_page_end();
