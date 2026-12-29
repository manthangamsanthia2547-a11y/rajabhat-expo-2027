<?php
declare(strict_types=1);

/**
 * ส่วนแสดงผลของแอดมิน: เลย์เอาต์ (แถบเมนูซ้าย + แถบบน), ไอคอน SVG, กราฟ, แบ่งหน้า
 * ไม่ใช้ JavaScript และไม่ใช้ inline style (CSP ห้าม) — เมนูพับใช้ checkbox, เมนูผู้ใช้ใช้ <details>
 */

function ui_icon(string $name, int $size = 20): string
{
    static $paths = [
        'lock'     => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/>',
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
        'news'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h6M7 12h10M7 16h10"/>',
        'mic'      => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0014 0M12 18v3"/>',
        'file'     => '<path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'building' => '<path d="M4 21V5l8-2v18M12 9h8v12M4 21h16M7 9h2M7 13h2M7 17h2M15 13h2M15 17h2"/>',
        'chat'     => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.5 3.2-5.5 6.5-5.5s5.9 2 6.5 5.5M16 4.8a3.5 3.5 0 010 6.4M18 14.8c2 .6 3.2 2.4 3.5 5.2"/>',
        'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l5 5"/>',
        'plus'     => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'eye'      => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'qr'       => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 18v2"/>',
        'moon'     => '<path d="M20 14.5A8.5 8.5 0 019.5 4a8.5 8.5 0 1010.5 10.5z"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.5M12 19v2.5M2.5 12H5M19 12h2.5M5.3 5.3l1.8 1.8M16.9 16.9l1.8 1.8M5.3 18.7l1.8-1.8M16.9 7.1l1.8-1.8"/>',
        'power'    => '<path d="M12 3v9"/><path d="M6.5 6.5a8 8 0 1011 0"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'save'     => '<path d="M21 3L3 10.5l7 2.5 2.5 7z"/><path d="M10 13l11-10"/>',
        'refresh'  => '<path d="M20 11a8 8 0 00-14-4.5L4 9M4 4v5h5M4 13a8 8 0 0014 4.5L20 15M20 20v-5h-5"/>',
        'chart'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'x'          => '<path d="M18 6L6 18M6 6l12 12"/>',
        'arrow-up'   => '<path d="M12 19V5M5 12l7-7 7 7"/>',
        'arrow-down' => '<path d="M12 5v14M19 12l-7 7-7-7"/>',
        'cal-s'    => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
        'chevron'  => '<path d="M9 6l6 6-6 6"/>',
        'back'     => '<path d="M15 6l-6 6 6 6"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5L16 9.5"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/>',
        'bold'     => '<path d="M7 5h6a3.5 3.5 0 010 7H7zM7 12h7a3.5 3.5 0 010 7H7z"/>',
        'italic'   => '<path d="M14 5h-4M14 19h-4M15 5l-6 14"/>',
        'underline' => '<path d="M7 4v7a5 5 0 0010 0V4M5 20h14"/>',
        'strike'   => '<path d="M5 12h14M16 7a4 4 0 00-4-2c-2.5 0-4 1.2-4 3M8 16a4.5 4.5 0 004 3c2.3 0 4-1.2 4-3"/>',
        'list-ul'  => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
        'list-ol'  => '<path d="M10 6h10M10 12h10M10 18h10M4 5l1.5-1v4M4 13.5c0-1.2 2.5-1.2 2.5.2 0 1-2.5 1.6-2.5 2.8h2.7"/>',
        'align-l'  => '<path d="M4 6h16M4 10h10M4 14h16M4 18h10"/>',
        'align-c'  => '<path d="M4 6h16M7 10h10M4 14h16M7 18h10"/>',
        'align-r'  => '<path d="M4 6h16M10 10h10M4 14h16M10 18h10"/>',
        'align-j'  => '<path d="M4 6h16M4 10h16M4 14h16M4 18h16"/>',
        'link'     => '<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>',
        'image'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.7"/><path d="M4 18l5-5 4 4 3-3 4 4"/>',
        'table'    => '<rect x="3" y="4" width="18" height="16" rx="1"/><path d="M3 10h18M3 15h18M9 4v16M15 4v16"/>',
        'code'     => '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>',
        'expand'   => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'undo'     => '<path d="M9 7L4 12l5 5M4 12h11a5 5 0 010 10h-3"/>',
        'redo'     => '<path d="M15 7l5 5-5 5M20 12H9a5 5 0 000 10h3"/>',
        'eraser'   => '<path d="M4 17l9-11 7 6-7 8H7zM9 20h11"/>',
        'tag'      => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.3"/>',
        'video'    => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9.2v5.6l5-2.8z"/>',
        'upload'   => '<path d="M12 16V4M7 9l5-5 5 5M4 16v4h16v-4"/>',
        'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        'ticket'   => '<path d="M3 8a2 2 0 002-2h14a2 2 0 002 2v2a2 2 0 000 4v2a2 2 0 00-2 2H5a2 2 0 00-2-2v-2a2 2 0 000-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
        'flask'    => '<path d="M9 3h6M10 3v6l-5.5 9.5A1.7 1.7 0 006 21h12a1.7 1.7 0 001.5-2.5L14 9V3"/><path d="M7.5 15h9"/>',
        'gear'     => '<circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M4.4 4.4l2.1 2.1M17.5 17.5l2.1 2.1M2.5 12h3M18.5 12h3M4.4 19.6l2.1-2.1M17.5 6.5l2.1-2.1"/>',
        'palette'  => '<path d="M6 17l6-13 6 13M8.5 12.5h7"/><path d="M4 21h16" stroke-width="3"/>',
    ];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . ($paths[$name] ?? '') . '</svg>';
}

