<?php
declare(strict_types=1);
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
          <?= e(t('Research Synergy · พลังวิจัย ภูมิปัญญาอีสาน เชื่อมต่ออนาคตไทยด้วยวิจัยและนวัตกรรม', 'Research Synergy · Harnessing research and Isan wisdom to connect Thailand’s future through innovation')) ?>
        </p>
      </div>
      <div>
        <h2 class="text-gold-champagne mb-3 font-bold"><?= e(t('ข้อมูลการจัดงาน', 'Event Information')) ?></h2>
        <p class="text-pearl mb-2 flex gap-2 text-sm">
          <span class="text-gold-champagne"><?= render_icon('cal', 17) ?></span>
          <?= e(t(SITE['dateTH'], SITE['dateEN'])) ?>
        </p>
        <p class="text-pearl-soft flex gap-2 text-sm leading-relaxed">
          <span class="text-gold-champagne"><?= render_icon('pin', 17) ?></span>
          <span>
            <?= e(t('หอประชุมราชภัฏรังสฤษฏ์', 'Rajabhat Rangsarit Auditorium')) ?><br>
            <?= e(t('มหาวิทยาลัยราชภัฏนครราชสีมา (NRRU)', 'Nakhon Ratchasima Rajabhat University')) ?>
          </span>
        </p>
      </div>
      <div>
        <h2 class="text-gold-champagne mb-3 font-bold"><?= e(t('ติดต่อเรา', 'Contact Us')) ?></h2>
        <p class="text-pearl-soft text-sm"><?= e(t('มีคำถามเกี่ยวกับงาน ส่งข้อความถึงทีมงานได้ที่หน้าติดต่อเรา', 'Questions about the expo? Send the team a message.')) ?></p>
        <a class="footer-link mt-1 inline-flex min-h-9 items-center text-sm" href="<?= e(page_url('contact')) ?>"><?= e(t('ติดต่อทีมงาน', 'Contact the team')) ?></a>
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
      <span>© 2027 Rajabhat Expo · NRRU</span>
      <div class="footer-cookie">
        <a href="<?= e(page_url('cookie-policy')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('นโยบายคุกกี้', 'Cookie policy')) ?></a>
        <button type="button" class="footer-link min-h-11 items-center" data-cookie-settings hidden><?= e(t('ตั้งค่าคุกกี้', 'Cookie settings')) ?></button>
        <a href="<?= e(page_url('design-system')) ?>" class="footer-link inline-flex min-h-11 items-center">Design System</a>
      </div>
    </div>
  </footer>
  <div id="scroll-progress" class="scroll-progress-bar" aria-hidden="true"></div>
  <button id="back-to-top" type="button" class="back-to-top" aria-label="<?= e(t('กลับขึ้นด้านบน', 'Back to top')) ?>" title="<?= e(t('กลับขึ้นด้านบน', 'Back to top')) ?>">
    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
  </button>
  <div id="site-mascot" class="site-mascot" hidden>
    <div class="mascot-bubble" role="status">
      <button type="button" class="mascot-close" aria-label="<?= e(t('ปิดข้อความ', 'Close message')) ?>">×</button>
      <strong><?= e(t('สวัสดีครับ 👋', 'Hello! 👋')) ?></strong>
      <span><?= e(t('ยินดีต้อนรับสู่ Rajabhat Expo 2027', 'Welcome to Rajabhat Expo 2027')) ?></span>
      <a href="<?= e(page_url('register')) ?>" class="mascot-cta"><?= e(t('ลงทะเบียนเลย →', 'Register now →')) ?></a>
    </div>
    <button type="button" class="mascot-figure" aria-label="<?= e(t('ทักทายน้อง', 'Say hi')) ?>">
      <img src="<?= e(asset_url(($mascot = site_mascot())['src'])) ?>" alt="<?= e(t('มาสคอตงาน Rajabhat Expo 2027', 'Rajabhat Expo 2027 mascot')) ?>" width="<?= $mascot['w'] ?>" height="<?= $mascot['h'] ?>" loading="lazy" decoding="async">
      <span class="mascot-shadow" aria-hidden="true"></span>
      <span class="mascot-hello" aria-hidden="true">สวัสดีครับ 👋</span>
    </button>
  </div>
  <?php require __DIR__ . '/accessibility.php'; ?>
  <script defer src="<?= e(asset_url('assets/js/cookie-consent.js')) ?>"></script>
  <script defer src="<?= e(asset_url('assets/js/accessibility.js')) ?>"></script>
  <script defer src="<?= e(asset_url('assets/js/thai-digits.js')) ?>"></script>
  <script defer src="<?= e(asset_url('assets/js/interactions.js')) ?>"></script>
</body>
</html>
