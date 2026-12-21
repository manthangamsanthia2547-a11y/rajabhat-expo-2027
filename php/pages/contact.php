<?php
declare(strict_types=1);

// การรับฟอร์ม/บันทึกข้อมูลอยู่ใน lib/contact.php (เรียกจาก index.php) — ไฟล์นี้แสดงผลอย่างเดียว
$sent = query_str('sent') === '1';
$errors = $contactResult['errors'] ?? [];
$old = $contactResult['old'] ?? [];

echo render_page_start(
    'contact',
    t('ส่งคำถามหรือข้อเสนอแนะถึงทีมจัดงาน', 'Send a question or feedback to the organising team.')
);
?>
<div class="<?= PANEL_CLASS ?> border-gradient-gold service-card mx-auto max-w-xl">
  <?php if ($sent): ?>
    <div class="border-gold-soft bg-pearl text-royal-ink rounded-[16px] border p-4 text-sm font-bold" role="status">
      <?= e(t('ส่งข้อความเรียบร้อยแล้ว ขอบคุณที่ติดต่อเรา', 'Your message has been sent. Thank you for contacting us.')) ?>
    </div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="border-gold-soft bg-pearl text-royal-ink mb-4 rounded-[16px] border p-4 text-sm" role="alert">
      <ul class="list-disc pl-5">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(page_url('contact')) ?>" class="service-cert-form" novalidate>
    <?= csrf_field() ?>
    <label class="text-royal-ink grid gap-2 text-sm font-bold">
      <?= e(t('ชื่อ–นามสกุล', 'Full name')) ?>
      <input name="name" required maxlength="150" autocomplete="name" value="<?= e($old['name'] ?? '') ?>" class="<?= FIELD_CLASS ?>">
    </label>
    <label class="text-royal-ink grid gap-2 text-sm font-bold">
      <?= e(t('อีเมล', 'Email')) ?>
      <input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($old['email'] ?? '') ?>" class="<?= FIELD_CLASS ?>">
    </label>
    <label class="text-royal-ink grid gap-2 text-sm font-bold">
      <?= e(t('เบอร์โทรศัพท์ (ไม่บังคับ)', 'Phone (optional)')) ?>
      <input name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= e($old['phone'] ?? '') ?>" class="<?= FIELD_CLASS ?>">
    </label>
    <label class="text-royal-ink grid gap-2 text-sm font-bold">
      <?= e(t('หัวข้อ (ไม่บังคับ)', 'Subject (optional)')) ?>
      <input name="subject" maxlength="200" value="<?= e($old['subject'] ?? '') ?>" class="<?= FIELD_CLASS ?>">
    </label>
    <label class="text-royal-ink grid gap-2 text-sm font-bold">
      <?= e(t('ข้อความ', 'Message')) ?>
      <textarea name="message" required rows="6" maxlength="3000" class="<?= FIELD_CLASS ?>"><?= e($old['message'] ?? '') ?></textarea>
    </label>
    <!-- honeypot: ช่องกันบอท คนจริงไม่เห็นและไม่กรอก -->
    <div hidden aria-hidden="true">
      <label>Website<input name="website" tabindex="-1" autocomplete="off"></label>
    </div>
    <button type="submit" class="btn-soft btn-gold min-h-[48px] rounded-[20px] px-6 py-3 text-sm">
      <?= e(t('ส่งข้อความ', 'Send message')) ?>
    </button>
  </form>
</div>
<?php
echo render_page_end();
