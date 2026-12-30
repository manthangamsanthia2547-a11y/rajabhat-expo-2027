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
    'home'          => [['list', 'banners', 'แบนเนอร์'], ['list', 'highlights', 'ไฮไลต์'], ['list', 'videos', 'วิดีโอ'], ['list', 'news', 'ข่าวสาร'], ['list', 'registrations', 'ประเภทการลงทะเบียน'], ['list', 'stats', 'ตัวเลขสถิติ'], ['settings', 'venue', 'สถานที่จัดงาน']],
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
    'common'        => [['list', 'menu', 'เมนูเว็บไซต์ (ชื่อหน้า)'], ['list', 'channels', 'QR ช่องทางติดต่อ'], ['settings', 'event', 'ชื่องานและวันจัดงาน'], ['settings', 'contact', 'ข้อมูลติดต่อ'], ['settings', 'footer', 'ส่วนท้ายเว็บไซต์'], ['settings', 'mascot', 'มาสคอต']],
];

/** หน้าที่แก้บ่อย แสดงไว้ก่อน · หน้าที่เหลืออยู่ใน "หน้าอื่น ๆ" */
const ADMIN_MAIN_PAGES = ['home', 'about', 'schedule', 'exhibition', 'conference', 'speakers', 'news', 'documents'];

/** บอกสั้น ๆ ว่าหน้านั้นแก้อะไรได้บ้าง */
const ADMIN_PAGE_HINTS = [
    'home'           => 'แบนเนอร์สไลด์ ไฮไลต์ ตัวเลขสถิติ',
    'about'          => 'รายละเอียดงาน สถานที่ บูธ ครูของแผ่นดิน',
    'schedule'       => 'วัน เวลา และรายการกิจกรรม',
    'exhibition'     => 'โปสเตอร์และข้อมูลนิทรรศการ',
    'conference'     => 'รายการประชุมและเสวนา',
    'speakers'       => 'รายชื่อและรูปวิทยากร',
    'documents'      => 'ไฟล์ให้ดาวน์โหลด',
    'news'           => 'ข่าวและหมวดหมู่ข่าว',
    'statistics'     => 'ตัวเลขและกราฟ',
    'register'       => 'ประเภทการลงทะเบียน',
    'register-start' => 'ประกาศความเป็นส่วนตัว',
    'login'          => 'ข้อความหน้าเข้าสู่ระบบ',
    'certificates'   => 'ข้อความหน้าเกียรติบัตร',
    'contact'        => 'เบอร์โทร อีเมล เวลาทำการ',
    'cookie-policy'  => 'เนื้อหานโยบายคุกกี้',
    'common'         => 'เมนู ท้ายเว็บ มาสคอต',
];

/** รูปหัวหน้าเว็บที่ใช้อยู่ตอนนี้ */
function admin_page_thumb(string $page): string
{
    if ($page === 'home') {   // หน้าแรกใช้แบนเนอร์สไลด์รูปแรกที่ยังมีไฟล์อยู่
        foreach (db_all('SELECT image FROM banners WHERE published = 1 ORDER BY sort_order, id LIMIT 5') as $r) {
            if (($src = admin_thumb_src((string) $r['image'])) !== '') {
                return $src;
            }
        }
        return '../' . MEDIA['heroBanner'];
    }
    $cover = page_cover($page);
    return '../' . ($cover !== '' ? $cover : PAGE_BANNER_IMAGES[$page]);
}

/** การ์ดเลือกหน้า */
function admin_page_tiles(): string
{
    $main = $more = '';
    foreach (PAGE_TEXTS as $p => $def) {
        $isMain = in_array($p, ADMIN_MAIN_PAGES, true);
        $text = '<span class="pc-t"><b>' . e($def['label']) . '</b><small>' . e(ADMIN_PAGE_HINTS[$p] ?? '') . '</small></span>';
        $tile = '<li><a href="' . e(a_url(['a' => 'page', 'p' => $p])) . '">'
            . ($isMain ? '<img src="' . e(admin_page_thumb($p)) . '" alt="" loading="lazy">' : ui_icon($def['icon'], 24)) . $text . '</a></li>';
        if ($isMain) {
            $main .= $tile;
        } else {
            $more .= $tile;
        }
    }
    return '<h2 class="pc-h">หน้าหลักของเว็บไซต์</h2><ul class="pcards">' . $main . '</ul>'
        . ($more !== '' ? '<h2 class="pc-h">หน้าอื่น ๆ</h2><ul class="pcards small">' . $more . '</ul>' : '');
}

