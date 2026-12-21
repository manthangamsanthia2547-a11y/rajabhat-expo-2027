<?php
declare(strict_types=1);

$palette = [
    ['Royal Violet', '#684477'],
    ['Lavender', '#9274A3'],
    ['Light Lavender', '#F0E9F2'],
    ['Champagne Gold', '#D6AD68'],
    ['Soft Gold', '#F5DFAE'],
    ['Pearl White', '#FAF7F5'],
];

echo render_page_start('design-system', 'Royal Purple & Champagne Gold — Official Design System for Rajabhat Expo 2027.');
echo render_section_head('Color Identity', 'Tokens');
?>
<div class="palette-grid">
  <?php foreach ($palette as [$label, $color]): ?>
    <div class="<?= PANEL_CLASS ?> overflow-hidden">
      <div class="border-gold-soft h-20 border-b" style="background: <?= e($color) ?>"></div>
      <div class="text-royal-ink p-3.5 text-sm font-bold">
        <?= e($label) ?> <span class="text-muted-plum ml-1 font-medium"><?= e($color) ?></span>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="page-section-gap">
  <?= render_section_head('Buttons & Interactive States', 'Components') ?>
  <div class="<?= PANEL_CLASS ?> flex flex-wrap items-center gap-3.5 p-6">
    <?= render_btn(page_url('schedule'), 'Primary Royal Purple', 'primary') ?>
    <?= render_btn(page_url('register'), 'Highlight Metallic Gold', 'gold') ?>
    <?= render_btn(page_url('documents'), 'Secondary Outline', 'outline') ?>
    <?= render_btn(page_url('register'), 'Pill Highlight', 'gold', 'arrow', 'md', true) ?>
    <?= render_btn(page_url('schedule'), 'Pill Primary', 'primary', 'cal', 'md', true) ?>
  </div>
</div>
<?php
echo render_page_end();
