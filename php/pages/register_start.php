<?php
declare(strict_types=1);

$cardIndex = query_int('type', -1);
$cardTypes = registration_card_types();
if (!array_key_exists($cardIndex, $cardTypes)) {
    $cardIndex = -1;
}
$notice = $_SESSION['registration_notice'] ?? null;
unset($_SESSION['registration_notice']);
$noticeText = is_array($notice) && is_string($notice[1] ?? null) ? $notice[1] : '';
$policy = registration_policy_text();
$policyHash = registration_policy_hash();
$googleReady = registration_oauth_ready('google');
$microsoftReady = registration_oauth_ready('microsoft');
$dbReady = db() !== null;
?>
<section class="page-header-banner page-header-register bg-royal-band thai-lattice-royal relative overflow-hidden text-white">
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> page-header-content pt-8 pb-10 sm:pt-10 sm:pb-12">
    <nav aria-label="<?= e(t('เส้นทางหน้า', 'Breadcrumb')) ?>" class="flex flex-wrap items-center gap-2 text-sm">
      <a href="<?= e(page_url('')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('หน้าแรก', 'Home')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <a href="<?= e(page_url('register')) ?>" class="footer-link inline-flex min-h-11 items-center"><?= e(t('ลงทะเบียน', 'Register')) ?></a>
      <span class="text-gold-soft"><?= render_icon('right', 13) ?></span>
      <span class="font-medium text-white"><?= e(t('เลือกวิธีลงทะเบียน', 'Choose a registration method')) ?></span>
    </nav>
    <p class="text-gold-soft mb-2 flex items-center gap-2 text-sm font-bold tracking-widest uppercase"><?= render_diamond(15) ?>REGISTRATION</p>
    <h1 class="leading-tight font-extrabold text-white"><?= e(t('เลือกวิธีลงทะเบียน', 'Choose how to register')) ?></h1>
    <p class="text-pearl-soft mt-3 max-w-2xl text-base leading-relaxed"><?= e($cardIndex >= 0 ? registration_type_label($cardTypes[$cardIndex]) : t('ตรวจสอบนโยบายความเป็นส่วนตัวก่อนเริ่มสมัคร', 'Review the privacy notice before you begin.')) ?></p>
  </div>