/** ส่วนของหน้าเกี่ยวกับงาน จัดกลุ่มตามลำดับที่เห็นบนเว็บไซต์ */
const ADMIN_ABOUT_GROUPS = [
    'แนะนำงาน'            => ['text', 'head', 'fact'],
    'สถานที่และการเดินทาง'   => ['venue', 'step', 'connect'],
    'หอประชุมและบูธ'       => ['pavilion', 'capacity', 'zone', 'booth', 'special'],
    'เซ็นทรัลและลานย่าโม'   => ['part', 'entrance', 'spot', 'market'],
    'งานวิจัย ครู และกิจกรรม' => ['research', 'example', 'teacher', 'extra'],
];

/** กลุ่ม => [ประเภท => ชื่อ] · ประเภทใหม่ที่ยังไม่ได้จัดกลุ่มไปอยู่ "ส่วนอื่น ๆ" */
function admin_about_groups(): array
{
    // ตัดคำในวงเล็บออก ให้ชื่อสั้น
    $labels = array_map(static fn (string $l): string => trim((string) preg_replace('/\s*\(.*\)$/u', '', $l)), ADMIN_ENTITIES['about']['type_options']);
    $out = [];
    foreach (ADMIN_ABOUT_GROUPS as $heading => $types) {
        $out[$heading] = array_filter(array_replace(array_flip($types), array_intersect_key($labels, array_flip($types))), 'is_string');
        $labels = array_diff_key($labels, $out[$heading]);
    }
    if ($labels !== []) {
        $out['ส่วนอื่น ๆ'] = $labels;
    }
    return array_filter($out);
}

/** กลุ่มของประเภทนี้ @return array{0: string, 1: array<string, string>} [ชื่อกลุ่ม, ประเภทในกลุ่ม] */
function admin_about_group_of(string $type): array
{
    foreach (admin_about_groups() as $heading => $types) {
        if (isset($types[$type])) {
            return [$heading, $types];
        }
    }
    return ['', []];
}

/** ลิงก์ไปยังข้อมูลของหน้า */
function admin_page_links(string $page): string
{
    if ($page !== 'about') {
        return admin_links_html(ADMIN_PAGE_LINKS[$page] ?? []);
    }
    $h = '';
    foreach (admin_about_groups() as $heading => $types) {
        $h .= '<li><a href="' . e(a_url(['a' => 'list', 'e' => 'about', 'tp' => (string) array_key_first($types)])) . '">' . admin_link_pic($heading)
            . '<span><b>' . e($heading) . '</b><small>' . e(implode(' · ', $types)) . '</small></span><em aria-hidden="true">›</em></a></li>';
    }
    return '<ul class="steps">' . $h . '</ul>';
}

/** บอกสั้น ๆ ว่าแต่ละรายการคืออะไร */
const ADMIN_LINK_HINTS = [
    'banners' => 'รูปสไลด์ใหญ่ด้านบนสุดของหน้าแรก', 'highlights' => 'กิจกรรมเด่นที่โชว์ในหน้าแรก', 'videos' => 'คลิปที่โชว์ในหน้าแรก',
    'news' => 'เพิ่ม แก้ไข หรือซ่อนข่าว', 'categories' => 'กลุ่มของข่าว เช่น ประกาศ กิจกรรม', 'registrations' => 'การ์ดให้เลือกว่าจะลงทะเบียนแบบไหน',
    'stats' => 'ตัวเลขสรุปของงาน', 'statgroups' => 'กราฟในหน้าสถิติ', 'speakers' => 'ชื่อ รูป และประวัติวิทยากร', 'documents' => 'ไฟล์ที่ให้ผู้เข้าชมดาวน์โหลด',
    'events:schedule' => 'วัน เวลา สถานที่ และชื่อกิจกรรม', 'events:exhibition' => 'รูปโปสเตอร์และรายละเอียด', 'events:conference' => 'หัวข้อ เวลา และสถานที่',
    'about:venue' => 'หอประชุม เซ็นทรัล และลานย่าโม', 'menu' => 'ชื่อเมนูด้านบนของเว็บ', 'channels' => 'รูป QR เช่น Facebook หรือ LINE',
    'members' => 'รายชื่อผู้ที่สมัครผ่านเว็บ', 'checkins' => 'จุดเช็กอินและเกณฑ์รับใบประกาศ', 'messages' => 'ข้อความจากแบบฟอร์มติดต่อ',
    'event' => 'ชื่องาน วันเริ่ม และวันสิ้นสุด', 'venue' => 'ชื่อสถานที่ ที่อยู่ และแผนที่', 'contact' => 'ช่องทางที่ผู้เข้าชมใช้ติดต่อทีมงาน',
    'footer' => 'ข้อความและลิงก์ท้ายเว็บ', 'mascot' => 'เปิดหรือปิดมาสคอต เปลี่ยนรูปและขนาด', 'privacy' => 'ข้อความเรื่องข้อมูลส่วนบุคคล',
];

