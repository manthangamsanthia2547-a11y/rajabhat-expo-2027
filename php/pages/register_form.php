<?php
declare(strict_types=1);

// Registration form page (opened from the registration type cards).

$titles = [
    t('นาย', 'Mr.'), t('นาง', 'Mrs.'), t('นางสาว', 'Ms.'), t('ดร.', 'Dr.'),
    t('ผศ.', 'Asst. Prof.'), t('รศ.', 'Assoc. Prof.'), t('ศ.', 'Prof.'), t('อื่น ๆ', 'Other'),
];
$types = [
    t('ผู้เข้าร่วม (รายบุคคล)', 'Participant (individual)'),
    t('ผู้เข้าร่วม (แบบกลุ่ม)', 'Participant (group)'),
    t('ผู้นำเสนอผลงาน / ผู้ประกวด', 'Presenter / competitor'),
    t('ผู้จัดบูธ / นิทรรศการ', 'Booth / exhibitor'),
];
// card index (การประกวด, รายบุคคล, แบบกลุ่ม, ผู้จัดบูธ) -> option in $types
$cardToType = [0 => 2, 1 => 0, 2 => 1, 3 => 3];
$cardIndex = query_int('type', -1);
$preType = $types[$cardToType[$cardIndex] ?? -1] ?? '';
$isGroup = ($cardIndex === 2); // ผู้เข้าร่วม (แบบกลุ่ม)

$days = [
    t('13 กุมภาพันธ์ 2570', '13 February 2027'),
    t('14 กุมภาพันธ์ 2570', '14 February 2027'),
    t('15 กุมภาพันธ์ 2570', '15 February 2027'),
    t('16 กุมภาพันธ์ 2570', '16 February 2027'),
    t('ตลอดทั้ง 4 วัน', 'All 4 days'),
];

// messages for assets/js/register-form.js (validation + confirm dialog)
$regFormAttrs = ' data-reg-validate'
    . ' data-msg-required="' . e(t('กรุณากรอก{field}', 'Please enter {field}')) . '"'
    . ' data-msg-select="' . e(t('กรุณาเลือก{field}', 'Please choose {field}')) . '"'
    . ' data-msg-email="' . e(t('รูปแบบอีเมลไม่ถูกต้อง เช่น name@example.com', 'Invalid email, e.g. name@example.com')) . '"'
    . ' data-msg-phone="' . e(t('เบอร์โทรศัพท์ไม่ถูกต้อง กรอกตัวเลข 9–10 หลัก', 'Invalid phone number — use 9–10 digits')) . '"'
    . ' data-msg-members="' . e(t('กรุณาเพิ่มรายชื่อสมาชิกอย่างน้อย 1 คน', 'Please add at least one member')) . '"'
    . ' data-msg-summary="' . e(t('กรอกข้อมูลยังไม่ครบหรือไม่ถูกต้อง {n} ช่อง กรุณาตรวจสอบช่องที่มีกรอบสีแดง', '{n} field(s) are missing or invalid — please check the fields marked in red')) . '"'
    . ' data-confirm-title="' . e(t('ตรวจสอบข้อมูลก่อนยืนยัน', 'Check your details')) . '"'
    . ' data-confirm-desc="' . e(t('ข้อมูลที่กรอกครบถ้วนและถูกต้องหรือไม่?', 'Are all of these details complete and correct?')) . '"'
    . ' data-confirm-edit="' . e(t('แก้ไขข้อมูล', 'Edit')) . '"'
    . ' data-confirm-ok="' . e(t('ถูกต้อง ยืนยันการลงทะเบียน', 'Yes, confirm registration')) . '"'
    . ' data-members-label="' . e(t('รายชื่อสมาชิก', 'Members')) . '"';
