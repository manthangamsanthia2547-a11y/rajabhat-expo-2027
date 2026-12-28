<?php
declare(strict_types=1);

/**
 * แก้ไขหน้าเว็บ: เลือกหน้าเว็บก่อน แล้วเห็นทุกอย่างที่แก้ได้ของหน้านั้นในที่เดียว
 * (รายการที่หน้านั้นดึงมาแสดง + ข้อความบนหน้า จาก lib/page_texts.php)
 */

/**
 * หน้า => ลิงก์ไปเมนูที่เก็บข้อมูลของหน้านั้น
 * [ชนิด, คีย์, ป้ายกำกับ] · ชนิด list = เมนูข้อมูล ("คีย์:ประเภท" = กรองประเภท) | settings = หมวดในตั้งค่าเว็บไซต์ | page = หน้าอื่นของแอดมิน
 */
const ADMIN_PAGE_LINKS = [
    'home'          => [['list', 'banners', 'แบนเนอร์'], ['list', 'highlights', 'ไฮไลต์'], ['list', 'news', 'ข่าวสาร'], ['list', 'registrations', 'ประเภทการลงทะเบียน'], ['list', 'stats', 'ตัวเลขสถิติ'], ['settings', 'venue', 'สถานที่จัดงาน']],
    'about'         => [],   // เติมจากทุกส่วนของเมนู "เกี่ยวกับงาน"
    'schedule'      => [['list', 'events:schedule', 'รายการกำหนดการ'], ['settings', 'event', 'วันจัดงาน']],
    'exhibition'    => [['list', 'events:exhibition', 'โปสเตอร์และข้อมูลนิทรรศการ'], ['settings', 'event', 'วันจัดงาน'], ['settings', 'footer', 'ลิงก์แผนผังบูธ']],
    'conference'    => [['list', 'events:conference', 'รายการประชุมเสวนา']],
    'speakers'      => [['list', 'speakers', 'รายชื่อวิทยากร']],
    'documents'     => [['list', 'documents', 'เอกสารดาวน์โหลด']],
    'news'          => [['list', 'news', 'ข่าวทั้งหมด'], ['list', 'categories', 'หมวดหมู่ข่าว']],
    'statistics'    => [['list', 'stats', 'ตัวเลขสถิติ'], ['list', 'statgroups', 'กราฟสถิติ']],
    'register'      => [['list', 'registrations', 'ประเภทการลงทะเบียน'], ['page', 'members', 'สมาชิกที่ลงทะเบียน']],
    'register-start' => [['settings', 'privacy', 'ประกาศความเป็นส่วนตัว']],
    'login'         => [['page', 'members', 'สมาชิกที่ลงทะเบียน']],
    'certificates'  => [['page', 'checkins', 'เช็กอินกิจกรรม']],
    'contact'       => [['settings', 'contact', 'เบอร์โทร อีเมล และเวลาทำการ'], ['settings', 'venue', 'สถานที่หลัก'], ['list', 'about:venue', 'เวลาเปิดแต่ละพื้นที่'], ['page', 'messages', 'ข้อความที่ส่งเข้ามา']],
    'common'        => [['list', 'menu', 'เมนูเว็บไซต์ (ชื่อหน้า)'], ['list', 'channels', 'QR ช่องทางติดต่อ'], ['settings', 'event', 'ชื่องานและวันจัดงาน'], ['settings', 'contact', 'ข้อมูลติดต่อ'], ['settings', 'footer', 'ส่วนท้ายเว็บไซต์'], ['settings', 'mascot', 'รูปมาสคอต']],
];

/** การ์ดเลือกหน้า */
function admin_page_tiles(): string
{
    $h = '<ul class="ptiles">';
    foreach (PAGE_TEXTS as $p => $def) {
        $h .= '<li><a href="' . e(a_url(['a' => 'page', 'p' => $p])) . '">' . ui_icon($def['icon'], 22) . '<span>' . e($def['label']) . '</span></a></li>';
    }
    return $h . '</ul>';
}

/** ลิงก์ไปยังข้อมูลของหน้า */
function admin_page_links(string $page): string
{
    $links = ADMIN_PAGE_LINKS[$page] ?? [];
    if ($page === 'about') {
        foreach (ADMIN_ENTITIES['about']['type_options'] as $type => $label) {
            $links[] = ['list', 'about:' . $type, $label];
        }
    }
    $h = '';
    foreach ($links as [$kind, $key, $label]) {
        $n = null;
        if ($kind === 'list') {
            [$ent, $type] = explode(':', $key) + [1 => ''];
            $def = ADMIN_ENTITIES[$ent];
            $icon = $def['icon'];
            $href = a_url(array_filter(['a' => 'list', 'e' => $ent, 'tp' => $type]));
            $col = $type !== '' ? $def['type_field'] : (isset($def['type']) ? 'type' : '');
            $n = (int) db_value("SELECT COUNT(*) FROM {$def['table']}" . ($col !== '' ? " WHERE $col = ?" : ''), $col !== '' ? [$type !== '' ? $type : $def['type']] : []);
        } elseif ($kind === 'settings') {
            [$icon, $href] = ['gear', a_url(['a' => 'settings']) . '#' . $key];
        } else {
            [$icon, $href] = ['users', a_url(['a' => $key])];
        }
        $h .= '<li><a href="' . e($href) . '">' . ui_icon($icon, 20) . '<span>' . e($label) . '</span>' . ($n !== null ? '<b>' . number_format($n) . '</b>' : '') . '</a></li>';
    }
    return $h !== '' ? '<ul class="plinks">' . $h . '</ul>' : '';
}