/** รูปประจำแต่ละส่วน ใช้เมื่อยังไม่มีรูปที่ใส่เอง · ไม่มี / = ชื่อไอคอน */
const ADMIN_LINK_PICS = [
    'highlights' => 'event-info/central-zone-living-exhibition.jpg', 'videos' => 'video', 'news' => 'covers/cover-news.jpg', 'categories' => 'list-ul',
    'registrations' => 'covers/cover-register.jpg', 'stats' => 'covers/cover-statistics-chart.jpg', 'statgroups' => 'chart',
    'speakers' => 'covers/cover-speakers.jpg', 'documents' => 'covers/cover-documents.jpg', 'events:schedule' => 'covers/cover-schedule-purple.jpg',
    'events:exhibition' => 'event-info/exhibition-7-stories.jpg', 'events:conference' => 'covers/cover-conference-purple.jpg',
    'about:venue' => 'event-info/overview-3-venues.jpg', 'menu' => 'menu', 'channels' => 'qr', 'members' => 'users', 'checkins' => 'qr', 'messages' => 'chat',
    'event' => 'calendar', 'venue' => 'covers/cover-about-hall.jpg', 'contact' => 'covers/cover-contact-calendar.jpg', 'footer' => 'link',
    'mascot' => 'brand/mascot.webp', 'privacy' => 'shield',
    'แนะนำงาน' => 'event-info/overview-3-venues.jpg', 'สถานที่และการเดินทาง' => 'covers/cover-about-hall.jpg', 'หอประชุมและบูธ' => 'event-info/nrru-booth-layout.jpg',
    'เซ็นทรัลและลานย่าโม' => 'event-info/central-zone-market.jpg', 'งานวิจัย ครู และกิจกรรม' => 'event-info/central-zone-living-exhibition.jpg',
];

/** รูปนำหน้าแถว: รูปล่าสุดที่ใส่ไว้จริง -> รูปประจำส่วน -> ไอคอน */
function admin_link_pic(string $key): string
{
    [$ent, $type] = explode(':', $key) + [1 => ''];
    $src = '';
    if ($ent === 'banners') {
        $src = admin_page_thumb('home');
    } elseif (in_array($ent, ['news', 'speakers', 'events'], true)) {
        $where = $type !== '' ? ' AND ' . ADMIN_ENTITIES[$ent]['type_field'] . ' = ?' : '';
        foreach (db_all('SELECT image FROM ' . ADMIN_ENTITIES[$ent]['table'] . " WHERE image <> ''$where ORDER BY id DESC LIMIT 5", $type !== '' ? [$type] : []) as $r) {
            if (($src = admin_thumb_src((string) $r['image'])) !== '') {
                break;
            }
        }
    }
    $pic = ADMIN_LINK_PICS[$key] ?? 'edit';
    if ($src === '' && str_contains($pic, '/')) {
        $src = '../assets/media/' . $pic;
    }
    return $src !== '' ? '<img class="' . ($key === 'mascot' ? 'whole' : '') . '" src="' . e($src) . '" alt="" loading="lazy">' : '<i>' . ui_icon($pic, 30) . '</i>';
}

