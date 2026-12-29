<?php
declare(strict_types=1);

// การรับฟอร์ม/บันทึกข้อมูลอยู่ใน lib/contact.php (เรียกจาก index.php) — ไฟล์นี้แสดงผลอย่างเดียว
$sent = query_str('sent') === '1';
$errors = $contactResult['errors'] ?? [];
$old = $contactResult['old'] ?? [];
$venues = event_info()['venues'] ?? [];
$siteVenues = site_venues();
$contact = site_contact();

echo render_page_start(
    'contact',
    pt('contact_desc')
);
?>
<div class="contact-layout">
  <aside class="contact-info" aria-label="<?= e(t('ข้อมูลการจัดงาน', 'Event information')) ?>">
    <p class="kicker-gold contact-kicker"><?= e(t('ข้อมูลการจัดงาน', 'Event information')) ?></p>
    <h2 class="contact-info-title">Rajabhat Expo 2027</h2>

    <div class="contact-info-item">
      <span class="contact-info-icon"><?= render_icon('cal', 20) ?></span>
      <div>
        <p class="contact-info-label"><?= e(t('วันจัดงาน', 'Dates')) ?></p>
        <p class="contact-info-value"><?= e(t(SITE['dateTH'], SITE['dateEN'])) ?></p>
      </div>
    </div>
    <?php if ($siteVenues !== []): ?>
      <?php foreach ($siteVenues as $idx => $sv): ?>
        <div class="contact-info-item">
          <span class="contact-info-icon"><?= render_icon('pin', 20) ?></span>
          <div>
            <?php if ($idx === 0): ?>
              <p class="contact-info-label"><?= e(count($siteVenues) > 1 ? t('สถานที่จัดงาน', 'Venues') : t('สถานที่หลัก', 'Main venue')) ?></p>
            <?php endif; ?>
            <p class="contact-info-value"><?= e($sv['name']) ?></p>
            <?php if ($sv['org'] !== ''): ?><p class="contact-info-sub"><?= e($sv['org']) ?></p><?php endif; ?>
            <?php if ($sv['address'] !== ''): ?><p class="contact-info-sub"><?= e($sv['address']) ?></p><?php endif; ?>
            <?php if ($sv['map_url'] !== ''): ?>
              <p class="contact-info-sub"><a class="footer-link" href="<?= e($sv['map_url']) ?>" target="_blank" rel="noopener"><?= e(t('เปิดแผนที่ Google Maps', 'Open in Google Maps')) ?></a></p>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="contact-info-item">
        <span class="contact-info-icon"><?= render_icon('pin', 20) ?></span>
        <div>
          <p class="contact-info-label"><?= e(t('สถานที่หลัก', 'Main venue')) ?></p>
          <p class="contact-info-value"><?= e($contact['venue_name']) ?></p>
          <p class="contact-info-sub"><?= e($contact['venue_org']) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <?= render_contact_lines($contact, 'contact-lines') ?>
    <?php if ($venues): ?>
      <div class="contact-venues">
        <p class="contact-info-label"><?= e(t('เวลาเปิดแต่ละพื้นที่', 'Opening hours by venue')) ?></p>
        <ul>
          <?php foreach ($venues as $v): ?>
            <li>
              <span class="contact-venue-no"><?= e((string) ($v['no'] ?? '')) ?></span>
              <span class="contact-venue-name"><?= e(tr($v['name'] ?? ['', ''])) ?></span>
              <span class="contact-venue-hours"><?= e(tr($v['hours'] ?? ['', ''])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="contact-links">
      <a href="<?= e(page_url('schedule')) ?>"><?= render_icon('cal', 16) ?><?= e(t('กำหนดการ', 'Schedule')) ?></a>
      <a href="<?= e(page_url('register')) ?>"><?= render_icon('people', 16) ?><?= e(t('ลงทะเบียน', 'Register')) ?></a>
      <a href="<?= e(page_url('about')) ?>"><?= render_icon('star', 16) ?><?= e(t('เกี่ยวกับงาน', 'About')) ?></a>
    </div>
  </aside>

  <section class="<?= PANEL_CLASS ?> contact-form-card" aria-labelledby="contact-form-title">
    <header class="contact-form-head">
      <span class="highlight-medallion highlight-medallion-sm"><?= render_icon('mic', 20) ?></span>
      <div>
        <h2 id="contact-form-title" class="contact-form-title"><?= e(pt('contact_form_title')) ?></h2>
        <p class="contact-form-sub"><?= e(t('ช่องที่มี', 'Fields marked')) ?> <span class="service-req">*</span> <?= e(t('จำเป็นต้องกรอก', 'are required')) ?></p>
      </div>
    </header>

    <form method="post" action="<?= e(page_url('contact')) ?>" class="contact-form" novalidate data-contact-form>
      <?= csrf_field() ?>
      <label class="service-field">
        <span class="service-field-label"><?= e(t('ชื่อ–นามสกุล', 'Full name')) ?> <span class="service-req">*</span></span>
        <input name="name" required maxlength="150" autocomplete="name" value="<?= e($old['name'] ?? '') ?>" placeholder="<?= e(t('เช่น สมชาย ใจดี', 'e.g. Somchai Jaidee')) ?>" class="<?= FIELD_CLASS ?>">
      </label>
      <label class="service-field">
        <span class="service-field-label"><?= e(t('อีเมล', 'Email')) ?> <span class="service-req">*</span></span>
        <input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($old['email'] ?? '') ?>" placeholder="name@example.com" class="<?= FIELD_CLASS ?>">
      </label>
      <label class="service-field">
        <span class="service-field-label"><?= e(t('เบอร์โทรศัพท์', 'Phone')) ?> <span class="contact-optional"><?= e(t('(ไม่บังคับ)', '(optional)')) ?></span></span>
        <input name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= e($old['phone'] ?? '') ?>" placeholder="08x-xxx-xxxx" class="<?= FIELD_CLASS ?>">
      </label>
      <label class="service-field">
        <span class="service-field-label"><?= e(t('หัวข้อ', 'Subject')) ?> <span class="contact-optional"><?= e(t('(ไม่บังคับ)', '(optional)')) ?></span></span>
        <input name="subject" maxlength="200" value="<?= e($old['subject'] ?? '') ?>" placeholder="<?= e(t('เช่น สอบถามการลงทะเบียน', 'e.g. Registration question')) ?>" class="<?= FIELD_CLASS ?>">
      </label>
      <label class="service-field contact-span-2">
        <span class="service-field-label"><?= e(t('ข้อความ', 'Message')) ?> <span class="service-req">*</span></span>
        <textarea name="message" required rows="6" maxlength="3000" placeholder="<?= e(t('พิมพ์คำถามหรือข้อเสนอแนะของคุณ', 'Type your question or feedback')) ?>" class="<?= FIELD_CLASS ?> contact-textarea"><?= e($old['message'] ?? '') ?></textarea>
      </label>
      <!-- honeypot: ช่องกันบอท คนจริงไม่เห็นและไม่กรอก -->
      <div hidden aria-hidden="true">
        <label>Website<input name="website" tabindex="-1" autocomplete="off"></label>
      </div>
      <div class="contact-span-2" data-contact-result aria-live="polite">
      <?php if ($sent): ?>
        <div class="contact-alert is-success" role="status">
          <span class="contact-alert-icon" aria-hidden="true">✓</span>
          <div>
            <p class="contact-alert-title"><?= e(pt('contact_sent_title')) ?></p>
            <p class="contact-alert-desc"><?= e(pt('contact_sent')) ?></p>
          </div>
        </div>
      <?php endif; ?>
  
      <?php if ($errors): ?>
        <div class="contact-alert is-error" role="alert">
          <span class="contact-alert-icon" aria-hidden="true">!</span>
          <div>
            <p class="contact-alert-title"><?= e(t('ส่งข้อความไม่สำเร็จ', 'Message not sent')) ?></p>
            <ul class="contact-alert-list">
              <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?>
      </div>
      <div class="contact-actions contact-span-2">
        <button type="submit" class="service-login-submit contact-submit">
          <span><?= e(t('ส่งข้อความ', 'Send message')) ?></span>
          <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
        </button>
      </div>
    </form>
  </section>
</div>
<script defer src="<?= e(asset_url('assets/js/contact-form.js')) ?>"></script>
<?php
echo render_page_end();
