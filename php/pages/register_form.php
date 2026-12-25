<?php
declare(strict_types=1);

$flow = registration_flow();
$cardIndex = (int) ($flow['card_index'] ?? -1);
$participantCode = (string) ($flow['participant_type'] ?? '');
$isGroup = $participantCode === 'group';
$method = (string) ($flow['method'] ?? 'create');
$participantCategories = registration_participant_categories();
$days = registration_day_options();
$registrationIdentity = is_array($_SESSION['registration_identity'] ?? null) ? $_SESSION['registration_identity'] : [];
$registrationOld = is_array($_SESSION['registration_form_old'] ?? null) ? $_SESSION['registration_form_old'] : [];
$registrationErrors = is_array($_SESSION['registration_form_errors'] ?? null) ? $_SESSION['registration_form_errors'] : [];
unset($_SESSION['registration_form_old'], $_SESSION['registration_form_errors']);
$registrationValue = static fn (string $key, string $default = ''): string => registration_form_value($key, $registrationOld, $registrationIdentity, $default);
$registrationNotice = $_SESSION['registration_notice'] ?? null;
unset($_SESSION['registration_notice']);
$registrationNoticeText = is_array($registrationNotice) && is_string($registrationNotice[1] ?? null) ? $registrationNotice[1] : '';
$policyText = registration_policy_text();

$methodName = match ($method) {
    'google' => 'Google',
    default => t('สร้างบัญชีเอง', 'Create an account'),
};
$regFormAttrs = ' data-reg-validate'
    . ' data-msg-required="' . e(t('กรุณากรอก{field}', 'Please enter {field}')) . '"'
    . ' data-msg-select="' . e(t('กรุณาเลือก{field}', 'Please choose {field}')) . '"'
    . ' data-msg-email="' . e(t('รูปแบบอีเมลไม่ถูกต้อง เช่น name@example.com', 'Invalid email, e.g. name@example.com')) . '"'
    . ' data-msg-phone="' . e(t('เบอร์โทรศัพท์ไม่ถูกต้อง กรอกตัวเลข 9–12 หลัก', 'Invalid phone number — use 9–12 digits')) . '"'
    . ' data-msg-password="' . e(t('รหัสผ่านต้องมีอย่างน้อย 12 ตัวอักษร', 'Password must contain at least 12 characters')) . '"'
    . ' data-msg-password-match="' . e(t('รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน', 'Passwords do not match')) . '"'
    . ' data-msg-members="' . e(t('กรุณาเพิ่มรายชื่อสมาชิกอย่างน้อย 1 คน', 'Please add at least one member')) . '"'
    . ' data-msg-ack="' . e(t('กรุณาทำเครื่องหมายรับทราบประกาศความเป็นส่วนตัว', 'Please acknowledge the privacy notice')) . '"'
    . ' data-msg-summary="' . e(t('กรอกข้อมูลยังไม่ครบหรือไม่ถูกต้อง {n} ช่อง กรุณาตรวจสอบช่องที่มีกรอบสีแดง', '{n} field(s) are missing or invalid — please check the fields marked in red')) . '"'
    . ' data-confirm-title="' . e(t('ตรวจสอบข้อมูลก่อนยืนยัน', 'Check your details')) . '"'
    . ' data-confirm-desc="' . e(t('ข้อมูลที่กรอกครบถ้วนและถูกต้องหรือไม่?', 'Are all of these details complete and correct?')) . '"'
    . ' data-confirm-edit="' . e(t('แก้ไขข้อมูล', 'Edit')) . '"'
    . ' data-confirm-ok="' . e(t('ถูกต้อง ยืนยันการลงทะเบียน', 'Yes, confirm registration')) . '"'
    . ' data-members-label="' . e(t('รายชื่อสมาชิก', 'Members')) . '"';

$registrationPolicyFields = static function () use ($flow, $policyText): string {
    $notice = static fn (string $class): string => '<div class="' . $class . '" tabindex="0">' . e($policyText) . '</div>';
    if (registration_flow_acknowledged($flow ?? [])) {
        return '<details class="reg-span-2 mt-2"><summary class="reg-form-sub cursor-pointer">'
            . e(t('แสดงประกาศความเป็นส่วนตัวฉบับที่รับทราบ', 'Show the acknowledged privacy notice')) . '</summary>'
            . $notice('reg-start-policy-copy mt-3') . '</details>';
    }
    return '<div class="service-field reg-span-2 mt-2"><h3 class="reg-form-section">'
        . e(t('ประกาศความเป็นส่วนตัว', 'Privacy notice')) . '</h3>'
        . $notice('reg-start-policy-copy')
        . '<label class="reg-policy-ack mt-3"><input type="checkbox" name="ack_privacy" value="1" required><span>'
        . e(t('ข้าพเจ้าได้อ่านและรับทราบประกาศความเป็นส่วนตัวสำหรับการลงทะเบียนแล้ว', 'I have read and acknowledge the registration privacy notice.'))
        . ' <b class="service-req">*</b></span></label></div>';
};

