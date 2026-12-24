<?php
declare(strict_types=1);

$flow = registration_flow();
$cardIndex = is_array($flow) && isset($flow['card_index']) ? (int) $flow['card_index'] : 1;
?>
<section class="page-header-banner page-header-register bg-royal-band thai-lattice-royal relative overflow-hidden text-white">
  <?= render_kanok_corners('gold', true) ?>
  <div class="<?= WRAP_CLASS ?> page-header-content pt-8 pb-10 sm:pt-10 sm:pb-12">
    <p class="text-gold-soft mb-2 flex items-center gap-2 text-sm font-bold tracking-widest uppercase"><?= render_diamond(15) ?>REGISTRATION</p>
    <h1 class="leading-tight font-extrabold text-white"><?= e(t('ไม่สามารถดำเนินการยืนยันตัวตนได้', 'Unable to complete sign-in')) ?></h1>
    <p class="text-pearl-soft mt-3 max-w-2xl text-base leading-relaxed"><?= e(t('กรุณากลับไปเลือกวิธีลงทะเบียนและเริ่มขั้นตอนใหม่', 'Return to registration and start again.')) ?></p>
    <a href="<?= e(page_url('register-start', ['type' => (string) $cardIndex])) ?>" class="service-login-submit mt-5"><?= e(t('กลับไปเลือกวิธีลงทะเบียน', 'Back to registration methods')) ?> <span class="service-login-submit-icon"><?= render_icon('arrow', 16) ?></span></a>
  </div>
</section>