/** ปุ่ม "ดูบนเว็บ" ของหน้ารายการ ไปยังหน้าเว็บที่แสดงข้อมูลนั้น */
function admin_view_link(string $key, string $type = ''): string
{
    $page = match ($key) {
        'events' => $type,
        'news', 'categories' => 'news',
        'speakers', 'documents', 'about' => $key,
        'registrations' => 'register',
        'stats', 'statgroups' => 'statistics',
        'themes' => 'exhibition',
        default => '',   // แบนเนอร์ ไฮไลต์ วิดีโอ เมนู และ QR อยู่ที่หน้าแรก
    };
    return '<a class="btn soft" target="_blank" rel="noopener" href="../index.php' . ($page !== '' ? '?page=' . e($page) : '') . '">' . ui_icon('external', 16) . 'ดูบนเว็บ</a>';
}

/** สีประจำเรื่อง (class c-* ใน admin.css) ของเมนู/หน้า · เรื่องเดียวกันใช้สีเดียวกันทุกที่ */
function ui_topic(string $key): string
{
    return match (explode(':', $key)[0]) {
        'events', 'speakers', 'themes', 'schedule', 'exhibition', 'conference' => 'c-sched',
        'news', 'categories', 'documents' => 'c-news',
        'members', 'checkins', 'registrations', 'register', 'register-start', 'login', 'certificates' => 'c-people',
        'stats', 'statgroups', 'statistics' => 'c-view',
        'pages', 'banners', 'highlights', 'videos', 'about', 'menu', 'channels', 'home', 'contact', 'common', 'cookie-policy' => 'c-pic',
        default => 'c-none',
    };
}

