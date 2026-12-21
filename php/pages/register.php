<?php
declare(strict_types=1);

echo render_page_start(
    'register',
    t('โครงร่างประเภทการลงทะเบียน (รอใส่ข้อมูลและลิงก์จริง)', 'Registration types layout (pending official links).')
);
echo render_registration_grid();
echo render_page_end();
