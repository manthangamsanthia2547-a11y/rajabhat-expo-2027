<?php
declare(strict_types=1);

$heads = [t('ชื่อ', 'Name'), t('ใช้ทำอะไร', 'Purpose'), t('เก็บไว้นาน', 'Kept for')];
$groups = [
    'necessary' => [
        t('คุกกี้ที่จำเป็น', 'Necessary cookies'),
        t('ทำให้เว็บไซต์ทำงานได้และปลอดภัย จึงปิดไม่ได้', 'These keep the site working and secure, so they cannot be turned off.'),
    ],
    'analytics' => [
        t('คุกกี้วิเคราะห์', 'Analytics cookies'),
        t('ใช้เมื่อคุณกดยอมรับเท่านั้น ถ้าปฏิเสธ เว็บจะไม่ตั้งคุกกี้นี้ และลบของเดิมออกเมื่อคุณเปิดหน้าถัดไป', 'Used only if you accept. If you reject, we do not set this cookie, and any existing one is removed when you open the next page.'),
    ],
];
echo render_page_start(
    'cookie-policy',
    t('เว็บนี้เก็บอะไร และคุณเลือกอะไรได้บ้าง', 'What we store and what you can choose.'),
    [t('นโยบายคุกกี้', 'Cookie Policy'), 'Cookie Policy']
);
?>
<article class="ck-policy">
  <section>
    <h2><?= e(t('คุกกี้คืออะไร', 'What cookies are')) ?></h2>
    <p><?= e(t('คุกกี้คือข้อมูลขนาดเล็กที่เว็บไซต์เก็บไว้ในเบราว์เซอร์ เพื่อจำสิ่งที่จำเป็นระหว่างการใช้งาน เว็บไซต์นี้ไม่ใช้คุกกี้โฆษณา', 'Cookies are small pieces of data a website stores in your browser to remember things while you use it. This website does not use advertising cookies.')) ?></p>
  </section>
  <?php foreach (consent_storage_list() as $key => $rows): ?>
  <section>
    <h2><?= e($groups[$key][0]) ?></h2>
    <p><?= e($groups[$key][1]) ?></p>
    <table>
      <thead><tr><?php foreach ($heads as $h): ?><th scope="col"><?= e($h) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach ($rows as [$name, $purpose, $kept]): ?>
        <tr><th scope="row"><code><?= e($name) ?></code></th><td data-h="<?= e($heads[1]) ?>"><?= e($purpose) ?></td><td data-h="<?= e($heads[2]) ?>"><?= e($kept) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php endforeach; ?>
  <section>
    <h2><?= e(t('การนับผู้เข้าชมโดยไม่ใช้คุกกี้', 'Visitor counts without cookies')) ?></h2>
    <p><?= e(t('เว็บนับจำนวนครั้งที่เปิดแต่ละหน้าเป็นยอดรวมรายวัน ไม่เก็บหมายเลข IP และไม่ระบุว่าใครเป็นผู้เปิด', 'We count how many times each page is opened as a daily total. No IP address is kept with it and it does not identify you.')) ?></p>
  </section>
  <section>
    <h2><?= e(t('บริการภายนอก', 'Other services')) ?></h2>
    <p><?= e(t('เว็บโหลดแบบอักษรจาก Google Fonts และถ้าคุณเลือกเข้าสู่ระบบด้วย Google จะไปที่หน้าของ Google ซึ่งใช้คุกกี้ตามนโยบายของ Google เอง', 'The site loads fonts from Google Fonts. If you choose to sign in with Google, you go to Google’s own page, which uses cookies under Google’s policy.')) ?></p>
  </section>
  <section>
    <h2><?= e(t('เปลี่ยนตัวเลือกของคุณ', 'Change your choice')) ?></h2>
    <p><?= e(t('เปลี่ยนได้ทุกเมื่อจากปุ่มนี้หรือลิงก์ "ตั้งค่าคุกกี้" ท้ายเว็บ หรือลบคุกกี้จากการตั้งค่าของเบราว์เซอร์', 'Use this button or the “Cookie settings” link in the footer at any time, or delete cookies in your browser settings.')) ?></p>
    <button type="button" class="ck-btn" data-cookie-settings hidden><?= e(t('ตั้งค่าคุกกี้', 'Cookie settings')) ?></button>
    <p><?= e(t('มีคำถาม?', 'Questions?')) ?> <a href="<?= e(page_url('contact')) ?>"><?= e(t('ติดต่อทีมงาน', 'Contact the team')) ?></a></p>
  </section>
</article>
<?= render_page_end() ?>