function admin_layout_start(string $title, ?string $user, string $active = ''): void
{
    // หน้าที่ใช้กรอกข้อมูลคงหน้าตาเดิม เปลี่ยนเฉพาะเมนูซ้ายกับแถบบน
    $isForm = in_array($_GET['a'] ?? '', ['edit', 'page', 'settings', 'files', 'users', 'member', 'checkin_edit', 'checkin_member'], true);
    $css = '';
    $isDark = $user !== null && ($_COOKIE['admin_theme'] ?? '') === 'dark';   // ตั้งจากปุ่มในแถบบน (admin.js)
    foreach (['admin.css', $user === null || !$isForm ? 'admin-look.css' : 'admin-shell.css', 'admin-dark.css'] as $file) {
        $css .= '<link rel="stylesheet" href="' . $file . '?v=' . (int) @filemtime(__DIR__ . '/' . $file) . '">';
    }
    echo '<!DOCTYPE html><html lang="th"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow">'
        . '<title>' . e($title) . ' · ระบบหลังบ้าน Rajabhat Expo 2027</title>'
        . '' . $css . '</head><body class="' . ($user === null ? 'plain' : ($isForm ? 'app' : 'app one ' . ui_topic($active)) . ($isDark ? ' dark' : '')) . '">';

    if ($user === null) {
        echo '<main class="plain-wrap">';
        if (($f = flash_get()) !== null) {
            echo '<div class="flash ' . e($f[0]) . '" role="status">' . e($f[1]) . '</div>';
        }
        return;
    }

    $unread = 0;
    try {
        $unread = (int) db_value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
    } catch (Throwable $e) {
    }

    echo '<input type="checkbox" id="navtoggle" class="navtoggle" aria-label="เปิด/ปิดเมนู">'
        . '<div class="layout"><aside class="sidebar"><div class="brand">'
        . '<img class="logo-light" src="../assets/media/brand/logo_rajabhat_expo_2027.png" alt="Rajabhat Expo 2027" width="586" height="240">'
        . '<img class="logo-dark" src="../assets/media/brand/logo_rajabhat_expo_2027_white.png" alt="Rajabhat Expo 2027" width="586" height="240">'
        . '<span class="brand-text">ระบบหลังบ้าน</span></div><nav aria-label="เมนูหลัก">';

    // เมนูซ้ายมีเฉพาะงานที่ใช้บ่อย ไม่มีเมนูย่อย · เรื่องย่อยเป็นแท็บด้านบนของหน้า
    // ข้อความติดต่ออยู่ที่ไอคอนจดหมาย และตั้งค่าระบบอยู่ในเมนูชื่อผู้ใช้ (มุมขวาบน)
    $pages = [
        'pages'    => ['ข้อความและรูปบนเว็บ', 'edit', a_url(['a' => 'pages'])],
        'settings' => ['ตั้งค่าเว็บไซต์', 'gear', a_url(['a' => 'settings'])],
        'files'    => ['อัปโหลดไฟล์', 'upload', a_url(['a' => 'files'])],
        'messages' => ['ข้อความติดต่อ', 'mail', a_url(['a' => 'messages'])],
        'members'  => ['สมาชิกที่ลงทะเบียน', 'users', a_url(['a' => 'members'])],
        'checkins' => ['เช็กอินกิจกรรม (QR)', 'ticket', a_url(['a' => 'checkins'])],
        'users'    => ['จัดการผู้ดูแลระบบ', 'users', a_url(['a' => 'users'])],
        'log'      => ['ประวัติการแก้ไข', 'refresh', a_url(['a' => 'log'])],
    ];
    $groups = [
        // หัวข้อ => [ไอคอน, แท็บในหัวข้อ, เมนูที่เข้าผ่านหน้าในหัวข้อนี้, แสดงในเมนูซ้าย]
        'หน้าหลัก'     => ['home', [''], [], true],
        'หน้าเว็บ'      => ['edit', ['pages'], ['banners', 'highlights', 'videos', 'about', 'stats', 'statgroups', 'menu', 'channels'], true],
        'กิจกรรม'      => ['calendar', ['events:schedule', 'events:exhibition', 'events:conference', 'speakers', 'themes'], ['events'], true],
        'ข่าวและเอกสาร' => ['news', ['news', 'categories', 'documents'], [], true],
        'ผู้ลงทะเบียน'   => ['users', ['members', 'checkins', 'registrations'], [], true],
        'ตั้งค่า'        => ['gear', ['settings', 'files', 'users', 'log'], [], true],
        'ข้อความติดต่อ' => ['mail', ['messages'], [], false],
    ];
    $placed = array_merge(...array_column(array_values($groups), 1), ...array_column(array_values($groups), 2));
    array_push($groups['ตั้งค่า'][1], ...array_diff(array_keys(ADMIN_ENTITIES), $placed));   // เมนูข้อมูลใหม่ที่ยังไม่ได้จัดกลุ่ม
    $item = static function (string $key) use ($pages): ?array {
        if ($key === '') {
            return ['หน้าหลัก', a_url()];
        }
        if (isset($pages[$key])) {
            return [$pages[$key][0], $pages[$key][2]];
        }
        if (str_starts_with($key, 'events:')) {   // กิจกรรมแยกตามประเภท ให้ชื่อตรงกับเมนูบนเว็บไซต์
            $type = substr($key, 7);
            return [ADMIN_ENTITIES['events']['type_options'][$type], a_url(['a' => 'list', 'e' => 'events', 'tp' => $type])];
        }
        return isset(ADMIN_ENTITIES[$key]) ? [ADMIN_ENTITIES[$key]['label'], a_url(['a' => 'list', 'e' => $key])] : null;
    };
    $tabs = '';
    foreach ($groups as $heading => [$groupIcon, $keys, $hidden, $inMenu]) {
        $isOpen = in_array($active, array_merge($keys, $hidden), true);
        if ($inMenu) {
            echo '<a' . ($isOpen ? ' class="on" aria-current="page"' : '') . ' href="' . e($item($keys[0])[1]) . '"><span class="nav-ic">' . ui_icon($groupIcon) . '</span><span>' . e($heading) . '</span></a>';
        }
        // หน้าฟอร์มไม่แสดงแท็บ จะได้ไม่กดออกทั้งที่ยังไม่บันทึก
        if ($isOpen && count($keys) > 1 && ($_GET['a'] ?? '') !== 'edit') {
            foreach ($keys as $key) {
                [$label, $href] = $item($key);
                $tabs .= '<a' . ($active === $key ? ' class="on" aria-current="page"' : '') . ' href="' . e($href) . '">' . e($label) . '</a>';
            }
            $tabs = '<nav class="subtabs" aria-label="' . e($heading) . '">' . $tabs . '</nav>';
        }
    }
    echo '</nav><a class="to-site" href="../index.php" target="_blank" rel="noopener">' . ui_icon('external', 16) . '<span>ดูหน้าเว็บไซต์</span></a></aside>'
        . '<label for="navtoggle" class="nav-backdrop" aria-hidden="true"></label>'
        . '<div class="content"><header class="topbar">'
        . '<label for="navtoggle" class="hamburger" title="เมนู">' . ui_icon('menu', 24) . '</label><div class="spacer"></div>'
        . '<button type="button" class="theme-btn" data-theme-toggle aria-pressed="' . ($isDark ? 'true' : 'false') . '" aria-label="โหมดสีดำ"><span class="to-dark">' . ui_icon('moon', 20) . '<span>โหมดสีดำ</span></span><span class="to-light">' . ui_icon('sun', 20) . '<span>โหมดสีขาว</span></span></button>'
        . '<a class="top-mail' . ($active === 'messages' ? ' on' : '') . '" href="' . e(a_url(['a' => 'messages'])) . '">' . ui_icon('mail', 21) . '<span>ข้อความ</span>' . ($unread > 0 ? '<b class="badge">' . $unread . '</b>' : '') . '</a>'
        . '<details class="usermenu"><summary><span class="avatar">' . e(mb_strtoupper(mb_substr($user, 0, 1, 'UTF-8'), 'UTF-8')) . '</span><span class="uname">' . e($user) . '</span></summary>'
        . '<div class="drop"><a href="' . e(a_url(['a' => 'settings'])) . '">ตั้งค่าระบบ</a><a href="' . e(a_url(['a' => 'users'])) . '">เปลี่ยนรหัสผ่าน / ผู้ดูแล</a>'
        . '<form method="post" action="' . e(a_url(['a' => 'logout'])) . '">' . csrf_field() . '<button type="submit">ออกจากระบบ</button></form></div></details>'
        . '<form method="post" action="' . e(a_url(['a' => 'logout'])) . '" class="power">' . csrf_field()
        . '<button type="submit" title="ออกจากระบบ" aria-label="ออกจากระบบ">' . ui_icon('power', 22) . '</button></form>'
        . '</header><main class="main">' . $tabs;
    if (($f = flash_get()) !== null) {
        echo '<div class="flash ' . e($f[0]) . '" role="status">' . e($f[1]) . '</div>';
    }
}

