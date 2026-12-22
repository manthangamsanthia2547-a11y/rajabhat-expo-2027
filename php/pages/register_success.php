<?php
declare(strict_types=1);

// Shown after the registration form is submitted.
// Note: the data is only displayed back here; saving it still needs backend work.

$fields = [
    [t('ชื่อ–นามสกุล', 'Full name'),          trim(post_str('title') . ' ' . post_str('fullname'))],
    [t('อีเมล', 'Email'),                     post_str('email')],
    [t('เบอร์โทรศัพท์', 'Phone number'),       post_str('phone')],
    [t('ประเภทผู้เข้าร่วม', 'Participant type'), post_str('type')],
    [t('วันที่เข้าร่วม', 'Attendance date'),     post_str('day')],
    [t('หน่วยงาน/สังกัด', 'Organisation'),       post_str('org')],
    [t('จังหวัด', 'Province'),                  post_str('province')],
];
$isGroup = post_str('mode') === 'group';
if ($isGroup) {
    $fields = [
        [t('สถานศึกษา/หน่วยงาน', 'School / organisation'), post_str('org')],
        [t('ผู้ดูแลกลุ่ม', 'Group leader'),            trim(post_str('title') . ' ' . post_str('fullname'))],
        [t('อีเมล', 'Email'),                         post_str('email')],
        [t('เบอร์โทรศัพท์', 'Phone number'),           post_str('phone')],
        [t('ประเภทสมาชิก', 'Member type'),            post_str('member_type')],
        [t('วันที่เข้าร่วม', 'Attendance date'),         post_str('day')],
        [t('จังหวัด', 'Province'),                      post_str('province')],
    ];
}
// group members: title + name (+ level), skip empty names
$members = [];
$mTitles = post_list('member_title');
$mLevels = post_list('member_level');
foreach (post_list('member_name') as $i => $name) {
    if ($name === '') {
        continue;
    }
    $members[] = [trim(($mTitles[$i] ?? '') . ' ' . $name), $mLevels[$i] ?? ''];
}
$hasData = post_str('fullname') !== '' && post_str('email') !== '';
$fields = array_values(array_filter($fields, fn ($f) => $f[1] !== ''));
?>
<section class="page-header-banner page-header-register bg-royal-band thai-lattice-royal relative overflow-hidden text-white">
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> page-header-content pt-8 pb-10 sm:pt-10 sm:pb-12">
    <nav aria-label="<?= e(t('เส้นทางหน้า', 'Breadcrumb')) ?>" class="flex flex-wrap items-center gap-2 text-sm">
      <a href="<?= e(page_url('')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('หน้าแรก', 'Home')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <a href="<?= e(page_url('register')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('ลงทะเบียน', 'Register')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <span class="font-medium text-white"><?= e($hasData ? t('ตรวจสอบข้อมูล', 'Review details') : t('ยืนยันการลงทะเบียน', 'Confirmation')) ?></span>
    </nav>
    <p class="text-gold-soft mb-2 flex items-center gap-2 text-sm font-bold tracking-widest uppercase"><?= render_diamond(15) ?>REGISTRATION</p>
    <h1 class="leading-tight font-extrabold text-white"><?= e($hasData ? t('ตรวจสอบข้อมูลการลงทะเบียน', 'Review your registration') : t('ยังไม่มีข้อมูลการลงทะเบียน', 'No registration yet')) ?></h1>
    <p class="text-pearl-soft mt-3 max-w-xl text-base leading-relaxed"><?= e($hasData ? t('สรุปข้อมูลที่คุณกรอกสำหรับงาน Rajabhat Expo 2027', 'A summary of the details you entered for Rajabhat Expo 2027.') : t('กรุณากรอกแบบฟอร์มลงทะเบียนก่อน', 'Please fill in the registration form first.')) ?></p>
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
        <p class="reg-done-desc"><?= e(t('กรุณาตรวจสอบข้อมูลด้านล่าง และใช้อีเมลกับเบอร์โทรศัพท์นี้เมื่อเข้าสู่ระบบสมาชิก', 'Please check your details below. Use this email and phone number to sign in to the member portal.')) ?></p>
        <p class="reg-done-note" role="note"><?= e(t('ขณะนี้ระบบบันทึกข้อมูลออนไลน์ยังไม่เปิดใช้งาน ข้อมูลนี้จึงยังไม่ถูกบันทึก', 'Online saving is not open yet, so these details have not been stored.')) ?></p>

        <dl class="reg-done-list">
          <?php foreach ($fields as [$label, $value]): ?>
            <div class="reg-done-row">
              <dt><?= e($label) ?></dt>
              <dd><?= e($value) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>

        <?php if ($isGroup && $members): ?>
          <div class="reg-done-members">
            <p class="reg-done-members-title"><?= e(t('รายชื่อสมาชิก', 'Members')) ?> <span class="reg-members-count"><?= count($members) ?></span></p>
            <ol class="reg-done-members-list">
              <?php foreach ($members as [$mName, $mLevel]): ?>
                <li><span><?= e($mName) ?></span><?php if ($mLevel !== ''): ?><em><?= e($mLevel) ?></em><?php endif; ?></li>
              <?php endforeach; ?>
            </ol>
          </div>
        <?php endif; ?>

        <div class="reg-done-actions">
          <a href="<?= e(page_url('schedule')) ?>" class="service-login-submit reg-submit">
            <span><?= e(t('ดูกำหนดการ', 'View schedule')) ?></span>
            <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
          </a>
          <?= render_btn(page_url('login'), t('เข้าสู่ระบบสมาชิก', 'Member sign-in'), 'outline', 'right') ?>
          <a href="<?= e(page_url('')) ?>" class="service-login-alt"><?= e(t('กลับหน้าแรก', 'Back to home')) ?></a>
        </div>
      <?php else: ?>
        <div class="reg-done-badge reg-done-badge-empty" aria-hidden="true"><?= render_icon('file', 30) ?></div>
        <h2 class="reg-done-title"><?= e(t('ยังไม่ได้กรอกแบบฟอร์ม', 'The form has not been filled in')) ?></h2>
        <p class="reg-done-desc"><?= e(t('กลับไปที่หน้าลงทะเบียนเพื่อกรอกข้อมูลเข้าร่วมงาน', 'Go back to the registration page to fill in your details.')) ?></p>
        <div class="reg-done-actions reg-done-actions-center">
          <a href="<?= e(page_url('register-form')) ?>" class="service-login-submit reg-submit">
            <span><?= e(t('ไปหน้าลงทะเบียน', 'Go to registration')) ?></span>
            <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
          </a>
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>
