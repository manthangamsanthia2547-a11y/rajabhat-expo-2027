<?php
declare(strict_types=1);

$isLogin = ($page === 'login');
$certName = $isLogin ? '' : mb_substr(query_str('name'), 0, 100);
$loginMessage = '';
$loginEmail = '';
$oauthReady = ['google' => false];
if ($isLogin) {
    $loginMessage = is_string($_SESSION['member_auth_message'] ?? null) ? $_SESSION['member_auth_message'] : '';
    $loginEmail = is_string($_SESSION['member_auth_email'] ?? null) ? $_SESSION['member_auth_email'] : '';
    unset($_SESSION['member_auth_message'], $_SESSION['member_auth_email']);
    $oauthReady = [
        'google' => registration_oauth_ready('google'),
    ];
}

echo render_page_start(
    $isLogin ? 'login' : 'certificates',
    $isLogin
        ? pt('login_desc')
        : pt('cert_desc')
);
?>
<?php
$steps = $isLogin
    ? [
        ["people", pt('login_step1'), pt('login_step1_desc')],
        ["search", pt('login_step2'), pt('login_step2_desc')],
        ["file", pt('login_step3'), pt('login_step3_desc')],
      ]
    : [
        ["search", pt('cert_step1'), pt('cert_step1_desc')],
        ["people", pt('cert_step2'), pt('cert_step2_desc')],
        ["down", pt('cert_step3'), pt('cert_step3_desc')],
      ];