function admin_layout_end(): void
{
    // กล่องยืนยันการลบ (admin.js เปิดเมื่อคลิกลิงก์ที่มี data-del) — ปุ่มปิด X มุมขวาบน, ปุ่มยืนยันซ้าย ยกเลิกขวา
    echo '</main></div></div>'
        . '<dialog id="del-dlg" class="dlg" aria-labelledby="del-title" aria-describedby="del-desc">'
        . '<form method="post" action="" id="del-form">' . csrf_field()
        . '<button type="button" class="dlg-x" data-close title="ปิด" aria-label="ปิด">' . ui_icon('x', 20) . '</button>'
        . '<span class="dlg-ic">' . ui_icon('trash', 26) . '</span>'
        . '<h2 id="del-title">ยืนยันการลบ</h2>'
        . '<p id="del-desc">ต้องการลบ <b id="del-label"></b> ใช่หรือไม่<br><span id="del-note">เมื่อลบแล้วจะไม่สามารถกู้คืนได้</span></p>'
        . '<div class="dlg-act"><button type="submit" class="btn red-btn" data-busy="กำลังลบ…">' . ui_icon('trash', 17) . 'ลบข้อมูล</button>'
        . '<button type="button" class="btn ghost" data-close>ยกเลิก</button></div></form></dialog>'
        . '<script src="../assets/js/thai-digits.js?v=' . (int) @filemtime(__DIR__ . '/../assets/js/thai-digits.js') . '" defer></script><script src="editor.js?v=' . (int) @filemtime(__DIR__ . '/editor.js') . '" defer></script><script src="admin.js?v=' . (int) @filemtime(__DIR__ . '/admin.js') . '" defer></script></body></html>';
}