$registrationAccountFields = static function () use ($method): string {
    if ($method !== 'create') {
        return '<div class="reg-form-sub reg-span-2" role="note">'
            . e(t('ยืนยันตัวตนผ่าน Google', 'Authenticated with Google'))
            . ' · ' . e(t('ข้อมูลจากผู้ให้บริการเป็นเพียงข้อมูลช่วยกรอก กรุณาตรวจสอบทุกช่อง', 'Provider details are suggestions; please review every field.'))
            . '</div>';
    }
    return '<h3 class="reg-form-section reg-span-2">' . render_icon('lock', 18) . ' ' . e(t('ตั้งค่าบัญชี', 'Set up your account')) . '</h3>'
        . '<label class="service-field"><span class="service-field-label">' . e(t('รหัสผ่าน', 'Password')) . ' <span class="service-req">*</span></span>'
        . '<input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password" class="' . FIELD_CLASS . ' reg-input"></label>'
        . '<label class="service-field"><span class="service-field-label">' . e(t('ยืนยันรหัสผ่าน', 'Confirm password')) . ' <span class="service-req">*</span></span>'
        . '<input type="password" name="password_confirm" required minlength="12" maxlength="72" autocomplete="new-password" class="' . FIELD_CLASS . ' reg-input"></label>'
        . '<p class="reg-form-sub reg-span-2">' . e(t('ตั้งรหัสผ่านอย่างน้อย 12 ตัวอักษร ระบบจัดเก็บเฉพาะค่าแฮชของรหัสผ่าน', 'Use at least 12 characters. Only a password hash is stored.')) . '</p>';
};
?>
<section class="page-header-banner page-header-register bg-royal-band thai-lattice-royal relative overflow-hidden text-white">
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> page-header-content pt-8 pb-10 sm:pt-10 sm:pb-12">
    <nav aria-label="<?= e(t('เส้นทางหน้า', 'Breadcrumb')) ?>" class="flex flex-wrap items-center gap-2 text-sm">
      <a href="<?= e(page_url('')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('หน้าแรก', 'Home')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <a href="<?= e(page_url('register')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('ลงทะเบียน', 'Register')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <a href="<?= e(page_url('register-start', ['type' => (string) $cardIndex])) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('เลือกวิธี', 'Method')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <span class="font-medium text-white"><?= e(t('แบบฟอร์มลงทะเบียน', 'Registration form')) ?></span>
    </nav>
    <p class="text-gold-soft mb-2 flex items-center gap-2 text-sm font-bold tracking-widest uppercase"><?= render_diamond(15) ?>REGISTRATION</p>
    <h1 class="leading-tight font-extrabold text-white"><?= e($isGroup ? t('ลงทะเบียนแบบกลุ่ม', 'Group registration') : t('ลงทะเบียนผู้เข้าร่วม', 'Participant registration')) ?></h1>
    <p class="text-pearl-soft mt-3 max-w-2xl text-base leading-relaxed"><?= e(t('ประเภท:', 'Type:')) ?> <?= e(registration_type_label($participantCode)) ?> · <?= e(t('วิธี:', 'Method:')) ?> <?= e($methodName) ?></p>
  </div>
</section>
<div class="inner-page-surface">
  <?= render_silk_wave_bg() ?>
  <?= render_kanok_diagonal('gold') ?>
  <div class="<?= WRAP_CLASS ?> relative z-10 py-10 lg:py-13">
    <?php if ($registrationNoticeText !== ''): ?><div class="reg-form-alert" role="alert"><?= e($registrationNoticeText) ?></div><?php endif; ?>
    <?php if ($registrationErrors !== []): ?>
      <div class="reg-form-alert" role="alert"><strong><?= e(t('กรุณาตรวจสอบข้อมูล', 'Please review your details')) ?></strong><ul class="list-disc pl-5 mt-2"><?php foreach ($registrationErrors as $error): ?><li><?= e((string) $error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if ($isGroup): ?>
      <?php require __DIR__ . '/register_group_form.php'; ?>
    <?php else: ?>
      <section id="register-form" class="reg-form-card">
        <header class="reg-form-head">
          <span class="reg-form-head-icon"><?= render_icon('file', 22) ?></span>
          <div>
            <h2 class="reg-form-title"><?= e(t('ข้อมูลผู้เข้าร่วมงาน', 'Participant details')) ?></h2>
            <p class="reg-form-sub"><?= e(t('ช่องที่มี', 'Fields marked')) ?> <span class="service-req">*</span> <?= e(t('เป็นข้อมูลที่จำเป็นต้องกรอก', 'are required')) ?></p>
          </div>
        </header>
        <form action="<?= e(page_url('register-success')) ?>" method="post" class="reg-form"<?= $regFormAttrs ?>>
          <?= csrf_field() ?>
          <input type="hidden" name="mode" value="individual">
          <input type="hidden" name="policy_hash" value="<?= e((string) ($flow['policy_hash'] ?? '')) ?>">

          <label class="service-field">
            <span class="service-field-label"><?= e(t('คำนำหน้า', 'Title')) ?> <span class="service-req">*</span></span>
            <input type="text" name="title" required maxlength="30" value="<?= e($registrationValue('title')) ?>" placeholder="<?= e(t('เช่น นาย, นาง, ดร., ผศ.', 'e.g. Mr., Ms., Dr., Prof.')) ?>" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('ชื่อภาษาไทย', 'Given name (Thai)')) ?> <span class="service-req">*</span></span>
            <input type="text" name="first_name_th" required maxlength="100" autocomplete="given-name" value="<?= e($registrationValue('first_name_th')) ?>" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('นามสกุลภาษาไทย', 'Family name (Thai)')) ?> <span class="service-req">*</span></span>
            <input type="text" name="last_name_th" required maxlength="100" autocomplete="family-name" value="<?= e($registrationValue('last_name_th')) ?>" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('ชื่อภาษาอังกฤษ', 'Given name (English)')) ?> <span class="service-req">*</span></span>
            <input type="text" name="first_name_en" required maxlength="100" autocomplete="given-name" value="<?= e($registrationValue('first_name_en')) ?>" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('นามสกุลภาษาอังกฤษ', 'Family name (English)')) ?> <span class="service-req">*</span></span>
            <input type="text" name="last_name_en" required maxlength="100" autocomplete="family-name" value="<?= e($registrationValue('last_name_en')) ?>" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('อีเมล', 'Email')) ?> <span class="service-req">*</span></span>
            <input type="email" name="email" required maxlength="190" autocomplete="email" value="<?= e($registrationValue('email')) ?>" placeholder="name@example.com" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('เบอร์โทรศัพท์', 'Phone number')) ?> <span class="service-req">*</span></span>
            <input type="tel" name="phone" required maxlength="30" autocomplete="tel" inputmode="tel" pattern="[0-9+() .-]{8,30}" value="<?= e($registrationValue('phone')) ?>" placeholder="08x-xxx-xxxx" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('ประเภทผู้เข้าร่วม', 'Participant type')) ?> <span class="service-req">*</span></span>
            <select name="participant_category" required class="<?= FIELD_CLASS ?> reg-input">
              <option value=""><?= e(t('เลือกประเภท...', 'Select a type...')) ?></option>
              <?php foreach ($participantCategories as $code => $label): ?><option value="<?= e($code) ?>"<?= $registrationValue('participant_category') === $code ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('วันที่เข้าร่วม', 'Attendance date')) ?> <span class="service-req">*</span></span>
            <select name="day" required class="<?= FIELD_CLASS ?> reg-input">
              <option value=""><?= e(t('เลือกวัน...', 'Select a day...')) ?></option>
              <?php foreach ($days as $code => $label): ?><option value="<?= e($code) ?>"<?= $registrationValue('day') === $code ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('หน่วยงาน/สังกัด', 'Affiliation / organization')) ?></span>
            <input type="text" name="org" maxlength="255" autocomplete="organization" value="<?= e($registrationValue('org')) ?>" placeholder="<?= e(t('เช่น มหาวิทยาลัยราชภัฏนครราชสีมา', 'e.g. Nakhon Ratchasima Rajabhat University')) ?>" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <label class="service-field">
            <span class="service-field-label"><?= e(t('จังหวัด (ไม่บังคับ)', 'Province (optional)')) ?></span>
            <input type="text" name="province" maxlength="100" autocomplete="address-level1" value="<?= e($registrationValue('province')) ?>" placeholder="<?= e(t('เช่น นครราชสีมา', 'e.g. Nakhon Ratchasima')) ?>" class="<?= FIELD_CLASS ?> reg-input">
          </label>
          <?= $registrationAccountFields() ?>
          <?= $registrationPolicyFields() ?>
          <div class="reg-form-actions">
            <button type="submit" class="service-login-submit reg-submit"><span><?= e(t('ยืนยันการลงทะเบียน', 'Confirm registration')) ?></span><span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span></button>
            <button type="reset" class="reg-reset"><?= e(t('ล้างข้อมูล', 'Clear')) ?></button>
          </div>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>
<script defer src="<?= e(asset_url('assets/js/register-form.js')) ?>"></script>