</section>
<div class="inner-page-surface">
  <?= render_silk_wave_bg() ?>
  <?= render_kanok_diagonal('gold') ?>
  <div class="<?= WRAP_CLASS ?> relative z-10 py-10 lg:py-13">
    <?php if ($noticeText !== ''): ?><div class="reg-form-alert mb-5" role="alert"><?= e($noticeText) ?></div><?php endif; ?>

    <?php if ($cardIndex < 0): ?>
      <section class="reg-form-card">
        <div class="reg-form-head">
          <span class="reg-form-head-icon"><?= render_icon('people', 22) ?></span>
          <div>
            <h2 class="reg-form-title"><?= e(t('กรุณาเลือกประเภทการเข้าร่วมก่อน', 'Choose a participation type first')) ?></h2>
            <p class="reg-form-sub"><?= e(t('กลับไปเลือกประเภทการลงทะเบียนที่ต้องการ', 'Return to the registration page and choose a registration type.')) ?></p>
          </div>
        </div>
        <div class="p-6 sm:p-8"><a href="<?= e(page_url('register')) ?>" class="service-login-submit"><?= e(t('กลับไปเลือกประเภท', 'Choose a type')) ?><span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span></a></div>
      </section>
    <?php else: ?>
      <section class="reg-form-card reg-start-card">
        <header class="reg-form-head">
          <span class="reg-form-head-icon"><?= render_icon('file', 22) ?></span>
          <div>
            <h2 class="reg-form-title"><?= e(t('อ่านประกาศก่อนลงทะเบียน', 'Review the privacy notice')) ?></h2>
            <p class="reg-form-sub"><?= e(t('ประเภทที่เลือก:', 'Selected participation type:')) ?> <?= e(registration_type_label($cardTypes[$cardIndex])) ?></p>
          </div>
        </header>

        <?php if (!$dbReady): ?>
          <div class="reg-form-alert reg-start-alert" role="alert"><?= e(t('ระบบจัดเก็บข้อมูลยังไม่พร้อม จึงยังไม่สามารถลงทะเบียนได้ กรุณาติดต่อผู้ดูแลระบบ', 'Registration storage is unavailable. Please contact the site administrator.')) ?></div>
        <?php endif; ?>

        <div class="reg-start-policy">
          <div class="reg-start-section-title">
            <span class="reg-start-section-icon"><?= render_icon('file', 18) ?></span>
            <h3><?= e(t('ประกาศความเป็นส่วนตัวสำหรับการลงทะเบียน', 'Registration privacy notice')) ?></h3>
          </div>
          <div class="reg-start-policy-copy" tabindex="0" aria-label="<?= e(t('ข้อความประกาศความเป็นส่วนตัว', 'Privacy notice text')) ?>"><?= e($policy) ?></div>
          <p class="reg-start-policy-note"><?= e(t('โปรดอ่านประกาศฉบับนี้ก่อนเลือกวิธีลงทะเบียน เนื้อหาแก้ไขได้โดยผู้ดูแลระบบ', 'Please read this notice before choosing a registration method. The administrator can edit its contents.')) ?></p>
        </div>

        <form action="<?= e(page_url('register-start')) ?>" method="post" class="reg-choice-form">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="<?= $cardIndex ?>">
          <input type="hidden" name="lang" value="<?= e(in_array(content_lang(), ['en', 'zh'], true) ? content_lang() : '') ?>">
          <input type="hidden" name="policy_hash" value="<?= e($policyHash) ?>">

          <label class="reg-policy-ack">
            <input type="checkbox" name="ack_privacy" value="1" required>
            <span><?= e(t('ข้าพเจ้าได้อ่านและรับทราบประกาศความเป็นส่วนตัวสำหรับการลงทะเบียนแล้ว', 'I have read and acknowledge the registration privacy notice.')) ?> <b class="service-req">*</b></span>
          </label>

          <section class="reg-provider-panel" aria-labelledby="reg-provider-title">
            <div class="reg-start-section-title reg-provider-heading">
              <span class="reg-start-section-icon"><?= render_icon('people', 18) ?></span>
              <div>
                <h3 id="reg-provider-title"><?= e(t('สมัครด้วยบัญชีผู้ให้บริการ', 'Continue with a provider account')) ?></h3>
                <p><?= e(t('เลือก Google หรือ Microsoft', 'Choose Google or Microsoft')) ?></p>
              </div>
            </div>
            <div class="reg-provider-list">
              <button type="submit" name="method" value="google" class="reg-provider-button"<?= ($googleReady && $dbReady) ? '' : ' disabled aria-disabled="true"' ?>>
                <span class="reg-provider-brand" aria-hidden="true">
                  <svg viewBox="0 0 48 48" role="img" focusable="false"><path fill="#FFC107" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.2H24v7.9h11a9.5 9.5 0 0 1-4.1 6.2v5.1h6.7c3.9-3.6 6-8.8 6-15Z"/><path fill="#FF3D00" d="M24 44c5.5 0 10.1-1.8 13.5-4.8l-6.7-5.1c-1.9 1.3-4.2 2.1-6.8 2.1-5.2 0-9.6-3.5-11.2-8.1H5.9v5.2A20 20 0 0 0 24 44Z"/><path fill="#4CAF50" d="M12.8 28.1a12 12 0 0 1 0-8.2v-5.2H5.9a20 20 0 0 0 0 18.6l6.9-5.2Z"/><path fill="#1976D2" d="M24 11.8c3 0 5.7 1 7.8 3.1l5.9-5.9C34.1 5.7 29.5 4 24 4A20 20 0 0 0 5.9 14.7l6.9 5.2c1.6-4.6 6-8.1 11.2-8.1Z"/></svg>
                </span>
                <span class="reg-provider-copy"><strong><?= e(t('สมัครด้วย Google', 'Sign up with Google')) ?></strong><small><?= e(t('ใช้ข้อมูลโปรไฟล์ที่มีเพื่อช่วยกรอกแบบฟอร์ม', 'Use available profile details to prefill the form')) ?></small></span>
                <span class="reg-provider-arrow" aria-hidden="true"><?= render_icon('arrow', 18) ?></span>
              </button>
              <button type="submit" name="method" value="microsoft" class="reg-provider-button"<?= ($microsoftReady && $dbReady) ? '' : ' disabled aria-disabled="true"' ?>>
                <span class="reg-provider-brand" aria-hidden="true">
                  <svg viewBox="0 0 24 24" role="img" focusable="false"><path fill="#F25022" d="M1 1h10v10H1z"/><path fill="#7FBA00" d="M13 1h10v10H13z"/><path fill="#00A4EF" d="M1 13h10v10H1z"/><path fill="#FFB900" d="M13 13h10v10H13z"/></svg>
                </span>
                <span class="reg-provider-copy"><strong><?= e(t('สมัครด้วย Microsoft', 'Sign up with Microsoft')) ?></strong><small><?= e(t('ใช้ข้อมูลโปรไฟล์ที่มีเพื่อช่วยกรอกแบบฟอร์ม', 'Use available profile details to prefill the form')) ?></small></span>
                <span class="reg-provider-arrow" aria-hidden="true"><?= render_icon('arrow', 18) ?></span>
              </button>
            </div>
            <?php if (!$googleReady || !$microsoftReady): ?>
              <p class="reg-provider-hint" role="note"><?= e(t('Google/Microsoft จะเปิดใช้งานเมื่อผู้ดูแลตั้งค่า OAuth Client ID, Client Secret และ Callback URL ของเว็บไซต์นี้แล้ว', 'Google/Microsoft sign-up will be enabled after the administrator configures the OAuth client credentials and callback URLs for this site.')) ?></p>
            <?php endif; ?>
          </section>

          <div class="reg-choice-divider"><span><?= e(t('หรือสมัครโดยใช้อีเมล', 'OR CREATE AN ACCOUNT')) ?></span></div>

          <section class="reg-create-panel" aria-labelledby="reg-create-title">
            <div class="reg-create-copy">
              <span class="reg-create-icon"><?= render_icon('file', 19) ?></span>
              <div>
                <h3 id="reg-create-title"><?= e(t('สร้างบัญชีด้วยตนเอง', 'Create an account')) ?></h3>
                <p><?= e(t('กรอกข้อมูลด้วยตนเองและตั้งรหัสผ่านในขั้นตอนถัดไป', 'Enter your details and set a password on the next step')) ?></p>
              </div>
            </div>
            <button type="submit" name="method" value="create" class="reg-create-button"<?= $dbReady ? '' : ' disabled aria-disabled="true"' ?>>
              <span><?= e(t('สร้างบัญชี', 'Create account')) ?></span><span aria-hidden="true"><?= render_icon('arrow', 17) ?></span>
            </button>
          </section>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>