/** @param list<array{0:string,1:string,2:string}> $links */
function admin_links_html(array $links): string
{
    $h = '';
    foreach ($links as [$kind, $key, $label]) {
        $n = null;
        if ($kind === 'list') {
            [$ent, $type] = explode(':', $key) + [1 => ''];
            $def = ADMIN_ENTITIES[$ent];
            $href = a_url(array_filter(['a' => 'list', 'e' => $ent, 'tp' => $type]));
            $col = $type !== '' ? $def['type_field'] : (isset($def['type']) ? 'type' : '');
            $n = (int) db_value("SELECT COUNT(*) FROM {$def['table']}" . ($col !== '' ? " WHERE $col = ?" : ''), $col !== '' ? [$type !== '' ? $type : $def['type']] : []);
        } elseif ($kind === 'settings') {
            $href = a_url(['a' => 'settings']) . '#' . $key;
        } else {
            $href = a_url(['a' => $key]);
        }
        $hint = $label === 'ลิงก์แผนผังบูธ' ? 'ปุ่มเปิดผังบูธในหน้านิทรรศการ' : (ADMIN_LINK_HINTS[$key] ?? '');
        $hint = $hint === $label ? '' : $hint;   // ไม่พูดซ้ำกับชื่อ
        $h .= '<li><a href="' . e($href) . '">' . ($label === 'ลิงก์แผนผังบูธ' ? '<img src="../assets/media/event-info/nrru-booth-layout.jpg" alt="" loading="lazy">' : admin_link_pic($key)) . '<span><b>' . e($label) . '</b>' . ($hint !== '' ? '<small>' . e($hint) . '</small>' : '') . '</span>'
            . ($n !== null ? '<u>' . number_format($n) . ' รายการ</u>' : '') . '<em aria-hidden="true">›</em></a></li>';
    }
    return $h !== '' ? '<ul class="steps">' . $h . '</ul>' : '';
}

function admin_pages_index(string $user): never
{
    admin_layout_start('แก้หน้าเว็บ', $user, 'pages');
    echo '<section class="panel">' . ui_band('edit', 'แก้ไขหน้าเว็บ', 'เลือกหน้าที่ต้องการแก้ไข') . '<div class="pad">' . admin_page_tiles() . '</div></section>';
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
        echo '<div class="pad"><h2 class="psub">' . ($page === 'about' ? 'เลือกส่วนที่อยากแก้ (เรียงตามหน้าเว็บ)' : 'เลือกส่วนที่อยากแก้') . '</h2>' . $links . '</div>';
    }
    echo '</section>';

    // รูปแบนเนอร์กับข้อความอยู่ฟอร์มเดียวกัน กดบันทึกครั้งเดียวได้ทั้งหมด
    $hasCover = isset(PAGE_BANNER_IMAGES[$page]);
    if ($hasCover || $def['fields'] !== []) {
        echo '<form method="post" class="form ptexts" enctype="multipart/form-data" action="' . e(a_url(['a' => 'texts_save', 'p' => $page])) . '">' . csrf_field();
    }
    if ($hasCover) {
        echo '<section class="panel" id="cover"><div class="pad"><h2 class="psub">รูปแบนเนอร์ด้านบนของหน้านี้</h2>'
            . ui_upload_field('f_cover', 'cover', page_cover($page), 'image', false, PAGE_BANNER_IMAGES[$page])
            . '<small class="hint">แนะนำรูปแนวนอน 2172 × 724 px แบบ JPG หรือ WebP · ให้จุดเด่นของรูปอยู่ด้านขวา เพราะชื่อหน้าวางทับด้านซ้าย</small></div></section>';
    }
    if ($def['fields'] !== []) {
        echo '<section class="panel"><details class="txbox"' . ($links === '' && !$hasCover ? ' open' : '') . '><summary><i>' . ui_icon('edit', 30) . '</i><span><b>ข้อความในหน้านี้</b><small>หัวข้อ คำอธิบาย และชื่อปุ่ม</small></span><u>' . count($def['fields']) . ' ข้อความ</u><em aria-hidden="true">›</em></summary><div class="pad">'
            . '<p class="hint">กดข้อความที่อยากแก้ แก้เสร็จแล้วกด "บันทึกหน้านี้" ด้านล่าง</p><div class="txs">';
        foreach ($def['fields'] as $key => [$label, $type, $canHide]) {
            [$th, $en] = page_text_pair($key);
            $empty = $canHide ? 'ว่างอยู่ (ไม่แสดงบนเว็บ)' : 'ว่างอยู่';
            echo '<details class="tx"><summary><span><b>' . e($label) . '</b><small data-empty="' . $empty . '">' . e(trim($th) !== '' ? $th : $empty) . '</small></span><u>แก้ไข</u></summary><div class="ltrio">';
            foreach (['' => ['ไทย', $th], '_en' => ['EN', $en]] as $suf => [$badge, $v]) {
                $attr = ' name="' . e($key . $suf) . '" maxlength="' . page_text_max($type) . '"' . ($suf === '' ? ' id="t_' . e($key) . '" aria-label="' . e($label) . ' (ไทย)"' : ' aria-label="' . e($label) . ' (อังกฤษ)" lang="en"');
                echo '<div class="lt"><span class="lt-b">' . $badge . '</span>'
                    . ($type === 'textarea' ? '<textarea rows="3"' . $attr . '>' . e($v) . '</textarea>' : '<input' . $attr . ' value="' . e($v) . '">') . '</div>';
            }
            echo '<small class="hint">' . ($canHide ? 'เว้นว่าง = ไม่แสดงบนหน้าเว็บ' : 'ลบข้อความแล้วบันทึก = กลับไปใช้ข้อความเดิม · ช่องอังกฤษเว้นว่าง = แสดงภาษาไทย') . '</small></div></details>';
        }
        echo '</div></div></details></section>';
    }
    if ($hasCover || $def['fields'] !== []) {
        echo '<div class="actions sticky-actions"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึกหน้านี้</button></div></form>';
    }
    admin_layout_end();
    exit;
}

