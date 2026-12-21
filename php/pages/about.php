<?php
declare(strict_types=1);

$data = expo_data();
$targetEN = ['Research presentations', 'Partner organizations', 'Visitors', 'Satisfaction'];

echo render_page_start('about', t('พลังวิจัย ภูมิปัญญาอีสาน เชื่อมต่ออนาคตไทยด้วยวิจัยและนวัตกรรม', 'Harnessing research and Isan wisdom to connect Thailand’s future through innovation.'));
?>
<div class="about-hero-grid">
  <div>
    <?= render_section_head(t('ความเป็นมาของงาน', 'About the Expo'), 'Research Synergy') ?>
    <p class="highlight-desc whitespace-pre-line leading-[1.85]">
      <?= e(t(
          (string) ($data['overview'] ?? ''),
          'Hosted by Nakhon Ratchasima Rajabhat University with universities, government, private-sector and community partners from Northeastern Thailand. Supported by NRCT and MHESI, the Expo showcases Isan research and innovation by connecting local wisdom with modern technology.'
      )) ?>
    </p>
  </div>
  <div class="media-zoom-frame rounded-[22px] shadow-[0_12px_30px_-8px_rgba(67,32,79,0.16)]">
    <?= render_img(MEDIA['heroBanner'], t('แบนเนอร์ Rajabhat Expo 2027', 'Rajabhat Expo 2027 banner'), 'block w-full object-cover') ?>
  </div>
</div>

<?php if (!empty($data['objectives'])): ?>
  <div class="page-section-gap">
    <?= render_section_head(t('วัตถุประสงค์การจัดงาน', 'Objectives'), 'Objectives') ?>
    <?= render_content_list($data['objectives']) ?>
  </div>
<?php endif; ?>

<div class="page-section-gap">
  <?= render_section_head(t('กิจกรรมภายในงาน', 'Event Highlights'), 'Activities') ?>
  <?= render_highlights(true) ?>
</div>

<?php if (!empty($data['zones'])): ?>
  <div class="page-section-gap">
    <?= render_section_head(t('พื้นที่ไฮไลต์ 5 โซน', 'Five Highlight Zones'), 'Highlight Zones') ?>
    <?= render_content_list($data['zones']) ?>
  </div>
<?php endif; ?>

<?php if (!empty($data['themes'])): ?>
  <div class="page-section-gap">
    <?= render_section_head(t('ประเด็นวิชาการ 5 ด้าน', 'Five Research Themes'), 'Research Themes') ?>
    <?= render_content_list($data['themes']) ?>
  </div>
<?php endif; ?>

<?php if (!empty($data['targets'])): ?>
  <div class="page-section-gap">
    <?= render_section_head(t('เป้าหมายการจัดงาน', 'Event Targets'), 'Targets') ?>
    <div class="stats-grid">
      <?php foreach ($data['targets'] as $i => $x): ?>
        <div class="<?= PANEL_CLASS ?> p-5">
          <p class="font-display text-imperial text-3xl font-bold"><?= e($x['value'] ?? '') ?></p>
          <p class="text-muted-plum mt-2 text-sm"><?= e(t($x['label'] ?? '', $targetEN[$i] ?? ($x['label'] ?? ''))) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
<?php
echo render_page_end();