/** แถบหัวการ์ดสีน้ำเงิน-ทอง พร้อมไอคอนและปุ่มด้านขวา */
function ui_band(string $icon, string $title, string $sub, string $rightHtml = ''): string
{
    return '<div class="band"><span class="band-ic">' . ui_icon($icon, 34) . '</span><div class="band-t"><h1>' . e($title) . '</h1><p>' . e($sub) . '</p></div>'
        . ($rightHtml !== '' ? '<div class="band-r">' . $rightHtml . '</div>' : '') . '</div>';
}

function ui_pagination(int $page, int $pages, array $baseParams): string
{
    if ($pages <= 1) {
        return '';
    }
    $link = fn (int $p, string $label, bool $on = false, bool $dis = false) => $dis
        ? '<span class="pg dis">' . $label . '</span>'
        : '<a class="pg' . ($on ? ' on' : '') . '" href="' . e(a_url($baseParams + ['p' => $p])) . '"' . ($on ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    $out = '<nav class="pager" aria-label="แบ่งหน้า">' . $link($page - 1, '‹', false, $page <= 1);
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    if ($start > 1) {
        $out .= $link(1, '1') . ($start > 2 ? '<span class="pg dis">…</span>' : '');
    }
    for ($i = $start; $i <= $end; $i++) {
        $out .= $link($i, (string) $i, $i === $page);
    }
    if ($end < $pages) {
        $out .= ($end < $pages - 1 ? '<span class="pg dis">…</span>' : '') . $link($pages, (string) $pages);
    }
    return $out . $link($page + 1, '›', false, $page >= $pages) . '</nav>';
}

/**
 * กราฟเส้น SVG (ไม่ใช้ JS)
 * @param array<int, array{0: string, 1: int}> $points [ป้ายแกน X, ค่า]
 */
function ui_line_chart(array $points): string
{
    $w = 760;
    $h = 270;
    $padL = 46;
    $padR = 24;
    $padT = 34;
    $padB = 36;
    $n = count($points);
    if ($n === 0) {
        return '';
    }
    $max = max(1, ...array_map(fn ($p) => $p[1], $points));
    $step = (int) ceil($max / 4);
    $top = max(4, $step * 4);
    $x = fn (int $i) => $padL + ($n > 1 ? ($w - $padL - $padR) * $i / ($n - 1) : ($w - $padL - $padR) / 2);
    $y = fn (int $v) => $padT + ($h - $padT - $padB) * (1 - $v / $top);

    $svg = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="กราฟจำนวนผู้เข้าชมรายวัน" preserveAspectRatio="xMidYMid meet">'
        . '<defs><linearGradient id="area" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2f519f" stop-opacity=".28"/><stop offset="1" stop-color="#2f519f" stop-opacity="0"/></linearGradient></defs>';
    for ($g = 0; $g <= 4; $g++) {
        $val = (int) round($top * $g / 4);
        $yy = round($y($val), 1);
        $svg .= '<line x1="' . $padL . '" y1="' . $yy . '" x2="' . ($w - $padR) . '" y2="' . $yy . '" stroke="#e2e8f0" stroke-width="1"/>'
            . '<text x="' . ($padL - 8) . '" y="' . ($yy + 4) . '" text-anchor="end" font-size="12" fill="#52617f">' . $val . '</text>';
    }
    $line = '';
    foreach ($points as $i => $p) {
        $line .= ($i ? ' ' : '') . round($x($i), 1) . ',' . round($y($p[1]), 1);
    }
    $baseY = round($y(0), 1);
    $svg .= '<polygon points="' . round($x(0), 1) . ',' . $baseY . ' ' . $line . ' ' . round($x($n - 1), 1) . ',' . $baseY . '" fill="url(#area)"/>'
        . '<polyline points="' . $line . '" fill="none" stroke="#2f519f" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
    $every = max(1, (int) ceil($n / 7));
    foreach ($points as $i => $p) {
        $cx = round($x($i), 1);
        $cy = round($y($p[1]), 1);
        if ($n <= 14) {
            $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="4.5" fill="#fff" stroke="#2f519f" stroke-width="2.5"/>';
        }
        if ($i % $every === 0 || $i === $n - 1) {
            $svg .= '<text x="' . $cx . '" y="' . ($h - 10) . '" text-anchor="middle" font-size="12" fill="#52617f">' . e($p[0]) . '</text>';
        }
    }
    $lx = round($x($n - 1), 1);
    $ly = round($y($points[$n - 1][1]), 1);
    $svg .= '<circle cx="' . $lx . '" cy="' . $ly . '" r="6.5" fill="#2f519f" stroke="#fff" stroke-width="3"/>'
        . '<rect x="' . ($lx - 26) . '" y="' . ($ly - 36) . '" width="52" height="24" rx="12" fill="#2f519f"/>'
        . '<text x="' . $lx . '" y="' . ($ly - 20) . '" text-anchor="middle" font-size="13" font-weight="700" fill="#fff">' . (int) $points[$n - 1][1] . '</text>';
    return $svg . '</svg>';
}

function thai_date_short(string $mysqlDate): string
{
    $ts = strtotime($mysqlDate);
    if (!$ts) {
        return '';
    }
    $m = [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    return (int) date('j', $ts) . ' ' . $m[(int) date('n', $ts)] . ' ' . ((int) date('Y', $ts) + 543);
}

/** "22 ธ.ค. 2569 14:05 น." */
function thai_datetime_short(string $mysqlDate): string
{
    $ts = strtotime($mysqlDate);
    return $ts ? thai_date_short($mysqlDate) . ' ' . date('H:i', $ts) . ' น.' : '';
}

/** path รูป (จาก expo_data เป็น /media/... หรือ URL) → src ที่ใช้ได้จากโฟลเดอร์ admin/ */
function admin_thumb_src(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $file = resolve_media($path);   // '' = ไฟล์ที่อัปไว้หายจากเซิร์ฟเวอร์
    return $file !== '' ? '../' . $file : '';
}

/**
 * ช่องเลือกไฟล์: รูปปัจจุบัน + ลากไฟล์มาวางหรือคลิกเลือก (admin.js แสดงตัวอย่างก่อนบันทึก)
 * $fallback = รูปที่ระบบใช้เมื่อยังไม่ได้อัป (แสดงเป็นตัวอย่างแทน)
 */
function ui_upload_field(string $id, string $col, string $val, string $kind, bool $required, string $fallback = ''): string
{
    $shown = $val !== '' ? $val : $fallback;
    $isImg = $kind === 'image' || preg_match('/\.(jpe?g|png|webp|gif)$/i', $val);
    $h = '<input type="hidden" name="' . e($col) . '" value="' . e($val) . '">';
    if ($shown !== '') {
        $h .= $isImg && admin_thumb_src($shown) !== ''
            ? '<img class="cover-prev" alt="" data-prev-for="' . e($col) . '" src="' . e(admin_thumb_src($shown)) . '">'
            : ($isImg ? '<p class="ferr">ไฟล์รูปนี้หายจากเซิร์ฟเวอร์ กรุณาเลือกรูปใหม่</p><img class="cover-prev empty" alt="" data-prev-for="' . e($col) . '" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">'
            : '<p class="cur-file" data-prev-for="' . e($col) . '">' . ui_icon('file', 16) . e(basename($shown)) . '</p>');
        if ($val !== '' && !$required) {
            $h .= '<label class="chk"><input type="checkbox" name="' . e($col) . '__clear" value="1"> ' . ($fallback !== '' ? 'กลับไปใช้รูปเดิมของเว็บ' : 'ลบไฟล์ปัจจุบัน') . '</label>';
        }
    } elseif ($isImg) {
        $h .= '<img class="cover-prev empty" alt="" data-prev-for="' . e($col) . '" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">';
    }
    return $h . '<div class="dropz" data-dropz><span class="dropz-t">' . ui_icon('upload', 20) . 'ลากไฟล์มาวางที่นี่ หรือกดเลือกไฟล์</span>'
        . '<input class="filein" type="file" id="' . e($id) . '" name="' . e($col) . '__file" accept="' . e(upload_accept_attr($kind)) . '"' . ($isImg ? ' data-preview="' . e($col) . '"' : '') . ($kind === 'image' ? ' data-max="' . upload_max_bytes('image') . '"' : '') . '></div>'
        . '<small class="hint">' . ($shown !== '' ? 'เลือกไฟล์ใหม่เพื่อเปลี่ยน · ' : '') . ($kind === 'image' ? 'รูป JPG, PNG, WebP' : 'เลือกไฟล์ได้เลย ระบบใส่ชนิดและขนาดไฟล์ให้ ·') . ' ' . upload_limit_text($kind) . '</small>';
}

/** ตัวแก้ไขข้อความ (rich text) — ทำงานร่วมกับ editor.js; ถ้าไม่มี JS จะเป็น textarea ธรรมดา */
function ui_rich_editor(string $name, string $html, bool $required = false): string
{
    $btn = fn (string $cmd, string $icon, string $title) =>
        '<button type="button" class="rte-btn" data-cmd="' . $cmd . '" title="' . e($title) . '" aria-label="' . e($title) . '">' . ui_icon($icon, 17) . '</button>';
    $colors = ['navy' => '#101f46', 'blue' => '#193b78', 'sky' => '#2b6cb0', 'gold' => '#a8822f', 'red' => '#d8453b', 'green' => '#1e8e4e', 'gray' => '#5b6b8a', 'black' => '#16223d'];
    $sw = '';
    foreach ($colors as $cls => $hex) {
        $sw .= '<button type="button" class="sw sw-' . $cls . '" data-color="' . $hex . '" title="' . $hex . '" aria-label="สี ' . $cls . '"></button>';
    }
    return '<div class="rte" data-rte data-upload="' . e(a_url(['a' => 'rte_upload'])) . '" data-accept="' . e(upload_accept_attr('image')) . '"><div class="rte-bar" role="toolbar" aria-label="เครื่องมือจัดรูปแบบ">'
        . '<select class="rte-block" data-block aria-label="รูปแบบย่อหน้า"><option value="p">ย่อหน้า</option><option value="h2">หัวข้อใหญ่</option><option value="h3">หัวข้อรอง</option><option value="h4">หัวข้อย่อย</option><option value="blockquote">ข้อความอ้างอิง</option></select>'
        . '<span class="rte-sep"></span>'
        . $btn('bold', 'bold', 'ตัวหนา') . $btn('italic', 'italic', 'ตัวเอียง') . $btn('underline', 'underline', 'ขีดเส้นใต้') . $btn('strikeThrough', 'strike', 'ขีดทับ')
        . '<details class="rte-color"><summary class="rte-btn" title="สีตัวอักษร" aria-label="สีตัวอักษร">' . ui_icon('palette', 17) . '</summary><div class="rte-pop">' . $sw . '<button type="button" class="rte-reset" data-color="#16223d">สีปกติ</button></div></details>'
        . $btn('removeFormat', 'eraser', 'ล้างรูปแบบ')
        . '<span class="rte-sep"></span>'
        . $btn('insertUnorderedList', 'list-ul', 'รายการหัวข้อย่อย') . $btn('insertOrderedList', 'list-ol', 'รายการลำดับเลข')
        . $btn('justifyLeft', 'align-l', 'ชิดซ้าย') . $btn('justifyCenter', 'align-c', 'กึ่งกลาง') . $btn('justifyRight', 'align-r', 'ชิดขวา') . $btn('justifyFull', 'align-j', 'เต็มแนว')
        . '<span class="rte-sep"></span>'
        . $btn('link', 'link', 'แทรกลิงก์') . $btn('image', 'image', 'แทรกรูปจากเครื่อง') . $btn('table', 'table', 'แทรกตาราง 3×3') . $btn('hr', 'align-j', 'เส้นคั่น')
        . '<span class="rte-sep"></span>'
        . $btn('undo', 'undo', 'ย้อนกลับ') . $btn('redo', 'redo', 'ทำซ้ำ')
        . '<span class="rte-grow"></span>'
        . $btn('code', 'code', 'ดู/แก้ HTML') . $btn('fullscreen', 'expand', 'เต็มจอ')
        . '</div><div class="rte-linkbar" hidden><input type="url" class="rte-url" placeholder="https://" aria-label="ที่อยู่ลิงก์หรือรูป">'
        . '<button type="button" class="btn navy rte-ok">ตกลง</button><button type="button" class="btn ghost rte-cancel">ยกเลิก</button></div>'
        . '<textarea id="f_' . e($name) . '" name="' . e($name) . '" class="rte-source" rows="14"' . ($required ? ' required' : '') . '>' . e($html) . '</textarea>'
        . '<div class="rte-area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="เนื้อหา" hidden></div>'
        . '</div>';
}
