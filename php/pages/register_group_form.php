<?php
declare(strict_types=1);

$memberTypes = [
    'student' => t('นักเรียน', 'School students'),
    'university' => t('นิสิต / นักศึกษา', 'University students'),
    'teacher' => t('ครู / อาจารย์', 'Teachers / lecturers'),
    'general' => t('บุคคลทั่วไป', 'General public'),
];
$memberNames = is_array($registrationOld['member_name'] ?? null) ? array_values($registrationOld['member_name']) : [];
$memberTitles = is_array($registrationOld['member_title'] ?? null) ? array_values($registrationOld['member_title']) : [];
$memberLevels = is_array($registrationOld['member_level'] ?? null) ? array_values($registrationOld['member_level']) : [];
$memberRow = static function (int $i, string $title, string $name, string $level): string {
    return '<div class="reg-member-row">'
        . '<input type="text" name="member_title[]" maxlength="30" value="' . e($title) . '" placeholder="' . e(t('คำนำหน้า', 'Title')) . '" aria-label="' . e(t('คำนำหน้าสมาชิก', 'Member title')) . '" class="' . FIELD_CLASS . ' reg-input">'
        . '<input type="text" name="member_name[]" maxlength="150" value="' . e($name) . '" placeholder="' . e(t('ชื่อ–นามสกุลสมาชิก', 'Member full name')) . '" aria-label="' . e(t('ชื่อ–นามสกุลสมาชิก', 'Member full name')) . '" class="' . FIELD_CLASS . ' reg-input">'
        . '<input type="text" name="member_level[]" maxlength="60" value="' . e($level) . '" placeholder="' . e(t('ชั้น/ระดับ (ไม่บังคับ)', 'Grade / level (optional)')) . '" aria-label="' . e(t('ชั้น/ระดับ', 'Grade / level')) . '" class="' . FIELD_CLASS . ' reg-input">'
        . '<button type="button" class="reg-member-remove" aria-label="' . e(t('ลบรายชื่อนี้', 'Remove this member')) . '">&times;</button>'
        . '</div>';
};
$memberCount = min(200, max(1, count($memberNames), count($memberTitles), count($memberLevels)));
?>
<section id="register-form" class="reg-form-card">
  <header class="reg-form-head">
    <span class="reg-form-head-icon"><?= render_icon('people', 22) ?></span>
    <div>
      <h2 class="reg-form-title"><?= e(t('แบบฟอร์มลงทะเบียนกลุ่ม', 'Group registration form')) ?></h2>
      <p class="reg-form-sub"><?= e(t('กรอกข้อมูลผู้ดูแลกลุ่มและรายชื่อสมาชิก · ช่องที่มี', 'Enter the group leader and member details · Fields marked')) ?> <span class="service-req">*</span> <?= e(t('จำเป็นต้องกรอก', 'are required')) ?></p>
    </div>
  </header>

  <form action="<?= e(page_url('register-success')) ?>" method="post" class="reg-form"<?= $regFormAttrs ?>>
    <?= csrf_field() ?>
    <input type="hidden" name="mode" value="group">
    <input type="hidden" name="policy_hash" value="<?= e((string) ($flow['policy_hash'] ?? '')) ?>">

    <h3 class="reg-form-section reg-span-2"><?= render_icon('people', 18) ?> <?= e(t('ข้อมูลผู้ดูแลกลุ่ม (ครู/ผู้ประสานงาน)', 'Group leader (teacher / coordinator)')) ?></h3>

    <label class="service-field reg-span-2">
      <span class="service-field-label"><?= e(t('ชื่อสถานศึกษา/หน่วยงาน', 'School / organization')) ?> <span class="service-req">*</span></span>
      <input type="text" name="org" required maxlength="255" autocomplete="organization" value="<?= e($registrationValue('org')) ?>" placeholder="<?= e(t('เช่น โรงเรียนสุรนารีวิทยา', 'e.g. Suranari Wittaya School')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('คำนำหน้า', 'Title')) ?> <span class="service-req">*</span></span>
      <input type="text" name="title" required maxlength="30" value="<?= e($registrationValue('title')) ?>" placeholder="<?= e(t('เช่น นาย, นาง, ดร., ผศ.', 'e.g. Mr., Ms., Dr., Prof.')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('ประเภทผู้เข้าร่วม', 'Participant type')) ?> <span class="service-req">*</span></span>
      <select name="participant_category" required class="<?= FIELD_CLASS ?> reg-input">
        <option value=""><?= e(t('เลือกประเภท...', 'Select a type...')) ?></option>
        <?php foreach ($participantCategories as $code => $label): ?><option value="<?= e($code) ?>"<?= $registrationValue('participant_category') === $code ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('ชื่อผู้ดูแล (ภาษาไทย)', 'Leader given name (Thai)')) ?> <span class="service-req">*</span></span>
      <input type="text" name="first_name_th" required maxlength="100" autocomplete="given-name" value="<?= e($registrationValue('first_name_th')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('นามสกุลผู้ดูแล (ภาษาไทย)', 'Leader family name (Thai)')) ?> <span class="service-req">*</span></span>
      <input type="text" name="last_name_th" required maxlength="100" autocomplete="family-name" value="<?= e($registrationValue('last_name_th')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('ชื่อผู้ดูแล (ภาษาอังกฤษ)', 'Leader given name (English)')) ?> <span class="service-req">*</span></span>
      <input type="text" name="first_name_en" required maxlength="100" autocomplete="given-name" value="<?= e($registrationValue('first_name_en')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('นามสกุลผู้ดูแล (ภาษาอังกฤษ)', 'Leader family name (English)')) ?> <span class="service-req">*</span></span>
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
      <span class="service-field-label"><?= e(t('ประเภทสมาชิก', 'Member type')) ?> <span class="service-req">*</span></span>
      <select name="member_type" required class="<?= FIELD_CLASS ?> reg-input">
        <option value=""><?= e(t('เลือกประเภท...', 'Select a type...')) ?></option>
        <?php foreach ($memberTypes as $code => $label): ?><option value="<?= e($code) ?>"<?= $registrationValue('member_type') === $code ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('วันที่เข้าร่วม', 'Attendance date')) ?> <span class="service-req">*</span></span>
      <select name="day" required class="<?= FIELD_CLASS ?> reg-input">
        <option value=""><?= e(t('เลือกวัน...', 'Select a day...')) ?></option>
        <?php foreach ($days as $code => $label): ?><option value="<?= e($code) ?>"<?= $registrationValue('day') === $code ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="service-field reg-span-2">
      <span class="service-field-label"><?= e(t('จังหวัด (ไม่บังคับ)', 'Province (optional)')) ?></span>
      <input type="text" name="province" maxlength="100" autocomplete="address-level1" value="<?= e($registrationValue('province')) ?>" placeholder="<?= e(t('เช่น นครราชสีมา', 'e.g. Nakhon Ratchasima')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>

    <?= $registrationAccountFields() ?>

    <div class="reg-members reg-span-2">
      <div class="reg-members-head">
        <h3 class="reg-form-section"><?= render_icon('people', 18) ?> <?= e(t('รายชื่อสมาชิก/นักเรียน', 'Members / students')) ?> <span class="reg-members-count" data-member-count><?= $memberCount ?></span></h3>
        <button type="button" class="reg-member-add" data-member-add>+ <?= e(t('เพิ่มรายชื่อ', 'Add member')) ?></button>
      </div>
      <div class="reg-member-list" data-member-list>
        <?php for ($i = 0; $i < $memberCount; $i++): ?>
          <?= $memberRow($i, (string) ($memberTitles[$i] ?? ''), (string) ($memberNames[$i] ?? ''), (string) ($memberLevels[$i] ?? '')) ?>
        <?php endfor; ?>
      </div>
      <p class="reg-members-note"><?= e(t('เพิ่มรายชื่อได้ไม่เกิน 200 คนต่อครั้ง', 'Add up to 200 members per submission.')) ?></p>
      <template data-member-template><?= $memberRow(0, '', '', '') ?></template>
    </div>

    <details class="reg-span-2 mt-2">
      <summary class="reg-form-sub cursor-pointer"><?= e(t('แสดงประกาศความเป็นส่วนตัวฉบับที่รับทราบ', 'Show the acknowledged privacy notice')) ?></summary>
      <div style="white-space:pre-wrap; line-height:1.8; max-height:24rem; overflow:auto; padding:1rem; margin-top:.75rem; border:1px solid rgba(190,160,100,.35); border-radius:1rem; background:rgba(255,255,255,.72)"><?= e($policyText) ?></div>
    </details>

    <div class="reg-form-actions reg-span-2">
      <button type="submit" class="service-login-submit reg-submit"><span><?= e(t('ยืนยันการลงทะเบียนกลุ่ม', 'Confirm group registration')) ?></span><span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span></button>
      <button type="reset" class="reg-reset"><?= e(t('ล้างข้อมูล', 'Clear')) ?></button>
    </div>
  </form>
</section>
<script defer src="<?= e(asset_url('assets/js/register-group.js')) ?>"></script>
