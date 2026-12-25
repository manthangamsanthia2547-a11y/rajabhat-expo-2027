<?php
declare(strict_types=1);
// แถบคุกกี้: ซ่อนไว้ก่อน assets/js/cookie-consent.js เป็นตัวเปิด (ถ้าปิด JS จะไม่มีการใช้คุกกี้วิเคราะห์เลย)
?>
  <section id="cookie-bar" class="ck-bar" aria-labelledby="ck-title" tabindex="-1" hidden>
    <div class="ck-in">
      <div class="ck-text">
        <h2 id="ck-title"><?= e(t('เว็บไซต์นี้ใช้คุกกี้', 'This website uses cookies')) ?></h2>
        <p><?= e(t('เราใช้คุกกี้ที่จำเป็นเพื่อให้เว็บทำงานได้ และขอใช้คุกกี้วิเคราะห์เพื่อนับยอดเข้าชมข่าว คุณเปลี่ยนใจได้ทุกเมื่อที่ท้ายเว็บ', 'We use necessary cookies to make the site work and, with your permission, an analytics cookie to count news views. You can change your choice at any time from the footer.')) ?>
          <a href="<?= e(page_url('cookie-policy')) ?>"><?= e(t('นโยบายคุกกี้', 'Cookie policy')) ?></a></p>
      </div>
      <div class="ck-panel" id="ck-panel" hidden>
        <div class="ck-row">
          <div><strong><?= e(t('คุกกี้ที่จำเป็น', 'Necessary cookies')) ?></strong>
            <p><?= e(t('ใช้กับการลงทะเบียน เข้าสู่ระบบ และความปลอดภัย ปิดไม่ได้', 'For registration, sign-in and security. Always on.')) ?></p></div>
          <span class="ck-always"><?= e(t('เปิดตลอด', 'Always on')) ?></span>
        </div>
        <label class="ck-row" for="ck-analytics">
          <span><strong><?= e(t('คุกกี้วิเคราะห์', 'Analytics cookies')) ?></strong>
            <span class="ck-desc"><?= e(t('ช่วยนับยอดเข้าชมข่าวโดยไม่นับซ้ำ', 'Counts news views without counting you twice.')) ?></span></span>
          <input type="checkbox" role="switch" id="ck-analytics" class="ck-switch">
        </label>
      </div>
      <div class="ck-btns">
        <button type="button" class="ck-btn" data-ck="all"><?= e(t('ยอมรับทั้งหมด', 'Accept all')) ?></button>
        <button type="button" class="ck-btn" data-ck="none"><?= e(t('ปฏิเสธ', 'Reject')) ?></button>
        <button type="button" class="ck-btn ck-line" data-ck="settings" aria-expanded="false" aria-controls="ck-panel"><?= e(t('ตั้งค่า', 'Settings')) ?></button>
        <button type="button" class="ck-btn ck-line" data-ck="save" hidden><?= e(t('บันทึกตัวเลือก', 'Save choices')) ?></button>
      </div>
    </div>
  </section>
