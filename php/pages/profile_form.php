<?php
declare(strict_types=1);

/** ฟอร์มแก้ไขข้อมูลสมาชิก — include จาก pages/profile.php เมื่อเปิดด้วย edit=1 */
/** @var array<string, mixed> $profileAccount */
/** @var array<string, string> $categories */
/** @var array<string, string> $days */
$profileErrors = is_array($_SESSION['member_profile_errors'] ?? null) ? $_SESSION['member_profile_errors'] : [];
$profileOld = is_array($_SESSION['member_profile_old'] ?? null) ? $_SESSION['member_profile_old'] : [];
unset($_SESSION['member_profile_errors'], $_SESSION['member_profile_old']);
$profileValues = member_profile_form_values($profileAccount, $profileOld);
$profileIsGroup = ($profileAccount['registration_mode'] ?? '') === 'group';

$profileLabel = static fn (string $label, bool $required): string => '<span class="service-field-label">' . e($label)
    . ($required ? ' <span class="service-req">*</span>' : '') . '</span>';
$profileInput = static fn (string $name, string $label, bool $required, string $attrs): string => '<label class="service-field">'
    . $profileLabel($label, $required)
    . '<input name="' . $name . '" value="' . e($profileValues[$name]) . '" maxlength="' . MEMBER_PROFILE_FIELDS[$name][1] . '"'
    . ($required ? ' required' : '') . ' ' . $attrs . ' class="' . FIELD_CLASS . ' reg-input"></label>';
$profileSelect = static function (string $name, string $label, string $empty, array $options) use ($profileLabel, $profileValues): string {
    $html = '<label class="service-field">' . $profileLabel($label, true)
        . '<select name="' . $name . '" required class="' . FIELD_CLASS . ' reg-input"><option value="">' . e($empty) . '</option>';
    foreach ($options as $code => $text) {
        $html .= '<option value="' . e((string) $code) . '"' . ($profileValues[$name] === (string) $code ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return $html . '</select></label>';
};
?>
<section class="reg-form-card" aria-labelledby="profile-edit-heading">
  <header class="reg-form-head">
    <span class="reg-form-head-icon"><?= render_icon('user', 22) ?></span>
    <div>
      <h2 id="profile-edit-heading" class="reg-form-title"><?= e(t('แก้ไขข้อมูลของฉัน', 'Edit my details')) ?></h2>
      <p class="reg-form-sub"><?= e(t('ช่องที่มี', 'Fields marked')) ?> <span class="service-req">*</span> <?= e(t('เป็นข้อมูลที่จำเป็นต้องกรอก', 'are required')) ?></p>
    </div>
  </header>
  <form action="<?= e(page_url('profile')) ?>" method="post" class="reg-form" data-reg-validate
    data-msg-required="<?= e(t('กรุณากรอก{field}', 'Please enter {field}')) ?>"
    data-msg-select="<?= e(t('กรุณาเลือก{field}', 'Please choose {field}')) ?>"
    data-msg-phone="<?= e(t('เบอร์โทรศัพท์ไม่ถูกต้อง กรอกตัวเลข 9–12 หลัก', 'Invalid phone number — use 9–12 digits')) ?>"
    data-msg-summary="<?= e(t('กรอกข้อมูลยังไม่ครบหรือไม่ถูกต้อง {n} ช่อง กรุณาตรวจสอบช่องที่มีกรอบสีแดง', '{n} field(s) are missing or invalid — please check the fields marked in red')) ?>">
    <?php if ($profileErrors !== []): ?>
      <div class="reg-form-alert" role="alert"><strong><?= e(t('ยังไม่ได้บันทึก กรุณาตรวจสอบข้อมูล', 'Not saved. Please review your details')) ?></strong><ul class="list-disc pl-5 mt-2"><?php foreach ($profileErrors as $error): ?><li><?= e((string) $error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?= csrf_field() ?>
    <?= $profileInput('title', t('คำนำหน้า', 'Title'), true, 'type="text" autocomplete="honorific-prefix"') ?>
    <?= $profileInput('phone', t('เบอร์โทรศัพท์', 'Phone number'), true, 'type="tel" inputmode="tel" autocomplete="tel"') ?>
    <?= $profileInput('first_name_th', t('ชื่อภาษาไทย', 'Given name (Thai)'), true, 'type="text"') ?>
    <?= $profileInput('last_name_th', t('นามสกุลภาษาไทย', 'Family name (Thai)'), true, 'type="text"') ?>
    <?= $profileInput('first_name_en', t('ชื่อภาษาอังกฤษ', 'Given name (English)'), true, 'type="text"') ?>
    <?= $profileInput('last_name_en', t('นามสกุลภาษาอังกฤษ', 'Family name (English)'), true, 'type="text"') ?>
    <?= $profileSelect('participant_category', t('ประเภทผู้เข้าร่วม', 'Participant type'), t('เลือกประเภท...', 'Select a type...'), $categories) ?>
    <?= $profileSelect('day', t('วันที่เข้าร่วม', 'Attendance date'), t('เลือกวัน...', 'Select a day...'), $days) ?>
    <?= $profileInput('org', $profileIsGroup ? t('สถานศึกษา/หน่วยงาน', 'School / organization') : t('หน่วยงาน/สังกัด', 'Affiliation / organization'), $profileIsGroup, 'type="text" autocomplete="organization"') ?>
    <?= $profileInput('province', t('จังหวัด (ไม่บังคับ)', 'Province (optional)'), false, 'type="text" autocomplete="address-level1"') ?>
    <p class="reg-form-sub reg-span-2">
      <?= e(t('อีเมลและรูปแบบการลงทะเบียนแก้ไขเองไม่ได้ หากต้องการเปลี่ยน', 'Your email and registration type cannot be changed here. To change them,')) ?>
      <a href="<?= e(page_url('contact')) ?>" class="service-login-alt"><?= e(t('ติดต่อเรา', 'contact us')) ?></a>
    </p>
    <div class="reg-form-actions">
      <button type="submit" class="service-login-submit reg-submit"><span><?= e(t('บันทึก', 'Save')) ?></span><span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span></button>
      <a href="<?= e(page_url('profile')) ?>" class="reg-reset"><?= e(t('ยกเลิก', 'Cancel')) ?></a>
    </div>
  </form>
</section>
<script defer src="<?= e(asset_url('assets/js/register-form.js')) ?>"></script>
