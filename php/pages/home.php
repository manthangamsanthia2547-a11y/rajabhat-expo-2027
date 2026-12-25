<?php
declare(strict_types=1);

$banners = site_banners();
$bannerCount = count($banners);
$heroTitle = explode(' · ', t(SITE['titleTH'], SITE['titleEN']), 2);
$heroVenues = site_venues();
?>
<section aria-label="<?= e(t('แบนเนอร์หน้าแรก', 'Homepage banner')) ?>" class="hero-stage bg-pearl relative">
  <div class="hero-ambient-orb hero-ambient-purple" aria-hidden="true"></div>
  <div class="hero-ambient-orb hero-ambient-gold" aria-hidden="true"></div>

  <div class="bg-pearl relative w-full">
    <div
      id="hero-carousel"
      class="hero-carousel w-full"
      role="region"
      aria-roledescription="carousel"
      aria-label="<?= e(t('สไลด์แบนเนอร์งาน Rajabhat Expo 2027', 'Rajabhat Expo 2027 Banner Carousel')) ?>"
      data-interval="3500"
      tabindex="0"
    >
      <div class="hero-carousel-viewport">
        <?= render_kanok_diagonal('gold') ?>
        <?php foreach ($banners as $idx => $slide): ?>
          <?php
          $isActive = ($idx === 0);
          $alt = t($slide['altTH'], $slide['altEN']);
          $mobileSrc = $slide['mobileSrc'] ?? '';
          ?>
          <div
            class="hero-slide<?= $isActive ? ' is-active' : '' ?>"
            role="group"
            aria-roledescription="slide"
            aria-label="<?= e(t('ภาพที่ ' . ($idx + 1) . ' จาก ' . $bannerCount, 'Slide ' . ($idx + 1) . ' of ' . $bannerCount)) ?>"
            aria-hidden="<?= $isActive ? 'false' : 'true' ?>"
          >
            <?php /* phones only: blurred copy fills the screen behind the uncropped banner */ ?>
            <img src="<?= e($slide['src']) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async" class="hero-slide-back">
            <picture>
              <?php if ($mobileSrc !== ''): ?>
                <source media="(max-width: 640px)" srcset="<?= e($mobileSrc) ?>">
              <?php endif; ?>
              <img
                src="<?= e($slide['src']) ?>"
                alt="<?= e($alt) ?>"
                loading="<?= $isActive ? 'eager' : 'lazy' ?>"
                <?= $isActive ? 'fetchpriority="high"' : '' ?>
                decoding="async"
                class="hero-slide-img"
              >
            </picture>
          </div>
        <?php endforeach; ?>
      </div>

      <?php /* phones only: the banner's small print as real, readable text (27-hero-phone.css) */ ?>
      <div class="hero-info">
        <p class="hero-info-title"><?= e($heroTitle[0]) ?><?php if (isset($heroTitle[1])): ?><span><?= e($heroTitle[1]) ?></span><?php endif; ?></p>
        <p class="hero-info-date"><?= render_icon('cal', 20) ?><span><?= e(t(SITE['dateTH'], SITE['dateEN'])) ?></span></p>
        <?php if ($heroVenues !== []): ?>
          <ul class="hero-info-venues">
            <?php foreach ($heroVenues as $venue): ?>
              <li><?= render_icon('pin', 20) ?><span><strong><?= e($venue['name']) ?></strong><?php if ($venue['org'] !== ''): ?><small><?= e($venue['org']) ?></small><?php endif; ?></span></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <?php if ($bannerCount > 1): ?>
        <button
          type="button"
          class="hero-nav-btn hero-nav-prev"
          data-carousel-prev
          aria-label="<?= e(t('ภาพก่อนหน้า', 'Previous slide')) ?>"
        >
          <?= render_icon('left', 22) ?>
        </button>

        <button
          type="button"
          class="hero-nav-btn hero-nav-next"
          data-carousel-next
          aria-label="<?= e(t('ภาพถัดไป', 'Next slide')) ?>"
        >
          <?= render_icon('right', 22) ?>
        </button>

        <div class="hero-cta-overlay hero-cta-glow">
          <?= render_btn(page_url('register'), t('ลงทะเบียนเข้าร่วมงาน ฟรี!', 'Register for Free'), 'gold', '', 'lg', true) ?>
          <?= render_btn(page_url('about'), t('เกี่ยวกับงาน', 'About the Expo'), 'white', '', 'lg', true) ?>
        </div>

        <div class="hero-carousel-controls">
          <div class="hero-dots" role="tablist" aria-label="<?= e(t('เลือกภาพแบนเนอร์', 'Choose a banner slide')) ?>">
            <?php foreach ($banners as $idx => $slide): ?>
              <button
                type="button"
                role="tab"
                class="hero-dot<?= $idx === 0 ? ' is-active' : '' ?>"
                data-carousel-dot="<?= $idx ?>"
                aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"
                aria-label="<?= e(t('ไปยังภาพที่ ' . ($idx + 1), 'Go to slide ' . ($idx + 1))) ?>"
              ></button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
    <div class="accent-hairline relative z-10 h-[3px] w-full"></div>
  </div>
