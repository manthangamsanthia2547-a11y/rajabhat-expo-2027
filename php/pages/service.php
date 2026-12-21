<?php
declare(strict_types=1);

$isLogin = ($page === 'login');

echo render_page_start(
    $isLogin ? 'login' : 'certificates',
    $isLogin
        ? t('เข้าสู่ระบบสมาชิกด้วยอีเมลและเบอร์โทรศัพท์ที่ลงทะเบียนไว้', 'Sign in with the email and phone number you registered with.')
        : t('ค้นหาใบประกาศนียบัตรด้วยชื่อหรือนามสกุลบางส่วน', 'Find your certificate by entering part of your first or last name.')
);
?>
<div class="<?= PANEL_CLASS ?> border-gradient-gold service-card mx-auto max-w-xl">
  <div class="highlight-medallion service-card-medallion">
    <?= render_icon($isLogin ? 'people' : 'trophy', 24) ?>
  </div>
  <h2 class="text-royal-ink service-card-title text-xl font-bold">
    <?= e($isLogin ? t('ระบบสมาชิก', 'Member portal') : t('ค้นหาด้วยชื่อ–นามสกุล', 'Search by name')) ?>
  </h2>

  <?php if ($isLogin): ?>
    <p class="highlight-desc service-card-desc">
      <?= e(t('เพื่อความปลอดภัย โปรดกรอกอีเมลและเบอร์โทรศัพท์บนเว็บไซต์มหาวิทยาลัยเท่านั้น แล้วจัดการข้อมูลการลงทะเบียนจากบัญชีของคุณ', 'For your security, enter your email and phone number only on the university website, where you can manage your registration.')) ?>
    </p>
    <div class="service-card-actions">
      <?= render_btn(official_url('member_login.php'), t('เข้าสู่ระบบมหาวิทยาลัย', 'Open official sign-in'), 'primary', 'external') ?>
      <?= render_btn(page_url('register'), t('ยังไม่ได้ลงทะเบียน', 'Not registered yet?'), 'outline') ?>
    </div>
  <?php else: ?>
    <form action="<?= e(official_url('certificate.php')) ?>" method="get" target="_blank" class="service-cert-form">
      <label class="text-royal-ink grid gap-2 text-sm font-bold">
        <?= e(t('ชื่อ–นามสกุล', 'First or last name')) ?>
        <input name="name" required placeholder="<?= e(t('พิมพ์ชื่อหรือนามสกุล', 'Enter a first or last name')) ?>" class="<?= FIELD_CLASS ?>">
      </label>
      <button type="submit" class="btn-soft btn-gold min-h-[48px] rounded-[20px] px-6 py-3 text-sm">
        <?= render_icon('search', 18) ?>
        <?= e(t('ค้นหาบนเว็บไซต์ทางการ', 'Search on official site')) ?>
      </button>
    </form>
    <div class="border-gold-soft bg-pearl text-muted-plum service-info-note rounded-[16px] border border-dashed text-sm">
      <?= e(t('ผลการค้นหาและตัวเลือกดาวน์โหลดหรือพิมพ์ จะปรากฏในระบบใบประกาศนียบัตรของมหาวิทยาลัย', 'Search results and download or print options are provided by the university certificate system.')) ?>
    </div>
  <?php endif; ?>
</div>
<?php
echo render_page_end();