function admin_pages_index(string $user): never
{
    admin_layout_start('แก้ไขหน้าเว็บ', $user, 'pages');
    echo '<section class="panel">' . ui_band('edit', 'แก้ไขหน้าเว็บ', 'เลือกหน้าที่ต้องการแก้ แล้วจะเห็นทุกอย่างที่แก้ได้ของหน้านั้น') . '<div class="pad">' . admin_page_tiles() . '</div></section>';
    admin_layout_end();
    exit;
}

function admin_page_edit(string $page, string $user): never
{
    $def = PAGE_TEXTS[$page] ?? a_redirect(['a' => 'pages']);
    $view = '../index.php' . ($def['url'] !== '' ? '?page=' . $def['url'] : '') . ($page === 'register-start' ? '&type=0' : '');
    admin_layout_start('แก้ไข: ' . $def['label'], $user, 'pages');
    echo '<section class="panel">' . ui_band($def['icon'], $def['label'], 'ทุกอย่างที่แก้ได้ของหน้านี้',
        '<a class="btn soft" href="' . e(a_url(['a' => 'pages'])) . '">เลือกหน้าอื่น</a> <a class="btn gold" href="' . e($view) . '" target="_blank" rel="noopener">' . ui_icon('external', 16) . 'ดูหน้าเว็บ</a>');
    $links = admin_page_links($page);
    if ($links !== '') {
        echo '<div class="pad"><h2 class="psub">รายการและรูปในหน้านี้</h2>' . $links . '</div>';
    }
    echo '</section>';

    if ($def['fields'] !== []) {
        echo '<form method="post" class="form ptexts" action="' . e(a_url(['a' => 'texts_save', 'p' => $page])) . '">' . csrf_field()
            . '<section class="panel"><div class="pad"><h2 class="psub">ข้อความในหน้านี้</h2>'
            . '<p class="hint">ลบข้อความแล้วบันทึก = กลับไปใช้ข้อความเดิม · ช่องอังกฤษเว้นว่าง = แสดงภาษาไทย</p>';
        foreach ($def['fields'] as $key => [$label, $type, $canHide]) {
            [$th, $en] = page_text_pair($key);
            echo '<div class="frow"><label for="t_' . e($key) . '">' . e($label) . '</label><div class="ltrio">';
            foreach (['' => ['ไทย', $th], '_en' => ['EN', $en]] as $suf => [$badge, $v]) {
                $attr = ' name="' . e($key . $suf) . '" maxlength="' . page_text_max($type) . '"' . ($suf === '' ? ' id="t_' . e($key) . '"' : ' aria-label="' . e($label) . ' (อังกฤษ)" lang="en"');
                echo '<div class="lt"><span class="lt-b">' . $badge . '</span>'
                    . ($type === 'textarea' ? '<textarea rows="3"' . $attr . '>' . e($v) . '</textarea>' : '<input' . $attr . ' value="' . e($v) . '">') . '</div>';
            }
            echo '</div>' . ($canHide ? '<small class="hint">ช่องนี้เว้นว่าง = ไม่แสดงบนหน้าเว็บ</small>' : '') . '</div>';
        }
        echo '</div></section><div class="actions sticky-actions"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึกข้อความ</button></div></form>';
    }
    admin_layout_end();
    exit;
}

/** POST a=texts_save (ตรวจ CSRF แล้วใน index.php) */
function admin_page_texts_save(string $page): never
{
    if (!isset(PAGE_TEXTS[$page])) {
        a_redirect(['a' => 'pages']);
    }
    try {
        $before = settings_stored();
        $changed = page_texts_save($page, $_POST);
        if ($changed !== []) {
            audit_log('update', 'settings', null, 'ข้อความหน้า ' . PAGE_TEXTS[$page]['label'], $before, implode(', ', $changed));
        }
        flash_set('ok', $changed !== [] ? 'บันทึกแล้ว ' . count($changed) . ' ช่อง' : 'ไม่มีข้อความที่เปลี่ยน');
    } catch (Throwable $e) {
        error_log('[expo-admin] texts: ' . $e->getMessage());
        flash_set('error', 'บันทึกไม่สำเร็จ กรุณาลองใหม่');
    }
    a_redirect(['a' => 'page', 'p' => $page]);
}