/** รูปแบนเนอร์จากฟอร์มแก้หน้าเว็บ @return array{0: bool, 1: ?string} [เปลี่ยนหรือไม่, ข้อความผิดพลาด] */
function admin_page_cover_update(string $page): array
{
    if (!isset(PAGE_BANNER_IMAGES[$page])) {
        return [false, null];
    }
    $before = settings_stored();
    $old = (string) ($before['cover_' . $page] ?? '');
    $post = ['cover' => $old, 'cover__clear' => $_POST['cover__clear'] ?? ''];   // รูปเดิมมาจากฐานข้อมูลเสมอ ไม่ใช้ค่าจากฟอร์ม
    [$src, $err] = field_from_post(['cover', 'รูปแบนเนอร์', 'upload_image', 500, false], $post);
    if ($err !== null || $src === $old) {
        return [false, $err];
    }
    page_cover_save($page, (string) $src);
    audit_log('update', 'settings', null, 'แบนเนอร์หน้า ' . PAGE_TEXTS[$page]['label'], $before, 'รูปแบนเนอร์');
    upload_delete_unused([$old]);
    return [true, null];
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
        [$coverChanged, $coverErr] = admin_page_cover_update($page);
        $done = array_filter([$coverChanged ? 'เปลี่ยนรูปแบนเนอร์แล้ว' : '', $changed !== [] ? 'บันทึกข้อความแล้ว ' . count($changed) . ' ช่อง' : '']);
        if ($coverErr !== null) {
            flash_set('error', $coverErr . ' · รูปแบนเนอร์ยังเป็นรูปเดิม' . ($done !== [] ? ' (' . implode(' · ', $done) . ')' : ''));
        } else {
            flash_set('ok', $done !== [] ? implode(' · ', $done) : 'ยังไม่มีอะไรเปลี่ยน');
        }
    } catch (Throwable $e) {
        error_log('[expo-admin] texts: ' . $e->getMessage());
        upload_delete_unused(upload_request_files());   // บันทึกไม่ผ่าน: ไม่ทิ้งไฟล์ที่เพิ่งอัปค้างไว้
        flash_set('error', 'บันทึกไม่สำเร็จ กรุณาลองใหม่');
    }
    a_redirect(['a' => 'page', 'p' => $page]);
}
