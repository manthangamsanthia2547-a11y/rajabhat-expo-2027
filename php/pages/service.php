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
<?php
$steps = $isLogin
    ? [
        ["people", t("ลงทะเบียนเข้าร่วมงาน", "Register for the event"), t("สมัครผ่านหน้าลงทะเบียน เลือกประเภทที่ต้องการเข้าร่วม", "Sign up on the registration page and choose your participation type.")],
        ["search", t("เข้าสู่ระบบ", "Sign in"), t("ใช้อีเมลและเบอร์โทรศัพท์ที่กรอกไว้ตอนลงทะเบียน", "Use the email and phone number you registered with.")],
        ["file", t("จัดการข้อมูลของคุณ", "Manage your details"), t("ตรวจสอบสถานะ แก้ไขข้อมูล และติดตามกิจกรรมที่ลงทะเบียนไว้", "Check your status, update details and follow your registered sessions.")],
      ]
    : [
        ["search", t("พิมพ์ชื่อหรือนามสกุล", "Type a first or last name"), t("ใช้ชื่อตามที่ลงทะเบียนไว้ พิมพ์เพียงบางส่วนก็ค้นหาได้", "Use the name you registered with; part of it is enough.")],
        ["external", t("ค้นหาบนเว็บไซต์ทางการ", "Search on the official site"), t("ระบบจะเปิดหน้าผลการค้นหาของมหาวิทยาลัยในแท็บใหม่", "Results open on the university website in a new tab.")],
        ["down", t("ดาวน์โหลดหรือพิมพ์", "Download or print"), t("เลือกใบประกาศนียบัตรของคุณ แล้วดาวน์โหลดหรือสั่งพิมพ์ได้ทันที", "Pick your certificate, then download or print it.")],
      ];
?>
<div class="service-layout">
<div class="<?= PANEL_CLASS ?> border-gradient-gold service-card">
  <div class="highlight-medallion service-card-medallion">
    <?= render_icon($isLogin ? 'people' : 'trophy', 24) ?>
  </div>
  <h2 class="text-royal-ink service-card-title text-xl font-bold">
    <?= e($isLogin ? t('ระบบสมาชิก', 'Member portal') : t('ค้นหาด้วยชื่อ–นามสกุล', 'Search by name')) ?>
  </h2>

  <?php if ($isLogin): ?>
    <p class="highlight-desc service-card-desc">
      <?= e(t('ใช้อีเมลและเบอร์โทรศัพท์ที่ใช้ตอนลงทะเบียน', 'Use the email and phone number you registered with.')) ?>
    </p>
    <form action="<?= e(page_url('register')) ?>" method="post" class="service-login-form">
      <label class="service-field">
        <span class="service-field-label"><?= e(t('อีเมล (ชื่อผู้ใช้)', 'Email (username)')) ?> <span class="service-req">*</span></span>
        <input type="email" name="email" required autocomplete="email" placeholder="<?= e(t('อีเมลที่ใช้ลงทะเบียน', 'Registered email')) ?>" class="<?= FIELD_CLASS ?>">
      </label>
      <label class="service-field">
        <span class="service-field-label"><?= e(t('เบอร์โทรศัพท์ (รหัสผ่าน)', 'Phone number (password)')) ?> <span class="service-req">*</span></span>
        <input type="password" name="phone" required inputmode="tel" autocomplete="current-password" placeholder="<?= e(t('เบอร์โทรศัพท์ที่ใช้ลงทะเบียน', 'Registered phone number')) ?>" class="<?= FIELD_CLASS ?>">
      </label>
      <div class="service-card-actions">
        <button type="submit" class="service-login-submit">
          <span><?= e(t('เข้าสู่ระบบ', 'Sign in')) ?></span>
          <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
        </button>
        <p class="service-login-alt-row">
          <?= e(t('ยังไม่มีบัญชี?', "Don't have an account?")) ?>
          <a href="<?= e(page_url('register')) ?>" class="service-login-alt"><?= e(t('ลงทะเบียนที่นี่', 'Register here')) ?></a>
        </p>
      </div>
    </form>
    <div class="border-gold-soft bg-pearl text-muted-plum service-info-note rounded-[16px] border border-dashed text-sm">
      <?= e(t('ใช้อีเมลและเบอร์โทรศัพท์เดียวกับที่กรอกตอนลงทะเบียน', 'Use the same email and phone number you entered when registering.')) ?>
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
<aside class="service-aside">
  <p class="kicker-gold service-aside-kicker"><?= e(t("ขั้นตอนการใช้งาน", "How it works")) ?></p>
  <h2 class="service-aside-title"><?= e($isLogin ? t("เข้าใช้งานระบบสมาชิกใน 3 ขั้นตอน", "Member access in 3 steps") : t("รับใบประกาศนียบัตรใน 3 ขั้นตอน", "Get your certificate in 3 steps")) ?></h2>
  <ol class="service-steps">
    <?php foreach ($steps as $i => [$icon, $title, $desc]): ?>
      <li class="service-step">
        <span class="service-step-num"><?= $i + 1 ?></span>
        <div>
          <p class="service-step-title"><?= render_icon($icon, 16) ?> <?= e($title) ?></p>
          <p class="service-step-desc"><?= e($desc) ?></p>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
  <div class="service-aside-help">
    <?= render_icon("star", 18) ?>
    <p><?= e($isLogin ? t("หากจำอีเมลหรือเบอร์โทรศัพท์ที่ใช้ลงทะเบียนไม่ได้ โปรดติดต่อฝ่ายลงทะเบียนของงานเพื่อตรวจสอบข้อมูล", "Can't remember the email or phone you registered with? Contact the registration desk.") : t("หากค้นหาไม่พบ ลองพิมพ์เฉพาะชื่อหรือเฉพาะนามสกุล หรือติดต่อฝ่ายลงทะเบียนของงาน", "If nothing is found, try only the first or last name, or contact the registration desk.")) ?></p>
  </div>
</aside>
</div>
<?php
echo render_page_end();