</section>

<section id="highlights" class="highlights-section relative overflow-hidden">
  <?= render_silk_wave_bg() ?>
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> relative z-10">
    <?= render_prajamyam_divider() ?>
    <div class="mb-8 text-center">
      <div class="kicker-gold mb-2 flex items-center justify-center gap-2.5 text-sm font-bold tracking-[.16em] uppercase">
        <span class="text-gold-champagne"><?= render_diamond(14) ?></span>
        EVENT HIGHLIGHTS
        <span class="text-gold-champagne"><?= render_diamond(14) ?></span>
      </div>
      <h2 class="text-[clamp(1.75rem,3.2vw,2.65rem)] leading-tight font-extrabold">
        <?= e(t('กิจกรรมภายในงาน', 'Event Highlights')) ?>
      </h2>
      <?= render_title_underline() ?>
    </div>
    <?= render_highlights() ?>
  </div>
</section>

<section id="news-updates" class="section-news-soft relative overflow-hidden">
  <?= render_silk_wave_bg() ?>
  <?= render_kanok_diagonal('gold') ?>
  <div class="<?= WRAP_CLASS ?> relative z-10">
    <?= render_prajamyam_divider() ?>
    <div class="news-header">
      <div>
        <div class="kicker-gold mb-1.5 flex items-center gap-2 text-sm font-bold tracking-[.14em] uppercase">
          <span class="text-gold-champagne"><?= render_diamond(14) ?></span>
          NEWS &amp; UPDATES
        </div>
        <h2 class="news-title">
          <?= e(t('ข่าวสารประชาสัมพันธ์', 'News & Updates')) ?>
        </h2>
        <p class="highlight-desc mt-2">
          <?= e(t('ติดตามข่าวสาร กิจกรรม และความเคลื่อนไหวล่าสุดของงาน Rajabhat Expo 2027', 'Follow the latest news, activities, and updates from Rajabhat Expo 2027.')) ?>
        </p>
      </div>
      <?= render_btn(page_url('news'), t('ดูข่าวทั้งหมด', 'All news'), 'outline', 'arrow', 'sm', true) ?>
    </div>
    <?php $homeNews = array_slice(expo_data()['news'] ?? [], 0, 6); ?>
    <?php if (empty($homeNews)): ?>
      <?= render_empty_state(true) ?>
    <?php endif; ?>
    <div class="news-grid">
      <?php foreach ($homeNews as $newsItem): ?>
        <?= render_news_card($newsItem) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-register-silk">
  <?= render_silk_wave_bg() ?>
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> relative z-10">
    <?= render_prajamyam_divider() ?>
    <?= render_section_head(
        t('ร่วมเป็นส่วนหนึ่งของงาน', 'Be part of the Expo'),
        'Registration',
        render_btn(page_url('register'), t('ทุกประเภทการลงทะเบียน', 'All registration types'), 'outline')
    ) ?>
    <?= render_registration_grid() ?>
  </div>
</section>

<?= render_stats_band() ?>
