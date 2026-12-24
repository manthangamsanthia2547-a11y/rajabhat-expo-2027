<?php
declare(strict_types=1);

$record = registration_success_record();
$hasData = is_array($record);
$isGroup = $hasData && ($record['registration_mode'] ?? '') === 'group';
$fields = [];
$members = [];
if ($hasData) {
    $participantCategoryLabels = registration_participant_categories();
    $title = registration_title_label((string) ($record['title_code'] ?? ''));
    $nameTh = trim($title . ' ' . (string) ($record['first_name_th'] ?? '') . ' ' . (string) ($record['last_name_th'] ?? ''));
    $nameEn = trim((string) ($record['first_name_en'] ?? '') . ' ' . (string) ($record['last_name_en'] ?? ''));
    $dayLabels = registration_day_options();
    $providerLabels = [
        'create' => t('สร้างบัญชีเอง', 'Created account'),
        'google' => 'Google',
        'microsoft' => 'Microsoft',
    ];
    $fields = [
        [t('ชื่อ–นามสกุล (ภาษาไทย)', 'Full name (Thai)'), $nameTh],
        [t('ชื่อ–นามสกุล (ภาษาอังกฤษ)', 'Full name (English)'), $nameEn],
        [t('อีเมล', 'Email'), (string) ($record['email'] ?? '')],
        [t('เบอร์โทรศัพท์', 'Phone number'), (string) ($record['phone'] ?? '')],
        [t('รูปแบบการลงทะเบียน', 'Registration type'), registration_type_label((string) ($record['participant_type'] ?? ''))],
        [t('ประเภทผู้เข้าร่วม', 'Participant type'), $participantCategoryLabels[(string) ($record['participant_category'] ?? '')] ?? ''],
        [t('วันที่เข้าร่วม', 'Attendance date'), $dayLabels[(string) ($record['attendance_day'] ?? '')] ?? (string) ($record['attendance_day'] ?? '')],
        [t('หน่วยงาน/สังกัด', 'Affiliation / organization'), (string) ($record['organization'] ?? '')],
        [t('จังหวัด', 'Province'), (string) ($record['province'] ?? '')],
        [t('วิธีลงทะเบียน', 'Registration method'), $providerLabels[(string) ($record['auth_provider'] ?? '')] ?? ''],
    ];
    if ($isGroup) {
        $memberTypeLabels = [
            'student' => t('นักเรียน', 'School students'),
            'university' => t('นิสิต / นักศึกษา', 'University students'),
            'teacher' => t('ครู / อาจารย์', 'Teachers / lecturers'),
            'general' => t('บุคคลทั่วไป', 'General public'),
        ];
        $fields[] = [t('ประเภทสมาชิก', 'Member type'), $memberTypeLabels[(string) ($record['member_type'] ?? '')] ?? (string) ($record['member_type'] ?? '')];
        $members = registration_success_members((int) $record['id']);
    }
    $fields = array_values(array_filter($fields, static fn (array $field): bool => trim((string) $field[1]) !== ''));
}
$createdAt = $hasData ? strtotime((string) ($record['created_at'] ?? '')) : false;
?>
<section class="page-header-banner page-header-register bg-royal-band thai-lattice-royal relative overflow-hidden text-white">
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> page-header-content pt-8 pb-10 sm:pt-10 sm:pb-12">
    <nav aria-label="<?= e(t('เส้นทางหน้า', 'Breadcrumb')) ?>" class="flex flex-wrap items-center gap-2 text-sm">
      <a href="<?= e(page_url('')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('หน้าแรก', 'Home')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <a href="<?= e(page_url('register')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('ลงทะเบียน', 'Register')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <span class="font-medium text-white"><?= e($hasData ? t('ลงทะเบียนสำเร็จ', 'Registration complete') : t('ไม่พบข้อมูลการลงทะเบียน', 'Registration not found')) ?></span>
    </nav>
    <p class="text-gold-soft mb-2 flex items-center gap-2 text-sm font-bold tracking-widest uppercase"><?= render_diamond(15) ?>REGISTRATION</p>
    <h1 class="leading-tight font-extrabold text-white"><?= e($hasData ? t('ลงทะเบียนสำเร็จ', 'Registration complete') : t('ไม่พบข้อมูลการลงทะเบียน', 'Registration not found')) ?></h1>
    <p class="text-pearl-soft mt-3 max-w-xl text-base leading-relaxed"><?= e($hasData ? t('บันทึกข้อมูลสำหรับงาน Rajabhat Expo 2027 เรียบร้อยแล้ว', 'Your Rajabhat Expo 2027 registration has been saved.') : t('หน้านี้แสดงได้หลังส่งแบบฟอร์มและบันทึกข้อมูลสำเร็จเท่านั้น', 'This page is available after a registration is submitted and saved successfully.')) ?></p>
  </div>
</section>
<div class="inner-page-surface">
  <?= render_silk_wave_bg() ?>
  <?= render_kanok_diagonal('gold') ?>
  <div class="<?= WRAP_CLASS ?> relative z-10 py-10 lg:py-13">
    <div class="reg-done-card">
      <?php if ($hasData): ?>
        <div class="reg-done-badge" aria-hidden="true">
          <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
        </div>
        <h2 class="reg-done-title"><?= e($isGroup ? t('สรุปข้อมูลการลงทะเบียนกลุ่ม', 'Group registration summary') : t('สรุปข้อมูลการลงทะเบียน', 'Registration summary')) ?></h2>
        <p class="reg-done-desc"><?= e(t('ระบบบันทึกข้อมูลเรียบร้อยแล้ว โปรดเก็บอีเมลและเบอร์โทรศัพท์นี้ไว้สำหรับการติดต่อเกี่ยวกับงาน', 'Your details have been saved. Keep this email address and phone number available for event-related communication.')) ?></p>
        <p class="reg-done-note" role="note"><?= e(t('ระบบจะไม่แสดงหรือส่งรหัสผ่านกลับมา โปรดเก็บรหัสผ่านที่ตั้งไว้ให้ปลอดภัย', 'Your password is never displayed or sent back. Please keep it safe.')) ?></p>

        <dl class="reg-done-list">
          <?php foreach ($fields as [$label, $value]): ?>
            <div class="reg-done-row"><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
          <?php endforeach; ?>
        </dl>

        <?php if ($isGroup && $members !== []): ?>
          <div class="reg-done-members">
            <p class="reg-done-members-title"><?= e(t('รายชื่อสมาชิก', 'Members')) ?> <span class="reg-members-count"><?= count($members) ?></span></p>
            <ol class="reg-done-members-list">
              <?php foreach ($members as $member): ?>
                <?php $memberTitle = registration_title_label((string) ($member['title_code'] ?? '')); ?>
                <li><span><?= e(trim($memberTitle . ' ' . (string) ($member['full_name'] ?? ''))) ?></span><?php if (trim((string) ($member['level'] ?? '')) !== ''): ?><em><?= e((string) $member['level']) ?></em><?php endif; ?></li>
              <?php endforeach; ?>
            </ol>
          </div>
        <?php endif; ?>
        <?php if ($createdAt !== false): ?><p class="reg-form-sub mt-4"><?= e(t('วันที่บันทึก: ', 'Saved: ')) ?><?= e(date('d/m/Y H:i', $createdAt)) ?></p><?php endif; ?>

        <div class="reg-done-actions">
          <a href="<?= e(page_url('schedule')) ?>" class="service-login-submit reg-submit"><span><?= e(t('ดูกำหนดการ', 'View schedule')) ?></span><span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span></a>
          <?php if (($record['auth_provider'] ?? '') === 'create'): ?><a href="<?= e(page_url('login')) ?>" class="service-login-alt"><?= e(t('เข้าสู่ระบบบัญชีของคุณ', 'Sign in to your account')) ?></a><?php endif; ?>
          <a href="<?= e(page_url('')) ?>" class="service-login-alt"><?= e(t('กลับหน้าแรก', 'Back to home')) ?></a>
        </div>
      <?php else: ?>
        <div class="reg-done-badge reg-done-badge-empty" aria-hidden="true"><?= render_icon('file', 30) ?></div>
        <h2 class="reg-done-title"><?= e(t('ยังไม่พบรายการที่บันทึกสำเร็จ', 'No completed registration was found')) ?></h2>
        <p class="reg-done-desc"><?= e(t('หากส่งแบบฟอร์มไปแล้วแต่ไม่พบข้อมูล กรุณาติดต่อผู้ดูแลระบบ', 'If you submitted the form but cannot see your registration, please contact the site administrator.')) ?></p>
        <div class="reg-done-actions reg-done-actions-center">
          <a href="<?= e(page_url('register-start', ['type' => '1'])) ?>" class="service-login-submit reg-submit"><span><?= e(t('เริ่มลงทะเบียนใหม่', 'Start a new registration')) ?></span><span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span></a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
