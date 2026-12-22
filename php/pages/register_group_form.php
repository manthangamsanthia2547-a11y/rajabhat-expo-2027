<?php
declare(strict_types=1);

// Group registration form — included by register_form.php when type=2.
// Uses $titles and $days from register_form.php.

$memberTypes = [
    t('นักเรียน', 'School students'),
    t('นิสิต / นักศึกษา', 'University students'),
    t('ครู / อาจารย์', 'Teachers / lecturers'),
    t('บุคคลทั่วไป', 'General public'),
];
$titleOptions = '';
foreach ($titles as $o) {
    $titleOptions .= '<option>' . e($o) . '</option>';
}
$memberRow = '<div class="reg-member-row">'
    . '<select name="member_title[]" class="' . FIELD_CLASS . ' reg-input" aria-label="' . e(t('คำนำหน้า', 'Title')) . '"><option value="">' . e(t('คำนำหน้า', 'Title')) . '</option>' . $titleOptions . '</select>'
    . '<input type="text" name="member_name[]" placeholder="' . e(t('ชื่อ–นามสกุล', 'Full name')) . '" aria-label="' . e(t('ชื่อ–นามสกุล', 'Full name')) . '" class="' . FIELD_CLASS . ' reg-input">'
    . '<input type="text" name="member_level[]" placeholder="' . e(t('ชั้น/ระดับ (ไม่บังคับ)', 'Grade / level (optional)')) . '" aria-label="' . e(t('ชั้น/ระดับ', 'Grade / level')) . '" class="' . FIELD_CLASS . ' reg-input">'
    . '<button type="button" class="reg-member-remove" aria-label="' . e(t('ลบรายชื่อนี้', 'Remove this member')) . '">&times;</button>'
    . '</div>';
?>
<section id="register-form" class="reg-form-card">
  <header class="reg-form-head">
    <span class="reg-form-head-icon"><?= render_icon('people', 22) ?></span>
    <div>
      <h2 class="reg-form-title"><?= e(t('แบบฟอร์มลงทะเบียนกลุ่ม', 'Group registration form')) ?></h2>
      <p class="reg-form-sub"><?= e(t('กรอกข้อมูลผู้ดูแลกลุ่ม แล้วเพิ่มรายชื่อสมาชิก · ช่องที่มี', 'Enter the group leader, then add members · Fields marked')) ?> <span class="service-req">*</span> <?= e(t('จำเป็นต้องกรอก', 'are required')) ?></p>
    </div>
  </header>

  <form action="<?= e(page_url('register-success')) ?>" method="post" class="reg-form"<?= $regFormAttrs ?>>
    <input type="hidden" name="mode" value="group">

    <h3 class="reg-form-section"><?= render_icon('people', 18) ?> <?= e(t('ข้อมูลผู้ดูแลกลุ่ม (ครู/ผู้ประสานงาน)', 'Group leader (teacher / coordinator)')) ?></h3>

    <label class="service-field reg-span-2">
      <span class="service-field-label"><?= e(t('ชื่อสถานศึกษา/หน่วยงาน', 'School / organisation')) ?> <span class="service-req">*</span></span>
      <input type="text" name="org" required autocomplete="organization" placeholder="<?= e(t('เช่น โรงเรียนสุรนารีวิทยา', 'e.g. Suranari Wittaya School')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('คำนำหน้า', 'Title')) ?></span>
      <select name="title" class="<?= FIELD_CLASS ?> reg-input">
        <option value=""><?= e(t('เลือก...', 'Select...')) ?></option>
        <?= $titleOptions ?>
      </select>
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('ชื่อ–นามสกุล ผู้ดูแล', 'Leader full name')) ?> <span class="service-req">*</span></span>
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
      <span class="service-field-label"><?= e(t('ประเภทสมาชิก', 'Member type')) ?></span>
      <select name="member_type" class="<?= FIELD_CLASS ?> reg-input">
        <?php foreach ($memberTypes as $o): ?><option><?= e($o) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="service-field">
      <span class="service-field-label"><?= e(t('วันที่เข้าร่วม', 'Attendance date')) ?> <span class="service-req">*</span></span>
      <select name="day" required class="<?= FIELD_CLASS ?> reg-input">
        <option value=""><?= e(t('เลือกวัน...', 'Select a day...')) ?></option>
        <?php foreach ($days as $o): ?><option><?= e($o) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="service-field reg-span-2">
      <span class="service-field-label"><?= e(t('จังหวัด', 'Province')) ?></span>
      <input type="text" name="province" autocomplete="address-level1" placeholder="<?= e(t('เช่น นครราชสีมา', 'e.g. Nakhon Ratchasima')) ?>" class="<?= FIELD_CLASS ?> reg-input">
    </label>

    <div class="reg-members reg-span-2">
      <div class="reg-members-head">
        <h3 class="reg-form-section"><?= render_icon('people', 18) ?> <?= e(t('รายชื่อสมาชิก/นักเรียน', 'Members / students')) ?> <span class="reg-members-count" data-member-count>1</span></h3>
        <button type="button" class="reg-member-add" data-member-add>+ <?= e(t('เพิ่มรายชื่อ', 'Add member')) ?></button>
      </div>
      <div class="reg-member-list" data-member-list>
        <?= $memberRow ?>
      </div>
      <p class="reg-members-note"><?= e(t('เพิ่มรายชื่อได้ไม่จำกัดจำนวน', 'You can add as many members as you need.')) ?></p>
      <template data-member-template><?= $memberRow ?></template>
    </div>

    <div class="reg-form-actions">
      <button type="submit" class="service-login-submit reg-submit">
        <span><?= e(t('ยืนยันการลงทะเบียนกลุ่ม', 'Confirm group registration')) ?></span>
        <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span>
      </button>
      <button type="reset" class="reg-reset"><?= e(t('ล้างข้อมูล', 'Clear')) ?></button>
      <p class="reg-form-alt"><?= e(t('ลงทะเบียนไว้แล้ว?', 'Already registered?')) ?> <a href="<?= e(page_url('login')) ?>" class="service-login-alt"><?= e(t('เข้าสู่ระบบ', 'Sign in')) ?></a></p>
    </div>
  </form>
</section>
<script>
(function () {
  var list = document.querySelector('[data-member-list]');
  var tpl = document.querySelector('[data-member-template]');
  var addBtn = document.querySelector('[data-member-add]');
  var count = document.querySelector('[data-member-count]');
  if (!list || !tpl || !addBtn) return;
  function refresh() {
    var rows = list.querySelectorAll('.reg-member-row');
    if (count) count.textContent = rows.length;
    rows.forEach(function (r) {
      var b = r.querySelector('.reg-member-remove');
      if (b) b.disabled = rows.length === 1;
    });
  }
  addBtn.addEventListener('click', function () {
    list.appendChild(tpl.content.cloneNode(true));
    refresh();
    var last = list.lastElementChild;
    if (last) { var input = last.querySelector('input'); if (input) input.focus(); }
  });
  list.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.reg-member-remove');
    if (!btn || btn.disabled) return;
    btn.closest('.reg-member-row').remove();
    refresh();
  });
  var form = list.closest('form');
  if (form) form.addEventListener('reset', function () {
    setTimeout(function () {
      var rows = list.querySelectorAll('.reg-member-row');
      for (var i = rows.length - 1; i > 0; i--) rows[i].remove();
      refresh();
    }, 0);
  });
  refresh();
})();
</script>
