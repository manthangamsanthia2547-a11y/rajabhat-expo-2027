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
// [ไอคอน, หัวข้อ, ค่า]
$profileFields = [
    ['user', t('ชื่อ–นามสกุล (ภาษาไทย)', 'Full name (Thai)'), $fullNameTh],
    ['user', t('ชื่อ–นามสกุล (ภาษาอังกฤษ)', 'Full name (English)'), $fullNameEn],
    ['mail', t('อีเมล', 'Email'), (string) ($profileAccount['email'] ?? '')],
    ['phone', t('เบอร์โทรศัพท์', 'Phone'), (string) ($profileAccount['phone'] ?? '')],
    ['building', t('สังกัด/หน่วยงาน', 'Organization'), (string) ($profileAccount['organization'] ?? '')],
    ['pin', t('จังหวัด', 'Province'), (string) ($profileAccount['province'] ?? '')],
    ['grad', t('รูปแบบการลงทะเบียน', 'Registration type'), registration_type_label((string) ($profileAccount['participant_type'] ?? ''))],
    ['people', t('ประเภทผู้เข้าร่วม', 'Participant type'), $categories[(string) ($profileAccount['participant_category'] ?? '')] ?? ''],
    ['cal', t('วันที่เข้าร่วม', 'Attendance date'), $days[(string) ($profileAccount['attendance_day'] ?? '')] ?? (string) ($profileAccount['attendance_day'] ?? '')],
    ['login', t('วิธีเข้าสู่ระบบ', 'Sign-in method'), $providerLabel],
];
$profileFields = array_values(array_filter(
    $profileFields,
    static fn (array $field): bool => trim((string) $field[2]) !== ''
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

$editUrl = page_url('profile', ['edit' => '1']);
$profileNote = match ($profileMessage) {
    'profile_updated' => [t('บันทึกข้อมูลเรียบร้อยแล้ว', 'Your details have been saved'), ''],
    'signed_in' => [t('เข้าสู่ระบบสำเร็จ', 'Signed in successfully'), $fullNameTh !== '' ? $fullNameTh : (string) ($profileAccount['email'] ?? '')],
    default => null,
};
?>
<div class="pf-layout">
  <section class="pf-card" aria-labelledby="profile-heading">
    <div class="pf-head">
      <div class="pf-avatar">
        <span class="pf-avatar-face"><?= render_icon('user', 60) ?></span>
        <a href="<?= e($editUrl) ?>" class="pf-avatar-badge" aria-label="<?= e(t('แก้ไขข้อมูลสมาชิก', 'Edit member details')) ?>"><?= render_icon('edit', 18) ?></a>
      </div>
      <div class="pf-head-text">
        <h2 id="profile-heading" class="pf-title"><?= e(t('โปรไฟล์สมาชิก', 'Member profile')) ?></h2>
        <p class="pf-desc"><?= e(t('ข้อมูลบัญชีและข้อมูลการเข้าร่วมงานที่บันทึกไว้', 'Your account and event registration details.')) ?></p>
      </div>
      <a href="<?= e($editUrl) ?>" class="pf-btn-edit"><?= render_icon('edit', 17) ?><span><?= e(t('แก้ไขข้อมูล', 'Edit my details')) ?></span></a>
    </div>

    <div class="pf-body">
      <?php if ($profileNote !== null): ?>
        <div class="pf-note" role="status">
          <p class="pf-note-title"><?= e($profileNote[0]) ?></p>
          <?php if ($profileNote[1] !== ''): ?><p class="pf-note-desc"><?= e($profileNote[1]) ?></p><?php endif; ?>
        </div>
      <?php endif; ?>

      <dl class="pf-list" id="profile-details">
        <?php foreach ($profileFields as [$icon, $label, $value]): ?>
          <div class="pf-row">
            <dt><span class="pf-row-icon"><?= render_icon($icon, 20) ?></span><span><?= e($label) ?></span></dt>
            <dd><?= e((string) $value) ?></dd>
          </div>
        <?php endforeach; ?>
      </dl>

      <form action="<?= e(page_url('login')) ?>" method="post" class="pf-logout">
        <?= csrf_field() ?>
        <input type="hidden" name="member_action" value="logout">
        <button type="submit" class="pf-btn-logout">
          <span class="pf-logout-label"><?= render_icon('logout', 20) ?><?= e(t('ออกจากระบบ', 'Sign out')) ?></span>
          <?= render_icon('right', 18) ?>
        </button>
      </form>
    </div>
  </section>

  <div class="pf-side">
    <?php
    $checkinProgress = ['supported' => false];
    try {
        $checkinProgress = checkin_member_progress($profileAccount);
    } catch (Throwable $e) {
        error_log('[expo] profile checkin progress failed: ' . $e->getMessage());
    }
    ?>
    <?php if (!empty($checkinProgress['supported'])): ?>
      <aside class="pf-panel" aria-labelledby="profile-checkin-heading">
        <div class="pf-panel-head">
          <span class="pf-panel-icon"><?= render_icon(!empty($checkinProgress['passed']) ? 'trophy' : 'star', 48) ?></span>
          <div>
            <h2 id="profile-checkin-heading" class="pf-panel-title">
              <?= !empty($checkinProgress['passed'])
                  ? e(t('ผ่านเกณฑ์รับเกียรติบัตรแล้ว', 'Eligible for certificate'))
                  : e(t('เช็กอินกิจกรรม (QR)', 'Activity Check-in (QR)')) ?>
            </h2>
            <p class="pf-panel-desc">
              <?= e(t('เช็กอินแล้ว', 'Checked in')) ?> <?= (int) $checkinProgress['completed_count'] ?> / <?= (int) $checkinProgress['min_required'] ?> <?= e(t('กิจกรรม', 'activities')) ?>
              <?php if ((int) $checkinProgress['mandatory_total'] > 0): ?>
                · <?= e(t('บังคับ', 'Required')) ?> <?= (int) $checkinProgress['mandatory_completed'] ?> / <?= (int) $checkinProgress['mandatory_total'] ?>
              <?php endif; ?>
            </p>
          </div>
        </div>
        <a href="<?= e(page_url('checkin')) ?>" class="pf-link">
          <span class="pf-link-icon"><?= render_icon('search', 24) ?></span>
          <span class="pf-link-text">
            <strong><?= e(t('สแกน QR / เช็กอินกิจกรรม', 'Scan QR / Check in')) ?></strong>
            <span><?= e(t('เปิดกล้องสแกนป้าย QR หรือกรอกรหัสสั้นเพื่อสะสมการเข้าร่วมงาน', 'Scan an activity QR sign or enter the short code to record attendance.')) ?></span>
          </span>
          <?= render_icon('right', 20) ?>
        </a>
        <?php if (!empty($checkinProgress['passed'])): ?>
          <a href="<?= e(page_url('certificates')) ?>" class="pf-link">
            <span class="pf-link-icon"><?= render_icon('trophy', 24) ?></span>
            <span class="pf-link-text">
              <strong><?= e(t('ใบประกาศนียบัตร', 'Event certificate')) ?></strong>
              <span><?= e(t('คุณผ่านเกณฑ์การเข้าร่วมงานครบถ้วนแล้ว ไปยังหน้าใบประกาศนียบัตร', 'You have met all requirements. Open the certificates page.')) ?></span>
            </span>
            <?= render_icon('right', 20) ?>
          </a>
        <?php endif; ?>
      </aside>
    <?php endif; ?>

    <aside class="pf-panel" aria-labelledby="profile-help-heading">
      <svg class="pf-flower" aria-hidden="true" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="1.2">
        <?php foreach ([0, 72, 144, 216, 288] as $deg): ?><path d="M50 46C36 34 36 12 50 6c14 6 14 28 0 40z" transform="rotate(<?= $deg ?> 50 50)"/><?php endforeach; ?>
        <circle cx="50" cy="50" r="3.5"/>
      </svg>
      <div class="pf-panel-head">
        <span class="pf-panel-icon"><?= render_icon('headset', 58) ?></span>
        <div>
          <h2 id="profile-help-heading" class="pf-panel-title"><?= e(t('ข้อมูลสมาชิก', 'Member details')) ?></h2>
          <p class="pf-panel-desc"><?= e(t('ข้อมูลส่วนบุคคลและคำถามที่พบบ่อย', 'Personal details and common questions')) ?></p>
        </div>
      </div>
      <a href="#profile-details" class="pf-link">
        <span class="pf-link-icon"><?= render_icon('search', 24) ?></span>
        <span class="pf-link-text">
          <strong><?= e(t('ตรวจสอบข้อมูล', 'Review your details')) ?></strong>
          <span><?= e(t('ข้อมูลส่วนตัวที่ใช้ในการลงทะเบียนและการเข้าร่วมงาน', 'The personal details saved for your registration and visit.')) ?></span>
        </span>
        <?= render_icon('right', 20) ?>
      </a>
      <a href="<?= e($editUrl) ?>" class="pf-link">
        <span class="pf-link-icon"><?= render_icon('help', 26) ?></span>
        <span class="pf-link-text">
          <strong><?= e(t('ต้องการแก้ไขข้อมูล?', 'Need to update something?')) ?></strong>
          <span><?= e(t('กดปุ่ม "แก้ไขข้อมูล" เพื่อแก้ด้วยตัวเอง หากต้องการเปลี่ยนอีเมลหรือรูปแบบการลงทะเบียน โปรดติดต่อฝ่ายลงทะเบียน', 'Use "Edit my details" to update them yourself. To change your email or registration type, contact the registration desk.')) ?></span>
        </span>
        <?= render_icon('right', 20) ?>
      </a>
    </aside>

    <section class="pf-promo" aria-labelledby="profile-promo-heading">
      <div class="pf-promo-text">
        <h2 id="profile-promo-heading" class="pf-promo-title"><?= e(t('ร่วมเป็นส่วนหนึ่งของ Rajabhat Expo 2027', 'Be part of Rajabhat Expo 2027')) ?></h2>
        <p class="pf-promo-quote"><?= e(t('“สร้างสรรค์งานวิจัย สู่อนาคตที่ยั่งยืน”', '“Creative research for a sustainable future”')) ?></p>
        <a href="<?= e(page_url('about')) ?>" class="pf-btn-more"><span><?= e(t('ดูรายละเอียดเพิ่มเติม', 'See more details')) ?></span><?= render_icon('right', 16) ?></a>
      </div>
    </section>
  </div>
</div>
<?php
echo render_page_end();