?>
<div class="service-layout">
<div class="<?= PANEL_CLASS ?> border-gradient-gold service-card">
  <div class="highlight-medallion service-card-medallion">
    <?= render_icon($isLogin ? 'people' : 'trophy', 24) ?>
  </div>
  <h2 class="text-royal-ink service-card-title text-xl font-bold">
    <?= e($isLogin ? pt('login_title') : pt('cert_title')) ?>
  </h2>

  <?php if ($isLogin): ?>
      <p class="highlight-desc service-card-desc"><?= e(pt('login_card_desc')) ?></p>
      <form action="<?= e(page_url('login')) ?>" method="post" class="service-login-form" data-login-form>
        <?= csrf_field() ?>
        <label class="service-field">
          <span class="service-field-label"><?= e(t('อีเมล', 'Email')) ?> <span class="service-req">*</span></span>
          <input type="email" name="email" required maxlength="190" value="<?= e($loginEmail) ?>" autocomplete="username" placeholder="<?= e(t('อีเมลที่ใช้ลงทะเบียน', 'Registered email')) ?>" class="<?= FIELD_CLASS ?>">
        </label>
        <label class="service-field">
          <span class="service-field-label"><?= e(t('รหัสผ่าน', 'Password')) ?> <span class="service-req">*</span></span>
          <input type="password" name="password" required maxlength="72" autocomplete="current-password" placeholder="<?= e(t('รหัสผ่านที่ตั้งไว้ตอนสมัคร', 'Password set at registration')) ?>" class="<?= FIELD_CLASS ?>">
        </label>
        <div data-login-result aria-live="assertive">
          <?php if ($loginMessage === 'invalid'): ?>
            <div class="cert-result" role="alert"><span class="cert-result-icon"><?= render_icon('close', 16) ?></span><div><p class="cert-result-title"><?= e(t('เข้าสู่ระบบไม่สำเร็จ', 'Sign-in failed')) ?></p><p class="cert-result-desc"><?= e(t('อีเมลหรือรหัสผ่านไม่ถูกต้อง หรือบัญชีถูกจำกัดการลองชั่วคราว โปรดตรวจสอบข้อมูลแล้วลองอีกครั้ง', 'The email or password is incorrect, or sign-in is temporarily rate-limited. Check your details and try again.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'unavailable'): ?>
            <div class="cert-result" role="alert"><span class="cert-result-icon"><?= render_icon('close', 16) ?></span><div><p class="cert-result-title"><?= e(t('ระบบเข้าสู่ระบบยังไม่พร้อม', 'Sign-in is temporarily unavailable')) ?></p><p class="cert-result-desc"><?= e(t('กรุณาลองใหม่ภายหลัง หรือติดต่อผู้ดูแลระบบ', 'Please try again later or contact the site administrator.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'profile_requires_login'): ?>
            <div class="cert-result" role="status"><span class="cert-result-icon"><?= render_icon('people', 16) ?></span><div><p class="cert-result-title"><?= e(t('กรุณาเข้าสู่ระบบก่อน', 'Please sign in first')) ?></p><p class="cert-result-desc"><?= e(t('หน้าโปรไฟล์สำหรับสมาชิกที่เข้าสู่ระบบแล้วเท่านั้น', 'Your profile is available after you sign in.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'checkin_requires_login'): ?>
            <div class="cert-result" role="status"><span class="cert-result-icon"><?= render_icon('star', 16) ?></span><div><p class="cert-result-title"><?= e(t('กรุณาเข้าสู่ระบบเพื่อเช็กอินกิจกรรม', 'Sign in to check in to the activity')) ?></p><p class="cert-result-desc"><?= e(t('หลังเข้าสู่ระบบแล้ว ระบบจะบันทึกการเข้าร่วมกิจกรรมให้โดยอัตโนมัติ', 'Once signed in, your activity check-in will be recorded automatically.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'session_expired'): ?>
            <div class="cert-result" role="status"><span class="cert-result-icon"><?= render_icon('close', 16) ?></span><div><p class="cert-result-title"><?= e(t('หมดเวลาเข้าสู่ระบบ', 'Session expired')) ?></p><p class="cert-result-desc"><?= e(t('ระบบออกจากระบบให้อัตโนมัติเนื่องจากไม่มีการใช้งานครบ 10 นาที โปรดเข้าสู่ระบบอีกครั้ง', 'You were signed out after 10 minutes of inactivity. Please sign in again.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'signed_out'): ?>
            <div class="cert-result cert-result-in" role="status"><span class="cert-result-icon"><?= render_icon('people', 16) ?></span><div><p class="cert-result-title"><?= e(t('ออกจากระบบแล้ว', 'You are signed out.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'oauth_cancelled'): ?>
            <div class="cert-result" role="status"><span class="cert-result-icon"><?= render_icon('close', 16) ?></span><div><p class="cert-result-title"><?= e(t('ยกเลิกการเข้าสู่ระบบ', 'Sign-in cancelled')) ?></p><p class="cert-result-desc"><?= e(t('คุณสามารถลองอีกครั้งหรือเลือกช่องทางอื่นได้', 'You can try again or choose another sign-in method.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'oauth_account_missing'): ?>
            <div class="cert-result" role="alert"><span class="cert-result-icon"><?= render_icon('close', 16) ?></span><div><p class="cert-result-title"><?= e(t('ยังไม่พบบัญชีที่ลงทะเบียน', 'No registered account found')) ?></p><p class="cert-result-desc"><?= e(t('โปรดลงทะเบียนด้วย Google ก่อน ระบบจะไม่สร้างหรือผูกบัญชีโดยอัตโนมัติจากอีเมล', 'Register with Google first. Accounts are not created or linked automatically by email.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'oauth_invalid'): ?>
            <div class="cert-result" role="alert"><span class="cert-result-icon"><?= render_icon('close', 16) ?></span><div><p class="cert-result-title"><?= e(t('ตรวจสอบการเข้าสู่ระบบไม่ผ่าน', 'Sign-in verification failed')) ?></p><p class="cert-result-desc"><?= e(t('คำขอหมดอายุหรือไม่ตรงกัน กรุณาเริ่มเข้าสู่ระบบใหม่', 'The sign-in request expired or did not match. Please start again.')) ?></p></div></div>
          <?php elseif ($loginMessage === 'oauth_unavailable'): ?>
            <div class="cert-result" role="alert"><span class="cert-result-icon"><?= render_icon('close', 16) ?></span><div><p class="cert-result-title"><?= e(t('เชื่อมต่อผู้ให้บริการไม่สำเร็จ', 'Provider sign-in unavailable')) ?></p><p class="cert-result-desc"><?= e(t('โปรดลองอีกครั้งภายหลัง หรือติดต่อผู้ดูแลระบบเพื่อตรวจการตั้งค่า OAuth', 'Please try again later or ask the site administrator to check the OAuth configuration.')) ?></p></div></div>
          <?php endif; ?>
        </div>
        <div class="service-card-actions">
          <button type="submit" class="service-login-submit"><span><?= e(t('เข้าสู่ระบบ', 'Sign in')) ?></span><span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span></button>
          <p class="service-login-alt-row"><?= e(t('ยังไม่มีบัญชี?', "Don't have an account?")) ?> <a href="<?= e(page_url('register')) ?>" class="service-login-alt"><?= e(t('ลงทะเบียนที่นี่', 'Register here')) ?></a></p>
        </div>
      </form>
      <div class="service-oauth-section">
        <div class="service-oauth-divider"><span><?= e(t('หรือเข้าสู่ระบบด้วย', 'Or sign in with')) ?></span></div>
        <div class="service-oauth-buttons">
          <?php foreach (['google' => 'Google'] as $provider => $providerName): ?>
            <form action="<?= e(page_url('login')) ?>" method="post" class="service-oauth-form">
              <?= csrf_field() ?>
              <input type="hidden" name="member_action" value="oauth">
              <input type="hidden" name="provider" value="<?= e($provider) ?>">
              <button type="submit" class="service-oauth-button" <?= $oauthReady[$provider] ? '' : 'disabled aria-describedby="service-oauth-note"' ?>>
                <span class="service-oauth-mark" aria-hidden="true"><?= e($provider === 'google' ? 'G' : 'M') ?></span>
                <span><?= e(t('เข้าสู่ระบบด้วย ', 'Continue with ') . $providerName) ?></span>
              </button>
            </form>
          <?php endforeach; ?>
        </div>
        <?php if (!$oauthReady['google']): ?>
          <p id="service-oauth-note" class="service-oauth-note" role="note"><?= e(pt('login_google_off')) ?></p>
        <?php endif; ?>
      </div>
      <div class="cert-status-note" role="note"><span class="cert-status-icon" aria-hidden="true"><?= render_icon('people', 16) ?></span><p><strong><?= e(pt('login_note_title')) ?></strong><span><?= e(pt('login_note')) ?></span></p></div>
  <?php else: ?>
    <form action="index.php" method="get" class="service-cert-form" data-cert-search>
      <input type="hidden" name="page" value="certificates">
      <?php if ($isEn): ?><input type="hidden" name="lang" value="en"><?php endif; ?>
      <label class="text-royal-ink grid gap-2 text-sm font-bold">
        <?= e(t('ชื่อ–นามสกุล', 'First or last name')) ?>
        <input name="name" required value="<?= e($certName) ?>" autocomplete="name" placeholder="<?= e(t('พิมพ์ชื่อหรือนามสกุล', 'Enter a first or last name')) ?>" class="<?= FIELD_CLASS ?>">
      </label>
      <button type="submit" class="btn-soft btn-gold min-h-[48px] rounded-[20px] px-6 py-3 text-sm">
        <?= render_icon('search', 18) ?>
        <?= e(t('ค้นหาใบประกาศนียบัตร', 'Find certificate')) ?>
      </button>
    </form>
    <div data-cert-result aria-live="polite">
    <?php if ($certName !== ''): ?>
      <div class="cert-result" role="status">
        <span class="cert-result-icon"><?= render_icon('search', 16) ?></span>
        <div>
          <p class="cert-result-title"><?= e(t('ยังไม่พบใบประกาศนียบัตรสำหรับ', 'No certificate found yet for')) ?> <span class="cert-result-name">“<?= e($certName) ?>”</span></p>
          <p class="cert-result-desc"><?= e(pt('cert_none')) ?></p>
        </div>
      </div>
    <?php endif; ?>
    </div>
    <div class="cert-status-note" role="note">
      <span class="cert-status-icon" aria-hidden="true"><?= render_icon('cal', 16) ?></span>
      <p>
        <strong><?= e(pt('cert_note_title')) ?></strong>
        <span><?= e(pt('cert_note')) ?></span>
      </p>
    </div>
  <?php endif; ?>
</div>
<aside class="service-aside">
  <p class="kicker-gold service-aside-kicker"><?= e(t("ขั้นตอนการใช้งาน", "How it works")) ?></p>
  <h2 class="service-aside-title"><?= e($isLogin ? pt('login_steps_title') : pt('cert_steps_title')) ?></h2>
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
    <p><?= e($isLogin ? pt('login_help') : pt('cert_help')) ?></p>
  </div>
</aside>
</div>
<?php if (!$isLogin): ?>
<script defer src="<?= e(asset_url('assets/js/cert-search.js')) ?>"></script>
<?php else: ?>
<script defer src="<?= e(asset_url('assets/js/login-form.js')) ?>"></script>
<script defer src="<?= e(asset_url('assets/js/password-toggle.js')) ?>"></script>
<?php endif; ?>
<?php
echo render_page_end();
