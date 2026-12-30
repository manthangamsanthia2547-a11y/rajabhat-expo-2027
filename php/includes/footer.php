<?php
declare(strict_types=1);

$contact = site_contact();
$footerVenues = site_venues();
?>
  </main>
  <footer class="bg-royal-footer footer-tech relative overflow-hidden">
    <canvas class="tech-network" aria-hidden="true"></canvas>
    <?= render_footer_wave_border() ?>
    <?= render_kanok_bottom('gold') ?>
    <div class="<?= WRAP_CLASS ?> relative grid gap-7 py-12 sm:grid-cols-2 lg:grid-cols-3">
      <div>
        <div class="flex shrink-0 items-center gap-2.5">
          <span class="font-display text-gold-champagne text-[32px] leading-none tracking-[-.05em] italic">2027</span>
          <span class="font-display text-[14px] leading-[1.15] font-semibold text-white">Rajabhat<br>Expo</span>
          <span class="border-gold-soft ml-1 border-l pl-2.5">
            <?= render_img(MEDIA['logoNrru'], 'NRRU', 'h-10 w-8 object-contain', true) ?>
          </span>
        </div>
        <p class="mt-4 font-bold text-white"><?= e(t(SITE['titleTH'], SITE['titleEN'])) ?></p>
        <p class="text-pearl-soft mt-2 text-sm leading-relaxed">
          <?= e($contact['footer_tagline']) ?>
        </p>
      </div>
      <div>
        <h2 class="text-gold-champagne mb-3 font-bold"><?= e(t('ข้อมูลการจัดงาน', 'Event Information')) ?></h2>
        <p class="text-pearl mb-2 flex gap-2 text-sm">
          <span class="text-gold-champagne"><?= render_icon('cal', 17) ?></span>
          <?= e(t(SITE['dateTH'], SITE['dateEN'])) ?>
        </p>
        <?php if ($footerVenues !== []): ?>
          <?php foreach ($footerVenues as $fv): ?>
            <p class="text-pearl-soft mb-2 flex gap-2 text-sm leading-relaxed">
              <span class="text-gold-champagne shrink-0"><?= render_icon('pin', 17) ?></span>
              <span>
                <?php if ($fv['org'] !== ''): ?><?= e($fv['org']) ?><br><?php endif; ?>
                <?php if ($fv['map_url'] !== ''): ?>
                  <a class="footer-link" href="<?= e($fv['map_url']) ?>" target="_blank" rel="noopener"><?= e($fv['name']) ?></a>
                <?php else: ?>
                  <?= e($fv['name']) ?>
                <?php endif; ?>
              </span>
            </p>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-pearl-soft flex gap-2 text-sm leading-relaxed">
            <span class="text-gold-champagne"><?= render_icon('pin', 17) ?></span>
            <span>
              <?php if ($contact['venue_org'] !== ''): ?><?= e($contact['venue_org']) ?><br><?php endif; ?>
              <?php if ($contact['map_url'] !== ''): ?>
                <a class="footer-link" href="<?= e($contact['map_url']) ?>" target="_blank" rel="noopener"><?= e($contact['venue_name']) ?></a>
              <?php else: ?>
                <?= e($contact['venue_name']) ?>
              <?php endif; ?>
            </span>
          </p>
        <?php endif; ?>
      </div>
      <div>
        <h2 class="text-gold-champagne mb-3 font-bold"><?= e(t('ติดต่อเรา', 'Contact Us')) ?></h2>
        <p class="text-pearl-soft text-sm"><?= e(pt('footer_contact')) ?></p>
        <a class="footer-link mt-1 inline-flex min-h-9 items-center text-sm" href="<?= e(page_url('contact')) ?>"><?= e(pt('footer_contact_link')) ?></a>
        <?= render_contact_lines(['map_url' => ''] + $contact, 'footer-contact-lines') ?>
        <?php if (($channels = site_channels()) !== []): ?>
        <ul class="qr-list" aria-label="<?= e(t('QR Code ช่องทางติดต่อ', 'Contact QR codes')) ?>">
          <?php foreach ($channels as $c): ?>
          <li>
            <a class="qr-item" href="<?= e($c['image']) ?>" target="_blank" rel="noopener" data-qr data-qr-title="<?= e($c['title']) ?>" data-qr-url="<?= e($c['url']) ?>" data-qr-open="<?= e(t('เปิดลิงก์', 'Open link')) ?>" data-qr-close="<?= e(t('ปิด', 'Close')) ?>" title="<?= e(t('ดู QR Code ขนาดใหญ่', 'View larger QR code')) ?>">
              <img src="<?= e($c['image']) ?>" alt="<?= e($c['alt']) ?>" loading="lazy" decoding="async">
              <span><?= e($c['title']) ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </div>
    <div class="<?= WRAP_CLASS ?> footer-bottom-bar relative flex flex-wrap items-center justify-between gap-x-4 py-3.5 text-sm">
      <span><?= e($contact['copyright']) ?></span>
      <div class="footer-cookie">
        <a href="<?= e(page_url('cookie-policy')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('นโยบายคุกกี้', 'Cookie policy')) ?></a>
        <button type="button" class="footer-link min-h-11 items-center" data-cookie-settings hidden><?= e(t('ตั้งค่าคุกกี้', 'Cookie settings')) ?></button>
      </div>
    </div>
  </footer>
  <div id="scroll-progress" class="scroll-progress-bar" aria-hidden="true"></div>
  <button id="back-to-top" type="button" class="back-to-top" aria-label="<?= e(t('กลับขึ้นด้านบน', 'Back to top')) ?>" title="<?= e(t('กลับขึ้นด้านบน', 'Back to top')) ?>">
    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
  </button>
  <?php if (mascot_visible()): ?>
  <div id="site-mascot" class="site-mascot" hidden>
    <div class="mascot-bubble" role="status">
      <button type="button" class="mascot-close" aria-label="<?= e(t('ปิดข้อความ', 'Close message')) ?>">×</button>
      <strong><?= e(pt('mascot_hello')) ?></strong>
      <span><?= e(pt('mascot_text')) ?></span>
      <a href="<?= e(page_url('register')) ?>" class="mascot-cta"><?= e(pt('mascot_cta')) ?></a>
    </div>
    <button type="button" class="mascot-figure" aria-label="<?= e(t('ทักทายน้อง', 'Say hi')) ?>">
      <img src="<?= e(asset_url(($mascot = site_mascot())['src'])) ?>" alt="<?= e(t('มาสคอตงาน Rajabhat Expo 2027', 'Rajabhat Expo 2027 mascot')) ?>" width="<?= $mascot['w'] ?>" height="<?= $mascot['h'] ?>" loading="lazy" decoding="async">
      <span class="mascot-shadow" aria-hidden="true"></span>
      <span class="mascot-hello" aria-hidden="true"><?= e(pt('mascot_hello')) ?></span>
    </button>
  </div>
  <?php endif; ?>
  <?php require __DIR__ . '/accessibility.php'; ?>
  <script defer src="<?= e(asset_url('assets/js/cookie-consent.js')) ?>"></script>
  <script defer src="<?= e(asset_url('assets/js/accessibility.js')) ?>"></script>
  <script defer src="<?= e(asset_url('assets/js/thai-digits.js')) ?>"></script>
  <script defer src="<?= e(asset_url('assets/js/interactions.js')) ?>"></script>
</body>
</html>
