<?php
declare(strict_types=1);

/** @var array<string, mixed> $profileAccount ถูกยืนยันตัวตนใน index.php ก่อน include หน้านี้ */
$profileEditing = query_str('edit') === '1';
$profileMessage = is_string($_SESSION['member_auth_message'] ?? null)
    ? $_SESSION['member_auth_message']
    : '';
unset($_SESSION['member_auth_message'], $_SESSION['member_auth_email']);

$fullNameTh = trim(implode(' ', array_filter([
    registration_title_label((string) ($profileAccount['title_code'] ?? '')),
    (string) ($profileAccount['first_name_th'] ?? ''),
    (string) ($profileAccount['last_name_th'] ?? ''),
], static fn (string $part): bool => trim($part) !== '')));
$fullNameEn = trim((string) ($profileAccount['first_name_en'] ?? '') . ' ' . (string) ($profileAccount['last_name_en'] ?? ''));
$categories = registration_participant_categories();
$days = registration_day_options();
$providerLabel = match ((string) ($profileAccount['auth_provider'] ?? '')) {
    'google' => 'Google',
    'microsoft' => 'Microsoft',
    default => t('บัญชีที่สร้างเอง', 'Self-created account'),
};
$profileFields = [
    [t('ชื่อ–นามสกุล (ภาษาไทย)', 'Full name (Thai)'), $fullNameTh],
    [t('ชื่อ–นามสกุล (ภาษาอังกฤษ)', 'Full name (English)'), $fullNameEn],
    [t('อีเมล', 'Email'), (string) ($profileAccount['email'] ?? '')],
    [t('เบอร์โทรศัพท์', 'Phone'), (string) ($profileAccount['phone'] ?? '')],
    [t('สังกัด/หน่วยงาน', 'Organization'), (string) ($profileAccount['organization'] ?? '')],
    [t('จังหวัด', 'Province'), (string) ($profileAccount['province'] ?? '')],
    [t('รูปแบบการลงทะเบียน', 'Registration type'), registration_type_label((string) ($profileAccount['participant_type'] ?? ''))],
    [t('ประเภทผู้เข้าร่วม', 'Participant type'), $categories[(string) ($profileAccount['participant_category'] ?? '')] ?? ''],
    [t('วันที่เข้าร่วม', 'Attendance date'), $days[(string) ($profileAccount['attendance_day'] ?? '')] ?? (string) ($profileAccount['attendance_day'] ?? '')],
    [t('วิธีเข้าสู่ระบบ', 'Sign-in method'), $providerLabel],
];
$profileFields = array_values(array_filter(
    $profileFields,
    static fn (array $field): bool => trim((string) $field[1]) !== ''
));

 echo render_page_start(
    'profile',
    t('ข้อมูลสมาชิกที่บันทึกไว้ในการลงทะเบียน', 'Your saved event registration and member details.')
);
if ($profileEditing) {
    require __DIR__ . '/profile_form.php';
    echo render_page_end();
    return;
}
?>
<div class="service-layout">
  <section class="<?= PANEL_CLASS ?> border-gradient-gold service-card" aria-labelledby="profile-heading">
    <div class="highlight-medallion service-card-medallion">
      <?= render_icon('people', 24) ?>
    </div>
    <h2 id="profile-heading" class="text-royal-ink service-card-title text-xl font-bold">
      <?= e(t('โปรไฟล์สมาชิก', 'Member profile')) ?>
    </h2>
    <p class="highlight-desc service-card-desc">
      <?= e(t('ข้อมูลบัญชีและข้อมูลการเข้าร่วมงานที่บันทึกไว้', 'Your account and event registration details.')) ?>
    </p>

    <?php if ($profileMessage === 'profile_updated'): ?>
      <div class="cert-result cert-result-in" role="status">
        <span class="cert-result-icon"><?= render_icon('people', 16) ?></span>
        <div>
          <p class="cert-result-title"><?= e(t('บันทึกข้อมูลเรียบร้อยแล้ว', 'Your details have been saved')) ?></p>
        </div>
      </div>
    <?php elseif ($profileMessage === 'signed_in'): ?>
      <div class="cert-result cert-result-in" role="status">
        <span class="cert-result-icon"><?= render_icon('people', 16) ?></span>
        <div>
          <p class="cert-result-title"><?= e(t('เข้าสู่ระบบสำเร็จ', 'Signed in successfully')) ?></p>
          <p class="cert-result-desc"><?= e($fullNameTh !== '' ? $fullNameTh : (string) ($profileAccount['email'] ?? '')) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <dl class="reg-done-list">
      <?php foreach ($profileFields as [$label, $value]): ?>
        <div class="reg-done-row">
          <dt><?= e($label) ?></dt>
          <dd><?= e((string) $value) ?></dd>
        </div>
      <?php endforeach; ?>
    </dl>
    <form action="<?= e(page_url('login')) ?>" method="post" class="service-login-form mt-6">
      <?= csrf_field() ?>
      <input type="hidden" name="member_action" value="logout">
      <div class="service-card-actions">
        <a href="<?= e(page_url('profile', ['edit' => '1'])) ?>" class="service-login-submit">
          <span><?= e(t('แก้ไขข้อมูล', 'Edit my details')) ?></span>
          <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
        </a>
        <button type="submit" class="reg-reset"><?= e(t('ออกจากระบบ', 'Sign out')) ?></button>
      </div>
    </form>
  </section>

  <aside class="service-aside">
    <p class="kicker-gold service-aside-kicker"><?= e(t('ข้อมูลสมาชิก', 'MEMBER DETAILS')) ?></p>
    <h2 class="service-aside-title"><?= e(t('บัญชีของคุณเชื่อมกับการลงทะเบียนงาน', 'Your account is connected to your event registration')) ?></h2>
    <ol class="service-steps">
      <li class="service-step">
        <span class="service-step-num"><?= render_icon('file', 18) ?></span>
        <div>
          <p class="service-step-title"><?= render_icon('people', 16) ?> <?= e(t('ตรวจสอบข้อมูล', 'Review your details')) ?></p>
          <p class="service-step-desc"><?= e(t('ข้อมูลด้านซ้ายเป็นข้อมูลที่บันทึกไว้สำหรับการเข้าร่วมงาน', 'The details shown here are saved for your event participation.')) ?></p>
        </div>
      </li>
      <li class="service-step">
        <span class="service-step-num"><?= render_icon('star', 18) ?></span>
        <div>
          <p class="service-step-title"><?= render_icon('search', 16) ?> <?= e(t('ต้องการแก้ไขข้อมูล?', 'Need to update something?')) ?></p>
          <p class="service-step-desc"><?= e(t('กดปุ่ม "แก้ไขข้อมูล" เพื่อแก้ด้วยตัวเอง หากต้องการเปลี่ยนอีเมลหรือรูปแบบการลงทะเบียน โปรดติดต่อฝ่ายลงทะเบียน', 'Use "Edit my details" to update them yourself. To change your email or registration type, contact the registration desk.')) ?></p>
        </div>
      </li>
    </ol>
  </aside>
</div>
<?php
echo render_page_end();