?>
<section class="page-header-banner page-header-register bg-royal-band thai-lattice-royal relative overflow-hidden text-white">
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> page-header-content pt-8 pb-10 sm:pt-10 sm:pb-12">
    <nav aria-label="<?= e(t('เส้นทางหน้า', 'Breadcrumb')) ?>" class="flex flex-wrap items-center gap-2 text-sm">
      <a href="<?= e(page_url('')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('หน้าแรก', 'Home')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <a href="<?= e(page_url('register')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('ลงทะเบียน', 'Register')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <span class="font-medium text-white"><?= e(t('แบบฟอร์มลงทะเบียน', 'Registration form')) ?></span>
    </nav>
    <p class="text-gold-soft mb-2 flex items-center gap-2 text-sm font-bold tracking-widest uppercase"><?= render_diamond(15) ?>REGISTRATION</p>
    <h1 class="leading-tight font-extrabold text-white"><?= e($isGroup ? t('ลงทะเบียนแบบกลุ่ม', 'Group registration') : t('ลงทะเบียนเป็นผู้เข้าร่วม', 'Register as a participant')) ?></h1>
    <p class="text-pearl-soft mt-3 max-w-xl text-base leading-relaxed"><?= e($isGroup ? t('กรอกข้อมูลผู้ดูแลกลุ่ม แล้วเพิ่มรายชื่อสมาชิกที่จะเข้าร่วมงาน', 'Enter the group leader details, then add each member.') : t('กรอกข้อมูลเพื่อเข้าร่วมงาน Rajabhat Expo 2027', 'Fill in your details to join Rajabhat Expo 2027.')) ?></p>
  </div>
</section>
<div class="inner-page-surface">
  <?= render_silk_wave_bg() ?>
  <?= render_kanok_diagonal('gold') ?>
  <div class="<?= WRAP_CLASS ?> relative z-10 py-10 lg:py-13">
<?php if ($isGroup): ?>
<?php require __DIR__ . '/register_group_form.php'; ?>
<?php else: ?>
<section id="register-form" class="reg-form-card">
  <header class="reg-form-head">
    <span class="reg-form-head-icon"><?= render_icon('file', 22) ?></span>
    <div>
      <h2 class="reg-form-title"><?= e(t('แบบฟอร์มผู้เข้าร่วมงาน', 'Participant registration form')) ?></h2>
      <p class="reg-form-sub"><?= e(t('ช่องที่มี', 'Fields marked')) ?> <span class="service-req">*</span> <?= e(t('เป็นข้อมูลที่จำเป็นต้องกรอก', 'are required')) ?></p>
    </div>
  </header>

  <form action="<?= e(page_url('register-success')) ?>" method="post" class="reg-form"<?= $regFormAttrs ?>>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('คำนำหน้า', 'Title')) ?></span>
      <select name="title" class="<?= FIELD_CLASS ?> reg-input">
        <option value=""><?= e(t('เลือก...', 'Select...')) ?></option>
        <?php foreach ($titles as $o): ?><option><?= e($o) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('ชื่อ–นามสกุล', 'Full name')) ?> <span class="service-req">*</span></span>
      <input type="text" name="fullname" required autocomplete="name" placeholder="<?= e(t('เช่น สมชาย ใจดี', 'e.g. Somchai Jaidee')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('อีเมล', 'Email')) ?> <span class="service-req">*</span></span>
      <input type="email" name="email" required autocomplete="email" placeholder="name@example.com" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('เบอร์โทรศัพท์', 'Phone number')) ?> <span class="service-req">*</span></span>
      <input type="tel" name="phone" required autocomplete="tel" inputmode="tel" pattern="[0-9\- ]{9,15}" placeholder="08x-xxx-xxxx" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('ประเภทผู้เข้าร่วม', 'Participant type')) ?> <span class="service-req">*</span></span>
      <select name="type" required class="<?= FIELD_CLASS ?> reg-input">
        <option value=""><?= e(t('เลือกประเภท...', 'Select a type...')) ?></option>
        <?php foreach ($types as $o): ?><option<?= $o === $preType ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('วันที่เข้าร่วม', 'Attendance date')) ?> <span class="service-req">*</span></span>
      <select name="day" required class="<?= FIELD_CLASS ?> reg-input">
        <option value=""><?= e(t('เลือกวัน...', 'Select a day...')) ?></option>
        <?php foreach ($days as $o): ?><option><?= e($o) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('หน่วยงาน/สังกัด', 'Organisation')) ?></span>
      <input type="text" name="org" autocomplete="organization" placeholder="<?= e(t('เช่น มหาวิทยาลัยราชภัฏนครราชสีมา', 'e.g. Nakhon Ratchasima Rajabhat University')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('จังหวัด', 'Province')) ?></span>
      <input type="text" name="province" autocomplete="address-level1" placeholder="<?= e(t('เช่น นครราชสีมา', 'e.g. Nakhon Ratchasima')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>

    <div class="reg-form-actions">
      <button type="submit" class="service-login-submit reg-submit">
        <span><?= e(t('ยืนยันการลงทะเบียน', 'Confirm registration')) ?></span>
        <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
      </button>
      <button type="reset" class="reg-reset"><?= e(t('ล้างข้อมูล', 'Clear')) ?></button>
      <p class="reg-form-alt"><?= e(t('ลงทะเบียนไว้แล้ว?', 'Already registered?')) ?> <a href="<?= e(page_url('login')) ?>" class="service-login-alt"><?= e(t('เข้าสู่ระบบ', 'Sign in')) ?></a></p>
    </div>
  </form>
</section>
<?php endif; ?>

  </div>
</div>
<script defer src="<?= e(asset_url('assets/js/register-form.js')) ?>"></script>
